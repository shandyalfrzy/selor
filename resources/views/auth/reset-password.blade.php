@extends('layouts.public')

@section('title', 'Choose a new password — SÉLOR')

@section('content')
<main id="main-content" class="section-space">
    <div class="site-container grid gap-12 lg:grid-cols-[0.85fr_1.15fr] lg:gap-20">
        <div class="max-w-sm">
            <p class="eyebrow text-olive">Account</p>
            <h1 class="display-heading mt-4 text-5xl leading-[0.95] sm:text-6xl">New password</h1>
            <p class="mt-5 text-sm leading-7 text-muted">
                Choose a new password for your SÉLOR account.
            </p>
        </div>

        <div class="w-full max-w-md">
            @include('partials.alerts')

            <form class="space-y-5" method="POST" action="{{ route('password.store') }}" novalidate>
                @csrf
                <input name="token" type="hidden" value="{{ $token }}">

                <div>
                    <label class="form-label" for="email">Email</label>
                    <input
                        class="form-input"
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email', $email) }}"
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
                    <label class="form-label" for="password">New password</label>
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
                    <label class="form-label" for="password_confirmation">Confirm new password</label>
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

                <button class="btn-primary w-full" type="submit">Update password</button>
            </form>
        </div>
    </div>
</main>
@endsection
