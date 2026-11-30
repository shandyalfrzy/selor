<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        Role::query()->firstOrCreate(
            ['name' => 'customer'],
            ['description' => 'Customer account'],
        );

        $administrator = Role::query()->firstOrCreate(
            ['name' => 'administrator'],
            ['description' => 'Administrator access'],
        );

        $permissionNames = [
            'categories.view',
            'categories.create',
            'categories.update',
            'categories.delete',
            'products.view',
            'products.create',
            'products.update',
            'products.delete',
        ];

        $permissions = collect($permissionNames)
            ->map(fn (string $name) => Permission::query()->firstOrCreate(['name' => $name]))
            ->pluck('id');

        $administrator->permissions()->sync($permissions);
    }
}
