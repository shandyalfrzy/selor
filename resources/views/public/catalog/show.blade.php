@extends('layouts.public')

@section('title', $product->name.' — SÉLOR')

@section('content')
@php
    $selectedVariantId = $product->variants->first(fn ($variant) => $variant->available_stock > 0)?->id;
@endphp
<main id="main-content" class="section-space">
    <div class="site-container">
        <nav class="mb-8 text-xs text-muted" aria-label="Breadcrumb">
            <a class="hover:text-charcoal" href="{{ route('catalog.index') }}">The collection</a>
            <span class="mx-2" aria-hidden="true">/</span>
            <span>{{ $product->name }}</span>
        </nav>

        <div class="grid gap-8 lg:grid-cols-[1.05fr_0.95fr] lg:gap-16">
            <div class="grid grid-cols-2 gap-3 sm:gap-5">
                @if ($product->images->isNotEmpty())
                    @foreach ($product->images as $image)
                        <figure class="product-image bg-beige {{ $loop->first ? 'col-span-2' : '' }}">
                            <img class="block" src="{{ \Illuminate\Support\Facades\Storage::disk($image->disk)->url($image->path) }}" alt="{{ $image->alt_text }}" @if ($loop->first) fetchpriority="high" @else loading="lazy" @endif width="800" height="1067" onerror="this.onerror=null;this.src='{{ asset('images/product-placeholder.svg') }}'">
                        </figure>
                    @endforeach
                @elseif ($product->image)
                    <figure class="product-image col-span-2 bg-beige">
                        <img class="block" src="{{ url('storage/'.$product->image) }}" alt="{{ $product->name }}{{ $product->color ? ' in '.$product->color : '' }}" fetchpriority="high" width="800" height="1067" onerror="this.onerror=null;this.src='{{ asset('images/product-placeholder.svg') }}'">
                    </figure>
                @else
                    <figure class="product-image col-span-2 bg-beige">
                        <img class="block" src="{{ asset('images/product-placeholder.svg') }}" alt="Ilustrasi placeholder untuk {{ $product->name }}" width="800" height="1067">
                    </figure>
                @endif
            </div>

            <section class="lg:sticky lg:top-10 lg:self-start">
                <p class="eyebrow mb-4 text-olive">{{ $product->category->name }}</p>
                <h1 class="display-heading text-4xl leading-tight sm:text-5xl">{{ $product->name }}</h1>
                <p class="mt-5 text-lg">Rp {{ number_format((float) $product->base_price, 0, ',', '.') }}</p>
                <p class="mt-6 max-w-xl text-sm leading-7 text-muted">{{ $product->description }}</p>

                @if ($product->color)
                    <p class="mt-7 border-t border-border pt-5 text-xs"><span class="text-muted">Color</span><span class="ml-3">{{ $product->color }}</span></p>
                @endif

                <div class="mt-7 border-t border-border pt-5">
                    <fieldset>
                        <legend class="text-xs font-medium uppercase tracking-[0.12em]">Choose a size</legend>
                    @if ($product->variants->isNotEmpty())
                        <ul class="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-3">
                            @foreach ($product->variants as $variant)
                                <li>
                                    <label class="flex min-h-12 cursor-pointer items-center justify-between gap-2 border border-border px-3 py-3 has-[:checked]:border-charcoal has-[:checked]:bg-beige {{ $variant->available_stock > 0 ? '' : 'cursor-not-allowed opacity-55' }}">
                                        <span class="flex items-center gap-2">
                                            <input class="accent-olive" type="radio" name="variant_id" value="{{ $variant->id }}" @checked($selectedVariantId === $variant->id) @disabled($variant->available_stock === 0)>
                                            <span class="text-sm">{{ $variant->size ?: 'One size' }}</span>
                                        </span>
                                        <span class="text-xs {{ $variant->available_stock > 0 ? 'text-olive' : 'text-danger' }}">
                                            {{ $variant->available_stock > 0 ? 'Available' : 'Unavailable' }}
                                        </span>
                                    </label>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="mt-4 text-sm text-danger">Currently unavailable</p>
                    @endif
                    </fieldset>
                </div>

                <p class="mt-7 border-t border-border pt-5 text-xs leading-5 text-muted">
                    Product availability can change. Shopping cart and checkout will be available in a later development phase.
                </p>
            </section>
        </div>
    </div>
</main>
@endsection
