@extends('layouts.admin')

@section('title', 'Dashboard — SÉLOR Admin')
@section('heading', 'Dashboard')
@section('description', 'A clear overview of your current product catalog.')

@section('content')
    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Store summary">
        <article class="rounded-sm border border-border bg-white p-5">
            <p class="text-xs text-muted">Total products</p>
            <p class="mt-4 font-display text-4xl leading-none tabular-nums">{{ $productCount }}</p>
        </article>
        <article class="rounded-sm border border-border bg-white p-5">
            <p class="text-xs text-muted">Total categories</p>
            <p class="mt-4 font-display text-4xl leading-none tabular-nums">{{ $categoryCount }}</p>
        </article>
        <article class="rounded-sm border border-border bg-white p-5">
            <p class="text-xs text-muted">Selected pieces</p>
            <p class="mt-4 font-display text-4xl leading-none tabular-nums">{{ $featuredProductCount }}</p>
        </article>
        <article class="rounded-sm border border-border bg-white p-5">
            <p class="text-xs text-muted">Low stock: {{ $lowStockThreshold }} units or fewer</p>
            <p class="mt-4 font-display text-4xl leading-none tabular-nums">{{ $lowStockProductCount }}</p>
        </article>
    </section>

    <section class="mt-8 rounded-sm border border-border bg-white">
        <div class="flex flex-col justify-between gap-4 border-b border-border px-5 py-4 sm:flex-row sm:items-center sm:px-6">
            <div>
                <h2 class="font-display text-2xl">Low stock products</h2>
            </div>
            <a class="inline-flex min-h-11 items-center text-xs underline decoration-border underline-offset-4 hover:text-olive" href="{{ route('admin.products.index') }}">View all products</a>
        </div>

        @if ($lowStockProducts->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[36rem] text-left text-sm">
                    <thead class="bg-surface text-xs text-muted">
                        <tr>
                            <th class="px-5 py-3 font-medium sm:px-6">Product</th>
                            <th class="px-5 py-3 font-medium">Category</th>
                            <th class="px-5 py-3 font-medium">Available</th>
                            <th class="px-5 py-3 font-medium">Price</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @foreach ($lowStockProducts as $product)
                            <tr>
                                <td class="px-5 py-4 font-medium sm:px-6">{{ $product->name }}</td>
                                <td class="px-5 py-4 text-muted">{{ $product->category->name }}</td>
                                <td class="px-5 py-4 tabular-nums {{ (int) $product->available_stock === 0 ? 'text-danger' : 'text-olive' }}">{{ $product->available_stock }}</td>
                                <td class="px-5 py-4 tabular-nums">Rp {{ number_format((float) $product->base_price, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="px-5 py-8 text-sm text-muted sm:px-6">No low-stock products at the moment.</p>
        @endif
    </section>
@endsection
