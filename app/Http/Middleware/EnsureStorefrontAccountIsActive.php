<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureStorefrontAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return $next($request);
        }

        if (! $user->isActive()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('customer.login')
                ->withErrors(['email' => 'This account is not available.']);
        }

        if (! $user->isCustomerOrAdministrator()) {
            return redirect()
                ->route('home')
                ->with('status', 'A customer or administrator account is required for this area.');
        }

        return $next($request);
    }
}
