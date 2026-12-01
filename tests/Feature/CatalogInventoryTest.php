<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Services\Catalog\LegacyCatalogBackfill;
use App\Services\Catalog\ProductVariantSku;
use App\Services\Inventory\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CatalogInventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_inventory_migration_can_roll_back_and_reapply_on_sqlite(): void
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            $this->markTestSkipped(
                'SQLite-scoped rollback test; on MySQL the Phase 2 foreign keys require a Phase 2 rollback first.',
            );
        }

        $migration = require database_path('migrations/2026_11_30_233000_expand_catalog_inventory.php');

        $migration->down();
        $this->assertFalse(Schema::hasTable('product_variants'));
        $this->assertFalse(Schema::hasColumn('products', 'base_price'));

        $migration->up();
        $this->assertTrue(Schema::hasTable('product_variants'));
        $this->assertTrue(Schema::hasTable('inventory_movements'));
        $this->assertTrue(Schema::hasColumn('products', 'base_price'));
    }

    public function test_catalog_migration_refuses_data_destructive_rollback(): void
    {
        $product = $this->makeProduct();
        $variant = $this->makeVariant($product, 'size-s', 'S');
        $migration = require database_path('migrations/2026_11_30_233000_expand_catalog_inventory.php');

        try {
            $migration->down();
            $this->fail('Expected catalog rollback to reject existing variant data.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('Cannot roll back catalog migration', $exception->getMessage());
        }

        $this->assertTrue(Schema::hasTable('product_variants'));
        $this->assertDatabaseHas('product_variants', ['id' => $variant->id]);
    }

    public function test_legacy_backfill_preserves_aggregate_stock_and_is_idempotent(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('products/legacy.jpg', 'image');
        $product = $this->makeProduct([
            'stock' => 11,
            'size' => 'S, M, M',
            'image' => 'products/legacy.jpg',
        ]);
        $backfill = app(LegacyCatalogBackfill::class);

        $this->assertSame(2, $backfill->preview($product)['size_variants']);

        $firstRun = $backfill->backfill($product);
        $secondRun = $backfill->backfill($product);

        $variants = ProductVariant::query()->where('product_id', $product->id)->get();
        $legacy = $variants->firstWhere('is_legacy_unallocated', true);
        $sizeVariants = $variants->where('is_legacy_unallocated', false);

        $this->assertSame(3, $firstRun['variants_created']);
        $this->assertSame(0, $secondRun['variants_created']);
        $this->assertSame(11, $legacy->stock_on_hand);
        $this->assertFalse($legacy->is_active);
        $this->assertSame(0, $sizeVariants->sum('stock_on_hand'));
        $this->assertSame(1, InventoryMovement::query()->where('movement_type', 'opening_balance')->count());
        $this->assertSame(1, ProductImage::query()->where('product_id', $product->id)->count());
        Storage::disk('public')->assertExists('products/legacy.jpg');
    }

    public function test_backfill_refuses_ambiguous_color_values(): void
    {
        $product = $this->makeProduct(['color' => 'Ivory, Black']);
        $backfill = app(LegacyCatalogBackfill::class);

        $this->assertNotEmpty($backfill->preview($product)['issues']);
        $this->expectException(\RuntimeException::class);
        $backfill->backfill($product);
    }

    public function test_backfill_rejects_existing_sellable_stock_without_a_legacy_bucket(): void
    {
        $product = $this->makeProduct(['stock' => 5]);
        $this->makeVariant($product, 'size-s', 'S', 5);
        $backfill = app(LegacyCatalogBackfill::class);

        $this->assertNotEmpty($backfill->preview($product)['issues']);
        $this->expectException(\RuntimeException::class);
        $backfill->backfill($product);
    }

    public function test_backfill_reuses_existing_size_variant_after_product_color_edit(): void
    {
        $product = $this->makeProduct(['stock' => 7, 'size' => 'S, M']);
        $variant = ProductVariant::query()->create([
            'product_id' => $product->id,
            'sku' => app(ProductVariantSku::class)->forSize($product, 'S', 'Ivory'),
            'size' => 'S',
            'color' => 'Ivory',
            'stock_on_hand' => 0,
            'stock_reserved' => 0,
            'is_active' => true,
        ]);
        $product->update(['color' => 'Black']);
        $variant->update(['color' => 'Black']);

        app(LegacyCatalogBackfill::class)->backfill($product);

        $this->assertSame(3, ProductVariant::query()->where('product_id', $product->id)->count());
        $this->assertSame('Black', $variant->fresh()->color);
    }

    public function test_legacy_stock_allocation_is_atomic_conserves_total_and_is_idempotent(): void
    {
        $product = $this->makeProduct(['stock' => 10]);
        $legacy = $this->makeVariant($product, 'legacy', null, 10, true);
        $small = $this->makeVariant($product, 'size-s', 'S');
        $medium = $this->makeVariant($product, 'size-m', 'M');
        $admin = $this->createAdminUser();
        $inventory = app(InventoryService::class);
        $idempotencyKey = (string) Str::uuid();
        $allocations = [$small->id => 3, $medium->id => 4];

        $movements = $inventory->allocateLegacyStock(
            $legacy,
            $allocations,
            'Confirmed count by size',
            'COUNT-001',
            $idempotencyKey,
            $admin->id,
        );
        $retry = $inventory->allocateLegacyStock(
            $legacy,
            $allocations,
            'Confirmed count by size',
            'COUNT-001',
            $idempotencyKey,
            $admin->id,
        );

        $this->assertCount(3, $movements);
        $this->assertCount(3, $retry);
        $this->assertSame(3, $small->fresh()->stock_on_hand);
        $this->assertSame(4, $medium->fresh()->stock_on_hand);
        $this->assertSame(3, $legacy->fresh()->stock_on_hand);
        $this->assertSame(10, $product->fresh()->stock);
        $this->assertSame(3, InventoryMovement::query()->count());
    }

    public function test_allocation_rejects_excess_quantity_without_partial_changes(): void
    {
        $product = $this->makeProduct(['stock' => 5]);
        $legacy = $this->makeVariant($product, 'legacy', null, 5, true);
        $small = $this->makeVariant($product, 'size-s', 'S');
        $admin = $this->createAdminUser();

        try {
            app(InventoryService::class)->allocateLegacyStock(
                $legacy,
                [$small->id => 6],
                'Oversized allocation',
                null,
                (string) Str::uuid(),
                $admin->id,
            );
            $this->fail('Expected an over-allocation to be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('allocations', $exception->errors());
        }

        $this->assertSame(5, $legacy->fresh()->stock_on_hand);
        $this->assertSame(0, $small->fresh()->stock_on_hand);
        $this->assertDatabaseCount('inventory_movements', 0);
    }

    public function test_stock_adjustment_cannot_reduce_stock_below_reservations(): void
    {
        $product = $this->makeProduct(['stock' => 5]);
        $variant = $this->makeVariant($product, 'size-s', 'S', 5);
        $variant->update(['stock_reserved' => 4]);
        $admin = $this->createAdminUser();

        try {
            app(InventoryService::class)->adjustStock(
                $variant,
                'decrease',
                2,
                'Physical count',
                null,
                (string) Str::uuid(),
                $admin->id,
            );
            $this->fail('Expected an adjustment below reservations to be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('quantity', $exception->errors());
        }

        $this->assertSame(5, $variant->fresh()->stock_on_hand);
        $this->assertDatabaseCount('inventory_movements', 0);
    }

    public function test_admin_inventory_page_and_adjustment_route_are_connected_to_the_ledger(): void
    {
        $product = $this->makeProduct(['stock' => 6]);
        $this->makeVariant($product, 'legacy', null, 6, true);
        $variant = $this->makeVariant($product, 'size-s', 'S');
        $admin = $this->createAdminUser();
        $this->actingAs($admin)
            ->get(route('admin.products.inventory.show', $product))
            ->assertOk()
            ->assertSee('Legacy stock — unallocated')
            ->assertSee('Movement history');

        $this->post(route('admin.products.inventory.adjustments.store', $product), [
            'variant_id' => $variant->id,
            'direction' => 'increase',
            'quantity' => 2,
            'reason' => 'Verified supplier receipt',
            'reference' => 'RECEIPT-10',
            'idempotency_key' => (string) Str::uuid(),
        ])
            ->assertRedirect(route('admin.products.inventory.show', $product))
            ->assertSessionHasNoErrors();

        $this->assertSame(2, $variant->fresh()->stock_on_hand);
        $this->assertSame(8, $product->fresh()->stock);
        $this->assertDatabaseHas('inventory_movements', [
            'product_variant_id' => $variant->id,
            'actor_user_id' => $admin->id,
            'movement_type' => 'restock',
            'stock_on_hand_delta' => 2,
            'reference' => 'RECEIPT-10',
        ]);
    }

    public function test_public_catalog_only_lists_published_products_with_active_size_variants(): void
    {
        $product = $this->makeProduct(['name' => 'Public Linen Shirt']);
        $this->makeVariant($product, 'linen-s', 'S', 3);
        $draft = $this->makeProduct(['name' => 'Unpublished Sample', 'status' => 'draft']);
        $this->makeVariant($draft, 'draft-s', 'S', 5);

        $this->get(route('catalog.index', ['q' => 'Linen']))
            ->assertOk()
            ->assertSee('Public Linen Shirt')
            ->assertDontSee('Unpublished Sample');

        $this->get(route('catalog.show', $product))
            ->assertOk()
            ->assertSee('Choose a size')
            ->assertSee('Public Linen Shirt');

        $this->get(route('catalog.show', $draft))->assertNotFound();
    }

    private function makeProduct(array $overrides = []): Product
    {
        $category = Category::query()->create([
            'name' => 'Essentials',
            'slug' => 'essentials-'.Str::lower(Str::random(6)),
        ]);

        return Product::query()->create([
            'category_id' => $category->id,
            'name' => 'Essential Tee '.Str::upper(Str::random(5)),
            'slug' => 'essential-tee-'.Str::lower(Str::random(8)),
            'description' => 'A considered everyday piece.',
            'price' => 189000,
            'base_price' => 189000,
            'stock' => 0,
            'size' => 'S, M, L',
            'color' => 'Ivory',
            'status' => 'active',
            'published_at' => now(),
            ...$overrides,
        ]);
    }

    private function makeVariant(
        Product $product,
        string $skuSuffix,
        ?string $size,
        int $stock = 0,
        bool $legacy = false,
    ): ProductVariant {
        return ProductVariant::query()->create([
            'product_id' => $product->id,
            'sku' => 'TEST-'.$product->id.'-'.$skuSuffix,
            'size' => $size,
            'color' => $legacy ? null : 'Ivory',
            'stock_on_hand' => $stock,
            'stock_reserved' => 0,
            'is_active' => ! $legacy,
            'is_legacy_unallocated' => $legacy,
        ]);
    }
}
