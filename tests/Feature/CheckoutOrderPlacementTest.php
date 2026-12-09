<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Address;
use App\Models\Cart;
use App\Models\IdempotencyKey;
use App\Models\InventoryMovement;
use App\Models\InventoryReservation;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\Cart\CartService;
use App\Services\Inventory\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class CheckoutOrderPlacementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('commerce.shipping_fee', '10000.00');
    }

    public function test_unverified_active_customer_can_place_order_with_unique_number_snapshots_and_reservation(): void
    {
        $customer = $this->createCustomerUser(['email_verified_at' => null]);
        $address = $this->createAddress($customer);
        [$product, $variant] = $this->createPublishedProduct(
            ['name' => 'Linen Overshirt', 'base_price' => '250000.00'],
            ['sku' => 'SLR-LINEN-M', 'size' => 'M', 'color' => 'Stone', 'stock_on_hand' => 5],
        );

        app(CartService::class)->addItem($customer, $variant->getKey(), 2);

        $response = $this->actingAs($customer)->post(route('checkout.store'), [
            'address_id' => $address->getKey(),
            'idempotency_key' => (string) Str::uuid(),
            'subtotal' => '1.00',
            'shipping_fee' => '0.00',
            'total' => '1.00',
        ]);

        $order = Order::query()->firstOrFail();

        $response->assertRedirect(route('orders.confirmation', $order));
        $this->assertMatchesRegularExpression('/^SEL-\d{8}-\d{6}$/', $order->order_number);
        $this->assertSame(OrderStatus::PendingPayment, $order->status);
        $this->assertSame('500000.00', $order->subtotal);
        $this->assertSame('10000.00', $order->shipping_fee);
        $this->assertSame('510000.00', $order->total);
        $this->assertTrue($order->expires_at->greaterThan(now()->addHours(23)));

        $orderItem = OrderItem::query()->where('order_id', $order->id)->firstOrFail();
        $this->assertSame('Linen Overshirt', $orderItem->product_name);
        $this->assertSame('SLR-LINEN-M', $orderItem->sku);
        $this->assertSame('M / Stone', $orderItem->variant_label);
        $this->assertSame('250000.00', $orderItem->unit_price);
        $this->assertSame(2, $orderItem->quantity);
        $this->assertSame('500000.00', $orderItem->subtotal);

        $this->assertSame(5, $variant->fresh()->stock_on_hand);
        $this->assertSame(2, $variant->fresh()->stock_reserved);
        $this->assertSame(3, $variant->fresh()->available_stock);

        $reservation = InventoryReservation::query()->firstOrFail();
        $this->assertSame($order->id, $reservation->order_id);
        $this->assertSame($orderItem->id, $reservation->order_item_id);
        $this->assertSame(2, $reservation->quantity);
        $this->assertSame('active', $reservation->status);

        $movement = InventoryMovement::query()->firstOrFail();
        $this->assertSame('reserved', $movement->movement_type);
        $this->assertSame(0, $movement->stock_on_hand_delta);
        $this->assertSame(2, $movement->stock_reserved_delta);
        $this->assertSame($order->id, $movement->order_id);
        $this->assertSame($reservation->id, $movement->reservation_id);

        $cart = Cart::query()->firstOrFail();
        $this->assertSame(Cart::STATUS_CONVERTED, $cart->status);
        $this->assertNull($cart->active_user_id);

        $address->forceFill(['recipient_name' => 'Changed Name', 'city' => 'Bandung'])->save();
        $product->forceFill(['name' => 'Renamed Product', 'base_price' => '999000.00'])->save();
        $variant->forceFill(['sku' => 'CHANGED-SKU'])->save();

        $order->refresh();
        $orderItem->refresh();
        $this->assertSame('Ayu Lestari', $order->shipping_address_snapshot['recipient_name']);
        $this->assertSame('Jakarta Selatan', $order->shipping_address_snapshot['city']);
        $this->assertSame('Linen Overshirt', $orderItem->product_name);
        $this->assertSame('SLR-LINEN-M', $orderItem->sku);
        $this->assertSame('250000.00', $orderItem->unit_price);

        $this->actingAs($customer)
            ->get(route('orders.confirmation', $order))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Pending payment')
            ->assertSee('Rp 500.000')
            ->assertSee('Rp 10.000')
            ->assertSee('Rp 510.000')
            ->assertDontSee('Pay now');
    }

    public function test_shipping_fee_uses_server_configuration(): void
    {
        config()->set('commerce.shipping_fee', '25000.00');

        $customer = $this->createCustomerUser();
        $address = $this->createAddress($customer);
        [, $variant] = $this->createPublishedProduct(['base_price' => '100000.00'], ['stock_on_hand' => 3]);
        app(CartService::class)->addItem($customer, $variant->getKey(), 1);

        $this->actingAs($customer)->post(route('checkout.store'), [
            'address_id' => $address->getKey(),
            'idempotency_key' => (string) Str::uuid(),
        ])->assertRedirect();

        $order = Order::query()->firstOrFail();
        $this->assertSame('100000.00', $order->subtotal);
        $this->assertSame('25000.00', $order->shipping_fee);
        $this->assertSame('125000.00', $order->total);
    }

    public function test_checkout_rejects_insufficient_stock_without_creating_order(): void
    {
        $customer = $this->createCustomerUser();
        $address = $this->createAddress($customer);
        [, $variant] = $this->createPublishedProduct([], ['stock_on_hand' => 3]);
        app(CartService::class)->addItem($customer, $variant->getKey(), 3);
        $variant->forceFill(['stock_on_hand' => 1])->save();

        $this->actingAs($customer)->post(route('checkout.store'), [
            'address_id' => $address->getKey(),
            'idempotency_key' => (string) Str::uuid(),
        ])->assertSessionHasErrors('items');

        $this->assertSame(0, Order::query()->count());
        $this->assertSame(0, InventoryReservation::query()->count());
        $this->assertSame(0, InventoryMovement::query()->count());
        $this->assertSame(0, $variant->fresh()->stock_reserved);
    }

    public function test_checkout_rejects_inactive_product_or_variant(): void
    {
        $customer = $this->createCustomerUser();
        $address = $this->createAddress($customer);
        [$product, $variant] = $this->createPublishedProduct([], ['stock_on_hand' => 4]);
        app(CartService::class)->addItem($customer, $variant->getKey(), 1);
        $product->forceFill(['status' => 'draft'])->save();

        $this->actingAs($customer)->post(route('checkout.store'), [
            'address_id' => $address->getKey(),
            'idempotency_key' => (string) Str::uuid(),
        ])->assertSessionHasErrors('items');

        $this->assertSame(0, Order::query()->count());
        $this->assertSame(0, InventoryReservation::query()->count());

        $product->forceFill(['status' => 'active'])->save();
        $variant->forceFill(['is_active' => false])->save();

        $this->actingAs($customer)->post(route('checkout.store'), [
            'address_id' => $address->getKey(),
            'idempotency_key' => (string) Str::uuid(),
        ])->assertSessionHasErrors('items');

        $this->assertSame(0, Order::query()->count());
    }

    public function test_checkout_rejects_another_customers_address(): void
    {
        $customer = $this->createCustomerUser();
        $otherCustomer = $this->createCustomerUser();
        $foreignAddress = $this->createAddress($otherCustomer);
        [, $variant] = $this->createPublishedProduct([], ['stock_on_hand' => 4]);
        app(CartService::class)->addItem($customer, $variant->getKey(), 1);

        $this->actingAs($customer)->post(route('checkout.store'), [
            'address_id' => $foreignAddress->getKey(),
            'idempotency_key' => (string) Str::uuid(),
        ])->assertSessionHasErrors('address_id');

        $this->assertSame(0, Order::query()->count());
        $this->assertSame(0, $variant->fresh()->stock_reserved);
    }

    public function test_checkout_rejects_empty_cart(): void
    {
        $customer = $this->createCustomerUser();
        $address = $this->createAddress($customer);

        $this->actingAs($customer)->post(route('checkout.store'), [
            'address_id' => $address->getKey(),
            'idempotency_key' => (string) Str::uuid(),
        ])->assertSessionHasErrors('cart');

        $this->assertSame(0, Order::query()->count());
    }

    public function test_duplicate_submission_with_same_idempotency_key_returns_existing_order(): void
    {
        $customer = $this->createCustomerUser();
        $address = $this->createAddress($customer);
        [, $variant] = $this->createPublishedProduct([], ['stock_on_hand' => 5]);
        app(CartService::class)->addItem($customer, $variant->getKey(), 2);

        $key = (string) Str::uuid();

        $firstResponse = $this->actingAs($customer)->post(route('checkout.store'), [
            'address_id' => $address->getKey(),
            'idempotency_key' => $key,
        ]);

        $order = Order::query()->firstOrFail();
        $firstResponse->assertRedirect(route('orders.confirmation', $order));

        $secondResponse = $this->actingAs($customer)->post(route('checkout.store'), [
            'address_id' => $address->getKey(),
            'idempotency_key' => $key,
        ]);

        $secondResponse->assertRedirect(route('orders.confirmation', $order));
        $this->assertSame(1, Order::query()->count());
        $this->assertSame(1, InventoryReservation::query()->count());
        $this->assertSame(1, InventoryMovement::query()->count());
        $this->assertSame(2, $variant->fresh()->stock_reserved);
        $this->assertSame(1, IdempotencyKey::query()->count());

        $otherAddress = $this->createAddress($customer, ['label' => 'Office', 'is_default' => false]);

        $this->actingAs($customer)->post(route('checkout.store'), [
            'address_id' => $otherAddress->getKey(),
            'idempotency_key' => $key,
        ])->assertSessionHasErrors('idempotency_key');
    }

    public function test_transaction_rolls_back_completely_when_inventory_reservation_fails(): void
    {
        $customer = $this->createCustomerUser();
        $address = $this->createAddress($customer);
        [, $variant] = $this->createPublishedProduct([], ['stock_on_hand' => 5]);
        app(CartService::class)->addItem($customer, $variant->getKey(), 2);

        $mockInventory = $this->mock(InventoryService::class);
        $mockInventory->shouldReceive('reserveForOrder')
            ->once()
            ->andThrow(new RuntimeException('Simulated reservation failure'));

        $this->withoutExceptionHandling();

        try {
            $this->actingAs($customer)->post(route('checkout.store'), [
                'address_id' => $address->getKey(),
                'idempotency_key' => (string) Str::uuid(),
            ]);
            $this->fail('Expected RuntimeException was not thrown.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated reservation failure', $exception->getMessage());
        }

        $this->assertSame(0, Order::query()->count());
        $this->assertSame(0, OrderItem::query()->count());
        $this->assertSame(0, InventoryReservation::query()->count());
        $this->assertSame(0, InventoryMovement::query()->count());
        $this->assertSame(0, IdempotencyKey::query()->count());
        $this->assertSame(Cart::STATUS_ACTIVE, Cart::query()->firstOrFail()->status);
    }

    public function test_overdue_orders_expire_after_24_hours_and_release_stock_once(): void
    {
        $customer = $this->createCustomerUser();
        $address = $this->createAddress($customer);
        [, $variant] = $this->createPublishedProduct([], ['stock_on_hand' => 5]);
        app(CartService::class)->addItem($customer, $variant->getKey(), 2);

        $this->actingAs($customer)->post(route('checkout.store'), [
            'address_id' => $address->getKey(),
            'idempotency_key' => (string) Str::uuid(),
        ])->assertRedirect();

        $order = Order::query()->firstOrFail();

        Artisan::call('orders:expire');
        $this->assertSame(OrderStatus::PendingPayment, $order->fresh()->status);
        $this->assertSame(2, $variant->fresh()->stock_reserved);

        $order->forceFill(['expires_at' => now()->subMinute()])->save();

        Artisan::call('orders:expire');
        $this->assertSame(OrderStatus::Expired, $order->fresh()->status);
        $this->assertSame(0, $variant->fresh()->stock_reserved);
        $this->assertSame(5, $variant->fresh()->available_stock);

        $reservation = InventoryReservation::query()->firstOrFail();
        $this->assertSame('expired', $reservation->status);
        $this->assertNotNull($reservation->released_at);

        Artisan::call('orders:expire');
        $this->assertSame(0, $variant->fresh()->stock_reserved);
        $this->assertSame(
            1,
            InventoryMovement::query()
                ->where('order_id', $order->id)
                ->where('movement_type', 'release')
                ->count(),
        );
    }

    public function test_customer_cannot_view_another_customers_order(): void
    {
        $owner = $this->createCustomerUser();
        $otherCustomer = $this->createCustomerUser();
        $address = $this->createAddress($owner);
        [, $variant] = $this->createPublishedProduct([], ['stock_on_hand' => 3]);
        app(CartService::class)->addItem($owner, $variant->getKey(), 1);

        $this->actingAs($owner)->post(route('checkout.store'), [
            'address_id' => $address->getKey(),
            'idempotency_key' => (string) Str::uuid(),
        ])->assertRedirect();

        $order = Order::query()->firstOrFail();

        $this->actingAs($owner)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee($order->order_number);

        $this->actingAs($otherCustomer)
            ->get(route('orders.show', $order))
            ->assertForbidden();

        $this->actingAs($otherCustomer)
            ->get(route('orders.confirmation', $order))
            ->assertForbidden();
    }

    public function test_shop_and_cart_provide_checkout_access_only_when_cart_has_items(): void
    {
        $customer = $this->createCustomerUser();
        [$product, $variant] = $this->createPublishedProduct([], ['stock_on_hand' => 5]);

        $this->actingAs($customer)
            ->get(route('cart.index'))
            ->assertOk()
            ->assertDontSee('Proceed to Checkout');

        $this->actingAs($customer)
            ->get(route('catalog.index'))
            ->assertOk()
            ->assertDontSee('Proceed to Checkout');

        $this->actingAs($customer)
            ->post(route('cart.items.store'), [
                'variant_id' => $variant->getKey(),
                'quantity' => 1,
            ])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('status', 'Added to your cart.');

        $this->actingAs($customer)
            ->get(route('cart.index'))
            ->assertOk()
            ->assertSee('Proceed to Checkout')
            ->assertSee(route('checkout.review'), false);

        $this->actingAs($customer)
            ->get(route('catalog.index'))
            ->assertOk()
            ->assertSee('View Cart')
            ->assertSee('Proceed to Checkout')
            ->assertSee(route('checkout.review'), false);

        $this->actingAs($customer)
            ->get(route('catalog.show', $product))
            ->assertOk()
            ->assertSee('View Cart')
            ->assertSee('Proceed to Checkout');
    }

    public function test_expiry_does_not_affect_already_confirmed_orders(): void
    {
        $customer = $this->createCustomerUser();
        $address = $this->createAddress($customer);
        [, $variant] = $this->createPublishedProduct([], ['stock_on_hand' => 5]);
        app(CartService::class)->addItem($customer, $variant->getKey(), 2);

        $this->actingAs($customer)->post(route('checkout.store'), [
            'address_id' => $address->getKey(),
            'idempotency_key' => (string) Str::uuid(),
        ])->assertRedirect();

        $order = Order::query()->firstOrFail();
        $order->forceFill([
            'status' => OrderStatus::Confirmed,
            'expires_at' => now()->subMinute(),
        ])->save();

        Artisan::call('orders:expire');

        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->status);
        $this->assertSame(2, $variant->fresh()->stock_reserved);
    }

    public function test_customer_cannot_mutate_order_status_via_http_requests(): void
    {
        $customer = $this->createCustomerUser();
        $address = $this->createAddress($customer);
        [, $variant] = $this->createPublishedProduct([], ['stock_on_hand' => 3]);
        app(CartService::class)->addItem($customer, $variant->getKey(), 1);

        $this->actingAs($customer)->post(route('checkout.store'), [
            'address_id' => $address->getKey(),
            'idempotency_key' => (string) Str::uuid(),
        ])->assertRedirect();

        $order = Order::query()->firstOrFail();

        $this->actingAs($customer)
            ->patch(route('orders.show', $order), ['status' => 'confirmed'])
            ->assertMethodNotAllowed();

        $this->actingAs($customer)
            ->post(route('orders.show', $order), ['status' => 'confirmed'])
            ->assertMethodNotAllowed();

        $this->assertSame(OrderStatus::PendingPayment, $order->fresh()->status);
    }

    public function test_account_page_lists_customer_orders_with_detail_link(): void
    {
        $customer = $this->createCustomerUser();
        $address = $this->createAddress($customer);
        [, $variant] = $this->createPublishedProduct([], ['stock_on_hand' => 3]);
        app(CartService::class)->addItem($customer, $variant->getKey(), 1);

        $this->actingAs($customer)->post(route('checkout.store'), [
            'address_id' => $address->getKey(),
            'idempotency_key' => (string) Str::uuid(),
        ])->assertRedirect();

        $order = Order::query()->firstOrFail();

        $this->actingAs($customer)
            ->get(route('account.index'))
            ->assertOk()
            ->assertSee('Your orders')
            ->assertSee($order->order_number)
            ->assertSee(route('orders.show', $order), false);
    }

    private function createAddress(User $user, array $overrides = []): Address
    {
        return Address::query()->create(array_merge([
            'user_id' => $user->getKey(),
            'label' => 'Home',
            'recipient_name' => 'Ayu Lestari',
            'phone' => '081234567890',
            'address_line' => 'Jl. Contoh No. 1',
            'province' => 'DKI Jakarta',
            'city' => 'Jakarta Selatan',
            'district' => 'Kebayoran Baru',
            'subdistrict' => 'Senayan',
            'postal_code' => '12110',
            'country_code' => 'ID',
            'is_default' => true,
        ], $overrides));
    }
}
