<?php

namespace App\Auth;

use App\Models\User;
use Illuminate\Auth\EloquentUserProvider;

/**
 * Restricts the customer password broker to active accounts that hold the
 * customer role. Administrator accounts are intentionally invisible to the
 * customer reset flow while the default "users" broker remains available for
 * any future admin-only recovery tooling.
 */
class CustomerUserProvider extends EloquentUserProvider
{
    public function retrieveByCredentials(#[\SensitiveParameter] array $credentials)
    {
        $user = parent::retrieveByCredentials($credentials);

        if (! $user instanceof User || ! $user->isCustomer()) {
            return null;
        }

        return $user;
    }
}
