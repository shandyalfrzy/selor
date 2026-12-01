@extends('layouts.public')

@section('title', 'SÉLOR — Contemporary Unisex Fashion')

@section('content')
<main id="main-content">
    <section class="section-space pb-12 sm:pb-16" id="home">
        <div class="site-container grid items-center gap-8 lg:grid-cols-[0.9fr_1.1fr] lg:gap-12">
            <div class="max-w-2xl py-2 lg:py-6">
                <h1 class="display-heading hero-title max-w-[10ch]">
                    Defined by Simplicity.
                </h1>
                <p class="mt-5 max-w-md text-base leading-7 text-muted">
                    Contemporary unisex clothing designed for everyday wear.
                </p>
                <a class="btn-primary mt-6" href="#collections">
                    Explore collections
                </a>
            </div>

            <figure class="hero-visual relative overflow-hidden bg-surface">
                <img
                    src="{{ asset('images/Model%20Selor.jpg') }}"
                    alt="Model wearing a neutral-toned outfit in an editorial fashion photo"
                    fetchpriority="high"
                    width="736"
                    height="1104"
                >
            </figure>
        </div>
    </section>

    <section class="section-space bg-surface" id="collections">
        <div class="site-container">
            <div class="mb-8 flex flex-col justify-between gap-4 sm:mb-10 sm:flex-row sm:items-end">
                <div>
                    <h2 class="display-heading text-3xl sm:text-4xl">Collections</h2>
                </div>
                <p class="max-w-md text-sm leading-6 text-muted">
                    Browse clothing by collection and find the pieces you need.
                </p>
            </div>

            @if ($categories->isNotEmpty())
                <div class="grid grid-cols-1 border-t border-border sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($categories as $category)
                        <a
                            class="category-link flex min-h-40 flex-col justify-between border-b border-border p-5 sm:min-h-44 sm:border-r sm:p-6 lg:border-r-0 lg:even:border-l"
                            href="{{ route('catalog.index', ['category' => $category->id]) }}"
                            data-filter-value="{{ $category->id }}"
                        >
                            <span class="text-xs text-muted">{{ $category->products_count }} {{ \Illuminate\Support\Str::plural('product', $category->products_count) }}</span>
                            <span class="display-heading text-2xl sm:text-3xl">{{ $category->name }}</span>
                        </a>
                    @endforeach
                </div>
            @else
                <p class="border-y border-border py-8 text-sm text-muted">No collections are available yet.</p>
            @endif
        </div>
    </section>

    <section class="section-space" id="products">
        <div class="site-container">
            <div class="mb-7 flex flex-col justify-between gap-4 sm:mb-8 md:flex-row md:items-end">
                <div>
                    <h2 class="display-heading text-3xl sm:text-4xl">Featured products</h2>
                </div>
                <a class="text-sm text-muted underline decoration-border underline-offset-4 hover:text-charcoal" href="{{ route('catalog.index') }}">View all products</a>
            </div>

            @if ($products->isNotEmpty())
                <div class="mb-6 flex flex-wrap items-center gap-2 border-b border-border pb-4" role="group" aria-label="Filter products by category">
                    <button class="filter-button min-h-11 rounded-sm border border-transparent px-4 text-xs text-muted transition-colors hover:text-charcoal focus-visible:outline focus-visible:outline-2" type="button" data-filter-value="all" aria-pressed="true">
                        All products
                    </button>
                    @foreach ($categories as $category)
                        <button class="filter-button min-h-11 rounded-sm border border-transparent px-4 text-xs text-muted transition-colors hover:text-charcoal focus-visible:outline focus-visible:outline-2" type="button" data-filter-value="{{ $category->id }}" aria-pressed="false">
                            {{ $category->name }}
                        </button>
                    @endforeach
                </div>

                <div class="grid grid-cols-2 gap-x-4 gap-y-9 sm:gap-x-6 sm:gap-y-12 lg:grid-cols-3 xl:grid-cols-4">
                    @foreach ($products as $product)
                        <article class="product-card min-w-0" data-product-card data-category-id="{{ $product->category_id }}">
                            <div class="product-image relative bg-beige">
                                <a href="{{ route('catalog.show', $product) }}" aria-label="View {{ $product->name }}">
                                    <img
                                        class="block"
                                        src="{{ $product->primaryImage ? \Illuminate\Support\Facades\Storage::disk($product->primaryImage->disk)->url($product->primaryImage->path) : ($product->image ? url('storage/'.$product->image) : asset('images/product-placeholder.svg')) }}"
                                        data-product-image
                                        data-fallback="{{ asset('images/product-placeholder.svg') }}"
                                        alt="{{ $product->name }}{{ $product->color ? ' in '.$product->color : '' }}"
                                        loading="lazy"
                                        width="640"
                                        height="853"
                                    >
                                </a>
                                @if ($product->is_featured)
                                    <span class="absolute left-3 top-3 rounded-sm border border-border bg-white px-2.5 py-1.5 text-xs text-charcoal sm:left-4 sm:top-4">
                                        Featured
                                    </span>
                                @endif
                            </div>
                            <div class="flex items-start justify-between gap-3 pt-4">
                                <div class="min-w-0">
                                    <p class="mb-1.5 text-xs text-muted">{{ $product->category->name }}</p>
                                    <h3 class="truncate text-sm font-medium">
                                        <a class="hover:underline" href="{{ route('catalog.show', $product) }}">{{ $product->name }}</a>
                                    </h3>
                                    <p class="mt-2 text-xs {{ $product->available_stock > 0 ? 'text-muted' : 'text-danger' }}">
                                        {{ $product->available_stock > 0 ? 'Available' : 'Currently unavailable' }}
                                    </p>
                                </div>
                                <p class="shrink-0 pt-5 text-sm font-medium tabular-nums">Rp {{ number_format((float) $product->price, 0, ',', '.') }}</p>
                            </div>
                        </article>
                    @endforeach
                </div>
                <p class="py-10 text-center text-sm text-muted" data-filter-empty hidden>No products are available in this collection.</p>
            @else
                <p class="border-y border-border py-10 text-center text-sm text-muted">No products are available at the moment.</p>
            @endif
        </div>
    </section>

    <section class="section-space bg-surface" id="about">
        <div class="site-container grid gap-6 md:grid-cols-[0.85fr_1.15fr] md:gap-12">
            <div>
                <h2 class="display-heading max-w-lg text-3xl sm:text-4xl">About SÉLOR</h2>
            </div>
            <div class="max-w-xl self-end">
                <p class="text-base leading-7 text-text-secondary">
                    SÉLOR creates contemporary unisex clothing with clean lines and considered details for everyday wear.
                </p>
                <p class="mt-4 text-sm leading-6 text-muted">
                    Our collections bring together practical wardrobe pieces and a modern, minimal point of view.
                </p>
            </div>
        </div>
    </section>

    <section class="section-space" id="contact">
        <div class="site-container flex flex-col justify-between gap-8 md:flex-row md:items-end">
            <div class="max-w-2xl">
                <h2 class="display-heading text-3xl sm:text-4xl">Explore the collection</h2>
                <p class="mt-5 max-w-lg text-sm leading-6 text-muted">
                    Browse the current products and review their available sizes and prices.
                </p>
            </div>
            <a class="btn-secondary" href="#products">
                View products
            </a>
        </div>
        <div class="site-container mt-8 border-t border-border pt-4">
            <p class="text-sm leading-6 text-muted">Contact details will be added when confirmed.</p>
        </div>
    </section>
</main>
@endsection
