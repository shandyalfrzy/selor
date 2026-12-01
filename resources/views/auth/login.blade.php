@extends('layouts.public')

@section('title', 'Sign in — SÉLOR')

@section('content')
<main id="main-content" class="section-space">
    <div class="site-container grid gap-12 lg:grid-cols-[0.85fr_1.15fr] lg:gap-20">
        <div class="max-w-sm">
            <p class="eyebrow text-olive">Account</p>
            <h1 class="display-heading mt-4 text-5xl leading-[0.95] sm:text-6xl">Sign in</h1>
            <p class="mt-5 text-sm leading-7 text-muted">
                Access your cart, saved addresses and account details.
            </p>
        </div>

        <div class="w-full max-w-md">
            @include('partials.alerts')

            <form class="space-y-5" method="POST" action="{{ route('customer.login.store') }}" novalidate>
                @csrf

                <div>
                    <label class="form-label" for="email">Email</label>
                    <input
                        class="form-input"
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        autocomplete="email"
                        inputmode="email"
                        required
                        @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                    >
                    @error('email')
                        <p class="form-error" id="email-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="form-label" for="password">Password</label>
                    <input
                        class="form-input"
                        id="password"
                        name="password"
                        type="password"
                        autocomplete="current-password"
                        required
                        @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                    >
                    @error('password')
                        <p class="form-error" id="password-error">{{ $message }}</p>
                    @enderror
                </div>

                <label class="flex items-center gap-3 text-xs text-muted">
                    <input class="h-4 w-4 accent-olive" name="remember" type="checkbox" value="1">
                    Keep me signed in
                </label>

                <button class="btn-primary w-full" type="submit">Sign in</button>
            </form>

            <div class="mt-8 flex flex-wrap items-center justify-between gap-4 border-t border-border pt-6 text-xs">
                <a class="underline underline-offset-4 hover:text-olive" href="{{ route('password.request') }}">Forgot password?</a>
                <a class="underline underline-offset-4 hover:text-olive" href="{{ route('customer.register') }}">Create an account</a>
            </div>
        </div>
    </div>
</main>
@endsection
