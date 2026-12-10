<?php

namespace App\Policies;

use App\Models\Business;
use App\Models\User;

class BusinessPolicy
{
    use ChecksBusinessMembership;

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Business $business): bool
    {
        return $this->isBusinessMember($user, $business->id);
    }

    public function create(User $user): bool
    {
        return $user->status === 'active';
    }

    public function update(User $user, Business $business): bool
    {
        return $this->isBusinessOwner($user, $business->id);
    }

    public function delete(User $user, Business $business): bool
    {
        return $this->isBusinessOwner($user, $business->id);
    }

    public function restore(User $user, Business $business): bool
    {
        return $this->isBusinessOwner($user, $business->id);
    }

    public function forceDelete(User $user, Business $business): bool
    {
        return $user->platform_role === 'super_admin';
    }
}
