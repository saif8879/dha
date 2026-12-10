<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class InvoiceController extends Controller
{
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

        // Check if an invoice is already generated for this order / payment
        $existingInvoice = DB::table('invoices')
            ->where('order_id', $payment->order_id)
            ->first();

        if ($existingInvoice) {
            return redirect()->route('platform-admin.invoices.show', $existingInvoice->public_id)
                ->with('info', 'An invoice has already been generated for this payment.');
        }

        $order = DB::table('orders')->where('id', $payment->order_id)->first();
        $business = DB::table('businesses')->where('id', $payment->business_id)->first();
        $user = DB::table('users')->where('id', $order->user_id ?? $business->owner_user_id ?? 0)->first();

        // Retrieve business address
        $addressRow = DB::table('business_addresses')
            ->where('business_id', $payment->business_id)
            ->orderByDesc('is_primary')
            ->first();

        $addressText = null;
        if ($addressRow) {
            $parts = array_filter([
                $addressRow->line1,
                $addressRow->line2,
                $addressRow->city_name,
                $addressRow->state_name ? $addressRow->state_name . ' - ' . $addressRow->postal_code : $addressRow->postal_code,
            ]);
            $addressText = implode(', ', $parts);
        }

        // Generate sequential invoice number: INV-YYYYMM-XXXX
        $periodPrefix = 'INV-' . date('Ym') . '-';
        $latestInPeriod = DB::table('invoices')
            ->where('invoice_number', 'like', "{$periodPrefix}%")
            ->orderByDesc('id')
            ->value('invoice_number');

        if ($latestInPeriod && preg_match('/-(\d+)$/', $latestInPeriod, $matches)) {
            $nextSeq = (int) $matches[1] + 1;
        } else {
            $nextSeq = DB::table('invoices')->count() + 1;
        }
        $invoiceNumber = $periodPrefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);

        $billingDetails = [
            'business_name' => $business->name ?? 'Valued Business Customer',
            'legal_name' => $business->legal_name ?? null,
            'gst_number' => $business->gst_number ?? null,
            'email' => $business->email ?? ($user->email ?? null),
            'phone' => (($business->phone_country_code ? '+' . ltrim($business->phone_country_code, '+') . ' ' : '') . ($business->phone ?? ($user->mobile ?? ''))),
            'address' => $addressText,
            'user_name' => $user->name ?? 'Account Owner',
            'user_email' => $user->email ?? null,
            'user_phone' => $user->mobile ?? null,
            'payment_provider' => $payment->provider ?? 'Gateway',
            'payment_id' => $payment->provider_payment_id ?? $payment->public_id,
            'payment_method' => $payment->method ?? 'online',
            'paid_at' => $payment->paid_at ?? now()->toDateTimeString(),
        ];

        $totalMinor = (int) ($payment->amount_minor ?: ($order->total_minor ?? 0));
        $taxMinor = (int) ($order->tax_minor ?? 0);
        $subtotalMinor = (int) ($order->subtotal_minor ?? ($totalMinor - $taxMinor));
        if ($subtotalMinor <= 0) {
            $subtotalMinor = $totalMinor;
        }
        $currency = $payment->currency ?? ($order->currency ?? 'INR');

        $publicId = (string) Str::ulid();

        $invoiceId = DB::table('invoices')->insertGetId([
            'public_id' => $publicId,
            'business_id' => $payment->business_id,
            'order_id' => $payment->order_id,
            'invoice_number' => $invoiceNumber,
            'invoice_date' => now()->toDateString(),
            'due_date' => now()->toDateString(),
            'subtotal_minor' => $subtotalMinor,
            'tax_minor' => $taxMinor,
            'total_minor' => $totalMinor,
            'currency' => $currency,
            'billing_details' => json_encode($billingDetails),
            'file_path' => null,
            'status' => 'paid',
            'paid_at' => $payment->paid_at ?? now()->toDateTimeString(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Generate and persist PDF file
        try {
            $invoice = DB::table('invoices')->where('id', $invoiceId)->first();
            $plan = ($order && $order->plan_id) ? DB::table('plans')->where('id', $order->plan_id)->first() : null;
            $amountInWords = $this->amountInWords(($totalMinor ?: 0) / 100, $currency);

            $pdf = Pdf::loadView('admin-panel.invoices.pdf', compact('invoice', 'order', 'payment', 'business', 'user', 'plan', 'amountInWords'))
                ->setPaper('a4', 'portrait');

            // SECURITY: invoices hold GST/billing details, so they go to the private 'local' disk
            // (never the public disk with a guessable name). The business download reads this disk.
            $fileName = "invoices/{$invoiceNumber}.pdf";
            Storage::disk('local')->put($fileName, $pdf->output());

            DB::table('invoices')->where('id', $invoiceId)->update([
                'file_path' => $fileName,
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('PDF generation on invoice create failed: ' . $e->getMessage());
        }

        return redirect()->route('platform-admin.invoices.show', $publicId)
            ->with('success', "Invoice {$invoiceNumber} generated successfully!");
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

        $amountInWords = $this->amountInWords(($invoice->total_minor ?: 0) / 100, $invoice->currency ?? 'INR');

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

        $amountInWords = $this->amountInWords(($invoice->total_minor ?: 0) / 100, $invoice->currency ?? 'INR');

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

        $amountInWords = $this->amountInWords(($invoice->total_minor ?: 0) / 100, $invoice->currency ?? 'INR');

        $pdf = Pdf::loadView('admin-panel.invoices.pdf', compact(
            'invoice', 'order', 'payment', 'business', 'user', 'plan', 'amountInWords'
        ))->setPaper('a4', 'portrait');

        return $pdf->stream("Invoice-{$invoice->invoice_number}.pdf");
    }

    /**
     * Helper to convert numbers to standard Indian / English currency words.
     */
    private function amountInWords(float $number, string $currency = 'INR'): string
    {
        $no = floor($number);
        $point = round(($number - $no) * 100);
        $hundred = null;
        $digits_1 = strlen((string) $no);
        $i = 0;
        $str = [];
        $words = [
            0 => '', 1 => 'One', 2 => 'Two',
            3 => 'Three', 4 => 'Four', 5 => 'Five', 6 => 'Six',
            7 => 'Seven', 8 => 'Eight', 9 => 'Nine',
            10 => 'Ten', 11 => 'Eleven', 12 => 'Twelve',
            13 => 'Thirteen', 14 => 'Fourteen',
            15 => 'Fifteen', 16 => 'Sixteen', 17 => 'Seventeen',
            18 => 'Eighteen', 19 => 'Nineteen', 20 => 'Twenty',
            30 => 'Thirty', 40 => 'Forty', 50 => 'Fifty',
            60 => 'Sixty', 70 => 'Seventy',
            80 => 'Eighty', 90 => 'Ninety'
        ];
        $digits = ['', 'Hundred', 'Thousand', 'Lakh', 'Crore'];

        while ($i < $digits_1) {
            $divider = ($i == 2) ? 10 : 100;
            $number_chunk = floor($no % $divider);
            $no = floor($no / $divider);
            $i += ($divider == 10) ? 1 : 2;
            if ($number_chunk) {
                $counter = count($str);
                $plural = (($counter = count($str)) && $number_chunk > 9) ? '' : null;
                $hundred = ($counter == 1 && isset($str[0]) && $str[0]) ? ' and ' : null;
                if ($number_chunk < 21) {
                    $str[] = $words[$number_chunk] . ' ' . ($digits[$counter] ?? '') . $plural . ' ' . $hundred;
                } else {
                    $str[] = $words[floor($number_chunk / 10) * 10] . ' ' . $words[$number_chunk % 10] . ' ' . ($digits[$counter] ?? '') . $plural . ' ' . $hundred;
                }
            } else {
                $str[] = null;
            }
        }

        $str = array_reverse($str);
        $result = trim(preg_replace('/\s+/', ' ', implode('', array_filter($str))));

        $currencyUnit = strtoupper($currency) === 'INR' ? 'Rupees' : strtoupper($currency);
        $subUnit = strtoupper($currency) === 'INR' ? 'Paise' : 'Cents';

        $points = '';
        if ($point > 0) {
            $pointWords = '';
            if ($point < 21) {
                $pointWords = $words[$point] ?? '';
            } else {
                $pointWords = ($words[floor($point / 10) * 10] ?? '') . ' ' . ($words[$point % 10] ?? '');
            }
            $points = ' and ' . trim($pointWords) . ' ' . $subUnit;
        }

        return ($result ? $result : 'Zero') . ' ' . $currencyUnit . $points . ' Only';
    }
}
