<?php

namespace App\Http\Controllers\Web\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Services\Billing\CheckoutCoupons;
use App\Services\WebParity\ListsPlatformRecords;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PlansRevenueController extends Controller
{
    use ListsPlatformRecords;

    // 207: Features Master
    public function featuresMaster(): View
    {
        $rows = DB::table('features')->orderBy('name')->orderBy('id')->select('id', 'name', 'code', 'feature_type', 'unit', 'description')->paginate(25)
            ->through(fn ($row) => $this->labels($row, ['feature_type']));

        return $this->platformPage('Plan Features', 'Features a plan can include.', $rows,
            ['name' => 'Feature', 'code' => 'Code', 'feature_type' => 'Type', 'unit' => 'Counted in', 'description' => 'Details'],
            ['Plans' => route('platform-admin.plans.index')], 'Open a plan to see and change which features it includes.');
    }

    // 208: Subscriptions. The old "subscription override" address of one business opens this list for that business.
    public function subscriptions(Request $request): View
    {
        $business = $request->query('business');
        $rows = DB::table('subscriptions')->leftJoin('businesses', 'businesses.id', '=', 'subscriptions.business_id')->leftJoin('plans', 'plans.id', '=', 'subscriptions.plan_id')
            ->when(is_string($business) && $business !== '', fn ($query) => $query->where(ctype_digit($business) ? 'businesses.id' : 'businesses.public_id', $business))->orderByDesc('subscriptions.id')
            ->select('subscriptions.id', 'businesses.name as business_name', 'businesses.public_id as business_public_id', 'plans.name as plan_name', 'subscriptions.status', 'subscriptions.current_period_start', 'subscriptions.current_period_end', 'subscriptions.auto_renew')->paginate(25)->withQueryString()
            ->through(fn ($row) => $this->switches($this->labels($this->dates($row, ['current_period_start', 'current_period_end']), ['status']), ['auto_renew']));

        return $this->platformPage('Subscriptions', 'Plans businesses are subscribed to.', $rows,
            ['business_name' => 'Business', 'plan_name' => 'Plan', 'status' => 'Status', 'current_period_start' => 'From', 'current_period_end' => 'Until', 'auto_renew' => 'Auto-renew'],
            ['Changes' => route('super-admin.plans-revenue.subscription-changes'), 'Payments' => route('super-admin.plans-revenue.payments')], null, [],
            ['name' => 'platform-admin.businesses.show', 'key' => 'business_public_id', 'label' => 'Open business']);
    }

    // 209: Subscription Changes
    public function subscriptionChanges(): View
    {
        $rows = DB::table('subscription_changes')->leftJoin('subscriptions', 'subscriptions.id', '=', 'subscription_changes.subscription_id')->leftJoin('businesses', 'businesses.id', '=', 'subscriptions.business_id')
            ->leftJoin('plans as old_plans', 'old_plans.id', '=', 'subscription_changes.old_plan_id')->leftJoin('plans as new_plans', 'new_plans.id', '=', 'subscription_changes.new_plan_id')->orderByDesc('subscription_changes.id')
            ->select('subscription_changes.id', 'subscription_changes.effective_at', 'businesses.name as business_name', 'old_plans.name as old_plan', 'new_plans.name as new_plan', 'subscription_changes.change_type')->paginate(25)
            ->through(fn ($row) => $this->labels($this->dates($row, ['effective_at']), ['change_type']));

        return $this->platformPage('Subscription Changes', 'When a business moved from one plan to another.', $rows,
            ['effective_at' => 'Date', 'business_name' => 'Business', 'old_plan' => 'Old plan', 'new_plan' => 'New plan', 'change_type' => 'Made through'],
            ['Subscriptions' => route('super-admin.plans-revenue.subscriptions')]);
    }

    // 211: Payments
    public function payments(): View
    {
        return $this->paymentList('Payments', 'Payments of all businesses, newest first.', false);
    }

    // 216: Failed Payment Monitor
    public function failedPaymentMonitor(): View
    {
        return $this->paymentList('Failed Payments', 'Payments that did not go through.', true);
    }

    private function paymentList(string $title, string $subtitle, bool $onlyFailed): View
    {
        $rows = DB::table('payments')->leftJoin('businesses', 'businesses.id', '=', 'payments.business_id')->leftJoin('orders', 'orders.id', '=', 'payments.order_id')
            ->when($onlyFailed, fn ($query) => $query->where('payments.status', 'failed'))->orderByDesc('payments.id')
            ->select('payments.id', 'payments.created_at', 'businesses.name as business_name', 'orders.order_number', 'orders.public_id as order_public_id', 'payments.amount_minor', 'payments.currency', 'payments.provider', 'payments.status', 'payments.failure_reason')->paginate(25)
            ->through(function ($row) {
                $row->amount = $this->money($row->amount_minor, $row->currency);

                return $this->labels($this->dates($row, ['created_at']), ['provider', 'status']);
            });

        return $this->platformPage($title, $subtitle, $rows,
            ['created_at' => 'Date', 'business_name' => 'Business', 'order_number' => 'Order', 'amount' => 'Amount', 'provider' => 'Paid through', 'status' => 'Status'] + ($onlyFailed ? ['failure_reason' => 'Reason'] : []),
            ['Orders' => route('platform-admin.orders.index'), 'Payment gateways' => route('super-admin.plans-revenue.payment-gateway-health')]
                + ($onlyFailed ? ['All payments' => route('super-admin.plans-revenue.payments')] : ['Failed payments' => route('super-admin.plans-revenue.failed-payment-monitor')]),
            null, [], ['name' => 'platform-admin.orders.show', 'key' => 'order_public_id', 'label' => 'Open order']);
    }

    // 213: Coupons
    public function coupons()
    {
        $coupons = DB::table('coupons')->orderByDesc('id')->get();
        $scopes = [CheckoutCoupons::PACKAGE => 'Monthly packages', CheckoutCoupons::CREDITS => 'Credit packs', CheckoutCoupons::BOTH => 'Both'];

        return view('super-admin.plans-revenue.coupons', compact('coupons', 'scopes'));
    }

    public function storeCoupon(Request $request)
    {
        $code = $request->input('code');
        if (is_string($code)) {
            $request->merge(['code' => Str::upper(trim($code))]);
        }
        $data = $request->validate([
            'code' => ['bail', 'required', 'string', 'max:50', function ($attribute, $value, $fail) {
                if (DB::table('coupons')->whereRaw('UPPER(code) = ?', [$value])->exists()) {
                    $fail('This coupon code is already in use.');
                }
            }],
            'name' => ['required', 'string', 'max:150'],
            'scope' => ['nullable', Rule::in([CheckoutCoupons::PACKAGE, CheckoutCoupons::CREDITS, CheckoutCoupons::BOTH])],
            'discount_value' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:100'],
            'minimum_order' => ['nullable', 'numeric', 'min:0'],
            'max_discount' => ['nullable', 'numeric', 'min:0'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'per_business_limit' => ['nullable', 'integer', 'min:1'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', Rule::when($request->filled('starts_at'), 'after:starts_at')],
        ]);

        DB::table('coupons')->insert([
            'code' => $data['code'], 'name' => $data['name'],
            'discount_type' => 'percentage', 'discount_value' => (int) floor((float) $data['discount_value']),
            'discount_basis_points' => (int) round(((float) $data['discount_value']) * 100),
            'minimum_order_minor' => (int) round(((float) ($data['minimum_order'] ?? 0)) * 100),
            'max_discount_minor' => filled($data['max_discount'] ?? null) ? (int) round(((float) $data['max_discount']) * 100) : null,
            'usage_limit' => $data['usage_limit'] ?? null, 'usage_count' => 0,
            'per_business_limit' => $data['per_business_limit'] ?? 1,
            'starts_at' => filled($data['starts_at'] ?? null) ? Carbon::parse($data['starts_at'])->toDateTimeString() : null,
            'expires_at' => filled($data['expires_at'] ?? null) ? Carbon::parse($data['expires_at'])->toDateTimeString() : null,
            'config' => json_encode(['scope' => $data['scope'] ?? CheckoutCoupons::PACKAGE]),
            'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);

        return back()->with('success', 'Coupon created successfully.');
    }

    public function toggleCoupon(int $coupon)
    {
        $record = DB::table('coupons')->where('id', $coupon)->firstOrFail();
        DB::table('coupons')->where('id', $coupon)->update(['is_active' => ! $record->is_active, 'updated_at' => now()]);

        return back()->with('success', 'Coupon status updated.');
    }

    // 214: Coupon Usage
    public function couponUsage(): View
    {
        $rows = DB::table('coupon_uses')->leftJoin('coupons', 'coupons.id', '=', 'coupon_uses.coupon_id')->leftJoin('businesses', 'businesses.id', '=', 'coupon_uses.business_id')->leftJoin('orders', 'orders.id', '=', 'coupon_uses.order_id')->orderByDesc('coupon_uses.id')
            ->select('coupon_uses.id', 'coupon_uses.used_at', 'coupons.code', 'businesses.name as business_name', 'orders.order_number', 'orders.currency', 'coupon_uses.discount_minor')->paginate(25)
            ->through(function ($row) {
                $row->discount = $this->money($row->discount_minor, $row->currency);

                return $this->dates($row, ['used_at']);
            });

        return $this->platformPage('Coupon Use', 'Orders that were paid with a coupon.', $rows,
            ['used_at' => 'Date', 'code' => 'Coupon', 'business_name' => 'Business', 'order_number' => 'Order', 'discount' => 'Discount'],
            ['Coupons' => route('super-admin.plans-revenue.coupons')]);
    }
}
