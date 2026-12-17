<?php

namespace App\Services\Notifications;

use App\Models\User;
use App\Services\Billing\BillingAccount;
use App\Services\Billing\MonthlyBundle;
use Illuminate\Support\Facades\DB;

/**
 * Wallet alerts for the owner and admins of the account:
 * - "Low credit balance" when the spendable credits fall to the low mark (a share of the balance after the latest top-up);
 * - "Top-up needed" when there is not enough for one AI reply, so AI replies pause.
 * Each alert goes out once when the balance falls past its level. Credits added later reset it.
 * Only people who keep the alert switched on get it (MemberNotifier::send checks their choice).
 */
final class CreditAlerts
{
    public const NONE = 0;

    public const LOW = 1;

    public const EMPTY = 2;

    /** Where the alert takes the person on the website. */
    public const TOP_UP_PATH = '/admin/billing-credits/buy-credit-pack';

    /**
     * Called inside the wallet transaction, after the balance changed (the wallet row is locked).
     * Saves the new level and, when the balance fell to a lower level, sends that alert after the commit.
     */
    public static function track(int $walletId): void
    {
        $wallet = DB::table('credit_wallets')->where('id', $walletId)->first();
        if (! $wallet) {
            return;
        }
        $level = self::level($wallet, self::available($wallet));
        $sent = (int) ($wallet->credit_alert_level ?? 0);
        if ($level === $sent) {
            return;
        }
        DB::table('credit_wallets')->where('id', $walletId)->update(['credit_alert_level' => $level]);
        if ($level > $sent) {
            DB::afterCommit(fn () => rescue(fn () => self::sendIfStill($walletId, $level)));
        }
    }

    /**
     * Sends after the commit, and only when the wallet is still at that level: at a new cycle the expired
     * credits and the fresh allowance are saved together, and that must not look like an empty wallet.
     */
    private static function sendIfStill(int $walletId, int $level): void
    {
        $wallet = DB::table('credit_wallets')->where('id', $walletId)->first();
        if ($wallet && (int) $wallet->credit_alert_level === $level) {
            self::notify((int) $wallet->business_id, $level, self::available($wallet));
        }
    }

    /**
     * A page load found the wallet already empty (for example the trial credits ended). The admins get a
     * "Top-up needed" alert unless they had one in the last 24 hours. Wallets that never had credits are skipped.
     */
    public static function remindIfEmpty(int $businessId): int
    {
        $account = BillingAccount::forBusiness($businessId);
        $wallet = DB::table('credit_wallets')->where('business_id', $account->mainBusinessId)->first();
        if (! $wallet || self::available($wallet) >= self::pauseUnits()) {
            return 0;
        }
        if (! DB::table('credit_transactions')->where('wallet_id', $wallet->id)->where('direction', 'credit')->exists()) {
            return 0;
        }
        DB::table('credit_wallets')->where('id', $wallet->id)->update(['credit_alert_level' => self::EMPTY]);

        return self::notify($account->mainBusinessId, self::EMPTY, self::available($wallet), now()->subDay());
    }

    /**
     * Sends the alert of $level to the owner and admins of every business in the account, once per person.
     * With $since, a person who already got this alert for the account after that time is skipped.
     */
    public static function notify(int $businessId, int $level, int $availableUnits, ?\DateTimeInterface $since = null): int
    {
        if (! in_array($level, [self::LOW, self::EMPTY], true)) {
            return 0;
        }
        $account = BillingAccount::forBusiness($businessId);
        $main = DB::table('businesses')->where('id', $account->mainBusinessId)->value('public_id');
        $type = $level === self::EMPTY ? 'credit_top_up_needed' : 'low_credit_balance';
        $left = MonthlyBundle::credits($availableUnits);
        $data = $level === self::EMPTY
            ? ['title' => 'Top-up needed', 'message' => "Your wallet has {$left} credits, so AI replies are paused and new chats go to your team. Top up to turn AI replies back on."]
            : ['title' => 'Low credit balance', 'message' => "Only {$left} credits are left in your wallet. Top up to keep AI replies, images and videos running."];
        $data += ['category' => 'billing', 'business_id' => $main, 'route' => '/billing/credits-usage', 'web_path' => self::TOP_UP_PATH, 'action_label' => 'Top up'];

        $handled = [];
        $sent = 0;
        // The business that holds the wallet first, then the other businesses of the same owner.
        $businesses = array_values(array_unique(array_merge([$account->mainBusinessId], $account->businessIds)));
        foreach ($businesses as $id) {
            foreach (MemberNotifier::members($id, null, 'billing.view')->where('administrator', true) as $member) {
                $userId = (int) $member->user_id;
                if (isset($handled[$userId])) {
                    continue;
                }
                $handled[$userId] = true;
                if ($since && self::recentlySent($userId, $type, (string) $main, $since)) {
                    continue;
                }
                $sent += MemberNotifier::send($userId, $id, $type, $data) ? 1 : 0;
            }
        }

        return $sent;
    }

    /** Credits that can be spent now, in wallet units (1 unit = 0.01 credit). */
    public static function available(object $wallet): int
    {
        return max(0, (int) $wallet->included_units + (int) $wallet->purchased_units - (int) $wallet->reserved_units);
    }

    /** Below this, AI replies pause: the price of one AI reply. */
    public static function pauseUnits(): int
    {
        return MonthlyBundle::rateUnits('ai_reply');
    }

    /** The low mark: a share (config billing.low_credit_percent) of the balance right after the latest credits were added. */
    public static function lowUnits(object $wallet): int
    {
        $last = DB::table('credit_transactions')->where('wallet_id', $wallet->id)->where('direction', 'credit')->latest('id')
            ->first(['included_after', 'purchased_after', 'balance_after']);
        if (! $last) {
            return 0;
        }
        $full = $last->included_after !== null ? (int) $last->included_after + (int) $last->purchased_after : (int) $last->balance_after * MonthlyBundle::UNITS_PER_CREDIT;

        return intdiv($full * max(0, (int) config('billing.low_credit_percent', 20)), 100);
    }

    private static function level(object $wallet, int $available): int
    {
        if ($available < self::pauseUnits()) {
            return self::EMPTY;
        }
        $low = self::lowUnits($wallet);

        return $low > 0 && $available <= $low ? self::LOW : self::NONE;
    }

    private static function recentlySent(int $userId, string $type, string $businessPublicId, \DateTimeInterface $since): bool
    {
        return DB::table('notifications')->where('notifiable_type', User::class)->where('notifiable_id', (string) $userId)
            ->where('type', $type)->where('created_at', '>=', $since)
            ->when($businessPublicId !== '', fn ($q) => $q->where('data', 'like', '%'.$businessPublicId.'%'))->exists();
    }
}
