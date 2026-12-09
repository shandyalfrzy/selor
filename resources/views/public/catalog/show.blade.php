@extends('layouts.public')

@section('title', $product->name.' — SÉLOR')

@section('content')
@php
    $sellableVariants = $product->variants->filter(fn ($variant) => $variant->isSellable());
    $selectedVariantId = (int) old('variant_id', $sellableVariants->first()?->id);
    $canShop = auth()->check()
        && auth()->user()->isActive()
        && auth()->user()->hasAnyRole('customer');
    $prices = $product->variants
        ->map(fn ($variant) => (float) ($variant->price_override ?? $product->base_price))
        ->unique()
        ->sort()
        ->values();
@endphp
<main id="main-content" class="section-space">
    <div class="site-container">
        <nav class="mb-8 text-xs text-muted" aria-label="Breadcrumb">
            <a class="hover:text-charcoal" href="{{ route('catalog.index') }}">Products</a>
            <span class="mx-2" aria-hidden="true">/</span>
            <span>{{ $product->name }}</span>
        </nav>

        @include('partials.alerts')

        <div class="grid gap-8 lg:grid-cols-[1.05fr_0.95fr] lg:gap-16">
            <div class="grid grid-cols-2 gap-3 sm:gap-5">
                @if ($product->images->isNotEmpty())
                    @foreach ($product->images as $image)
                        <figure class="product-image bg-surface {{ $loop->first ? 'col-span-2' : '' }}">
                            <img class="block" src="{{ \Illuminate\Support\Facades\Storage::disk($image->disk)->url($image->path) }}" alt="{{ $image->alt_text }}" @if ($loop->first) fetchpriority="high" @else loading="lazy" @endif width="800" height="1067" onerror="this.onerror=null;this.src='{{ asset('images/product-placeholder.svg') }}'">
                        </figure>
                    @endforeach
                @elseif ($product->image)
                    <figure class="product-image col-span-2 bg-surface">
                        <img class="block" src="{{ url('storage/'.$product->image) }}" alt="{{ $product->name }}{{ $product->color ? ' in '.$product->color : '' }}" fetchpriority="high" width="800" height="1067" onerror="this.onerror=null;this.src='{{ asset('images/product-placeholder.svg') }}'">
                    </figure>
                @else
                    <figure class="product-image col-span-2 bg-surface">
                        <img class="block" src="{{ asset('images/product-placeholder.svg') }}" alt="Placeholder image for {{ $product->name }}" width="800" height="1067">
                    </figure>
                @endif
            </div>

            <section class="lg:sticky lg:top-10 lg:self-start">
                <p class="text-sm font-medium text-muted">{{ $product->category->name }}</p>
                <h1 class="display-heading mt-2 text-3xl sm:text-4xl">{{ $product->name }}</h1>
                <p class="mt-4 text-xl font-semibold tabular-nums">
                    @if ($prices->count() > 1)
                        From Rp {{ number_format($prices->first(), 0, ',', '.') }}
                    @else
                        Rp {{ number_format((float) $product->base_price, 0, ',', '.') }}
                    @endif
                </p>
                <p class="mt-6 max-w-xl text-sm leading-7 text-muted">{{ $product->description }}</p>

                @if ($product->color)
                    <p class="mt-6 border-t border-border pt-4 text-sm"><span class="text-muted">Color</span><span class="ml-3">{{ $product->color }}</span></p>
                @endif

                <div class="mt-6 border-t border-border pt-4">
                    @if ($canShop && $sellableVariants->isNotEmpty())
                        <form method="POST" action="{{ route('cart.items.store') }}">
                            @csrf
                    @endif

                    <fieldset>
                        <legend class="text-sm font-medium">Choose a size</legend>
                    @if ($product->variants->isNotEmpty())
                        <ul class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-3">
                            @foreach ($product->variants as $variant)
                                @php $available = $variant->isSellable(); @endphp
                                <li>
                                    <label class="flex min-h-12 cursor-pointer items-center justify-between gap-2 rounded-sm border border-border px-3 py-3 transition-colors has-[:checked]:border-charcoal has-[:checked]:bg-surface has-[:focus-visible]:outline has-[:focus-visible]:outline-2 {{ $available ? '' : 'cursor-not-allowed opacity-55' }}">
                                        <span class="flex items-center gap-2">
                                            <input class="accent-olive" type="radio" name="variant_id" value="{{ $variant->id }}" @checked($selectedVariantId === $variant->id) @disabled(! $available)>
                                            <span class="text-sm">{{ $variant->size ?: 'One size' }}</span>
                                        </span>
                                        <span class="text-xs {{ $available ? 'text-olive' : 'text-danger' }}">
                                            {{ $available ? 'Available' : 'Unavailable' }}
                                        </span>
                                    </label>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="mt-4 text-sm text-danger">Currently unavailable</p>
                    @endif
                    </fieldset>

                    @if ($canShop && $sellableVariants->isNotEmpty())
                            <div class="mt-4 flex flex-wrap items-end gap-3">
                                <div>
                                    <label class="form-label" for="quantity">Quantity</label>
                                    <input class="form-input form-input--narrow mt-2" id="quantity" name="quantity" type="number" min="1" max="10" step="1" value="{{ old('quantity', 1) }}" required>
                                </div>
                                <button class="btn-primary" type="submit">Add to cart</button>
                            </div>
                        </form>
                    @elseif ($sellableVariants->isEmpty())
                        <p class="mt-4 text-sm leading-6 text-muted">
                        No sizes are currently available. Product availability may change.
                        </p>
                    @elseif (! auth()->check())
                        <p class="mt-4 text-sm leading-6 text-muted">
                            <a class="underline underline-offset-4 hover:text-olive" href="{{ route('customer.login') }}">Sign in</a>
                        to add this product to your cart.
                        </p>
                    @else
                        <p class="mt-4 text-sm leading-6 text-muted">
                        Sign in with a customer account to add items to your cart.
                        </p>
                    @endif
                </div>

                <p class="mt-6 border-t border-border pt-4 text-sm leading-6 text-muted">
                    Availability can change. Cart prices use current catalog data, and stock is not reserved until checkout.
                </p>

                @php
                    $productCartCount = auth()->check() && auth()->user()->isCustomer()
                        ? (int) (auth()->user()->activeCart()->first()?->items()->sum('quantity') ?? 0)
                        : 0;
                @endphp

                @if ($productCartCount > 0)
                    <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border border-border bg-white px-4 py-3 text-sm">
                        <p class="text-muted">
                            <span class="font-medium text-charcoal tabular-nums">{{ $productCartCount }}</span> {{ \Illuminate\Support\Str::plural('item', $productCartCount) }} in cart
                        </p>
                        <div class="flex flex-wrap items-center gap-3">
                            <a class="underline underline-offset-4 hover:text-olive" href="{{ route('cart.index') }}">View Cart</a>
                            <a class="btn-primary btn-slide btn-slide-primary" href="{{ route('checkout.review') }}">Proceed to Checkout</a>
                        </div>
                    </div>
                @endif
            </section>
        </div>
    </div>
</main>
@endsection
