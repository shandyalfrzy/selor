<?php

namespace Tests;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function createAdminUser(array $attributes = []): User
    {
        return $this->createUserWithRole('administrator', $attributes);
    }

    protected function createCustomerUser(array $attributes = []): User
    {
        return $this->createUserWithRole('customer', $attributes);
    }

    private function createUserWithRole(string $roleName, array $attributes): User
    {
        $role = Role::query()->firstOrCreate(['name' => $roleName]);
        $user = User::factory()->create($attributes);
        $user->roles()->attach($role);

        return $user;
    }
}
