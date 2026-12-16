<?php

namespace App\Http\Controllers\Web\Admin;

use App\Exceptions\InsufficientCreditsException;
use App\Services\Billing\OrderSettlementService;
use App\Services\Billing\MonthlyBundle;
use App\Services\Billing\BundleWallet;
use App\Services\Billing\BillingAccount;
use App\Services\Billing\AccountLimits;
use App\Http\Controllers\Controller;
use App\Services\Billing\CreditLedgerService;
use App\Services\Billing\CreditSourceReport;
use App\Services\Platform\PlatformAuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BusinessController extends Controller
{
    public function __construct(private readonly PlatformAuditLogger $audit) {}

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $status = $request->query('status');

        $query = DB::table('businesses')
            ->leftJoin('users', 'users.id', '=', 'businesses.owner_user_id')
            ->leftJoin('business_categories', 'business_categories.id', '=', 'businesses.category_id')
            ->leftJoin('languages', 'languages.id', '=', 'businesses.default_language_id')
            ->leftJoin('credit_wallets', 'credit_wallets.business_id', '=', 'businesses.id')
            ->whereNull('businesses.deleted_at');

        if ($q !== '') {
            $query->where(function ($y) use ($q) {
                $y->where('businesses.name', 'like', "%{$q}%")
                    ->orWhere('businesses.legal_name', 'like', "%{$q}%")
                    ->orWhere('businesses.email', 'like', "%{$q}%")
                    ->orWhere('businesses.phone', 'like', "%{$q}%")
                    ->orWhere('businesses.gst_number', 'like', "%{$q}%")
                    ->orWhere('users.name', 'like', "%{$q}%")
                    ->orWhere('users.email', 'like', "%{$q}%")
                    ->orWhere('businesses.public_id', 'like', "%{$q}%");
            });
        }

        if ($status && in_array($status, ['active', 'suspended', 'inactive'], true)) {
            $query->where('businesses.status', $status);
        }

        $businesses = $query->select([
            'businesses.*',
            'users.name as owner_name',
            'users.email as owner_email',
            'users.mobile as owner_mobile',
            'users.mobile_country_code as owner_mobile_country_code',
            'business_categories.name as category_name',
            'languages.name as language_name',
            'credit_wallets.balance',
        ])
        ->selectSub(DB::table('branches')->selectRaw('count(*)')->whereColumn('branches.business_id', 'businesses.id')->whereNull('deleted_at'), 'branch_count')
        ->selectSub(DB::table('business_user')->selectRaw('count(*)')->whereColumn('business_user.business_id', 'businesses.id')->where('employment_status', 'active'), 'member_count')
        ->selectSub(DB::table('leads')->selectRaw('count(*)')->whereColumn('leads.business_id', 'businesses.id')->whereNull('deleted_at'), 'lead_count')
        ->selectSub(DB::table('customers')->selectRaw('count(*)')->whereColumn('customers.business_id', 'businesses.id')->whereNull('deleted_at'), 'customer_count')
        ->selectSub(DB::table('whatsapp_accounts')->selectRaw('count(*)')->whereColumn('whatsapp_accounts.business_id', 'businesses.id')->whereNull('deleted_at'), 'whatsapp_count')
        ->latest('businesses.created_at')
        ->paginate(25)
        ->withQueryString();

        $stats = [
            'total' => DB::table('businesses')->whereNull('deleted_at')->count(),
            'active' => DB::table('businesses')->whereNull('deleted_at')->where('status', 'active')->count(),
            'suspended' => DB::table('businesses')->whereNull('deleted_at')->where('status', 'suspended')->count(),
            'inactive' => DB::table('businesses')->whereNull('deleted_at')->where('status', 'inactive')->count(),
        ];

        return view('admin-panel.businesses.index', compact('businesses', 'q', 'status', 'stats'));
    }

    public function show(string $business)
    {
        $business = DB::table('businesses')->where('public_id', $business)->whereNull('deleted_at')->first();
        abort_unless($business, 404);
        $branches = DB::table('branches')->where('business_id', $business->id)->whereNull('deleted_at')->get();
        $members = DB::table('business_user')->join('users', 'users.id', '=', 'business_user.user_id')->join('roles', 'roles.id', '=', 'business_user.role_id')->where('business_user.business_id', $business->id)->get(['users.name', 'users.email', 'users.mobile', 'roles.name as role', 'business_user.employment_status']);
        $wallet = DB::table('credit_wallets')->where('business_id', $business->id)->first();
        app(CreditSourceReport::class)->addTo(collect([$wallet])->filter());
        $creditHistory = DB::table('credit_transactions')->leftJoin('users', 'users.id', '=', 'credit_transactions.created_by')
            ->where('credit_transactions.business_id', $business->id)->orderByDesc('credit_transactions.id')->limit(15)
            ->get(['credit_transactions.*', 'users.name as actor_name']);

        $account = BillingAccount::forBusiness((int) $business->id);
        $bundle = ['account' => $account, 'balance' => app(BundleWallet::class)->balance((int) $business->id), 'limits' => app(AccountLimits::class)->summary($account),
            'reviews' => DB::table('account_limit_reviews')->where('owner_user_id', $account->ownerId)->orderByDesc('id')->get()];

        return view('admin-panel.businesses.show', compact('business', 'branches', 'members', 'wallet', 'creditHistory', 'bundle'));
    }

    /**
     * Starts Empire for the account from the quote agreed with sales: price, credits and limits as agreed.
     * Payment for Empire is collected by the sales team; this only records the agreed package.
     */
    public function startEmpire(Request $request, string $business)
    {
        $d = $request->validate([
            'currency' => 'required|in:INR,USD', 'price' => 'required|numeric|min:0|max:100000000|decimal:0,2', 'included_credits' => 'required|numeric|min:0|max:100000000|decimal:0,2',
            'users' => 'required|integer|min:1|max:100000', 'whatsapp_numbers' => 'required|integer|min:0|max:10000', 'businesses' => 'required|integer|min:1|max:10000',
            'branches' => 'required|integer|min:1|max:100000', 'customer_records' => 'required|integer|min:1|max:1000000000',
            'team_access' => 'required|in:assigned_leads,manager_view,owner_overview', 'support' => 'required|in:email,chat_and_email,priority',
            'quote_reference' => 'required|string|max:80', 'reason' => 'required|string|min:10|max:500',
        ]);
        $row = DB::table('businesses')->where('public_id', $business)->whereNull('deleted_at')->first();
        abort_unless($row, 404);
        $plan = DB::table('plans')->where('code', 'empire')->first();
        abort_unless($plan, 422, 'The Empire package is missing. Run the database migrations.');
        $quote = [
            'reference' => $d['quote_reference'], 'currency' => $d['currency'], 'price_minor' => (int) round($d['price'] * 100),
            'included_credits' => number_format((float) $d['included_credits'], 2, '.', ''),
            'limits' => array_map('intval', array_intersect_key($d, array_flip(MonthlyBundle::RESOURCES))),
            'team_access' => $d['team_access'], 'support' => $d['support'], 'agreed_by' => (int) $request->user()->id, 'agreed_at' => now()->toIso8601String(),
        ];
        DB::transaction(function () use ($request, $row, $plan, $quote, $d): void {
            $before = BillingAccount::forBusiness((int) $row->id)->subscription;
            $subscription = app(OrderSettlementService::class)->activatePlan((int) $row->id, $plan, (int) $request->user()->id, 'quote', $d['currency']);
            $meta = json_decode((string) $subscription->metadata, true) ?: [];
            DB::table('subscriptions')->where('id', $subscription->id)->update(['metadata' => json_encode(['quote' => $quote] + $meta), 'updated_at' => now()]);
            app(BundleWallet::class)->refresh((int) $row->id);
            $this->audit->record($request, 'platform.billing.empire_started', 'Business', $row->public_id, ['plan_id' => $before->plan_id ?? null], ['plan' => 'empire', 'quote' => $quote], $d['reason']);
        });

        return back()->with('success', 'Empire is active for this account with the agreed quote '.$d['quote_reference'].'.');
    }

    /** Closes an account-limit review after sales has spoken with the customer. */
    public function resolveLimitReview(Request $request, string $business, int $review)
    {
        $d = $request->validate(['note' => 'required|string|min:5|max:500']);
        $row = DB::table('businesses')->where('public_id', $business)->whereNull('deleted_at')->first();
        abort_unless($row, 404);
        $updated = DB::table('account_limit_reviews')->where('id', $review)->where('owner_user_id', $row->owner_user_id)->where('status', 'open')
            ->update(['status' => 'resolved', 'resolved_at' => now(), 'resolved_by' => $request->user()->id, 'note' => $d['note'], 'updated_at' => now()]);
        abort_unless($updated, 404);
        $this->audit->record($request, 'platform.billing.limit_review_resolved', 'Business', $row->public_id, ['review' => $review, 'status' => 'open'], ['status' => 'resolved'], $d['note']);

        return back()->with('success', 'Review closed.');
    }

    public function status(Request $request, string $business)
    {
        $d = $request->validate(['status' => 'required|in:active,suspended,inactive', 'reason' => 'required|string|min:10|max:500', 'confirm_target' => 'required|string']);
        $row = DB::table('businesses')->where('public_id', $business)->whereNull('deleted_at')->first();
        abort_unless($row, 404);
        abort_unless(hash_equals($row->name, $d['confirm_target']), 422, 'Confirmation must match the business name.');
        DB::transaction(function () use ($request, $row, $d) {
            DB::table('businesses')->where('id', $row->id)->update(['status' => $d['status'], 'updated_at' => now()]);
            $this->audit->record($request, 'platform.business.status', 'Business', $row->public_id, ['status' => $row->status], ['status' => $d['status']], $d['reason']);
        });

        return back()->with('success', 'Business status updated and audited.');
    }

    public function adjustCredits(Request $request, CreditLedgerService $ledger, string $business)
    {
        $d = $request->validate([
            'action' => 'required|in:add,remove',
            'credits' => 'required|numeric|min:0.01|max:1000000|decimal:0,2',
            'reason' => 'required|string|min:10|max:500',
            'idempotency_key' => 'required|string|max:64',
        ]);
        $row = DB::table('businesses')->where('public_id', $business)->whereNull('deleted_at')->first();
        abort_unless($row, 404);
        // Monthly Bundle: credits are kept to two decimals.
        $credits = ($d['action'] === 'add' ? '' : '-').number_format((float) $d['credits'], 2, '.', '');
        try {
            $result = DB::transaction(function () use ($request, $ledger, $row, $credits, $d): array {
                $result = $ledger->adjust((int) $row->id, $credits, (int) $request->user()->id, $d['reason'], $d['idempotency_key']);
                if ($result['applied']) {
                    $this->audit->record($request, 'platform.credits.adjusted', 'Business', $row->public_id, ['balance' => $result['before']], ['balance' => $result['after'], 'change' => $credits], $d['reason']);
                }

                return $result;
            });
        } catch (InsufficientCreditsException) {
            throw ValidationException::withMessages(['credits' => 'This business does not have that many free credits. Credits held by running jobs cannot be removed.']);
        }

        return back()->with('success', $result['applied']
            ? 'Credits updated and audited. New balance: '.number_format($result['after']).' credits.'
            : 'This change was already saved. Nothing was added twice.');
    }

    public function branches(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $status = $request->query('status');
        $businessId = $request->query('business_id');

        $query = DB::table('branches')
            ->join('businesses', 'businesses.id', '=', 'branches.business_id')
            ->leftJoin('users as managers', 'managers.id', '=', 'branches.manager_user_id')
            ->leftJoin('branch_addresses', function ($join) {
                $join->on('branch_addresses.branch_id', '=', 'branches.id')
                    ->where('branch_addresses.is_primary', 1);
            })
            ->whereNull('branches.deleted_at')
            ->whereNull('businesses.deleted_at');

        $filterBusiness = null;
        if ($businessId) {
            if (is_numeric($businessId)) {
                $query->where('branches.business_id', $businessId);
                $filterBusiness = DB::table('businesses')->where('id', $businessId)->first();
            } else {
                $query->where('businesses.public_id', $businessId);
                $filterBusiness = DB::table('businesses')->where('public_id', $businessId)->first();
            }
        }

        if ($q !== '') {
            $query->where(function ($y) use ($q) {
                $y->where('branches.name', 'like', "%{$q}%")
                    ->orWhere('branches.code', 'like', "%{$q}%")
                    ->orWhere('branches.email', 'like', "%{$q}%")
                    ->orWhere('branches.phone', 'like', "%{$q}%")
                    ->orWhere('branches.public_id', 'like', "%{$q}%")
                    ->orWhere('businesses.name', 'like', "%{$q}%")
                    ->orWhere('managers.name', 'like', "%{$q}%")
                    ->orWhere('managers.email', 'like', "%{$q}%");
            });
        }

        if ($status && in_array($status, ['active', 'inactive'], true)) {
            $query->where('branches.status', $status);
        }

        $branches = $query->select([
            'branches.*',
            'businesses.name as business_name',
            'businesses.public_id as business_public_id',
            'managers.name as manager_name',
            'managers.email as manager_email',
            'managers.mobile as manager_mobile',
            'branch_addresses.line1 as address_line1',
            'branch_addresses.postal_code as address_postal_code',
        ])
        ->selectSub(DB::table('branch_user')->selectRaw('count(*)')->whereColumn('branch_user.branch_id', 'branches.id'), 'assigned_staff_count')
        ->latest('branches.created_at')
        ->paginate(25)
        ->withQueryString();

        $statsQuery = DB::table('branches')->whereNull('deleted_at');
        if ($filterBusiness) {
            $statsQuery->where('business_id', $filterBusiness->id);
        }

        $stats = [
            'total' => (clone $statsQuery)->count(),
            'active' => (clone $statsQuery)->where('status', 'active')->count(),
            'inactive' => (clone $statsQuery)->where('status', 'inactive')->count(),
            'head_offices' => (clone $statsQuery)->where('is_head_office', 1)->count(),
        ];

        return view('admin-panel.branches.index', compact('branches', 'q', 'status', 'businessId', 'filterBusiness', 'stats'));
    }

    public function branchShow(string $branch)
    {
        $row = DB::table('branches')
            ->join('businesses', 'businesses.id', '=', 'branches.business_id')
            ->leftJoin('users as managers', 'managers.id', '=', 'branches.manager_user_id')
            ->leftJoin('branch_addresses', function ($join) {
                $join->on('branch_addresses.branch_id', '=', 'branches.id')
                    ->where('branch_addresses.is_primary', 1);
            })
            ->where(is_numeric($branch) ? 'branches.id' : 'branches.public_id', $branch)
            ->whereNull('branches.deleted_at')
            ->select([
                'branches.*',
                'businesses.name as business_name',
                'businesses.public_id as business_public_id',
                'managers.name as manager_name',
                'managers.email as manager_email',
                'managers.mobile as manager_mobile',
                'branch_addresses.line1 as address_line1',
                'branch_addresses.line2 as address_line2',
                'branch_addresses.postal_code as address_postal_code',
            ])
            ->selectSub(DB::table('branch_user')->selectRaw('count(*)')->whereColumn('branch_user.branch_id', 'branches.id'), 'assigned_staff_count')
            ->first();

        abort_unless($row, 404);

        $employees = DB::table('branch_user')
            ->join('users', 'users.id', '=', 'branch_user.user_id')
            ->leftJoin('business_user', function ($join) use ($row) {
                $join->on('business_user.user_id', '=', 'users.id')
                    ->where('business_user.business_id', $row->business_id);
            })
            ->leftJoin('roles', 'roles.id', '=', 'business_user.role_id')
            ->where('branch_user.branch_id', $row->id)
            ->select([
                'users.id',
                'users.public_id',
                'users.name',
                'users.email',
                'users.mobile',
                'users.status as user_status',
                'roles.name as role_name',
                'branch_user.created_at as assigned_at',
            ])
            ->get();

        return view('admin-panel.branches.show', ['branch' => $row, 'employees' => $employees]);
    }

    public function branchEmployees(Request $request, string $branch)
    {
        $row = DB::table('branches')
            ->join('businesses', 'businesses.id', '=', 'branches.business_id')
            ->where(is_numeric($branch) ? 'branches.id' : 'branches.public_id', $branch)
            ->whereNull('branches.deleted_at')
            ->select(['branches.*', 'businesses.name as business_name', 'businesses.public_id as business_public_id'])
            ->first();

        abort_unless($row, 404);

        $q = trim((string) $request->query('q'));

        $query = DB::table('branch_user')
            ->join('users', 'users.id', '=', 'branch_user.user_id')
            ->leftJoin('business_user', function ($join) use ($row) {
                $join->on('business_user.user_id', '=', 'users.id')
                    ->where('business_user.business_id', $row->business_id);
            })
            ->leftJoin('roles', 'roles.id', '=', 'business_user.role_id')
            ->where('branch_user.branch_id', $row->id);

        if ($q !== '') {
            $query->where(function ($sq) use ($q) {
                $sq->where('users.name', 'like', "%{$q}%")
                    ->orWhere('users.email', 'like', "%{$q}%")
                    ->orWhere('users.mobile', 'like', "%{$q}%")
                    ->orWhere('users.public_id', 'like', "%{$q}%")
                    ->orWhere('roles.name', 'like', "%{$q}%");
            });
        }

        $employees = $query->select([
            'users.id',
            'users.public_id',
            'users.name',
            'users.email',
            'users.mobile',
            'users.mobile_country_code',
            'users.status as user_status',
            'users.platform_role',
            'roles.name as role_name',
            'branch_user.created_at as assigned_at',
        ])
        ->paginate(25)
        ->withQueryString();

        return view('admin-panel.branches.employees', ['branch' => $row, 'employees' => $employees, 'q' => $q]);
    }
}
