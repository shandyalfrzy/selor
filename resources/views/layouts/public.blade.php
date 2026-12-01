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
        <div class="site-container flex h-16 items-center justify-between gap-5">
            <a class="flex h-12 w-24 items-center" href="{{ route('home') }}" aria-label="SÉLOR home">
                <img class="max-h-full w-full object-contain" src="{{ asset('images/S%C3%A9lor%20Logo.png') }}" alt="SÉLOR" width="1536" height="1024">
            </a>

            <nav class="hidden items-center gap-6 text-xs font-medium lg:flex" aria-label="Main navigation">
                <a class="transition-colors hover:text-olive" href="{{ route('home') }}#home">Home</a>
                <a class="transition-colors hover:text-olive" href="{{ route('home') }}#collections">Collections</a>
                <a class="transition-colors hover:text-olive" href="{{ route('home') }}#about">About</a>
                <a class="transition-colors hover:text-olive" href="{{ route('home') }}#contact">Contact</a>
                @auth
                    @if (auth()->user()->hasAnyRole('customer'))
                        <a class="transition-colors hover:text-olive" href="{{ route('cart.index') }}">Cart</a>
                        <a class="transition-colors hover:text-olive" href="{{ route('account.index') }}">Account</a>
                    @endif
                @else
                    <a class="transition-colors hover:text-olive" href="{{ route('customer.login') }}">Sign in</a>
                @endauth
            </nav>

            <div class="flex items-center gap-3">
                <a class="btn-primary hidden sm:inline-flex" href="{{ route('catalog.index') }}">
                    Shop now
                </a>
                <button class="inline-flex h-11 w-11 items-center justify-center rounded-sm border border-border-strong transition-colors hover:bg-surface focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 lg:hidden" type="button" aria-label="Open navigation" aria-expanded="false" aria-controls="mobile-navigation" data-menu-toggle>
                    <svg aria-hidden="true" width="20" height="20" viewBox="0 0 20 20" fill="none">
                        <path d="M3 6H17M3 10H17M3 14H17" stroke="currentColor" stroke-width="1.25" stroke-linecap="square"/>
                    </svg>
                </button>
            </div>
        </div>

        <nav class="mobile-navigation border-t border-border bg-white px-5 py-4 lg:hidden" id="mobile-navigation" aria-label="Mobile navigation" data-mobile-navigation hidden>
            <div class="site-container flex flex-col gap-1">
                <a class="py-3 text-sm" href="{{ route('home') }}#home">Home</a>
                <a class="py-3 text-sm" href="{{ route('home') }}#collections">Collections</a>
                <a class="py-3 text-sm" href="{{ route('home') }}#about">About</a>
                <a class="py-3 text-sm" href="{{ route('home') }}#contact">Contact</a>
                @auth
                    @if (auth()->user()->hasAnyRole('customer'))
                        <a class="py-3 text-sm" href="{{ route('cart.index') }}">Cart</a>
                        <a class="py-3 text-sm" href="{{ route('account.index') }}">Account</a>
                    @endif
                @else
                    <a class="py-3 text-sm" href="{{ route('customer.login') }}">Sign in</a>
                @endauth
                <a class="btn-primary mt-2" href="{{ route('catalog.index') }}">Shop now</a>
            </div>
        </nav>
    </header>

    @yield('content')

    <footer class="border-t border-border bg-white">
        <div class="site-container flex flex-col gap-5 py-7 sm:flex-row sm:items-end sm:justify-between">
            <a class="flex h-12 w-24 items-center" href="{{ route('home') }}" aria-label="SÉLOR home">
                <img class="max-h-full w-full object-contain" src="{{ asset('images/S%C3%A9lor%20Logo.png') }}" alt="SÉLOR" width="1536" height="1024" loading="lazy">
            </a>
            <p class="text-xs text-muted">© {{ now()->year }} SÉLOR. Defined by Simplicity.</p>
        </div>
    </footer>
</body>
</html>
