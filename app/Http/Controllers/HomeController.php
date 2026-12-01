<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $publishedProducts = static function (Builder|Relation $query): void {
            $query->where('status', 'active')
                ->whereNotNull('published_at')
                ->where('published_at', '<=', now())
                ->whereHas('variants', fn ($variants) => $variants
                    ->where('is_active', true)
                    ->where('is_legacy_unallocated', false));
        };

        return view('public.home', [
            'categories' => Category::query()
                ->where('is_active', true)
                ->whereHas('products', $publishedProducts)
                ->withCount(['products' => $publishedProducts])
                ->with(['products' => static function (Builder|Relation $query) use ($publishedProducts): void {
                    $publishedProducts($query);
                    $query->with('primaryImage')
                        ->orderByDesc('is_featured')
                        ->latest('published_at')
                        ->limit(1);
                }])
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
            'products' => Product::query()
                ->where('status', 'active')
                ->whereNotNull('published_at')
                ->where('published_at', '<=', now())
                ->whereHas('category', fn ($query) => $query->where('is_active', true))
                ->whereHas('variants', fn ($query) => $query
                    ->where('is_active', true)
                    ->where('is_legacy_unallocated', false))
                ->with([
                    'category',
                    'primaryImage',
                    'variants' => fn ($query) => $query
                        ->where('is_active', true)
                        ->where('is_legacy_unallocated', false),
                ])
                ->orderByDesc('is_featured')
                ->latest()
                ->limit(8)
                ->get(),
        ]);
    }
}
