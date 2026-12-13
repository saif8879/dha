<?php

namespace App\Services\Voice;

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
        DB::table('obd_dlr_events')->where('campaign_id', $campaignId)->whereNull('processed_at')
            ->orderBy('id')->chunkById(200, function ($events) use ($campaignId) {
                foreach ($events as $event) {
                    DB::transaction(function () use ($campaignId, $event) {
                        $row = DB::table('obd_recipients')->where('campaign_id', $campaignId)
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
                        // Never let an earlier call event overwrite an already received final report.
                        if (! $row->hangup_time || ($updates['hangup_time'] && $updates['hangup_time'] >= $row->hangup_time)) {
                            DB::table('obd_recipients')->where('id', $row->id)->update($updates);
                            $campaign = DB::table('obd_campaigns')->where('id', $campaignId)->first(['business_id', 'name']);
                            app(CallSummaryService::class)->campaignCall((int) $campaign->business_id, $campaign->name, DB::table('obd_recipients')->find($row->id));
                        }
                        DB::table('obd_dlr_events')->where('id', $event->id)->update(['processed_at' => now()]);
                    });
                }
            });
    }
}
