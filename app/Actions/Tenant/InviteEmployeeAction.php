<?php

namespace App\Actions\Tenant;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InviteEmployeeAction
{
    public function execute(int $businessId, int $actorId, array $data): object
    {
        $email = Str::lower(trim($data['email']));
        $role = DB::table('roles')->where('id', $data['role_id'])->where('is_active', true)->where(fn ($q) => $q->whereNull('business_id')->orWhere('business_id', $businessId))->first();
        abort_unless($role, 422, 'Invalid role.');
        app(\App\Services\Auth\RbacService::class)->assertAssignableRole($role, $businessId, $actorId);
        $branchIds = DB::table('branches')->where('business_id', $businessId)->whereIn('id', $data['branch_ids'] ?? [])->pluck('id');
        abort_if($branchIds->count() !== count($data['branch_ids'] ?? []), 422, 'Invalid branch selection.');
        $existing = DB::table('users')->whereRaw('LOWER(email)=?', [$email])->whereNull('deleted_at')->first();
        if ($existing && DB::table('business_user')->where(['business_id' => $businessId, 'user_id' => $existing->id])->where('employment_status', 'active')->exists()) {
            throw ValidationException::withMessages(['email' => 'This user is already an active member.']);
        }
        // Monthly Bundle: users (owner included) are counted for the whole account; open invitations count too.
        app(\App\Services\Billing\AccountLimits::class)->assertCanAdd($businessId, 'users', 1, 'email');
        $token = Str::random(64);
        $id = DB::transaction(function () use ($businessId, $actorId, $data, $email, $token, $branchIds) {
            $old = DB::table('employee_invitations')->where('business_id', $businessId)->whereRaw('LOWER(email)=?', [$email])->whereIn('status', ['pending', 'failed'])->whereNull('accepted_at')->lockForUpdate()->latest('id')->first();
            $values = ['name' => $data['name'], 'designation' => $data['designation'] ?? null, 'email' => $email, 'mobile' => $data['mobile'] ?? null, 'role_id' => $data['role_id'], 'invitation_token_hash' => hash('sha256', $token), 'invited_by' => $actorId, 'expires_at' => now()->addDays(7), 'accepted_at' => null, 'status' => 'pending', 'updated_at' => now()];
            if ($old) {
                DB::table('employee_invitations')->where('id', $old->id)->update($values);
                $id = $old->id;
            } else {
                $id = DB::table('employee_invitations')->insertGetId($values + ['public_id' => (string) Str::ulid(), 'business_id' => $businessId, 'created_at' => now()]);
            }DB::table('employee_invitation_branch')->where('employee_invitation_id', $id)->delete();
            foreach ($branchIds as $branchId) {
                DB::table('employee_invitation_branch')->insert(['employee_invitation_id' => $id, 'branch_id' => $branchId]);
            }

            return $id;
        });
        $business = DB::table('businesses')->where('id', $businessId)->first();
        try {
            Mail::send('emails.employee-invitation', ['business' => $business, 'role' => $role, 'invitee' => $data, 'acceptUrl' => route('employee-invitations.show', $token), 'existingAccount' => (bool) $existing], fn ($m) => $m->to($email)->subject("You're invited to join {$business->name} on Dhanode"));
        } catch (\Throwable $e) {
            report($e);
            DB::table('employee_invitations')->where('id', $id)->update(['status' => 'failed', 'updated_at' => now()]);
        }

        return DB::table('employee_invitations')->where('id', $id)->first();
    }
}
