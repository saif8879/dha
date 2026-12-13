<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class EmployeeInvitationController extends Controller
{
    private function findInvitation(string $token): ?object
    {
        return DB::table('employee_invitations')
            ->join('businesses', 'businesses.id', '=', 'employee_invitations.business_id')
            ->join('roles', 'roles.id', '=', 'employee_invitations.role_id')
            ->where('invitation_token_hash', hash('sha256', $token))
            ->select(
                'employee_invitations.*',
                'businesses.name as business_name',
                'roles.name as role_name',
                'roles.code as role_code'
            )
            ->first();
    }

    private function isUsable(object $row): bool
    {
        return in_array($row->status, ['pending', 'failed'], true)
            && ! $row->accepted_at
            && $row->expires_at
            && now()->lt($row->expires_at);
    }
    private function statusView(string $title, string $message, string $tone = 'success')
    {
        return response()->view('employee-invitations.success', compact('title', 'message', 'tone'));
    }

    public function show(string $token)
    {
        $invitation = $this->findInvitation($token);

        if (! $invitation) {
            return $this->statusView(
                'Invitation link unavailable',
                'This invitation link is invalid. Please ask the business admin to resend the invitation.',
                'warning'
            );
        }

        if ($invitation->accepted_at || $invitation->status === 'accepted') {
            return $this->statusView(
                'Invitation already accepted',
                'Your account and assigned business access are already active. You can sign in using your email or registered mobile OTP.',
                'success'
            );
        }

        if (! $invitation->expires_at || now()->greaterThanOrEqualTo($invitation->expires_at)) {
            return $this->statusView(
                'Invitation expired',
                'This invitation link has expired. Please ask the business admin to resend the invitation.',
                'warning'
            );
        }

        if (! in_array($invitation->status, ['pending', 'failed'], true)) {
            return $this->statusView(
                'Invitation unavailable',
                'This invitation is no longer available. Please contact the business admin for help.',
                'warning'
            );
        }

        $existingUser = DB::table('users')
            ->whereRaw('LOWER(email) = ?', [Str::lower($invitation->email)])
            ->whereNull('deleted_at')
            ->first();

        return view('employee-invitations.accept', compact('invitation', 'token', 'existingUser'));
    }

    public function accept(Request $request, string $token)
    {
        $invitation = $this->findInvitation($token);

        if (! $invitation) {
            return $this->statusView(
                'Invitation link unavailable',
                'This invitation link is invalid. Please ask the business admin to resend the invitation.',
                'warning'
            );
        }

        if ($invitation->accepted_at || $invitation->status === 'accepted') {
            return redirect()->route('employee-invitations.success')->with([
                'title' => 'Invitation already accepted',
                'message' => 'Your account and assigned business access are already active. You can sign in using your email or registered mobile OTP.',
                'tone' => 'success',
            ]);
        }

        if (! $this->isUsable($invitation)) {
            return $this->statusView(
                'Invitation expired',
                'This invitation is no longer available. Please ask the business admin to resend the invitation.',
                'warning'
            );
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'mobile' => ['required', 'digits_between:8,15'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);
        $data['mobile'] = preg_replace('/\D+/', '', $data['mobile']);

        DB::transaction(function () use ($invitation, $data): void {
            $locked = DB::table('employee_invitations')
                ->where('id', $invitation->id)
                ->lockForUpdate()
                ->first();

            if (! $locked || $locked->accepted_at || ! in_array($locked->status, ['pending', 'failed'], true)) {
                return;
            }

            $emailUser = DB::table('users')
                ->whereRaw('LOWER(email) = ?', [Str::lower($locked->email)])
                ->whereNull('deleted_at')
                ->first();
            $mobileUser = DB::table('users')
                ->where('mobile_country_code', '+91')
                ->where('mobile', $data['mobile'])
                ->whereNull('deleted_at')
                ->first();

            if ($emailUser && $mobileUser && (int) $emailUser->id !== (int) $mobileUser->id) {
                throw ValidationException::withMessages([
                    'mobile' => 'This mobile number belongs to another account.',
                ]);
            }

            $user = $emailUser ?: $mobileUser;
            if ($user && ! in_array($user->status, ['active', 'pending'], true)) {
                throw ValidationException::withMessages([
                    'email' => 'This account is currently unavailable. Contact support.',
                ]);
            }
            if ($emailUser && $emailUser->mobile && $emailUser->mobile !== $data['mobile']) {
                throw ValidationException::withMessages([
                    'mobile' => 'Use the mobile number already registered with this email.',
                ]);
            }
            if (! $user && empty($data['password'])) {
                throw ValidationException::withMessages([
                    'password' => 'Create a password to activate your new account.',
                ]);
            }

            if (! $user) {
                $userId = DB::table('users')->insertGetId([
                    'public_id' => (string) Str::ulid(),
                    'name' => $data['name'],
                    'email' => Str::lower($locked->email),
                    'mobile_country_code' => '+91',
                    'mobile' => $data['mobile'],
                    'password' => Hash::make($data['password']),
                    'email_verified_at' => now(),
                    'timezone' => 'Asia/Kolkata',
                    'platform_role' => 'user',
                    'status' => 'active',
                    'onboarding_completed_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $user = DB::table('users')->where('id', $userId)->first();
            } else {
                $updates = [
                    'name' => $user->name ?: $data['name'],
                    'email_verified_at' => $user->email_verified_at ?: now(),
                    'status' => 'active',
                    'onboarding_completed_at' => $user->onboarding_completed_at ?: now(),
                    'updated_at' => now(),
                ];
                if (! $user->email) {
                    $updates['email'] = Str::lower($locked->email);
                }
                if (! $user->mobile) {
                    $updates['mobile_country_code'] = '+91';
                    $updates['mobile'] = $data['mobile'];
                }
                DB::table('users')->where('id', $user->id)->update($updates);
                $user = DB::table('users')->where('id', $user->id)->first();
            }

            $membership = DB::table('business_user')
                ->where('business_id', $locked->business_id)
                ->where('user_id', $user->id)
                ->first();
            $membershipData = [
                'role_id' => $locked->role_id,
                'employment_status' => 'active',
                'joined_at' => $membership?->joined_at ?: now(),
                'is_primary' => (bool) ($membership?->is_primary ?? false),
                'created_by' => $membership?->created_by ?: $locked->invited_by,
                'updated_at' => now(),
            ];
            if ($membership) {
                DB::table('business_user')->where('id', $membership->id)->update($membershipData);
                $businessUserId = $membership->id;
            } else {
                $businessUserId = DB::table('business_user')->insertGetId(array_merge($membershipData, [
                    'business_id' => $locked->business_id,
                    'user_id' => $user->id,
                    'created_at' => now(),
                ]));
            }

            $profile = DB::table('employee_profiles')
                ->where('business_id', $locked->business_id)
                ->where('user_id', $user->id)
                ->first();
            DB::table('employee_profiles')->updateOrInsert(
                ['business_id' => $locked->business_id, 'user_id' => $user->id],
                [
                    'employee_code' => $profile?->employee_code ?: 'EMP'.str_pad((string) $user->id, 5, '0', STR_PAD_LEFT),
                    'designation' => $locked->designation ?: $invitation->role_name,
                    'joining_date' => today(),
                    'employment_type' => 'full_time',
                    'availability_status' => 'offline',
                    'status' => 'active',
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );

            DB::table('branch_user')->where('business_user_id', $businessUserId)->delete();
            $branchIds = DB::table('employee_invitation_branch')
                ->where('employee_invitation_id', $locked->id)
                ->pluck('branch_id');
            foreach ($branchIds as $index => $branchId) {
                DB::table('branch_user')->insert([
                    'branch_id' => $branchId,
                    'user_id' => $user->id,
                    'business_user_id' => $businessUserId,
                    'is_primary' => $index === 0,
                    'assigned_at' => now(),
                    'created_by' => $locked->invited_by,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('employee_invitations')->where('id', $locked->id)->update([
                'mobile' => $user->mobile,
                'accepted_at' => now(),
                'status' => 'accepted',
                'updated_at' => now(),
            ]);
        });

        return redirect()->route('employee-invitations.success')->with([
            'title' => 'Invitation Accepted',
            'message' => 'Your account and assigned business access are active. You can now sign in using your email or registered mobile OTP.',
            'tone' => 'success',
        ]);
    }
}
