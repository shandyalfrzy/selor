<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Throwable;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('account.profile', [
            'user' => $request->user(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => [
                'required',
                'string',
                'email',
                'max:190',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'phone' => ['nullable', 'string', 'max:32', 'regex:/^[0-9+\-\s()]{6,32}$/'],
        ]);

        $email = Str::lower(trim($validated['email']));
        $emailChanged = $email !== $user->email;
        $phone = isset($validated['phone']) && trim($validated['phone']) !== ''
            ? trim($validated['phone'])
            : null;

        try {
            DB::transaction(function () use ($user, $validated, $email, $emailChanged, $phone): void {
                $user->name = trim($validated['name']);
                $user->phone = $phone;

                if ($emailChanged) {
                    $user->email = $email;
                    $user->email_verified_at = null;
                }

                $user->save();
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'email' => 'An account with this email already exists.',
            ]);
        }

        if ($emailChanged) {
            $verificationSent = true;

            try {
                $user->sendEmailVerificationNotification();
            } catch (Throwable $exception) {
                $verificationSent = false;
                report($exception);
            }

            return back()->with(
                'status',
                $verificationSent
                    ? 'Your profile has been updated. Verify your new email address to keep it secure.'
                    : 'Your profile has been updated. We could not send a verification email right now; resend it from your account.',
            );
        }

        return back()->with('status', 'Your profile has been updated.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        /** @var User $user */
        $user = $request->user();

        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'remember_token' => Str::random(60),
        ])->save();

        $request->session()->regenerate();

        return back()->with('status', 'Your password has been updated.');
    }
}
