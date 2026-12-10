<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\User;

class CustomerPolicy
{
    use ChecksBusinessMembership;

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Customer $customer): bool
    {
        return $this->isBusinessMember($user, $customer->business_id);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Customer $customer): bool
    {
        return $this->isBusinessMember($user, $customer->business_id);
    }

    public function delete(User $user, Customer $customer): bool
    {
        return $this->isBusinessOwner($user, $customer->business_id);
    }
}
