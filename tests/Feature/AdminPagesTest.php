<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_admin_can_open_dashboard_and_product_category_pages(): void
    {
        $category = Category::query()->create([
            'name' => 'Essentials',
            'slug' => 'essentials',
            'description' => 'Everyday pieces.',
        ]);
        $product = Product::query()->create([
            'category_id' => $category->id,
            'name' => 'Essential Tee',
            'slug' => 'essential-tee',
            'description' => 'A simple everyday tee.',
            'price' => 189000,
            'stock' => 4,
            'size' => 'S, M, L',
            'color' => 'Ivory',
        ]);

        $this->actingAs($this->createAdminUser())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Low stock products')
            ->assertSee('Essential Tee');

        $this->get(route('admin.products.index'))->assertOk()->assertSee('Add product');
        $this->get(route('admin.products.create'))->assertOk()->assertSee('Upload image');
        $this->get(route('admin.products.edit', $product))->assertOk()->assertSee('Save changes');

        $this->get(route('admin.categories.index'))->assertOk()->assertSee('Essentials');
        $this->get(route('admin.categories.create'))->assertOk()->assertSee('Create category');
        $this->get(route('admin.categories.edit', $category))->assertOk()->assertSee('Save changes');
    }

    public function test_dashboard_summary_counts_all_low_stock_products_when_the_table_is_limited(): void
    {
        $category = Category::query()->create([
            'name' => 'Essentials',
            'slug' => 'essentials',
        ]);

        foreach (range(1, 12) as $number) {
            Product::query()->create([
                'category_id' => (int) $category->getKey(),
                'name' => 'Essential Tee '.$number,
                'slug' => 'essential-tee-'.$number,
                'description' => 'A simple everyday tee.',
                'price' => 189000,
                'stock' => 0,
                'size' => 'S, M, L',
                'color' => 'Ivory',
            ]);
        }

        $this->actingAs($this->createAdminUser())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('lowStockProductCount', 12)
            ->assertViewHas('lowStockProducts', fn ($products) => $products->count() === 10);
    }
}
