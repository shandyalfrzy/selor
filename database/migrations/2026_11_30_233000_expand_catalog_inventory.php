<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->softDeletes();
            $table->index(['is_active', 'sort_order']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->decimal('base_price', 12, 2)->default(0)->after('description');
            $table->string('status', 24)->default('active')->after('base_price');
            $table->timestamp('published_at')->nullable()->after('status');
            $table->string('seo_title', 180)->nullable()->after('published_at');
            $table->string('seo_description', 320)->nullable()->after('seo_title');
            $table->softDeletes();
            $table->index(['status', 'published_at']);
        });

        DB::table('products')->update([
            'base_price' => DB::raw('price'),
            'published_at' => DB::raw('COALESCE(published_at, created_at)'),
        ]);

        Schema::table('products', function (Blueprint $table) {
            $table->string('size', 100)->nullable()->change();
            $table->string('color', 100)->nullable()->change();
        });

        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->string('sku', 80)->unique();
            $table->string('size', 50)->nullable();
            $table->string('color', 80)->nullable();
            $table->json('option_values')->nullable();
            $table->decimal('price_override', 12, 2)->nullable();
            $table->unsignedInteger('stock_on_hand')->default(0);
            $table->unsignedInteger('stock_reserved')->default(0);
            $table->unsignedInteger('weight_grams')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_legacy_unallocated')->default(false);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['product_id', 'is_active', 'is_legacy_unallocated'], 'variants_product_sellable_index');
        });

        Schema::create('product_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained()->nullOnDelete();
            $table->string('disk', 40);
            $table->string('path', 500);
            $table->string('alt_text', 250);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['product_id', 'is_primary', 'sort_order'], 'images_product_primary_order_index');
            $table->index('path');
        });

        Schema::create('inventory_reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_variant_id')->constrained()->restrictOnDelete();
            // order_item_id and order_id are linked in the Phase 3 migration.
            $table->unsignedBigInteger('order_item_id')->nullable()->unique();
            $table->unsignedBigInteger('order_id')->nullable();
            $table->unsignedInteger('quantity');
            $table->string('status', 24)->default('active');
            $table->string('idempotency_key', 100)->nullable()->unique();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('captured_at')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'expires_at']);
        });

        Schema::create('inventory_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_variant_id')->constrained()->restrictOnDelete();
            $table->foreignId('reservation_id')->nullable()->constrained('inventory_reservations')->nullOnDelete();
            // order_id is linked in the Phase 3 migration.
            $table->unsignedBigInteger('order_id')->nullable();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('movement_type', 32);
            $table->unsignedInteger('quantity');
            $table->integer('stock_on_hand_delta');
            $table->integer('stock_reserved_delta')->default(0);
            $table->string('idempotency_key', 140)->unique();
            $table->string('reference', 100)->nullable();
            $table->text('reason');
            $table->timestamp('created_at')->useCurrent();
            $table->index(['product_variant_id', 'created_at'], 'movements_variant_created_index');
        });
    }

    public function down(): void
    {
        if (DB::table('products')->where(function ($query) {
            $query->whereNull('size')->orWhereNull('color');
        })->exists()) {
            throw new \RuntimeException('Cannot roll back catalog schema while product size or color is null.');
        }

        $inventoryTablesContainData = DB::table('product_variants')->exists()
            || DB::table('product_images')->exists()
            || DB::table('inventory_reservations')->exists()
            || DB::table('inventory_movements')->exists();
        $catalogMetadataWasChanged = DB::table('categories')
            ->where('is_active', false)
            ->orWhere('sort_order', '!=', 0)
            ->orWhereNotNull('deleted_at')
            ->exists()
            || DB::table('products')
                ->where('status', '!=', 'active')
                ->orWhereNotNull('deleted_at')
                ->orWhereNotNull('seo_title')
                ->orWhereNotNull('seo_description')
                ->orWhereColumn('base_price', '!=', 'price')
                ->orWhereColumn('published_at', '!=', 'created_at')
                ->exists();

        if ($inventoryTablesContainData || $catalogMetadataWasChanged) {
            throw new \RuntimeException(
                'Cannot roll back catalog migration while variant/image/inventory data or non-default catalog metadata exists. Back up and use a reviewed recovery migration.',
            );
        }

        Schema::dropIfExists('inventory_movements');
        Schema::dropIfExists('inventory_reservations');
        Schema::dropIfExists('product_images');
        Schema::dropIfExists('product_variants');

        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex('products_status_published_at_index');
            $table->dropSoftDeletes();
            $table->dropColumn(['base_price', 'status', 'published_at', 'seo_title', 'seo_description']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->string('size', 100)->nullable(false)->change();
            $table->string('color', 100)->nullable(false)->change();
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->dropIndex('categories_is_active_sort_order_index');
            $table->dropSoftDeletes();
            $table->dropColumn(['is_active', 'sort_order']);
        });
    }
};
