<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Api\ApiEndpointService;
use App\Services\Crm\CustomerLinkService;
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
            $customerId = app(CustomerLinkService::class)->linkLead((int) $lead->id, true);
            abort_unless($customerId, 422, 'Add a mobile number or email to this lead before marking it as won.');
            DB::table('leads')->where('id', $lead->id)->update([
                'status_id' => $status->id, 'stage_id' => $stage?->id ?: $lead->stage_id,
                'customer_id' => $customerId,
                'budget_max_minor' => (int) round(((float) $data['deal_value']) * 100),
                'converted_at' => now(), 'lost_at' => null, 'last_activity_at' => now(), 'updated_at' => now(),
            ]);
            app(CustomerLinkService::class)->recordWonDeal($lead, $customerId, (float) $data['deal_value']);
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
