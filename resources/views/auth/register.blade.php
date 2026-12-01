@extends('layouts.public')

@section('title', 'Create an account — SÉLOR')

@section('content')
<main id="main-content" class="section-space">
    <div class="site-container grid gap-12 lg:grid-cols-[0.85fr_1.15fr] lg:gap-20">
        <div class="max-w-sm">
            <p class="eyebrow text-olive">Account</p>
            <h1 class="display-heading mt-4 text-5xl leading-[0.95] sm:text-6xl">Create an account</h1>
            <p class="mt-5 text-sm leading-7 text-muted">
                Save your addresses and keep a cart across visits. Checkout requires an account.
            </p>
        </div>

        <div class="w-full max-w-md">
            @include('partials.alerts')

            <form class="space-y-5" method="POST" action="{{ route('customer.register.store') }}" novalidate>
                @csrf

                <div>
                    <label class="form-label" for="name">Name</label>
                    <input
                        class="form-input"
                        id="name"
                        name="name"
                        type="text"
                        value="{{ old('name') }}"
                        autocomplete="name"
                        maxlength="150"
                        required
                        @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
                    >
                    @error('name')
                        <p class="form-error" id="name-error">{{ $message }}</p>
                    @enderror
                </div>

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
                        maxlength="190"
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
                        autocomplete="new-password"
                        minlength="8"
                        required
                        @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                    >
                    <p class="form-help">At least 8 characters with letters and numbers.</p>
                    @error('password')
                        <p class="form-error" id="password-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="form-label" for="password_confirmation">Confirm password</label>
                    <input
                        class="form-input"
                        id="password_confirmation"
                        name="password_confirmation"
                        type="password"
                        autocomplete="new-password"
                        minlength="8"
                        required
                    >
                </div>

                <button class="btn-primary w-full" type="submit">Create account</button>
            </form>

            <p class="mt-8 border-t border-border pt-6 text-xs text-muted">
                Already have an account?
                <a class="underline underline-offset-4 hover:text-olive" href="{{ route('customer.login') }}">Sign in</a>
            </p>
        </div>
    </div>
</main>
@endsection
