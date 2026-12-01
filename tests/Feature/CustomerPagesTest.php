<?php

namespace Tests\Feature;

use App\Models\Address;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_auth_pages_render(): void
    {
        $this->get(route('customer.login'))->assertOk()->assertSee('Sign in');
        $this->get(route('customer.register'))->assertOk()->assertSee('Create an account');
        $this->get(route('password.request'))->assertOk()->assertSee('Reset password');
        $this->get(route('password.reset', ['token' => 'example-token']))
            ->assertOk()
            ->assertSee('New password');
    }

    public function test_customer_account_pages_render(): void
    {
        $user = $this->createCustomerUser(['email_verified_at' => null]);

        $this->actingAs($user)->get(route('account.index'))->assertOk();
        $this->actingAs($user)->get(route('account.profile.edit'))->assertOk()->assertSee('Change password');
        $this->actingAs($user)->get(route('cart.index'))->assertOk()->assertSee('Your cart is empty');
        $this->actingAs($user)->get(route('verification.notice'))->assertOk()->assertSee('Resend verification email');
    }

    public function test_address_create_and_edit_pages_render(): void
    {
        $user = $this->createCustomerUser();

        $this->actingAs($user)
            ->get(route('account.addresses.create'))
            ->assertOk()
            ->assertSee('Add address');

        $address = Address::query()->create([
            'user_id' => $user->id,
            'label' => 'Home',
            'recipient_name' => 'Ayu Lestari',
            'phone' => '081234567890',
            'address_line' => 'Jl. Contoh No. 1',
            'province' => 'DKI Jakarta',
            'city' => 'Jakarta Selatan',
            'district' => 'Kebayoran Baru',
            'postal_code' => '12110',
            'country_code' => 'ID',
            'is_default' => true,
        ]);

        $this->actingAs($user)
            ->get(route('account.addresses.edit', $address))
            ->assertOk()
            ->assertSee('Edit address')
            ->assertSee('Jl. Contoh No. 1');
    }

    public function test_verified_customer_is_redirected_away_from_the_verification_notice(): void
    {
        $user = $this->createCustomerUser();

        $this->actingAs($user)
            ->get(route('verification.notice'))
            ->assertRedirect(route('account.index'));
    }
}
