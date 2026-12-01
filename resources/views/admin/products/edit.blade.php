@extends('layouts.admin')

@section('title', 'Edit product — SÉLOR Admin')
@section('heading', 'Edit product')
@section('description', 'Update product details, availability, and imagery.')

@section('content')
    @include('admin.products._form', [
        'product' => $product,
        'categories' => $categories,
        'action' => route('admin.products.update', $product),
        'method' => 'PUT',
        'submitLabel' => 'Save changes',
    ])

    @if ($product->images->isNotEmpty())
        <section class="mt-7 rounded-sm border border-border bg-white">
            <div class="border-b border-border px-5 py-4 sm:px-6">
                <h2 class="font-display text-xl">Product images</h2>
                <p class="mt-1 text-xs text-muted">The primary image is used in the catalog. Removing an image only deletes its file when no product still references it.</p>
            </div>
            <div class="grid grid-cols-2 gap-4 p-5 sm:grid-cols-3 lg:grid-cols-5 sm:p-6">
                @foreach ($product->images as $image)
                    <article class="rounded-sm border border-border">
                        <div class="product-image bg-surface">
                            <img class="block" src="{{ \Illuminate\Support\Facades\Storage::disk($image->disk)->url($image->path) }}" alt="{{ $image->alt_text }}" loading="lazy" onerror="this.onerror=null;this.src='{{ asset('images/product-placeholder.svg') }}'">
                        </div>
                        <div class="flex items-center justify-between gap-2 p-3">
                            @if ($image->is_primary)
                                <span class="inline-flex min-h-11 items-center text-xs font-medium text-olive">Primary image</span>
                            @else
                                <form action="{{ route('admin.products.images.primary', [$product, $image]) }}" method="POST">
                                    @csrf
                                    <button class="inline-flex min-h-11 items-center text-xs underline underline-offset-4" type="submit">Make primary</button>
                                </form>
                            @endif
                            <form action="{{ route('admin.products.images.destroy', [$product, $image]) }}" method="POST" onsubmit="return confirm('Remove this product image?')">
                                @csrf
                                @method('DELETE')
                                <button class="inline-flex min-h-11 items-center text-xs text-danger underline underline-offset-4" type="submit">Remove</button>
                            </form>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif
@endsection
