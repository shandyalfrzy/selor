<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Throwable;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:190'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $email = Str::lower(trim($validated['email']));

        if (User::query()->where('email', $email)->exists()) {
            throw ValidationException::withMessages([
                'email' => 'An account with this email already exists.',
            ]);
        }

        try {
            $user = DB::transaction(function () use ($validated, $email) {
                $user = User::query()->create([
                    'name' => trim($validated['name']),
                    'email' => $email,
                    'password' => $validated['password'],
                ]);

                $role = Role::query()->firstOrCreate(
                    ['name' => 'customer'],
                    ['description' => 'Customer account'],
                );

                $user->roles()->attach($role);

                return $user;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'email' => 'An account with this email already exists.',
            ]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        $verificationSent = true;

        try {
            $user->sendEmailVerificationNotification();
        } catch (Throwable $exception) {
            $verificationSent = false;
            report($exception);
        }

        return redirect()
            ->route('account.index')
            ->with(
                'status',
                $verificationSent
                    ? 'Your account is ready. Verify your email to keep it secure.'
                    : 'Your account is ready. We could not send a verification email right now; resend it from your account.',
            );
    }
}
