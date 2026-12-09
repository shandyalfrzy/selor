@extends('layouts.public')

@section('title', ($isConfirmation ? 'Order confirmation' : 'Order details').' — '.$order->order_number.' — SÉLOR')

@section('content')
@php
    $statusLabel = match ($order->status) {
        \App\Enums\OrderStatus::PendingPayment => 'Pending payment',
        \App\Enums\OrderStatus::Confirmed => 'Confirmed',
        \App\Enums\OrderStatus::Processing => 'Processing',
        \App\Enums\OrderStatus::Shipped => 'Shipped',
        \App\Enums\OrderStatus::Completed => 'Completed',
        \App\Enums\OrderStatus::Cancelled => 'Cancelled',
        \App\Enums\OrderStatus::Expired => 'Expired',
        \App\Enums\OrderStatus::PaymentReview => 'Payment review',
    };

    $statusClasses = match ($order->status) {
        \App\Enums\OrderStatus::PendingPayment, \App\Enums\OrderStatus::PaymentReview => 'border-amber-200 bg-amber-50 text-amber-900',
        \App\Enums\OrderStatus::Confirmed, \App\Enums\OrderStatus::Processing, \App\Enums\OrderStatus::Shipped, \App\Enums\OrderStatus::Completed => 'border-emerald-200 bg-emerald-50 text-emerald-900',
        \App\Enums\OrderStatus::Cancelled, \App\Enums\OrderStatus::Expired => 'border-red-200 bg-red-50 text-red-900',
    };

    $address = $order->shipping_address_snapshot ?? [];
@endphp
<main id="main-content" class="section-space">
    <div class="site-container max-w-5xl">
        <div class="mb-7 flex flex-wrap items-end justify-between gap-4 border-b border-border pb-6">
            <div>
                <p class="text-sm text-muted"><a class="underline underline-offset-4" href="{{ route('account.index') }}">Your account</a></p>
                <h1 class="display-heading mt-2 text-3xl sm:text-4xl">
                    {{ $isConfirmation ? 'Order placed' : 'Order details' }}
                </h1>
                <p class="mt-2 text-sm text-muted">
                    Order <span class="font-medium text-charcoal tabular-nums">{{ $order->order_number }}</span>
                    · Placed on {{ $order->created_at?->timezone(config('app.timezone'))->format('d M Y, H:i') }}
                </p>
            </div>
            <span class="inline-flex items-center border px-3 py-1.5 text-xs font-medium {{ $statusClasses }}">
                {{ $statusLabel }}
            </span>
        </div>

        @include('partials.alerts')

        @if ($order->status === \App\Enums\OrderStatus::PendingPayment)
            <div class="notice mb-8">
                <p class="text-sm font-medium">Pending payment</p>
                <p class="mt-2 text-sm leading-7 text-muted">
                    @if ($isConfirmation)
                        Your order has been recorded and inventory is reserved until
                    @else
                        Payment is pending and inventory is reserved until
                    @endif
                    <span class="font-medium text-charcoal tabular-nums">{{ $order->expires_at->timezone(config('app.timezone'))->format('d M Y, H:i') }}</span>.
                    Online payment checkout is not yet enabled; unpaid orders expire automatically after 24 hours.
                </p>
            </div>
        @elseif ($order->status === \App\Enums\OrderStatus::Expired)
            <div class="mb-8 border border-red-200 bg-red-50 p-5 text-sm text-red-900">
                <p class="font-medium">Order expired</p>
                <p class="mt-2 leading-7">
                    The 24-hour payment window ended on {{ $order->expires_at->timezone(config('app.timezone'))->format('d M Y, H:i') }}, and reserved items have been returned to stock.
                </p>
            </div>
        @endif

        <div class="grid gap-8 lg:grid-cols-[minmax(0,1.45fr)_minmax(18rem,0.75fr)] lg:gap-10">
            <section aria-labelledby="order-items-heading">
                <h2 class="display-heading mb-4 text-xl" id="order-items-heading">Order summary</h2>
                <ul class="divide-y divide-border border-y border-border">
                    @foreach ($order->items as $item)
                        <li class="flex flex-wrap items-start justify-between gap-4 py-5">
                            <div class="min-w-0">
                                <h3 class="text-sm font-medium">{{ $item->product_name }}</h3>
                                <p class="mt-1 text-xs text-muted">
                                    {{ $item->variant_label }} · SKU: {{ $item->sku }} · Quantity: {{ $item->quantity }}
                                </p>
                                <p class="mt-2 text-xs text-muted tabular-nums">
                                    Unit price: Rp {{ number_format((float) $item->unit_price, 0, ',', '.') }}
                                </p>
                            </div>
                            <p class="shrink-0 text-sm font-medium tabular-nums">
                                Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}
                            </p>
                        </li>
                    @endforeach
                </ul>
                <div class="mt-6 flex flex-wrap gap-4">
                    <a class="btn-secondary" href="{{ route('catalog.index') }}">Continue shopping</a>
                    <a class="inline-flex min-h-11 items-center text-sm underline underline-offset-4 hover:text-olive" href="{{ route('account.index') }}">Return to account</a>
                </div>
            </section>

            <aside class="space-y-6" aria-label="Order information">
                <section class="border border-border bg-white p-5" aria-labelledby="order-address-heading">
                    <h2 class="text-sm font-medium" id="order-address-heading">Shipping address</h2>
                    <address class="mt-4 text-sm not-italic leading-6 text-charcoal">
                        @if (! empty($address['label']))
                            <p class="text-xs font-medium text-muted">{{ $address['label'] }}</p>
                        @endif
                        <p class="mt-1 font-medium">{{ $address['recipient_name'] ?? '' }}</p>
                        <p>{{ $address['phone'] ?? '' }}</p>
                        <p>{{ $address['address_line'] ?? '' }}</p>
                        <p>
                            {{ ! empty($address['subdistrict']) ? $address['subdistrict'].', ' : '' }}{{ $address['district'] ?? '' }}, {{ $address['city'] ?? '' }}, {{ $address['province'] ?? '' }} {{ $address['postal_code'] ?? '' }}
                        </p>
                        @if (! empty($address['notes']))
                            <p class="mt-2 text-xs text-muted">Note: {{ $address['notes'] }}</p>
                        @endif
                    </address>
                </section>

                <section class="border border-border bg-white p-5" aria-labelledby="order-totals-heading">
                    <h2 class="text-sm font-medium" id="order-totals-heading">Payment summary</h2>
                    <dl class="mt-5 space-y-3 border-b border-border pb-5 text-sm">
                        <div class="flex items-center justify-between gap-4">
                            <dt class="text-muted">Status</dt>
                            <dd class="font-medium">{{ $statusLabel }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-4">
                            <dt class="text-muted">Payment deadline</dt>
                            <dd class="tabular-nums">{{ $order->expires_at->timezone(config('app.timezone'))->format('d M Y, H:i') }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-4">
                            <dt class="text-muted">Subtotal</dt>
                            <dd class="tabular-nums">Rp {{ number_format((float) $order->subtotal, 0, ',', '.') }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-4">
                            <dt class="text-muted">Flat shipping</dt>
                            <dd class="tabular-nums">Rp {{ number_format((float) $order->shipping_fee, 0, ',', '.') }}</dd>
                        </div>
                    </dl>
                    <div class="mt-5 flex items-center justify-between gap-4 text-sm font-medium">
                        <span>Total</span>
                        <span class="tabular-nums">Rp {{ number_format((float) $order->total, 0, ',', '.') }}</span>
                    </div>
                </section>
            </aside>
        </div>
    </div>
</main>
@endsection
