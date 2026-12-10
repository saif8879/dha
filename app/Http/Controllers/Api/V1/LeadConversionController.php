<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Api\ApiEndpointService;
use App\Support\ApiResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LeadConversionController extends Controller
{
    public function __construct(private readonly ApiEndpointService $endpoints) {}

    public function createBusinessesLeadsConvert(Request $request): Response
    {
        $business = $request->attributes->get('business');
        $lead = DB::table('leads')->where('business_id', $business->id)
            ->where('public_id', $request->route('lead'))->whereNull('deleted_at')->first();
        abort_unless($lead, 404, 'Lead not found.');
        $currentStatus = DB::table('lead_statuses')->where('id', $lead->status_id)->first();
        abort_if($currentStatus && ((bool) $currentStatus->is_final || in_array($currentStatus->category, ['won', 'lost'], true)), 422, 'This lead is already closed.');
        $data = $request->validate(['deal_value' => ['required', 'numeric', 'min:0'], 'notes' => ['nullable', 'string', 'max:2000']]);
        $status = DB::table('lead_statuses')->where(fn ($q) => $q->where('business_id', $business->id)->orWhereNull('business_id'))
            ->where('category', 'won')->orderByDesc('business_id')->orderBy('sort_order')->first();
        abort_unless($status, 422, 'Won lead status is not configured.');
        $stage = DB::table('lead_pipeline_stages')->where('pipeline_id', $lead->pipeline_id)->where('is_won', true)->first();
        $customerId = DB::transaction(function () use ($request, $business, $lead, $data, $status, $stage): int {
            $customerId = $this->findOrCreateCustomerFromLead($lead, $business->id, (float) $data['deal_value']);
            DB::table('leads')->where('id', $lead->id)->update([
                'status_id' => $status->id, 'stage_id' => $stage?->id ?: $lead->stage_id,
                'customer_id' => $customerId,
                'budget_max_minor' => (int) round(((float) $data['deal_value']) * 100),
                'converted_at' => now(), 'lost_at' => null, 'last_activity_at' => now(), 'updated_at' => now(),
            ]);
            $this->recordCustomerService($lead, $business->id, $customerId, (float) $data['deal_value']);
            DB::table('whatsapp_contacts')->where('business_id', $business->id)->where('lead_id', $lead->id)->update(['customer_id' => $customerId, 'updated_at' => now()]);
            DB::table('whatsapp_conversations')->where('business_id', $business->id)->where('lead_id', $lead->id)->update(['customer_id' => $customerId, 'updated_at' => now()]);
            DB::table('lead_activities')->insert([
                'public_id' => (string) Str::ulid(), 'business_id' => $business->id,
                'branch_id' => $lead->branch_id, 'lead_id' => $lead->id,
                'actor_user_id' => $request->user()->id, 'activity_type' => 'lead_converted',
                'subject' => 'Lead converted to won', 'description' => $data['notes'] ?? 'Lead marked as won.',
                'new_values' => json_encode(['deal_value' => (float) $data['deal_value'], 'status' => $status->code, 'customer_id' => $customerId]),
                'activity_at' => now(), 'created_at' => now(), 'updated_at' => now(),
            ]);

            return $customerId;
        });
        app(\App\Services\Crm\LeadNotificationService::class)->changed($lead->id, $lead);
        $customerPublicId = DB::table('customers')->where('id', $customerId)->value('public_id');
        return ApiResponse::success(['lead_id' => $lead->public_id, 'customer_id' => $customerPublicId, 'status' => $status->code, 'deal_value' => (float) $data['deal_value']], 'Lead converted successfully');
    }

    private function findOrCreateCustomerFromLead(object $lead, int $businessId, float $dealValue): int
    {
        if ($lead->customer_id) {
            return (int) $lead->customer_id;
        }

        $customer = null;
        if (filled($lead->mobile)) {
            $customer = DB::table('customers')
                ->where('business_id', $businessId)
                ->whereNull('deleted_at')
                ->where('mobile', $lead->mobile)
                ->when(filled($lead->mobile_country_code), fn ($query) => $query->where('mobile_country_code', $lead->mobile_country_code))
                ->first();
        }
        if (! $customer && filled($lead->email)) {
            $customer = DB::table('customers')
                ->where('business_id', $businessId)
                ->whereNull('deleted_at')
                ->where('email', $lead->email)
                ->first();
        }
        if ($customer) {
            DB::table('customers')->where('id', $customer->id)->update([
                'primary_branch_id' => $customer->primary_branch_id ?: $lead->branch_id,
                'last_interaction_at' => now(),
                'updated_at' => now(),
            ]);
            return (int) $customer->id;
        }

        return (int) DB::table('customers')->insertGetId([
            'public_id' => (string) Str::ulid(),
            'business_id' => $businessId,
            'primary_branch_id' => $lead->branch_id,
            'first_name' => $lead->first_name,
            'last_name' => $lead->last_name,
            'email' => $lead->email,
            'mobile_country_code' => $lead->mobile_country_code,
            'mobile' => $lead->mobile ?: '',
            'source_id' => $lead->source_id,
            'lifecycle_status' => 'active',
            'engagement_score' => max((float) ($lead->final_score ?? 0), (float) ($lead->ai_score ?? 0)),
            'whatsapp_opt_in' => filled($lead->mobile),
            'last_interaction_at' => now(),
            'metadata' => json_encode([
                'converted_from_lead_id' => $lead->public_id,
                'company_name' => $lead->company_name,
                'requirement' => $lead->requirement,
                'deal_value' => $dealValue,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function recordCustomerService(object $lead, int $businessId, int $customerId, float $dealValue): void
    {
        $exists = DB::table('customer_services')->where('business_id', $businessId)->where('lead_id', $lead->id)->exists();
        if ($exists) {
            DB::table('customer_services')->where('business_id', $businessId)->where('lead_id', $lead->id)->update([
                'customer_id' => $customerId,
                'amount_minor' => (int) round($dealValue * 100),
                'completed_at' => now(),
                'status' => 'completed',
                'updated_at' => now(),
            ]);
            return;
        }

        DB::table('customer_services')->insert([
            'business_id' => $businessId,
            'branch_id' => $lead->branch_id,
            'customer_id' => $customerId,
            'lead_id' => $lead->id,
            'service_name' => Str::limit($lead->requirement ?: $lead->company_name ?: 'Won deal', 190, ''),
            'amount_minor' => (int) round($dealValue * 100),
            'currency' => $lead->currency ?: 'INR',
            'started_at' => $lead->created_at,
            'completed_at' => now(),
            'status' => 'completed',
            'assigned_employee_id' => $lead->assigned_to,
            'metadata' => json_encode(['converted_from_lead_id' => $lead->public_id], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function createBusinessesLeadsServiceCompletion(Request $request): Response
    {
        return $this->endpoints->execute($request, 82);
    }

    public function createBusinessesLeadsBulkAssign(Request $request): Response
    {
        return $this->endpoints->execute($request, 83);
    }

    public function createBusinessesLeadsBulkStatus(Request $request): Response
    {
        return $this->endpoints->execute($request, 84);
    }
}
