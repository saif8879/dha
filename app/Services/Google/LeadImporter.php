<?php

namespace App\Services\Google;

use App\Models\GoogleSyncSource;
use App\Rules\MobileNumber;
use App\Services\Crm\FollowupService;
use App\Services\Crm\LeadNotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class LeadImporter
{
    public function import(GoogleSyncSource $source, array $row): string
    {
        $connection = $source->connection;
        $business = $connection->business_id;
        $branch = $connection->branch_id;
        $provider = $connection->provider;
        $email = Str::lower(trim((string) ($row['email'] ?? '')));
        $email = strlen($email) <= 190 && filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
        $country = $source->options['country'];
        $mobile = $this->mobile($country, trim((string) ($row['phone'] ?? '')));
        if (! $mobile && ! $email) {
            return 'invalid';
        }
        $external = $row['id'] ?? hash('sha256', $source->source_key.'|'.($mobile ? $country.$mobile : $email));

        return DB::transaction(function () use ($source, $connection, $business, $branch, $provider, $row, $email, $country, $mobile, $external) {
            // Serialize imports across sheets and Ads for the same business.
            DB::table('businesses')->where('id', $business)->lockForUpdate()->first(['id']);
            $current = GoogleSyncSource::whereKey($source->id)->lockForUpdate()->first();
            if (! $current || $current->options !== $source->options) {
                throw new GoogleFailure('This import was stopped because its source changed or was removed.');
            }
            $existing = DB::table('leads')->where('business_id', $business)
                ->where(function ($q) use ($provider, $external, $email, $mobile, $country) {
                    $q->where(fn ($e) => $e->where('external_source', $provider)->where('external_lead_id', $external));
                    if ($email) {
                        $q->orWhereRaw('LOWER(TRIM(email)) = ?', [$email]);
                    }
                    if ($mobile) {
                        $q->orWhere(fn ($m) => $m->where('mobile', $mobile)
                            ->where(fn ($c) => $c->where('mobile_country_code', $country)->orWhereNull('mobile_country_code')))
                            ->orWhereIn('mobile', [$country.$mobile, substr($country, 1).$mobile]);
                    }
                })->exists();
            if ($existing) {
                return 'duplicate';
            }

            $stage = DB::table('lead_pipelines as p')->join('lead_pipeline_stages as s', 's.pipeline_id', '=', 'p.id')
                ->where('p.business_id', $business)->where('p.status', 'active')
                ->where(fn ($q) => $q->whereNull('p.branch_id')->orWhere('p.branch_id', $branch))
                ->where('s.is_won', false)->where('s.is_lost', false)
                ->orderByDesc('p.is_default')->orderBy('s.sort_order')->orderBy('s.id')
                ->first(['s.pipeline_id', 's.id', 's.lead_status_id']);
            $status = $stage?->lead_status_id ?: DB::table('lead_statuses')->where('code', 'new')
                ->where(fn ($q) => $q->whereNull('business_id')->orWhere('business_id', $business))
                ->orderByRaw('business_id IS NULL')->value('id');
            if (! $stage && $status && ! DB::table('lead_pipelines')->where('business_id', $business)->exists()) {
                // Bootstrap a new business just as the manual lead form does. Leave configured pipelines alone.
                $timestamps = ['created_at' => now(), 'updated_at' => now()];
                $pipeline = DB::table('lead_pipelines')->insertGetId($timestamps + [
                    'public_id' => (string) Str::ulid(), 'business_id' => $business,
                    'name' => 'Default Pipeline', 'is_default' => true, 'status' => 'active',
                ]);
                $stageId = DB::table('lead_pipeline_stages')->insertGetId($timestamps + [
                    'pipeline_id' => $pipeline, 'lead_status_id' => $status, 'name' => 'New', 'code' => 'new',
                    'sort_order' => 1, 'win_probability' => 10, 'is_won' => false, 'is_lost' => false,
                ]);
                $stage = (object) ['pipeline_id' => $pipeline, 'id' => $stageId];
            }
            if (! $stage || ! $status) {
                throw new GoogleFailure('Set up an active CRM pipeline with a new lead stage before importing.');
            }
            $label = Str::headline($provider);
            $key = ['business_id' => $business, 'code' => $provider];
            DB::table('lead_sources')->insertOrIgnore($key + [
                'name' => $label, 'source_type' => 'integration', 'is_system' => false, 'is_active' => true,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $name = trim((string) ($row['name'] ?? '')) ?: $label.' lead';
            [$first, $last] = array_pad(preg_split('/\s+/u', $name, 2), 2, null);
            $base = ['business_id' => $business, 'branch_id' => $branch, 'created_at' => now(), 'updated_at' => now()];
            $lead = DB::table('leads')->insertGetId($base + [
                'public_id' => (string) Str::ulid(), 'source_id' => DB::table('lead_sources')->where($key)->value('id'),
                'pipeline_id' => $stage->pipeline_id, 'stage_id' => $stage->id, 'status_id' => $status,
                'external_source' => $provider, 'external_lead_id' => $external, 'created_by' => $connection->connected_by,
                'email' => $email, 'mobile_country_code' => $mobile ? $country : null, 'mobile' => $mobile,
                'first_name' => mb_substr($first, 0, 100), 'last_name' => $last ? mb_substr($last, 0, 100) : null,
                'company_name' => mb_substr($row['company'] ?? '', 0, 190) ?: null,
                'requirement' => mb_substr($row['notes'] ?? '', 0, 5000) ?: 'Enquiry from '.$label,
                'metadata' => json_encode(['google_source' => $source->public_id, 'google_campaign' => $row['campaign'] ?? null,
                    'submitted' => $row['submitted'] ?? null], JSON_THROW_ON_ERROR),
                'last_activity_at' => now(),
            ]);
            DB::table('lead_activities')->insert($base + [
                'lead_id' => $lead, 'public_id' => (string) Str::ulid(), 'activity_type' => 'lead_created',
                'subject' => 'Imported from '.$label, 'activity_at' => now(),
            ]);
            app(LeadNotificationService::class)->changed($lead);

            // The first sync is historical. Never send a welcome message for a backfill.
            if ($mobile && $source->synced_at && ! empty($source->options['message'])) {
                $customer = DB::table('leads')->where('id', $lead)->value('customer_id');
                $person = DB::table('customers')->where('id', $customer)->where('business_id', $business)
                    ->whereNull('deleted_at')->whereNull('whatsapp_opt_out_at')->lockForUpdate()->first();
                $consent = array_key_exists('consent', $row)
                    ? in_array(Str::lower($row['consent']), ['yes', 'true'], true)
                    : (bool) $person?->whatsapp_opt_in;
                if ($person && $consent && $person->mobile === $mobile && $person->mobile_country_code === $country) {
                    if (! $person->whatsapp_opt_in) {
                        DB::table('customers')->where('id', $customer)->update(['whatsapp_opt_in' => true, 'whatsapp_opt_in_at' => now()]);
                    }
                    $at = now()->addMinutes(5);
                    DB::table('lead_followups')->insert($base + [
                        'lead_id' => $lead, 'assigned_to' => $connection->connected_by, 'created_by' => $connection->connected_by,
                        'followup_type' => 'whatsapp', 'scheduled_at' => $at, 'status' => 'scheduled',
                        'auto_reply_enabled' => true, 'auto_reply_status' => 'scheduled',
                        'auto_reply_message' => $source->options['message'], 'request_key' => 'google:'.$lead.':'.$source->options['revision'],
                        'notes' => 'Welcome message for a new '.$label.' enquiry.',
                    ]);
                    app(FollowupService::class)->syncNext($lead);

                    return 'scheduled';
                }
            }

            return 'created';
        });
    }

    private function mobile(string $country, string $raw): ?string
    {
        if (! preg_match('/^\+?[0-9 ()-]+$/D', $raw)) {
            return null;
        }
        $digits = preg_replace('/\D+/', '', $raw);
        $prefix = substr($country, 1);
        if (str_starts_with($raw, '+')) {
            if (! str_starts_with($digits, $prefix)) {
                return null;
            }
            $digits = substr($digits, strlen($prefix));
        } elseif (str_starts_with($digits, $prefix) && strlen($digits) > 10) {
            $digits = substr($digits, strlen($prefix));
        }

        return strlen($prefix.$digits) <= 15 && MobileNumber::valid($country, $digits) ? $digits : null;
    }
}
