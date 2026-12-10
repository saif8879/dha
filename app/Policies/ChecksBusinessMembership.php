<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Support\Facades\DB;

trait ChecksBusinessMembership
{
    private function isBusinessMember(User $user, int $businessId): bool
    {
        return DB::table('business_user')
            ->where('business_id', $businessId)
            ->where('user_id', $user->id)
            ->where('employment_status', 'active')
            ->exists();
    }

    private function isBusinessOwner(User $user, int $businessId): bool
    {
        return DB::table('businesses')
            ->where('id', $businessId)
            ->where('owner_user_id', $user->id)
            ->whereNull('deleted_at')
            ->exists();
    }
}
