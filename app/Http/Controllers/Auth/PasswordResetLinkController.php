<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class PasswordResetLinkController extends Controller
{
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        // The response is intentionally identical whether or not the address
        // exists, to prevent account enumeration.
        Password::broker('customers')->sendResetLink([
            'email' => Str::lower(trim($validated['email'])),
        ]);

        return back()->with(
            'status',
            'If an account exists for that email, a password reset link has been sent.',
        );
    }
}
