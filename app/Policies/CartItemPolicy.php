<?php

namespace App\Policies;

use App\Models\CartItem;
use App\Models\User;

class CartItemPolicy
{
    public function update(User $user, CartItem $cartItem): bool
    {
        return $this->owns($user, $cartItem);
    }

    public function delete(User $user, CartItem $cartItem): bool
    {
        return $this->owns($user, $cartItem);
    }

    private function owns(User $user, CartItem $cartItem): bool
    {
        return $user->isCustomerOrAdministrator()
            && $cartItem->cart !== null
            && $cartItem->cart->isActive()
            && $cartItem->cart->user_id === $user->id;
    }
}
