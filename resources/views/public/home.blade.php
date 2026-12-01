@extends('layouts.public')

@section('title', 'SÉLOR — Contemporary Unisex Fashion')

@section('content')
<main id="main-content">
    <section class="border-b border-border bg-bg py-4 sm:py-6 lg:py-8" id="home">
        <div class="site-container">
            <div class="hero-stage">
                <h1 class="hero-wordmark">SÉLOR</h1>

                <figure class="hero-model-layer">
                    <img
                        src="{{ asset('images/Sélor Fashion Trio Cutout.png') }}"
                        alt="Three SÉLOR models wearing cream, black, and beige looks"
                        fetchpriority="high"
                        width="1535"
                        height="1024"
                    >
                </figure>

                <div class="hero-copy">
                    <h2 class="display-heading text-3xl leading-tight text-charcoal sm:text-4xl">Style without boundaries.</h2>
                    <p>Contemporary unisex pieces for everyday wear.</p>
                    <a class="btn-primary btn-slide btn-slide-primary px-6" href="{{ route('catalog.index') }}">
                        Explore the collection
                    </a>
                </div>

                <p class="hero-collection-label">The signature collection</p>
            </div>
        </div>
    </section>

    <section class="brand-statement bg-charcoal text-white" aria-labelledby="brand-statement-heading">
        <div class="site-container grid gap-8 border-t border-white/15 py-14 sm:py-20 md:grid-cols-[1.25fr_0.75fr] md:items-end lg:py-24" data-reveal>
            <div>
                <h2 class="display-heading max-w-3xl text-3xl leading-tight sm:text-4xl lg:text-5xl" id="brand-statement-heading">
                    Clean lines and considered details for everyday wear.
                </h2>
            </div>
            <div class="max-w-md md:justify-self-end">
                <p class="text-sm leading-7 text-white/70">
                    SÉLOR creates contemporary unisex clothing with a modern, minimal point of view.
                </p>
                <a class="nav-interaction mt-5 text-sm text-white" href="{{ route('about') }}">Discover the SÉLOR point of view</a>
            </div>
        </div>
    </section>

    <section class="section-space" id="products">
        <div class="site-container">
            <div class="mb-7 flex flex-col justify-between gap-4 sm:mb-8 md:flex-row md:items-end" data-reveal>
                <div>
                    <h2 class="display-heading text-3xl sm:text-4xl">Selected pieces</h2>
                    <p class="mt-3 max-w-md text-sm leading-6 text-muted">Explore current styles, product details, and available sizes.</p>
                </div>
                <a class="nav-interaction text-sm text-muted" href="{{ route('catalog.index') }}">View all products</a>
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

                <div class="grid grid-cols-2 gap-x-4 gap-y-9 md:grid-cols-4 md:gap-x-6 md:gap-y-12" data-reveal-group>
                    @foreach ($products as $product)
                        <article class="product-card min-w-0 {{ $loop->first ? 'md:col-span-2 md:row-span-2' : '' }}" data-reveal-item data-product-card data-category-id="{{ $product->category_id }}">
                            <div class="product-image relative bg-surface {{ $loop->first ? 'aspect-[4/5]' : 'aspect-[3/4]' }}">
                                <a class="block h-full" href="{{ route('catalog.show', $product) }}" aria-label="View {{ $product->name }}">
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
                                    <span class="absolute left-3 top-3 border border-border bg-white px-2.5 py-1.5 text-xs text-charcoal sm:left-4 sm:top-4">
                                        Featured
                                    </span>
                                @endif
                            </div>
                            <div class="flex flex-wrap items-start justify-between gap-x-3 gap-y-2 pt-4">
                                <div class="min-w-0">
                                    <p class="mb-1.5 text-xs text-muted">{{ $product->category->name }}</p>
                                    <h3 class="break-words text-sm font-medium">
                                        <a class="hover:underline" href="{{ route('catalog.show', $product) }}">{{ $product->name }}</a>
                                    </h3>
                                    <p class="mt-2 text-xs {{ $product->available_stock > 0 ? 'text-muted' : 'text-danger' }}">
                                        {{ $product->available_stock > 0 ? 'Available' : 'Currently unavailable' }}
                                    </p>
                                </div>
                                <p class="shrink-0 pt-5 text-sm font-medium tabular-nums">Rp {{ number_format((float) $product->price, 0, ',', '.') }}</p>
                                <a class="nav-interaction min-h-11 w-full text-xs font-medium" href="{{ route('catalog.show', $product) }}">View piece</a>
                            </div>
                        </article>
                    @endforeach
                </div>
                <p class="py-10 text-center text-sm text-muted" data-filter-empty hidden>No products are available in this collection.</p>
            @else
                <div class="border-y border-border py-10 text-center">
                    <h3 class="display-heading text-2xl">The collection is being prepared.</h3>
                    <p class="mt-3 text-sm text-muted">Browse all products for the latest availability.</p>
                    <a class="btn-secondary mt-5" href="{{ route('catalog.index') }}">Browse products</a>
                </div>
            @endif
        </div>
    </section>

    <section class="section-space bg-surface" id="collections">
        <div class="site-container">
            <div class="mb-8 flex flex-col justify-between gap-4 sm:mb-10 sm:flex-row sm:items-end" data-reveal>
                <div>
                    <h2 class="display-heading text-3xl sm:text-4xl">Shop by collection</h2>
                    <p class="mt-3 max-w-md text-sm leading-6 text-muted">Find current pieces by category.</p>
                </div>
                <a class="nav-interaction text-sm text-muted" href="{{ route('catalog.index') }}">Explore all products</a>
            </div>

            @if ($categories->isNotEmpty())
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 lg:gap-6" data-reveal-group>
                    @foreach ($categories as $category)
                        @php
                            $categoryProduct = $category->products->first();
                            $categoryImage = $categoryProduct?->primaryImage
                                ? \Illuminate\Support\Facades\Storage::disk($categoryProduct->primaryImage->disk)->url($categoryProduct->primaryImage->path)
                                : ($categoryProduct?->image ? url('storage/'.$categoryProduct->image) : asset('images/product-placeholder.svg'));
                        @endphp
                        <a
                            class="category-showcase-card group min-w-0 bg-charcoal text-white {{ $loop->first ? 'lg:row-span-2' : '' }}"
                            href="{{ route('catalog.index', ['category' => $category->id]) }}"
                            data-reveal-item
                        >
                            <div class="category-showcase-image image-reveal {{ $loop->first ? 'aspect-[4/3] lg:aspect-[4/5]' : 'aspect-[16/10]' }}">
                                <img class="reveal-media block h-full w-full object-cover transition-transform duration-700 ease-out group-hover:scale-[1.025]" src="{{ $categoryImage }}" alt="{{ $categoryProduct?->name ?? $category->name }}" loading="lazy" width="640" height="853">
                            </div>
                            <div class="flex min-h-28 items-end justify-between gap-4 p-5 sm:p-6">
                                <div>
                                    <p class="mb-2 text-xs text-white/60">{{ $category->products_count }} {{ \Illuminate\Support\Str::plural('product', $category->products_count) }}</p>
                                    <h3 class="display-heading text-2xl sm:text-3xl">{{ $category->name }}</h3>
                                </div>
                                <span class="shrink-0 pb-1 text-xs text-white/75">View collection</span>
                            </div>
                        </a>
                    @endforeach
                </div>
            @else
                <p class="border-y border-border py-8 text-sm text-muted">No collections are available yet.</p>
            @endif
        </div>
    </section>

    <section class="section-space">
        <div class="site-container grid items-center gap-8 md:grid-cols-2 md:gap-14" data-reveal-group>
            <figure class="image-reveal overflow-hidden bg-surface" data-reveal-item>
                <img class="reveal-media block aspect-[4/5] w-full object-cover" src="{{ asset('images/Model Selor.jpg') }}" alt="SÉLOR model wearing a tailored neutral look" width="768" height="1024" loading="lazy">
            </figure>
            <div class="max-w-xl py-4 md:py-10" data-reveal-item>
                <h2 class="display-heading text-3xl sm:text-4xl">A modern, minimal point of view.</h2>
                <p class="mt-5 text-sm leading-7 text-muted">
                    SÉLOR brings together practical wardrobe pieces, clean lines, and considered details for everyday wear.
                </p>
                <a class="btn-secondary btn-slide btn-slide-secondary mt-7" href="{{ route('about') }}">Read about SÉLOR</a>
            </div>
        </div>
    </section>

    <section class="bg-charcoal py-14 text-white sm:py-20 lg:py-24">
        <div class="site-container grid gap-8 md:grid-cols-[1fr_auto] md:items-end" data-reveal>
            <div class="max-w-3xl">
                <h2 class="display-heading text-3xl sm:text-4xl lg:text-5xl">Find the pieces that feel like you.</h2>
                <p class="mt-4 max-w-xl text-sm leading-7 text-white/70">Explore the current SÉLOR collection and view product details, prices, and available sizes.</p>
            </div>
            <a class="btn-secondary btn-slide btn-slide-secondary w-fit px-6" href="{{ route('catalog.index') }}">Shop the collection</a>
        </div>
    </section>
</main>
@endsection
