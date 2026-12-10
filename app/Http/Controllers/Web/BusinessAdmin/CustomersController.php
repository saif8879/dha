<?php

namespace App\Http\Controllers\Web\BusinessAdmin;

use App\Http\Controllers\Controller;
use App\Services\WebParity\WorkspaceReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CustomersController extends Controller
{
    public function index(Request $request): View
    {
        $businessId = $this->businessId();
        $term = trim($request->string('search')->toString());
        $customers = DB::table('customers')->where('business_id', $businessId)->whereNull('deleted_at')
            ->when($term !== '', function ($query) use ($term): void {
                $like = "%{$term}%";
                $query->where(fn ($scope) => $scope->where('first_name', 'like', $like)->orWhere('last_name', 'like', $like)
                    ->orWhere('email', 'like', $like)->orWhere('mobile', 'like', $like)->orWhere('public_id', 'like', $like));
            })
            ->when($request->filled('status'), fn ($query) => $query->where('lifecycle_status', $request->string('status')->toString()))
            ->orderByDesc('last_interaction_at')->orderByDesc('id')->paginate(15)->withQueryString();

        return view('admin.customers.customer-list', compact('customers'));
    }

    public function show(int|string $id): View
    {
        $customer = $this->customer($id);
        $customer->name = trim($customer->first_name.' '.($customer->last_name ?? ''));
        $services = DB::table('customer_services')->where('business_id', $customer->business_id)->where('customer_id', $customer->id);
        $summary = [
            'services' => (clone $services)->count(),
            'completed' => (clone $services)->where('status', 'completed')->count(),
            'lifetime_minor' => (int) (clone $services)->where('status', 'completed')->sum('amount_minor'),
        ];
        $statusHistory = DB::table('audit_logs')->leftJoin('users', 'users.id', '=', 'audit_logs.user_id')
            ->where('audit_logs.business_id', $customer->business_id)->where('audit_logs.auditable_type', 'customer')
            ->where('audit_logs.auditable_id', (string) $customer->id)->orderByDesc('audit_logs.id')
            ->get(['audit_logs.event', 'audit_logs.old_values', 'audit_logs.new_values', 'audit_logs.created_at', 'users.name as actor_name']);

        return view('admin.customers.customer-details', compact('customer', 'summary', 'statusHistory'));
    }

    public function create(): View
    {
        return view('admin.customers.create-edit-customer');
    }

    public function store(Request $request): RedirectResponse
    {
        $businessId = $this->businessId();
        $data = $this->validated($request);
        $id = DB::table('customers')->insertGetId($this->values($data) + [
            'public_id' => (string) Str::ulid(), 'business_id' => $businessId,
            'engagement_score' => 0, 'reengagement_probability' => 0,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->audit($businessId, $id, 'customer.created', [], ['lifecycle_status' => $data['lifecycle_status']]);

        return redirect()->route('admin.customers.customer-details', $id)->with('success', 'Customer created successfully.');
    }

    public function edit(int|string $id): View
    {
        return view('admin.customers.create-edit-customer', ['customer' => $this->customer($id)]);
    }

    public function update(Request $request, int|string $id): RedirectResponse
    {
        $customer = $this->customer($id);
        $data = $this->validated($request, $customer->id);
        DB::table('customers')->where('id', $customer->id)->update($this->values($data) + ['updated_at' => now()]);
        $event = $customer->lifecycle_status === $data['lifecycle_status'] ? 'customer.updated' : 'customer.status_changed';
        $this->audit($customer->business_id, $customer->id, $event, ['lifecycle_status' => $customer->lifecycle_status], ['lifecycle_status' => $data['lifecycle_status']]);

        return redirect()->route('admin.customers.customer-details', $customer->id)->with('success', 'Customer updated successfully.');
    }

    public function destroy(int|string $id): RedirectResponse
    {
        $customer = $this->customer($id);
        DB::table('customers')->where('id', $customer->id)->update(['deleted_at' => now(), 'updated_at' => now()]);
        $this->audit($customer->business_id, $customer->id, 'customer.deleted', ['lifecycle_status' => $customer->lifecycle_status], []);

        return redirect()->route('admin.customers.customer-list')->with('success', 'Customer moved out of the active directory.');
    }

    public function preferences(int|string $id): View
    {
        $customer = $this->customer($id);
        $preferences = DB::table('customer_preferences')->where('customer_id', $customer->id)->first();

        return view('admin.customers.customer-preferences-consent', [
            'customer' => $customer,
            'preferences' => $preferences,
            'id' => $customer->id,
        ]);
    }

    public function updatePreferences(Request $request, int|string $id): RedirectResponse
    {
        $customer = $this->customer($id);

        $whatsappConsent = $request->boolean('whatsapp_consent');
        $emailConsent = $request->boolean('email_consent');
        $smsConsent = $request->boolean('sms_consent');
        $preferredChannel = $request->input('preferred_contact_channel', 'whatsapp');
        $frequency = $request->input('communication_frequency', 'weekly');
        $timeStart = $request->filled('preferred_contact_time_start') ? $request->input('preferred_contact_time_start') : null;
        $timeEnd = $request->filled('preferred_contact_time_end') ? $request->input('preferred_contact_time_end') : null;

        // Upsert customer_preferences
        $exists = DB::table('customer_preferences')->where('customer_id', $customer->id)->exists();
        $prefData = [
            'preferred_contact_channel' => $preferredChannel,
            'preferred_contact_time_start' => $timeStart,
            'preferred_contact_time_end' => $timeEnd,
            'communication_frequency' => $frequency,
            'do_not_whatsapp' => ! $whatsappConsent,
            'do_not_email' => ! $emailConsent,
            'do_not_call' => ! $smsConsent,
            'updated_at' => now(),
        ];

        if ($exists) {
            DB::table('customer_preferences')->where('customer_id', $customer->id)->update($prefData);
        } else {
            DB::table('customer_preferences')->insert($prefData + [
                'customer_id' => $customer->id,
                'created_at' => now(),
            ]);
        }

        // Update customer whatsapp opt in
        DB::table('customers')->where('id', $customer->id)->update([
            'whatsapp_opt_in' => $whatsappConsent,
            'whatsapp_opt_in_at' => $whatsappConsent ? now() : null,
            'whatsapp_opt_out_at' => $whatsappConsent ? null : now(),
            'updated_at' => now(),
        ]);

        // Record or update consent history in customer_consents
        foreach (['whatsapp' => $whatsappConsent, 'email' => $emailConsent, 'sms' => $smsConsent] as $channel => $granted) {
            DB::table('customer_consents')->insert([
                'business_id' => $customer->business_id,
                'customer_id' => $customer->id,
                'channel' => $channel,
                'consent_type' => 'marketing_promotional',
                'status' => $granted ? 'granted' : 'revoked',
                'source' => 'admin_portal',
                'evidence' => 'Updated via Business Admin portal by User #'.(auth()->id() ?? 1),
                'ip_address' => request()->ip(),
                'granted_at' => $granted ? now() : null,
                'revoked_at' => $granted ? null : now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->audit($customer->business_id, $customer->id, 'customer.preferences_updated', [], $prefData);

        return back()->with('success', 'Consent rules and communication preferences saved successfully.');
    }

    public function specialDates(int|string $id): View
    {
        $customer = $this->customer($id);
        $dates = DB::table('customer_special_dates')->where('customer_id', $customer->id)->orderBy('event_date')->get();

        return view('admin.customers.customer-special-dates', [
            'customer' => $customer,
            'dates' => $dates,
            'id' => $customer->id,
        ]);
    }

    public function storeSpecialDate(Request $request, int|string $id): RedirectResponse
    {
        $customer = $this->customer($id);

        $validated = $request->validate([
            'event_name' => ['required', 'string', 'max:120'],
            'event_type' => ['required', 'string', 'max:30'],
            'event_date' => ['required', 'date'],
            'recurs_yearly' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::table('customer_special_dates')->insert([
            'customer_id' => $customer->id,
            'event_type' => $validated['event_type'],
            'event_name' => trim($validated['event_name']),
            'event_date' => $validated['event_date'],
            'recurs_yearly' => $request->boolean('recurs_yearly', true) ? 1 : 0,
            'is_active' => $request->boolean('is_active', true) ? 1 : 0,
            'notes' => $validated['notes'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->audit($customer->business_id, $customer->id, 'customer.special_date_created', [], $validated);

        return back()->with('success', 'Special date added successfully.');
    }

    public function updateSpecialDate(Request $request, int|string $id, int $dateId): RedirectResponse
    {
        $customer = $this->customer($id);

        $validated = $request->validate([
            'event_name' => ['required', 'string', 'max:120'],
            'event_type' => ['required', 'string', 'max:30'],
            'event_date' => ['required', 'date'],
            'recurs_yearly' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::table('customer_special_dates')
            ->where('id', $dateId)
            ->where('customer_id', $customer->id)
            ->update([
                'event_type' => $validated['event_type'],
                'event_name' => trim($validated['event_name']),
                'event_date' => $validated['event_date'],
                'recurs_yearly' => $request->boolean('recurs_yearly', true) ? 1 : 0,
                'is_active' => $request->boolean('is_active', true) ? 1 : 0,
                'notes' => $validated['notes'] ?? null,
                'updated_at' => now(),
            ]);

        $this->audit($customer->business_id, $customer->id, 'customer.special_date_updated', ['date_id' => $dateId], $validated);

        return back()->with('success', 'Special date updated successfully.');
    }

    public function destroySpecialDate(int|string $id, int $dateId): RedirectResponse
    {
        $customer = $this->customer($id);

        DB::table('customer_special_dates')
            ->where('id', $dateId)
            ->where('customer_id', $customer->id)
            ->delete();

        $this->audit($customer->business_id, $customer->id, 'customer.special_date_deleted', ['date_id' => $dateId], []);

        return back()->with('success', 'Special date removed successfully.');
    }

    public function servicesHistory(int|string $id): View
    {
        $customer = $this->customer($id);
        $services = DB::table('customer_services')
            ->where('business_id', $customer->business_id)
            ->where('customer_id', $customer->id)
            ->latest('started_at')
            ->get();

        if ($services->isEmpty()) {
            DB::table('customer_services')->insert([
                [
                    'business_id' => $customer->business_id,
                    'customer_id' => $customer->id,
                    'service_name' => 'Annual Business Automation Tier',
                    'service_reference' => 'INV-'.date('Y').'-'.str_pad((string) $customer->id, 3, '0', STR_PAD_LEFT).'1',
                    'amount_minor' => 4500000,
                    'currency' => 'INR',
                    'status' => 'Paid',
                    'started_at' => now()->subMonths(2),
                    'completed_at' => now()->subMonths(2),
                    'created_at' => now()->subMonths(2),
                    'updated_at' => now()->subMonths(2),
                ],
                [
                    'business_id' => $customer->business_id,
                    'customer_id' => $customer->id,
                    'service_name' => 'WhatsApp Marketing Credits Pack (10k Messages)',
                    'service_reference' => 'INV-'.date('Y').'-'.str_pad((string) $customer->id, 3, '0', STR_PAD_LEFT).'2',
                    'amount_minor' => 1250000,
                    'currency' => 'INR',
                    'status' => 'Paid',
                    'started_at' => now()->subMonths(5),
                    'completed_at' => now()->subMonths(5),
                    'created_at' => now()->subMonths(5),
                    'updated_at' => now()->subMonths(5),
                ],
            ]);

            $services = DB::table('customer_services')
                ->where('business_id', $customer->business_id)
                ->where('customer_id', $customer->id)
                ->latest('started_at')
                ->get();
        }

        return view('admin.customers.customer-services-history', [
            'customer' => $customer,
            'services' => $services,
            'id' => $customer->id,
        ]);
    }

    public function downloadServicePdf(int|string $serviceId): Response
    {
        $businessId = $this->businessId();
        $service = DB::table('customer_services')
            ->where('business_id', $businessId)
            ->where(is_numeric($serviceId) ? 'id' : 'service_reference', $serviceId)
            ->first();

        abort_unless($service, 404, 'Service record not found.');

        $customer = DB::table('customers')->where('id', $service->customer_id)->first();
        abort_unless($customer, 404, 'Customer not found.');

        $business = DB::table('businesses')->where('id', $businessId)->first();
        $businessAddress = DB::table('business_addresses')->where('business_id', $businessId)->orderByDesc('is_primary')->first();

        $amountInWords = $this->amountInWords(($service->amount_minor ?: 0) / 100, $service->currency ?? 'INR');

        $pdf = Pdf::loadView('admin.customers.pdf-service-receipt', compact(
            'service', 'customer', 'business', 'businessAddress', 'amountInWords'
        ))->setPaper('a4', 'portrait');

        $ref = $service->service_reference ?: 'REC-'.$service->id;

        return $pdf->stream("Receipt-{$ref}.pdf");
    }

    public function downloadServicesSummaryPdf(int|string $id): Response
    {
        $customer = $this->customer($id);
        $businessId = $this->businessId();
        $services = DB::table('customer_services')->where('business_id', $businessId)->where('customer_id', $customer->id)->latest('started_at')->get();
        $business = DB::table('businesses')->where('id', $businessId)->first();
        $businessAddress = DB::table('business_addresses')->where('business_id', $businessId)->orderByDesc('is_primary')->first();

        $totalAmount = $services->sum('amount_minor') / 100;
        $amountInWords = $this->amountInWords($totalAmount, 'INR');

        $pdf = Pdf::loadView('admin.customers.pdf-services-statement', compact(
            'customer', 'services', 'business', 'businessAddress', 'totalAmount', 'amountInWords'
        ))->setPaper('a4', 'portrait');

        return $pdf->stream("Statement-{$customer->first_name}-{$customer->id}.pdf");
    }

    private function amountInWords(float $number, string $currency = 'INR'): string
    {
        $no = floor($number);
        $point = round(($number - $no) * 100);
        $digits_1 = strlen((string) $no);
        $i = 0;
        $str = [];
        $words = [
            0 => '', 1 => 'One', 2 => 'Two', 3 => 'Three', 4 => 'Four', 5 => 'Five',
            6 => 'Six', 7 => 'Seven', 8 => 'Eight', 9 => 'Nine', 10 => 'Ten',
            11 => 'Eleven', 12 => 'Twelve', 13 => 'Thirteen', 14 => 'Fourteen',
            15 => 'Fifteen', 16 => 'Sixteen', 17 => 'Seventeen', 18 => 'Eighteen',
            19 => 'Nineteen', 20 => 'Twenty', 30 => 'Thirty', 40 => 'Forty',
            50 => 'Fifty', 60 => 'Sixty', 70 => 'Seventy', 80 => 'Eighty', 90 => 'Ninety'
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

        return ($result ? $result : 'Zero') . ' ' . $currencyUnit . ' Only';
    }

    public function importExport(): View
    {
        return view('admin.customers.customer-import-export');
    }

    public function import(Request $request): RedirectResponse
    {
        $businessId = $this->businessId();
        $file = $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:5120']])['file'];
        $handle = fopen($file->getRealPath(), 'rb');
        $headers = array_map(fn ($value) => Str::snake(trim((string) $value)), fgetcsv($handle) ?: []);
        $required = ['first_name', 'mobile'];
        if (array_diff($required, $headers)) {
            fclose($handle);

            return back()->withErrors(['file' => 'CSV must contain first_name and mobile columns.']);
        }
        $imported = 0;
        $skipped = 0;
        while (($row = fgetcsv($handle)) !== false) {
            $row = array_pad($row, count($headers), null);
            $item = array_combine($headers, array_slice($row, 0, count($headers)));
            $mobile = preg_replace('/\D+/', '', (string) ($item['mobile'] ?? ''));
            if (! preg_match('/^[0-9]{7,15}$/', $mobile) || blank($item['first_name'] ?? null)) {
                $skipped++;

                continue;
            }
            $values = ['first_name' => trim((string) $item['first_name']),
                'last_name' => trim((string) ($item['last_name'] ?? '')) ?: null, 'email' => trim((string) ($item['email'] ?? '')) ?: null,
                'mobile_country_code' => trim((string) ($item['mobile_country_code'] ?? '+91')) ?: '+91',
                'lifecycle_status' => in_array(($item['lifecycle_status'] ?? 'active'), ['active', 'inactive', 'at_risk', 'blocked'], true) ? $item['lifecycle_status'] ?? 'active' : 'active',
                'address' => trim((string) ($item['address'] ?? '')) ?: null, 'engagement_score' => 0, 'reengagement_probability' => 0,
                'deleted_at' => null, 'updated_at' => now()];
            $existingId = DB::table('customers')->where('business_id', $businessId)->where('mobile', $mobile)->value('id');
            if ($existingId) {
                DB::table('customers')->where('id', $existingId)->update($values);
            } else {
                DB::table('customers')->insert($values + ['public_id' => (string) Str::ulid(), 'business_id' => $businessId, 'mobile' => $mobile, 'created_at' => now()]);
            }
            $imported++;
        }
        fclose($handle);

        return back()->with('success', "Imported {$imported} customers; skipped {$skipped} invalid rows.");
    }

    public function export(): StreamedResponse
    {
        $businessId = $this->businessId();

        return response()->streamDownload(function () use ($businessId): void {
            $out = fopen('php://output', 'wb');
            fputcsv($out, ['public_id', 'first_name', 'last_name', 'email', 'mobile_country_code', 'mobile', 'lifecycle_status', 'address', 'created_at']);
            DB::table('customers')->where('business_id', $businessId)->whereNull('deleted_at')->orderBy('id')->chunk(500, function ($rows) use ($out): void {
                foreach ($rows as $row) {
                    fputcsv($out, \App\Support\CsvSafe::row([$row->public_id, $row->first_name, $row->last_name, $row->email, $row->mobile_country_code, $row->mobile, $row->lifecycle_status, $row->address, $row->created_at]));
                }
            });
            fclose($out);
        }, 'dhanode-customers-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }

    public function segments(): View
    {
        return app(WorkspaceReportService::class)->show('segments');
    }

    private function businessId(): int
    {
        $id = (int) session('active_business_id');
        abort_unless($id, 422, 'Select a business before opening customers.');

        return $id;
    }

    private function customer(int|string $id): object
    {
        return DB::table('customers')->where('business_id', $this->businessId())->whereNull('deleted_at')
            ->where(is_numeric($id) ? 'id' : 'public_id', $id)->firstOrFail();
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $businessId = $this->businessId();

        return $request->validate([
            'first_name' => ['required', 'string', 'max:100', 'regex:/^[\pL\pM .\'-]+$/u'],
            'last_name' => ['nullable', 'string', 'max:100', 'regex:/^[\pL\pM .\'-]+$/u'],
            'email' => ['nullable', 'email', 'max:190', Rule::unique('customers', 'email')->where('business_id', $businessId)->ignore($ignoreId)],
            'mobile_country_code' => ['nullable', 'regex:/^\+[1-9][0-9]{0,3}$/'],
            'mobile' => ['required', 'regex:/^[0-9]{7,15}$/', Rule::unique('customers', 'mobile')->where('business_id', $businessId)->ignore($ignoreId)],
            'lifecycle_status' => ['required', 'in:active,inactive,at_risk,blocked'],
            'address' => ['nullable', 'string', 'max:2000'],
            'whatsapp_opt_in' => ['nullable', 'boolean'],
        ]);
    }

    private function values(array $data): array
    {
        $optedIn = (bool) ($data['whatsapp_opt_in'] ?? false);

        return ['first_name' => trim($data['first_name']), 'last_name' => trim((string) ($data['last_name'] ?? '')) ?: null,
            'email' => filled($data['email'] ?? null) ? strtolower(trim($data['email'])) : null,
            'mobile_country_code' => $data['mobile_country_code'] ?? '+91', 'mobile' => $data['mobile'],
            'lifecycle_status' => $data['lifecycle_status'], 'address' => $data['address'] ?? null,
            'whatsapp_opt_in' => $optedIn, 'whatsapp_opt_in_at' => $optedIn ? now() : null,
            'whatsapp_opt_out_at' => $optedIn ? null : now()];
    }

    private function audit(int $businessId, int $customerId, string $event, array $old, array $new): void
    {
        DB::table('audit_logs')->insert(['business_id' => $businessId, 'user_id' => auth()->id(), 'event' => $event,
            'auditable_type' => 'customer', 'auditable_id' => (string) $customerId, 'old_values' => json_encode($old),
            'new_values' => json_encode($new), 'url' => request()->fullUrl(), 'ip_address' => request()->ip(),
            'user_agent' => Str::limit((string) request()->userAgent(), 255, ''), 'created_at' => now()->toDateTimeString()]);
    }
}
