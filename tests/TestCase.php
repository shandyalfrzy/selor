<?php

namespace Tests;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    protected function createAdminUser(array $attributes = []): User
    {
        return $this->createUserWithRole('administrator', $attributes);
    }

    protected function createCustomerUser(array $attributes = []): User
    {
        return $this->createUserWithRole('customer', $attributes);
    }

    /**
     * @return array{0: Product, 1: ProductVariant}
     */
    protected function createPublishedProduct(array $productAttributes = [], array $variantAttributes = []): array
    {
        $category = Category::query()->firstOrCreate(
            ['slug' => 'test-collection'],
            ['name' => 'Test Collection', 'is_active' => true],
        );

        $product = Product::query()->create(array_merge([
            'category_id' => $category->id,
            'name' => 'Test Piece',
            'slug' => 'test-piece-'.Str::lower(Str::random(10)),
            'description' => 'A piece used by automated tests.',
            'price' => 150000,
            'base_price' => 150000,
            'stock' => 0,
            'status' => 'active',
            'published_at' => now(),
        ], $productAttributes));

        $variant = ProductVariant::query()->create(array_merge([
            'product_id' => $product->id,
            'sku' => 'SLR-TEST-'.$product->id.'-'.Str::upper(Str::random(6)),
            'size' => 'M',
            'color' => 'Ivory',
            'stock_on_hand' => 5,
            'stock_reserved' => 0,
            'is_active' => true,
            'is_legacy_unallocated' => false,
        ], $variantAttributes));

        return [
            $product->fresh(['category', 'variants']),
            $variant->fresh(['product.category']),
        ];
    }

    private function createUserWithRole(string $roleName, array $attributes): User
    {
        $role = Role::query()->firstOrCreate(['name' => $roleName]);
        $user = User::factory()->create($attributes);
        $user->roles()->attach($role);

        return $user;
    }
}
