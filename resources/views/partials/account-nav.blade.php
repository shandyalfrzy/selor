@php
    $links = [
        ['label' => 'Overview', 'route' => 'account.index', 'active' => request()->routeIs('account.index')],
        ['label' => 'Profile', 'route' => 'account.profile.edit', 'active' => request()->routeIs('account.profile.*')],
        ['label' => 'Addresses', 'route' => 'account.addresses.index', 'active' => request()->routeIs('account.addresses.*')],
        ['label' => 'Cart', 'route' => 'cart.index', 'active' => request()->routeIs('cart.*')],
    ];
@endphp

<nav class="flex flex-wrap items-center gap-x-6 gap-y-2 border-y border-border py-2 text-xs" aria-label="Account">
    @foreach ($links as $link)
        <a
            @class([
                'inline-flex min-h-11 items-center font-medium transition-colors hover:text-olive',
                'text-charcoal underline underline-offset-4' => $link['active'],
                'text-muted' => ! $link['active'],
            ])
            href="{{ route($link['route']) }}"
            @if ($link['active']) aria-current="page" @endif
        >{{ $link['label'] }}</a>
    @endforeach

    <form class="ml-auto" method="POST" action="{{ route('customer.logout') }}">
        @csrf
        <button class="inline-flex min-h-11 items-center text-muted underline underline-offset-4 transition-colors hover:text-olive" type="submit">Sign out</button>
    </form>
</nav>
