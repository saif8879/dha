<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Api\ApiEndpointService;
use App\Services\Billing\CheckoutService;
use App\Services\Payments\RazorpayWebhook;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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
            return ['public_id' => $plan->public_id, 'code' => $plan->code, 'name' => $plan->name, 'description' => $plan->description, 'billing_interval' => $plan->billing_interval, 'price_minor' => $plan->price_minor, 'currency' => $plan->currency, 'trial_days' => $plan->trial_days, 'is_featured' => (bool) $plan->is_featured, 'is_current' => $plan->id === $currentPlanId, 'features' => $features];
        });
        return ApiResponse::success($plans, 'Plans loaded');
    }

    public function getBusinessesPlanUsage(Request $request): Response
    {
        return $this->endpoints->execute($request, 176);
    }

    public function createBusinessesSubscriptionPreviewChange(Request $request): Response
    {
        return $this->endpoints->execute($request, 177);
    }

    public function createBusinessesSubscriptionChange(Request $request, CheckoutService $checkout): Response
    {
        // SECURITY FIX: this endpoint used to switch the business to ANY paid plan for free
        // ("gateway_bypassed"). Now only a free plan (price 0) is activated directly; a paid plan
        // only creates a pending-payment order, the same way the web billing page works.
        $business = $request->attributes->get('business');
        $data = $request->validate(['plan_id' => 'required|string|max:64', 'idempotency_key' => 'nullable|string|max:100']);
        $plan = DB::table('plans')->where(fn ($query) => $query->where('public_id', $data['plan_id'])->orWhere('code', $data['plan_id']))->where('is_active', true)->first();
        abort_unless($plan, 422, 'Plan is unavailable.');
        if ((int) $plan->price_minor > 0) {
            $key = (string) ($request->header('Idempotency-Key') ?: ($data['idempotency_key'] ?? ''));
            abort_if($key === '', 422, 'Idempotency-Key header is required.');
            $orderNumber = 'SUB-'.Str::upper(substr(hash('sha256', $business->id.'|'.$key), 0, 20));
            if ($checkout->provider() === 'razorpay') {
                [$order, $payment] = $checkout->open((int) $business->id, (int) $request->user()->id, $key, [
                    'plan_id' => $plan->id, 'order_number' => $orderNumber, 'order_type' => 'subscription_change',
                    'subtotal_minor' => $plan->price_minor, 'discount_minor' => 0, 'total_minor' => $plan->price_minor,
                    'currency' => $plan->currency,
                ], ['plan_code' => $plan->code]);

                return ApiResponse::success([
                    'order_public_id' => $order->public_id, 'status' => $order->status, 'plan' => $plan->code,
                    'gateway_required' => true, 'provider' => $payment->provider,
                    'checkout_url' => $checkout->url($order, $payment, $request->user(), 'Dhanode '.$plan->name.' plan'),
                ], 'Your plan changes after verified payment.', 202);
            }
            $order = DB::transaction(function () use ($request, $business, $plan, $orderNumber) {
                $existing = DB::table('orders')->where('order_number', $orderNumber)->lockForUpdate()->first();
                if ($existing) {
                    return $existing;
                }
                DB::table('orders')->insert(['public_id' => (string) Str::ulid(), 'business_id' => $business->id, 'user_id' => $request->user()->id, 'plan_id' => $plan->id, 'order_number' => $orderNumber, 'order_type' => 'subscription_change', 'subtotal_minor' => $plan->price_minor, 'tax_minor' => 0, 'discount_minor' => 0, 'total_minor' => $plan->price_minor, 'currency' => $plan->currency, 'status' => 'pending_payment', 'created_at' => now(), 'updated_at' => now()]);

                return DB::table('orders')->where('order_number', $orderNumber)->first();
            });

            return ApiResponse::success(['order_public_id' => $order->public_id, 'status' => $order->status, 'plan' => $plan->code, 'gateway_required' => true], 'Plan change request created. Your plan changes only after verified payment.', 202);
        }
        $subscription = DB::transaction(function () use ($request, $business, $plan) {
            $current = DB::table('subscriptions')->where('business_id', $business->id)->latest('id')->lockForUpdate()->first();
            // A free TRIAL plan can be taken once, only by a business that never had a plan
            // (otherwise the trial could be restarted again and again).
            abort_if((int) ($plan->trial_days ?? 0) > 0 && $current, 409, 'The free trial can be used only once.');
            if ($current) {
                DB::table('subscription_changes')->insert(['subscription_id' => $current->id, 'old_plan_id' => $current->plan_id, 'new_plan_id' => $plan->id, 'change_type' => 'direct', 'effective_at' => now(), 'proration_amount_minor' => 0, 'requested_by' => $request->user()->id, 'metadata' => json_encode(['free_plan' => true]), 'created_at' => now(), 'updated_at' => now()]);
                DB::table('subscriptions')->where('id', $current->id)->update(['plan_id' => $plan->id, 'provider' => 'direct', 'status' => 'active', 'starts_at' => $current->starts_at ?: now(), 'current_period_start' => now(), 'current_period_end' => now()->addMonth(), 'cancelled_at' => null, 'ends_at' => null, 'auto_renew' => false, 'updated_at' => now()]);
                return DB::table('subscriptions')->where('id', $current->id)->first();
            }
            $periodEnd = (int) ($plan->trial_days ?? 0) > 0 ? now()->addDays((int) $plan->trial_days) : now()->addMonth();
            $id = DB::table('subscriptions')->insertGetId(['public_id' => (string) Str::ulid(), 'business_id' => $business->id, 'plan_id' => $plan->id, 'provider' => 'direct', 'status' => 'active', 'starts_at' => now(), 'current_period_start' => now(), 'current_period_end' => $periodEnd, 'auto_renew' => false, 'metadata' => json_encode(['free_plan' => true]), 'created_at' => now(), 'updated_at' => now()]);
            return DB::table('subscriptions')->where('id', $id)->first();
        });
        return ApiResponse::success(['public_id' => $subscription->public_id, 'status' => $subscription->status, 'plan' => $plan->code, 'gateway_required' => false], 'Subscription changed');
    }

    public function getBusinessesCredits(Request $request): Response
    {
        $business = $request->attributes->get('business');
        $wallet = DB::table('credit_wallets')->where('business_id', $business->id)->first();
        $summary = $wallet ? collect((array) $wallet)->except(['id', 'business_id'])->all() : ['balance' => 0, 'reserved_balance' => 0, 'lifetime_purchased' => 0, 'lifetime_consumed' => 0];
        $summary['balance'] = max(0, (int) ($summary['balance'] ?? 0));
        $usage = DB::table('ai_generations')->where('business_id', $business->id)
            ->whereNotNull('branch_id')->where('status', 'completed')
            ->selectRaw('branch_id, COALESCE(SUM(credits_charged), 0) as credits_consumed')
            ->groupBy('branch_id')->pluck('credits_consumed', 'branch_id');
        $summary['scope'] = 'business_shared';
        $summary['business'] = ['public_id' => $business->public_id, 'name' => $business->name];
        $summary['branches'] = DB::table('branches')->where('business_id', $business->id)
            ->whereNull('deleted_at')->where('status', 'active')->orderByDesc('is_head_office')->orderBy('name')
            ->get(['id', 'public_id', 'name', 'code', 'is_head_office'])->map(fn ($branch) => [
                'public_id' => $branch->public_id, 'name' => $branch->name, 'code' => $branch->code,
                'is_head_office' => (bool) $branch->is_head_office,
                'available_credits' => $summary['balance'],
                'credits_consumed' => (int) ($usage[$branch->id] ?? 0),
                'wallet_mode' => 'business_shared',
            ])->values();
        return ApiResponse::success($summary, 'Credit wallet loaded');
    }

    public function getBusinessesCreditTransactions(Request $request): Response
    {
        $business = $request->attributes->get('business');
        $rows = DB::table('credit_transactions')->where('business_id', $business->id)->orderByDesc('created_at')->paginate(max(1, min(100, $request->integer('limit', 20))));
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

    public function createBusinessesSubscriptionCancel(Request $request): Response
    {
        return $this->endpoints->execute($request, 187);
    }

    public function createBusinessesSubscriptionResume(Request $request): Response
    {
        return $this->endpoints->execute($request, 188);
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
