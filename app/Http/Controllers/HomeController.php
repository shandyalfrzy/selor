<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        return view('public.home', [
            'categories' => Category::query()
                ->where('is_active', true)
                ->withCount(['products' => fn ($query) => $query
                    ->where('status', 'active')
                    ->whereNotNull('published_at')
                    ->where('published_at', '<=', now())
                    ->whereHas('variants', fn ($variants) => $variants
                        ->where('is_active', true)
                        ->where('is_legacy_unallocated', false))])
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
