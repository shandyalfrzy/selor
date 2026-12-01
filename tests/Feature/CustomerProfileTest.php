<?php

namespace Tests\Feature;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class CustomerProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_update_name_and_phone(): void
    {
        $user = $this->createCustomerUser(['phone' => null]);

        $response = $this->actingAs($user)->patch(route('account.profile.update'), [
            'name' => 'Ayu Lestari',
            'email' => $user->email,
            'phone' => '081234567890',
        ]);

        $response->assertSessionHas('status');

        $user->refresh();

        $this->assertSame('Ayu Lestari', $user->name);
        $this->assertSame('081234567890', $user->phone);
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_changing_email_clears_verification_and_sends_a_new_link(): void
    {
        Notification::fake();

        $user = $this->createCustomerUser([
            'email' => 'old@example.com',
            'email_verified_at' => now(),
        ]);

        $response = $this->actingAs($user)->patch(route('account.profile.update'), [
            'name' => $user->name,
            'email' => 'New@Example.com',
            'phone' => '',
        ]);

        $response->assertSessionHas('status');

        $user->refresh();

        $this->assertSame('new@example.com', $user->email);
        $this->assertNull($user->email_verified_at);

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_profile_email_must_be_unique(): void
    {
        $other = $this->createCustomerUser(['email' => 'taken@example.com']);
        $user = $this->createCustomerUser();

        $response = $this->actingAs($user)->patch(route('account.profile.update'), [
            'name' => $user->name,
            'email' => $other->email,
            'phone' => '',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertSame($user->email, $user->fresh()->email);
    }

    public function test_password_change_requires_the_current_password(): void
    {
        $user = $this->createCustomerUser(['password' => 'secret123']);

        $wrong = $this->actingAs($user)->patch(route('account.password.update'), [
            'current_password' => 'not-the-password',
            'password' => 'newsecret123',
            'password_confirmation' => 'newsecret123',
        ]);

        $wrong->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check('secret123', $user->fresh()->password));

        $right = $this->actingAs($user)->patch(route('account.password.update'), [
            'current_password' => 'secret123',
            'password' => 'newsecret123',
            'password_confirmation' => 'newsecret123',
        ]);

        $right->assertSessionHas('status');
        $this->assertTrue(Hash::check('newsecret123', $user->fresh()->password));
    }

    public function test_profile_rejects_an_invalid_phone_number(): void
    {
        $user = $this->createCustomerUser();

        $response = $this->actingAs($user)->patch(route('account.profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'phone' => 'not-a-phone',
        ]);

        $response->assertSessionHasErrors('phone');
    }

    public function test_account_page_shows_the_verification_state_for_unverified_customers(): void
    {
        $user = $this->createCustomerUser(['email_verified_at' => null]);

        $this->actingAs($user)
            ->get(route('account.index'))
            ->assertOk()
            ->assertSee('Verify your email address')
            ->assertSee('Verification details');
    }

    public function test_product_page_offers_sign_in_to_guests_and_add_to_cart_to_customers(): void
    {
        [$product] = $this->createPublishedProduct([], ['stock_on_hand' => 5]);

        $this->get(route('catalog.show', $product))
            ->assertOk()
            ->assertSee('to add this product to your cart.')
            ->assertDontSee('Add to cart');

        $customer = $this->createCustomerUser();

        $this->actingAs($customer)
            ->get(route('catalog.show', $product))
            ->assertOk()
            ->assertSee('Add to cart');
    }

    public function test_administrator_cannot_use_the_customer_cart_from_a_product_page(): void
    {
        [$product] = $this->createPublishedProduct([], ['stock_on_hand' => 5]);
        $admin = $this->createAdminUser();

        $this->actingAs($admin)
            ->get(route('catalog.show', $product))
            ->assertOk()
            ->assertSee('Sign in with a customer account to add items to your cart.')
            ->assertDontSee('Add to cart');
    }

    public function test_storefront_header_keeps_cart_and_account_icons_available(): void
    {
        $this->get(route('home'))
            ->assertSee('aria-label="Shopping cart"', false)
            ->assertSee('aria-label="Customer account"', false)
            ->assertSee('href="'.e(route('cart.index')).'"', false)
            ->assertSee('href="'.e(route('account.index')).'"', false)
            ->assertDontSee('Sign in')
            ->assertDontSee('Shop now');

        $customer = $this->createCustomerUser();

        $this->actingAs($customer)
            ->get(route('home'))
            ->assertSee('aria-label="Shopping cart"', false)
            ->assertSee('aria-label="Customer account"', false);
    }
}
