@extends('layouts.public')

@section('title', 'Addresses — SÉLOR')

@section('content')
<main id="main-content" class="section-space">
    <div class="site-container max-w-4xl">
        <p class="eyebrow text-olive">Account</p>
        <h1 class="display-heading mt-4 text-5xl leading-[0.95] sm:text-6xl">Addresses</h1>

        <div class="mt-8">
            @include('partials.account-nav')
        </div>

        <div class="mt-8">
            @include('partials.alerts')
        </div>

        <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
            <p class="text-sm text-muted">Only you can see and manage these addresses.</p>
            <a class="btn-primary" href="{{ route('account.addresses.create') }}">Add address</a>
        </div>

        @if ($addresses->isEmpty())
            <div class="border-y border-border py-16 text-center">
                <h2 class="display-heading text-3xl">No addresses yet</h2>
                <p class="mt-3 text-sm text-muted">Add a delivery address to prepare for checkout.</p>
            </div>
        @else
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach ($addresses as $address)
                    <article class="flex min-w-0 flex-col border border-border bg-white p-5">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <h2 class="text-sm font-medium">{{ $address->label ?: 'Address' }}</h2>
                            @if ($address->is_default)
                                <span class="border border-olive px-2 py-1 text-[0.5625rem] uppercase tracking-[0.14em] text-olive">Default</span>
                            @endif
                        </div>

                        <address class="mt-4 space-y-1 text-sm not-italic leading-6 text-muted">
                            <span class="block font-medium text-charcoal">{{ $address->recipient_name }}</span>
                            <span class="block">{{ $address->phone }}</span>
                            <span class="block break-words">{{ $address->address_line }}</span>
                            <span class="block break-words">
                                {{ $address->district }}, {{ $address->city }}, {{ $address->province }} {{ $address->postal_code }}
                            </span>
                            @if ($address->subdistrict)
                                <span class="block">Subdistrict: {{ $address->subdistrict }}</span>
                            @endif
                            @if ($address->notes)
                                <span class="block">Note: {{ $address->notes }}</span>
                            @endif
                        </address>

                        <div class="mt-auto flex flex-wrap items-center gap-x-4 gap-y-2 border-t border-border pt-4 text-xs">
                            <a class="underline underline-offset-4 hover:text-olive" href="{{ route('account.addresses.edit', $address) }}">Edit</a>

                            @unless ($address->is_default)
                                <form method="POST" action="{{ route('account.addresses.default', $address) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button class="underline underline-offset-4 hover:text-olive" type="submit">Make default</button>
                                </form>
                            @endunless

                            <form class="ml-auto" method="POST" action="{{ route('account.addresses.destroy', $address) }}" onsubmit="return confirm('Remove this address?')">
                                @csrf
                                @method('DELETE')
                                <button class="text-danger underline underline-offset-4" type="submit">Remove</button>
                            </form>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</main>
@endsection
