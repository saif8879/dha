<?php

namespace App\Services\Voice;

use App\Jobs\SendObdBatch;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Runs every minute: releases sends that were scheduled for later, and queues another attempt for calls
 * that were not answered, as the campaign's retry settings allow.
 */
class ObdScheduler
{
    public function __construct(private readonly ObdDoNotCall $doNotCall, private readonly ObdReports $reports) {}

    /** @return array{scheduled: int, retries: int, expired: int} */
    public function run(): array
    {
        return ['scheduled' => $this->releaseScheduled(), 'retries' => $this->createRetries(), 'expired' => $this->expireLateBatches()];
    }

    /** Scheduled batches whose time has come are queued and sent. */
    public function releaseScheduled(): int
    {
        $released = 0;
        DB::table('obd_batches')->where('status', 'scheduled')->where('scheduled_at', '<=', now())->orderBy('id')->limit(50)->get()
            ->each(function ($batch) use (&$released): void {
                $claimed = DB::table('obd_batches')->where('id', $batch->id)->where('status', 'scheduled')->update(['status' => 'queued', 'updated_at' => now()]);
                if ($claimed) {
                    SendObdBatch::dispatch((int) $batch->id);
                    $released++;
                    $this->reports->notify((int) DB::table('obd_campaigns')->where('id', $batch->campaign_id)->value('business_id'), ['type' => 'batch', 'status' => 'queued', 'batch' => $batch->public_id]);
                }
            });

        return $released;
    }

    /** A scheduled send whose campaign has already ended is marked failed instead of calling late. */
    public function expireLateBatches(): int
    {
        $today = now('Asia/Kolkata')->toDateString();
        $late = DB::table('obd_batches')->join('obd_campaigns', 'obd_campaigns.id', '=', 'obd_batches.campaign_id')
            ->where('obd_batches.status', 'scheduled')->where('obd_campaigns.end_date', '<', $today)->pluck('obd_batches.id');
        if ($late->isEmpty()) {
            return 0;
        }
        DB::table('obd_recipients')->whereIn('batch_id', $late)->where('status', 'queued')->update(['status' => 'cancelled', 'updated_at' => now()]);

        return DB::table('obd_batches')->whereIn('id', $late)->update(['status' => 'failed', 'error' => 'The campaign ended before this scheduled send.', 'updated_at' => now()]);
    }

    /** Not-answered calls get another attempt once the campaign's waiting time has passed. */
    public function createRetries(): int
    {
        $today = now('Asia/Kolkata')->toDateString();
        $created = 0;
        $campaigns = DB::table('obd_campaigns')->where('status', 'ready')->where('retry_max_attempts', '>', 1)->where('end_date', '>=', $today)
            ->whereExists(fn ($q) => $q->selectRaw('1')->from('obd_recipients')->whereColumn('obd_recipients.campaign_id', 'obd_campaigns.id')
                ->where('obd_recipients.status', 'reported')->where('obd_recipients.outcome', 'not_answered')->whereNull('obd_recipients.retried_at')
                ->whereColumn('obd_recipients.attempt', '<', 'obd_campaigns.retry_max_attempts'))
            ->orderBy('id')->limit(20)->get();
        foreach ($campaigns as $campaign) {
            $due = DB::table('obd_recipients')->where('campaign_id', $campaign->id)->where('status', 'reported')->where('outcome', 'not_answered')
                ->whereNull('retried_at')->where('attempt', '<', $campaign->retry_max_attempts)
                ->where('dlr_received_at', '<=', now()->subMinutes(max((int) $campaign->retry_after_minutes, (int) config('obd.retry.min_minutes', 15))))
                ->orderBy('id')->limit(ObdAudience::MAX_RECIPIENTS)->get();
            if ($due->isEmpty()) {
                continue;
            }
            // One attempt at a time per number: an earlier retry still in flight blocks a newer one.
            $inFlight = DB::table('obd_recipients')->where('campaign_id', $campaign->id)->whereIn('phone', $due->pluck('phone'))
                ->whereIn('status', ['queued', 'submitting', 'accepted'])->pluck('phone')->flip();
            $blocked = $this->doNotCall->blocked((int) $campaign->business_id, $due->pluck('phone')->all());
            $retry = $due->reject(fn ($r) => isset($inFlight[$r->phone]) || isset($blocked[$r->phone]))->unique('phone')->values();
            DB::transaction(function () use ($campaign, $due, $retry, &$created): void {
                DB::table('obd_recipients')->whereIn('id', $due->pluck('id'))->update(['retried_at' => now(), 'updated_at' => now()]);
                if ($retry->isEmpty()) {
                    return;
                }
                $batchId = DB::table('obd_batches')->insertGetId(['public_id' => (string) Str::ulid(), 'campaign_id' => $campaign->id,
                    'request_key' => (string) Str::uuid(), 'status' => 'queued', 'kind' => 'retry', 'recipient_count' => $retry->count(),
                    'skipped_count' => $due->count() - $retry->count(), 'created_by' => $campaign->created_by, 'consent_confirmed_at' => now(),
                    'audience' => json_encode(['source' => 'retry', 'attempt' => (int) $retry->min('attempt') + 1]), 'created_at' => now(), 'updated_at' => now()]);
                foreach ($retry->chunk(500) as $chunk) {
                    DB::table('obd_recipients')->insert($chunk->map(fn ($r) => ['batch_id' => $batchId, 'campaign_id' => $campaign->id, 'phone' => $r->phone,
                        'name' => $r->name, 'customer_id' => $r->customer_id, 'lead_id' => $r->lead_id, 'attempt' => $r->attempt + 1, 'retry_of_id' => $r->id,
                        'status' => 'queued', 'created_at' => now(), 'updated_at' => now()])->all());
                }
                SendObdBatch::dispatch($batchId)->afterCommit();
                $created++;
            });
            $this->reports->notify((int) $campaign->business_id, ['type' => 'batch', 'status' => 'queued', 'kind' => 'retry', 'campaign' => $campaign->public_id]);
        }

        return $created;
    }
}
