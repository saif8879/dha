<?php

namespace App\Jobs;

use App\Services\Voice\ObdDoNotCall;
use App\Services\Voice\ObdGateway;
use App\Services\Voice\ObdReports;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

class SendObdBatch implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 120;

    public function __construct(public int $batchId) {}

    public function handle(ObdGateway $gateway, ObdReports $reports): void
    {
        $claimed = DB::table('obd_batches')->where('id', $this->batchId)->where('status', 'queued')
            ->update(['status' => 'submitting', 'updated_at' => now()]);
        if (! $claimed) {
            return;
        }
        $batch = DB::table('obd_batches')->find($this->batchId);
        $campaign = DB::table('obd_campaigns')->find($batch->campaign_id);
        if (! $gateway->ready() || $campaign->status !== 'ready' || $campaign->end_date < now('Asia/Kolkata')->toDateString()) {
            DB::table('obd_batches')->where('id', $this->batchId)->update(['status' => 'failed', 'error' => 'Campaign is unavailable or expired.', 'updated_at' => now()]);
            DB::table('obd_recipients')->where('batch_id', $this->batchId)->where('status', 'queued')->update(['status' => 'failed']);
            $reports->notify((int) $campaign->business_id, ['type' => 'batch', 'status' => 'failed', 'batch' => $batch->public_id, 'campaign' => $campaign->public_id]);

            return;
        }
        $this->skipDoNotCall((int) $campaign->business_id);
        try {
            DB::table('obd_recipients')->where('batch_id', $this->batchId)->where('status', 'queued')->orderBy('id')
                ->chunkById(500, function ($rows) use ($gateway, $campaign, $reports) {
                    $ids = $rows->pluck('id')->all();
                    DB::table('obd_recipients')->whereIn('id', $ids)->update(['status' => 'submitting', 'updated_at' => now()]);
                    $response = $gateway->push($campaign->provider_campaign_id, $rows->pluck('phone')->all());
                    foreach ((array) ($response['data'] ?? []) as $result) {
                        $phone = ObdReports::phone((string) ($result['mobile'] ?? ''));
                        $tracking = $result['tracking_id'] ?? null;
                        if (! $phone || ! is_string($tracking) || $tracking === '' || strlen($tracking) > 255) {
                            continue;
                        }
                        DB::table('obd_recipients')->whereIn('id', $ids)->where('phone', $phone)
                            ->update(['status' => 'accepted', 'tracking_id' => $tracking, 'updated_at' => now()]);
                    }
                    DB::table('obd_recipients')->whereIn('id', $ids)->where('status', 'submitting')->update(['status' => 'unknown']);
                    $reports->reconcile($campaign->id);

                    // One provider request per job keeps large imports within the worker timeout.
                    return false;
                });
            $unknown = DB::table('obd_recipients')->where('batch_id', $this->batchId)->where('status', 'unknown')->exists();
            $remaining = DB::table('obd_recipients')->where('batch_id', $this->batchId)->where('status', 'queued')->exists();
            if (! $unknown && $remaining) {
                DB::transaction(function () {
                    DB::table('obd_batches')->where('id', $this->batchId)->update(['status' => 'queued', 'updated_at' => now()]);
                    self::dispatch($this->batchId)->afterCommit();
                });
                $reports->notify((int) $campaign->business_id, ['type' => 'batch', 'status' => 'queued', 'batch' => $batch->public_id, 'campaign' => $campaign->public_id]);

                return;
            }
            $status = $unknown ? 'needs_review' : 'submitted';
            DB::table('obd_batches')->where('id', $this->batchId)->update(['status' => $status, 'updated_at' => now()]);
            $reports->notify((int) $campaign->business_id, ['type' => 'batch', 'status' => $status, 'batch' => $batch->public_id, 'campaign' => $campaign->public_id]);
        } catch (\Throwable) {
            $this->markUncertain();
            $reports->notify((int) $campaign->business_id, ['type' => 'batch', 'status' => 'needs_review', 'batch' => $batch->public_id, 'campaign' => $campaign->public_id]);
        }
    }

    /** Numbers added to the do-not-call list after the batch was queued are left out at send time. */
    private function skipDoNotCall(int $businessId): void
    {
        $phones = DB::table('obd_recipients')->where('batch_id', $this->batchId)->where('status', 'queued')->pluck('phone')->all();
        $blocked = app(ObdDoNotCall::class)->blocked($businessId, $phones);
        if (! $blocked) {
            return;
        }
        $skipped = DB::table('obd_recipients')->where('batch_id', $this->batchId)->where('status', 'queued')
            ->whereIn('phone', array_keys($blocked))->update(['status' => 'skipped', 'outcome' => 'opt_out', 'updated_at' => now()]);
        DB::table('obd_batches')->where('id', $this->batchId)->increment('skipped_count', $skipped, ['updated_at' => now()]);
    }

    public function failed(?\Throwable $error): void
    {
        $this->markUncertain();
    }

    private function markUncertain(): void
    {
        DB::table('obd_batches')->where('id', $this->batchId)->where('status', 'submitting')->update([
            'status' => 'needs_review', 'error' => 'Provider confirmation is incomplete. Do not resend until support verifies the submission.', 'updated_at' => now(),
        ]);
        DB::table('obd_recipients')->where('batch_id', $this->batchId)->where('status', 'submitting')->update(['status' => 'unknown']);
    }
}
