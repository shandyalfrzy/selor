@extends('layouts.public')

@section('title', 'Checkout review — SÉLOR')

@section('content')
<main id="main-content" class="section-space">
    <div class="site-container">
        <div class="mb-7 flex flex-wrap items-end justify-between gap-4 border-b border-border pb-6">
            <div>
                <p class="text-sm text-muted"><a class="underline underline-offset-4" href="{{ route('cart.index') }}">Your cart</a></p>
                <h1 class="display-heading mt-2 text-3xl sm:text-4xl">Checkout review</h1>
            </div>
            <p class="text-sm text-muted">{{ $item_count }} {{ \Illuminate\Support\Str::plural('item', $item_count) }}</p>
        </div>

        @include('partials.alerts')

        @if ($lines === [])
            <div class="border-y border-border py-10 text-center">
                <h2 class="display-heading text-2xl sm:text-3xl">Your cart is empty</h2>
                <p class="mt-3 text-sm text-muted">Choose a piece from the collection before checkout.</p>
                <a class="btn-primary btn-slide btn-slide-primary mt-6" href="{{ route('catalog.index') }}">View the collection</a>
            </div>
        @else
            <div class="grid gap-8 lg:grid-cols-[minmax(0,1.5fr)_minmax(19rem,0.7fr)] lg:gap-10">
                <section aria-labelledby="review-items-heading">
                    <h2 class="display-heading mb-4 text-xl" id="review-items-heading">Order summary</h2>
                    <ul class="divide-y divide-border border-y border-border">
                        @foreach ($lines as $line)
                            @php
                                $product = $line['product'];
                                $variant = $line['variant'];
                                $image = $product?->primaryImage
                                    ? \Illuminate\Support\Facades\Storage::disk($product->primaryImage->disk)->url($product->primaryImage->path)
                                    : ($product?->image ? url('storage/'.$product->image) : asset('images/product-placeholder.svg'));
                            @endphp
                            <li class="grid gap-4 py-5 sm:grid-cols-[6rem_minmax(0,1fr)]">
                                <div class="aspect-[3/4] w-24 overflow-hidden bg-surface">
                                    <img
                                        class="h-full w-full object-cover"
                                        src="{{ $image }}"
                                        alt="{{ $product?->name ?? 'Unavailable product' }}"
                                        width="120"
                                        height="160"
                                        loading="lazy"
                                        onerror="this.onerror=null;this.src='{{ asset('images/product-placeholder.svg') }}'"
                                    >
                                </div>
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <h3 class="break-words text-sm font-medium">{{ $product?->name ?? 'Unavailable item' }}</h3>
                                            <p class="mt-1 text-xs text-muted">
                                                @if ($variant)
                                                    {{ $variant->size ?: 'One size' }}@if ($variant->color) · {{ $variant->color }}@endif
                                                @else
                                                    Variant unavailable
                                                @endif
                                                · Quantity: {{ $line['item']->quantity }}
                                            </p>
                                        </div>
                                        <p class="shrink-0 text-sm font-medium tabular-nums">
                                            @if ($line['unit_price'] !== null)
                                                Rp {{ number_format((float) $line['unit_price'], 0, ',', '.') }}
                                            @else
                                                Price unavailable
                                            @endif
                                        </p>
                                    </div>

                                    @if ($line['price_changed'])
                                        <p class="mt-2 text-xs text-warning" role="status">
                                            Price changed from Rp {{ number_format((float) $line['snapshot_price'], 0, ',', '.') }}. The current price is shown above.
                                        </p>
                                    @endif

                                    @if ($line['issues'] !== [])
                                        <ul class="mt-2 space-y-1 text-xs text-danger" aria-label="Availability">
                                            @foreach ($line['issues'] as $issue)
                                                <li>{{ $issue }}</li>
                                            @endforeach
                                        </ul>
                                    @endif

                                    <p class="mt-4 border-t border-border pt-3 text-xs text-muted">
                                        Line total:
                                        <span class="font-medium text-charcoal tabular-nums">
                                            @if ($line['line_total'] !== null)
                                                Rp {{ number_format((float) $line['line_total'], 0, ',', '.') }}
                                            @else
                                                Unavailable
                                            @endif
                                        </span>
                                    </p>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                    <a class="mt-5 inline-flex min-h-11 items-center text-sm underline underline-offset-4 hover:text-olive" href="{{ route('cart.index') }}">Return to your cart</a>
                </section>

                <aside class="space-y-6 lg:sticky lg:top-28 lg:self-start" aria-label="Checkout details">
                    <section class="border border-border bg-white p-5" aria-labelledby="shipping-address-heading">
                        <div class="flex items-start justify-between gap-4">
                            <h2 class="text-sm font-medium" id="shipping-address-heading">Shipping address</h2>
                            <a class="text-xs underline underline-offset-4" href="{{ route('account.addresses.index') }}">Manage addresses</a>
                        </div>

                        @if ($addresses->isEmpty())
                            <p class="mt-4 text-sm text-muted">Add a shipping address to review delivery details.</p>
                            <a class="btn-secondary mt-4" href="{{ route('account.addresses.create') }}">Add an address</a>
                        @else
                            <form class="mt-4" method="GET" action="{{ route('checkout.review') }}">
                                <label class="form-label" for="checkout-address">Choose an address</label>
                                <select class="form-input" id="checkout-address" name="address_id">
                                    @foreach ($addresses as $address)
                                        <option value="{{ $address->id }}" @selected($selectedAddress?->is($address))>
                                            {{ $address->label ?: $address->recipient_name }} — {{ $address->city }}
                                        </option>
                                    @endforeach
                                </select>
                                <button class="btn-secondary mt-3 w-full" type="submit">Update address</button>
                            </form>

                            @if ($selectedAddress)
                                <address class="mt-5 border-t border-border pt-4 text-sm not-italic leading-6">
                                    <p class="font-medium">{{ $selectedAddress->recipient_name }}</p>
                                    <p>{{ $selectedAddress->phone }}</p>
                                    <p>{{ $selectedAddress->address_line }}</p>
                                    <p>{{ $selectedAddress->subdistrict ? $selectedAddress->subdistrict.', ' : '' }}{{ $selectedAddress->district }}, {{ $selectedAddress->city }}, {{ $selectedAddress->province }} {{ $selectedAddress->postal_code }}</p>
                                </address>
                            @endif
                        @endif
                    </section>

                    <section class="border border-border bg-white p-5" aria-labelledby="totals-heading">
                        <h2 class="text-sm font-medium" id="totals-heading">Payment summary</h2>
                        @if ($totals !== null)
                            <dl class="mt-5 space-y-3 border-b border-border pb-5 text-sm">
                                <div class="flex items-center justify-between gap-4">
                                    <dt class="text-muted">Subtotal</dt>
                                    <dd class="tabular-nums">Rp {{ number_format((float) $totals['subtotal'], 0, ',', '.') }}</dd>
                                </div>
                                <div class="flex items-center justify-between gap-4">
                                    <dt class="text-muted">Flat shipping</dt>
                                    <dd class="tabular-nums">Rp {{ number_format((float) $totals['shipping_fee'], 0, ',', '.') }}</dd>
                                </div>
                            </dl>
                            <div class="mt-5 flex items-center justify-between gap-4 text-sm font-medium">
                                <span>Total</span>
                                <span class="tabular-nums">Rp {{ number_format((float) $totals['total'], 0, ',', '.') }}</span>
                            </div>
                        @else
                            <p class="mt-4 text-sm text-danger" role="status">A total cannot be calculated until every item has a current price.</p>
                        @endif

                        @php
                            $hasIssues = collect($lines)->contains(fn (array $line): bool => $line['issues'] !== []);
                            $canPlaceOrder = $totals !== null && $selectedAddress !== null && ! $hasIssues;
                        @endphp

                        @if ($canPlaceOrder)
                            <form class="mt-5 border-t border-border pt-5" method="POST" action="{{ route('checkout.store') }}" data-place-order-form>
                                @csrf
                                <input type="hidden" name="address_id" value="{{ $selectedAddress->id }}">
                                <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">
                                <button
                                    class="btn-primary btn-slide btn-slide-primary w-full disabled:cursor-not-allowed disabled:opacity-60"
                                    type="submit"
                                    data-place-order-button
                                >Place Order</button>
                                <p class="mt-3 text-xs leading-5 text-muted">
                                    Placing your order reserves inventory for 24 hours while payment integration is pending.
                                </p>
                            </form>
                            <script>
                                document.addEventListener('DOMContentLoaded', function () {
                                    const form = document.querySelector('[data-place-order-form]');
                                    const button = document.querySelector('[data-place-order-button]');
                                    if (!form || !button) return;
                                    form.addEventListener('submit', function (event) {
                                        if (form.dataset.submitting === 'true') {
                                            event.preventDefault();
                                            return;
                                        }
                                        form.dataset.submitting = 'true';
                                        button.disabled = true;
                                        button.textContent = 'Placing order...';
                                    });
                                });
                            </script>
                        @else
                            <p class="mt-5 border-t border-border pt-4 text-xs leading-6 text-muted">
                                No order has been created and inventory has not been reserved.
                                @if ($selectedAddress === null)
                                    Add or select a shipping address to continue.
                                @elseif ($hasIssues)
                                    Resolve the item availability issues above before placing your order.
                                @endif
                            </p>
                        @endif
                    </section>
                </aside>
            </div>
        @endif
    </div>
</main>
@endsection
