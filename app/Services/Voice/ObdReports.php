<?php

namespace App\Services\Voice;

use App\Events\VoiceCallingUpdated;
use App\Services\Crm\CallSummaryService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class ObdReports
{
    public static function phone(string $phone): ?string
    {
        $phone = preg_replace('/[\s()+-]/', '', $phone);
        if (strlen($phone) === 12 && str_starts_with($phone, '91')) {
            $phone = substr($phone, 2);
        } elseif (strlen($phone) === 11 && str_starts_with($phone, '0')) {
            $phone = substr($phone, 1);
        }

        return preg_match('/^[6-9][0-9]{9}$/', $phone) ? $phone : null;
    }

    public function receive(array $data): void
    {
        $campaign = DB::table('obd_campaigns')->where('provider_campaign_id', $data['campaign_id'])->first();
        abort_unless($campaign, 404, 'Campaign not found.');
        ksort($data);
        $hash = hash('sha256', json_encode($data));
        DB::table('obd_dlr_events')->insertOrIgnore([
            'event_hash' => $hash, 'campaign_id' => $campaign->id, 'tracking_id' => $data['tracking_id'],
            'payload' => json_encode($data), 'received_at' => now(),
        ]);
        $this->reconcile($campaign->id);
    }

    public function reconcile(int $campaignId): void
    {
        $campaign = DB::table('obd_campaigns')->where('id', $campaignId)->first(['id', 'public_id', 'business_id', 'name', 'key_actions']);
        if (! $campaign) {
            return;
        }
        $keyActions = ObdOutcomes::sanitizeKeyActions(json_decode($campaign->key_actions ?? '[]', true) ?: []);
        $changed = [];
        DB::table('obd_dlr_events')->where('campaign_id', $campaignId)->whereNull('processed_at')
            ->orderBy('id')->chunkById(200, function ($events) use ($campaign, $keyActions, &$changed) {
                foreach ($events as $event) {
                    DB::transaction(function () use ($campaign, $keyActions, $event, &$changed) {
                        $row = DB::table('obd_recipients')->where('campaign_id', $campaign->id)
                            ->where('tracking_id', $event->tracking_id)->lockForUpdate()->first();
                        if (! $row) {
                            return;
                        } // Early callbacks are replayed after push response persistence.
                        $data = json_decode($event->payload, true);
                        if (self::phone($data['phone']) !== $row->phone) {
                            return;
                        }
                        $updates = ['customer_status' => $data['customer_status'], 'user_input' => $data['user_input'] ?? null,
                            'bill_sec' => (int) ($data['bill_sec'] ?? 0), 'total_credit' => $data['total_credit'] ?? 0,
                            'additional_params' => json_encode($data['additional_params'] ?? []),
                            'dlr_received_at' => $event->received_at, 'status' => 'reported', 'updated_at' => now()];
                        foreach (['call_time', 'customer_answer_time', 'hangup_time'] as $field) {
                            try {
                                $updates[$field] = empty($data[$field]) ? null : CarbonImmutable::parse($data[$field], 'Asia/Kolkata')->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s');
                            } catch (\Throwable) {
                                $updates[$field] = null;
                            }
                        }
                        $updates['outcome'] = ObdOutcomes::resolve($updates['customer_status'], $updates['user_input'], $updates['bill_sec'], $updates['customer_answer_time'], $keyActions);
                        // Never let an earlier call event overwrite an already received final report.
                        if (! $row->hangup_time || ($updates['hangup_time'] && $updates['hangup_time'] >= $row->hangup_time)) {
                            DB::table('obd_recipients')->where('id', $row->id)->update($updates);
                            $recipient = DB::table('obd_recipients')->find($row->id);
                            if ($updates['outcome'] === 'opt_out') {
                                app(ObdDoNotCall::class)->add((int) $campaign->business_id, $row->phone, 'keypress', 'Pressed the do-not-call key during "'.$campaign->name.'"');
                            }
                            app(CallSummaryService::class)->campaignCall((int) $campaign->business_id, $campaign->name, $recipient);
                            $changed[] = ['phone' => $row->phone, 'outcome' => $updates['outcome'], 'status' => 'reported', 'attempt' => (int) $row->attempt];
                        }
                        DB::table('obd_dlr_events')->where('id', $event->id)->update(['processed_at' => now()]);
                    });
                }
            });
        if ($changed) {
            $this->notify((int) $campaign->business_id, ['type' => 'report', 'campaign' => $campaign->public_id, 'calls' => array_slice($changed, -20)]);
        }
    }

    /** Tells open AI Calling pages of this business that something changed. Never fails the caller. */
    public function notify(int $businessId, array $payload): void
    {
        if (config('broadcasting.default') === 'null' || config('broadcasting.default') === 'log') {
            return;
        }
        $publicId = DB::table('businesses')->where('id', $businessId)->value('public_id');
        if ($publicId) {
            VoiceCallingUpdated::dispatch((string) $publicId, $payload);
        }
    }
}
