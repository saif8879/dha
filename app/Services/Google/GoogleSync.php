<?php

namespace App\Services\Google;

use App\Models\GoogleSyncSource;
use App\Models\IntegrationConnection;
use App\Models\User;
use App\Services\Auth\RbacService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class GoogleSync
{
    public function __construct(private GoogleClient $api, private GoogleSheets $sheets, private GoogleAds $ads, private LeadImporter $importer) {}

    public static function authorized(IntegrationConnection $account): bool
    {
        $user = $account->connected_by;
        $business = $account->business_id;

        return $account->status === 'connected'
            && in_array($account->provider, ['google_sheets', 'google_ads'], true)
            && User::whereKey($user)->where('status', 'active')->exists()
            && DB::table('businesses')->where('id', $business)->whereNull('deleted_at')->where('status', 'active')->exists()
            && DB::table('business_user')->where('business_id', $business)->where('user_id', $user)->where('employment_status', 'active')->exists()
            && app(RbacService::class)->isBusinessAdmin($user, $business)
            && (! $account->branch_id || DB::table('branches')->where('id', $account->branch_id)
                ->where('business_id', $business)->where('status', 'active')->whereNull('deleted_at')->exists());
    }

    public function run(GoogleSyncSource $source, bool $automatic = false): array
    {
        $lock = Cache::lock('google-sync-'.$source->public_id, 1800);
        if (! $lock->get()) {
            throw new GoogleFailure('A sync is already running for this source.');
        }
        try {
            $source->refresh();
            $connection = $source->connection;
            // Leave saved schedules and past reports intact while Ads is paused.
            if ($connection?->provider === 'google_ads' && ! config('google.ads_enabled')) {
                return [];
            }
            if (! $connection || $connection->business_id !== (int) $source->business_id || ! self::authorized($connection)) {
                throw new GoogleFailure('The connecting administrator or account is no longer active.');
            }
            if ($automatic && ! $source->enabled) {
                return [];
            }
            $isAds = $connection->provider === 'google_ads';
            $token = $this->api->token($isAds ? 'ads' : 'sheets', $connection->credentials_encrypted);
            $options = $source->options;
            $report = ['created' => 0, 'duplicate' => 0, 'invalid' => 0, 'scheduled' => 0, 'campaigns' => []];
            if ($isAds) {
                $report['period'] = $this->ads->reportingPeriod($token, $options);
                $report['campaigns'] = $this->ads->campaigns($token, $options, $report['period']);
            }
            $rows = $isAds ? $this->ads->leads($token, $options, $report['period']) : $this->sheets->leads($token, $options);
            foreach ($rows as $row) {
                if (isset($row['campaign'], $report['campaigns'][$row['campaign']])) {
                    $report['campaigns'][$row['campaign']]['forms']++;
                }
                $result = $this->importer->import($source, $row);
                $report[$result]++;
                if ($result === 'scheduled') {
                    $report['created']++;
                }
            }
            $source->forceFill(['report' => $report, 'synced_at' => now(), 'error' => null])->save();
            $connection->forceFill(['last_synced_at' => now(), 'updated_at' => now()])->save();

            return $report;
        } catch (\Throwable $e) {
            $failure = $e instanceof GoogleFailure ? $e : new GoogleFailure('Import interrupted. Check the CRM setup and retry. Existing leads will be skipped.');
            if (! ($e instanceof GoogleFailure)) {
                logger()->error('Google sync failed', ['type' => $e::class, 'source' => $source->public_id, 'line' => $e->getLine()]);
            }
            $source->forceFill(['error' => $failure->getMessage()])->save();
            throw $failure;
        } finally {
            $lock->release();
        }
    }
}
