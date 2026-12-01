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
        $availableStock = $this->availableStockSubquery();
        $lowStockProducts = Product::query()
            ->where('status', 'active')
            ->whereHas('category', fn ($query) => $query->where('is_active', true))
            ->whereRaw(
                '('.$availableStock->toSql().') <= ?',
                [...$availableStock->getBindings(), self::LOW_STOCK_THRESHOLD],
            );

        return view('admin.dashboard', [
            'productCount' => Product::query()->count(),
            'categoryCount' => Category::query()->count(),
            'featuredProductCount' => Product::query()
                ->where('is_featured', true)
                ->count(),
            'lowStockProductCount' => (clone $lowStockProducts)->count(),
            'lowStockThreshold' => self::LOW_STOCK_THRESHOLD,
            'lowStockProducts' => (clone $lowStockProducts)
                ->with('category')
                ->select('products.*')
                ->selectSub($availableStock, 'available_stock')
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
