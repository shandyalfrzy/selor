@extends('layouts.public')

@section('title', 'The Collection — SÉLOR')

@section('content')
<main id="main-content" class="section-space">
    <div class="site-container">
        <div class="mb-8 border-b border-border pb-6 sm:mb-10">
            <h1 class="display-heading text-3xl sm:text-4xl">Products</h1>
            <p class="mt-3 max-w-xl text-sm leading-6 text-muted">Browse current products, categories, and available sizes.</p>
        </div>

        @php
            $categoryNavigationFilters = array_filter(
                ['q' => $filters['q'] ?? null, 'sort' => $filters['sort'] ?? null],
                static fn ($value) => $value !== null && $value !== '',
            );
            $activeCategoryId = isset($filters['category']) ? (string) $filters['category'] : '';
        @endphp

        <nav class="category-navigation mb-5 sm:mb-6" aria-label="Product categories" data-category-navigation>
            <div class="category-navigation-list">
                <a
                    class="category-nav-link nav-interaction"
                    href="{{ route('catalog.index', $categoryNavigationFilters) }}"
                    @if ($activeCategoryId === '') aria-current="page" @endif
                >All Products</a>
                @foreach ($categories as $category)
                    @php
                        $categoryNavigationParameters = $categoryNavigationFilters;
                        $categoryNavigationParameters['category'] = $category->id;
                    @endphp
                    <a
                        class="category-nav-link nav-interaction"
                        href="{{ route('catalog.index', $categoryNavigationParameters) }}"
                        @if ($activeCategoryId === (string) $category->id) aria-current="page" @endif
                    >{{ $category->name }}</a>
                @endforeach
            </div>
        </nav>

        <form class="mb-7 grid gap-4 border-b border-border pb-6 sm:grid-cols-[minmax(0,1fr)_14rem_auto] sm:items-end" action="{{ route('catalog.index') }}" method="GET">
            @if (isset($filters['category']))
                <input type="hidden" name="category" value="{{ $filters['category'] }}">
            @endif
            <div>
                <label class="form-label" for="catalog-search">Search products</label>
                <input class="form-input" id="catalog-search" name="q" type="search" value="{{ $filters['q'] ?? '' }}" maxlength="100">
            </div>
            <div>
                <label class="form-label" for="catalog-sort">Sort by</label>
                <select class="form-input" id="catalog-sort" name="sort">
                    <option value="featured" @selected(($filters['sort'] ?? 'featured') === 'featured')>Featured</option>
                    <option value="latest" @selected(($filters['sort'] ?? '') === 'latest')>Recently added</option>
                    <option value="price_low" @selected(($filters['sort'] ?? '') === 'price_low')>Price: low to high</option>
                    <option value="price_high" @selected(($filters['sort'] ?? '') === 'price_high')>Price: high to low</option>
                </select>
            </div>
            <button class="btn-primary btn-slide btn-slide-primary" type="submit">Apply filters</button>
        </form>

        @php
            $shopCartCount = auth()->check() && auth()->user()->isCustomer()
                ? (int) (auth()->user()->activeCart()->first()?->items()->sum('quantity') ?? 0)
                : 0;
        @endphp

        @if ($shopCartCount > 0)
            <div class="mb-6 flex flex-wrap items-center justify-between gap-3 border border-border bg-white px-4 py-3 text-sm">
                <p class="text-muted">
                    You have <span class="font-medium text-charcoal tabular-nums">{{ $shopCartCount }}</span> {{ \Illuminate\Support\Str::plural('item', $shopCartCount) }} in your cart.
                </p>
                <div class="flex flex-wrap items-center gap-3">
                    <a class="btn-secondary" href="{{ route('cart.index') }}">View Cart</a>
                    <a class="btn-primary btn-slide btn-slide-primary" href="{{ route('checkout.review') }}">Proceed to Checkout</a>
                </div>
            </div>
        @endif

        <p class="mb-5 text-sm text-muted">{{ $products->total() }} {{ \Illuminate\Support\Str::plural('product', $products->total()) }}</p>

        @if ($products->isNotEmpty())
            <div class="grid grid-cols-2 gap-x-4 gap-y-8 sm:gap-x-6 sm:gap-y-10 lg:grid-cols-3 xl:grid-cols-4">
                @foreach ($products as $product)
                    @php
                        $image = $product->primaryImage
                            ? \Illuminate\Support\Facades\Storage::disk($product->primaryImage->disk)->url($product->primaryImage->path)
                            : ($product->image ? url('storage/'.$product->image) : asset('images/product-placeholder.svg'));
                    @endphp
                    <article class="product-card min-w-0">
                        <a class="product-image relative block bg-surface" href="{{ route('catalog.show', $product) }}" aria-label="View {{ $product->name }}">
                            <img class="block" src="{{ $image }}" alt="{{ $product->name }}{{ $product->color ? ' in '.$product->color : '' }}" loading="lazy" width="640" height="853" onerror="this.onerror=null;this.src='{{ asset('images/product-placeholder.svg') }}'">
                            @if ($product->is_featured)
                                <span class="absolute left-3 top-3 rounded-sm border border-border bg-white px-2.5 py-1.5 text-xs text-charcoal">Featured</span>
                            @endif
                        </a>
                        <div class="flex items-start justify-between gap-3 pt-4">
                            <div class="min-w-0">
                                <p class="mb-1.5 text-xs text-muted">{{ $product->category->name }}</p>
                                <h2 class="truncate text-sm font-medium"><a class="hover:underline" href="{{ route('catalog.show', $product) }}">{{ $product->name }}</a></h2>
                                <p class="mt-2 text-xs {{ $product->available_stock > 0 ? 'text-muted' : 'text-danger' }}">{{ $product->available_stock > 0 ? 'Available' : 'Currently unavailable' }}</p>
                            </div>
                            <p class="shrink-0 pt-5 text-sm font-medium tabular-nums">Rp {{ number_format((float) $product->base_price, 0, ',', '.') }}</p>
                        </div>
                    </article>
                @endforeach
            </div>
            @if ($products->hasPages())
                <div class="mt-10 border-t border-border pt-6">{{ $products->links() }}</div>
            @endif
        @else
            <div class="border-y border-border py-10 text-center">
                <h2 class="display-heading text-2xl sm:text-3xl">No products found</h2>
                <p class="mt-3 text-sm text-muted">Try a different search or category.</p>
                <a class="btn-secondary btn-slide btn-slide-secondary mt-5" href="{{ route('catalog.index') }}">Clear filters</a>
            </div>
        @endif
    </div>
</main>
@endsection
