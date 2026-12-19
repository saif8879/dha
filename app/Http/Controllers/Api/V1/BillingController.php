<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Api\ApiEndpointService;
use App\Services\Billing\CheckoutService;
use App\Services\Billing\PlanCatalogService;
use App\Services\Billing\OrderSettlementService;
use App\Services\Billing\BundleCheckout;
use App\Services\Billing\BillingAccount;
use App\Services\Billing\BillingCountry;
use App\Services\Billing\PackageGst;
use App\Services\Billing\MonthlyBundle;
use App\Services\Billing\PlanChanges;
use App\Services\Payments\RazorpayWebhook;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class BillingController extends Controller
{
    public function __construct(private readonly ApiEndpointService $endpoints) {}

    public function getPlans(Request $request): Response
    {
        $business = $request->attributes->get('business');
        $currentPlanId = $business ? DB::table('subscriptions')->where('business_id', $business->id)->whereIn('status', ['active', 'trialing'])->latest('id')->value('plan_id') : null;
        $plans = DB::table('plans')->where('is_active', true)->orderBy('sort_order')->get()->map(function ($plan) use ($currentPlanId) {
            $features = DB::table('plan_features')->join('features', 'features.id', '=', 'plan_features.feature_id')->where('plan_features.plan_id', $plan->id)->get(['features.code', 'features.name', 'features.unit', 'plan_features.is_enabled', 'plan_features.limit_value', 'plan_features.config']);
            $priceUsd = in_array($plan->code, MonthlyBundle::checkoutCodes(), true)
                ? MonthlyBundle::price($plan->code, 'USD') : $plan->price_usd_minor;

            return ['public_id' => $plan->public_id, 'code' => $plan->code, 'name' => $plan->name, 'description' => $plan->description, 'billing_interval' => $plan->billing_interval, 'price_minor' => $plan->price_minor, 'price_usd_minor' => $priceUsd, 'currency' => $plan->currency, 'trial_days' => $plan->trial_days, 'is_featured' => (bool) $plan->is_featured, 'is_current' => $plan->id === $currentPlanId, 'features' => $features];
        });
        return ApiResponse::success($plans, 'Plans loaded');
    }

    public function getBusinessesPlanUsage(Request $request): Response
    {
        return $this->endpoints->execute($request, 176);
    }

    public function createBusinessesSubscriptionPreviewChange(Request $request, BundleCheckout $bundle): Response
    {
        $this->ownerAccount($request);
        $businessId = (int) $request->attributes->get('business')->id;
        $data = $request->validate($this->packageRules());
        $plan = $this->packagePlan($data['plan_id']);
        $currency = $this->billingCurrency($request, $businessId, $data['currency'] ?? null);

        return ApiResponse::success($bundle->packagePreview($businessId, $plan->code, $currency, (array) ($data['add_ons'] ?? []), $data['coupon_code'] ?? null), 'Price calculated');
    }

    public function createBusinessesSubscriptionChange(Request $request, CheckoutService $checkout, BundleCheckout $bundle): Response
    {
        // Monthly Bundle: the free trial starts at once (once per account). Launch, Grow and Scale are paid first,
        // in INR or USD, with optional add-ons. Empire is sold by quote only. Nothing paid is ever activated for free.
        $business = $request->attributes->get('business');
        $this->ownerAccount($request);
        $data = $request->validate($this->packageRules() + [
            'idempotency_key' => 'nullable|string|max:100', 'quote' => 'nullable|string|max:2048',
        ]);
        $plan = $this->packagePlan($data['plan_id']);
        if ($plan->code === PlanCatalogService::TRIAL) {
            $subscription = app(OrderSettlementService::class)->activatePlan((int) $business->id, $plan, (int) $request->user()->id, 'direct');

            return ApiResponse::success(['public_id' => $subscription->public_id, 'status' => $subscription->status, 'plan' => $plan->code, 'gateway_required' => false], 'Subscription changed');
        }
        $key = (string) ($request->header('Idempotency-Key') ?: ($data['idempotency_key'] ?? ''));
        abort_if($key === '', 422, 'Idempotency-Key header is required.');
        $currency = $this->billingCurrency($request, (int) $business->id, $data['currency'] ?? null);
        $built = $bundle->packageOrder((int) $business->id, (string) $plan->code, $currency, (array) ($data['add_ons'] ?? []), $key, $data['coupon_code'] ?? null, $data['quote'] ?? null);
        $built['order']['order_number'] = 'SUB-'.Str::upper(substr(hash('sha256', $business->id.'|'.$key), 0, 20));
        if ($checkout->available()) {
            [$order, $payment] = $checkout->open((int) $business->id, (int) $request->user()->id, $key, $built['order'], $built['meta']);

            return ApiResponse::success([
                'order_public_id' => $order->public_id, 'status' => $order->status, 'plan' => $plan->code, 'currency' => $order->currency, 'total_minor' => (int) $order->total_minor,
                'gateway_required' => true, 'provider' => $payment->provider,
                'checkout_url' => $checkout->url($order, $payment, $request->user(), $built['purpose']),
            ], 'Your plan changes after verified payment.', 202);
        }
        $order = $checkout->request((int) $business->id, (int) $request->user()->id, $built['order']);

        return ApiResponse::success(['order_public_id' => $order->public_id, 'status' => $order->status, 'plan' => $plan->code, 'currency' => $order->currency, 'total_minor' => (int) $order->total_minor, 'gateway_required' => true],
            'Plan change request created. Your plan changes only after verified payment.', 202);
    }

    /**
     * The currency this business pays in: rupees with 18% GST in India, US dollars without GST elsewhere.
     * Older apps let people pick a currency; a different one is refused, never swapped behind their back.
     */
    private function billingCurrency(Request $request, int $businessId, ?string $asked): string
    {
        $currency = app(BillingCountry::class)->currency($request, $businessId);
        if ($asked !== null && $asked !== $currency) {
            throw ValidationException::withMessages(['currency' => $currency === 'INR'
                ? 'This business is billed in India, so it pays in rupees with 18% GST. Choose INR and try again.'
                : 'This business is billed outside India, so it pays in US dollars without GST. Choose USD and try again.']);
        }

        return $currency;
    }

    private function packageRules(): array
    {
        return ['plan_id' => 'required|string|max:64', 'coupon_code' => 'nullable|string|max:50',
            'currency' => 'nullable|in:INR,USD', 'add_ons' => 'nullable|array:users,whatsapp_numbers,branches',
            'add_ons.*' => 'nullable|integer|min:0|max:500'];
    }

    private function packagePlan(string $id): object
    {
        $plan = DB::table('plans')->where(fn ($query) => $query->where('public_id', $id)->orWhere('code', $id))->where('is_active', true)->first();
        abort_unless($plan, 422, 'Plan is unavailable.');

        return $plan;
    }

    public function getBusinessesCredits(Request $request): Response
    {
        $business = $request->attributes->get('business');
        // Monthly Bundle: one wallet for the whole account. The whole-credit fields stay for older app versions.
        $balance = app(\App\Services\Billing\BundleWallet::class)->balance((int) $business->id);
        $account = $balance['account'];
        $wallet = DB::table('credit_wallets')->where('business_id', $account->mainBusinessId)->first();
        $summary = $wallet ? collect((array) $wallet)->except(['id', 'business_id', 'cycle_key'])->all() : ['balance' => 0, 'reserved_balance' => 0, 'lifetime_purchased' => 0, 'lifetime_consumed' => 0];
        $summary['balance'] = max(0, (int) ($summary['balance'] ?? 0));
        $credits = fn (int $units) => \App\Services\Billing\MonthlyBundle::credits($units, true);
        $summary['credits'] = [
            'available' => $credits($balance['available']), 'included' => $credits($balance['included']), 'purchased' => $credits($balance['purchased']),
            'reserved' => $credits($balance['reserved']), 'allowance' => $credits($balance['allowance']), 'allowance_used_percent' => $balance['used_percent'],
        ];
        $summary['package'] = ['code' => $account->live() ? $account->planCode : null, 'name' => $account->packageName(), 'currency' => $account->currency(),
            'period_end' => $account->live() ? $account->subscription->current_period_end : null];
        // How new purchases are billed: the billing address decides, as on the website.
        $currency = app(BillingCountry::class)->currency($request, (int) $business->id);
        $summary['billing'] = ['country' => BillingCountry::of((int) $business->id), 'currency' => $currency,
            'gst_percent' => $currency === 'INR' ? PackageGst::RATE_PERCENT : 0];
        $usage = DB::table('ai_generations')->where('business_id', $business->id)
            ->whereNotNull('branch_id')->where('status', 'completed')
            ->selectRaw('branch_id, COALESCE(SUM(credits_charged), 0) as credits_consumed')
            ->groupBy('branch_id')->pluck('credits_consumed', 'branch_id');
        $summary['scope'] = 'account_shared';
        $summary['business'] = ['public_id' => $business->public_id, 'name' => $business->name];
        $summary['branches'] = DB::table('branches')->where('business_id', $business->id)
            ->whereNull('deleted_at')->where('status', 'active')->orderByDesc('is_head_office')->orderBy('name')
            ->get(['id', 'public_id', 'name', 'code', 'is_head_office'])->map(fn ($branch) => [
                'public_id' => $branch->public_id, 'name' => $branch->name, 'code' => $branch->code,
                'is_head_office' => (bool) $branch->is_head_office,
                'available_credits' => $summary['balance'],
                'credits_consumed' => (int) ($usage[$branch->id] ?? 0),
                'wallet_mode' => 'account_shared',
            ])->values();
        return ApiResponse::success($summary, 'Credit wallet loaded');
    }

    public function getBusinessesCreditTransactions(Request $request): Response
    {
        $business = $request->attributes->get('business');
        $walletIds = DB::table('credit_wallets')->whereIn('business_id', \App\Services\Billing\BillingAccount::forBusiness((int) $business->id)->businessIds)->pluck('id');
        $rows = DB::table('credit_transactions')->whereIn('wallet_id', $walletIds)->orderByDesc('created_at')->paginate(max(1, min(100, $request->integer('limit', 20))));
        return ApiResponse::success(collect($rows->items())->map(fn ($r) => collect((array) $r)->except(['id', 'business_id', 'wallet_id', 'created_by'])->all())->values(), 'Credit transactions loaded', 200, ['pagination' => ['current_page' => $rows->currentPage(), 'last_page' => $rows->lastPage(), 'total' => $rows->total()]]);
    }

    public function getCreditPacks(Request $request): Response
    {
        return ApiResponse::success(DB::table('credit_packs')->where('is_active', true)->orderBy('sort_order')->get()->map(fn ($p) => collect((array) $p)->except('id')->all())->values(), 'Credit packs loaded');
    }

    public function createBusinessesOrdersPaymentSession(Request $request, CheckoutService $checkout): Response
    {
        $order = $this->requestedOrder($request);
        $payment = DB::table('payments')->where('order_id', $order->id)->where('provider', 'razorpay')->first();
        if ($payment) {
            abort_unless((int) $order->user_id === (int) $request->user()->id, 403);

            return ApiResponse::success(['order_id' => $order->public_id, 'provider' => $payment->provider,
                'checkout_url' => $checkout->url($order, $payment, $request->user(), 'Dhanode '.$order->order_number),
            ], 'Proceed to secure payment');
        }

        return $this->endpoints->execute($request, 183);
    }

    private function requestedOrder(Request $request): object
    {
        return DB::table('orders')->where('business_id', $request->attributes->get('business')->id)
            ->where('public_id', $request->route('order'))->firstOrFail();
    }

    public function getBusinessesOrders(Request $request): Response
    {
        $order = $this->requestedOrder($request);
        $payment = DB::table('payments')->where('order_id', $order->id)->latest('id')->first();

        return ApiResponse::success(['order_id' => $order->public_id, 'order_status' => $order->status,
            'payment_status' => $payment?->status, 'provider' => $payment?->provider,
            'completed' => $order->status === 'paid', 'failed' => in_array($order->status, ['failed', 'cancelled', 'expired'], true),
        ], 'Payment status loaded');
    }

    public function createWebhooksPayments(Request $request, RazorpayWebhook $razorpay): Response
    {
        if ($request->route('provider') === 'razorpay') {
            $razorpay->handle($request->getContent(), (string) $request->header('X-Razorpay-Signature'));

            return ApiResponse::success(null, 'Webhook processed');
        }

        return $this->endpoints->execute($request, 185);
    }

    public function getBusinessesSubscription(Request $request): Response
    {
        return $this->endpoints->execute($request, 186);
    }

    /** Refund and Cancellation Policy, section 1: the package stays until the paid period ends, then stops. Owner only. */
    public function createBusinessesSubscriptionCancel(Request $request, PlanChanges $changes): Response
    {
        $data = $request->validate(['reason' => 'nullable|string|max:500']);
        $subscription = $changes->cancel($this->ownerAccount($request), (int) $request->user()->id, $data['reason'] ?? null);

        return ApiResponse::success(['public_id' => $subscription->public_id, 'status' => $subscription->status, 'cancelled_at' => $subscription->cancelled_at, 'ends_at' => $subscription->ends_at],
            'Your package is cancelled. You keep it until the paid period ends and you will not be charged again.');
    }

    public function createBusinessesSubscriptionResume(Request $request, PlanChanges $changes): Response
    {
        $subscription = $changes->resume($this->ownerAccount($request), (int) $request->user()->id);

        return ApiResponse::success(['public_id' => $subscription->public_id, 'status' => $subscription->status, 'cancelled_at' => null, 'ends_at' => null], 'Your package will continue.');
    }

    private function ownerAccount(Request $request): BillingAccount
    {
        $account = BillingAccount::forBusiness((int) $request->attributes->get('business')->id);
        abort_unless((int) $request->user()->id === $account->ownerId, 403, 'Only the account owner can change the package.');

        return $account;
    }

    public function getBusinessesInvoices(Request $request): Response
    {
        return $this->endpoints->execute($request, 189);
    }

    public function getBusinessesInvoices2(Request $request): Response
    {
        return $this->endpoints->execute($request, 190);
    }

    public function getBusinessesInvoicesDownload(Request $request): Response
    {
        return $this->endpoints->execute($request, 191);
    }
}
