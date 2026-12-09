@extends('layouts.public')

@section('title', 'Your cart — SÉLOR')

@section('content')
<main id="main-content" class="section-space">
    <div class="site-container">
        <div class="mb-7 flex flex-wrap items-end justify-between gap-4 border-b border-border pb-6">
            <div>
                <h1 class="display-heading text-3xl sm:text-4xl">Your cart</h1>
            </div>
            <p class="text-sm text-muted">
                {{ $summary['item_count'] }} {{ \Illuminate\Support\Str::plural('item', $summary['item_count']) }}
            </p>
        </div>

        @include('partials.alerts')

        @if ($summary['lines'] === [])
            <div class="border-y border-border py-10 text-center">
                <h2 class="display-heading text-2xl sm:text-3xl">Your cart is empty</h2>
                <p class="mt-3 text-sm text-muted">Explore the collection and choose a piece to begin.</p>
                <a class="btn-primary mt-6" href="{{ route('catalog.index') }}">View the collection</a>
            </div>
        @else
            @if ($summary['requires_review'])
                <div class="notice notice-error mb-5" role="alert">
                    Some items have changed since they were added. Review the price and availability notes before checkout.
                </div>
            @endif

            <div class="grid gap-8 lg:grid-cols-[minmax(0,1.6fr)_minmax(18rem,0.6fr)] lg:gap-10">
                <section aria-labelledby="cart-items-heading">
                    <h2 class="sr-only" id="cart-items-heading">Cart items</h2>

                    <ul class="divide-y divide-border border-y border-border">
                        @foreach ($summary['lines'] as $line)
                            @php
                                $item = $line['item'];
                                $variant = $line['variant'];
                                $product = $line['product'];
                                $image = $product?->primaryImage
                                    ? \Illuminate\Support\Facades\Storage::disk($product->primaryImage->disk)->url($product->primaryImage->path)
                                    : ($product?->image ? url('storage/'.$product->image) : asset('images/product-placeholder.svg'));
                            @endphp

                            <li class="grid gap-4 py-5 sm:grid-cols-[6rem_minmax(0,1fr)]">
                                <a class="block aspect-[3/4] w-24 overflow-hidden rounded-sm bg-surface" href="{{ $product ? route('catalog.show', $product) : route('catalog.index') }}">
                                    <img class="h-full w-full object-cover" src="{{ $image }}" alt="{{ $product?->name ?? 'Unavailable product' }}" width="120" height="160" loading="lazy" onerror="this.onerror=null;this.src='{{ asset('images/product-placeholder.svg') }}'">
                                </a>

                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <h3 class="break-words text-sm font-medium">
                                                @if ($product)
                                                    <a class="hover:underline" href="{{ route('catalog.show', $product) }}">{{ $product->name }}</a>
                                                @else
                                                    Item no longer in the catalog
                                                @endif
                                            </h3>
                                            <p class="mt-1 text-xs text-muted">
                                                @if ($variant)
                                                    Size: {{ $variant->size ?: 'One size' }}
                                                    @if ($variant->color), {{ $variant->color }} @endif
                                                @else
                                                    Variant unavailable
                                                @endif
                                            </p>
                                        </div>
                                        <p class="shrink-0 text-sm font-medium tabular-nums">Rp {{ number_format($line['unit_price'], 0, ',', '.') }}</p>
                                    </div>

                                    <p class="mt-3 text-xs {{ $line['is_available'] ? 'text-success' : 'text-danger' }}">
                                        @if ($variant === null)
                                            This item is no longer available.
                                        @elseif (! $line['is_available'])
                                            Unavailable for the requested quantity.
                                            @if ($line['available_stock'] > 0)
                                                Only {{ $line['available_stock'] }} available.
                                            @else
                                                Currently out of stock.
                                            @endif
                                        @else
                                            Available
                                        @endif
                                    </p>

                                    @if ($line['price_changed'])
                                        <p class="mt-1 text-xs text-danger">
                                            Price changed from Rp {{ number_format((float) $line['snapshot_price'], 0, ',', '.') }}.
                                            The current price is shown above.
                                        </p>
                                    @endif

                                    <div class="mt-4 flex flex-wrap items-end justify-between gap-4">
                                        <form class="flex items-end gap-2" method="POST" action="{{ route('cart.items.update', $item) }}">
                                            @csrf
                                            @method('PATCH')
                                            <div>
                                                <label class="form-label" for="quantity-{{ $item->id }}">Quantity</label>
                                                <input
                                                    class="form-input form-input--narrow mt-2"
                                                    id="quantity-{{ $item->id }}"
                                                    name="quantity"
                                                    type="number"
                                                    min="1"
                                                    max="10"
                                                    step="1"
                                                    value="{{ $item->quantity }}"
                                                    required
                                                >
                                            </div>
                                            <button class="btn-secondary" type="submit">Update</button>
                                        </form>

                                        <form method="POST" action="{{ route('cart.items.destroy', $item) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button class="inline-flex min-h-11 items-center px-2 text-sm text-danger underline underline-offset-4" type="submit">Remove</button>
                                        </form>
                                    </div>

                                    <p class="mt-4 border-t border-border pt-3 text-xs text-muted">
                                        Line total: <span class="font-medium text-charcoal tabular-nums">Rp {{ number_format($line['line_total'], 0, ',', '.') }}</span>
                                    </p>
                                </div>
                            </li>
                        @endforeach
                    </ul>

                    <a class="mt-5 inline-flex min-h-11 items-center text-sm underline underline-offset-4 hover:text-olive" href="{{ route('catalog.index') }}">Continue shopping</a>
                </section>

                <aside class="lg:sticky lg:top-28 lg:self-start" aria-labelledby="cart-summary-heading">
                    <div class="rounded-sm border border-border bg-white p-5">
                        <h2 class="text-sm font-medium" id="cart-summary-heading">Summary</h2>

                        <dl class="mt-5 space-y-3 border-b border-border pb-5 text-sm">
                            <div class="flex items-center justify-between gap-4">
                                <dt class="text-muted">Items</dt>
                                <dd class="tabular-nums">{{ $summary['item_count'] }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-4">
                                <dt class="text-muted">Subtotal</dt>
                                <dd class="tabular-nums">Rp {{ number_format($summary['subtotal'], 0, ',', '.') }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-4">
                                <dt class="text-muted">Shipping</dt>
                                <dd class="text-muted">Calculated at checkout</dd>
                            </div>
                        </dl>

                        <div class="mt-5 flex items-center justify-between gap-4 text-sm font-medium">
                            <span>Indicative total</span>
                            <span class="tabular-nums">Rp {{ number_format($summary['subtotal'], 0, ',', '.') }}</span>
                        </div>

                        <p class="mt-5 text-xs leading-6 text-muted">
                            Prices use the current server catalog. Your cart does not reserve stock, and the final total is confirmed at checkout.
                        </p>

                        <a class="btn-primary btn-slide btn-slide-primary mt-5 w-full text-center" href="{{ route('checkout.review') }}">
                            Proceed to Checkout
                        </a>
                    </div>
                </aside>
            </div>
        @endif
    </div>
</main>
@endsection
