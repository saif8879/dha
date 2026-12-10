<?php

namespace App\Http\Controllers\Web\BusinessAdmin;

use App\Http\Controllers\Controller;
use App\Jobs\SendLeadFollowupAutoReply;
use App\Services\Crm\LeadDuplicateService;
use App\Services\WebParity\WorkspaceReportService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LeadsController extends Controller
{
    public function __construct(private readonly LeadDuplicateService $duplicates) {}

    public function index(Request $request): View
    {
        $businessId = $this->businessId();
        $branchId = $this->branchFilter($request);
        $term = trim($request->string('search')->toString());
        $query = $this->leadQuery($businessId)
            ->when($branchId, fn ($q) => $q->where('leads.branch_id', $branchId))
            ->when($request->filled('status'), fn ($q) => $q->where('statuses.code', $request->string('status')->toString()))
            ->when($request->filled('temperature'), fn ($q) => $q->where('leads.ai_temperature', $request->string('temperature')->lower()->toString()))
            ->when($request->boolean('unassigned'), fn ($q) => $q->whereNull('leads.assigned_to'))
            ->when($term !== '', function ($q) use ($term): void {
                $like = "%{$term}%";
                $q->where(fn ($s) => $s->where('leads.first_name', 'like', $like)->orWhere('leads.last_name', 'like', $like)
                    ->orWhere('leads.mobile', 'like', $like)->orWhere('leads.email', 'like', $like)
                    ->orWhere('leads.company_name', 'like', $like)->orWhere('leads.requirement', 'like', $like));
            });
        $leads = $query->orderByDesc('leads.last_activity_at')->orderByDesc('leads.id')->paginate(15)->withQueryString();
        $branches = DB::table('branches')->where('business_id', $businessId)->whereNull('deleted_at')->orderBy('name')->get(['id', 'name']);
        $statuses = $this->statuses($businessId);
        $summaryBase = DB::table('leads')->where('business_id', $businessId)->whereNull('deleted_at')->when($branchId, fn ($q) => $q->where('branch_id', $branchId));
        app(\App\Services\Crm\LeadVisibility::class)->apply($summaryBase, $request, $businessId);
        $summary = [
            'total' => (clone $summaryBase)->count(),
            'hot' => (clone $summaryBase)->where('ai_temperature', 'hot')->count(),
            'unassigned' => (clone $summaryBase)->whereNull('assigned_to')->count(),
            'today' => (clone $summaryBase)->whereDate('created_at', today())->count(),
        ];

        return view('admin.leads.lead-list', compact('leads', 'branches', 'statuses', 'summary'));
    }

    public function create(): View
    {
        return view('admin.leads.create-lead', $this->formOptions());
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateLead($request);
        $businessId = $this->businessId();
        $duplicates = $this->duplicates->candidates(
            $businessId,
            $data['email'] ?? null,
            $data['mobile_country_code'] ?? '+91',
            $data['mobile'] ?? null,
        );
        [$pipelineId, $stageId, $statusId] = $this->pipelineDefaults($businessId, $data['branch_id'] ?? null, $data['status_id'] ?? null);
        $sourceId = $data['source_id'] ?? DB::table('lead_sources')->where(fn ($q) => $q->whereNull('business_id')->orWhere('business_id', $businessId))->where('is_active', true)
            ->orderByRaw("CASE WHEN code = 'manual' THEN 0 ELSE 1 END")->orderByDesc('business_id')->value('id');
        if (! $sourceId) {
            $sourceId = DB::table('lead_sources')->insertGetId([
                'business_id' => $businessId,
                'code' => 'manual',
                'name' => 'Manual',
                'source_type' => 'manual',
                'is_system' => true,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        $id = DB::table('leads')->insertGetId($this->leadValues($data) + [
            'public_id' => (string) Str::ulid(), 'business_id' => $businessId, 'pipeline_id' => $pipelineId,
            'stage_id' => $stageId, 'status_id' => $statusId, 'source_id' => $sourceId,
            'assigned_to' => app(\App\Services\Crm\LeadVisibility::class)->context($request, $businessId)['manager'] ? null : auth()->id(), 'created_by' => auth()->id(), 'ai_score' => 0, 'final_score' => 0,
            'metadata' => json_encode([
                'origin' => 'manual_web',
                'possible_duplicate_ids' => collect($duplicates)->pluck('id')->all(),
            ]), 'last_activity_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->activity($id, 'lead_created', 'Lead created', 'Lead added from the web CRM.');
        app(\App\Services\Crm\LeadNotificationService::class)->changed($id);

        return redirect()->route('admin.leads.lead-details', $id)->with(
            $duplicates ? 'warning' : 'success',
            $duplicates
                ? 'Lead created. Possible duplicate found — compare it below or merge the records.'
                : 'Lead created successfully.'
        );
    }

    public function show(int|string $id): View
    {
        $lead = $this->findLead($id);
        $activities = DB::table('lead_activities')->leftJoin('users', 'users.id', '=', 'lead_activities.actor_user_id')
            ->where('lead_activities.lead_id', $lead->id)->latest('lead_activities.activity_at')->latest('lead_activities.id')
            ->get(['lead_activities.*', 'users.name as actor_name']);
        $remarks = DB::table('lead_remarks')->leftJoin('users', 'users.id', '=', 'lead_remarks.user_id')->where('lead_remarks.lead_id', $lead->id)
            ->whereNull('lead_remarks.deleted_at')->orderByDesc('lead_remarks.is_pinned')->latest('lead_remarks.id')->get(['lead_remarks.*', 'users.name as author_name']);
        $followups = DB::table('lead_followups')->leftJoin('users', 'users.id', '=', 'lead_followups.assigned_to')->where('lead_followups.lead_id', $lead->id)
            ->latest('lead_followups.scheduled_at')->get(['lead_followups.*', 'users.name as assigned_name']);
        $employees = $this->eligibleEmployees($lead);
        $tags = DB::table('lead_tag')->join('lead_tags', 'lead_tags.id', '=', 'lead_tag.tag_id')->where('lead_tag.lead_id', $lead->id)->orderBy('lead_tags.name')->get(['lead_tags.name', 'lead_tags.color']);
        $customFields = DB::table('lead_custom_field_values as values')->join('lead_custom_fields as fields', 'fields.id', '=', 'values.custom_field_id')
            ->where('values.lead_id', $lead->id)->where('fields.business_id', $lead->business_id)->where('fields.status', 'active')->orderBy('fields.sort_order')
            ->get(['fields.name', 'fields.field_type', 'values.value_text', 'values.value_number', 'values.value_date', 'values.value_json']);
        $terminal = $this->terminal($lead);
        $statuses = $this->statuses($lead->business_id);
        $metadata = json_decode((string) ($lead->metadata ?? ''), true) ?: [];
        $analysis = data_get($metadata, 'analysis', []);
        $conversationPublicId = $lead->conversation_public_id ?? data_get($metadata, 'conversation_id');
        $conversation = DB::table('whatsapp_conversations as conversations')
            ->join('whatsapp_accounts as accounts', 'accounts.id', '=', 'conversations.whatsapp_account_id')
            ->where('conversations.business_id', $lead->business_id)
            ->where(fn ($query) => $query->where('conversations.lead_id', $lead->id)
                ->when($conversationPublicId, fn ($scope) => $scope->orWhere('conversations.public_id', $conversationPublicId)))
            ->whereNull('accounts.deleted_at')
            ->latest('conversations.last_message_at')->latest('conversations.id')
            ->first(['conversations.*', 'accounts.connection_status as account_status']);
        $canAutoReply = $conversation?->account_status === 'connected';
        $followupTimezone = $this->businessTimezone($lead->business_id);
        $possibleDuplicates = $this->duplicates->candidates(
            $lead->business_id,
            $lead->email,
            $lead->mobile_country_code,
            $lead->mobile,
            (int) $lead->id,
        );

        return view('admin.leads.lead-details', compact('lead', 'activities', 'remarks', 'followups', 'employees', 'tags', 'customFields', 'terminal', 'statuses', 'analysis', 'conversation', 'canAutoReply', 'followupTimezone', 'possibleDuplicates'));
    }

    public function edit(int|string $id): View
    {
        return view('admin.leads.edit-lead', ['lead' => $this->findLead($id)] + $this->formOptions());
    }

    public function update(Request $request, int|string $id): RedirectResponse
    {
        $lead = $this->findLead($id);
        abort_if($this->terminal($lead), 422, 'This lead is closed and cannot be edited.');
        $data = $this->validateLead($request, false);
        $updates = $this->leadValues($data) + ['last_activity_at' => now(), 'updated_at' => now()];
        if (! empty($data['source_id'])) {
            $updates['source_id'] = $data['source_id'];
        }
        if (! empty($data['status_id'])) {
            $updates['status_id'] = $data['status_id'];
        }
        DB::table('leads')->where('id', $lead->id)->update($updates);
        $this->activity($lead->id, 'lead_updated', 'Lead updated', 'Lead details were updated from the web CRM.');
        app(\App\Services\Crm\LeadNotificationService::class)->changed($lead->id, $lead);

        return redirect()->route('admin.leads.lead-details', $lead->id)->with('success', 'Lead updated successfully.');
    }

    public function merge(Request $request, int|string $id): RedirectResponse
    {
        $data = $request->validate(['target_lead_id' => ['required', 'integer']]);
        $target = $this->duplicates->merge(
            $this->businessId(),
            $id,
            (int) $data['target_lead_id'],
            (int) auth()->id(),
        );

        return redirect()->route('admin.leads.lead-details', $target->id)
            ->with('success', 'Leads merged successfully. Activity, remarks, follow-ups and contact details were preserved.');
    }

    public function assign(Request $request, int|string $id): RedirectResponse
    {
        $lead = $this->findLead($id);
        abort_if($this->terminal($lead), 422, 'Closed leads cannot be reassigned.');
        $data = $request->validate(['employee_id' => ['required', 'integer'], 'reason' => ['nullable', 'string', 'max:1000']]);
        $employee = $this->eligibleEmployees($lead)->firstWhere('id', (int) $data['employee_id']);
        abort_unless($employee, 422, 'Selected employee is not eligible for this lead and branch.');
        DB::transaction(function () use ($lead, $employee, $data): void {
            DB::table('lead_assignments')->where('lead_id', $lead->id)->whereNull('unassigned_at')->update(['unassigned_at' => now(), 'updated_at' => now()]);
            DB::table('lead_assignments')->insert(['business_id' => $lead->business_id, 'branch_id' => $lead->branch_id, 'lead_id' => $lead->id, 'assigned_from' => $lead->assigned_to, 'assigned_to' => $employee->id, 'assignment_type' => 'manual', 'reason' => $data['reason'] ?? null, 'assigned_by' => auth()->id(), 'assigned_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
            DB::table('leads')->where('id', $lead->id)->update(['assigned_to' => $employee->id, 'last_activity_at' => now(), 'updated_at' => now()]);
            $this->activity($lead->id, 'lead_assigned', 'Lead assigned', 'Assigned to '.$employee->name);
            app(\App\Services\Crm\LeadNotificationService::class)->changed($lead->id, $lead);
        });

        return back()->with('success', 'Lead assigned successfully.');
    }

    public function addRemark(Request $request, int|string $id): RedirectResponse
    {
        $lead = $this->findLead($id);
        $data = $request->validate(['remark' => ['required', 'string', 'min:2', 'max:5000'], 'visibility' => ['nullable', 'in:internal,private'], 'is_pinned' => ['nullable', 'boolean']], ['remark.required' => 'Please enter a remark.', 'remark.min' => 'Remark must contain at least 2 characters.']);
        DB::table('lead_remarks')->insert(['business_id' => $lead->business_id, 'lead_id' => $lead->id, 'user_id' => auth()->id(), 'remark' => trim($data['remark']), 'visibility' => $data['visibility'] ?? 'internal', 'is_pinned' => $request->boolean('is_pinned'), 'created_at' => now(), 'updated_at' => now()]);
        $this->activity($lead->id, 'remark_added', 'Remark added', trim($data['remark']));

        return back()->with('success', 'Remark added.');
    }

    public function addActivity(Request $request, int|string $id): RedirectResponse
    {
        $lead = $this->findLead($id);
        $data = $request->validate(['activity_type' => ['required', 'in:call,email,meeting,whatsapp,note'], 'subject' => ['required', 'string', 'max:255'], 'description' => ['nullable', 'string', 'max:5000']]);
        $this->activity($lead->id, $data['activity_type'], $data['subject'], $data['description'] ?? null);

        return back()->with('success', 'Activity recorded.');
    }

    public function addFollowUp(Request $request, int|string $id): RedirectResponse
    {
        $lead = $this->findLead($id);
        abort_if($this->terminal($lead), 422, 'Closed leads cannot receive new follow-ups.');
        $data = $request->validate([
            'followup_type' => ['required', 'in:call,email,meeting,whatsapp'],
            'scheduled_at' => ['required', 'date'],
            'assigned_to' => ['nullable', 'integer'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'auto_reply_enabled' => ['nullable', 'boolean'],
            'auto_reply_message' => ['nullable', 'required_if:auto_reply_enabled,1', 'string', 'min:2', 'max:2000'],
        ]);
        $scheduledAt = Carbon::parse(
            $data['scheduled_at'],
            $this->businessTimezone($lead->business_id)
        )->timezone(config('app.timezone'));
        if ($scheduledAt->lte(now())) {
            throw ValidationException::withMessages(['scheduled_at' => 'Choose a future follow-up date and time.']);
        }
        $assigned = $data['assigned_to'] ?? $lead->assigned_to ?? auth()->id();
        abort_unless($this->eligibleEmployees($lead)->contains('id', (int) $assigned), 422, 'Follow-up assignee is unavailable for this lead branch.');
        $autoReply = $request->boolean('auto_reply_enabled');
        if ($autoReply && ! $this->connectedConversationForLead($lead)) {
            throw ValidationException::withMessages([
                'auto_reply_enabled' => 'Connect and link an active WhatsApp conversation before enabling an automatic follow-up message.',
            ]);
        }
        $followupId = DB::table('lead_followups')->insertGetId([
            'business_id' => $lead->business_id,
            'branch_id' => $lead->branch_id,
            'lead_id' => $lead->id,
            'assigned_to' => $assigned,
            'created_by' => auth()->id(),
            'followup_type' => $data['followup_type'],
            'scheduled_at' => $scheduledAt,
            'status' => 'pending',
            'notes' => $data['notes'] ?? null,
            'auto_reply_enabled' => $autoReply,
            'auto_reply_message' => $autoReply ? trim($data['auto_reply_message']) : null,
            'auto_reply_status' => $autoReply ? 'scheduled' : null,
            'auto_reply_attempts' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('leads')->where('id', $lead->id)->update(['next_followup_at' => $scheduledAt, 'updated_at' => now()]);
        $this->activity($lead->id, 'followup_scheduled', 'Follow-up scheduled', $data['notes'] ?? Str::headline($data['followup_type']).' follow-up');
        if ($autoReply) {
            SendLeadFollowupAutoReply::dispatch($followupId)->delay($scheduledAt);
        }

        return back()->with('success', $autoReply
            ? 'Follow-up and automatic WhatsApp message scheduled.'
            : 'Follow-up scheduled.');
    }

    public function changeStatus(Request $request, int|string $id): RedirectResponse
    {
        $lead = $this->findLead($id);
        $data = $request->validate(['status' => ['required', 'in:won,converted,not_interested,rejected'], 'reason' => ['nullable', 'string', 'max:2000'], 'deal_value' => ['nullable', 'numeric', 'min:0']]);
        $code = in_array($data['status'], ['won', 'converted'], true) ? 'converted' : $data['status'];
        $status = $this->statuses($lead->business_id)->firstWhere('code', $code);
        abort_unless($status, 422, 'Selected lead status is unavailable.');
        if ($this->terminal($lead)) {
            return (int) $lead->status_id === (int) $status->id ? back()->with('success', 'Lead was already closed with this status.') : back()->withErrors(['status' => 'This lead is already closed and its status cannot be changed.']);
        }
        $stage = DB::table('lead_pipeline_stages')->where('pipeline_id', $lead->pipeline_id)->where($status->category === 'won' ? 'is_won' : 'is_lost', true)->first();
        DB::transaction(function () use ($lead, $status, $stage, $data): void {
            $values = ['status_id' => $status->id, 'stage_id' => $stage?->id ?: $lead->stage_id, 'converted_at' => $status->category === 'won' ? now() : null, 'lost_at' => $status->category === 'lost' ? now() : null, 'last_activity_at' => now(), 'updated_at' => now()];
            if ($status->category === 'won' && isset($data['deal_value'])) {
                $values['budget_max_minor'] = (int) round(((float) $data['deal_value']) * 100);
            }
            DB::table('leads')->where('id', $lead->id)->update($values);
            $this->activity($lead->id, $status->category === 'won' ? 'lead_converted' : 'status_changed', 'Lead closed as '.$status->name, $data['reason'] ?? 'Lead status updated from web CRM.');
            app(\App\Services\Crm\LeadNotificationService::class)->changed($lead->id, $lead);
        });

        return back()->with('success', 'Lead status updated to '.$status->name.'.');
    }

    public function activityTimeline(int|string $id): View
    {
        $lead = $this->findLead($id);
        $activities = DB::table('lead_activities')->where('lead_id', $lead->id)->latest('activity_at')->get();

        return view('admin.leads.lead-activity-timeline', compact('lead', 'activities'));
    }

    public function remarks(int|string $id): View
    {
        $lead = $this->findLead($id);
        $remarks = DB::table('lead_remarks')->where('lead_id', $lead->id)->whereNull('deleted_at')->latest()->get();

        return view('admin.leads.lead-remarks', ['id' => $lead->id, 'lead' => $lead, 'remarks' => $remarks]);
    }

    public function assignment(): View
    {
        return app(WorkspaceReportService::class)->show('assignment');
    }

    public function kanban(): View
    {
        $leads = $this->leadQuery($this->businessId())->orderByDesc('leads.id')->get();

        return view('admin.leads.pipeline-kanban', compact('leads'));
    }

    public function assignmentRules(): View
    {
        return app(WorkspaceReportService::class)->show('rules');
    }

    public function followUpCalendar(): View
    {
        return app(WorkspaceReportService::class)->show('followups');
    }

    public function createFollowUp(): View
    {
        return view('admin.leads.create-follow-up');
    }

    public function tags(): View
    {
        $tags = DB::table('lead_tags')->where('business_id', $this->businessId())->get();

        return view('admin.leads.lead-tags', compact('tags'));
    }

    public function customFields(): View
    {
        $fields = DB::table('lead_custom_fields')->where('business_id', $this->businessId())->get();

        return view('admin.leads.custom-fields', compact('fields'));
    }

    public function showImport(): View
    {
        return view('admin.leads.lead-import');
    }

    public function showImportMapping(): View
    {
        return view('admin.leads.import-mapping-validation');
    }

    public function showImportResult(): View
    {
        return app(WorkspaceReportService::class)->show('imports');
    }

    public function showExport(): View
    {
        return view('admin.leads.lead-export');
    }

    public function showLostReasons(): View
    {
        return app(WorkspaceReportService::class)->show('lost');
    }

    public function convertToCustomer(int|string $id): RedirectResponse
    {
        request()->merge(['status' => 'won', 'deal_value' => 0]);

        return $this->changeStatus(request(), $id);
    }

    private function businessId(): int
    {
        $id = (int) session('active_business_id');
        abort_unless($id, 422, 'Select a business before opening Leads CRM.');

        return $id;
    }

    private function businessTimezone(int $businessId): string
    {
        return (string) (DB::table('businesses')->where('id', $businessId)->value('timezone') ?: config('app.timezone'));
    }

    private function connectedConversationForLead(object $lead): ?object
    {
        $metadata = json_decode((string) ($lead->metadata ?? ''), true) ?: [];
        $conversationPublicId = $lead->conversation_public_id ?? data_get($metadata, 'conversation_id');

        return DB::table('whatsapp_conversations as conversations')
            ->join('whatsapp_accounts as accounts', 'accounts.id', '=', 'conversations.whatsapp_account_id')
            ->where('conversations.business_id', $lead->business_id)
            ->where(fn ($query) => $query->where('conversations.lead_id', $lead->id)
                ->when($conversationPublicId, fn ($scope) => $scope->orWhere('conversations.public_id', $conversationPublicId)))
            ->where('accounts.connection_status', 'connected')
            ->whereNull('accounts.deleted_at')
            ->latest('conversations.last_message_at')->latest('conversations.id')
            ->first(['conversations.id', 'conversations.public_id']);
    }

    private function branchFilter(Request $request): ?int
    {
        $id = $request->filled('branch_id') ? (int) $request->input('branch_id') : (session('active_branch_id') ? (int) session('active_branch_id') : null);
        if ($id) {
            abort_unless(DB::table('branches')->where('business_id', $this->businessId())->where('id', $id)->whereNull('deleted_at')->exists(), 403);
        }

        return $id;
    }

    private function statuses(int $businessId)
    {
        return DB::table('lead_statuses')->where(fn ($q) => $q->whereNull('business_id')->orWhere('business_id', $businessId))->orderByDesc('business_id')->orderBy('sort_order')->get()->unique('code')->values();
    }

    private function terminal(object $lead): bool
    {
        return (bool) $lead->is_final || in_array($lead->status_category, ['won', 'lost'], true) || $lead->converted_at || $lead->lost_at;
    }

    private function leadQuery(int $businessId)
    {
        return DB::table('leads')->tap(fn ($q) => app(\App\Services\Crm\LeadVisibility::class)->apply($q, request(), $businessId))->leftJoin('branches', 'branches.id', '=', 'leads.branch_id')->leftJoin('lead_statuses as statuses', 'statuses.id', '=', 'leads.status_id')->leftJoin('lead_sources as sources', 'sources.id', '=', 'leads.source_id')->leftJoin('users as assignees', 'assignees.id', '=', 'leads.assigned_to')->leftJoin('lead_pipelines as pipelines', 'pipelines.id', '=', 'leads.pipeline_id')->leftJoin('lead_pipeline_stages as stages', 'stages.id', '=', 'leads.stage_id')->where('leads.business_id', $businessId)->whereNull('leads.deleted_at')->select(['leads.*', 'branches.name as branch_name', 'statuses.code as status_code', 'statuses.name as status_name', 'statuses.category as status_category', 'statuses.color as status_color', 'statuses.is_final', 'sources.name as source_name', 'sources.code as source_code', 'assignees.name as assigned_to_name', 'pipelines.name as pipeline_name', 'stages.name as stage_name']);
    }

    private function findLead(int|string $id): object
    {
        return $this->leadQuery($this->businessId())->where(is_numeric($id) ? 'leads.id' : 'leads.public_id', $id)->firstOrFail();
    }

    private function formOptions(): array
    {
        $businessId = $this->businessId();

        return ['branches' => DB::table('branches')->where('business_id', $businessId)->whereNull('deleted_at')->orderBy('name')->get(), 'statuses' => $this->statuses($businessId)->reject(fn ($status) => (bool) $status->is_final)->values(), 'sources' => DB::table('lead_sources')->where(fn ($q) => $q->whereNull('business_id')->orWhere('business_id', $businessId))->where('is_active', true)->orderBy('name')->get()];
    }

    private function validateLead(Request $request, bool $create = true): array
    {
        $email = Str::lower(trim((string) $request->input('email', '')));
        $mobile = preg_replace('/\D+/', '', (string) $request->input('mobile', ''));
        $countryCode = trim((string) $request->input('mobile_country_code', '+91')) ?: '+91';
        $countryDigits = preg_replace('/\D+/', '', $countryCode);
        if (
            $mobile !== ''
            && $countryDigits !== ''
            && str_starts_with($mobile, $countryDigits)
            && strlen($mobile) - strlen($countryDigits) >= 7
        ) {
            $mobile = substr($mobile, strlen($countryDigits));
        }
        $request->merge([
            'email' => $email !== '' ? $email : null,
            'mobile' => $mobile !== '' ? $mobile : null,
            'mobile_country_code' => $countryCode,
        ]);

        $data = $request->validate(['first_name' => ['required', 'string', 'max:100', 'regex:/^[\pL\pM .\'-]+$/u'], 'last_name' => ['nullable', 'string', 'max:100', 'regex:/^[\pL\pM .\'-]+$/u'], 'email' => ['nullable', 'email', 'max:190'], 'mobile_country_code' => ['nullable', 'regex:/^\+[1-9][0-9]{0,3}$/'], 'mobile' => ['required', 'regex:/^[0-9]{7,15}$/'], 'company_name' => ['nullable', 'string', 'max:190'], 'requirement' => [$create ? 'required' : 'nullable', 'string', 'max:5000'], 'branch_id' => ['nullable', 'integer', 'exists:branches,id'], 'status_id' => ['nullable', 'integer', 'exists:lead_statuses,id'], 'source_id' => ['nullable', 'integer', 'exists:lead_sources,id'], 'budget_min' => ['nullable', 'numeric', 'min:0'], 'budget_max' => ['nullable', 'numeric', 'gte:budget_min'], 'currency' => ['nullable', 'string', 'size:3'], 'location' => ['nullable', 'string', 'max:255'], 'expected_purchase_at' => ['nullable', 'date', 'after_or_equal:today'], 'priority' => ['required', 'in:LOW,NORMAL,HIGH,CRITICAL']]);
        $businessId = $this->businessId();
        if (! empty($data['branch_id'])) {
            if (! DB::table('branches')->where('business_id', $businessId)->where('id', $data['branch_id'])->whereNull('deleted_at')->exists()) {
                throw ValidationException::withMessages(['branch_id' => 'Selected branch is unavailable for this business.']);
            }
        }
        if (! empty($data['source_id'])) {
            if (! DB::table('lead_sources')->where('id', $data['source_id'])->where(fn ($q) => $q->whereNull('business_id')->orWhere('business_id', $businessId))->where('is_active', true)->exists()) {
                throw ValidationException::withMessages(['source_id' => 'Selected lead source is unavailable.']);
            }
        }
        if (! empty($data['status_id'])) {
            $status = $this->statuses($businessId)->firstWhere('id', (int) $data['status_id']);
            if (! $status || (bool) $status->is_final) {
                throw ValidationException::withMessages(['status_id' => 'Choose a non-final status. Use the close action after creating the lead.']);
            }
        }

        return $data;
    }

    private function leadValues(array $data): array
    {
        return ['branch_id' => $data['branch_id'] ?? null, 'first_name' => trim($data['first_name']), 'last_name' => $data['last_name'] ?? null, 'email' => $data['email'] ?? null, 'mobile_country_code' => $data['mobile_country_code'] ?? '+91', 'mobile' => $data['mobile'] ?? null, 'company_name' => $data['company_name'] ?? null, 'requirement' => $data['requirement'] ?? null, 'budget_min_minor' => isset($data['budget_min']) ? (int) round($data['budget_min'] * 100) : null, 'budget_max_minor' => isset($data['budget_max']) ? (int) round($data['budget_max'] * 100) : null, 'currency' => strtoupper($data['currency'] ?? 'INR'), 'location_text' => $data['location'] ?? null, 'expected_purchase_at' => $data['expected_purchase_at'] ?? null, 'priority' => $data['priority']];
    }

    private function pipelineDefaults(int $businessId, ?int $branchId, ?int $requestedStatus): array
    {
        if ($branchId) {
            if (! DB::table('branches')->where('business_id', $businessId)->where('id', $branchId)->whereNull('deleted_at')->exists()) {
                throw ValidationException::withMessages(['branch_id' => 'Selected branch is unavailable for this business.']);
            }
        }
        $pipeline = DB::table('lead_pipelines')->where('business_id', $businessId)->where('status', 'active')->when($branchId, fn ($q) => $q->where(fn ($s) => $s->where('branch_id', $branchId)->orWhereNull('branch_id')))->orderByDesc('is_default')->first();
        if (! $pipeline) {
            $pipelineId = DB::table('lead_pipelines')->insertGetId(['public_id' => (string) Str::ulid(), 'business_id' => $businessId,
                'branch_id' => null, 'name' => 'Default Pipeline', 'is_default' => true, 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
            $pipeline = DB::table('lead_pipelines')->where('id', $pipelineId)->first();
        }
        $defaultStatusId = $this->statuses($businessId)->firstWhere('code', 'new')?->id;
        $stage = DB::table('lead_pipeline_stages')->where('pipeline_id', $pipeline->id)->orderBy('sort_order')->first();
        if (! $stage) {
            if (! $defaultStatusId) {
                throw ValidationException::withMessages(['status_id' => 'Lead status configuration is unavailable. Please contact support.']);
            }
            $stageId = DB::table('lead_pipeline_stages')->insertGetId(['pipeline_id' => $pipeline->id, 'lead_status_id' => $defaultStatusId,
                'name' => 'New', 'code' => 'new', 'sort_order' => 1, 'win_probability' => 10, 'is_won' => false, 'is_lost' => false,
                'created_at' => now(), 'updated_at' => now()]);
            $stage = DB::table('lead_pipeline_stages')->where('id', $stageId)->first();
        }
        $statusId = $requestedStatus ?: $stage->lead_status_id ?: $defaultStatusId;
        if (! $statusId) {
            throw ValidationException::withMessages(['status_id' => 'Lead status configuration is unavailable. Please contact support.']);
        }

        return [$pipeline->id, $stage->id, $statusId];
    }

    private function eligibleEmployees(object $lead)
    {
        return DB::table('business_user')->join('users', 'users.id', '=', 'business_user.user_id')->leftJoin('roles', 'roles.id', '=', 'business_user.role_id')->where('business_user.business_id', $lead->business_id)->where('business_user.employment_status', 'active')->where('users.status', 'active')->when($lead->branch_id, fn ($q) => $q->where(fn ($s) => $s->whereExists(fn ($b) => $b->selectRaw('1')->from('branch_user')->whereColumn('branch_user.user_id', 'users.id')->where('branch_user.branch_id', $lead->branch_id))->orWhereNotExists(fn ($b) => $b->selectRaw('1')->from('branch_user')->whereColumn('branch_user.user_id', 'users.id'))))->orderBy('users.name')->get(['users.id', 'users.public_id', 'users.name', 'users.email', 'roles.name as role_name']);
    }

    private function activity(int $leadId, string $type, string $subject, ?string $description): void
    {
        $lead = DB::table('leads')->where('id', $leadId)->first();
        DB::table('lead_activities')->insert(['public_id' => (string) Str::ulid(), 'business_id' => $lead->business_id, 'branch_id' => $lead->branch_id, 'lead_id' => $leadId, 'actor_user_id' => auth()->id(), 'activity_type' => $type, 'subject' => $subject, 'description' => $description, 'activity_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        DB::table('leads')->where('id', $leadId)->update(['last_activity_at' => now(), 'updated_at' => now()]);
    }
}
