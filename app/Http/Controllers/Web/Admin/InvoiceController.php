<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Services\Billing\InvoiceService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function __construct(private readonly InvoiceService $invoices) {}

    /**
     * Invoices listing redirects to the Invoices tab inside the Orders & Billing hub.
     */
    public function index(Request $request): RedirectResponse
    {
        return redirect()->route('platform-admin.orders.index', array_merge($request->query(), ['tab' => 'invoices']));
    }

    /**
     * Generate an invoice for a transaction with payment status 'paid'.
     */
    public function generate(Request $request, string $paymentPublicId): RedirectResponse
    {
        $payment = DB::table('payments')
            ->where(is_numeric($paymentPublicId) ? 'id' : 'public_id', $paymentPublicId)
            ->first();

        if (!$payment) {
            return redirect()->back()->with('error', 'Payment transaction not found.');
        }

        if (strtolower($payment->status) !== 'paid') {
            return redirect()->back()->with('error', 'Invoices can only be generated for transactions whose payment status is paid.');
        }

        $exists = DB::table('invoices')->where('order_id', $payment->order_id)->exists();
        $invoice = $this->invoices->issueForPayment((int) $payment->id);

        return redirect()->route('platform-admin.invoices.show', $invoice->public_id)->with(
            $exists ? 'info' : 'success',
            $exists ? 'An invoice has already been generated for this payment.' : "Invoice {$invoice->invoice_number} generated successfully!",
        );
    }

    /**
     * Show invoice details with interactive standard visual preview.
     */
    public function show(string $id): View
    {
        $invoice = DB::table('invoices')
            ->where(is_numeric($id) ? 'id' : 'public_id', $id)
            ->first();

        abort_unless($invoice, 404, 'Invoice not found.');

        $order = DB::table('orders')->where('id', $invoice->order_id)->first();
        $payment = DB::table('payments')->where('order_id', $invoice->order_id)->orderByDesc('id')->first();
        $business = DB::table('businesses')->where('id', $invoice->business_id)->first();
        $user = DB::table('users')->where('id', $order->user_id ?? $business->owner_user_id ?? 0)->first();
        $plan = ($order && $order->plan_id) ? DB::table('plans')->where('id', $order->plan_id)->first() : null;

        $amountInWords = $this->invoices->amountInWords(($invoice->total_minor ?: 0) / 100, $invoice->currency ?? 'INR');

        return view('admin-panel.invoices.show', compact(
            'invoice', 'order', 'payment', 'business', 'user', 'plan', 'amountInWords'
        ));
    }

    /**
     * Download the invoice as a PDF file.
     */
    public function download(string $id): Response
    {
        $invoice = DB::table('invoices')
            ->where(is_numeric($id) ? 'id' : 'public_id', $id)
            ->first();

        abort_unless($invoice, 404, 'Invoice not found.');

        $order = DB::table('orders')->where('id', $invoice->order_id)->first();
        $payment = DB::table('payments')->where('order_id', $invoice->order_id)->orderByDesc('id')->first();
        $business = DB::table('businesses')->where('id', $invoice->business_id)->first();
        $user = DB::table('users')->where('id', $order->user_id ?? $business->owner_user_id ?? 0)->first();
        $plan = ($order && $order->plan_id) ? DB::table('plans')->where('id', $order->plan_id)->first() : null;

        $amountInWords = $this->invoices->amountInWords(($invoice->total_minor ?: 0) / 100, $invoice->currency ?? 'INR');

        $pdf = Pdf::loadView('admin-panel.invoices.pdf', compact(
            'invoice', 'order', 'payment', 'business', 'user', 'plan', 'amountInWords'
        ))->setPaper('a4', 'portrait');

        $downloadName = "Invoice-{$invoice->invoice_number}.pdf";

        return $pdf->download($downloadName);
    }

    /**
     * Stream the invoice PDF inline in the browser.
     */
    public function previewPdf(string $id): Response
    {
        $invoice = DB::table('invoices')
            ->where(is_numeric($id) ? 'id' : 'public_id', $id)
            ->first();

        abort_unless($invoice, 404, 'Invoice not found.');

        $order = DB::table('orders')->where('id', $invoice->order_id)->first();
        $payment = DB::table('payments')->where('order_id', $invoice->order_id)->orderByDesc('id')->first();
        $business = DB::table('businesses')->where('id', $invoice->business_id)->first();
        $user = DB::table('users')->where('id', $order->user_id ?? $business->owner_user_id ?? 0)->first();
        $plan = ($order && $order->plan_id) ? DB::table('plans')->where('id', $order->plan_id)->first() : null;

        $amountInWords = $this->invoices->amountInWords(($invoice->total_minor ?: 0) / 100, $invoice->currency ?? 'INR');

        $pdf = Pdf::loadView('admin-panel.invoices.pdf', compact(
            'invoice', 'order', 'payment', 'business', 'user', 'plan', 'amountInWords'
        ))->setPaper('a4', 'portrait');

        return $pdf->stream("Invoice-{$invoice->invoice_number}.pdf");
    }
}
