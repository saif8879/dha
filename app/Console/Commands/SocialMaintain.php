<?php

namespace App\Console\Commands;

use App\Models\SocialConnection;
use App\Models\SocialWebhookEvent;
use App\Services\Social\SocialEntitlements;
use App\Services\Social\SocialNotifier;
use App\Services\Social\SocialOAuthService;
use Illuminate\Console\Command;

/**
 * Hourly: refreshes Instagram and Threads sign-ins before they expire (60-day tokens, refreshable after 24 hours),
 * warns when a refresh keeps failing, marks expired accounts, and removes old webhook items (privacy: 30 days).
 */
class SocialMaintain extends Command
{
    protected $signature = 'social:maintain';

    protected $description = 'Refresh Instagram and Threads tokens, flag expired accounts and prune webhook history';

    public function handle(SocialOAuthService $oauth): int
    {
        $refreshed = $failed = 0;
        SocialConnection::where('status', 'connected')->whereNotNull('expires_at')->where('expires_at', '<=', now()->addDays(10))
            ->where(fn ($q) => $q->whereNull('token_refreshed_at')->orWhere('token_refreshed_at', '<=', now()->subDay()))
            ->orderBy('expires_at')->limit(200)->get()->each(function (SocialConnection $c) use ($oauth, &$refreshed, &$failed) {
                if ($c->expires_at->isPast()) {
                    $oauth->markReconnect($c, 'The sign-in expired. Reconnect the account.');
                    $failed++;

                    return;
                }
                if ($oauth->refresh($c)) {
                    $refreshed++;

                    return;
                }
                $failed++;
                if ($c->fresh()->status === 'connected' && (! $c->expiry_warned_at || $c->expiry_warned_at->lt(now()->subDays(3)))) {
                    $c->forceFill(['expiry_warned_at' => now()])->save();
                    SocialNotifier::connection($c, 'expiring', SocialEntitlements::label($c->provider).' sign-in expires soon',
                        '@'.($c->username ?: $c->name).' expires on '.$c->expires_at->toFormattedDateString().'. Reconnect it to keep publishing.');
                }
            });
        $pruned = SocialWebhookEvent::where('received_at', '<', now()->subDays(30))->delete();
        $this->info("Refreshed {$refreshed}, needing attention {$failed}, pruned {$pruned} webhook item(s).");

        return self::SUCCESS;
    }
}
