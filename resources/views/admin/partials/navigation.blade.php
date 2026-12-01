@php
    $navigationActiveClass = ($light ?? false)
        ? 'bg-surface text-charcoal'
        : 'bg-white/10 text-white';
    $navigationDefaultClass = ($light ?? false)
        ? 'text-charcoal hover:bg-ivory'
        : 'text-ivory/70 hover:bg-white/5 hover:text-white';
@endphp

<a @class([
    'rounded-sm px-3 py-3 text-sm transition-colors',
    $navigationActiveClass => request()->routeIs('admin.dashboard'),
    $navigationDefaultClass => ! request()->routeIs('admin.dashboard'),
    'font-medium' => request()->routeIs('admin.dashboard'),
]) href="{{ route('admin.dashboard') }}" @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif>
    Dashboard
</a>
<a @class([
    'rounded-sm px-3 py-3 text-sm transition-colors',
    $navigationActiveClass => request()->routeIs('admin.products.*'),
    $navigationDefaultClass => ! request()->routeIs('admin.products.*'),
    'font-medium' => request()->routeIs('admin.products.*'),
]) href="{{ route('admin.products.index') }}" @if (request()->routeIs('admin.products.*')) aria-current="page" @endif>
    Products
</a>
<a @class([
    'rounded-sm px-3 py-3 text-sm transition-colors',
    $navigationActiveClass => request()->routeIs('admin.categories.*'),
    $navigationDefaultClass => ! request()->routeIs('admin.categories.*'),
    'font-medium' => request()->routeIs('admin.categories.*'),
]) href="{{ route('admin.categories.index') }}" @if (request()->routeIs('admin.categories.*')) aria-current="page" @endif>
    Categories
</a>
