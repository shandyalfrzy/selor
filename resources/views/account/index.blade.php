@extends('layouts.public')

@section('title', 'Your account — SÉLOR')

@section('content')
<main id="main-content" class="section-space">
    <div class="site-container max-w-4xl">
        <h1 class="display-heading text-3xl sm:text-4xl">Your account</h1>

        <div class="mt-8">
            @include('partials.account-nav')
        </div>

        <div class="mt-8">
            @include('partials.alerts')
        </div>

        @if ($user->isCustomer() && ! $user->hasVerifiedEmail())
            <div class="notice mb-6">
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
        @endif

        <div class="grid gap-4 sm:grid-cols-2">
            <a class="rounded-sm border border-border bg-white p-5 transition-colors hover:bg-surface" href="{{ route('account.profile.edit') }}">
                <p class="text-xs font-medium text-muted">Profile</p>
                <p class="mt-3 text-sm font-medium">{{ $user->name }}</p>
                <p class="mt-1 text-xs text-muted">{{ $user->email }}</p>
            </a>

            <a class="rounded-sm border border-border bg-white p-5 transition-colors hover:bg-surface" href="{{ route('account.addresses.index') }}">
                <p class="text-xs font-medium text-muted">Addresses</p>
                <p class="mt-3 text-sm font-medium">{{ $addressCount }} {{ \Illuminate\Support\Str::plural('address', $addressCount) }}</p>
                <p class="mt-1 text-xs text-muted">Manage delivery details</p>
            </a>

            <a class="rounded-sm border border-border bg-white p-5 transition-colors hover:bg-surface" href="{{ route('cart.index') }}">
                <p class="text-xs font-medium text-muted">Cart</p>
                <p class="mt-3 text-sm font-medium">{{ $cartItemCount }} {{ \Illuminate\Support\Str::plural('item', $cartItemCount) }}</p>
                <p class="mt-1 text-xs text-muted">Review your selection</p>
            </a>

            <div class="rounded-sm border border-border bg-white p-5">
                <p class="text-xs font-medium text-muted">Account status</p>
                <p class="mt-3 text-sm font-medium">
                    @if ($user->hasAnyRole('administrator'))
                        Administrator account
                    @else
                        {{ $user->hasVerifiedEmail() ? 'Email verified' : 'Email not verified' }}
                    @endif
                </p>
                <p class="mt-1 text-xs text-muted">Status: {{ ucfirst($user->status) }}</p>
            </div>
        </div>

        @if ($user->isCustomer())
            <section class="mt-10 border-t border-border pt-8" aria-labelledby="account-orders-heading">
                <h2 class="display-heading text-xl sm:text-2xl" id="account-orders-heading">Your orders</h2>
                @if ($orders->isEmpty())
                    <p class="mt-3 text-sm text-muted">You have not placed any orders yet.</p>
                @else
                    <ul class="mt-4 divide-y divide-border border-y border-border">
                        @foreach ($orders as $order)
                            <li class="flex flex-wrap items-center justify-between gap-4 py-4">
                                <div>
                                    <p class="text-sm font-medium tabular-nums">{{ $order->order_number }}</p>
                                    <p class="mt-1 text-xs text-muted">
                                        {{ $order->created_at?->timezone(config('app.timezone'))->format('d M Y, H:i') }}
                                        · {{ ucfirst(str_replace('_', ' ', $order->status->value)) }}
                                    </p>
                                </div>
                                <div class="flex items-center gap-4">
                                    <p class="text-sm font-medium tabular-nums">Rp {{ number_format((float) $order->total, 0, ',', '.') }}</p>
                                    <a class="btn-secondary" href="{{ route('orders.show', $order) }}">View details</a>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endif
    </div>
</main>
@endsection
