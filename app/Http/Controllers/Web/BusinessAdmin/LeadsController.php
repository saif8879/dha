<?php

namespace App\Http\Controllers\Web\BusinessAdmin;

use App\Http\Controllers\Controller;
use App\Rules\MobileNumber;
use App\Services\Crm\CustomerLinkService;
use App\Services\Crm\LeadCatalog;
use App\Services\Crm\LeadDuplicateService;
use App\Services\Crm\LeadSearch;
use App\Services\WebParity\BusinessRecordsService;
use App\Services\WebParity\WorkspaceReportService;
use App\Services\Crm\CallSummaryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LeadsController extends Controller
{
    /** Cards shown in one Sales Board column. The list page shows all leads of a stage. */
    private const BOARD_CARDS = 50;

    public function __construct(private readonly LeadDuplicateService $duplicates) {}

    public function index(Request $request): View
    {
        $businessId = $this->businessId();
        $branchId = $this->branchFilter($request);
        $term = trim($request->string('search')->toString());
        $query = $this->leadQuery($businessId)
            ->when($branchId, fn ($q) => $q->where('leads.branch_id', $branchId))
            ->when($request->filled('status'), fn ($q) => $q->where('statuses.code', $request->string('status')->toString()))
            ->when($request->filled('source'), fn ($q) => $q->where('sources.code', $request->string('source')->toString()))
            ->when($request->filled('temperature'), fn ($q) => $q->where('leads.ai_temperature', $request->string('temperature')->lower()->toString()))
            ->when($request->boolean('unassigned'), fn ($q) => $q->whereNull('leads.assigned_to'));
        LeadSearch::apply($query, $term);
        $leads = $query->orderByDesc('leads.last_activity_at')->orderByDesc('leads.id')->paginate(15)->withQueryString();
        $branches = DB::table('branches')->where('business_id', $businessId)->whereNull('deleted_at')->orderBy('name')->get(['id', 'name']);
        $statuses = $this->statuses($businessId);
        $sources = $this->sources($businessId);
        $summaryBase = DB::table('leads')->where('business_id', $businessId)->whereNull('deleted_at')->when($branchId, fn ($q) => $q->where('branch_id', $branchId));
        app(\App\Services\Crm\LeadVisibility::class)->apply($summaryBase, $request, $businessId);
        $summary = [
            'total' => (clone $summaryBase)->count(),
            // A lead is hot when its stage is Hot or the AI marked it hot. Each lead is counted once.
            'hot' => (clone $summaryBase)->where(fn ($q) => $q->where('ai_temperature', 'hot')
                ->orWhereIn('status_id', DB::table('lead_statuses')->where('code', 'hot')->select('id')))->count(),
            'unassigned' => (clone $summaryBase)->whereNull('assigned_to')->count(),
            'today' => (clone $summaryBase)->whereDate('created_at', today())->count(),
        ];
        // "No leads yet" is only shown when nothing was searched or filtered.
        $filtered = $term !== '' || $request->boolean('unassigned') || collect(['status', 'source', 'temperature', 'branch_id'])->contains(fn ($key) => $request->filled($key));

        return view('admin.leads.lead-list', compact('leads', 'branches', 'statuses', 'sources', 'summary', 'filtered'));
    }

    public function create(): View
    {
        return view('admin.leads.create-lead', $this->formOptions());
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $data = $this->validateLead($request);
        $businessId = $this->businessId();
        $duplicates = $this->duplicates->candidates(
            $businessId,
            $data['email'] ?? null,
            $data['mobile_country_code'] ?? '+91',
            $data['mobile'] ?? null,
            linkedinUrl: $data['linkedin_profile_url'] ?? null,
        );
        [$pipelineId, $stageId, $statusId] = $this->pipelineDefaults($businessId, $data['branch_id'] ?? null, $data['status_id'] ?? null);
        $sourceId = $data['source_id'] ?? DB::table('lead_sources')->where(fn ($q) => $q->whereNull('business_id')->orWhere('business_id', $businessId))->where('is_active', true)
            ->where('code', 'manual')->orderByDesc('business_id')->value('id');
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

        // The quick form on the dashboard stays on the page and links to the new lead.
        if ($request->expectsJson()) {
            return response()->json([
                'message' => $duplicates ? 'Lead created. It may be a duplicate: open it to compare.' : 'Lead created successfully.',
                'duplicate' => (bool) $duplicates, 'url' => route('admin.leads.lead-details', $id),
            ], 201);
        }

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
        $contactLinks = $this->contactLinks($lead);
        $openStatuses = $this->openStatuses($lead->business_id);
        $customer = $lead->customer_id ? DB::table('customers')->where('id', $lead->customer_id)->where('business_id', $lead->business_id)->whereNull('deleted_at')->first(['id', 'first_name', 'last_name']) : null;
        $possibleCustomer = $terminal ? null : app(CustomerLinkService::class)->possibleCustomer($lead);
        $possibleDuplicates = $this->duplicates->candidates(
            $lead->business_id,
            $lead->email,
            $lead->mobile_country_code,
            $lead->mobile,
            (int) $lead->id,
        );

        return view('admin.leads.lead-details', compact('lead', 'activities', 'remarks', 'followups', 'employees', 'tags', 'customFields', 'terminal', 'statuses', 'analysis', 'conversation', 'openStatuses', 'customer', 'contactLinks', 'possibleDuplicates', 'possibleCustomer'));
    }

    public function edit(int|string $id): View
    {
        return view('admin.leads.create-lead', ['lead' => $this->findLead($id)] + $this->formOptions());
    }

    public function update(Request $request, int|string $id): RedirectResponse
    {
        $lead = $this->findLead($id);
        abort_if($this->terminal($lead), 422, 'This lead is closed and cannot be edited.');
        $data = $this->validateLead($request, $lead);
        $updates = $this->leadValues($data) + ['last_activity_at' => now(), 'updated_at' => now()];
        if (! empty($data['source_id'])) {
            $updates['source_id'] = $data['source_id'];
        }
        if (! empty($data['status_id'])) {
            $updates['status_id'] = $data['status_id'];
        }
        [$changed, $old, $new] = $this->changes($lead, $updates);
        DB::transaction(function () use ($lead, $updates, $changed, $old, $new): void {
            DB::table('leads')->where('id', $lead->id)->update($updates);
            // A stage changed here is saved in the history exactly like "Update stage", so stage history and alerts match.
            if (isset($updates['status_id']) && (int) $updates['status_id'] !== (int) $lead->status_id) {
                $status = $this->statuses($lead->business_id)->firstWhere('id', (int) $updates['status_id']);
                $this->activity($lead->id, 'status_changed', 'Lead moved to '.$status->name, null, ['status_id' => $lead->status_id], ['status_id' => $status->id, 'code' => $status->code]);
            }
            if ($changed) {
                $this->activity($lead->id, 'lead_updated', 'Lead updated', 'Changed: '.implode(', ', $changed).'.', $old, $new);
            }
            app(\App\Services\Crm\LeadNotificationService::class)->changed($lead->id, $lead);
        });

        return redirect()->route('admin.leads.lead-details', $lead->id)->with('success', 'Lead updated successfully.');
    }

    /** What the edit form changed, in plain words ("name, mobile, budget"), with the old and new saved values. */
    private function changes(object $lead, array $updates): array
    {
        $labels = ['first_name' => 'name', 'last_name' => 'name', 'mobile_country_code' => 'mobile', 'mobile' => 'mobile', 'email' => 'email',
            'company_name' => 'company', 'linkedin_profile_url' => 'LinkedIn profile', 'branch_id' => 'branch', 'source_id' => 'source',
            'budget_min_minor' => 'budget', 'budget_max_minor' => 'budget', 'currency' => 'budget', 'location_text' => 'location',
            'expected_purchase_at' => 'expected purchase date', 'priority' => 'priority', 'requirement' => 'requirement'];
        $text = fn ($field, $value) => $field === 'expected_purchase_at' ? substr((string) $value, 0, 10) : trim((string) $value);
        [$changed, $old, $new] = [[], [], []];
        foreach ($labels as $field => $label) {
            if (array_key_exists($field, $updates) && $text($field, $lead->$field ?? null) !== $text($field, $updates[$field])) {
                $changed[$label] = $label;
                $old[$field] = $lead->$field ?? null;
                $new[$field] = $updates[$field];
            }
        }

        return [array_values($changed), $old, $new];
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

    /** The user decides if a lead belongs to the existing customer that has the same email. */
    public function chooseCustomer(Request $request, int|string $id): RedirectResponse
    {
        $lead = $this->findLead($id);
        $data = $request->validate(['choice' => ['required', 'in:existing,new']]);
        abort_if($this->terminal($lead), 422, 'This lead is closed and cannot be edited.');
        $links = app(CustomerLinkService::class);
        $customer = $links->possibleCustomer($lead);
        if (! $customer) {
            return back()->with('success', 'This lead already has its customer.');
        }
        $same = $data['choice'] === 'existing';
        DB::transaction(function () use ($links, $lead, $customer, $same): void {
            $same ? $links->confirmCustomer((int) $lead->id, (int) $customer->id) : $links->separateCustomer((int) $lead->id);
            $this->activity($lead->id, 'lead_updated', 'Customer confirmed', $same ? 'Linked to the existing customer with the same email.' : 'Saved as a separate customer.');
        });

        return redirect()->route('admin.leads.lead-details', $lead->id)->with('success', $same ? 'Lead linked to the existing customer.' : 'A separate customer was created for this lead.');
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

    /** AI proposal for the call summary form. Nothing is saved until the employee checks and saves it. */
    public function draftCallSummary(Request $request, int|string $id, CallSummaryService $calls): \Illuminate\Http\JsonResponse
    {
        $data = $request->validate(['transcript' => ['required', 'string', 'min:20', 'max:20000']], ['transcript.required' => 'Add the call notes or transcript first.', 'transcript.min' => 'Add a little more detail about the call first.']);

        return response()->json($calls->summarise($this->findLead($id), (int) auth()->id(), $data['transcript']));
    }

    public function storeCallSummary(Request $request, int|string $id, CallSummaryService $calls): RedirectResponse
    {
        $data = $request->validate(['requirement' => ['nullable', 'string', 'max:1000'], 'details' => ['nullable', 'string', 'max:4000'], 'next_action' => ['nullable', 'string', 'max:1000'], 'scheduled_at' => ['nullable', 'date']]);
        $lead = $this->findLead($id);
        DB::transaction(function () use ($request, $data, $lead, $calls): void {
            $calls->save($lead, (int) auth()->id(), $data);
            if (filled($data['scheduled_at'] ?? null)) {
                $request->merge(['followup_type' => 'call', 'notes' => $data['next_action'] ?? null]);
                app(\App\Services\Crm\FollowupService::class)->create($request, (int) $lead->business_id, $lead);
            }
        });

        return back()->with('success', filled($data['scheduled_at'] ?? null) ? 'Call summary saved and follow-up scheduled.' : 'Call summary saved.');
    }

    public function changeStatus(Request $request, int|string $id): RedirectResponse
    {
        $lead = $this->findLead($id);
        $data = $request->validate(['status' => ['required', 'in:won,converted,not_interested,rejected,lost'], 'reason' => ['nullable', 'string', 'max:2000'], 'deal_value' => ['nullable', 'numeric', 'min:0']],
            ['status.in' => 'Choose how the lead was closed.', 'deal_value.numeric' => 'Enter the deal value as a number.', 'deal_value.min' => 'Deal value cannot be below 0.']);
        $statuses = $this->statuses($lead->business_id);
        // "Won" is its own stage. Where it is missing, a won lead is closed as "Converted", which also counts as won.
        $code = $data['status'] === 'won' && ! $statuses->contains('code', 'won') ? 'converted' : $data['status'];
        $status = $statuses->firstWhere('code', $code);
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
            $customerId = DB::table('leads')->where('id', $lead->id)->value('customer_id');
            if ($status->category === 'won' && $customerId && (float) ($data['deal_value'] ?? 0) > 0) {
                app(CustomerLinkService::class)->recordWonDeal($lead, (int) $customerId, (float) $data['deal_value']);
            }
        });

        return back()->with('success', 'Lead status updated to '.$status->name.'.');
    }

    /** Moves an open lead to another open stage. Closing a lead has its own action. */
    public function updateProgress(Request $request, int|string $id): RedirectResponse
    {
        $lead = $this->findLead($id);
        $data = $request->validate(['status' => ['required', 'string', 'max:60'], 'note' => ['nullable', 'string', 'max:2000']]);
        if ($this->terminal($lead)) {
            return back()->withErrors(['status' => 'This lead is closed and its stage cannot be changed.']);
        }
        $status = $this->openStatuses($lead->business_id)->firstWhere('code', $data['status']);
        if (! $status) {
            throw ValidationException::withMessages(['status' => 'Choose one of the listed stages.']);
        }
        if ((int) $status->id !== (int) $lead->status_id) {
            DB::transaction(function () use ($lead, $status, $data): void {
                DB::table('leads')->where('id', $lead->id)->update(['status_id' => $status->id, 'last_activity_at' => now(), 'updated_at' => now()]);
                $this->activity($lead->id, 'status_changed', 'Lead moved to '.$status->name, $data['note'] ?? null, ['status_id' => $lead->status_id], ['status_id' => $status->id, 'code' => $status->code]);
                app(\App\Services\Crm\LeadNotificationService::class)->changed($lead->id, $lead);
            });
        }

        return back()->with('success', 'Lead stage is now '.$status->name.'.');
    }

    /** The buttons on the lead open the phone, WhatsApp or email app directly. This saves that the employee used one. */
    public function logContact(int|string $id, string $channel): \Illuminate\Http\Response
    {
        $lead = $this->findLead($id);
        abort_unless(isset($this->contactLinks($lead)[$channel]), 422, 'This lead has no contact detail for that channel.');
        $this->activity($lead->id, $channel, ['call' => 'Call started', 'whatsapp' => 'WhatsApp chat opened', 'email' => 'Email opened'][$channel], null);

        return response()->noContent();
    }

    private function contactLinks(object $lead): array
    {
        $phone = preg_replace('/\D+/', '', (string) $lead->mobile);
        $code = preg_replace('/\D+/', '', (string) $lead->mobile_country_code);
        if ($phone !== '' && $code !== '' && ! (str_starts_with($phone, $code) && strlen($phone) - strlen($code) >= 10)) {
            $phone = $code.$phone;
        }

        return array_filter([
            'call' => $phone !== '' ? 'tel:+'.$phone : null,
            'whatsapp' => $phone !== '' ? 'https://wa.me/'.$phone : null,
            'email' => filter_var($lead->email, FILTER_VALIDATE_EMAIL) ? 'mailto:'.$lead->email : null,
        ]);
    }

    /** The lead page opens on the activity list, so the old separate page leads there. */
    public function activityTimeline(int|string $id): RedirectResponse
    {
        return redirect()->route('admin.leads.lead-details', $this->findLead($id)->id);
    }

    public function remarks(int|string $id): View
    {
        $lead = $this->findLead($id);
        $remarks = DB::table('lead_remarks')->leftJoin('users', 'users.id', '=', 'lead_remarks.user_id')->where('lead_remarks.lead_id', $lead->id)
            ->whereNull('lead_remarks.deleted_at')->orderByDesc('lead_remarks.is_pinned')->latest('lead_remarks.id')->get(['lead_remarks.*', 'users.name as author_name']);

        return view('admin.leads.lead-remarks', compact('lead', 'remarks'));
    }

    public function assignment(): View
    {
        return app(WorkspaceReportService::class)->show('assignment');
    }

    /** Sales Board: one column for every stage, also an empty one, so no lead is hidden. */
    public function kanban(): View
    {
        $businessId = $this->businessId();
        $statuses = $this->statuses($businessId);
        // Counted by code: a business's own stage and the built-in stage with the same code share one column.
        $totals = $this->leadQuery($businessId)->select('statuses.code')->selectRaw('COUNT(*) as total')->groupBy('statuses.code')->pluck('total', 'code');
        $columns = $statuses->map(function ($status) use ($businessId, $totals) {
            $total = (int) ($totals[$status->code] ?? 0);

            return (object) [
                'status' => $status,
                'closed' => filter_var($status->is_final, FILTER_VALIDATE_BOOLEAN) || in_array($status->category, ['won', 'lost'], true),
                'total' => $total,
                'leads' => $total ? $this->leadQuery($businessId)->where('statuses.code', $status->code)
                    ->orderByDesc('leads.last_activity_at')->orderByDesc('leads.id')->limit(self::BOARD_CARDS)->get() : collect(),
            ];
        });

        return view('admin.leads.pipeline-kanban', ['columns' => $columns, 'openStatuses' => $this->openStatuses($businessId), 'limit' => self::BOARD_CARDS]);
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
        return app(BusinessRecordsService::class)->leadTags(request(), $this->businessId());
    }

    public function customFields(): View
    {
        return app(BusinessRecordsService::class)->customFields($this->businessId());
    }

    public function showImport(): View
    {
        return app(BusinessRecordsService::class)->leadImports(request(), $this->businessId());
    }

    public function showImportMapping(): View
    {
        return $this->showImport();
    }

    public function showImportResult(): View
    {
        return app(WorkspaceReportService::class)->show('imports');
    }

    public function showExport(): View
    {
        $businessId = $this->businessId();
        $visible = $this->leadQuery($businessId);
        // Only sources that a visible lead really has.
        $sources = DB::table('lead_sources')->whereIn('id', (clone $visible)->reorder()->select('leads.source_id'))->orderBy('name')->get(['id', 'name']);

        return view('admin.leads.lead-export', ['statuses' => $this->statuses($businessId), 'sources' => $sources, 'total' => $visible->count()]);
    }

    /** Sends the leads this person can open in Leads CRM, and no others. */
    public function export(Request $request): StreamedResponse
    {
        $filters = $request->validate(['status' => ['nullable', 'string', 'max:60'], 'source_id' => ['nullable', 'integer'], 'from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d', ...($request->filled('from') ? ['after_or_equal:from'] : [])]],
            ['to.after_or_equal' => 'The "Added until" date must be on or after the "Added from" date.']);
        $businessId = $this->businessId();
        $query = $this->leadQuery($businessId)
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('statuses.code', $status))
            ->when($filters['source_id'] ?? null, fn ($q, $source) => $q->where('leads.source_id', $source))
            ->when($filters['from'] ?? null, fn ($q, $from) => $q->where('leads.created_at', '>=', Carbon::parse($from)->startOfDay()))
            ->when($filters['to'] ?? null, fn ($q, $to) => $q->where('leads.created_at', '<=', Carbon::parse($to)->endOfDay()));
        DB::table('audit_logs')->insert(['business_id' => $businessId, 'user_id' => auth()->id(), 'event' => 'leads.exported', 'auditable_type' => 'lead',
            'new_values' => json_encode(['leads' => (clone $query)->count(), 'filters' => array_filter($filters)]), 'url' => $request->url(), 'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 255, ''), 'created_at' => now()->toDateTimeString()]);

        return response()->streamDownload(function () use ($query): void {
            $out = fopen('php://output', 'wb');
            fwrite($out, "\xEF\xBB\xBF"); // Excel needs this to show Hindi and other scripts.
            fputcsv($out, ['first_name', 'last_name', 'mobile_country_code', 'mobile', 'email', 'company', 'requirement', 'status', 'stage', 'source', 'branch', 'assigned_to', 'ai_temperature', 'score', 'created_at']);
            foreach ($query->lazyById(500, 'leads.id', 'id') as $lead) {
                fputcsv($out, \App\Support\CsvSafe::row([$lead->first_name, $lead->last_name, $lead->mobile_country_code, $lead->mobile, $lead->email, $lead->company_name, $lead->requirement, $lead->status_name, $lead->stage_name,
                    $lead->source_name, $lead->branch_name, $lead->assigned_to_name, $lead->ai_temperature, $lead->final_score, $lead->created_at]));
            }
            fclose($out);
        }, 'dhanode-leads-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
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
        // A business's own stage replaces the built-in stage with the same code ("IS NULL" sorts the same on PostgreSQL and SQLite).
        return DB::table('lead_statuses')->where(fn ($q) => $q->whereNull('business_id')->orWhere('business_id', $businessId))->orderByRaw('business_id IS NULL')->orderBy('sort_order')
            ->get()->unique('code')->sortBy('sort_order')->values();
    }

    /** Sources for the list filter, one per code. A business's own source replaces the built-in one. */
    private function sources(int $businessId)
    {
        return DB::table('lead_sources')->where(fn ($q) => $q->whereNull('business_id')->orWhere('business_id', $businessId))->where('is_active', true)
            ->orderByRaw('business_id IS NULL')->get(['code', 'name'])->unique('code')->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values();
    }

    private function openStatuses(int $businessId)
    {
        return $this->statuses($businessId)->reject(fn ($status) => filter_var($status->is_final, FILTER_VALIDATE_BOOLEAN) || in_array($status->category, ['won', 'lost'], true))->values();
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
        $sources = DB::table('lead_sources')->where(fn ($q) => $q->whereNull('business_id')->orWhere('business_id', $businessId))->where('is_active', true)->orderBy('name')->get();

        return ['branches' => DB::table('branches')->where('business_id', $businessId)->whereNull('deleted_at')->orderBy('name')->get(), 'statuses' => $this->openStatuses($businessId), 'sources' => $sources, 'manualSource' => $sources->firstWhere('code', 'manual')?->id];
    }

    private function validateLead(Request $request, ?object $lead = null): array
    {
        $email = Str::lower(trim((string) $request->input('email', '')));
        $mobile = preg_replace('/\D+/', '', (string) $request->input('mobile', ''));
        $countryCode = trim((string) $request->input('mobile_country_code', '+91')) ?: '+91';
        $countryDigits = preg_replace('/\D+/', '', $countryCode);
        if (
            $mobile !== ''
            && $countryDigits !== ''
            && str_starts_with($mobile, $countryDigits)
            // A 10-digit Indian number may itself start with 91, so the code is cut only when a full number is left.
            && strlen($mobile) - strlen($countryDigits) >= ($countryDigits === '91' ? 10 : 7)
        ) {
            $mobile = substr($mobile, strlen($countryDigits));
        }
        $request->merge([
            'email' => $email !== '' ? $email : null,
            'mobile' => $mobile !== '' ? $mobile : null,
            'mobile_country_code' => $countryCode,
            'linkedin_profile_url' => \App\Rules\LinkedInProfileUrl::normalize($request->input('linkedin_profile_url')),
        ]);

        // A date saved before today stays as it is when other details of the lead are edited.
        $savedDate = $lead?->expected_purchase_at ? substr((string) $lead->expected_purchase_at, 0, 10) : null;
        $keepsDate = $savedDate !== null && $request->input('expected_purchase_at') === $savedDate;
        $today = now('Asia/Kolkata')->startOfDay();
        // Add and Edit use the same rules. Every message is shown under its own field.
        $data = $request->validate([
            'linkedin_profile_url' => ['nullable', 'string', 'max:300', new \App\Rules\LinkedInProfileUrl],
            'first_name' => ['required', 'string', 'max:100', 'regex:/^[\pL\pM .\'-]+$/u'],
            'last_name' => ['nullable', 'string', 'max:100', 'regex:/^[\pL\pM .\'-]+$/u'],
            'email' => ['nullable', 'email', 'max:190'],
            'mobile_country_code' => ['nullable', 'regex:/^\+[1-9][0-9]{0,3}$/'],
            'mobile' => ['required', new MobileNumber($countryCode, $lead?->mobile)],
            'company_name' => ['nullable', 'string', 'max:190'],
            'requirement' => ['required', 'string', 'max:5000'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'status_id' => ['nullable', 'integer', 'exists:lead_statuses,id'],
            'source_id' => ['nullable', 'integer', 'exists:lead_sources,id'],
            'budget_min' => ['nullable', 'numeric', 'min:0'],
            'budget_max' => ['nullable', 'numeric', 'min:0', ...($request->filled('budget_min') ? ['gte:budget_min'] : [])],
            'currency' => ['nullable', 'string', 'size:3'],
            'location' => ['nullable', 'string', 'max:255'],
            'expected_purchase_at' => ['nullable', 'date_format:Y-m-d', ...($keepsDate ? [] : ['after_or_equal:'.$today->toDateString()])],
            'priority' => ['required', 'in:'.implode(',', array_keys(LeadCatalog::PRIORITIES))],
        ], [
            'first_name.required' => 'Enter the first name.',
            'first_name.regex' => 'Use only letters in the name.',
            'last_name.regex' => 'Use only letters in the name.',
            'email.email' => 'Enter a valid email address, like name@example.com.',
            'mobile_country_code.regex' => 'Enter a country code like +91.',
            'mobile.required' => 'Enter the mobile number.',
            'requirement.required' => 'Write what the customer is looking for.',
            'branch_id.exists' => 'Selected branch is unavailable for this business.',
            'source_id.exists' => 'Selected lead source is unavailable.',
            'status_id.exists' => 'Choose one of the listed stages.',
            'budget_min.numeric' => 'Enter the budget as a number, like 50000.',
            'budget_max.numeric' => 'Enter the budget as a number, like 100000.',
            'budget_min.min' => 'The budget cannot be less than 0.',
            'budget_max.min' => 'The budget cannot be less than 0.',
            'budget_max.gte' => 'Maximum budget must be the same as or more than the minimum budget.',
            'expected_purchase_at.date_format' => 'Choose a valid date.',
            'expected_purchase_at.after_or_equal' => 'Expected purchase date cannot be in the past. Choose '.$today->format('d M Y').' or a later date.',
            'priority.required' => 'Choose a priority.',
            'priority.in' => 'Choose a priority.',
        ], [
            'first_name' => 'first name', 'last_name' => 'last name', 'mobile' => 'mobile number', 'mobile_country_code' => 'country code',
            'company_name' => 'company', 'linkedin_profile_url' => 'LinkedIn profile', 'budget_min' => 'minimum budget', 'budget_max' => 'maximum budget',
            'expected_purchase_at' => 'expected purchase date', 'branch_id' => 'branch', 'source_id' => 'source', 'status_id' => 'stage',
        ]);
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
        return ['branch_id' => $data['branch_id'] ?? null, 'first_name' => trim($data['first_name']), 'last_name' => $data['last_name'] ?? null, 'email' => $data['email'] ?? null, 'mobile_country_code' => $data['mobile_country_code'] ?? '+91', 'mobile' => $data['mobile'] ?? null, 'company_name' => $data['company_name'] ?? null, 'requirement' => $data['requirement'] ?? null, 'linkedin_profile_url' => $data['linkedin_profile_url'] ?? null, 'budget_min_minor' => isset($data['budget_min']) ? (int) round($data['budget_min'] * 100) : null, 'budget_max_minor' => isset($data['budget_max']) ? (int) round($data['budget_max'] * 100) : null, 'currency' => strtoupper($data['currency'] ?? 'INR'), 'location_text' => $data['location'] ?? null, 'expected_purchase_at' => $data['expected_purchase_at'] ?? null, 'priority' => $data['priority']];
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

    private function activity(int $leadId, string $type, string $subject, ?string $description, array $old = [], array $new = []): void
    {
        $lead = DB::table('leads')->where('id', $leadId)->first();
        DB::table('lead_activities')->insert(['public_id' => (string) Str::ulid(), 'business_id' => $lead->business_id, 'branch_id' => $lead->branch_id, 'lead_id' => $leadId, 'actor_user_id' => auth()->id(), 'activity_type' => $type, 'subject' => $subject, 'description' => $description,
            'old_values' => $old ? json_encode($old, JSON_UNESCAPED_UNICODE) : null, 'new_values' => $new ? json_encode($new, JSON_UNESCAPED_UNICODE) : null, 'activity_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        DB::table('leads')->where('id', $leadId)->update(['last_activity_at' => now(), 'updated_at' => now()]);
    }
}
