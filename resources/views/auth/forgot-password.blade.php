@extends('layouts.public')

@section('title', 'Reset your password — SÉLOR')

@section('content')
<main id="main-content" class="section-space">
    <div class="site-container grid gap-12 lg:grid-cols-[0.85fr_1.15fr] lg:gap-20">
        <div class="max-w-sm">
            <p class="eyebrow text-olive">Account</p>
            <h1 class="display-heading mt-4 text-5xl leading-[0.95] sm:text-6xl">Reset password</h1>
            <p class="mt-5 text-sm leading-7 text-muted">
                Enter the email address on your account and we will send a reset link if it exists.
            </p>
        </div>

        <div class="w-full max-w-md">
            @include('partials.alerts')

            <form class="space-y-5" method="POST" action="{{ route('password.email') }}" novalidate>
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

                <button class="btn-primary w-full" type="submit">Send reset link</button>
            </form>

            <p class="mt-8 border-t border-border pt-6 text-xs text-muted">
                <a class="underline underline-offset-4 hover:text-olive" href="{{ route('customer.login') }}">Back to sign in</a>
            </p>
        </div>
    </div>
</main>
@endsection
