<?php

namespace App\Http\Controllers\Web\BusinessAdmin;

use App\Models\Invoice;
use App\Services\Billing\AccountLimits;
use App\Services\Billing\BillingAccount;
use App\Services\Billing\BundleCheckout;
use App\Services\Billing\BundleWallet;
use App\Services\Billing\CheckoutService;
use App\Services\Billing\MonthlyBundle;
use App\Services\Billing\OrderSettlementService;
use App\Services\Billing\PlanChanges;
use App\Services\Billing\PlanCatalogService;
use App\Services\Billing\VisitorCurrency;
use App\Services\Payments\RazorpayGateway;
use App\Services\Website\ContactMessageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpFoundation\Response;

/** Billing in the business panel: the Monthly Bundle package, add-ons, the account wallet, orders and invoices. */
class BillingCreditsController
{
    public function __construct(private readonly VisitorCurrency $visitor) {}

    private function businessId(): int
    {
        abort_unless(session()->has('active_business_id'), 404, 'Select a business first.');

        return (int) session('active_business_id');
    }

    private function account(): BillingAccount
    {
        return BillingAccount::forBusiness($this->businessId());
    }

    /** Account settings: the package, its limits across all businesses, add-ons and included credits. */
    public function currentPlan(Request $request, AccountLimits $limits, BundleWallet $wallet)
    {
        $balance = $wallet->balance($this->businessId());
        $account = $balance['account'];
        $subscription = $account->subscription;
        $meta = json_decode((string) ($subscription->metadata ?? ''), true) ?: [];
        $next = $meta['next_cycle'] ?? null;
        $businesses = DB::table('businesses')->whereIn('id', $account->businessIds)->orderBy('id')->get(['id', 'name'])->map(fn ($b) => (object) [
            'name' => $b->name, 'branches' => DB::table('branches')->where('business_id', $b->id)->whereNull('deleted_at')->count(),
            'customers' => DB::table('customers')->where('business_id', $b->id)->whereNull('deleted_at')->count(),
            'numbers' => DB::table('whatsapp_accounts')->where('business_id', $b->id)->whereNull('deleted_at')->where('connection_status', 'connected')->count(),
        ]);

        return view('admin.billing-credits.current-plan', [
            'account' => $account, 'subscription' => $subscription, 'balance' => $balance, 'limits' => $limits->summary($account),
            'nextPlan' => $next ? DB::table('plans')->where('id', $next['plan_id'])->value('name') : null, 'nextCurrency' => $next['currency'] ?? null,
            'reviews' => DB::table('account_limit_reviews')->where('owner_user_id', $account->ownerId)->where('status', 'open')->get(),
            'businesses' => $businesses, 'isOwner' => (int) request()->user()->id === $account->ownerId,
            'canBuyAddOns' => $account->live() && ! $account->onTrial() && in_array($account->planCode, MonthlyBundle::checkoutCodes(), true),
            'checkoutAvailable' => app(CheckoutService::class)->available(),
            'purchaseCurrency' => $this->visitor->for($request),
            'changes' => app(PlanChanges::class), 'cancelled' => PlanChanges::cancelled($subscription),
            'addOnsNext' => $meta['add_ons_next'] ?? null,
            // The free trial button: once per account, so only while no business of the account ever had a package.
            'trialPlan' => DB::table('subscriptions')->whereIn('business_id', $account->businessIds)->exists() ? null
                : DB::table('plans')->where('code', 'trial')->where('is_active', true)->first(['id']),
        ]);
    }

    /** Refund and Cancellation Policy, section 1: the package stays until the paid period ends, then stops. */
    public function cancelPlan(Request $r, PlanChanges $changes): RedirectResponse
    {
        $d = $r->validate(['reason' => ['nullable', 'string', 'max:500']]);
        $account = $this->ownerAccount($r);
        $subscription = $changes->cancel($account, (int) $r->user()->id, $d['reason'] ?? null);

        return redirect()->route('admin.billing-credits.current-plan')->with('success', 'Your package is cancelled. You keep it until '
            .\App\Support\IndiaTime::show($subscription->ends_at, '-', 'd M Y').' and you will not be charged again.');
    }

    public function resumePlan(Request $r, PlanChanges $changes): RedirectResponse
    {
        $changes->resume($this->ownerAccount($r), (int) $r->user()->id);

        return redirect()->route('admin.billing-credits.current-plan')->with('success', 'Your package will continue. Renew it before the cycle ends to keep it running.');
    }

    /** Refund and Cancellation Policy, section 1: add-ons can be removed any time, from the next billing date. */
    public function removeAddOns(Request $r, PlanChanges $changes): RedirectResponse
    {
        $d = $r->validate(['keep' => ['required', 'array'], 'keep.*' => ['nullable', 'integer', 'min:0', 'max:500']]);
        $account = $this->ownerAccount($r);
        $changes->scheduleAddOnRemoval($account, array_map('intval', (array) $d['keep']), (int) $r->user()->id);

        return redirect()->route('admin.billing-credits.current-plan')->with('success', 'Saved. The add-ons change from your next billing date, '
            .\App\Support\IndiaTime::show($account->subscription->current_period_end, '-', 'd M Y').'. This cycle keeps what you paid for.');
    }

    /** Only the account owner may cancel or change what the account pays for. */
    private function ownerAccount(Request $r): BillingAccount
    {
        $account = $this->account();
        abort_unless((int) $r->user()->id === $account->ownerId, 403, 'Only the account owner can change the package.');

        return $account;
    }

    public function planComparison(Request $r)
    {
        $account = $this->account();
        $currency = $this->visitor->for($r);

        return view('admin.billing-credits.plan-comparison', [
            'account' => $account, 'currency' => $currency, 'plans' => app(PlanCatalogService::class)->plans(),
            'trialUsed' => DB::table('subscriptions')->whereIn('business_id', $account->businessIds)->exists(),
            'checkoutAvailable' => app(CheckoutService::class)->available(), 'addOns' => MonthlyBundle::addOns(),
            'changes' => app(PlanChanges::class), 'renewalAddOns' => app(PlanChanges::class)->addOnsForRenewal($account),
            // The package picked on the website's pricing page (?plan=grow or ?plan=trial), shown picked here.
            'chosen' => in_array($plan = strtolower((string) $r->query('plan')), [PlanCatalogService::TRIAL, ...array_column(MonthlyBundle::packages(), 'code')], true) ? $plan : null,
        ]);
    }

    public function subscriptionDetails()
    {
        return view('admin.billing-credits.subscription-details', ['subscription' => $this->account()->subscription]);
    }

    public function upgradeDowngrade(): RedirectResponse
    {
        return redirect()->route('admin.billing-credits.plan-comparison');
    }

    /** Launch, Grow or Scale (with add-ons) is paid online. The free trial starts at once. Empire goes to sales. */
    public function reviewPackage(Request $r, BundleCheckout $bundle, CheckoutService $checkout)
    {
        $data = $r->validate($this->packageRules());
        $plan = DB::table('plans')->where('id', $data['plan_id'])->where('is_active', true)->firstOrFail();
        $currency = $this->visitor->for($r);
        $addOns = (array) ($data['add_ons'] ?? []);
        $coupon = $data['coupon_code'] ?? null;
        $couponError = null;
        try {
            $summary = $bundle->packagePreview($this->businessId(), $plan->code, $currency, $addOns, $coupon);
        } catch (ValidationException $exception) {
            if (! isset($exception->errors()['coupon_code'])) {
                return redirect()->route('admin.billing-credits.plan-comparison')->withErrors($exception->errors());
            }
            $couponError = $exception->errors()['coupon_code'][0];
            $summary = $bundle->packagePreview($this->businessId(), $plan->code, $currency, $addOns, null);
        }

        $selection = ['plan_id' => $plan->id, 'add_ons' => $addOns];
        $checkoutAvailable = $checkout->available();
        $qrAvailable = $checkout->qrAvailable($currency);

        return view('admin.billing-credits.package-checkout', compact('selection', 'summary', 'coupon', 'couponError', 'checkoutAvailable', 'qrAvailable'));
    }

    public function requestPlanChange(Request $r, CheckoutService $checkout, OrderSettlementService $settlement, BundleCheckout $bundle): Response
    {
        $d = $r->validate($this->packageRules() + ['idempotency_key' => ['required', 'string', 'max:100'],
            'quote' => ['nullable', 'string', 'max:2048'], 'payment_method' => ['nullable', Rule::in(['upi_qr'])]]);
        $bid = $this->businessId();
        $p = DB::table('plans')->where('id', $d['plan_id'])->where('is_active', true)->firstOrFail();
        $currency = $this->visitor->for($r);
        $useQr = ($d['payment_method'] ?? null) === 'upi_qr';
        abort_if($useQr && ($p->code === 'trial' || ! $checkout->qrAvailable($currency)), 422, 'UPI QR is unavailable for this payment.');
        if ($p->code === 'trial') {
            $settlement->activatePlan($bid, $p, (int) $r->user()->id, 'direct');

            return redirect()->route('admin.billing-credits.current-plan')->with('success', 'Your '.MonthlyBundle::trialDays().'-day free trial has started with '.MonthlyBundle::credits(MonthlyBundle::trialUnits()).' credits.');
        }
        $built = $bundle->packageOrder($bid, (string) $p->code, $currency, (array) ($d['add_ons'] ?? []), $d['idempotency_key'], $d['coupon_code'] ?? null,
            $useQr ? ($d['quote'] ?? '') : ($d['quote'] ?? null));

        if ($useQr) {
            [$order, $payment] = $checkout->open($bid, (int) $r->user()->id, $d['idempotency_key'], $built['order'], $built['meta']);
            $qr = $checkout->qr($order, $payment, $built['purpose']);
            $url = route('admin.billing-credits.upi-qr', ['order' => $order->public_id], false);

            return response()->json(['image_url' => $url.'?image=1', 'status_url' => $url, 'expires_at' => $qr['expires_at']])
                ->header('Cache-Control', 'private, no-store');
        }

        return $this->checkout($r, $checkout, $bid, $d['idempotency_key'], $built, 'Your package changes after the payment is confirmed.');
    }

    public function upiQr(Request $r, string $order, RazorpayGateway $razorpay): Response
    {
        $row = DB::table('orders')->where('business_id', $this->businessId())->where('user_id', $r->user()->id)
            ->where('public_id', $order)->firstOrFail();
        $payment = DB::table('payments')->where('order_id', $row->id)->where('provider', 'razorpay')->firstOrFail();
        $qr = json_decode($payment->provider_payload, true)['upi_qr'] ?? null;
        abort_unless($qr, 404);

        $status = $row->status === 'pending' && $qr['expires_at'] <= now()->timestamp ? 'expired' : $row->status;
        if (! $r->boolean('image')) {
            return response()->json(['status' => $status])->header('Cache-Control', 'private, no-store');
        }

        abort_unless($status === 'pending', 410, 'This QR code is no longer payable.');
        [$body, $mime] = $razorpay->qrImage($qr['image_url']);

        $extension = $mime === 'image/png' ? 'png' : 'jpg';

        return response($body, 200, ['Content-Type' => $mime, 'Cache-Control' => 'private, no-store',
            'Content-Disposition' => 'inline; filename="dhanode-upi-qr.'.$extension.'"']);
    }

    private function packageRules(): array
    {
        return ['plan_id' => ['required', 'integer', 'exists:plans,id'], 'coupon_code' => ['nullable', 'string', 'max:50'],
            'currency' => ['nullable', Rule::in(MonthlyBundle::CURRENCIES)], 'add_ons' => ['nullable', 'array:users,whatsapp_numbers,branches'],
            'add_ons.*' => ['nullable', 'integer', 'min:0', 'max:500']];
    }

    /** Extra users, WhatsApp numbers or branches for this cycle. */
    public function purchaseAddOns(Request $r, CheckoutService $checkout, BundleCheckout $bundle): RedirectResponse
    {
        $d = $r->validate(['add_ons' => ['required', 'array'], 'add_ons.*' => ['nullable', 'integer', 'min:0', 'max:500'],
            'idempotency_key' => ['required', 'string', 'max:100'], 'currency' => ['nullable', Rule::in(MonthlyBundle::CURRENCIES)],
            'total_minor' => ['nullable', 'integer']]);
        $bid = $this->businessId();
        $currency = $this->visitor->for($r);
        $built = $bundle->addOnOrder($bid, (array) $d['add_ons'], $d['idempotency_key'], $currency);
        if ((isset($d['currency']) && $d['currency'] !== $currency)
            || (isset($d['total_minor']) && (int) $d['total_minor'] !== $built['order']['total_minor'])) {
            throw ValidationException::withMessages(['add_ons' => 'The add-on price changed. Review the updated total and try again.']);
        }

        return $this->checkout($r, $checkout, $bid, $d['idempotency_key'], $built, 'The extras are added after the payment is confirmed.');
    }

    /** A wallet top-up of any amount: ₹1 = 1 credit, $1 = 80 credits. */
    public function topUp(Request $r, CheckoutService $checkout, BundleCheckout $bundle): RedirectResponse
    {
        // A positive amount with up to two decimals. The smallest and largest amounts are checked by BundleCheckout.
        $d = $r->validate(['amount' => ['required', 'regex:/^\d{1,7}(\.\d{1,2})?$/'], 'currency' => ['nullable', Rule::in(MonthlyBundle::CURRENCIES)], 'idempotency_key' => ['required', 'string', 'max:100']],
            ['amount.required' => 'Enter the amount to add.', 'amount.regex' => 'Enter a positive amount in numbers, like 500 or 2.50.']);
        $bid = $this->businessId();
        $currency = $this->visitor->for($r);
        if (isset($d['currency']) && $d['currency'] !== $currency) {
            throw ValidationException::withMessages(['amount' => 'Your billing currency changed. Review the top-up amount and try again.']);
        }
        [$whole, $fraction] = array_pad(explode('.', $d['amount']), 2, '0');
        $minor = (int) $whole * 100 + (int) str_pad(substr($fraction, 0, 2), 2, '0');

        return $this->checkout($r, $checkout, $bid, $d['idempotency_key'], $bundle->topUpOrder($minor, $currency, $d['idempotency_key']), 'Credits are added after the payment is confirmed.');
    }

    /** Empire is never sold online: the request goes to the sales team with the account details. */
    public function requestQuote(Request $r, ContactMessageService $messages): RedirectResponse
    {
        $d = $r->validate(['message' => ['nullable', 'string', 'max:2000'], 'phone' => ['nullable', 'string', 'max:30']]);
        $account = $this->account();
        $business = DB::table('businesses')->where('id', $this->businessId())->first(['name', 'public_id']);
        $usage = collect(app(AccountLimits::class)->summary($account))->map(fn ($row) => $row['name'].': '.$row['used'])->implode(', ');
        $messages->save(['name' => (string) $r->user()->name, 'email' => (string) ($r->user()->email ?: 'no-email@dhanode.com'), 'phone' => $d['phone'] ?? $r->user()->mobile,
            'business' => $business->name ?? null, 'topic' => 'quote',
            'message' => trim(($d['message'] ?? '')."\n\nEmpire quote request from the business panel.\nAccount business: ".($business->public_id ?? '-')."\nPackage now: ".$account->packageName()."\nUsage: ".$usage)]);

        return back()->with('success', 'Thank you. Our sales team will contact you with an Empire quote.');
    }

    private function checkout(Request $r, CheckoutService $checkout, int $businessId, string $key, array $built, string $after): RedirectResponse
    {
        if ($checkout->available()) {
            return $this->payOnline($r, $checkout, $businessId, $key, $built['order'], $built['meta'], $built['purpose']);
        }
        $checkout->request($businessId, (int) $r->user()->id, $built['order']);

        return redirect()->route('admin.billing-credits.orders')->with('success', 'Order created. Online payment is not switched on, so our team will confirm your payment. '.$after);
    }

    private function payOnline(Request $r, CheckoutService $checkout, int $businessId, string $key, array $order, array $meta, string $purpose): RedirectResponse
    {
        [$order, $payment] = $checkout->open($businessId, (int) $r->user()->id, $key, $order, $meta);
        try {
            return redirect()->away($checkout->url($order, $payment, $r->user(), $purpose));
        } catch (\Throwable $e) {
            report($e);
            $message = $order->currency === 'USD'
                ? 'USD payment could not be opened. Please check your orders before retrying or contact us.'
                : 'The payment page could not be opened. Nothing was charged. Please try again in a few minutes.';

            return redirect()->route('admin.billing-credits.orders')->with('error', $message);
        }
    }

    public function creditWallet(Request $request, BundleWallet $wallet, BundleCheckout $bundle)
    {
        $bid = $this->businessId();
        $balance = $wallet->balance($bid);
        $account = $balance['account'];
        $walletRow = DB::table('credit_wallets')->where('business_id', $account->mainBusinessId)->first();
        $walletIds = DB::table('credit_wallets')->whereIn('business_id', $account->businessIds)->pluck('id');
        $usage = fn ($query) => (int) $query->whereIn('wallet_id', $walletIds)->where('direction', 'debit')->whereNotIn('transaction_type', ['allowance_expired', 'admin_deduction', 'account_transfer'])->sum(DB::raw('COALESCE(units, credits * 100)'));
        $monthUsed = $usage(DB::table('credit_transactions')->where('created_at', '>=', now()->startOfMonth()));
        $branchUsage = DB::table('branches')->whereIn('business_id', $account->businessIds)->whereNull('deleted_at')->get(['id', 'name'])->map(function ($b) use ($walletIds) {
            $units = DB::table('credit_transactions')->whereIn('wallet_id', $walletIds)->where('direction', 'debit')->whereNotIn('transaction_type', ['allowance_expired', 'admin_deduction', 'account_transfer'])
                ->where('metadata', 'like', '%"branch_id":'.$b->id.'%')->get(['metadata', 'units', 'credits'])
                ->filter(fn ($t) => (int) (json_decode($t->metadata ?: '{}', true)['branch_id'] ?? 0) === (int) $b->id)->sum(fn ($t) => (int) ($t->units ?? $t->credits * 100));

            return ['name' => $b->name, 'consumed' => $units];
        });
        $featureUsage = $this->featureUsage($walletIds->all());
        $transactions = DB::table('credit_transactions')->whereIn('wallet_id', $walletIds)->latest('id')->limit(10)->get();
        $currency = $this->visitor->for($request);
        $shortfall = session('credit_shortfall_units') ? $bundle->topUpForShortfall((int) session('credit_shortfall_units'), $currency) : null;

        return view('admin.billing-credits.credit-wallet', [
            'wallet' => $walletRow, 'balance' => $balance, 'account' => $account, 'monthUsed' => $monthUsed, 'branchUsage' => $branchUsage, 'featureUsage' => $featureUsage,
            'transactions' => $transactions, 'rates' => MonthlyBundle::usageRates(), 'currency' => $currency,
            'shortfall' => $shortfall,
            'checkoutAvailable' => app(CheckoutService::class)->available(),
        ]);
    }

    /**
     * Every paid feature, in the order the wallet page lists them, with the words a customer understands.
     * The ledger types (credit_transactions.transaction_type) are sorted into them below.
     */
    private const USAGE_FEATURES = [
        'chat' => 'AI replies (WhatsApp, Instagram, Facebook)', 'image' => 'Image generation', 'prompt' => 'AI prompt writing',
        'video' => 'Video generation (videos and motion videos)', 'caption' => 'AI captions for Instagram and Threads',
        'linkedin' => 'AI LinkedIn posts', 'ambassador' => 'Brand ambassadors', 'voice' => 'Voice calls',
    ];

    /**
     * Credits used per feature, in wallet units, read from the real ledger types. Every feature is listed (0 when
     * unused); a ledger type that fits none gets its own row with a plain name. Corrections by Dhanode, moves
     * between businesses and expired included credits are not usage.
     */
    private function featureUsage(array $walletIds): array
    {
        $rows = array_map(fn ($name) => ['name' => $name, 'month' => 0, 'total' => 0], self::USAGE_FEATURES);
        unset($rows['voice']); // Shown only when used.
        $sum = fn ($query) => $query->whereIn('wallet_id', $walletIds)->where('direction', 'debit')->whereNotIn('transaction_type', ['admin_deduction', 'allowance_expired', 'account_transfer'])
            ->groupBy('transaction_type')->selectRaw('transaction_type, SUM(COALESCE(units, credits * 100)) as units')->pluck('units', 'transaction_type');
        $periods = ['total' => $sum(DB::table('credit_transactions')), 'month' => $sum(DB::table('credit_transactions')->where('created_at', '>=', now()->startOfMonth()))];
        foreach ($periods as $period => $types) {
            foreach ($types as $type => $units) {
                $type = (string) $type;
                $key = match (true) {
                    // First, because 'ai_video_prompt' and 'ai_marketing_prompt' pay for text, not for media.
                    str_contains($type, 'prompt') => 'prompt',
                    str_contains($type, 'linkedin') => 'linkedin',
                    str_contains($type, 'caption') => 'caption',
                    str_contains($type, 'video'), str_contains($type, 'motion') => 'video',
                    str_contains($type, 'image') => 'image',
                    str_contains($type, 'voice'), str_contains($type, 'obd') => 'voice',
                    str_contains($type, 'whatsapp'), str_contains($type, 'chat'), str_contains($type, 'reply') => 'chat',
                    str_contains($type, 'ambassador') => 'ambassador',
                    default => $type,
                };
                $rows[$key] ??= ['name' => self::USAGE_FEATURES[$key] ?? str_replace(['Ai ', 'Whatsapp'], ['AI ', 'WhatsApp'], Str::headline($type)), 'month' => 0, 'total' => 0];
                $rows[$key][$period] += (int) $units;
            }
        }

        return $rows;
    }

    public function creditTransactions()
    {
        $account = $this->account();
        $walletIds = DB::table('credit_wallets')->whereIn('business_id', $account->businessIds)->pluck('id');

        return view('admin.billing-credits.credit-transactions', ['transactions' => DB::table('credit_transactions')->whereIn('wallet_id', $walletIds)->latest('id')->paginate(15)]);
    }

    /** The top-up page: any amount, or one of the ready amounts. */
    public function buyCreditPack(Request $request, BundleCheckout $bundle)
    {
        $currency = $this->visitor->for($request);
        $packs = DB::table('credit_packs')->where('is_active', true)->whereIn('currency', array_unique(['INR', $currency]))
            ->orderBy('sort_order')->get()->each(fn ($pack) => $pack->display_minor = $this->creditPackAmount($pack, $currency));

        return view('admin.billing-credits.buy-credit-pack', [
            'packs' => $packs,
            'currency' => $currency, 'minimum' => ['INR' => $bundle->minimumTopUp('INR'), 'USD' => $bundle->minimumTopUp('USD')],
            'maximum' => ['INR' => $bundle->maximumTopUp('INR'), 'USD' => $bundle->maximumTopUp('USD')],
            'checkoutAvailable' => app(CheckoutService::class)->available(),
        ]);
    }

    public function purchaseCreditPack(Request $r, CheckoutService $checkout): RedirectResponse
    {
        $d = $r->validate(['credit_pack_id' => ['required', 'integer', 'exists:credit_packs,id'], 'idempotency_key' => ['required', 'string', 'max:100'],
            'price_minor' => ['nullable', 'integer'], 'currency' => ['nullable', Rule::in(MonthlyBundle::CURRENCIES)]]);
        $bid = $this->businessId();
        $currency = $this->visitor->for($r);
        $p = DB::table('credit_packs')->where('id', $d['credit_pack_id'])->where('is_active', true)
            ->whereIn('currency', array_unique(['INR', $currency]))->firstOrFail();
        $price = $this->creditPackAmount($p, $currency);
        if (isset($d['price_minor']) && ((int) $d['price_minor'] !== $price || ($d['currency'] ?? null) !== $currency)) {
            throw ValidationException::withMessages(['credit_pack_id' => 'The credit pack price changed. Review the updated price and try again.']);
        }
        $no = 'CR-'.Str::upper($d['idempotency_key']);
        $minimum = $checkout->provider() === 'instamojo' ? 900 : app(BundleCheckout::class)->minimumTopUp($currency);
        if ($checkout->available() && $price >= $minimum) {
            return $this->payOnline($r, $checkout, $bid, $d['idempotency_key'], ['order_number' => $no, 'order_type' => 'credit_pack', 'subtotal_minor' => $price, 'discount_minor' => 0, 'total_minor' => $price, 'currency' => $currency], ['credit_pack_code' => $p->code, 'credits' => (int) $p->credits], 'Dhanode AI Credits '.$no);
        }
        DB::transaction(function () use ($r, $bid, $p, $no, $price, $currency) {
            if (DB::table('orders')->where('order_number', $no)->lockForUpdate()->exists()) {
                return;
            }DB::table('orders')->insert(['public_id' => (string) Str::ulid(), 'business_id' => $bid, 'user_id' => $r->user()->id, 'order_number' => $no, 'order_type' => 'credit_pack', 'subtotal_minor' => $price, 'tax_minor' => 0, 'discount_minor' => 0, 'total_minor' => $price, 'currency' => $currency, 'status' => 'pending_payment', 'created_at' => now(), 'updated_at' => now()]);
            DB::table('audit_logs')->insert(['business_id' => $bid, 'user_id' => $r->user()->id, 'event' => 'credit_order.created_pending_payment', 'auditable_type' => 'credit_pack', 'auditable_id' => (string) $p->id, 'new_values' => json_encode(['credits' => $p->credits, 'order_number' => $no, 'settlement' => 'not_paid']), 'url' => $r->path(), 'ip_address' => $r->ip(), 'user_agent' => Str::limit((string) $r->userAgent(), 500, ''), 'request_id' => $r->header('X-Request-Id'), 'created_at' => now()]);
        });

        return redirect()->route('admin.billing-credits.orders')->with('success', 'Order created as pending payment. Credits will be added only after verified settlement.');
    }

    private function creditPackAmount(object $pack, string $currency): int
    {
        return $pack->currency === $currency ? (int) $pack->price_minor : MonthlyBundle::usdFromInr((int) $pack->price_minor);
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
