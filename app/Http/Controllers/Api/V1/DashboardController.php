<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Api\ApiEndpointService;
use App\Services\Auth\RbacService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class DashboardController extends Controller
{
    public function __construct(
        private readonly ApiEndpointService $endpoints,
        private readonly RbacService $rbac
    ) {}

    public function getEmployeeDashboard(Request $request): Response
    {
        return $this->tenantDashboard($request);
    }

    public function getEmployeeMyLeads(Request $request): Response
    {
        return $this->endpoints->execute($request, 222);
    }

    public function getEmployeePerformance(Request $request): Response
    {
        return $this->endpoints->execute($request, 223);
    }

    public function getBranchManagerDashboard(Request $request): Response
    {
        return $this->tenantDashboard($request);
    }

    public function getBusinessOwnerDashboard(Request $request): Response
    {
        return $this->tenantDashboard($request);
    }

    private function tenantDashboard(Request $request): Response
    {
        $publicId = (string) $request->header('X-Business-Id');
        abort_if($publicId === '', 422, 'X-Business-Id header is required.');
        $business = DB::table('businesses')->where('public_id', $publicId)->whereNull('deleted_at')->first();
        $membership = $business ? DB::table('business_user')->join('roles', 'roles.id', '=', 'business_user.role_id')
            ->where('business_user.business_id', $business->id)->where('business_user.user_id', $request->user()->id)
            ->where('business_user.employment_status', 'active')->first([
                'business_user.id as business_user_id', 'business_user.role_id',
                'roles.code as role_code', 'roles.is_system',
            ]) : null;
        abort_unless($business && $membership, 403, 'Business access denied.');
        abort_if(($business->status ?? null) === 'suspended', 403, 'This business is suspended. Please contact Dhanode support.');
        $isBusinessAdmin = $membership->is_system
            && in_array($membership->role_code, ['business_owner', 'business_admin', 'owner', 'admin'], true);
        $permissions = $isBusinessAdmin
            ? ['*']
            : $this->rbac->effectivePermissions(
                $request->user()->id,
                $business->id,
                $membership->role_id
            );
        if (! $this->rbac->allows($permissions, 'dashboard.view')) {
            return ApiResponse::error(
                'Your assigned role does not allow this action.',
                'ROLE_PERMISSION_DENIED',
                403,
                ['required_permission' => 'dashboard.view']
            );
        }
        $branchPublicId = (string) $request->header('X-Branch-Id');
        $selectedBranch = $branchPublicId !== ''
            ? DB::table('branches')
                ->where('business_id', $business->id)
                ->where('public_id', $branchPublicId)
                ->whereNull('deleted_at')
                ->first(['id', 'public_id'])
            : null;
        $branchId = $selectedBranch?->id;
        abort_if($branchPublicId !== '' && ! $branchId, 422, 'Selected branch is unavailable.');

        $assignedBranchIds = collect();
        $assignedBranchPublicIds = collect();
        if (! $isBusinessAdmin) {
            $assignedBranches = DB::table('branch_user')
                ->join('branches', 'branches.id', '=', 'branch_user.branch_id')
                ->where('branch_user.business_user_id', $membership->business_user_id)
                ->where('branches.business_id', $business->id)
                ->whereNull('branches.deleted_at')
                ->get(['branches.id', 'branches.public_id']);
            $assignedBranchIds = $assignedBranches->pluck('id');
            $assignedBranchPublicIds = $assignedBranches->pluck('public_id');
        }

        if ($branchId && ! $isBusinessAdmin && ! $assignedBranchIds->contains($branchId)) {
            return ApiResponse::error(
                'This branch is not assigned to your account.',
                'BRANCH_ACCESS_DENIED',
                403
            );
        }
        if ($branchId && ! $isBusinessAdmin) {
            $permissions = $this->rbac->effectivePermissions(
                $request->user()->id,
                $business->id,
                $membership->role_id,
                $branchId
            );
            if (! $this->rbac->allows($permissions, 'dashboard.view')) {
                return ApiResponse::error(
                    'Your assigned role does not allow this action.',
                    'ROLE_PERMISSION_DENIED',
                    403,
                    ['required_permission' => 'dashboard.view']
                );
            }
        }

        $branchScoped = ! $isBusinessAdmin && $assignedBranchIds->isNotEmpty();
        $scopeBranchColumn = function ($query, string $column, bool $includeBusinessWide = true) use ($branchId, $branchScoped, $assignedBranchIds): void {
            if ($branchId) {
                $query->where(function ($scope) use ($column, $branchId, $includeBusinessWide): void {
                    if ($includeBusinessWide) {
                        $scope->whereNull($column)->orWhere($column, $branchId);
                    } else {
                        $scope->where($column, $branchId);
                    }
                });
            } elseif ($branchScoped) {
                $query->where(function ($scope) use ($column, $assignedBranchIds, $includeBusinessWide): void {
                    if ($includeBusinessWide) {
                        $scope->whereNull($column)->orWhereIn($column, $assignedBranchIds);
                    } else {
                        $scope->whereIn($column, $assignedBranchIds);
                    }
                });
            }
        };
        $scopeJsonBranchPublicId = function ($query, string $column) use ($branchPublicId, $branchScoped, $assignedBranchPublicIds): void {
            if ($branchPublicId !== '') {
                $query->where(function ($scope) use ($column, $branchPublicId): void {
                    $scope->whereNull($column)->orWhere($column, $branchPublicId);
                });
            } elseif ($branchScoped) {
                $query->where(function ($scope) use ($column, $assignedBranchPublicIds): void {
                    $scope->whereNull($column)->orWhereIn($column, $assignedBranchPublicIds);
                });
            }
        };

        $managerRoles = ['business_owner', 'business_admin', 'owner', 'admin', 'branch_manager', 'sales_manager'];
        $employeeScope = ! in_array($membership->role_code, $managerRoles, true);
        $leads = DB::table('leads')->where('leads.business_id', $business->id)->whereNull('leads.deleted_at')
            ->tap(fn ($q) => $scopeBranchColumn($q, 'leads.branch_id'))
            ->when($employeeScope, fn ($q) => $q->where('leads.assigned_to', $request->user()->id));
        $total = (clone $leads)->count();
        $converted = (clone $leads)->whereNotNull('converted_at')->count();
        $trend = collect(range(6, 0))->map(function (int $days) use ($leads): array {
            $date = today()->subDays($days);

            return ['date' => $date->toDateString(), 'label' => $date->format('d M'), 'count' => (clone $leads)->whereDate('created_at', $date)->count()];
        });
        $salesTrend = collect(range(6, 0))->map(function (int $days) use ($leads): array {
            $date = today()->subDays($days);

            return [
                'date' => $date->toDateString(),
                'label' => $date->format('d M'),
                'leads' => (clone $leads)->whereDate('created_at', $date)->count(),
                'won' => (clone $leads)->whereNotNull('converted_at')->whereDate('converted_at', $date)->count(),
            ];
        });
        $actions = DB::table('lead_followups')->join('leads', 'leads.id', '=', 'lead_followups.lead_id')
            ->where('lead_followups.business_id', $business->id)->tap(fn ($q) => $scopeBranchColumn($q, 'lead_followups.branch_id'))
            ->when($employeeScope, fn ($q) => $q->where('lead_followups.assigned_to', $request->user()->id))
            ->whereDate('lead_followups.scheduled_at', today())->whereIn('lead_followups.status', ['pending', 'scheduled'])
            ->orderBy('lead_followups.scheduled_at')->limit(6)->get(['leads.public_id as lead_id', 'leads.first_name', 'leads.last_name', 'leads.company_name', 'lead_followups.followup_type as type', 'lead_followups.notes', 'lead_followups.scheduled_at']);
        $leaders = $employeeScope ? collect() : DB::table('business_user')->join('users', 'users.id', '=', 'business_user.user_id')
            ->leftJoin('leads', function ($join) use ($business, $scopeBranchColumn): void {
                $join->on('leads.assigned_to', '=', 'users.id')->where('leads.business_id', '=', $business->id)->whereNull('leads.deleted_at');
                $scopeBranchColumn($join, 'leads.branch_id');
            })->where('business_user.business_id', $business->id)->where('business_user.employment_status', 'active')
            ->groupBy('users.id', 'users.public_id', 'users.name')->orderByDesc(DB::raw('SUM(CASE WHEN leads.converted_at IS NOT NULL THEN 1 ELSE 0 END)'))->limit(5)
            ->get(['users.public_id as user_id', 'users.name', DB::raw('COUNT(leads.id) as leads'), DB::raw('SUM(CASE WHEN leads.converted_at IS NOT NULL THEN 1 ELSE 0 END) as converted')])
            ->map(function ($row): object {
                $row->leads = (int) $row->leads;
                $row->converted = (int) $row->converted;
                $row->conversion_rate = $row->leads > 0 ? round($row->converted * 100 / $row->leads, 1) : 0;

                return $row;
            });
        $recentLeads = (clone $leads)->latest('last_activity_at')->limit(5)
            ->get(['public_id', 'first_name', 'last_name', 'company_name', 'ai_temperature', 'ai_score', 'last_activity_at'])
            ->map(function ($lead): object {
                $lead->ai_score = $lead->ai_score === null ? 0 : (float) $lead->ai_score;

                return $lead;
            });

        $customerScope = DB::table('customers')->where('business_id', $business->id)->whereNull('deleted_at')
            ->tap(fn ($q) => $scopeBranchColumn($q, 'primary_branch_id'));
        $conversationScope = DB::table('whatsapp_conversations')->where('business_id', $business->id)
            ->tap(fn ($q) => $scopeBranchColumn($q, 'branch_id'))
            ->when($employeeScope, fn ($q) => $q->where('assigned_to', $request->user()->id));
        $messageScope = DB::table('whatsapp_messages as dashboard_messages')
            ->join('whatsapp_conversations as dashboard_conversations', 'dashboard_conversations.id', '=', 'dashboard_messages.conversation_id')
            ->where('dashboard_messages.business_id', $business->id)
            ->tap(fn ($q) => $scopeBranchColumn($q, 'dashboard_conversations.branch_id'))
            ->when($employeeScope, fn ($q) => $q->where('dashboard_conversations.assigned_to', $request->user()->id));
        $serviceScope = DB::table('customer_services')->where('business_id', $business->id)
            ->tap(fn ($q) => $scopeBranchColumn($q, 'branch_id'))
            ->when($employeeScope, fn ($q) => $q->where('assigned_employee_id', $request->user()->id))
            ->where(fn ($q) => $q->whereNotNull('completed_at')->orWhere('status', 'completed'));

        $outboundToday = (clone $messageScope)->where('dashboard_messages.direction', 'outbound')->whereDate('dashboard_messages.created_at', today())->count();
        $aiRepliesToday = (clone $messageScope)->where('dashboard_messages.direction', 'outbound')->whereNotNull('dashboard_messages.ai_generation_id')->whereDate('dashboard_messages.created_at', today())->count();
        $humanRepliesToday = (clone $messageScope)->where('dashboard_messages.direction', 'outbound')->whereNull('dashboard_messages.ai_generation_id')->whereDate('dashboard_messages.created_at', today())->count();
        $messageTrend = collect(range(6, 0))->map(function (int $days) use ($messageScope): array {
            $date = today()->subDays($days);

            return [
                'date' => $date->toDateString(),
                'label' => $date->format('d M'),
                'inbound' => (clone $messageScope)->where('dashboard_messages.direction', 'inbound')->whereDate('dashboard_messages.created_at', $date)->count(),
                'ai_replies' => (clone $messageScope)->where('dashboard_messages.direction', 'outbound')->whereNotNull('dashboard_messages.ai_generation_id')->whereDate('dashboard_messages.created_at', $date)->count(),
                'human_replies' => (clone $messageScope)->where('dashboard_messages.direction', 'outbound')->whereNull('dashboard_messages.ai_generation_id')->whereDate('dashboard_messages.created_at', $date)->count(),
            ];
        });
        $revenueTrend = collect(range(6, 0))->map(function (int $days) use ($serviceScope): array {
            $date = today()->subDays($days);

            return [
                'date' => $date->toDateString(),
                'label' => $date->format('d M'),
                'amount_minor' => (int) (clone $serviceScope)->whereDate('completed_at', $date)->sum('amount_minor'),
            ];
        });

        $teamMembers = collect();
        if (! $employeeScope) {
            $teamMembers = DB::table('business_user as dashboard_memberships')
                ->join('users as dashboard_users', 'dashboard_users.id', '=', 'dashboard_memberships.user_id')
                ->join('roles as dashboard_roles', 'dashboard_roles.id', '=', 'dashboard_memberships.role_id')
                ->where('dashboard_memberships.business_id', $business->id)
                ->where('dashboard_memberships.employment_status', 'active')
                ->where('dashboard_users.status', 'active')
                ->whereNull('dashboard_users.deleted_at')
                ->whereNotIn('dashboard_roles.code', ['business_owner', 'owner'])
                ->when($branchId, fn ($q) => $q->whereExists(fn ($branch) => $branch->selectRaw('1')->from('branch_user as dashboard_branch_memberships')
                    ->whereColumn('dashboard_branch_memberships.business_user_id', 'dashboard_memberships.id')->where('dashboard_branch_memberships.branch_id', $branchId)))
                ->when(! $branchId && $branchScoped, fn ($q) => $q->whereExists(fn ($branch) => $branch->selectRaw('1')->from('branch_user as dashboard_branch_memberships')
                    ->whereColumn('dashboard_branch_memberships.business_user_id', 'dashboard_memberships.id')->whereIn('dashboard_branch_memberships.branch_id', $assignedBranchIds)))
                ->distinct()->get(['dashboard_users.id', 'dashboard_users.public_id', 'dashboard_users.name', 'dashboard_users.last_login_at', 'dashboard_roles.name as role_name']);
        }
        $teamIds = $teamMembers->pluck('id');
        $onlineIds = $teamIds->isEmpty() ? collect() : DB::table('user_sessions')->whereIn('user_id', $teamIds)
            ->whereNull('revoked_at')->where('last_activity_at', '>=', now()->subMinutes(15))
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))->distinct()->pluck('user_id');
        $loggedInToday = $teamMembers->filter(fn ($member) => $member->last_login_at && substr((string) $member->last_login_at, 0, 10) === today()->toDateString());
        $teamAttendance = [
            'visible' => ! $employeeScope,
            'total' => $teamMembers->count(),
            'logged_in_today' => $loggedInToday->count(),
            'not_logged_in_today' => max(0, $teamMembers->count() - $loggedInToday->count()),
            'online_now' => $onlineIds->count(),
            'members' => $teamMembers->sortByDesc('last_login_at')->take(6)->map(fn ($member) => [
                'id' => $member->public_id,
                'name' => $member->name,
                'role' => $member->role_name,
                'logged_in_today' => $member->last_login_at && substr((string) $member->last_login_at, 0, 10) === today()->toDateString(),
                'online_now' => $onlineIds->contains($member->id),
                'last_login_at' => $member->last_login_at,
            ])->values(),
        ];

        $scheduledScope = DB::table('scheduled_jobs')->where('business_id', $business->id)->where('job_type', 'ai_image_generation')
            ->tap(fn ($q) => $scopeJsonBranchPublicId($q, 'payload->branch_id'))
            ->when($employeeScope, fn ($q) => $q->where('payload->requested_by', $request->user()->id));
        $scheduledImages = (clone $scheduledScope)->orderByDesc('id')->limit(6)->get()
            ->map(function ($job): array {
                $payload = json_decode((string) $job->payload, true) ?: [];

                return [
                    'id' => (string) $job->id,
                    'status' => $job->status,
                    'scheduled_at' => $job->scheduled_at,
                    'started_at' => $job->started_at,
                    'completed_at' => $job->completed_at,
                    'created_at' => $job->created_at,
                    'prompt' => $payload['prompt'] ?? null,
                    'result_asset_id' => $job->reference_id,
                ];
            });

        $leadSources = (clone $leads)->leftJoin('lead_sources as dashboard_sources', 'dashboard_sources.id', '=', 'leads.source_id')
            ->selectRaw("COALESCE(dashboard_sources.name, 'Unknown') as label, COUNT(*) as total")
            ->groupBy('dashboard_sources.name')->orderByDesc('total')->limit(6)->get();
        $leadStatuses = (clone $leads)->leftJoin('lead_statuses as dashboard_statuses', 'dashboard_statuses.id', '=', 'leads.status_id')
            ->selectRaw("COALESCE(dashboard_statuses.name, 'Unspecified') as label, COUNT(*) as total")
            ->groupBy('dashboard_statuses.name')->orderByDesc('total')->limit(8)->get();

        return ApiResponse::success([
            'scope' => [
                'business_id' => $business->public_id,
                'branch_id' => $branchPublicId ?: null,
                'role' => $membership->role_code,
                'employee_scope' => $employeeScope,
                'branch_limited' => $branchScoped,
                'assigned_branch_ids' => $assignedBranchPublicIds->values(),
            ],
            'metrics' => ['total_leads' => $total, 'hot_leads' => (clone $leads)->where('ai_temperature', 'hot')->count(), 'converted_leads' => $converted, 'conversion_rate' => $total > 0 ? round($converted * 100 / $total, 1) : 0, 'ai_chats' => (clone $conversationScope)->count(), 'unassigned' => (clone $leads)->whereNull('assigned_to')->count(), 'followups_due' => (clone $leads)->whereNotNull('next_followup_at')->where('next_followup_at', '<=', now())->count(), 'total_customers' => (clone $customerScope)->count(), 'new_customers_today' => (clone $customerScope)->whereDate('created_at', today())->count(), 'ai_replies_today' => $aiRepliesToday, 'revenue_minor' => (int) (clone $serviceScope)->sum('amount_minor')],
            'pipeline' => ['hot' => (clone $leads)->where('ai_temperature', 'hot')->count(), 'warm' => (clone $leads)->where('ai_temperature', 'warm')->count(), 'cold' => (clone $leads)->where('ai_temperature', 'cold')->count(), 'unscored' => (clone $leads)->whereNull('ai_temperature')->count()],
            'sales_analytics' => ['total_won' => $converted, 'conversion_rate' => $total > 0 ? round($converted * 100 / $total, 1) : 0, 'trend' => $salesTrend],
            'whatsapp_analytics' => ['total_conversations' => (clone $conversationScope)->count(), 'open_conversations' => (clone $conversationScope)->whereNotIn('status', ['resolved', 'closed'])->count(), 'inbound_today' => (clone $messageScope)->where('dashboard_messages.direction', 'inbound')->whereDate('dashboard_messages.created_at', today())->count(), 'outbound_today' => $outboundToday, 'ai_replies_today' => $aiRepliesToday, 'human_replies_today' => $humanRepliesToday, 'ai_reply_share' => $outboundToday > 0 ? round($aiRepliesToday * 100 / $outboundToday, 1) : 0, 'trend' => $messageTrend],
            'revenue' => ['currency' => $business->currency_code ?: 'INR', 'total_minor' => (int) (clone $serviceScope)->sum('amount_minor'), 'today_minor' => (int) (clone $serviceScope)->whereDate('completed_at', today())->sum('amount_minor'), 'last_7_days_minor' => (int) (clone $serviceScope)->where('completed_at', '>=', today()->subDays(6))->sum('amount_minor'), 'trend' => $revenueTrend],
            'team_attendance' => $teamAttendance,
            'generation_summary' => ['total' => (clone $scheduledScope)->count(), 'upcoming' => (clone $scheduledScope)->whereIn('status', ['pending', 'scheduled', 'queued'])->count(), 'processing' => (clone $scheduledScope)->where('status', 'processing')->count(), 'completed_today' => (clone $scheduledScope)->where('status', 'completed')->whereDate('completed_at', today())->count(), 'failed_today' => (clone $scheduledScope)->where('status', 'failed')->whereDate('completed_at', today())->count()],
            'scheduled_images' => $scheduledImages,
            'lead_sources' => $leadSources,
            'lead_statuses' => $leadStatuses,
            'lead_trend' => $trend, 'today_actions' => $actions, 'top_employees' => $leaders,
            'recent_leads' => $recentLeads,
        ], 'Dashboard loaded');
    }
}
