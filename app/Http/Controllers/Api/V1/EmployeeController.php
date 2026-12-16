<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Api\ApiEndpointService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class EmployeeController extends Controller
{
    public function getBusinessesEmployees(Request $request): Response
    {
        $business = $request->attributes->get('business');
        $query = DB::table('business_user')
            ->join('users', 'users.id', '=', 'business_user.user_id')
            ->leftJoin('roles', 'roles.id', '=', 'business_user.role_id')
            ->leftJoin('employee_profiles', function ($join) use ($business): void {
                $join->on('employee_profiles.user_id', '=', 'users.id')
                    ->where('employee_profiles.business_id', '=', $business->id)
                    ->whereNull('employee_profiles.deleted_at');
            })
            ->where('business_user.business_id', $business->id)
            ->where('business_user.employment_status', 'active')
            ->whereNull('users.deleted_at');

        if ($search = trim((string) $request->query('search'))) {
            $query->where(function ($q) use ($search): void {
                $q->where('users.name', 'like', "%{$search}%")
                    ->orWhere('users.email', 'like', "%{$search}%")
                    ->orWhere('users.mobile', 'like', "%{$search}%")
                    ->orWhere('roles.name', 'like', "%{$search}%");
            });
        }
        if ($request->filled('role_id')) {
            $query->where('roles.id', (int) $request->query('role_id'));
        }
        if ($request->filled('status')) {
            $query->where('employee_profiles.availability_status', $request->query('status'));
        }
        if ($request->filled('branch_id')) {
            $branchId = DB::table('branches')->where('business_id', $business->id)
                ->where('public_id', $request->query('branch_id'))->whereNull('deleted_at')->value('id');
            abort_unless($branchId, 422, 'Selected branch is invalid.');
            $query->whereExists(function ($q) use ($branchId): void {
                $q->selectRaw('1')->from('branch_user')
                    ->whereColumn('branch_user.user_id', 'users.id')
                    ->where('branch_user.branch_id', $branchId);
            });
        }

        $employees = $query->select([
            'users.public_id', 'users.name', 'users.email', 'users.mobile', 'users.avatar_path',
            'roles.id as role_id', 'roles.name as role_name', 'roles.code as role_code',
            'business_user.is_primary', 'business_user.joined_at',
            'employee_profiles.employee_code', 'employee_profiles.designation',
            'employee_profiles.availability_status', 'employee_profiles.performance_score',
            'employee_profiles.average_rating', 'employee_profiles.total_assigned_leads',
            'employee_profiles.total_converted_leads',
        ])->orderBy('users.name')->get()->map(function ($row) use ($business): array {
            $branches = DB::table('branch_user')->join('branches', 'branches.id', '=', 'branch_user.branch_id')
                ->where('branch_user.user_id', DB::table('users')->where('public_id', $row->public_id)->value('id'))
                ->where('branches.business_id', $business->id)->whereNull('branches.deleted_at')
                ->get(['branches.public_id', 'branches.name', 'branch_user.is_primary']);
            $data = (array) $row;
            $data['branches'] = $branches;

            return $data;
        })->values();

        $invitations = DB::table('employee_invitations')
            ->leftJoin('roles', 'roles.id', '=', 'employee_invitations.role_id')
            ->where('employee_invitations.business_id', $business->id)
            ->whereIn('employee_invitations.status', ['pending', 'failed'])
            ->whereNull('employee_invitations.accepted_at');

        if ($search = trim((string) $request->query('search'))) {
            $invitations->where(function ($q) use ($search): void {
                $q->where('employee_invitations.name', 'like', "%{$search}%")
                    ->orWhere('employee_invitations.email', 'like', "%{$search}%")
                    ->orWhere('employee_invitations.mobile', 'like', "%{$search}%")
                    ->orWhere('roles.name', 'like', "%{$search}%");
            });
        }
        if ($request->filled('role_id')) {
            $invitations->where('roles.id', (int) $request->query('role_id'));
        }
        if ($request->filled('branch_id')) {
            $branchId = DB::table('branches')->where('business_id', $business->id)
                ->where('public_id', $request->query('branch_id'))->whereNull('deleted_at')->value('id');
            abort_unless($branchId, 422, 'Selected branch is invalid.');
            $invitations->whereExists(function ($q) use ($branchId): void {
                $q->selectRaw('1')->from('employee_invitation_branch')
                    ->whereColumn('employee_invitation_branch.employee_invitation_id', 'employee_invitations.id')
                    ->where('employee_invitation_branch.branch_id', $branchId);
            });
        }

        $pending = $invitations->select([
            'employee_invitations.id', 'employee_invitations.public_id',
            'employee_invitations.name', 'employee_invitations.email',
            'employee_invitations.mobile', 'employee_invitations.designation',
            'employee_invitations.status as invitation_status',
            'employee_invitations.expires_at', 'employee_invitations.created_at',
            'roles.id as role_id', 'roles.name as role_name', 'roles.code as role_code',
        ])->latest('employee_invitations.created_at')->get()->map(function ($row) use ($business): array {
            $branches = DB::table('employee_invitation_branch')
                ->join('branches', 'branches.id', '=', 'employee_invitation_branch.branch_id')
                ->where('employee_invitation_branch.employee_invitation_id', $row->id)
                ->where('branches.business_id', $business->id)->whereNull('branches.deleted_at')
                ->get(['branches.public_id', 'branches.name']);
            $data = (array) $row;
            unset($data['id']);
            $data['name'] = $data['name'] ?: $data['email'];
            $data['branches'] = $branches;
            $data['record_type'] = 'invitation';
            $data['availability_status'] = $row->expires_at && now()->greaterThan($row->expires_at) ? 'expired' : 'invited';

            return $data;
        });

        $members = $employees->concat($pending)->values();

        return ApiResponse::success($members, 'Employees and invitations loaded', 200, [
            'total' => $members->count(),
            'active_total' => $employees->count(),
            'invited_total' => $pending->count(),
        ]);
    }

    public function createBusinessesEmployeesInvite(Request $request): Response
    {
        $business = $request->attributes->get('business');
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:30', 'regex:/^[\\pL\\s.\'-]+$/u'],
            'email' => ['required', 'email:rfc', 'max:40'],
            'mobile' => ['nullable', 'digits:10'],
            'designation' => ['nullable', 'string', 'max:20', 'regex:/^[\\pL\\s.&\'\\/-]+$/u'],
            'role_id' => ['required', 'integer'],
            'branch_public_ids' => ['nullable', 'array'],
            'branch_public_ids.*' => ['string', 'distinct'],
            'branch_access_scope' => ['nullable', 'in:business,selected'],
        ]);
        $data['email'] = Str::lower(trim($data['email']));
        $data['mobile'] = ! empty($data['mobile'])
            ? preg_replace('/\D+/', '', $data['mobile'])
            : null;

        $role = DB::table('roles')
            ->where('id', $data['role_id'])
            ->where('is_active', true)
            ->where(function ($query) use ($business): void {
                $query->whereNull('business_id')->orWhere('business_id', $business->id);
            })
            ->first();
        abort_unless($role, 422, 'Selected role is invalid for this business.');
        app(\App\Services\Auth\RbacService::class)->assertAssignableRole($role, (int) $business->id, (int) $request->user()->id);
        $alreadyMember = DB::table('business_user')->join('users', 'users.id', '=', 'business_user.user_id')->where('business_user.business_id', $business->id)
            ->where('business_user.employment_status', 'active')->whereRaw('LOWER(users.email) = ?', [$data['email']])->exists();
        if (! $alreadyMember) {
            // Monthly Bundle: users (owner included) are counted for the whole account; open invitations count too.
            app(\App\Services\Billing\AccountLimits::class)->assertCanAdd((int) $business->id, 'users', 1, 'email');
        }

        $branchAccessScope = $data['branch_access_scope'] ?? 'selected';
        $requestedBranches = $branchAccessScope === 'business'
            ? DB::table('branches')
                ->where('business_id', $business->id)
                ->whereNull('deleted_at')
                ->pluck('public_id')
                ->all()
            : ($data['branch_public_ids'] ?? []);
        abort_if(
            $branchAccessScope === 'selected' && $requestedBranches === [],
            422,
            'Select at least one branch or choose whole business access.'
        );
        $branchIds = DB::table('branches')
            ->where('business_id', $business->id)
            ->whereNull('deleted_at')
            ->whereIn('public_id', $requestedBranches)
            ->pluck('id');
        abort_if($branchIds->count() !== count($requestedBranches), 422, 'One or more selected branches are invalid.');

        $existingUser = DB::table('users')
            ->whereRaw('LOWER(email) = ?', [$data['email']])
            ->whereNull('deleted_at')
            ->first();
        if ($existingUser && DB::table('business_user')
            ->where('business_id', $business->id)
            ->where('user_id', $existingUser->id)
            ->where('employment_status', 'active')
            ->exists()) {
            abort(409, 'This user is already an active member of the business.');
        }
        if ($data['mobile']) {
            $mobileOwner = DB::table('users')
                ->where('mobile_country_code', '+91')
                ->where('mobile', $data['mobile'])
                ->whereNull('deleted_at')
                ->first();
            abort_if(
                $mobileOwner && (! $existingUser || (int) $mobileOwner->id !== (int) $existingUser->id),
                422,
                'This mobile number belongs to another account.'
            );
        }

        $token = Str::random(64);
        $publicId = (string) Str::ulid();
        $invitationId = DB::transaction(function () use (
            $request,
            $business,
            $data,
            $branchIds,
            $token,
            $publicId
        ): int {
            $invitation = DB::table('employee_invitations')
                ->where('business_id', $business->id)
                ->whereRaw('LOWER(email) = ?', [$data['email']])
                ->whereIn('status', ['pending', 'failed'])
                ->whereNull('accepted_at')
                ->lockForUpdate()
                ->latest('id')
                ->first();

            $values = [
                'name' => $data['name'] ?? null,
                'designation' => $data['designation'] ?? null,
                'email' => $data['email'],
                'mobile' => $data['mobile'],
                'role_id' => $data['role_id'],
                'invitation_token_hash' => hash('sha256', $token),
                'invited_by' => $request->user()->id,
                'expires_at' => now()->addDays(7),
                'accepted_at' => null,
                'status' => 'pending',
                'updated_at' => now(),
            ];

            if ($invitation) {
                DB::table('employee_invitations')->where('id', $invitation->id)->update($values);
                $invitationId = $invitation->id;
            } else {
                $invitationId = DB::table('employee_invitations')->insertGetId(array_merge($values, [
                    'public_id' => $publicId,
                    'business_id' => $business->id,
                    'created_at' => now(),
                ]));
            }

            DB::table('employee_invitation_branch')
                ->where('employee_invitation_id', $invitationId)
                ->delete();
            foreach ($branchIds as $branchId) {
                DB::table('employee_invitation_branch')->insert([
                    'employee_invitation_id' => $invitationId,
                    'branch_id' => $branchId,
                ]);
            }

            return $invitationId;
        });

        $invitation = DB::table('employee_invitations')->where('id', $invitationId)->first();
        $acceptUrl = route('employee-invitations.show', ['token' => $token]);
        $delivery = 'sent';
        try {
            Mail::send(
                'emails.employee-invitation',
                [
                    'business' => $business,
                    'role' => $role,
                    'invitee' => $data,
                    'acceptUrl' => $acceptUrl,
                    'existingAccount' => (bool) $existingUser,
                ],
                function ($message) use ($data, $business): void {
                    $message->to($data['email'])
                        ->subject("You're invited to join {$business->name} on Dhanode");
                }
            );
        } catch (\Throwable $error) {
            report($error);
            $delivery = 'failed';
            DB::table('employee_invitations')->where('id', $invitationId)->update([
                'status' => 'failed',
                'updated_at' => now(),
            ]);
        }

        return ApiResponse::success([
            'invitation_id' => $invitation->public_id,
            'status' => $delivery === 'sent' ? 'pending' : 'failed',
            'delivery_status' => $delivery,
            'branch_access_scope' => $branchAccessScope,
            'expires_at' => $invitation->expires_at,
        ], $delivery === 'sent'
            ? 'Invitation email sent. Access will activate after acceptance.'
            : 'Invitation created, but email delivery failed. Retry Add Member to resend.', 201);
    }

    public function createEmployeeInvitationsAccept(Request $request): Response
    {
        return app(ApiEndpointService::class)->execute($request, 46);
    }

    public function getBusinessesEmployees2(Request $request): Response
    {
        return app(ApiEndpointService::class)->execute($request, 47);
    }

    public function updateBusinessesEmployees(Request $request): Response
    {
        return app(ApiEndpointService::class)->execute($request, 48);
    }

    public function deleteBusinessesEmployees(Request $request): Response
    {
        return app(ApiEndpointService::class)->execute($request, 49);
    }
}
