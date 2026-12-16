<?php

namespace App\Services\Notifications;

use App\Models\User;
use App\Services\Auth\RbacService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Alerts for the business team inside Dhanode. Never sends anything to a customer. */
class MemberNotifier
{
    /** The alerts each person can switch on or off. Key = notification type. */
    public const EVENTS = [
        'new_lead' => ['New lead', 'A new lead reaches your business.'],
        'lead_assigned' => ['Lead assigned', 'A lead is given to an employee.'],
        'new_message' => ['Customer replied', 'A customer sends a new WhatsApp message.'],
        'lead_followup_reminder' => ['Follow-up due', 'A follow-up is coming up or is overdue.'],
        'low_credit_balance' => ['Low credit balance', 'Your AI credits are running low.'],
        'credit_allowance_used' => ['Included credits used', '80% and 100% of the credits included in your package this month are used.'],
        'credit_top_up_needed' => ['Top-up needed', 'AI replies are paused because the wallet has too few credits.'],
        'account_review' => ['Account review', 'The account has more businesses or customer records than its package includes.'],
        'lead_won' => ['Lead won', 'A lead is closed as won.'],
        'lead_status_changed' => ['Lead status changed', 'A lead moves to another status.'],
        'hot_lead' => ['Hot lead', 'A lead becomes hot.'],
        'warm_lead' => ['Warm lead', 'A lead becomes warm.'],
        'cold_lead' => ['Cold lead', 'A lead becomes cold.'],
        'linkedin_connection' => ['LinkedIn account changes', 'A LinkedIn account is connected, disconnected, expiring or must be reconnected.'],
        'linkedin_post_result' => ['LinkedIn post results', 'A LinkedIn post is published, fails, or needs a check on LinkedIn.'],
        'linkedin_post_upcoming' => ['LinkedIn post coming up', 'A scheduled LinkedIn post goes out soon.'],
        'linkedin_approval' => ['LinkedIn approval needed', 'AI-written LinkedIn posts wait for your approval.'],
        'linkedin_automation' => ['LinkedIn automation', 'LinkedIn automation is paused, resumed or has an empty queue.'],
    ];

    /** Every alert is on until the person switches it off. The newest choice wins, from the web or the app. */
    public static function wants(int $userId, ?int $businessId, string $type): bool
    {
        $choice = DB::table('notification_preferences')->where('user_id', $userId)->where('notification_type', $type)
            ->where(fn ($q) => $q->where('business_id', $businessId)->orWhereNull('business_id'))
            ->orderByRaw('CASE WHEN updated_at IS NULL THEN 1 ELSE 0 END')->orderByDesc('updated_at')->orderByDesc('id')->first();

        return ! $choice || $choice->in_app_enabled === null || filter_var($choice->in_app_enabled, FILTER_VALIDATE_BOOLEAN);
    }

    /** @param array<string, mixed> $data title, message and the links the app needs */
    public static function send(int $userId, ?int $businessId, string $type, array $data): bool
    {
        if (! self::wants($userId, $businessId, $type)) {
            return false;
        }

        return DB::table('notifications')->insert(['id' => (string) Str::uuid(), 'type' => $type, 'notifiable_type' => User::class,
            'notifiable_id' => (string) $userId, 'data' => json_encode($data, JSON_UNESCAPED_UNICODE), 'read_at' => null, 'created_at' => now(), 'updated_at' => now()]);
    }

    /** A customer wrote on WhatsApp. One unread alert per chat is enough, so a long chat does not fill the list. */
    public static function customerReplied(int $conversationId, ?string $text): void
    {
        $chat = DB::table('whatsapp_conversations as c')->join('whatsapp_contacts as w', 'w.id', '=', 'c.whatsapp_contact_id')
            ->leftJoin('leads as l', fn ($join) => $join->on('l.id', '=', 'c.lead_id')->whereNull('l.deleted_at'))
            ->join('businesses as b', 'b.id', '=', 'c.business_id')->where('c.id', $conversationId)
            ->first(['c.public_id', 'c.business_id', 'c.branch_id', 'c.assigned_to', 'l.assigned_to as lead_owner', 'l.public_id as lead_public_id',
                'w.profile_name', 'w.mobile', 'b.public_id as business_public_id']);
        if (! $chat) {
            return;
        }
        $responsible = array_filter([$chat->assigned_to, $chat->lead_owner]);
        $users = self::members($chat->business_id, $chat->branch_id, 'whatsapp.view')
            ->filter(fn ($member) => $responsible ? in_array($member->user_id, $responsible) : $member->administrator || in_array($member->role_code, ['branch_manager', 'sales_manager'], true));
        foreach ($users as $member) {
            $waiting = DB::table('notifications')->where('notifiable_type', User::class)->where('notifiable_id', (string) $member->user_id)
                ->where('type', 'new_message')->whereNull('read_at')->where('data', 'like', '%'.$chat->public_id.'%')->exists();
            if (! $waiting) {
                self::send($member->user_id, $chat->business_id, 'new_message', ['title' => 'Customer replied',
                    'message' => ($chat->profile_name ?: $chat->mobile ?: 'Customer').': '.(Str::limit(trim((string) $text), 120) ?: 'sent a file'),
                    'category' => 'whatsapp', 'conversation_id' => $chat->public_id, 'lead_id' => $chat->lead_public_id,
                    'business_id' => $chat->business_public_id, 'route' => '/whatsapp/chat/'.$chat->public_id, 'action_label' => 'Open chat']);
            }
        }
    }

    /**
     * Tells the owner and admins once when the balance falls to the low level (a share of the balance after
     * the latest top-up). It is sent again only after a new top-up is used down to that level.
     */
    public static function creditsUsed(int $businessId, int $before, int $after): void
    {
        $full = (int) DB::table('credit_transactions')->where('business_id', $businessId)->where('direction', 'credit')->latest('id')->value('balance_after');
        $low = (int) floor($full * (int) config('billing.low_credit_percent', 20) / 100);
        if ($low < 1 || $before <= $low || $after > $low) {
            return;
        }
        $business = DB::table('businesses')->where('id', $businessId)->value('public_id');
        foreach (self::members($businessId, null, 'billing.view')->where('administrator', true) as $member) {
            self::send($member->user_id, $businessId, 'low_credit_balance', ['title' => 'Low credit balance',
                'message' => number_format($after).' AI credits are left. Buy credits to keep AI images, videos and replies running.',
                'category' => 'billing', 'business_id' => $business, 'route' => '/billing/credits-usage', 'action_label' => 'Open wallet']);
        }
    }

    /** Monthly Bundle: the owner hears once per cycle at 80% and at 100% of the included credits. */
    public static function allowanceUsed(int $businessId, int $percent, int $usedUnits, int $allowanceUnits, string $package): void
    {
        $business = DB::table('businesses')->where('id', $businessId)->value('public_id');
        $amounts = \App\Services\Billing\MonthlyBundle::credits($usedUnits).' of '.\App\Services\Billing\MonthlyBundle::credits($allowanceUnits);
        $data = $percent >= 100
            ? ['title' => 'Included credits used up', 'message' => "You have used all {$amounts} credits included in {$package} this month. AI replies and images now use bought credits. Top up to keep them running."]
            : ['title' => "{$percent}% of included credits used", 'message' => "You have used {$amounts} credits included in {$package} this month. Bought credits are used after the included ones."];
        foreach (self::members($businessId, null, 'billing.view')->where('administrator', true) as $member) {
            self::send($member->user_id, $businessId, 'credit_allowance_used', $data + ['percent' => $percent,
                'category' => 'billing', 'business_id' => $business, 'route' => '/billing/credits-usage', 'action_label' => 'Open wallet']);
        }
    }

    /** An AI reply was not sent because the wallet is empty. At most one alert per business every six hours. */
    public static function creditsShortfall(int $businessId, int $availableUnits, int $requiredUnits): void
    {
        if (! \Illuminate\Support\Facades\Cache::add('credits-shortfall:'.$businessId, true, now()->addHours(6))) {
            return;
        }
        $business = DB::table('businesses')->where('id', $businessId)->value('public_id');
        $left = \App\Services\Billing\MonthlyBundle::credits($availableUnits);
        foreach (self::members($businessId, null, 'billing.view')->where('administrator', true) as $member) {
            self::send($member->user_id, $businessId, 'credit_top_up_needed', ['title' => 'Top up to keep AI replies running',
                'message' => "Only {$left} credits are left, so AI replies are paused and new chats wait for your team. Add credits to restart them.",
                'category' => 'billing', 'business_id' => $business, 'route' => '/billing/credits-usage', 'action_label' => 'Top up']);
        }
    }

    /** Active members who may use this part of the business, with their role. */
    public static function members(int $businessId, ?int $branchId, string $permission)
    {
        $owner = (int) DB::table('businesses')->where('id', $businessId)->value('owner_user_id');
        $rbac = app(RbacService::class);

        return DB::table('business_user as m')->join('users as u', 'u.id', '=', 'm.user_id')->join('roles as r', 'r.id', '=', 'm.role_id')
            ->where('m.business_id', $businessId)->where('m.employment_status', 'active')->where('u.status', 'active')
            ->get(['m.id', 'm.user_id', 'm.role_id', 'r.code as role_code', 'r.is_system'])
            ->each(function ($member) use ($owner): void {
                $member->administrator = (int) $member->user_id === $owner
                    || ($member->is_system && in_array($member->role_code, ['business_owner', 'owner', 'business_admin', 'admin'], true));
            })
            ->filter(function ($member) use ($rbac, $businessId, $branchId, $permission) {
                if ($member->administrator) {
                    return true;
                }
                $branches = DB::table('branch_user')->where('business_user_id', $member->id)->pluck('branch_id');
                if ($branchId && $branches->isNotEmpty() && ! $branches->contains($branchId)) {
                    return false;
                }

                return $rbac->allows($rbac->effectivePermissions($member->user_id, $businessId, $member->role_id, $branchId), $permission);
            })->values();
    }
}
