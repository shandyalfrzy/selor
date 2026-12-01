<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_unverified_administrator_can_sign_in_and_use_the_admin_area(): void
    {
        $admin = $this->createAdminUser([
            'email' => 'unverified-admin@example.test',
            'password' => 'admin-password-1',
            'email_verified_at' => null,
        ]);

        $this->post(route('admin.login.store'), [
            'email' => $admin->email,
            'password' => 'admin-password-1',
        ])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($admin);

        $this->get(route('admin.dashboard'))->assertOk();
        $this->get(route('admin.products.index'))->assertOk();
    }

    public function test_unverified_administrator_is_not_redirected_to_customer_verification(): void
    {
        $admin = $this->createAdminUser(['email_verified_at' => null]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('Verify your email address');
    }

    public function test_unverified_customer_keeps_account_access_until_checkout_policy_applies(): void
    {
        $customer = $this->createCustomerUser(['email_verified_at' => null]);

        $this->actingAs($customer)
            ->get(route('account.index'))
            ->assertOk()
            ->assertSee('Verify your email address');

        $this->actingAs($customer)
            ->get(route('cart.index'))
            ->assertOk();

        $this->actingAs($customer)
            ->get(route('account.addresses.index'))
            ->assertOk();
    }

    public function test_administrator_cannot_open_customer_verification_routes_or_verify_an_admin_email(): void
    {
        $admin = $this->createAdminUser([
            'email' => 'unverified-admin@example.test',
            'email_verified_at' => null,
        ]);

        $this->actingAs($admin)
            ->get(route('verification.notice'))
            ->assertRedirect(route('home'));

        $signedUrl = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $admin->id,
            'hash' => sha1($admin->getEmailForVerification()),
        ]);

        $this->actingAs($admin)
            ->get($signedUrl)
            ->assertRedirect(route('home'));

        $this->actingAs($admin)
            ->post(route('verification.send'))
            ->assertRedirect(route('home'));

        $this->assertNull($admin->fresh()->email_verified_at);
    }

    public function test_guest_cannot_reach_customer_verification_routes(): void
    {
        $this->get(route('verification.notice'))
            ->assertRedirect(route('customer.login'));

        $this->get(URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => 1,
            'hash' => sha1('guest@example.test'),
        ]))->assertRedirect(route('customer.login'));
    }
}
