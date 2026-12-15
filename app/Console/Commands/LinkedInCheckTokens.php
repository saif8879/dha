<?php

namespace App\Console\Commands;

use App\Models\LinkedInConnection;
use App\Services\LinkedIn\LinkedInApiException;
use App\Services\LinkedIn\LinkedInNotifier;
use App\Services\LinkedIn\LinkedInOAuthService;
use Illuminate\Console\Command;

/** Daily: warns before LinkedIn sign-ins expire (60 days without refresh tokens) and marks expired ones. */
final class LinkedInCheckTokens extends Command
{
    protected $signature = 'linkedin:check-tokens {--introspect : Also ask LinkedIn whether each token is still active}';

    protected $description = 'Warn about expiring LinkedIn connections and flag those that need reconnecting';

    public function handle(LinkedInOAuthService $oauth): int
    {
        $expired = 0;
        $warned = 0;
        LinkedInConnection::where('status', 'connected')->whereNotNull('expires_at')->orderBy('id')->chunkById(100, function ($connections) use ($oauth, &$expired, &$warned) {
            foreach ($connections as $connection) {
                if ($connection->expires_at->isPast() && ! $connection->refresh_token) {
                    $oauth->markReconnect($connection, 'The LinkedIn sign-in expired after 60 days. Reconnect the account to keep publishing.');
                    $expired++;

                    continue;
                }
                if ($connection->expires_at->lt(now()->addDays(7)) && ! $connection->refresh_token && ! $connection->expiry_warned_at) {
                    $connection->update(['expiry_warned_at' => now()]);
                    LinkedInNotifier::connection($connection, 'expiring', 'LinkedIn sign-in expires soon',
                        $connection->name.' must be reconnected before '.$connection->expires_at->copy()->setTimezone('Asia/Kolkata')->format('d M Y').'. Scheduled posts after that date will fail.');
                    $warned++;
                }
                if ($this->option('introspect') && LinkedInOAuthService::configured()) {
                    try {
                        if (! $oauth->healthCheck($connection)['active']) {
                            LinkedInNotifier::connection($connection, 'revoked', 'LinkedIn access was removed', $connection->fresh()->last_error ?? 'Reconnect the LinkedIn account.');
                        }
                    } catch (LinkedInApiException $e) {
                        report($e);
                    }
                }
            }
        });
        $this->line("expired=$expired warned=$warned");

        return self::SUCCESS;
    }
}
