<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_seeder_assigns_the_administrator_role_idempotently(): void
    {
        config([
            'selor.admin.name' => 'SÉLOR Admin',
            'selor.admin.email' => 'admin@example.test',
            'selor.admin.password' => 'test-only-password',
        ]);

        $this->seed(AdminSeeder::class);
        $this->seed(AdminSeeder::class);

        $admin = User::query()->where('email', 'admin@example.test')->firstOrFail();
        $administrator = Role::query()->where('name', 'administrator')->firstOrFail();

        $this->assertSame(1, User::query()->count());
        $this->assertSame(1, $admin->roles()->whereKey($administrator->id)->count());
        $this->assertTrue(Hash::check('test-only-password', $admin->password));
    }

    public function test_admin_seeder_requires_environment_backed_credentials(): void
    {
        config([
            'selor.admin.name' => null,
            'selor.admin.email' => null,
            'selor.admin.password' => null,
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Set ADMIN_NAME in the environment');

        $this->seed(AdminSeeder::class);
    }
}
