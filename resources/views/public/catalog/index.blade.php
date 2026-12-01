@extends('layouts.public')

@section('title', 'The Collection — SÉLOR')

@section('content')
<main id="main-content" class="section-space">
    <div class="site-container">
        <div class="mb-10 border-b border-border pb-8 sm:mb-14">
            <p class="eyebrow mb-4 text-olive">A curated edit</p>
            <h1 class="display-heading text-5xl leading-[0.95] sm:text-6xl">The collection</h1>
            <p class="mt-5 max-w-xl text-sm leading-6 text-muted">Explore considered essentials, made for everyday expression.</p>
        </div>

        <form class="mb-9 grid gap-3 border-b border-border pb-6 sm:grid-cols-[minmax(0,1fr)_14rem_13rem_auto] sm:items-end" action="{{ route('catalog.index') }}" method="GET">
            <div>
                <label class="block text-xs font-medium" for="catalog-search">Search pieces</label>
                <input class="mt-2 min-h-11 w-full border border-border bg-white px-3 text-sm focus:border-charcoal focus:outline-none" id="catalog-search" name="q" type="search" value="{{ $filters['q'] ?? '' }}" maxlength="100">
            </div>
            <div>
                <label class="block text-xs font-medium" for="catalog-category">Collection</label>
                <select class="mt-2 min-h-11 w-full border border-border bg-white px-3 text-sm focus:border-charcoal focus:outline-none" id="catalog-category" name="category">
                    <option value="">All collections</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) ($filters['category'] ?? '') === (string) $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium" for="catalog-sort">Sort by</label>
                <select class="mt-2 min-h-11 w-full border border-border bg-white px-3 text-sm focus:border-charcoal focus:outline-none" id="catalog-sort" name="sort">
                    <option value="featured" @selected(($filters['sort'] ?? 'featured') === 'featured')>Selected</option>
                    <option value="latest" @selected(($filters['sort'] ?? '') === 'latest')>Recently added</option>
                    <option value="price_low" @selected(($filters['sort'] ?? '') === 'price_low')>Price: low to high</option>
                    <option value="price_high" @selected(($filters['sort'] ?? '') === 'price_high')>Price: high to low</option>
                </select>
            </div>
            <button class="min-h-11 bg-charcoal px-5 text-xs font-medium uppercase tracking-[0.13em] text-white transition-colors hover:bg-olive" type="submit">Apply</button>
        </form>

        <p class="mb-6 text-xs text-muted">{{ $products->total() }} {{ \Illuminate\Support\Str::plural('piece', $products->total()) }}</p>

        @if ($products->isNotEmpty())
            <div class="grid grid-cols-2 gap-x-4 gap-y-9 sm:gap-x-6 sm:gap-y-12 lg:grid-cols-3 xl:grid-cols-4">
                @foreach ($products as $product)
                    @php
                        $image = $product->primaryImage
                            ? \Illuminate\Support\Facades\Storage::disk($product->primaryImage->disk)->url($product->primaryImage->path)
                            : ($product->image ? url('storage/'.$product->image) : asset('images/product-placeholder.svg'));
                    @endphp
                    <article class="min-w-0">
                        <a class="product-image relative block bg-beige" href="{{ route('catalog.show', $product) }}" aria-label="Lihat {{ $product->name }}">
                            <img class="block" src="{{ $image }}" alt="{{ $product->name }}{{ $product->color ? ' in '.$product->color : '' }}" loading="lazy" width="640" height="853" onerror="this.onerror=null;this.src='{{ asset('images/product-placeholder.svg') }}'">
                            @if ($product->is_featured)
                                <span class="absolute left-3 top-3 bg-ivory px-2.5 py-1.5 text-[0.5625rem] uppercase tracking-[0.15em] text-charcoal">Selected</span>
                            @endif
                        </a>
                        <div class="flex items-start justify-between gap-3 pt-4">
                            <div class="min-w-0">
                                <p class="mb-1.5 text-[0.625rem] uppercase tracking-[0.12em] text-muted">{{ $product->category->name }}</p>
                                <h2 class="truncate text-[0.8125rem] font-medium sm:text-sm"><a class="hover:underline" href="{{ route('catalog.show', $product) }}">{{ $product->name }}</a></h2>
                                <p class="mt-2 text-[0.6875rem] {{ $product->available_stock > 0 ? 'text-muted' : 'text-danger' }}">{{ $product->available_stock > 0 ? 'Available' : 'Currently unavailable' }}</p>
                            </div>
                            <p class="shrink-0 pt-5 text-[0.75rem] sm:text-sm">Rp {{ number_format((float) $product->base_price, 0, ',', '.') }}</p>
                        </div>
                    </article>
                @endforeach
            </div>
            @if ($products->hasPages())
                <div class="mt-10 border-t border-border pt-6">{{ $products->links() }}</div>
            @endif
        @else
            <div class="border-y border-border py-16 text-center">
                <h2 class="display-heading text-3xl">No pieces found</h2>
                <p class="mt-3 text-sm text-muted">Try another search or collection.</p>
                <a class="mt-5 inline-flex min-h-10 items-center border border-charcoal px-4 text-xs uppercase tracking-[0.12em] hover:bg-beige" href="{{ route('catalog.index') }}">Clear filters</a>
            </div>
        @endif
    </div>
</main>
@endsection
