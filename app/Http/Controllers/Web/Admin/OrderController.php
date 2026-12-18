<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Services\Billing\BillingReconciliationService;
use App\Services\Billing\OrderSettlementService;
use App\Services\Platform\PlatformAuditLogger;
use App\Services\Platform\SchedulerHeartbeat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(private readonly BillingReconciliationService $billing) {}

    public function index(Request $request): View
    {
        $tab = $request->query('tab', 'orders');
        if (!in_array($tab, ['orders', 'payments', 'invoices'])) {
            $tab = 'orders';
        }

        $q = trim((string) $request->query('q', ''));
        $status = $request->query('status');
        $orderType = $request->query('order_type');

        // Platform-wide Order, Payment & Invoice Statistics
        $stats = [
            'total_orders' => DB::table('orders')->count(),
            'paid_orders' => DB::table('orders')->where('status', 'paid')->count(),
            'pending_orders' => DB::table('orders')->whereIn('status', ['pending', 'pending_payment'])->count(),
            'failed_orders' => DB::table('orders')->whereIn('status', ['failed', 'cancelled', 'expired'])->count(),
            // Paid orders that have no settled payment. Their payment was never recorded, so no invoice exists.
            'unreconciled_orders' => $this->billing->unreconciledOrders()->count(),
            'unreconciled_minor' => (int) $this->billing->unreconciledOrders()->sum('total_minor'),
            // Only money that really arrived counts as revenue.
            'settled_orders' => $this->billing->settledOrders()->count(),
            'total_revenue_minor' => (int) $this->billing->settledOrders()->sum('total_minor'),
            'total_payments' => DB::table('payments')->count(),
            'paid_payments' => DB::table('payments')->where('status', 'paid')->count(),
            'total_invoices' => DB::table('invoices')->count(),
            'invoiced_revenue_minor' => DB::table('invoices')->where('status', 'paid')->sum('total_minor') ?: 0,
        ];

        $orders = null;
        $payments = null;
        $invoices = null;

        if ($tab === 'orders') {
            $query = DB::table('orders')
                ->leftJoin('businesses', 'businesses.id', '=', 'orders.business_id')
                ->leftJoin('users', 'users.id', '=', 'orders.user_id')
                ->leftJoin('plans', 'plans.id', '=', 'orders.plan_id')
                ->select([
                    'orders.*',
                    'businesses.name as business_name',
                    'businesses.public_id as business_public_id',
                    'users.name as user_name',
                    'users.email as user_email',
                    'plans.name as plan_name',
                    DB::raw('(SELECT provider FROM payments WHERE payments.order_id = orders.id ORDER BY id DESC LIMIT 1) as latest_payment_provider'),
                    DB::raw('(SELECT status FROM payments WHERE payments.order_id = orders.id ORDER BY id DESC LIMIT 1) as latest_payment_status'),
                    DB::raw('(SELECT method FROM payments WHERE payments.order_id = orders.id ORDER BY id DESC LIMIT 1) as latest_payment_method'),
                    DB::raw('(SELECT paid_at FROM payments WHERE payments.order_id = orders.id ORDER BY id DESC LIMIT 1) as latest_payment_paid_at'),
                    DB::raw('(SELECT COUNT(*) FROM payments WHERE payments.order_id = orders.id) as payments_count'),
                ]);

            if ($q !== '') {
                $query->where(function ($w) use ($q) {
                    $w->where('orders.order_number', 'like', "%{$q}%")
                      ->orWhere('orders.public_id', 'like', "%{$q}%")
                      ->orWhere('businesses.name', 'like', "%{$q}%")
                      ->orWhere('users.name', 'like', "%{$q}%")
                      ->orWhere('users.email', 'like', "%{$q}%");
                });
            }

            if ($status === 'unreconciled') {
                $query->whereIn('orders.id', $this->billing->unreconciledOrders()->select('orders.id'));
            } elseif (!empty($status) && $status !== 'all') {
                $query->where('orders.status', $status);
            }

            if (!empty($orderType) && $orderType !== 'all') {
                $query->where('orders.order_type', $orderType);
            }

            $orders = $query->orderByDesc('orders.id')
                ->paginate(25)
                ->withQueryString();

        } elseif ($tab === 'payments') {
            $query = DB::table('payments')
                ->leftJoin('orders', 'orders.id', '=', 'payments.order_id')
                ->leftJoin('businesses', 'businesses.id', '=', 'payments.business_id')
                ->leftJoin('invoices', 'invoices.order_id', '=', 'payments.order_id')
                ->select([
                    'payments.*',
                    'orders.order_number',
                    'orders.public_id as order_public_id',
                    'orders.order_type',
                    'orders.status as order_status',
                    'businesses.name as business_name',
                    'businesses.public_id as business_public_id',
                    'invoices.public_id as invoice_public_id',
                    'invoices.invoice_number as invoice_number',
                ]);

            if ($q !== '') {
                $query->where(function ($w) use ($q) {
                    $w->where('payments.public_id', 'like', "%{$q}%")
                      ->orWhere('payments.provider_payment_id', 'like', "%{$q}%")
                      ->orWhere('payments.provider_order_id', 'like', "%{$q}%")
                      ->orWhere('orders.order_number', 'like', "%{$q}%")
                      ->orWhere('businesses.name', 'like', "%{$q}%");
                });
            }

            if (!empty($status) && $status !== 'all') {
                $query->where('payments.status', $status);
            }

            $payments = $query->orderByDesc('payments.id')
                ->paginate(25)
                ->withQueryString();

        } elseif ($tab === 'invoices') {
            $query = DB::table('invoices')
                ->leftJoin('orders', 'orders.id', '=', 'invoices.order_id')
                ->leftJoin('businesses', 'businesses.id', '=', 'invoices.business_id')
                ->select([
                    'invoices.*',
                    'orders.order_number',
                    'orders.public_id as order_public_id',
                    'orders.order_type',
                    'businesses.name as business_name',
                    'businesses.public_id as business_public_id',
                    DB::raw('(SELECT provider FROM payments WHERE payments.order_id = invoices.order_id ORDER BY id DESC LIMIT 1) as payment_provider'),
                    DB::raw('(SELECT provider_payment_id FROM payments WHERE payments.order_id = invoices.order_id ORDER BY id DESC LIMIT 1) as payment_provider_id'),
                    DB::raw('(SELECT method FROM payments WHERE payments.order_id = invoices.order_id ORDER BY id DESC LIMIT 1) as payment_method'),
                ]);

            if ($q !== '') {
                $query->where(function ($w) use ($q) {
                    $w->where('invoices.invoice_number', 'like', "%{$q}%")
                      ->orWhere('invoices.public_id', 'like', "%{$q}%")
                      ->orWhere('orders.order_number', 'like', "%{$q}%")
                      ->orWhere('businesses.name', 'like', "%{$q}%");
                });
            }

            if (!empty($status) && $status !== 'all') {
                $query->where('invoices.status', $status);
            }

            $invoices = $query->orderByDesc('invoices.id')
                ->paginate(25)
                ->withQueryString();
        }

        return view('admin-panel.orders.index', compact(
            'tab', 'stats', 'orders', 'payments', 'invoices', 'q', 'status', 'orderType'
        ) + ['open' => $this->billing->summary(), 'schedulerRunning' => SchedulerHeartbeat::running()]);
    }

    public function show(string $id): View
    {
        $order = DB::table('orders')
            ->leftJoin('businesses', 'businesses.id', '=', 'orders.business_id')
            ->leftJoin('users', 'users.id', '=', 'orders.user_id')
            ->leftJoin('plans', 'plans.id', '=', 'orders.plan_id')
            ->leftJoin('coupons', 'coupons.id', '=', 'orders.coupon_id')
            ->where(is_numeric($id) ? 'orders.id' : 'orders.public_id', $id)
            ->select([
                'orders.*',
                'businesses.name as business_name',
                'businesses.public_id as business_public_id',
                'businesses.email as business_email',
                'businesses.phone as business_phone',
                'businesses.phone_country_code as business_phone_country_code',
                'businesses.status as business_status',
                'users.name as user_name',
                'users.email as user_email',
                'users.mobile as user_phone',
                'users.mobile_country_code as user_mobile_country_code',
                'plans.name as plan_name',
                'plans.price_minor as plan_price_minor',
                'plans.currency as plan_currency',
                'coupons.code as coupon_code',
                'coupons.discount_type as coupon_discount_type',
                'coupons.discount_value as coupon_discount_value',
                'coupons.discount_basis_points as coupon_discount_basis_points',
            ])
            ->first();

        abort_unless($order, 404);

        // Fetch all payment attempts for this order
        $payments = DB::table('payments')
            ->where('order_id', $order->id)
            ->orderByDesc('id')
            ->get();

        // Fetch linked credit transactions (if applicable)
        $creditTransactions = DB::table('credit_transactions')
            ->where('reference_type', 'order')
            ->where(function ($w) use ($order) {
                $w->where('reference_id', $order->public_id)
                  ->orWhere('reference_id', (string) $order->id);
            })
            ->orderByDesc('id')
            ->get();

        // Fetch invoices if any
        $invoices = DB::table('invoices')->where('order_id', $order->id)->get();

        return view('admin-panel.orders.show', compact(
            'order', 'payments', 'creditTransactions', 'invoices'
        ));
    }

    /** Records money received outside the gateway, or the missing payment of an order that is already marked paid. */
    public function recordPayment(Request $request, OrderSettlementService $settlement, PlatformAuditLogger $audit, string $order): RedirectResponse
    {
        $row = DB::table('orders')->where('public_id', $order)->first();
        abort_unless($row, 404);
        $d = $request->validate([
            'method' => ['required', Rule::in(['bank_transfer', 'upi', 'card', 'cash', 'cheque'])], 'reference' => 'required|string|min:3|max:100',
            'paid_on' => 'required|date|before_or_equal:today', 'reason' => 'required|string|min:10|max:500',
        ]);
        $result = $settlement->recordOfflinePayment((int) $row->id, $d['method'], trim($d['reference']), $d['paid_on'], (int) $request->user()->id);
        $audit->record($request, 'platform.order.payment_recorded', 'Order', $row->public_id, ['status' => $row->status], ['status' => 'paid', 'method' => $d['method'], 'reference' => $d['reference'], 'delivered' => $result['delivered']], $d['reason']);

        return back()->with('success', match (true) {
            $result['delivered'] => 'Payment recorded. The order is paid, the purchase was added to the business and the invoice is ready.',
            $result['subscription_added'] => 'Payment and invoice recorded. The business had no subscription for this order, so it was added.',
            default => 'Payment and invoice recorded. The order was already paid, so nothing was added to the business again.',
        });
    }

    /** Closes overdue orders and adds missing invoices and subscriptions. The hourly job and billing:reconcile do the same. */
    public function reconcile(Request $request, PlatformAuditLogger $audit): RedirectResponse
    {
        $before = $this->billing->summary();
        $done = $this->billing->run();
        $audit->record($request, 'platform.billing.reconciled', 'Order', 'all', $before, $done, 'Fixed from the Orders page');

        return back()->with('success', "Done. Overdue orders closed: {$done['overdue']}. Invoices added: {$done['invoices']}. Subscriptions added: {$done['subscriptions']}.");
    }
}
