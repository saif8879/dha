<?php

namespace App\Services\Billing;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * One invoice per settled order. Used by the payment webhook, by a recorded offline payment and by the
 * platform "generate invoice" button, so every path gives the same numbering and the same private PDF.
 */
final class InvoiceService
{
    /** Returns the invoice of this payment's order. Creates it when the payment is paid and has none. */
    public function issueForPayment(int $paymentId): ?object
    {
        $payment = DB::table('payments')->where('id', $paymentId)->first();
        if (! $payment || strtolower((string) $payment->status) !== 'paid') {
            return null;
        }
        for ($attempt = 1; ; $attempt++) {
            try {
                [$invoice, $created] = DB::transaction(fn (): array => $this->create($payment));
                break;
            } catch (UniqueConstraintViolationException $e) {
                // Two payments settled in the same moment wanted the same number. Take the next one.
                if ($attempt >= 5) {
                    throw $e;
                }
            }
        }
        if ($created) {
            $this->storePdf($invoice, $payment);
        }

        return DB::table('invoices')->where('id', $invoice->id)->first();
    }

    /** @return array{0: object, 1: bool} */
    private function create(object $payment): array
    {
        $order = DB::table('orders')->where('id', $payment->order_id)->lockForUpdate()->first();
        if ($existing = DB::table('invoices')->where('order_id', $payment->order_id)->first()) {
            return [$existing, false];
        }
        $business = DB::table('businesses')->where('id', $payment->business_id)->first();
        $user = DB::table('users')->where('id', $order->user_id ?? $business->owner_user_id ?? 0)->first();
        $address = BillingAccount::billingAddress((int) $payment->business_id);

        $prefix = 'INV-'.now()->format('Ym').'-';
        $latest = DB::table('invoices')->where('invoice_number', 'like', $prefix.'%')->orderByDesc('id')->value('invoice_number');
        $sequence = $latest && preg_match('/-(\d+)$/', $latest, $m) ? (int) $m[1] + 1 : DB::table('invoices')->count() + 1;

        $total = (int) ($payment->amount_minor ?: ($order->total_minor ?? 0));
        $tax = (int) ($order->tax_minor ?? 0);
        $subtotal = (int) ($order->subtotal_minor ?? 0) ?: $total - $tax;
        $paidAt = $payment->paid_at ?: now()->toDateTimeString();
        $countryCode = $business->phone_country_code ?? null;

        $id = DB::table('invoices')->insertGetId([
            'public_id' => (string) Str::ulid(), 'business_id' => $payment->business_id, 'order_id' => $payment->order_id,
            'invoice_number' => $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT),
            'invoice_date' => now()->toDateString(), 'due_date' => now()->toDateString(),
            'subtotal_minor' => $subtotal, 'tax_minor' => $tax, 'total_minor' => $total,
            'currency' => $payment->currency ?: ($order->currency ?? 'INR'),
            'billing_details' => json_encode([
                'business_name' => $business->name ?? 'Valued Business Customer',
                'legal_name' => $business->legal_name ?? null,
                'gst_number' => ($address && $address->iso2 !== 'IN') ? null : ($business->gst_number ?? null),
                'country_code' => $address?->iso2,
                'email' => $business->email ?? ($user->email ?? null),
                'phone' => ($countryCode ? '+'.ltrim($countryCode, '+').' ' : '').($business->phone ?? ($user->mobile ?? '')),
                'address' => $address ? implode(', ', array_filter([$address->line1, $address->line2, $address->city_name, trim(($address->state_name ?? $address->state ?? '').' '.($address->postal_code ?? '')), $address->country])) : null,
                'user_name' => $user->name ?? 'Account Owner',
                'user_email' => $user->email ?? null,
                'user_phone' => $user->mobile ?? null,
                'payment_provider' => $payment->provider ?: 'Gateway',
                'payment_id' => $payment->provider_payment_id ?: $payment->public_id,
                'payment_method' => $payment->method ?: 'online',
                'paid_at' => $paidAt,
            ]),
            'file_path' => null, 'status' => 'paid', 'paid_at' => $paidAt, 'created_at' => now(), 'updated_at' => now(),
        ]);

        return [DB::table('invoices')->where('id', $id)->first(), true];
    }

    /** The PDF is extra: the download page can build it again, so a failure here never undoes a payment. */
    private function storePdf(object $invoice, object $payment): void
    {
        try {
            $order = DB::table('orders')->where('id', $invoice->order_id)->first();
            $business = DB::table('businesses')->where('id', $invoice->business_id)->first();
            $user = DB::table('users')->where('id', $order->user_id ?? $business->owner_user_id ?? 0)->first();
            $plan = ($order->plan_id ?? null) ? DB::table('plans')->where('id', $order->plan_id)->first() : null;
            $amountInWords = $this->amountInWords($invoice->total_minor / 100, $invoice->currency ?: 'INR');
            $pdf = Pdf::loadView('admin-panel.invoices.pdf', compact('invoice', 'order', 'payment', 'business', 'user', 'plan', 'amountInWords'))->setPaper('a4', 'portrait');
            // SECURITY: invoices hold GST and billing details, so they go to the private 'local' disk only.
            $file = "invoices/{$invoice->invoice_number}.pdf";
            Storage::disk('local')->put($file, $pdf->output());
            DB::table('invoices')->where('id', $invoice->id)->update(['file_path' => $file]);
        } catch (\Throwable $e) {
            Log::error('Invoice PDF could not be created.', ['invoice' => $invoice->invoice_number, 'error' => $e->getMessage()]);
        }
    }

    /**
     * Helper to convert numbers to standard Indian / English currency words.
     */
    /**
     * The bill lines of an order: base fee, add-ons and wallet top-up as separate amounts (Monthly Bundle).
     * Older orders without saved lines show one line for the whole amount.
     *
     * @return array<int, array{name: string, detail: string, quantity: int, unit: float, amount: float}>
     */
    public static function lines(?object $order, ?object $plan, object $invoice): array
    {
        $saved = json_decode((string) ($order->line_items ?? ''), true) ?: [];
        if ($saved) {
            $saved = array_values(array_filter($saved, fn (array $line) => ($line['type'] ?? '') !== 'tax'));
            return array_map(fn (array $line) => [
                'name' => (string) $line['name'],
                'detail' => match ($line['type'] ?? '') {
                    'base' => 'Monthly Bundle package for one billing month. Includes the package\'s AI credits for that month.',
                    'add_on' => 'Monthly add-on above the package limit, for the billing month.',
                    'top_up' => 'Prepaid AI wallet credits. Bought credits carry forward and never expire.',
                    'credit' => 'Adjusted for the unused days of the previous package (upgrade).',
                    default => 'Dhanode service.',
                },
                'quantity' => (int) ($line['quantity'] ?? 1), 'unit' => ((int) ($line['unit_minor'] ?? 0)) / 100, 'amount' => ((int) ($line['amount_minor'] ?? 0)) / 100,
            ], $saved);
        }
        $type = (string) ($order->order_type ?? '');
        $name = match (true) {
            in_array($type, ['subscription_change', 'plan_subscription'], true) => ($plan->name ?? 'Dhanode package').' monthly fee',
            in_array($type, ['credit_pack', 'credit_top_up'], true) => 'AI wallet credits',
            $type === '' => 'Dhanode service',
            default => Str::headline($type),
        };
        $amount = ((int) ($invoice->subtotal_minor ?: $invoice->total_minor ?: 0)) / 100;

        return [['name' => $name, 'detail' => 'Software-as-a-Service access to the Dhanode platform.', 'quantity' => 1, 'unit' => $amount, 'amount' => $amount]];
    }

    public static function taxLines(?object $order): array
    {
        $lines = json_decode((string) ($order->line_items ?? ''), true) ?: [];

        return array_values(array_filter($lines, fn (array $line) => ($line['type'] ?? '') === 'tax'));
    }

    public function amountInWords(float $number, string $currency = 'INR'): string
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

        $currencyUnit = match (strtoupper($currency)) { 'INR' => 'Rupees', 'USD' => 'US Dollars', default => strtoupper($currency) };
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
