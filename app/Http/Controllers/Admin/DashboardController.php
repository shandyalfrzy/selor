<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;

class DashboardController extends Controller
{
    private const LOW_STOCK_THRESHOLD = 5;

    public function index(): View
    {
        return view('admin.dashboard', [
            'productCount' => Product::query()->count(),
            'categoryCount' => Category::query()->count(),
            'featuredProductCount' => Product::query()
                ->where('is_featured', true)
                ->count(),
            'lowStockProducts' => Product::query()
                ->with('category')
                ->where('status', 'active')
                ->whereHas('category', fn ($query) => $query->where('is_active', true))
                ->select('products.*')
                ->selectSub($this->availableStockSubquery(), 'available_stock')
                ->whereRaw(
                    '('.$this->availableStockSubquery()->toSql().') <= ?',
                    [...$this->availableStockSubquery()->getBindings(), self::LOW_STOCK_THRESHOLD],
                )
                ->orderBy('available_stock')
                ->limit(10)
                ->get(),
        ]);
    }

    private function availableStockSubquery(): Builder
    {
        return ProductVariant::query()
            ->selectRaw('COALESCE(SUM(stock_on_hand - stock_reserved), 0)')
            ->whereColumn('product_id', 'products.id')
            ->where('is_active', true)
            ->where('is_legacy_unallocated', false);
    }
}
