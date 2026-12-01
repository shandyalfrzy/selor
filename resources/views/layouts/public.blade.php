<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#FFFFFF">
    <meta name="description" content="SÉLOR — contemporary unisex fashion, defined by simplicity.">
    <title>@yield('title', 'SÉLOR — Defined by Simplicity.')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <a class="skip-link" href="#main-content">Skip to main content</a>

    <header class="sticky top-0 z-40 border-b border-border bg-white">
        <div class="site-container public-header-row grid h-16 grid-cols-[auto_minmax(0,1fr)_auto] items-center gap-4">
            <a class="flex h-12 w-24 items-center" href="{{ route('home') }}" aria-label="SÉLOR home">
                <img class="max-h-full w-full object-contain" src="{{ asset('images/S%C3%A9lor%20Logo.png') }}" alt="SÉLOR" width="1536" height="1024">
            </a>

            <nav class="hidden items-center justify-center gap-7 text-xs font-medium md:flex" aria-label="Main navigation">
                <a class="nav-interaction py-3" href="{{ route('home') }}" @if (request()->routeIs('home')) aria-current="page" @endif>Home</a>
                <a class="nav-interaction py-3" href="{{ route('catalog.index') }}" @if (request()->routeIs('catalog.*')) aria-current="page" @endif>Shop</a>
                <a class="nav-interaction py-3" href="{{ route('about') }}" @if (request()->routeIs('about')) aria-current="page" @endif>About</a>
                <a class="nav-interaction py-3" href="{{ route('contact') }}" @if (request()->routeIs('contact')) aria-current="page" @endif>Contact</a>
            </nav>

            <div class="public-header-actions flex items-center justify-self-end gap-1">
                <a
                    class="header-icon-link nav-interaction"
                    href="{{ route('cart.index') }}"
                    aria-label="Shopping cart"
                    @if (request()->routeIs('cart.*', 'checkout.*')) aria-current="page" @endif
                >
                    <svg aria-hidden="true" width="21" height="21" viewBox="0 0 24 24" fill="none">
                        <path d="M3.5 4.5H5.4L7.5 15.1H18.3L20.5 7.5H6" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/>
                        <circle cx="9.2" cy="19.1" r="1.1" stroke="currentColor" stroke-width="1.4"/>
                        <circle cx="17.4" cy="19.1" r="1.1" stroke="currentColor" stroke-width="1.4"/>
                    </svg>
                    <span class="sr-only">Cart</span>
                </a>
                <a
                    class="header-icon-link nav-interaction"
                    href="{{ route('account.index') }}"
                    aria-label="Customer account"
                    @if (request()->routeIs('account.*')) aria-current="page" @endif
                >
                    <svg aria-hidden="true" width="21" height="21" viewBox="0 0 24 24" fill="none">
                        <circle cx="12" cy="8" r="3.1" stroke="currentColor" stroke-width="1.4"/>
                        <path d="M5.5 20C5.9 16.7 8.4 14.7 12 14.7C15.6 14.7 18.1 16.7 18.5 20" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/>
                    </svg>
                    <span class="sr-only">Account</span>
                </a>
                <button class="header-icon-link ml-1 inline-flex items-center justify-center border border-border-strong transition-colors hover:bg-surface focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 md:hidden" type="button" aria-label="Open navigation" aria-expanded="false" aria-controls="mobile-navigation" data-menu-toggle>
                    <svg aria-hidden="true" width="20" height="20" viewBox="0 0 20 20" fill="none">
                        <path d="M3 6H17M3 10H17M3 14H17" stroke="currentColor" stroke-width="1.25" stroke-linecap="square"/>
                    </svg>
                </button>
            </div>
        </div>

        <nav class="mobile-navigation border-t border-border bg-white px-5 py-4 md:hidden" id="mobile-navigation" aria-label="Mobile navigation" data-mobile-navigation hidden>
            <div class="site-container flex flex-col gap-1">
                <a class="nav-interaction min-h-11 py-3 text-sm" href="{{ route('home') }}" @if (request()->routeIs('home')) aria-current="page" @endif>Home</a>
                <a class="nav-interaction min-h-11 py-3 text-sm" href="{{ route('catalog.index') }}" @if (request()->routeIs('catalog.*')) aria-current="page" @endif>Shop</a>
                <a class="nav-interaction min-h-11 py-3 text-sm" href="{{ route('about') }}" @if (request()->routeIs('about')) aria-current="page" @endif>About</a>
                <a class="nav-interaction min-h-11 py-3 text-sm" href="{{ route('contact') }}" @if (request()->routeIs('contact')) aria-current="page" @endif>Contact</a>
            </div>
        </nav>
    </header>

    @yield('content')

    <footer class="border-t border-white/15 bg-charcoal text-white">
        <div class="site-container grid gap-x-10 gap-y-10 py-12 sm:grid-cols-2 lg:grid-cols-[1.35fr_1fr_1fr_1fr] lg:py-16">
            <div class="max-w-xs">
                <a class="flex h-12 w-28 items-center" href="{{ route('home') }}" aria-label="SÉLOR home">
                    <img class="footer-logo max-h-full w-full object-contain" src="{{ asset('images/S%C3%A9lor%20Logo.png') }}" alt="SÉLOR" width="1536" height="1024" loading="lazy">
                </a>
                <p class="mt-4 text-sm text-white/75">Defined by Simplicity.</p>
            </div>

            <nav class="flex flex-col items-start gap-3 text-sm" aria-label="Explore SÉLOR">
                <h2 class="mb-1 text-xs font-medium text-white/55">Explore</h2>
                <a class="footer-link" href="{{ route('home') }}">Home</a>
                <a class="footer-link" href="{{ route('catalog.index') }}">Shop all products</a>
                <a class="footer-link" href="{{ route('about') }}">About SÉLOR</a>
                <a class="footer-link" href="{{ route('contact') }}">Contact</a>
            </nav>

            <nav class="flex flex-col items-start gap-3 text-sm" aria-label="Shop categories">
                <h2 class="mb-1 text-xs font-medium text-white/55">Shop by category</h2>
                @forelse ($footerCategories as $category)
                    <a class="footer-link" href="{{ route('catalog.index', ['category' => $category->id]) }}">{{ $category->name }}</a>
                @empty
                    <a class="footer-link" href="{{ route('catalog.index') }}">Browse the collection</a>
                @endforelse
            </nav>

            <nav class="flex flex-col items-start gap-3 text-sm" aria-label="Customer links">
                <h2 class="mb-1 text-xs font-medium text-white/55">Customer care</h2>
                <a class="footer-link" href="{{ route('cart.index') }}">Shopping cart</a>
                <a class="footer-link" href="{{ route('account.index') }}">Customer account</a>
                <a class="footer-link" href="{{ route('contact') }}">Contact information</a>
            </nav>
        </div>

        <div class="border-t border-white/15">
            <div class="site-container flex flex-col gap-2 py-5 text-xs text-white/60 sm:flex-row sm:items-center sm:justify-between">
                <p>© {{ now()->year }} SÉLOR. All rights reserved.</p>
                <p>Defined by Simplicity.</p>
            </div>
        </div>
    </footer>
</body>
</html>
