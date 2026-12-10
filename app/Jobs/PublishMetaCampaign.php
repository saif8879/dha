<?php

namespace App\Jobs;

use App\Services\Meta\MetaMarketingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class PublishMetaCampaign implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public array $backoff = [30, 120, 600];

    public function __construct(public int $operationId) {}

    public function handle(MetaMarketingService $meta): void
    {
        $operation = DB::table('meta_operations')->where('id', $this->operationId)->first();
        if (! $operation || $operation->status === 'completed') return;
        DB::table('meta_operations')->where('id', $operation->id)->update(['status' => 'processing', 'attempts' => DB::raw('attempts + 1'), 'started_at' => now(), 'error_message' => null, 'updated_at' => now()]);
        try {
            $campaign = DB::table('ad_campaigns')->where('id', $operation->campaign_id)->firstOrFail();
            if ($campaign->provider_campaign_id) {
                DB::table('meta_operations')->where('id', $operation->id)->update(['status' => 'completed', 'provider_response' => json_encode(['id' => $campaign->provider_campaign_id, 'reconciled' => true]), 'completed_at' => now(), 'updated_at' => now()]);
                return;
            }
            $account = DB::table('ad_accounts')->where('id', $campaign->ad_account_id)->where('status', 'active')->first();
            $social = $account ? DB::table('social_accounts')->where('id', $account->social_account_id)->where('status', 'connected')->first() : null;
            abort_unless($social, 422, 'The selected Meta account is disconnected. Reconnect Facebook.');
            abort_if($social->token_expires_at && now()->greaterThan($social->token_expires_at), 422, 'Meta authorization expired. Reconnect Facebook.');
            $response = Http::asForm()->post($meta->graph('/act_'.Str::after((string) $account->provider_ad_account_id, 'act_').'/campaigns'), [
                'name' => $campaign->name, 'objective' => $campaign->objective, 'status' => 'PAUSED',
                'special_ad_categories' => '[]', 'access_token' => Crypt::decryptString($social->access_token_encrypted),
            ]);
            if ($response->failed()) throw new \RuntimeException('Meta rejected the campaign: '.$response->json('error.message', 'Unknown provider error'));
            DB::transaction(function () use ($campaign, $operation, $response) {
                DB::table('ad_campaigns')->where('id', $campaign->id)->update(['provider_campaign_id' => (string) $response->json('id'), 'status' => 'paused', 'published_at' => now(), 'last_synced_at' => now(), 'updated_at' => now()]);
                DB::table('meta_operations')->where('id', $operation->id)->update(['status' => 'completed', 'provider_response' => json_encode($response->json()), 'completed_at' => now(), 'updated_at' => now()]);
            });
        } catch (\Throwable $e) {
            DB::table('meta_operations')->where('id', $operation->id)->update(['status' => $this->attempts() >= $this->tries ? 'failed' : 'retrying', 'error_message' => Str::limit($e->getMessage(), 2000), 'updated_at' => now()]);
            throw $e;
        }
    }
}
