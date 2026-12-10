<?php

namespace App\Policies;

use App\Models\Lead;
use App\Models\User;

class LeadPolicy
{
    use ChecksBusinessMembership;

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Lead $lead): bool
    {
        return $this->isBusinessMember($user, $lead->business_id);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Lead $lead): bool
    {
        return $this->isBusinessMember($user, $lead->business_id);
    }

    public function delete(User $user, Lead $lead): bool
    {
        return $this->isBusinessOwner($user, $lead->business_id);
    }
}
