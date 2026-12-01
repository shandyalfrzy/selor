@extends('layouts.public')

@section('title', 'Profile — SÉLOR')

@section('content')
<main id="main-content" class="section-space">
    <div class="site-container max-w-4xl">
        <p class="eyebrow text-olive">Account</p>
        <h1 class="display-heading mt-4 text-5xl leading-[0.95] sm:text-6xl">Profile</h1>

        <div class="mt-8">
            @include('partials.account-nav')
        </div>

        <div class="mt-8">
            @include('partials.alerts')
        </div>

        <div class="grid gap-10 lg:grid-cols-2 lg:gap-16">
            <section aria-labelledby="profile-heading">
                <h2 class="text-sm font-medium" id="profile-heading">Account details</h2>
                <p class="mt-2 text-sm leading-7 text-muted">
                    Changing your email address requires verification again.
                </p>

                <form class="mt-6 space-y-5" method="POST" action="{{ route('account.profile.update') }}" novalidate>
                    @csrf
                    @method('PATCH')

                    <div>
                        <label class="form-label" for="name">Name</label>
                        <input
                            class="form-input"
                            id="name"
                            name="name"
                            type="text"
                            value="{{ old('name', $user->name) }}"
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
                            value="{{ old('email', $user->email) }}"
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
                        <label class="form-label" for="phone">Phone</label>
                        <input
                            class="form-input"
                            id="phone"
                            name="phone"
                            type="tel"
                            value="{{ old('phone', $user->phone) }}"
                            autocomplete="tel"
                            inputmode="tel"
                            maxlength="32"
                            @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror
                        >
                        <p class="form-help">Optional. Use the number we can reach you on.</p>
                        @error('phone')
                            <p class="form-error" id="phone-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <button class="btn-primary" type="submit">Save details</button>
                </form>
            </section>

            <section aria-labelledby="password-heading">
                <h2 class="text-sm font-medium" id="password-heading">Change password</h2>
                <p class="mt-2 text-sm leading-7 text-muted">
                    Use at least 8 characters with letters and numbers.
                </p>

                <form class="mt-6 space-y-5" method="POST" action="{{ route('account.password.update') }}" novalidate>
                    @csrf
                    @method('PATCH')

                    <div>
                        <label class="form-label" for="current_password">Current password</label>
                        <input
                            class="form-input"
                            id="current_password"
                            name="current_password"
                            type="password"
                            autocomplete="current-password"
                            required
                            @error('current_password') aria-invalid="true" aria-describedby="current-password-error" @enderror
                        >
                        @error('current_password')
                            <p class="form-error" id="current-password-error">{{ $message }}</p>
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

                    <button class="btn-secondary" type="submit">Update password</button>
                </form>
            </section>
        </div>
    </div>
</main>
@endsection
