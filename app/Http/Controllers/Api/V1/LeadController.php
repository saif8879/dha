<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Lead\StoreLeadRequest;
use App\Http\Requests\Lead\UpdateLeadRequest;
use App\Services\Api\ApiEndpointService;
use App\Services\Crm\LeadDuplicateService;
use App\Services\Crm\LeadVisibility;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class LeadController extends Controller
{
    public function __construct(
        private readonly ApiEndpointService $endpoints,
        private readonly LeadDuplicateService $duplicates,
    ) {}

    public function getBusinessesLeads(Request $request): Response
    {
        $business = $request->attributes->get('business');
        $query = $this->query($business->id)
            ->when($request->filled('branch_id'), fn ($query) => $query->where('branches.public_id', $request->input('branch_id')))
            ->when($request->filled('status'), fn ($query) => $query->where('statuses.code', $request->input('status')))
            ->when($request->filled('source'), fn ($query) => $query->where('sources.code', $request->input('source')))
            ->when($request->filled('temperature'), fn ($query) => $query->where('leads.ai_temperature', strtolower((string) $request->input('temperature'))))
            ->when($request->boolean('unassigned'), fn ($query) => $query->whereNull('leads.assigned_to'))
            ->when($request->filled('search'), function ($query) use ($request): void {
                $term = '%'.$request->string('search')->toString().'%';
                $query->where(fn ($scope) => $scope->where('leads.first_name', 'like', $term)
                    ->orWhere('leads.last_name', 'like', $term)
                    ->orWhere('leads.mobile', 'like', $term)
                    ->orWhere('leads.email', 'like', $term)
                    ->orWhere('leads.requirement', 'like', $term)
                    ->orWhere('leads.company_name', 'like', $term));
            })
            ->orderByDesc('leads.last_activity_at')->orderByDesc('leads.id')
            ->paginate(min(100, max(1, $request->integer('limit', 30))));

        return ApiResponse::success(
            collect($query->items())->map(fn ($lead) => $this->serialize($lead))->values(),
            'Leads loaded',
            200,
            ['pagination' => ['current_page' => $query->currentPage(), 'per_page' => $query->perPage(), 'total' => $query->total(), 'last_page' => $query->lastPage()], 'summary' => $this->summary($business->id, $request->input('branch_id'))],
        );
    }

    public function createBusinessesLeads(StoreLeadRequest $request): Response
    {
        $business = $request->attributes->get('business');
        $data = $request->validated();
        $visibility = app(LeadVisibility::class)->context($request, $business->id);
        if (! $visibility['manager']) {
            $data['assigned_to_id'] = $request->user()->public_id;
            if ($visibility['branches']) {
                $data['branch_id'] ??= $request->attributes->get('branch')?->public_id
                    ?? DB::table('branches')->where('id', $visibility['branches'][0])->value('public_id');
                abort_unless(DB::table('branches')->whereIn('id', $visibility['branches'])->where('public_id', $data['branch_id'])->exists(), 403, 'Branch access denied.');
            }
        }
        $branchId = $this->scopedPublicId('branches', $business->id, $data['branch_id'] ?? null);
        $pipelineId = $this->scopedPublicId('lead_pipelines', $business->id, $data['pipeline_id'] ?? null)
            ?: DB::table('lead_pipelines')->where('business_id', $business->id)->where('status', 'active')->when($branchId, fn ($q) => $q->where(fn ($s) => $s->where('branch_id', $branchId)->orWhereNull('branch_id')))->orderByDesc('is_default')->value('id')
            ?: $this->ensureDefaultPipeline($business->id, $branchId);
        $stageId = isset($data['stage_id']) ? DB::table('lead_pipeline_stages')->where('pipeline_id', $pipelineId)->where('id', $data['stage_id'])->value('id') : null;
        $stageId = $stageId ?: DB::table('lead_pipeline_stages')->where('pipeline_id', $pipelineId)->orderBy('sort_order')->value('id');
        abort_unless($stageId, 422, 'Selected pipeline has no active stage.');
        $statusId = isset($data['status_id']) ? DB::table('lead_statuses')->where('id', $data['status_id'])->where(fn ($q) => $q->where('business_id', $business->id)->orWhereNull('business_id'))->value('id') : null;
        $statusId = $statusId ?: DB::table('lead_pipeline_stages')->where('id', $stageId)->value('lead_status_id');
        $statusId = $statusId ?: DB::table('lead_statuses')->where(fn ($q) => $q->where('business_id', $business->id)->orWhereNull('business_id'))->where('code', 'new')->orderByDesc('business_id')->value('id');
        $sourceId = isset($data['source_id']) ? DB::table('lead_sources')->where('id', $data['source_id'])->where(fn ($q) => $q->where('business_id', $business->id)->orWhereNull('business_id'))->value('id') : null;
        $sourceId = $sourceId ?: DB::table('lead_sources')->where(fn ($q) => $q->where('business_id', $business->id)->orWhereNull('business_id'))->where('code', 'manual')->orderByDesc('business_id')->value('id');
        $sourceId = $sourceId ?: DB::table('lead_sources')->insertGetId(['business_id' => null, 'code' => 'manual', 'name' => 'Manual', 'source_type' => 'manual', 'is_system' => true, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        abort_unless($statusId && $sourceId, 422, 'Lead status or source configuration is unavailable.');
        $assignedTo = filled($data['assigned_to_id'] ?? null) ? DB::table('users')->join('business_user', 'business_user.user_id', '=', 'users.id')->where('business_user.business_id', $business->id)->where('business_user.employment_status', 'active')->where('users.public_id', $data['assigned_to_id'])->value('users.id') : null;
        $duplicates = $this->duplicates->candidates(
            $business->id,
            $data['email'] ?? null,
            $data['mobile_country_code'] ?? '+91',
            $data['mobile'] ?? null,
            linkedinUrl: $data['linkedin_profile_url'] ?? null,
        );

        $id = DB::table('leads')->insertGetId([
            'public_id' => (string) Str::ulid(), 'business_id' => $business->id, 'branch_id' => $branchId,
            'pipeline_id' => $pipelineId, 'stage_id' => $stageId, 'status_id' => $statusId, 'source_id' => $sourceId,
            'assigned_to' => $assignedTo, 'created_by' => $request->user()->id,
            'first_name' => trim($data['first_name']), 'last_name' => $data['last_name'] ?? null,
            'email' => $data['email'] ?? null, 'mobile_country_code' => $data['mobile_country_code'] ?? '+91', 'mobile' => $data['mobile'] ?? null,
            'company_name' => $data['company_name'] ?? null, 'requirement' => $data['requirement'], 'linkedin_profile_url' => $data['linkedin_profile_url'] ?? null,
            'budget_min_minor' => isset($data['budget_min']) ? (int) round($data['budget_min'] * 100) : null,
            'budget_max_minor' => isset($data['budget_max']) ? (int) round($data['budget_max'] * 100) : null,
            'currency' => strtoupper($data['currency'] ?? $business->currency_code ?? 'INR'), 'location_text' => $data['location'] ?? null,
            'expected_purchase_at' => $data['expected_purchase_at'] ?? null, 'priority' => strtoupper($data['priority'] ?? 'NORMAL'),
            'next_followup_at' => $data['next_follow_up'] ?? null, 'last_activity_at' => now(),
            'ai_score' => 0, 'final_score' => 0, 'metadata' => json_encode([
                'origin' => 'manual',
                'possible_duplicate_ids' => collect($duplicates)->pluck('id')->all(),
            ]), 'created_at' => now(), 'updated_at' => now(),
        ]);
        app(\App\Services\Crm\LeadNotificationService::class)->changed($id);
        $lead = $this->query($business->id)->where('leads.id', $id)->firstOrFail();
        $payload = $this->serialize($lead);
        $payload['possible_duplicates'] = $this->duplicates->forApi($duplicates);
        $payload['duplicate_warning'] = $duplicates
            ? 'Possible duplicate found. Review or merge it; this lead was still created.'
            : null;

        return ApiResponse::success($payload, $duplicates ? 'Lead created with a possible duplicate warning' : 'Lead created', 201);
    }

    public function getBusinessesLeadsFilterOptions(Request $request): Response
    {
        $business = $request->attributes->get('business');
        if (! DB::table('lead_sources')->whereNull('business_id')->where('code', 'manual')->exists()) {
            DB::table('lead_sources')->insert(['business_id' => null, 'code' => 'manual', 'name' => 'Manual', 'source_type' => 'manual', 'is_system' => true, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        }
        if (! DB::table('lead_pipelines')->where('business_id', $business->id)->where('status', 'active')->exists()) {
            $this->ensureDefaultPipeline($business->id, null);
        }
        $pipelineIds = DB::table('lead_pipelines')->where('business_id', $business->id)->where('status', 'active')->pluck('id');

        return ApiResponse::success([
            'statuses' => DB::table('lead_statuses')->where(fn ($q) => $q->where('business_id', $business->id)->orWhereNull('business_id'))->orderBy('sort_order')->get(['id', 'code', 'name', 'color', 'category', 'is_final']),
            'sources' => DB::table('lead_sources')->where(fn ($q) => $q->where('business_id', $business->id)->orWhereNull('business_id'))->where('is_active', true)->orderBy('name')->get(['id', 'code', 'name', 'source_type']),
            'pipelines' => DB::table('lead_pipelines')->whereIn('id', $pipelineIds)->orderByDesc('is_default')->get(['id', 'public_id', 'branch_id', 'name', 'is_default']),
            'stages' => DB::table('lead_pipeline_stages')->whereIn('pipeline_id', $pipelineIds)->orderBy('sort_order')->get(['id', 'pipeline_id', 'lead_status_id', 'code', 'name', 'color', 'sort_order']),
            'employees' => DB::table('business_user')->join('users', 'users.id', '=', 'business_user.user_id')->where('business_user.business_id', $business->id)->where('business_user.employment_status', 'active')->orderBy('users.name')->get(['users.public_id as id', 'users.name']),
            'priorities' => [['code' => 'LOW', 'name' => 'Low'], ['code' => 'NORMAL', 'name' => 'Normal'], ['code' => 'HIGH', 'name' => 'High'], ['code' => 'CRITICAL', 'name' => 'Critical']],
            'currencies' => [$business->currency_code ?: 'INR'],
        ], 'Lead filter options loaded');
    }

    private function ensureLeadStatus(int $businessId, string $code, string $name, string $category, string $color, int $sortOrder, bool $isFinal = false): int
    {
        $id = DB::table('lead_statuses')
            ->where(fn ($query) => $query->where('business_id', $businessId)->orWhereNull('business_id'))
            ->where('code', $code)
            ->orderByDesc('business_id')
            ->value('id');
        if ($id) {
            return (int) $id;
        }

        return (int) DB::table('lead_statuses')->insertGetId([
            'business_id' => $businessId,
            'code' => $code,
            'name' => $name,
            'category' => $category,
            'color' => $color,
            'sort_order' => $sortOrder,
            'is_system' => true,
            'is_final' => $isFinal,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function ensureDefaultPipeline(int $businessId, ?int $branchId): int
    {
        $pipelineId = DB::table('lead_pipelines')
            ->where('business_id', $businessId)
            ->where('status', 'active')
            ->when($branchId, fn ($query) => $query->where(fn ($scope) => $scope->where('branch_id', $branchId)->orWhereNull('branch_id')))
            ->orderByDesc('is_default')
            ->value('id');
        if ($pipelineId) {
            return (int) $pipelineId;
        }

        $newStatusId = $this->ensureLeadStatus($businessId, 'new', 'New', 'open', '#0D6EFD', 10);
        $wonStatusId = $this->ensureLeadStatus($businessId, 'won', 'Won', 'won', '#16A34A', 90, true);
        $lostStatusId = $this->ensureLeadStatus($businessId, 'lost', 'Lost', 'lost', '#DC2626', 100, true);

        return (int) DB::transaction(function () use ($businessId, $branchId, $newStatusId, $wonStatusId, $lostStatusId): int {
            $pipelineId = DB::table('lead_pipelines')->insertGetId([
                'public_id' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'name' => 'Default Pipeline',
                'description' => 'Auto-created default pipeline for lead capture.',
                'is_default' => true,
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            foreach ([
                ['New', 'new', $newStatusId, '#0D6EFD', 10, false, false, 0],
                ['Won', 'won', $wonStatusId, '#16A34A', 90, true, false, 100],
                ['Lost', 'lost', $lostStatusId, '#DC2626', 100, false, true, 0],
            ] as [$name, $code, $statusId, $color, $sort, $isWon, $isLost, $probability]) {
                DB::table('lead_pipeline_stages')->insert([
                    'pipeline_id' => $pipelineId,
                    'lead_status_id' => $statusId,
                    'name' => $name,
                    'code' => $code,
                    'color' => $color,
                    'sort_order' => $sort,
                    'win_probability' => $probability,
                    'is_won' => $isWon,
                    'is_lost' => $isLost,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            return $pipelineId;
        });
    }
    public function getBusinessesLeads2(Request $request): Response
    {
        $business = $request->attributes->get('business');
        $lead = $this->query($business->id)->where('leads.public_id', $request->route('lead'))->firstOrFail();
        $data = $this->serialize($lead);
        $data['activities'] = DB::table('lead_activities')->leftJoin('users', 'users.id', '=', 'lead_activities.actor_user_id')->where('lead_activities.lead_id', $lead->id)->latest('lead_activities.id')->limit(100)->get(['lead_activities.public_id', 'lead_activities.activity_type as type', 'lead_activities.subject as title', 'lead_activities.description', 'lead_activities.metadata', 'lead_activities.activity_at as performed_at', 'users.name as performed_by_name']);
        $data['remarks'] = DB::table('lead_remarks')->leftJoin('users', 'users.id', '=', 'lead_remarks.user_id')->where('lead_remarks.lead_id', $lead->id)->whereNull('lead_remarks.deleted_at')->latest('lead_remarks.id')->limit(100)->get(['lead_remarks.id', 'lead_remarks.remark', 'lead_remarks.created_at', 'users.name as created_by_name']);
        $data['followups'] = DB::table('lead_followups')->leftJoin('users', 'users.id', '=', 'lead_followups.assigned_to')->where('lead_followups.lead_id', $lead->id)->latest('lead_followups.id')->limit(100)->get(['lead_followups.followup_type', 'lead_followups.scheduled_at', 'lead_followups.completed_at', 'lead_followups.status', 'lead_followups.outcome', 'lead_followups.notes', 'users.name as assigned_to_name']);
        $data['analysis'] = data_get(json_decode((string) ($lead->metadata ?? ''), true), 'analysis');
        $data['possible_duplicates'] = $this->duplicates->forApi(
            $this->duplicates->candidates(
                $business->id,
                $lead->email,
                $lead->mobile_country_code,
                $lead->mobile,
                (int) $lead->id,
            )
        );
        $data['duplicate_warning'] = $data['possible_duplicates']
            ? 'Possible duplicate found. Compare the records before merging.'
            : null;
        $data['conversation'] = null;
        if ($lead->conversation_public_id) {
            $conversation = DB::table('whatsapp_conversations')
                ->where('business_id', $business->id)
                ->where('public_id', $lead->conversation_public_id)
                ->first(['id', 'public_id', 'summary', 'sentiment', 'last_message_at']);
            if ($conversation) {
                $lastMessage = DB::table('whatsapp_messages')->where('conversation_id', $conversation->id)
                    ->latest('id')->first(['text_body', 'message_type', 'created_at']);
                $readAt = DB::table('whatsapp_conversation_reads')->where('conversation_id', $conversation->id)
                    ->where('user_id', $request->user()->id)->value('read_at');
                $data['conversation'] = [
                    'public_id' => $conversation->public_id,
                    'summary' => $conversation->summary,
                    'sentiment' => $conversation->sentiment,
                    'last_message_preview' => $lastMessage?->text_body ?: ($lastMessage?->message_type ? '['.$lastMessage->message_type.']' : null),
                    'last_message_at' => $conversation->last_message_at ?: $lastMessage?->created_at,
                    'unread_count' => DB::table('whatsapp_messages')->where('conversation_id', $conversation->id)
                        ->where('direction', 'inbound')->when($readAt, fn ($query) => $query->where('created_at', '>', $readAt))->count(),
                ];
            }
        }

        return ApiResponse::success($data, 'Lead loaded');
    }

    public function mergeBusinessesLead(Request $request): Response
    {
        $business = $request->attributes->get('business');
        $data = $request->validate([
            'target_lead_id' => ['required', 'string', 'max:26'],
        ]);
        $target = $this->duplicates->merge(
            $business->id,
            (string) $request->route('lead'),
            $data['target_lead_id'],
            $request->user()->id,
        );
        $lead = $this->query($business->id)->where('leads.id', $target->id)->firstOrFail();
        $payload = $this->serialize($lead);
        $payload['possible_duplicates'] = $this->duplicates->forApi(
            $this->duplicates->candidates(
                $business->id,
                $lead->email,
                $lead->mobile_country_code,
                $lead->mobile,
                (int) $lead->id,
            )
        );

        return ApiResponse::success($payload, 'Leads merged successfully');
    }

    public function updateBusinessesLeads(UpdateLeadRequest $request): Response
    {
        return $this->endpoints->execute($request, 69);
    }

    public function deleteBusinessesLeads(Request $request): Response
    {
        return $this->endpoints->execute($request, 70);
    }

    private function query(int $businessId)
    {
        return DB::table('leads')
            ->leftJoin('branches', 'branches.id', '=', 'leads.branch_id')
            ->join('businesses', 'businesses.id', '=', 'leads.business_id')
            ->leftJoin('lead_pipelines as pipelines', 'pipelines.id', '=', 'leads.pipeline_id')
            ->leftJoin('lead_pipeline_stages as stages', 'stages.id', '=', 'leads.stage_id')
            ->leftJoin('lead_statuses as statuses', 'statuses.id', '=', 'leads.status_id')
            ->leftJoin('lead_sources as sources', 'sources.id', '=', 'leads.source_id')
            ->leftJoin('users as assignees', 'assignees.id', '=', 'leads.assigned_to')
            ->leftJoin('whatsapp_conversations as conversations', function ($join): void {
                $join->on('conversations.lead_id', '=', 'leads.id')
                    ->whereRaw('conversations.id = (select max(wc.id) from whatsapp_conversations wc where wc.lead_id = leads.id)');
            })
            ->tap(fn ($query) => app(LeadVisibility::class)->apply($query, request(), $businessId))
            ->where('leads.business_id', $businessId)
            ->whereNull('leads.deleted_at')
            ->select([
                'leads.*',
                'businesses.public_id as business_public_id',
                'branches.public_id as branch_public_id',
                'branches.name as branch_name',
                'statuses.code as status_code',
                'statuses.name as status_name',
                'statuses.category as status_category',
                'statuses.is_final as status_is_final',
                'sources.code as source_code',
                'sources.name as source_name',
                'pipelines.public_id as pipeline_public_id', 'pipelines.name as pipeline_name',
                'stages.id as stage_internal_id', 'stages.code as stage_code', 'stages.name as stage_name', 'stages.color as stage_color',
                'assignees.public_id as assigned_to_public_id',
                'assignees.name as assigned_to_name',
                'conversations.public_id as conversation_public_id',
            ]);
    }

    private function serialize(object $lead): array
    {
        $metadata = json_decode((string) ($lead->metadata ?? ''), true) ?: [];
        $name = trim($lead->first_name.' '.($lead->last_name ?? ''));
        $budgetMin = $lead->budget_min_minor !== null ? (int) $lead->budget_min_minor / 100 : null;
        $budgetMax = $lead->budget_max_minor !== null ? (int) $lead->budget_max_minor / 100 : null;

        return [
            'id' => $lead->public_id,
            'public_id' => $lead->public_id,
            'business_id' => $lead->business_public_id,
            'branch_id' => $lead->branch_public_id,
            'branch_name' => $lead->branch_name,
            'name' => $name !== '' ? $name : 'WhatsApp Prospect',
            'first_name' => $lead->first_name,
            'last_name' => $lead->last_name,
            'phone' => $lead->mobile,
            'mobile' => $lead->mobile,
            'mobile_country_code' => $lead->mobile_country_code,
            'email' => $lead->email,
            'company_name' => $lead->company_name,
            'linkedin_profile_url' => $lead->linkedin_profile_url ?? null,
            'requirement' => $lead->requirement,
            'notes' => $lead->requirement ?: data_get($metadata, 'analysis.summary'),
            'budget_min' => $budgetMin,
            'budget_max' => $budgetMax,
            'deal_value' => $budgetMax ?: $budgetMin,
            'currency' => $lead->currency,
            'location' => $lead->location_text,
            'expected_purchase_at' => $lead->expected_purchase_at,
            'priority' => strtolower((string) $lead->priority),
            'temperature' => $lead->ai_temperature,
            'ai_score' => (float) $lead->ai_score,
            'final_score' => (float) $lead->final_score,
            'status' => $lead->status_code ?: 'new',
            'status_name' => $lead->status_name,
            'status_category' => $lead->status_category,
            'status_is_final' => (bool) $lead->status_is_final,
            'pipeline_id' => $lead->pipeline_public_id,
            'pipeline_name' => $lead->pipeline_name,
            'stage_id' => $lead->stage_internal_id,
            'stage' => $lead->stage_code,
            'stage_name' => $lead->stage_name,
            'stage_color' => $lead->stage_color,
            'source' => $lead->source_code ?: $lead->external_source ?: 'manual',
            'source_name' => $lead->source_name,
            'assigned_to_id' => $lead->assigned_to_public_id,
            'assigned_to_name' => $lead->assigned_to_name,
            'assigned_to' => $lead->assigned_to_public_id ? ['id' => $lead->assigned_to_public_id, 'name' => $lead->assigned_to_name] : null,
            'conversation_id' => $lead->conversation_public_id ?: data_get($metadata, 'conversation_id'),
            'profile_picture_url' => data_get($metadata, 'contact_profile_picture_url'),
            'next_follow_up' => $lead->next_followup_at,
            'next_followup' => app(\App\Services\Crm\FollowupService::class)->next($lead->id),
            'last_activity_at' => $lead->last_activity_at,
            'created_at' => $lead->created_at,
            'updated_at' => $lead->updated_at,
        ];
    }

    private function scopedPublicId(string $table, int $businessId, mixed $publicId): ?int
    {
        if (blank($publicId)) {
            return null;
        }
        $id = DB::table($table)->where('business_id', $businessId)->where('public_id', $publicId)->value('id');
        abort_unless($id, 422, 'Selected option is unavailable for this business.');

        return (int) $id;
    }

    private function summary(int $businessId, ?string $branchPublicId): array
    {
        $base = DB::table('leads')->leftJoin('branches', 'branches.id', '=', 'leads.branch_id')->where('leads.business_id', $businessId)->whereNull('leads.deleted_at')->when($branchPublicId, fn ($q) => $q->where('branches.public_id', $branchPublicId));
        app(LeadVisibility::class)->apply($base, request(), $businessId);

        return ['can_view_unassigned' => app(LeadVisibility::class)->context(request(), $businessId)['manager'], 'total' => (clone $base)->count(), 'hot' => (clone $base)->where('leads.ai_temperature', 'hot')->count(), 'warm' => (clone $base)->where('leads.ai_temperature', 'warm')->count(), 'cold' => (clone $base)->where('leads.ai_temperature', 'cold')->count(), 'unassigned' => (clone $base)->whereNull('leads.assigned_to')->count(), 'today' => (clone $base)->whereDate('leads.created_at', today())->count(), 'wallet_balance' => (int) DB::table('credit_wallets')->where('business_id', $businessId)->value('balance')];
    }
}
