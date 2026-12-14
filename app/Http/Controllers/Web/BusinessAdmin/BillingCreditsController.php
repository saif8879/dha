<?php

namespace App\Http\Controllers\Web\BusinessAdmin;

use App\Models\Invoice;
use App\Services\Billing\CheckoutService;
use App\Services\Billing\OrderSettlementService;
use App\Services\Billing\PlanCatalogService;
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
        return app(PlanCatalogService::class)->plans();
    }

    public function currentPlan()
    {
        $s = DB::table('subscriptions')->where('business_id', $this->businessId())->latest('id')->first();
        $plan = $s ? DB::table('plans')->where('id', $s->plan_id)->first() : null;

        return view('admin.billing-credits.current-plan', ['subscription' => $s, 'plan' => $plan, 'features' => $plan ? ($this->plans()->firstWhere('id', $plan->id)->features ?? collect()) : collect()]);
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

    public function requestPlanChange(Request $r, CheckoutService $checkout, OrderSettlementService $settlement): RedirectResponse
    {
        $d = $r->validate(['plan_id' => ['required', 'integer', 'exists:plans,id'], 'idempotency_key' => ['required', 'string', 'max:100']]);
        $bid = $this->businessId();
        $p = DB::table('plans')->where('id', $d['plan_id'])->where('is_active', true)->firstOrFail();
        if ((int) $p->price_minor === 0) {
            $settlement->activatePlan($bid, $p, (int) $r->user()->id, 'direct');

            return redirect()->route('admin.billing-credits.current-plan')->with('success', $p->name.' is now active.');
        }
        $no = 'SUB-'.Str::upper($d['idempotency_key']);
        if ($checkout->available()) {
            return $this->payOnline($r, $checkout, $bid, $d['idempotency_key'], ['plan_id' => $p->id, 'order_number' => $no, 'order_type' => 'subscription_change', 'subtotal_minor' => $p->price_minor, 'discount_minor' => 0, 'total_minor' => $p->price_minor, 'currency' => $p->currency], ['plan_code' => $p->code], 'Dhanode '.$p->name.' plan '.$no);
        }
        DB::transaction(function () use ($r, $bid, $p, $no) {
            if (DB::table('orders')->where('order_number', $no)->lockForUpdate()->exists()) {
                return;
            }
            DB::table('orders')->insert(['public_id' => (string) Str::ulid(), 'business_id' => $bid, 'user_id' => $r->user()->id, 'plan_id' => $p->id, 'order_number' => $no, 'order_type' => 'subscription_change', 'subtotal_minor' => $p->price_minor, 'tax_minor' => 0, 'discount_minor' => 0, 'total_minor' => $p->price_minor, 'currency' => $p->currency, 'status' => 'pending_payment', 'created_at' => now(), 'updated_at' => now()]);
        });

        return back()->with('success', 'Plan change request created. Your subscription changes only after verified payment.');
    }

    private function payOnline(Request $r, CheckoutService $checkout, int $businessId, string $key, array $order, array $meta, string $purpose): RedirectResponse
    {
        [$order, $payment] = $checkout->open($businessId, (int) $r->user()->id, $key, $order, $meta);
        try {
            return redirect()->away($checkout->url($order, $payment, $r->user(), $purpose));
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('admin.billing-credits.orders')->with('error', 'The payment page could not be opened. Nothing was charged. Please try again in a few minutes.');
        }
    }

    public function creditWallet()
    {
        $bid = $this->businessId();
        $wallet = DB::table('credit_wallets')->where('business_id', $bid)->first();
        $monthUsed = (int) DB::table('credit_transactions')->where('business_id', $bid)->where('direction', 'debit')->where('created_at', '>=', now()->startOfMonth())->sum('credits');
        $tx = DB::table('credit_transactions')->where('business_id', $bid)->where('direction', 'debit')->get(['credits', 'metadata']);
        $branchUsage = DB::table('branches')->where('business_id', $bid)->whereNull('deleted_at')->get(['id', 'name'])->map(fn ($b) => ['name' => $b->name, 'consumed' => (int) $tx->filter(fn ($t) => (int) (json_decode($t->metadata ?: '{}', true)['branch_id'] ?? 0) === (int) $b->id)->sum('credits')]);

        $used = (int) ($wallet->lifetime_consumed ?? 0);
        $remaining = (int) ($wallet->balance ?? 0);
        $summary = ['received' => $used + $remaining, 'used' => $used, 'remaining' => $remaining, 'percent' => $used + $remaining > 0 ? round($used / ($used + $remaining) * 100, 1) : 0];
        $featureUsage = $this->featureUsage($bid);

        $transactions = DB::table('credit_transactions')->where('business_id', $bid)->latest('id')->limit(10)->get();

        return view('admin.billing-credits.credit-wallet', compact('wallet', 'monthUsed', 'branchUsage', 'summary', 'featureUsage', 'transactions'));
    }

    /** Credits used per feature. Corrections by Dhanode are not usage. */
    private function featureUsage(int $businessId): array
    {
        $features = ['prompt' => 'AI prompts', 'image' => 'Image generation', 'video' => 'Video generation', 'voice' => 'Voice agent', 'chat' => 'AI chatbot', 'ambassador' => 'Brand ambassadors', 'other' => 'Other'];
        $rows = array_map(fn ($name) => ['name' => $name, 'month' => 0, 'total' => 0], $features);
        $sum = fn ($query) => $query->where('business_id', $businessId)->where('direction', 'debit')->where('transaction_type', '!=', 'admin_deduction')
            ->groupBy('transaction_type')->selectRaw('transaction_type, SUM(credits) as credits')->pluck('credits', 'transaction_type');
        $periods = ['total' => $sum(DB::table('credit_transactions')), 'month' => $sum(DB::table('credit_transactions')->where('created_at', '>=', now()->startOfMonth()))];
        foreach ($periods as $period => $types) {
            foreach ($types as $type => $credits) {
                $key = match (true) {
                    // First, because 'ai_video_prompt' and 'ai_marketing_prompt' pay for text, not for media.
                    str_contains($type, 'prompt') => 'prompt',
                    str_contains($type, 'video'), str_contains($type, 'motion') => 'video',
                    str_contains($type, 'image') => 'image',
                    str_contains($type, 'voice'), str_contains($type, 'obd') => 'voice',
                    str_contains($type, 'whatsapp'), str_contains($type, 'chat'), str_contains($type, 'reply') => 'chat',
                    str_contains($type, 'ambassador') => 'ambassador',
                    default => 'other',
                };
                $rows[$key][$period] += (int) $credits;
            }
        }

        // The main features are always listed; the rest only when used.
        return array_filter($rows, fn ($row, $key) => in_array($key, ['image', 'voice', 'chat'], true) || $row['total'] > 0, ARRAY_FILTER_USE_BOTH);
    }

    public function creditTransactions()
    {
        return view('admin.billing-credits.credit-transactions', ['transactions' => DB::table('credit_transactions')->where('business_id', $this->businessId())->latest('id')->paginate(15)]);
    }

    public function buyCreditPack()
    {
        return view('admin.billing-credits.buy-credit-pack', ['packs' => DB::table('credit_packs')->where('is_active', true)->orderBy('sort_order')->get()]);
    }

    public function purchaseCreditPack(Request $r, CheckoutService $checkout): RedirectResponse
    {
        $d = $r->validate(['credit_pack_id' => ['required', 'integer', 'exists:credit_packs,id'], 'idempotency_key' => ['required', 'string', 'max:100']]);
        $bid = $this->businessId();
        $p = DB::table('credit_packs')->where('id', $d['credit_pack_id'])->where('is_active', true)->firstOrFail();
        $no = 'CR-'.Str::upper($d['idempotency_key']);
        if ($checkout->available() && (int) $p->price_minor >= 900) {
            return $this->payOnline($r, $checkout, $bid, $d['idempotency_key'], ['order_number' => $no, 'order_type' => 'credit_pack', 'subtotal_minor' => $p->price_minor, 'discount_minor' => 0, 'total_minor' => $p->price_minor, 'currency' => $p->currency], ['credit_pack_code' => $p->code, 'credits' => (int) $p->credits], 'Dhanode AI Credits '.$no);
        }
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
        $orders = DB::table('orders')->where('business_id', $this->businessId())->latest('id')->paginate(15);
        $payments = DB::table('payments')->whereIn('order_id', $orders->pluck('id'))->where('status', 'initiated')->pluck('provider_payload', 'order_id');
        $orders->getCollection()->each(fn ($order) => $order->checkout_url = $order->status === 'pending' ? (json_decode((string) $payments->get($order->id), true)['checkout_url'] ?? null) : null);

        return view('admin.billing-credits.orders', ['orders' => $orders]);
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
