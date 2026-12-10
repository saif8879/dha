<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Api\ApiEndpointService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class LeadAssignmentController extends Controller
{
    public function __construct(private readonly ApiEndpointService $endpoints) {}

    public function createBusinessesLeadsAssign(Request $request): Response
    {
        [$business, $lead] = $this->lead($request);
        $data = $request->validate(['assigned_to' => ['nullable', 'string'], 'assigned_to_id' => ['nullable', 'string'], 'user_id' => ['nullable', 'string'], 'reason' => ['nullable', 'string', 'max:1000']]);
        $publicId = $data['assigned_to'] ?? $data['assigned_to_id'] ?? $data['user_id'] ?? null;
        abort_unless($publicId, 422, 'Please select an employee.');
        $employee = $this->employees($business->id, $lead->branch_id)->where('users.public_id', $publicId)->first();
        abort_unless($employee, 422, 'Selected employee is not active or is unavailable for this lead branch.');

        DB::transaction(function () use ($request, $business, $lead, $employee, $data): void {
            DB::table('lead_assignments')->where('lead_id', $lead->id)->whereNull('unassigned_at')->update(['unassigned_at' => now(), 'updated_at' => now()]);
            DB::table('lead_assignments')->insert(['business_id' => $business->id, 'branch_id' => $lead->branch_id, 'lead_id' => $lead->id,
                'assigned_from' => $lead->assigned_to, 'assigned_to' => $employee->id, 'assignment_type' => 'manual',
                'reason' => $data['reason'] ?? null, 'assigned_by' => $request->user()->id, 'assigned_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
            DB::table('leads')->where('id', $lead->id)->update(['assigned_to' => $employee->id, 'last_activity_at' => now(), 'updated_at' => now()]);
            DB::table('lead_activities')->insert(['public_id' => (string) Str::ulid(), 'business_id' => $business->id,
                'branch_id' => $lead->branch_id, 'lead_id' => $lead->id, 'actor_user_id' => $request->user()->id,
                'activity_type' => 'lead_assigned', 'subject' => 'Lead assigned', 'description' => 'Assigned to '.$employee->name,
                'new_values' => json_encode(['assigned_to' => $employee->public_id, 'name' => $employee->name]),
                'activity_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        });
        app(\App\Services\Crm\LeadNotificationService::class)->changed($lead->id, $lead);
        return ApiResponse::success(['lead_id' => $lead->public_id, 'assigned_to' => $this->employee($employee)], 'Lead assigned successfully');
    }

    public function getBusinessesLeadsEligibleEmployees(Request $request): Response
    {
        [$business, $lead] = $this->lead($request);
        $rows = $this->employees($business->id, $lead->branch_id)->orderBy('users.name')->get();
        return ApiResponse::success($rows->map(fn ($row) => $this->employee($row))->values(), 'Eligible employees loaded');
    }

    public function createBusinessesLeadsAutoAssign(Request $request): Response { return $this->endpoints->execute($request, 76); }
    public function createBusinessesLeadsStatus(Request $request): Response
    {
        [$business, $lead] = $this->lead($request);
        $currentStatus = DB::table('lead_statuses')->where('id', $lead->status_id)->first();
        abort_if($currentStatus && ((bool) $currentStatus->is_final || in_array($currentStatus->category, ['won', 'lost'], true)), 422, 'This lead is closed and its status cannot be changed.');
        $data = $request->validate([
            'status' => ['required', 'string', 'max:60'],
            'reason' => ['nullable', 'string', 'max:2000'],
        ]);
        $code = Str::slug($data['status'], '_');
        $requestedCode = $code;
        $status = DB::table('lead_statuses')
            ->where(fn ($query) => $query->where('business_id', $business->id)->orWhereNull('business_id'))
            ->where('code', $code)->orderByDesc('business_id')->first();
        if (! $status && $requestedCode === 'rejected') {
            $code = 'lost';
            $status = DB::table('lead_statuses')->where(fn ($query) => $query->where('business_id', $business->id)->orWhereNull('business_id'))
                ->where('code', $code)->orderByDesc('business_id')->first();
        }
        abort_unless($status, 422, 'Selected lead status is unavailable.');
        $stage = DB::table('lead_pipeline_stages')->where('pipeline_id', $lead->pipeline_id)
            ->where(function ($query) use ($status, $code): void {
                $query->where('lead_status_id', $status->id)->orWhere('code', $code);
                if ($code === 'not_interested') $query->orWhere('is_lost', true);
            })->orderBy('sort_order')->first();
        DB::transaction(function () use ($request, $business, $lead, $status, $stage, $data, $code): void {
            $isWon = $status->category === 'won';
            $isLost = $status->category === 'lost';
            DB::table('leads')->where('id', $lead->id)->update([
                'status_id' => $status->id,
                'stage_id' => $stage?->id ?: $lead->stage_id,
                'converted_at' => $isWon ? now() : null,
                'lost_at' => $isLost ? now() : null,
                'last_activity_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('lead_activities')->insert([
                'public_id' => (string) Str::ulid(), 'business_id' => $business->id,
                'branch_id' => $lead->branch_id, 'lead_id' => $lead->id,
                'actor_user_id' => $request->user()->id, 'activity_type' => 'status_changed',
                'subject' => 'Lead status changed to '.$status->name,
                'description' => $data['reason'] ?? 'Status updated from lead details.',
                'old_values' => json_encode(['status_id' => $lead->status_id]),
                'new_values' => json_encode(['status_id' => $status->id, 'code' => $code]),
                'activity_at' => now(), 'created_at' => now(), 'updated_at' => now(),
            ]);
        });
        app(\App\Services\Crm\LeadNotificationService::class)->changed($lead->id, $lead);
        return ApiResponse::success(['lead_id' => $lead->public_id, 'status' => $code, 'status_name' => $status->name], 'Lead status updated');
    }

    private function lead(Request $request): array
    {
        $business = $request->attributes->get('business');
        $lead = DB::table('leads')->where('business_id', $business->id)->where('public_id', $request->route('lead'))->whereNull('deleted_at')->first();
        abort_unless($lead, 404, 'Lead not found.');
        return [$business, $lead];
    }

    private function employees(int $businessId, ?int $branchId)
    {
        return DB::table('business_user')->join('users', 'users.id', '=', 'business_user.user_id')
            ->join('roles', 'roles.id', '=', 'business_user.role_id')->leftJoin('employee_profiles', function ($join) use ($businessId) {
                $join->on('employee_profiles.user_id', '=', 'users.id')->where('employee_profiles.business_id', '=', $businessId);
            })->where('business_user.business_id', $businessId)->where('business_user.employment_status', 'active')->where('users.status', 'active')
            ->when($branchId, fn ($q) => $q->where(fn ($scope) => $scope
                ->whereExists(fn ($b) => $b->selectRaw('1')->from('branch_user')->whereColumn('branch_user.user_id', 'users.id')->where('branch_user.branch_id', $branchId))
                ->orWhereNotExists(fn ($b) => $b->selectRaw('1')->from('branch_user')->whereColumn('branch_user.user_id', 'users.id'))))
            ->select(['users.id', 'users.public_id', 'users.name', 'users.email', 'users.mobile', 'roles.name as role_name', 'employee_profiles.designation'])
            ->selectSub(fn ($q) => $q->from('leads')->selectRaw('count(*)')->whereColumn('leads.assigned_to', 'users.id')->whereNull('leads.deleted_at')->whereNull('leads.converted_at')->whereNull('leads.lost_at'), 'active_leads')
            ->selectSub(fn ($q) => $q->from('lead_assignments')->selectRaw('count(*)')->whereColumn('lead_assignments.assigned_to', 'users.id')->whereNotNull('lead_assignments.unassigned_at'), 'completed_assignments');
    }

    private function employee(object $row): array
    {
        $active = (int) $row->active_leads; $completed = (int) $row->completed_assignments;
        return ['id' => $row->public_id, 'name' => $row->name, 'email' => $row->email, 'mobile' => $row->mobile,
            'role' => $row->role_name, 'designation' => $row->designation ?: $row->role_name, 'active_leads' => $active,
            'completed_assignments' => $completed, 'availability' => $active < 10 ? 'available' : 'busy',
            'match_score' => max(55, min(98, 95 - ($active * 4) + min(10, $completed)))];
    }
}
