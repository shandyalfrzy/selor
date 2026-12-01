<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_login_page_is_available_to_guests(): void
    {
        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSee('Manage products and store operations.')
            ->assertSee('images/Sélor Fashion Trio Cutout.png')
            ->assertDontSee('images/Model%20Selor.jpg')
            ->assertSee('Sign in');
    }

    public function test_admin_routes_redirect_guests_to_the_admin_login(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_customer_cannot_access_admin_routes(): void
    {
        $this->actingAs($this->createCustomerUser())
            ->get(route('admin.dashboard'))
            ->assertForbidden();

        $this->get(route('admin.products.index'))->assertForbidden();
        $this->post(route('admin.categories.store'), [
            'name' => 'Essentials',
            'slug' => 'essentials',
        ])->assertForbidden();
    }

    public function test_customer_credentials_cannot_sign_in_through_admin_login(): void
    {
        $customer = $this->createCustomerUser([
            'email' => 'customer@example.test',
            'password' => 'correct-password',
        ]);

        $this->post(route('admin.login.store'), [
            'email' => $customer->email,
            'password' => 'correct-password',
        ])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_authenticated_customer_is_redirected_to_the_public_homepage_from_admin_login(): void
    {
        $this->actingAs($this->createCustomerUser())
            ->get(route('admin.login'))
            ->assertRedirect(route('home'));
    }

    public function test_admin_can_sign_in_and_sign_out(): void
    {
        $user = $this->createAdminUser([
            'email' => 'admin@example.test',
            'password' => 'correct-password',
        ]);

        $this->post(route('admin.login.store'), [
            'email' => $user->email,
            'password' => 'correct-password',
        ])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($user);

        $this->post(route('admin.logout'))
            ->assertRedirect(route('admin.login'));

        $this->assertGuest();
    }

    public function test_admin_sign_in_rejects_invalid_credentials(): void
    {
        $this->post(route('admin.login.store'), [
            'email' => 'admin@example.test',
            'password' => 'wrong-password',
        ])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}
