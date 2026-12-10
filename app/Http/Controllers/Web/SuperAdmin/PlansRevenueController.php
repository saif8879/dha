<?php

namespace App\Http\Controllers\Web\SuperAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PlansRevenueController extends Controller
{
    // 205: Plans
    public function plans()
    {
        $plans = DB::table('plans')->get();
        return view('super-admin.plans-revenue.plans', compact('plans'));
    }

    // 206: Plan Features
    public function planFeatures()
    {
        $features = DB::table('plan_features')->get();
        return view('super-admin.plans-revenue.plan-features', compact('features'));
    }

    // 207: Features Master
    public function featuresMaster()
    {
        $features = DB::table('features')->get();
        return view('super-admin.plans-revenue.features-master', compact('features'));
    }

    // 208: Subscriptions
    public function subscriptions()
    {
        $subscriptions = DB::table('subscriptions')->paginate(15);
        return view('super-admin.plans-revenue.subscriptions', compact('subscriptions'));
    }

    // 209: Subscription Changes
    public function subscriptionChanges()
    {
        $changes = DB::table('subscription_changes')->get();
        return view('super-admin.plans-revenue.subscription-changes', compact('changes'));
    }

    // 210: Orders
    public function orders()
    {
        $orders = DB::table('orders')->paginate(15);
        return view('super-admin.plans-revenue.orders', compact('orders'));
    }

    // 211: Payments
    public function payments()
    {
        $payments = DB::table('payments')->paginate(15);
        return view('super-admin.plans-revenue.payments', compact('payments'));
    }

    // 212: Invoices
    public function invoices()
    {
        $invoices = DB::table('invoices')->paginate(15);
        return view('super-admin.plans-revenue.invoices', compact('invoices'));
    }

    // 213: Coupons
    public function coupons()
    {
        $coupons = DB::table('coupons')->get();
        return view('super-admin.plans-revenue.coupons', compact('coupons'));
    }

    public function storeCoupon(Request $request)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique('coupons', 'code')],
            'name' => ['required', 'string', 'max:150'],
            'discount_value' => ['required', 'numeric', 'min:0.01', 'max:100'],
            'minimum_order' => ['nullable', 'numeric', 'min:0'],
            'max_discount' => ['nullable', 'numeric', 'min:0'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'per_business_limit' => ['nullable', 'integer', 'min:1'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after:starts_at'],
        ]);

        DB::table('coupons')->insert([
            'code' => strtoupper(trim($data['code'])), 'name' => $data['name'],
            'discount_type' => 'percentage', 'discount_value' => (int) floor((float) $data['discount_value']),
            'discount_basis_points' => (int) round(((float) $data['discount_value']) * 100),
            'minimum_order_minor' => (int) round(((float) ($data['minimum_order'] ?? 0)) * 100),
            'max_discount_minor' => filled($data['max_discount'] ?? null) ? (int) round(((float) $data['max_discount']) * 100) : null,
            'usage_limit' => $data['usage_limit'] ?? null, 'usage_count' => 0,
            'per_business_limit' => $data['per_business_limit'] ?? 1,
            'starts_at' => $data['starts_at'] ?? null, 'expires_at' => $data['expires_at'] ?? null,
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
    public function couponUsage()
    {
        $uses = DB::table('coupon_uses')->get();
        return view('super-admin.plans-revenue.coupon-usage', compact('uses'));
    }

    // 215: Revenue Reports
    public function revenueReports()
    {
        return view('super-admin.plans-revenue.revenue-reports');
    }

    // 216: Failed Payment Monitor
    public function failedPaymentMonitor()
    {
        $failed = DB::table('payments')->where('status', 'failed')->get();
        return view('super-admin.plans-revenue.failed-payment-monitor', compact('failed'));
    }
}
