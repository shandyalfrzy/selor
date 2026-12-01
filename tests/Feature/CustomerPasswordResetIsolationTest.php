<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class CustomerPasswordResetIsolationTest extends TestCase
{
    use RefreshDatabase;

    private const GENERIC_STATUS = 'If an account exists for that email, a password reset link has been sent.';

    public function test_customer_can_request_a_password_reset_link(): void
    {
        Notification::fake();

        $customer = $this->createCustomerUser(['email' => 'customer@example.test']);

        $response = $this->from(route('password.request'))->post(route('password.email'), [
            'email' => $customer->email,
        ]);

        $response->assertRedirect(route('password.request'));
        $response->assertSessionHas('status', self::GENERIC_STATUS);

        Notification::assertSentTo($customer, ResetPassword::class);
        Notification::assertSentTimes(ResetPassword::class, 1);
    }

    public function test_customer_can_reset_the_password_with_a_valid_customer_token(): void
    {
        $customer = $this->createCustomerUser([
            'email' => 'customer@example.test',
            'password' => 'old-password-1',
        ]);

        $token = Password::broker('customers')->createToken($customer);

        $response = $this->post(route('password.store'), [
            'token' => $token,
            'email' => $customer->email,
            'password' => 'new-password-1',
            'password_confirmation' => 'new-password-1',
        ]);

        $response->assertRedirect(route('customer.login'));
        $response->assertSessionHas('status');

        $customer->refresh();

        $this->assertTrue(Hash::check('new-password-1', $customer->password));
        $this->assertFalse(Hash::check('old-password-1', $customer->password));
        $this->assertFalse(Password::broker('customers')->tokenExists($customer, $token));
    }

    public function test_administrator_cannot_request_a_reset_link_through_the_customer_endpoint(): void
    {
        Notification::fake();

        $admin = $this->createAdminUser(['email' => 'admin@example.test']);

        $response = $this->from(route('password.request'))->post(route('password.email'), [
            'email' => $admin->email,
        ]);

        $response->assertRedirect(route('password.request'));
        $response->assertSessionHas('status', self::GENERIC_STATUS);

        Notification::assertNotSentTo($admin, ResetPassword::class);
        Notification::assertNothingSent();
    }

    public function test_administrator_cannot_reset_a_password_through_the_customer_endpoint_even_with_a_valid_token(): void
    {
        $admin = $this->createAdminUser([
            'email' => 'admin@example.test',
            'password' => 'admin-password-1',
        ]);

        // Simulate a token that exists in the shared token repository, created
        // through the default broker (the only broker that can see admins).
        $token = Password::broker('users')->createToken($admin);

        $response = $this->from(route('password.reset', ['token' => $token]))->post(route('password.store'), [
            'token' => $token,
            'email' => $admin->email,
            'password' => 'replaced-password-1',
            'password_confirmation' => 'replaced-password-1',
        ]);

        $response->assertSessionHasErrors('email');

        $admin->refresh();

        $this->assertTrue(Hash::check('admin-password-1', $admin->password));
        $this->assertFalse(Hash::check('replaced-password-1', $admin->password));
    }

    public function test_a_customer_reset_token_cannot_be_used_to_reset_another_customer(): void
    {
        $owner = $this->createCustomerUser([
            'email' => 'owner@example.test',
            'password' => 'owner-password-1',
        ]);
        $other = $this->createCustomerUser([
            'email' => 'other@example.test',
            'password' => 'other-password-1',
        ]);

        $token = Password::broker('customers')->createToken($owner);

        $response = $this->from(route('password.reset', ['token' => $token]))->post(route('password.store'), [
            'token' => $token,
            'email' => $other->email,
            'password' => 'hijacked-password-1',
            'password_confirmation' => 'hijacked-password-1',
        ]);

        $response->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('owner-password-1', $owner->fresh()->password));
        $this->assertTrue(Hash::check('other-password-1', $other->fresh()->password));
        $this->assertFalse(Hash::check('hijacked-password-1', $other->fresh()->password));

        // The failed cross-account attempt must not consume the legitimate token.
        $this->assertTrue(Password::broker('customers')->tokenExists($owner, $token));
    }

    public function test_suspended_customer_cannot_request_a_reset_link(): void
    {
        Notification::fake();

        $customer = $this->createCustomerUser(['email' => 'suspended@example.test']);
        $customer->forceFill(['status' => User::STATUS_SUSPENDED])->save();

        $response = $this->from(route('password.request'))->post(route('password.email'), [
            'email' => $customer->email,
        ]);

        $response->assertSessionHas('status', self::GENERIC_STATUS);
        Notification::assertNothingSent();
    }

    public function test_responses_stay_anti_enumerative_across_customer_admin_and_missing_accounts(): void
    {
        Notification::fake();

        $customer = $this->createCustomerUser(['email' => 'customer@example.test']);
        $admin = $this->createAdminUser(['email' => 'admin@example.test']);

        $customerResponse = $this->from(route('password.request'))->post(route('password.email'), [
            'email' => $customer->email,
        ]);
        $adminResponse = $this->from(route('password.request'))->post(route('password.email'), [
            'email' => $admin->email,
        ]);
        $missingResponse = $this->from(route('password.request'))->post(route('password.email'), [
            'email' => 'missing@example.test',
        ]);

        foreach ([$customerResponse, $adminResponse, $missingResponse] as $response) {
            $response->assertRedirect(route('password.request'));
            $response->assertSessionHas('status', self::GENERIC_STATUS);
            $response->assertSessionHasNoErrors();
        }

        Notification::assertSentTimes(ResetPassword::class, 1);
        Notification::assertSentTo($customer, ResetPassword::class);
        Notification::assertNotSentTo($admin, ResetPassword::class);
    }

    public function test_forgot_password_requests_are_rate_limited(): void
    {
        Notification::fake();

        for ($attempt = 1; $attempt <= 3; $attempt++) {
            $this->from(route('password.request'))->post(route('password.email'), [
                'email' => 'throttled@example.test',
            ])->assertRedirect(route('password.request'));
        }

        $this->from(route('password.request'))->post(route('password.email'), [
            'email' => 'throttled@example.test',
        ])->assertStatus(429);
    }

    public function test_password_reset_submissions_are_rate_limited(): void
    {
        $customer = $this->createCustomerUser(['email' => 'throttled-reset@example.test']);

        $payload = [
            'token' => 'invalid-token',
            'email' => $customer->email,
            'password' => 'new-password-1',
            'password_confirmation' => 'new-password-1',
        ];

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->from(route('password.reset', ['token' => 'invalid-token']))->post(
                route('password.store'),
                $payload,
            )->assertRedirect();
        }

        $this->from(route('password.reset', ['token' => 'invalid-token']))->post(
            route('password.store'),
            $payload,
        )->assertStatus(429);
    }
}
