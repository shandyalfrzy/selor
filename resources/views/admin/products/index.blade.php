@extends('layouts.admin')

@section('title', 'Products — SÉLOR Admin')
@section('heading', 'Products')
@section('description', 'Manage the pieces currently listed in your catalog.')
@section('header_action')
    <a class="btn-primary" href="{{ route('admin.products.create') }}">Add product</a>
@endsection

@section('content')
    <section class="rounded-sm border border-border bg-white">
        <div class="flex items-center justify-between border-b border-border px-5 py-4 sm:px-6">
            <p class="text-sm tabular-nums">{{ $products->total() }} products</p>
            <a class="inline-flex min-h-11 items-center text-xs underline decoration-border underline-offset-4 hover:text-olive" href="{{ route('admin.categories.index') }}">Manage categories</a>
        </div>

        @if ($products->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[54rem] text-left text-sm">
                    <thead class="bg-surface text-xs text-muted">
                        <tr>
                            <th class="px-5 py-3 font-medium sm:px-6">Product</th>
                            <th class="px-5 py-3 font-medium">Category</th>
                            <th class="px-5 py-3 font-medium">Price</th>
                            <th class="px-5 py-3 font-medium">Stock</th>
                            <th class="px-5 py-3 font-medium">Publication</th>
                            <th class="px-5 py-3 text-right font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @foreach ($products as $product)
                            <tr>
                                <td class="px-5 py-4 sm:px-6">
                                    <div class="flex items-center gap-3">
                                        <img class="h-14 w-11 rounded-sm bg-surface object-cover" src="{{ $product->primaryImage ? \Illuminate\Support\Facades\Storage::disk($product->primaryImage->disk)->url($product->primaryImage->path) : ($product->image ? url('storage/'.$product->image) : asset('images/product-placeholder.svg')) }}" alt="" loading="lazy" onerror="this.onerror=null;this.src='{{ asset('images/product-placeholder.svg') }}'">
                                        <span class="font-medium">{{ $product->name }}</span>
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-muted">{{ $product->category?->name ?? 'Archived category' }}</td>
                                <td class="whitespace-nowrap px-5 py-4 tabular-nums">Rp {{ number_format((float) $product->base_price, 0, ',', '.') }}</td>
                                <td class="px-5 py-4 tabular-nums">{{ $product->available_stock }}</td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex min-h-8 items-center rounded-sm border border-border px-2 text-xs {{ $product->status === 'active' ? 'text-olive' : 'text-muted' }}">{{ ucfirst($product->status) }}</span>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex justify-end gap-4">
                                        <a class="inline-flex min-h-11 items-center text-xs underline decoration-border underline-offset-4 hover:text-olive" href="{{ route('admin.products.inventory.show', $product) }}">Stock</a>
                                        <a class="inline-flex min-h-11 items-center text-xs underline decoration-border underline-offset-4 hover:text-olive" href="{{ route('admin.products.edit', $product) }}">Edit</a>
                                        <form action="{{ route('admin.products.destroy', $product) }}" method="POST" onsubmit="return confirm('Archive this product?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="inline-flex min-h-11 items-center text-xs text-danger underline decoration-danger/30 underline-offset-4 hover:decoration-danger" type="submit">Archive</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($products->hasPages())
                <div class="border-t border-border px-5 py-4 sm:px-6">{{ $products->links() }}</div>
            @endif
        @else
            <div class="px-5 py-12 text-center sm:px-6">
                <h2 class="font-display text-2xl">No products yet</h2>
                <p class="mt-2 text-sm text-muted">Add the first piece to start building your catalog.</p>
                <a class="btn-primary mt-5" href="{{ route('admin.products.create') }}">Add product</a>
            </div>
        @endif
    </section>
@endsection
