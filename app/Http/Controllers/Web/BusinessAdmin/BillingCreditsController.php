<?php

namespace App\Http\Controllers\Web\BusinessAdmin;

use App\Models\Invoice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BillingCreditsController
{
    private function businessId(): int
    {
        abort_unless(session()->has('active_business_id'), 404, 'Select a business first.');

        return (int) session('active_business_id');
    }

    private function plans()
    {
        return DB::table('plans')->where('is_active', true)->orderBy('sort_order')->get()->map(function ($p) {
            $p->features = DB::table('plan_features')->join('features', 'features.id', '=', 'plan_features.feature_id')->where('plan_features.plan_id', $p->id)->get(['features.name', 'features.unit', 'plan_features.is_enabled', 'plan_features.limit_value']);

            return $p;
        });
    }

    public function currentPlan()
    {
        $s = DB::table('subscriptions')->where('business_id', $this->businessId())->latest('id')->first();
        $plan = $s ? DB::table('plans')->where('id', $s->plan_id)->first() : null;

        return view('admin.billing-credits.current-plan', ['subscription' => $s, 'plan' => $plan]);
    }

    public function planComparison()
    {
        return view('admin.billing-credits.plan-comparison', ['plans' => $this->plans()]);
    }

    public function subscriptionDetails()
    {
        return view('admin.billing-credits.subscription-details', ['subscription' => DB::table('subscriptions')->where('business_id', $this->businessId())->latest('id')->first()]);
    }

    public function upgradeDowngrade()
    {
        return view('admin.billing-credits.upgrade-downgrade', ['plans' => $this->plans()]);
    }

    public function requestPlanChange(Request $r): RedirectResponse
    {
        $d = $r->validate(['plan_id' => ['required', 'integer', 'exists:plans,id'], 'idempotency_key' => ['required', 'string', 'max:100']]);
        $bid = $this->businessId();
        $p = DB::table('plans')->where('id', $d['plan_id'])->where('is_active', true)->firstOrFail();
        $no = 'SUB-'.Str::upper($d['idempotency_key']);
        DB::transaction(function () use ($r, $bid, $p, $no) {
            if (DB::table('orders')->where('order_number', $no)->lockForUpdate()->exists()) {
                return;
            }DB::table('orders')->insert(['public_id' => (string) Str::ulid(), 'business_id' => $bid, 'user_id' => $r->user()->id, 'plan_id' => $p->id, 'order_number' => $no, 'order_type' => 'subscription_change', 'subtotal_minor' => $p->price_minor, 'tax_minor' => 0, 'discount_minor' => 0, 'total_minor' => $p->price_minor, 'currency' => $p->currency, 'status' => 'pending_payment', 'created_at' => now(), 'updated_at' => now()]);
        });

        return back()->with('success', 'Plan change request created. Your subscription changes only after verified payment.');
    }

    public function creditWallet()
    {
        $bid = $this->businessId();
        $wallet = DB::table('credit_wallets')->where('business_id', $bid)->first();
        $monthUsed = (int) DB::table('credit_transactions')->where('business_id', $bid)->where('direction', 'debit')->where('created_at', '>=', now()->startOfMonth())->sum('credits');
        $tx = DB::table('credit_transactions')->where('business_id', $bid)->where('direction', 'debit')->get(['credits', 'metadata']);
        $branchUsage = DB::table('branches')->where('business_id', $bid)->whereNull('deleted_at')->get(['id', 'name'])->map(fn ($b) => ['name' => $b->name, 'consumed' => (int) $tx->filter(fn ($t) => (int) (json_decode($t->metadata ?: '{}', true)['branch_id'] ?? 0) === (int) $b->id)->sum('credits')]);

        return view('admin.billing-credits.credit-wallet', compact('wallet', 'monthUsed', 'branchUsage'));
    }

    public function creditTransactions()
    {
        return view('admin.billing-credits.credit-transactions', ['transactions' => DB::table('credit_transactions')->where('business_id', $this->businessId())->latest('id')->paginate(15)]);
    }

    public function buyCreditPack()
    {
        return view('admin.billing-credits.buy-credit-pack', ['packs' => DB::table('credit_packs')->where('is_active', true)->orderBy('sort_order')->get()]);
    }

    public function purchaseCreditPack(Request $r): RedirectResponse
    {
        $d = $r->validate(['credit_pack_id' => ['required', 'integer', 'exists:credit_packs,id'], 'idempotency_key' => ['required', 'string', 'max:100']]);
        $bid = $this->businessId();
        $p = DB::table('credit_packs')->where('id', $d['credit_pack_id'])->where('is_active', true)->firstOrFail();
        $no = 'CR-'.Str::upper($d['idempotency_key']);
        DB::transaction(function () use ($r, $bid, $p, $no) {
            if (DB::table('orders')->where('order_number', $no)->lockForUpdate()->exists()) {
                return;
            }DB::table('orders')->insert(['public_id' => (string) Str::ulid(), 'business_id' => $bid, 'user_id' => $r->user()->id, 'order_number' => $no, 'order_type' => 'credit_pack', 'subtotal_minor' => $p->price_minor, 'tax_minor' => 0, 'discount_minor' => 0, 'total_minor' => $p->price_minor, 'currency' => $p->currency, 'status' => 'pending_payment', 'created_at' => now(), 'updated_at' => now()]);
            DB::table('audit_logs')->insert(['business_id' => $bid, 'user_id' => $r->user()->id, 'event' => 'credit_order.created_pending_payment', 'auditable_type' => 'credit_pack', 'auditable_id' => (string) $p->id, 'new_values' => json_encode(['credits' => $p->credits, 'order_number' => $no, 'settlement' => 'not_paid']), 'url' => $r->path(), 'ip_address' => $r->ip(), 'user_agent' => Str::limit((string) $r->userAgent(), 500, ''), 'request_id' => $r->header('X-Request-Id'), 'created_at' => now()]);
        });

        return redirect()->route('admin.billing-credits.orders')->with('success', 'Order created as pending payment. Credits will be added only after verified settlement.');
    }

    public function orders()
    {
        return view('admin.billing-credits.orders', ['orders' => DB::table('orders')->where('business_id', $this->businessId())->latest('id')->paginate(15)]);
    }

    public function payments()
    {
        return view('admin.billing-credits.payments', ['payments' => DB::table('payments')->where('business_id', $this->businessId())->latest('id')->paginate(15)]);
    }

    public function invoices()
    {
        return view('admin.billing-credits.invoices', ['invoices' => DB::table('invoices')->where('business_id', $this->businessId())->latest('id')->paginate(15)]);
    }

    public function downloadInvoice(Invoice $invoice): StreamedResponse
    {
        abort_unless((int) $invoice->business_id === $this->businessId(), 404);
        abort_if(blank($invoice->file_path) || ! Storage::disk('local')->exists($invoice->file_path), 404, 'Invoice file is not available.');

        return Storage::disk('local')->download($invoice->file_path, ($invoice->invoice_number ?: 'invoice').'.pdf');
    }

    public function coupons()
    {
        return view('admin.billing-credits.coupons', ['coupons' => DB::table('coupons')->where('is_active', true)->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>=', now()))->get()]);
    }

    public function billingDetails()
    {
        $details = DB::table('invoices')->where('business_id', $this->businessId())->whereNotNull('billing_details')->latest('id')->value('billing_details');

        return view('admin.billing-credits.billing-details', ['billingDetails' => json_decode($details ?: '{}', true)]);
    }
}
