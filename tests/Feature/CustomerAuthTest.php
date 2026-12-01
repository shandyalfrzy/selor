<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Role;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class CustomerAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_creates_an_unverified_customer_with_a_hashed_password(): void
    {
        Notification::fake();

        $response = $this->post(route('customer.register.store'), [
            'name' => 'Ayu Lestari',
            'email' => 'Ayu@Example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertRedirect(route('account.index'));

        $user = User::query()->where('email', 'ayu@example.com')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->hasAnyRole('customer'));
        $this->assertFalse($user->hasAnyRole('administrator'));
        $this->assertTrue(Hash::check('secret123', $user->password));
        $this->assertNull($user->email_verified_at);
        $this->assertSame(User::STATUS_ACTIVE, $user->status);

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_registration_rejects_duplicate_email_case_insensitively(): void
    {
        $this->createCustomerUser(['email' => 'taken@example.com']);

        $response = $this->from(route('customer.register'))->post(route('customer.register.store'), [
            'name' => 'Someone Else',
            'email' => 'Taken@Example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertRedirect(route('customer.register'));
        $response->assertSessionHasErrors('email');
        $this->assertSame(1, User::query()->where('email', 'taken@example.com')->count());
    }

    public function test_registration_cannot_inject_a_role_or_account_status(): void
    {
        $this->post(route('customer.register.store'), [
            'name' => 'Ayu Lestari',
            'email' => 'role-injection@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'role' => 'administrator',
            'status' => 'suspended',
        ]);

        $user = User::query()->where('email', 'role-injection@example.com')->firstOrFail();

        $this->assertFalse($user->hasAnyRole('administrator'));
        $this->assertTrue($user->hasAnyRole('customer'));
        $this->assertSame(User::STATUS_ACTIVE, $user->status);
    }

    public function test_customer_can_sign_in_and_the_session_id_is_regenerated(): void
    {
        $user = $this->createCustomerUser(['password' => 'secret123']);

        $this->get(route('customer.login'));
        $previousSessionId = session()->getId();

        $response = $this->post(route('customer.login.store'), [
            'email' => $user->email,
            'password' => 'secret123',
        ]);

        $response->assertRedirect(route('account.index'));
        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($previousSessionId, session()->getId());
    }

    public function test_suspended_customer_cannot_sign_in_and_receives_the_generic_error(): void
    {
        $user = $this->createCustomerUser(['password' => 'secret123']);
        $user->forceFill(['status' => User::STATUS_SUSPENDED])->save();

        $response = $this->from(route('customer.login'))->post(route('customer.login.store'), [
            'email' => $user->email,
            'password' => 'secret123',
        ]);

        $response->assertRedirect(route('customer.login'));
        $response->assertSessionHasErrors([
            'email' => 'These credentials do not match our records.',
        ]);
        $this->assertGuest();
    }

    public function test_unknown_email_and_wrong_password_share_the_same_generic_error(): void
    {
        $user = $this->createCustomerUser(['password' => 'secret123']);

        $unknown = $this->from(route('customer.login'))->post(route('customer.login.store'), [
            'email' => 'nobody@example.com',
            'password' => 'secret123',
        ]);

        $wrongPassword = $this->from(route('customer.login'))->post(route('customer.login.store'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $expected = 'These credentials do not match our records.';

        $unknown->assertSessionHasErrors(['email' => $expected]);
        $wrongPassword->assertSessionHasErrors(['email' => $expected]);
        $this->assertGuest();
    }

    public function test_administrator_credentials_cannot_sign_in_through_the_customer_form(): void
    {
        $admin = $this->createAdminUser(['password' => 'secret123']);

        $response = $this->from(route('customer.login'))->post(route('customer.login.store'), [
            'email' => $admin->email,
            'password' => 'secret123',
        ]);

        $response->assertSessionHasErrors(['email' => 'These credentials do not match our records.']);
        $this->assertGuest();
    }

    public function test_administrator_with_customer_role_cannot_sign_in_through_the_customer_form(): void
    {
        $admin = $this->createAdminUser(['password' => 'secret123']);
        $admin->roles()->attach(Role::query()->firstOrCreate(['name' => 'customer']));

        $response = $this->from(route('customer.login'))->post(route('customer.login.store'), [
            'email' => $admin->email,
            'password' => 'secret123',
        ]);

        $response->assertRedirect(route('customer.login'));
        $response->assertSessionHasErrors(['email' => 'These credentials do not match our records.']);
        $this->assertGuest();
    }

    public function test_logout_invalidates_the_authenticated_session(): void
    {
        $user = $this->createCustomerUser();

        $response = $this->actingAs($user)->post(route('customer.logout'));

        $response->assertRedirect(route('home'));
        $this->assertGuest();
    }

    public function test_existing_session_is_terminated_when_the_account_is_suspended(): void
    {
        $user = $this->createCustomerUser();
        $user->forceFill(['status' => User::STATUS_SUSPENDED])->save();

        $this->actingAs($user)
            ->get(route('account.index'))
            ->assertRedirect(route('customer.login'));

        $this->assertGuest();
    }

    public function test_password_reset_request_does_not_reveal_whether_an_account_exists(): void
    {
        Notification::fake();

        $user = $this->createCustomerUser();

        $existing = $this->from(route('password.request'))->post(route('password.email'), [
            'email' => $user->email,
        ]);
        $missing = $this->from(route('password.request'))->post(route('password.email'), [
            'email' => 'missing@example.com',
        ]);

        $existing->assertSessionHas('status');
        $missing->assertSessionHas('status');
        $this->assertSame(
            session('status'),
            'If an account exists for that email, a password reset link has been sent.',
        );

        Notification::assertSentTo($user, ResetPassword::class);
        Notification::assertSentTimes(ResetPassword::class, 1);
    }

    public function test_password_reset_with_a_valid_token_changes_the_password(): void
    {
        $user = $this->createCustomerUser(['password' => 'secret123']);
        $token = Password::createToken($user);

        $response = $this->post(route('password.store'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'newsecret123',
            'password_confirmation' => 'newsecret123',
        ]);

        $response->assertRedirect(route('customer.login'));

        $user->refresh();

        $this->assertTrue(Hash::check('newsecret123', $user->password));
        $this->assertFalse(Hash::check('secret123', $user->password));
        $this->assertFalse(Password::tokenExists($user, $token));
    }

    public function test_password_reset_rejects_an_invalid_token(): void
    {
        $user = $this->createCustomerUser(['password' => 'secret123']);

        $response = $this->from(route('password.reset', ['token' => 'invalid-token']))->post(route('password.store'), [
            'token' => 'invalid-token',
            'email' => $user->email,
            'password' => 'newsecret123',
            'password_confirmation' => 'newsecret123',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('secret123', $user->fresh()->password));
    }

    public function test_signed_email_verification_url_verifies_the_customer(): void
    {
        $user = $this->createCustomerUser(['email_verified_at' => null]);

        $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $user->id,
            'hash' => sha1($user->getEmailForVerification()),
        ]);

        $response = $this->actingAs($user)->get($url);

        $response->assertRedirect(route('account.index'));
        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_expired_email_verification_url_is_rejected(): void
    {
        $user = $this->createCustomerUser(['email_verified_at' => null]);

        $url = URL::temporarySignedRoute('verification.verify', now()->subMinute(), [
            'id' => $user->id,
            'hash' => sha1($user->getEmailForVerification()),
        ]);

        $this->actingAs($user)->get($url)->assertForbidden();

        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_email_verification_rejects_a_tampered_hash_or_another_account(): void
    {
        $user = $this->createCustomerUser(['email_verified_at' => null]);
        $other = $this->createCustomerUser(['email_verified_at' => null]);

        $tampered = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $user->id,
            'hash' => sha1('not-the-right-email'),
        ]);

        $crossAccount = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $other->id,
            'hash' => sha1($other->getEmailForVerification()),
        ]);

        $this->actingAs($user)->get($tampered)->assertForbidden();
        $this->actingAs($user)->get($crossAccount)->assertForbidden();

        $this->assertNull($user->fresh()->email_verified_at);
        $this->assertNull($other->fresh()->email_verified_at);
    }

    public function test_verification_resend_is_rate_limited(): void
    {
        Notification::fake();

        $user = $this->createCustomerUser(['email_verified_at' => null]);

        $this->actingAs($user)->post(route('verification.send'))->assertRedirect();
        $this->actingAs($user)->post(route('verification.send'))->assertRedirect();
        $this->actingAs($user)->post(route('verification.send'))->assertRedirect();
        $this->actingAs($user)->post(route('verification.send'))->assertStatus(429);
    }

    public function test_customer_login_is_rate_limited_per_identifier_and_ip(): void
    {
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post(route('customer.login.store'), [
                'email' => 'throttled@example.com',
                'password' => 'wrong-password',
            ])->assertRedirect();
        }

        $this->post(route('customer.login.store'), [
            'email' => 'throttled@example.com',
            'password' => 'wrong-password',
        ])->assertStatus(429);
    }
}
