<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MySqlConstraintTest extends TestCase
{
    use RefreshDatabase;

    public function test_phase_two_columns_and_unique_cart_guard_exist_on_mysql(): void
    {
        $this->requireMySql();

        $this->assertTrue(Schema::hasColumns('users', ['phone', 'status']));
        $this->assertTrue(Schema::hasTable('addresses'));
        $this->assertTrue(Schema::hasColumns('cart_items', ['quantity', 'unit_price_snapshot']));

        $user = $this->createCustomerUser();

        Cart::query()->create([
            'user_id' => $user->id,
            'active_user_id' => $user->id,
            'status' => Cart::STATUS_ACTIVE,
            'currency' => 'IDR',
        ]);

        try {
            Cart::query()->create([
                'user_id' => $user->id,
                'active_user_id' => $user->id,
                'status' => Cart::STATUS_ACTIVE,
                'currency' => 'IDR',
            ]);

            $this->fail('Expected the database to reject a second active cart for the same customer.');
        } catch (UniqueConstraintViolationException) {
            $this->assertSame(1, Cart::query()->where('user_id', $user->id)->count());
        }
    }

    public function test_cart_item_unique_constraint_is_enforced_on_mysql(): void
    {
        $this->requireMySql();

        $user = $this->createCustomerUser();
        [, $variant] = $this->createPublishedProduct([], ['stock_on_hand' => 5]);
        $cart = Cart::query()->create([
            'user_id' => $user->id,
            'active_user_id' => $user->id,
            'status' => Cart::STATUS_ACTIVE,
            'currency' => 'IDR',
        ]);

        CartItem::query()->create([
            'cart_id' => $cart->id,
            'product_variant_id' => $variant->id,
            'quantity' => 1,
            'unit_price_snapshot' => $variant->effective_price,
        ]);

        try {
            CartItem::query()->create([
                'cart_id' => $cart->id,
                'product_variant_id' => $variant->id,
                'quantity' => 2,
                'unit_price_snapshot' => $variant->effective_price,
            ]);

            $this->fail('Expected the database to reject a duplicate cart line.');
        } catch (UniqueConstraintViolationException) {
            $this->assertSame(
                1,
                CartItem::query()
                    ->where('cart_id', $cart->id)
                    ->where('product_variant_id', $variant->id)
                    ->count(),
            );
        }
    }

    private function requireMySql(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            $this->markTestSkipped('MySQL-specific constraint test; default test suite uses SQLite in memory.');
        }
    }
}
