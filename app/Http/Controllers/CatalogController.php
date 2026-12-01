<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CatalogController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => [
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->where('is_active', true)->whereNull('deleted_at'),
            ],
            'sort' => ['nullable', Rule::in(['featured', 'latest', 'price_low', 'price_high'])],
        ]);
        $productQuery = $this->publishedProducts()
            ->with(['category', 'primaryImage', 'images', 'variants'])
            ->when(
                $validated['q'] ?? null,
                fn ($query, $search) => $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('description', 'like', '%'.$search.'%');
                }),
            )
            ->when(
                $validated['category'] ?? null,
                fn ($query, $categoryId) => $query->where('category_id', $categoryId),
            );

        match ($validated['sort'] ?? 'featured') {
            'latest' => $productQuery->latest('published_at'),
            'price_low' => $productQuery->orderBy('base_price'),
            'price_high' => $productQuery->orderByDesc('base_price'),
            default => $productQuery->orderByDesc('is_featured')->latest('published_at'),
        };

        return view('public.catalog.index', [
            'products' => $productQuery->paginate(12)->withQueryString(),
            'categories' => Category::query()
                ->where('is_active', true)
                ->withCount(['products' => fn ($query) => $query
                    ->where('status', 'active')
                    ->whereNotNull('published_at')
                    ->where('published_at', '<=', now())
                    ->whereHas('variants', fn ($variants) => $variants->where('is_active', true)
                        ->where('is_legacy_unallocated', false))])
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
            'filters' => $validated,
        ]);
    }

    public function show(Product $product): View
    {
        abort_unless(
            $product->status === 'active'
            && $product->published_at !== null
            && $product->published_at->lte(now())
            && $product->category?->is_active === true,
            404,
        );

        $product->load([
            'category',
            'images',
            'variants' => fn ($query) => $query
                ->where('is_active', true)
                ->where('is_legacy_unallocated', false)
                ->orderBy('size'),
        ]);

        return view('public.catalog.show', ['product' => $product]);
    }

    private function publishedProducts(): Builder
    {
        return Product::query()
            ->where('status', 'active')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->whereHas('category', fn ($query) => $query->where('is_active', true))
            ->whereHas('variants', fn ($query) => $query
                ->where('is_active', true)
                ->where('is_legacy_unallocated', false));
    }
}
