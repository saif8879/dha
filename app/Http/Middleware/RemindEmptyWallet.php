<?php

namespace App\Http\Middleware;

use App\Services\Notifications\CreditAlerts;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * When a business page opens and the wallet is already empty (for example the trial credits ended with no
 * usage to trigger an alert), the owner and admins get a "Top-up needed" alert, at most once a day each.
 * The wallet is checked at most every 30 minutes per business, so pages stay fast.
 */
class RemindEmptyWallet
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET') && ! $request->expectsJson() && $request->is('admin/*') && $request->hasSession()
            && $request->user() !== null && ($businessId = (int) $request->session()->get('active_business_id')) > 0
            && Cache::add('wallet-empty-check:'.$businessId, true, now()->addMinutes(30))
            && rescue(fn () => CreditAlerts::remindIfEmpty($businessId), 0) > 0) {
            // The bell in the header shows the new alert on this page already.
            $user = $request->user();
            View::share('webUnreadNotificationCount', DB::table('notifications')->where('notifiable_type', $user->getMorphClass())
                ->where('notifiable_id', (string) $user->getKey())->whereNull('read_at')->count());
        }

        return $next($request);
    }
}
