<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('order_number', 19)->unique();
            $table->string('status', 32)->default('pending_payment');
            $table->char('currency', 3)->default('IDR');
            $table->decimal('subtotal', 12, 2);
            $table->decimal('shipping_fee', 12, 2);
            $table->decimal('total', 12, 2);
            $table->foreignId('shipping_address_id')->nullable()->constrained('addresses')->nullOnDelete();
            $table->json('shipping_address_snapshot');
            $table->timestamp('expires_at');
            $table->timestamps();

            $table->index(['user_id', 'created_at'], 'orders_user_created_index');
            $table->index(['status', 'expires_at'], 'orders_status_expires_index');
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_name', 150);
            $table->string('sku', 80);
            $table->string('variant_label', 180);
            $table->decimal('unit_price', 12, 2);
            $table->unsignedInteger('quantity');
            $table->decimal('subtotal', 12, 2);
            $table->timestamps();

            $table->index(['order_id', 'id'], 'order_items_order_id_index');
        });

        Schema::create('order_number_sequences', function (Blueprint $table) {
            $table->date('business_date')->primary();
            $table->unsignedInteger('last_value')->default(0);
            $table->timestamps();
        });

        Schema::create('idempotency_keys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('operation', 80);
            $table->string('key', 100);
            $table->char('request_hash', 64);
            $table->string('resource_type', 80)->nullable();
            $table->unsignedBigInteger('resource_id')->nullable();
            $table->string('status', 24)->default('processing');
            $table->timestamp('expires_at');
            $table->timestamps();

            $table->unique(['user_id', 'operation', 'key'], 'idempotency_user_operation_key_unique');
            $table->index('expires_at', 'idempotency_expires_index');
        });

        Schema::table('inventory_reservations', function (Blueprint $table) {
            $table->foreign('order_id', 'inventory_reservations_order_id_foreign')
                ->references('id')->on('orders')->nullOnDelete();
            $table->foreign('order_item_id', 'inventory_reservations_order_item_id_foreign')
                ->references('id')->on('order_items')->nullOnDelete();
        });

        Schema::table('inventory_movements', function (Blueprint $table) {
            $table->foreign('order_id', 'inventory_movements_order_id_foreign')
                ->references('id')->on('orders')->nullOnDelete();
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE orders
                ADD CONSTRAINT orders_subtotal_nonnegative CHECK (subtotal >= 0),
                ADD CONSTRAINT orders_shipping_fee_nonnegative CHECK (shipping_fee >= 0),
                ADD CONSTRAINT orders_total_nonnegative CHECK (total >= 0),
                ADD CONSTRAINT orders_total_matches_components CHECK (total = subtotal + shipping_fee),
                ADD CONSTRAINT orders_status_valid CHECK (status IN ('pending_payment', 'confirmed', 'processing', 'shipped', 'completed', 'cancelled', 'expired', 'payment_review'))");
            DB::statement("ALTER TABLE order_items
                ADD CONSTRAINT order_items_unit_price_nonnegative CHECK (unit_price >= 0),
                ADD CONSTRAINT order_items_quantity_positive CHECK (quantity > 0),
                ADD CONSTRAINT order_items_subtotal_nonnegative CHECK (subtotal >= 0),
                ADD CONSTRAINT order_items_subtotal_matches_line CHECK (subtotal = unit_price * quantity)");
            DB::statement('ALTER TABLE order_number_sequences ADD CONSTRAINT order_sequences_six_digit_limit CHECK (`last_value` <= 999999)');
            DB::statement("ALTER TABLE idempotency_keys ADD CONSTRAINT idempotency_status_valid CHECK (status IN ('processing', 'completed', 'failed'))");
        }
    }

    public function down(): void
    {
        Schema::table('inventory_movements', function (Blueprint $table) {
            $table->dropForeign('inventory_movements_order_id_foreign');
        });

        Schema::table('inventory_reservations', function (Blueprint $table) {
            $table->dropForeign('inventory_reservations_order_item_id_foreign');
            $table->dropForeign('inventory_reservations_order_id_foreign');
        });

        Schema::dropIfExists('idempotency_keys');
        Schema::dropIfExists('order_number_sequences');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
