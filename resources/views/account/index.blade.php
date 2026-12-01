@extends('layouts.public')

@section('title', 'Your account — SÉLOR')

@section('content')
<main id="main-content" class="section-space">
    <div class="site-container max-w-4xl">
        <p class="eyebrow text-olive">Account</p>
        <h1 class="display-heading mt-4 text-5xl leading-[0.95] sm:text-6xl">Your account</h1>

        <div class="mt-8">
            @include('partials.account-nav')
        </div>

        <div class="mt-8">
            @include('partials.alerts')
        </div>

        @unless ($user->hasVerifiedEmail())
            <div class="mb-8 border border-border bg-white p-5">
                <p class="text-sm font-medium">Verify your email address</p>
                <p class="mt-2 text-sm leading-7 text-muted">
                    We sent a verification link to {{ $user->email }}. Verifying now keeps your account and future orders secure.
                </p>
                <div class="mt-4 flex flex-wrap gap-3">
                    <a class="btn-secondary" href="{{ route('verification.notice') }}">Verification details</a>
                    <form method="POST" action="{{ route('verification.send') }}">
                        @csrf
                        <button class="btn-primary" type="submit">Resend email</button>
                    </form>
                </div>
            </div>
        @endunless

        <div class="grid gap-4 sm:grid-cols-2">
            <a class="border border-border bg-white p-6 transition-colors hover:bg-beige/40" href="{{ route('account.profile.edit') }}">
                <p class="eyebrow text-olive">Profile</p>
                <p class="mt-3 text-sm font-medium">{{ $user->name }}</p>
                <p class="mt-1 text-xs text-muted">{{ $user->email }}</p>
            </a>

            <a class="border border-border bg-white p-6 transition-colors hover:bg-beige/40" href="{{ route('account.addresses.index') }}">
                <p class="eyebrow text-olive">Addresses</p>
                <p class="mt-3 text-sm font-medium">{{ $addressCount }} {{ \Illuminate\Support\Str::plural('address', $addressCount) }}</p>
                <p class="mt-1 text-xs text-muted">Manage delivery details</p>
            </a>

            <a class="border border-border bg-white p-6 transition-colors hover:bg-beige/40" href="{{ route('cart.index') }}">
                <p class="eyebrow text-olive">Cart</p>
                <p class="mt-3 text-sm font-medium">{{ $cartItemCount }} {{ \Illuminate\Support\Str::plural('item', $cartItemCount) }}</p>
                <p class="mt-1 text-xs text-muted">Review your selection</p>
            </a>

            <div class="border border-border bg-white p-6">
                <p class="eyebrow text-olive">Account status</p>
                <p class="mt-3 text-sm font-medium">{{ $user->hasVerifiedEmail() ? 'Email verified' : 'Email not verified' }}</p>
                <p class="mt-1 text-xs text-muted">Status: {{ ucfirst($user->status) }}</p>
            </div>
        </div>
    </div>
</main>
@endsection
