<?php

namespace App\Services\Crm;

use App\Services\Billing\BillingAccount;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Record visibility is independent of permission to open the Leads module. */
class LeadVisibility
{
    public function context(Request $request, int $businessId): array
    {
        $userId = $request->user()?->id;
        $key = "lead_visibility.$businessId.$userId";
        if ($request->attributes->has($key)) {
            return $request->attributes->get($key);
        }
        $membership = DB::table('business_user')->join('roles', 'roles.id', '=', 'business_user.role_id')
            ->where('business_user.business_id', $businessId)->where('business_user.user_id', $userId)
            ->where('business_user.employment_status', 'active')
            ->first(['business_user.id', 'roles.code', 'roles.is_system']);
        $owner = $userId && DB::table('businesses')->where('id', $businessId)->where('owner_user_id', $userId)->exists();
        $platformAdmin = $request->user()?->platform_role === 'super_admin';
        $administrator = $owner || $platformAdmin || ($membership?->is_system && in_array($membership->code, ['business_owner', 'owner', 'business_admin', 'admin'], true));
        $manager = $administrator || ($membership?->is_system && in_array($membership->code, ['branch_manager', 'sales_manager', 'manager'], true));
        // Monthly Bundle team access: on Launch ("Assigned leads") everyone except the owner and admins sees only their own leads.
        if ($manager && ! $administrator) {
            $account = BillingAccount::forBusiness($businessId);
            $manager = ! ($account->live() && $account->teamAccess() === 'assigned_leads');
        }
        $branches = $membership && ! $administrator
            ? DB::table('branch_user')->join('branches', 'branches.id', '=', 'branch_user.branch_id')
                ->where('branch_user.business_user_id', $membership->id)->where('branches.business_id', $businessId)
                ->whereNull('branches.deleted_at')->pluck('branches.id')->all()
            : [];
        $context = ['allowed' => (bool) ($membership || $owner || $platformAdmin), 'manager' => (bool) $manager, 'branches' => $branches];
        $request->attributes->set($key, $context);

        return $context;
    }

    public function apply(Builder $query, Request $request, int $businessId, string $alias = 'leads'): Builder
    {
        $context = $this->context($request, $businessId);
        $query->where("$alias.business_id", $businessId);
        if (! $context['allowed']) {
            return $query->whereRaw('1 = 0');
        }
        if (! $context['manager']) {
            $query->where("$alias.assigned_to", $request->user()->id);
        }
        if ($context['branches']) {
            $query->whereIn("$alias.branch_id", $context['branches']);
        }
        $branchId = $request->attributes->get('branch')?->id;
        if (! $branchId && $request->hasSession() && ! $request->is('api/*')) {
            $branchId = $request->session()->get('active_branch_id');
        }
        if ($branchId) {
            $query->where("$alias.branch_id", $branchId);
        }

        return $query;
    }

    public function assertVisible(Request $request, int $businessId, string $publicId): void
    {
        abort_unless($this->apply(DB::table('leads'), $request, $businessId)
            ->where('leads.public_id', $publicId)->whereNull('leads.deleted_at')->exists(), 404, 'Lead not found.');
    }
}
