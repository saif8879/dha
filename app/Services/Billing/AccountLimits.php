<?php

namespace App\Services\Billing;

use App\Services\Notifications\MemberNotifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Monthly Bundle limits, counted for the whole account (every business of the owner and all their branches).
 *
 * - Users (owner included), WhatsApp numbers and branches stop at the limit. More can be bought as add-ons.
 * - Businesses and customer records are never blocked: going over sends the account to review, with no extra fee.
 */
final class AccountLimits
{
    private const NAMES = [
        'users' => ['user login', 'user logins'], 'whatsapp_numbers' => ['WhatsApp number', 'WhatsApp numbers'], 'branches' => ['branch', 'branches'],
        'businesses' => ['business', 'businesses'], 'customer_records' => ['customer record', 'customer records'],
    ];

    /** @return array<string, int> */
    public function usage(BillingAccount $account): array
    {
        return array_combine(MonthlyBundle::RESOURCES, array_map(fn (string $resource) => $this->count($account, $resource), MonthlyBundle::RESOURCES));
    }

    /** @return array<int, array{resource: string, name: string, used: int, limit: int|null, add_on: bool, add_ons: int, over: bool}> */
    public function summary(BillingAccount $account): array
    {
        $usage = $this->usage($account);

        return array_map(fn (string $resource) => [
            'resource' => $resource, 'name' => ucfirst(self::NAMES[$resource][1]), 'used' => $usage[$resource], 'limit' => $account->limit($resource),
            'add_on' => MonthlyBundle::isAddOn($resource), 'add_ons' => $account->addOns()[$resource] ?? 0,
            'over' => $account->limit($resource) !== null && $usage[$resource] > $account->limit($resource),
        ], MonthlyBundle::RESOURCES);
    }

    /**
     * Stops a new user, WhatsApp number or branch past the limit, with a message that offers the add-on.
     * For businesses and customer records it never stops anything; it opens a review instead.
     */
    public function assertCanAdd(int $businessId, string $resource, int $adding = 1, string $field = 'limit'): void
    {
        $account = BillingAccount::forBusiness($businessId);
        // Limits come with a package. An account without a live package keeps what it has until one is chosen.
        if (! $account->live()) {
            return;
        }
        $limit = $account->limit($resource);
        if ($limit === null) {
            return;
        }
        $after = $this->count($account, $resource) + $adding;
        if ($after <= $limit) {
            return;
        }
        if (! MonthlyBundle::isAddOn($resource)) {
            $this->openReview($account, $resource, $limit, $after);

            return;
        }
        throw ValidationException::withMessages([$field => $this->message($account, $resource, $limit)]);
    }

    /** Daily: every account above its business or customer-record limit is listed for review. Returns how many. */
    public function reviewAll(): int
    {
        $found = 0;
        DB::table('businesses')->whereNull('deleted_at')->distinct()->orderBy('owner_user_id')->pluck('owner_user_id')->each(function ($owner) use (&$found): void {
            $first = (int) DB::table('businesses')->where('owner_user_id', $owner)->whereNull('deleted_at')->orderBy('id')->value('id');
            if (! $first) {
                return;
            }
            $account = BillingAccount::forBusiness($first);
            if (! $account->live()) {
                return;
            }
            foreach (array_filter(MonthlyBundle::RESOURCES, fn ($r) => ! MonthlyBundle::isAddOn($r)) as $resource) {
                $limit = $account->limit($resource);
                $used = $this->count($account, $resource);
                if ($limit !== null && $used > $limit) {
                    $this->openReview($account, $resource, $limit, $used);
                    $found++;
                }
            }
        });

        return $found;
    }

    public function message(BillingAccount $account, string $resource, int $limit): string
    {
        [$one, $many] = self::NAMES[$resource];
        $package = $account->live() ? $account->packageName() : 'your package';
        $text = 'You have used all '.MonthlyBundle::count($limit).' '.($limit === 1 ? $one : $many).' in '.$package.'.';
        if ($account->live() && ! $account->onTrial() && MonthlyBundle::isAddOn($resource) && $account->planCode !== 'empire') {
            $request = request();
            $currency = $request->routeIs('admin.*')
                ? app(BillingCountry::class)->currency($request, (int) session('active_business_id', $account->mainBusinessId))
                : $account->currency();
            $text .= ' Add another '.$one.' for '.MonthlyBundle::money(MonthlyBundle::addOnPrice($resource, $currency), $currency).' a month in Billing > Current plan, or move to a bigger package.';
        } else {
            $text .= ' Choose a package in Billing to add more.';
        }

        return $text;
    }

    private function count(BillingAccount $account, string $resource): int
    {
        $ids = $account->businessIds;

        return match ($resource) {
            'users' => $this->users($ids),
            'whatsapp_numbers' => DB::table('whatsapp_accounts')->whereIn('business_id', $ids)->whereNull('deleted_at')->where('connection_status', 'connected')->count(),
            'businesses' => count($ids),
            'branches' => DB::table('branches')->whereIn('business_id', $ids)->whereNull('deleted_at')->count(),
            'customer_records' => DB::table('customers')->whereIn('business_id', $ids)->whereNull('deleted_at')->count(),
        };
    }

    /** People with an active login in any business of the account (owner included), plus open invitations. */
    private function users(array $ids): int
    {
        $members = DB::table('business_user')->join('users', 'users.id', '=', 'business_user.user_id')->whereIn('business_user.business_id', $ids)
            ->where('business_user.employment_status', 'active')->where('users.status', 'active')->distinct()->pluck('business_user.user_id');
        $invited = DB::table('employee_invitations')->whereIn('business_id', $ids)->whereNull('accepted_at')
            ->whereNotIn('status', ['accepted', 'cancelled', 'revoked', 'expired', 'failed', 'declined'])
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))->get(['email', 'mobile']);
        $known = DB::table('users')->whereIn('id', $members)->get(['email', 'mobile']);
        $pending = $invited->reject(fn ($invite) => $known->contains(fn ($user) => ($invite->email && strcasecmp((string) $user->email, $invite->email) === 0) || ($invite->mobile && $user->mobile === $invite->mobile)))
            ->unique(fn ($invite) => strtolower((string) $invite->email).'|'.$invite->mobile);

        return $members->count() + $pending->count();
    }

    private function openReview(BillingAccount $account, string $resource, int $limit, int $used): void
    {
        $existing = DB::table('account_limit_reviews')->where('owner_user_id', $account->ownerId)->where('resource', $resource)->first();
        $values = ['business_id' => $account->mainBusinessId, 'limit_value' => $limit, 'usage_value' => $used, 'last_seen_at' => now(), 'updated_at' => now()];
        if ($existing && $existing->status === 'open') {
            DB::table('account_limit_reviews')->where('id', $existing->id)->update($values);

            return;
        }
        if ($existing) {
            DB::table('account_limit_reviews')->where('id', $existing->id)->update($values + ['status' => 'open', 'first_seen_at' => now(), 'resolved_at' => null, 'resolved_by' => null]);
        } else {
            DB::table('account_limit_reviews')->insert($values + ['owner_user_id' => $account->ownerId, 'resource' => $resource, 'status' => 'open', 'first_seen_at' => now(), 'created_at' => now()]);
        }
        rescue(fn () => MemberNotifier::send($account->ownerId, $account->mainBusinessId, 'account_review', [
            'title' => 'Your account is being reviewed',
            'message' => 'This account now has '.MonthlyBundle::count($used).' '.self::NAMES[$resource][1].', above the '.MonthlyBundle::count($limit).' in '.$account->packageName().'. Nothing is blocked and no fee is added. Our team will contact you about the right package.',
            'category' => 'billing', 'route' => '/billing/current-plan', 'action_label' => 'View package',
        ]));
    }
}
