<?php

namespace App\Policies;

use App\Models\Branch;
use App\Models\User;

class BranchPolicy
{
    use ChecksBusinessMembership;

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Branch $branch): bool
    {
        return $this->isBusinessMember($user, $branch->business_id);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Branch $branch): bool
    {
        return $this->isBusinessMember($user, $branch->business_id);
    }

    public function delete(User $user, Branch $branch): bool
    {
        return $this->isBusinessOwner($user, $branch->business_id);
    }
}
