<?php

namespace App\Http\Controllers\Web\BusinessAdmin;

use App\Http\Controllers\Controller;
use App\Services\Auth\WebTenantAccessService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    // Screen 021: Owner Dashboard
    public function showOwnerDashboard()
    {
        $context = app(WebTenantAccessService::class)->context(auth()->user());
        if (! $context->is_owner) {
            return $context->role_code === 'branch_manager' ? $this->showBranchManagerDashboard() : $this->showEmployeeDashboard();
        }
        $businessId = (int) session('active_business_id');
        abort_unless($businessId, 422, 'Select a business before opening the dashboard.');
        $branchId = session('active_branch_id') ? (int) session('active_branch_id') : null;
        $leadBase = DB::table('leads')->where('leads.business_id', $businessId)->whereNull('leads.deleted_at')
            ->when($branchId, fn ($query) => $query->where('leads.branch_id', $branchId));

        $totalLeads = (clone $leadBase)->count();
        $hotLeads = (clone $leadBase)->where('leads.ai_temperature', 'hot')->count();
        $unassignedLeads = (clone $leadBase)->whereNull('leads.assigned_to')->count();
        $wonLeads = (clone $leadBase)->join('lead_statuses', 'lead_statuses.id', '=', 'leads.status_id')->where('lead_statuses.category', 'won')->count();
        // "Pipeline" means leads still being worked on. Won, lost and rejected leads have left the pipeline.
        $pipelineBase = (clone $leadBase)->whereNull('leads.converted_at')->whereNull('leads.lost_at')
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('lead_statuses as closed')->whereColumn('closed.id', 'leads.status_id')->whereIn('closed.category', ['won', 'lost']));
        $pipelineLeads = (clone $pipelineBase)->count();
        $totalCustomers = DB::table('customers')->where('business_id', $businessId)->whereNull('deleted_at')
            ->when($branchId, fn ($query) => $query->where('primary_branch_id', $branchId))->count();
        $whatsappConversations = DB::table('whatsapp_conversations')->where('business_id', $businessId)
            ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))->count();
        $creditWallet = DB::table('credit_wallets')->where('business_id', $businessId)->first();
        $recentLeads = (clone $pipelineBase)
            ->leftJoin('lead_statuses as statuses', 'statuses.id', '=', 'leads.status_id')
            ->leftJoin('users as assignees', 'assignees.id', '=', 'leads.assigned_to')
            ->select(['leads.id', 'leads.first_name', 'leads.last_name', 'leads.email', 'leads.mobile', 'leads.ai_score', 'leads.created_at', 'statuses.name as status_name', 'statuses.code as status_code', 'assignees.name as assignee_name'])
            ->orderByDesc('leads.last_activity_at')->orderByDesc('leads.id')->take(5)->get();

        $leadStatusBreakdown = (clone $leadBase)
            ->leftJoin('lead_statuses as dashboard_statuses', 'dashboard_statuses.id', '=', 'leads.status_id')
            ->selectRaw("COALESCE(dashboard_statuses.name, 'Unspecified') as label, COUNT(*) as total")
            ->groupBy('dashboard_statuses.name')->orderByDesc('total')->limit(6)->get();

        $leadTrend = collect(range(6, 0))->map(function (int $daysAgo) use ($businessId, $branchId) {
            $date = now()->subDays($daysAgo);
            $total = DB::table('leads')->where('business_id', $businessId)->whereNull('deleted_at')
                ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
                ->whereDate('created_at', $date->toDateString())->count();

            return ['label' => $date->format('D'), 'total' => $total];
        });
        $salesTrend = collect(range(6, 0))->map(function (int $daysAgo) use ($businessId, $branchId) {
            $date = now()->subDays($daysAgo);
            $scope = DB::table('leads')->where('business_id', $businessId)->whereNull('deleted_at')
                ->when($branchId, fn ($query) => $query->where('branch_id', $branchId));

            return [
                'label' => $date->format('D'),
                'leads' => (clone $scope)->whereDate('created_at', $date)->count(),
                'won' => (clone $scope)->whereNotNull('converted_at')->whereDate('converted_at', $date)->count(),
            ];
        });
        $conversionRate = $totalLeads > 0 ? round(($wonLeads / $totalLeads) * 100, 1) : 0;
        $assignmentRate = $totalLeads > 0 ? round((($totalLeads - $unassignedLeads) / $totalLeads) * 100, 1) : 0;

        $messageBase = DB::table('whatsapp_messages as dashboard_messages')
            ->join('whatsapp_conversations as dashboard_conversations', 'dashboard_conversations.id', '=', 'dashboard_messages.conversation_id')
            ->where('dashboard_messages.business_id', $businessId)
            ->when($branchId, fn ($query) => $query->where(fn ($scope) => $scope->whereNull('dashboard_conversations.branch_id')->orWhere('dashboard_conversations.branch_id', $branchId)));
        $whatsappInboundToday = (clone $messageBase)->where('dashboard_messages.direction', 'inbound')->whereDate('dashboard_messages.created_at', today())->count();
        $whatsappOutboundToday = (clone $messageBase)->where('dashboard_messages.direction', 'outbound')->whereDate('dashboard_messages.created_at', today())->count();
        $whatsappAiRepliesToday = (clone $messageBase)->where('dashboard_messages.direction', 'outbound')->whereNotNull('dashboard_messages.ai_generation_id')->whereDate('dashboard_messages.created_at', today())->count();
        $whatsappHumanRepliesToday = (clone $messageBase)->where('dashboard_messages.direction', 'outbound')->whereNull('dashboard_messages.ai_generation_id')->whereDate('dashboard_messages.created_at', today())->count();
        $whatsappOpenConversations = DB::table('whatsapp_conversations')->where('business_id', $businessId)
            ->when($branchId, fn ($query) => $query->where(fn ($scope) => $scope->whereNull('branch_id')->orWhere('branch_id', $branchId)))
            ->whereNotIn('status', ['resolved', 'closed'])->count();
        $messageTrend = collect(range(6, 0))->map(function (int $daysAgo) use ($messageBase) {
            $date = now()->subDays($daysAgo);

            return [
                'label' => $date->format('D'),
                'inbound' => (clone $messageBase)->where('dashboard_messages.direction', 'inbound')->whereDate('dashboard_messages.created_at', $date)->count(),
                'ai' => (clone $messageBase)->where('dashboard_messages.direction', 'outbound')->whereNotNull('dashboard_messages.ai_generation_id')->whereDate('dashboard_messages.created_at', $date)->count(),
                'human' => (clone $messageBase)->where('dashboard_messages.direction', 'outbound')->whereNull('dashboard_messages.ai_generation_id')->whereDate('dashboard_messages.created_at', $date)->count(),
            ];
        });

        $teamQuery = DB::table('business_user as dashboard_memberships')
            ->join('users as dashboard_users', 'dashboard_users.id', '=', 'dashboard_memberships.user_id')
            ->join('roles as dashboard_roles', 'dashboard_roles.id', '=', 'dashboard_memberships.role_id')
            ->where('dashboard_memberships.business_id', $businessId)
            ->where('dashboard_memberships.employment_status', 'active')
            ->where('dashboard_users.status', 'active')->whereNull('dashboard_users.deleted_at')
            ->whereNotIn('dashboard_roles.code', ['business_owner', 'owner'])
            ->when($branchId, fn ($query) => $query->whereExists(fn ($branch) => $branch->selectRaw('1')->from('branch_user as dashboard_branch_memberships')
                ->whereColumn('dashboard_branch_memberships.business_user_id', 'dashboard_memberships.id')->where('dashboard_branch_memberships.branch_id', $branchId)));
        $attendanceMembers = (clone $teamQuery)->distinct()->get(['dashboard_users.id', 'dashboard_users.public_id', 'dashboard_users.name', 'dashboard_users.last_login_at', 'dashboard_roles.name as role_name']);
        $attendanceIds = $attendanceMembers->pluck('id');
        $onlineEmployeeIds = $attendanceIds->isEmpty() ? collect() : DB::table('user_sessions')->whereIn('user_id', $attendanceIds)
            ->whereNull('revoked_at')->where('last_activity_at', '>=', now()->subMinutes(15))
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))->distinct()->pluck('user_id');
        $employeesLoggedInToday = $attendanceMembers->filter(fn ($member) => $member->last_login_at && substr((string) $member->last_login_at, 0, 10) === today()->toDateString())->count();
        $employeesNotLoggedInToday = max(0, $attendanceMembers->count() - $employeesLoggedInToday);
        $employeesOnlineNow = $onlineEmployeeIds->count();

        $scheduleBase = DB::table('scheduled_jobs')->where('business_id', $businessId)->where('job_type', 'ai_image_generation')
            ->when($branchId, fn ($query) => $query->where(fn ($scope) => $scope->whereNull('payload->branch_id')->orWhere('payload->branch_id', $branchId)));
        $scheduledImageSummary = [
            'upcoming' => (clone $scheduleBase)->whereIn('status', ['pending', 'scheduled', 'queued'])->count(),
            'processing' => (clone $scheduleBase)->where('status', 'processing')->count(),
            'completed_today' => (clone $scheduleBase)->where('status', 'completed')->whereDate('completed_at', today())->count(),
            'failed_today' => (clone $scheduleBase)->where('status', 'failed')->whereDate('completed_at', today())->count(),
        ];
        $scheduledImages = (clone $scheduleBase)->orderByDesc('id')->limit(6)->get()->map(function ($job) {
            $payload = json_decode((string) $job->payload, true) ?: [];
            $job->prompt = $payload['prompt'] ?? 'Automatic business creative';

            return $job;
        });
        $leadSourceBreakdown = (clone $leadBase)->leftJoin('lead_sources as dashboard_sources', 'dashboard_sources.id', '=', 'leads.source_id')
            ->selectRaw("COALESCE(dashboard_sources.name, 'Unknown') as label, COUNT(*) as total")
            ->groupBy('dashboard_sources.name')->orderByDesc('total')->limit(6)->get();
        $customerRevenueMinor = (int) DB::table('customer_services')->where('business_id', $businessId)
            ->when($branchId, fn ($query) => $query->where(fn ($scope) => $scope->whereNull('branch_id')->orWhere('branch_id', $branchId)))
            ->where(fn ($query) => $query->whereNotNull('completed_at')->orWhere('status', 'completed'))->sum('amount_minor');

        $upcomingFollowups = DB::table('lead_followups')->join('leads', 'leads.id', '=', 'lead_followups.lead_id')
            ->where('lead_followups.business_id', $businessId)->where('leads.business_id', $businessId)->whereNull('leads.deleted_at')
            ->when($branchId, fn ($q) => $q->where('lead_followups.branch_id', $branchId))
            ->whereIn('lead_followups.status', ['pending', 'open'])->orderBy('lead_followups.scheduled_at')->limit(6)
            ->get(['lead_followups.*', 'leads.first_name', 'leads.last_name']);
        $leadActivity = DB::table('lead_activities')->join('leads', 'leads.id', '=', 'lead_activities.lead_id')->leftJoin('users', 'users.id', '=', 'lead_activities.actor_user_id')
            ->where('lead_activities.business_id', $businessId)->whereNull('leads.deleted_at')
            ->when($branchId, fn ($q) => $q->where('leads.branch_id', $branchId))->orderByDesc('lead_activities.id')->limit(6)
            ->get(['leads.id as lead_id', 'leads.first_name', 'leads.last_name', 'lead_activities.subject', 'lead_activities.activity_type', 'lead_activities.created_at', 'users.name as actor_name'])
            ->map(fn ($row) => (object) ['title' => ($row->subject ?: Str::headline($row->activity_type)).' · '.(trim($row->first_name.' '.$row->last_name) ?: 'Lead'),
                'actor' => $row->actor_name, 'created_at' => $row->created_at, 'url' => route('admin.leads.lead-details', $row->lead_id)]);
        $workspaceActivity = DB::table('audit_logs')->leftJoin('users', 'users.id', '=', 'audit_logs.user_id')->where('audit_logs.business_id', $businessId)
            ->when($branchId, fn ($q) => $q->where('audit_logs.branch_id', $branchId))->orderByDesc('audit_logs.id')->limit(6)
            ->get(['audit_logs.event', 'audit_logs.created_at', 'users.name as actor_name'])
            ->map(fn ($row) => (object) ['title' => Str::headline(str_replace('.', ' ', $row->event ?: 'Workspace activity')), 'actor' => $row->actor_name, 'created_at' => $row->created_at, 'url' => null]);
        $recentActivity = $leadActivity->concat($workspaceActivity)->sortByDesc(fn ($row) => $row->created_at ? Carbon::parse($row->created_at)->getTimestamp() : 0)->take(6)->values();

        return view('admin.dashboard.owner-dashboard', compact(
            'totalLeads', 'pipelineLeads', 'hotLeads', 'unassignedLeads', 'wonLeads', 'totalCustomers', 'whatsappConversations', 'creditWallet', 'recentLeads', 'branchId', 'leadStatusBreakdown', 'leadTrend', 'salesTrend', 'conversionRate', 'assignmentRate',
            'whatsappInboundToday', 'whatsappOutboundToday', 'whatsappAiRepliesToday', 'whatsappHumanRepliesToday', 'whatsappOpenConversations', 'messageTrend',
            'attendanceMembers', 'employeesLoggedInToday', 'employeesNotLoggedInToday', 'employeesOnlineNow', 'onlineEmployeeIds',
            'scheduledImageSummary', 'scheduledImages', 'leadSourceBreakdown', 'customerRevenueMinor', 'upcomingFollowups', 'recentActivity'
        ));
    }

    // Screen 022: Branch Manager Dashboard
    public function showBranchManagerDashboard()
    {
        $context = app(WebTenantAccessService::class)->context(auth()->user());
        if (! $context->is_owner && $context->role_code !== 'branch_manager') {
            return $this->showEmployeeDashboard();
        }
        $assigned = DB::table('branch_user')->where('business_user_id', $context->membership_id)->pluck('branch_id');
        $branches = DB::table('branches')->where('business_id', $context->business_id)->whereNull('deleted_at')
            ->when($context->branch_id, fn ($q) => $q->where('id', $context->branch_id))
            ->when(! $context->is_owner && $assigned->isNotEmpty(), fn ($q) => $q->whereIn('id', $assigned))->pluck('id');
        $branchLeads = DB::table('leads')->where('business_id', $context->business_id)->whereIn('branch_id', $branches)->whereNull('deleted_at')->count();
        $branchMembers = DB::table('branch_user')->join('business_user', 'business_user.id', '=', 'branch_user.business_user_id')
            ->where('business_user.business_id', $context->business_id)->where('business_user.employment_status', 'active')
            ->whereIn('branch_user.branch_id', $branches)->distinct()->count('branch_user.user_id');
        $branchFollowups = DB::table('lead_followups')->where('business_id', $context->business_id)->whereIn('branch_id', $branches)->whereIn('status', ['pending', 'open'])->count();

        return view('admin.dashboard.branch-manager-dashboard', compact('branchLeads', 'branchMembers', 'branchFollowups'));
    }

    // Screen 023: Employee Dashboard
    public function showEmployeeDashboard()
    {
        $context = app(WebTenantAccessService::class)->context(auth()->user());
        $assigned = DB::table('branch_user')->where('business_user_id', $context->membership_id)->pluck('branch_id');
        $scope = fn ($q) => $q->where('business_id', $context->business_id)->where('assigned_to', auth()->id())
            ->when($context->branch_id, fn ($q) => $q->where('branch_id', $context->branch_id))
            ->when(! $context->is_owner && $assigned->isNotEmpty(), fn ($q) => $q->whereIn('branch_id', $assigned));
        $myLeads = $scope(DB::table('leads'))->whereNull('deleted_at')->count();
        $pendingFollowups = $scope(DB::table('lead_followups'))->whereIn('status', ['pending', 'open'])->count();

        return view('admin.dashboard.employee-dashboard', compact('myLeads', 'pendingFollowups'));
    }

    // Screen 024: Analytics Drill-down
    public function showAnalyticsDrilldown()
    {
        $context = app(WebTenantAccessService::class)->context(auth()->user());
        $leadSources = DB::table('leads')->leftJoin('lead_sources', 'lead_sources.id', '=', 'leads.source_id')
            ->where('leads.business_id', $context->business_id)->whereNull('leads.deleted_at')
            ->when($context->branch_id, fn ($q) => $q->where('leads.branch_id', $context->branch_id))
            ->when(! $context->is_owner, fn ($q) => $q->where('leads.assigned_to', auth()->id()))
            ->selectRaw("COALESCE(lead_sources.name, 'Direct / unknown') as label, COUNT(*) as count")
            ->groupBy('lead_sources.name')
            ->get();

        return view('admin.dashboard.analytics-drill-down', compact('leadSources'));
    }

    public function panel(Request $request): Response
    {
        $businessId = (int) session('active_business_id');
        $branchId = session('active_branch_id') ? (int) session('active_branch_id') : null;
        $period = in_array($request->string('period')->toString(), ['today', 'yesterday', 'last_7_days', 'this_month', 'custom'], true) ? $request->string('period')->toString() : 'today';
        [$from, $to, $label] = $this->range($request, $period);
        $leadBase = DB::table('leads')->where('business_id', $businessId)->whereNull('deleted_at')->when($branchId, fn ($q) => $q->where('branch_id', $branchId));
        $currentLeads = (clone $leadBase)->whereBetween('created_at', [$from, $to])->count();
        $days = max(1, $from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay()) + 1);
        $previousTo = $from->copy()->subSecond();
        $previousFrom = $previousTo->copy()->subDays($days - 1)->startOfDay();
        $previousLeads = (clone $leadBase)->whereBetween('created_at', [$previousFrom, $previousTo])->count();
        $change = $previousLeads ? round((($currentLeads - $previousLeads) / $previousLeads) * 100, 1) : ($currentLeads ? 100 : 0);
        $stages = (clone $leadBase)->join('lead_pipeline_stages', 'lead_pipeline_stages.id', '=', 'leads.stage_id')->whereBetween('leads.created_at', [$from, $to])->selectRaw('LOWER(lead_pipeline_stages.code) code, COUNT(*) total')->groupBy('lead_pipeline_stages.code')->pluck('total', 'code');
        $pending = DB::table('whatsapp_conversations')->where('business_id', $businessId)->when($branchId, fn ($q) => $q->where('branch_id', $branchId))->whereNotIn('status', ['resolved', 'closed'])->count();
        $aiTotal = DB::table('whatsapp_messages')->where('business_id', $businessId)->where('direction', 'outbound')->count();
        $aiReplies = DB::table('whatsapp_messages')->where('business_id', $businessId)->whereNotNull('ai_generation_id')->count();
        $priority = DB::table('whatsapp_conversations as c')->join('whatsapp_contacts as wc', 'wc.id', '=', 'c.whatsapp_contact_id')->leftJoin('whatsapp_messages as m', function ($join) {
            $join->on('m.conversation_id', '=', 'c.id')->whereRaw('m.id = (SELECT MAX(m2.id) FROM whatsapp_messages m2 WHERE m2.conversation_id = c.id)');
        })->where('c.business_id', $businessId)->when($branchId, fn ($q) => $q->where('c.branch_id', $branchId))->whereNotIn('c.status', ['resolved', 'closed'])->orderByDesc('c.last_message_at')->limit(5)->get(['c.public_id as id', DB::raw("COALESCE(wc.profile_name, wc.mobile, wc.wa_id, 'Customer') as name"), 'c.sentiment as stage', 'm.text_body as message', 'c.last_message_at as sla_due_at'])->map(fn ($row) => ['id' => $row->id, 'name' => $row->name, 'stage' => ucfirst($row->stage ?: 'customer'), 'message' => $row->message ?: 'Waiting for a response.', 'source' => 'WhatsApp', 'sla_due_at' => $row->sla_due_at]);
        $tasks = DB::table('lead_followups')->where('business_id', $businessId)->when($branchId, fn ($q) => $q->where('branch_id', $branchId))->whereIn('status', ['pending', 'open'])->orderBy('scheduled_at')->limit(5)->get()->map(fn ($row) => ['id' => $row->id, 'title' => $row->notes ?: ucfirst($row->followup_type).' follow-up', 'due_at' => $row->scheduled_at]);
        $chart = collect(range($days - 1, 0))->map(function ($offset) use ($from, $businessId, $branchId) {
            $date = $from->copy()->addDays($offset);
            $value = DB::table('leads')->where('business_id', $businessId)->when($branchId, fn ($q) => $q->where('branch_id', $branchId))->whereDate('created_at', $date)->count();

            return ['name' => $date->format('d M'), 'value' => $value];
        });

        return Inertia::render('dashboard', ['dashboardData' => [
            'leads' => ['totalThisMonth' => $currentLeads, 'vsLastMonthPercent' => $change], 'tasks' => ['pending' => $pending],
            'revenue' => ['thisMonth' => 0, 'vsLastMonthPercent' => 0, 'chart' => $chart], 'aiResolution' => $aiTotal ? round(($aiReplies / $aiTotal) * 100) : 0,
            'salesFunnel' => ['new' => (int) ($stages['new'] ?? 0), 'qualified' => (int) (($stages['qualified'] ?? 0) + ($stages['hot'] ?? 0)), 'proposal' => (int) (($stages['proposal'] ?? 0) + ($stages['negotiation'] ?? 0)), 'won' => (int) (($stages['won'] ?? 0) + ($stages['converted'] ?? 0))],
            'priorityInbox' => $priority, 'todayTasks' => $tasks, 'todayDemos' => [],
        ], 'dateFilter' => ['period' => $period, 'from' => $from->toDateString(), 'to' => $to->toDateString(), 'label' => $label], 'selectedInstanceId' => null]);
    }

    private function range(Request $request, string $period): array
    {
        $now = now();

        return match ($period) {
            'yesterday' => [$now->copy()->subDay()->startOfDay(), $now->copy()->subDay()->endOfDay(), 'Yesterday'],
            'last_7_days' => [$now->copy()->subDays(6)->startOfDay(), $now->copy()->endOfDay(), 'Last 7 days'],
            'this_month' => [$now->copy()->startOfMonth(), $now->copy()->endOfDay(), 'This month'],
            'custom' => [Carbon::parse($request->input('date_from', $now->toDateString()))->startOfDay(), Carbon::parse($request->input('date_to', $now->toDateString()))->endOfDay(), 'Custom range'],
            default => [$now->copy()->startOfDay(), $now->copy()->endOfDay(), 'Today'],
        };
    }
}
