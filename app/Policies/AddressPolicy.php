<?php

namespace App\Policies;

use App\Models\Address;
use App\Models\User;

class AddressPolicy
{
    public function create(User $user): bool
    {
        return $user->isCustomerOrAdministrator();
    }

    public function view(User $user, Address $address): bool
    {
        return $this->owns($user, $address);
    }

    public function update(User $user, Address $address): bool
    {
        return $this->owns($user, $address);
    }

    public function delete(User $user, Address $address): bool
    {
        return $this->owns($user, $address);
    }

    private function owns(User $user, Address $address): bool
    {
        return $user->isCustomerOrAdministrator() && $address->user_id === $user->id;
    }
}
