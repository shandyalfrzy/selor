<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Address;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\Orders\DailyOrderNumberAllocator;
use App\Services\Orders\OrderSnapshotFactory;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderDomainFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_and_item_relationships_and_casts_are_available(): void
    {
        $customer = $this->createCustomerUser();
        $address = $this->createAddress($customer->id);
        [$product, $variant] = $this->createPublishedProduct();
        $order = $this->createOrder($customer->id, $address);
        $item = $order->items()->create(app(OrderSnapshotFactory::class)->item($variant, 2));

        $this->assertTrue($order->customer->is($customer));
        $this->assertTrue($order->shippingAddress->is($address));
        $this->assertTrue($address->orders->first()->is($order));
        $this->assertTrue($order->items->first()->is($item));
        $this->assertTrue($item->order->is($order));
        $this->assertTrue($item->product->is($product));
        $this->assertTrue($item->productVariant->is($variant));
        $this->assertSame(OrderStatus::PendingPayment, $order->status);
        $this->assertSame('150000.00', $order->subtotal);
        $this->assertSame('10000.00', $order->shipping_fee);
        $this->assertSame('160000.00', $order->total);
        $this->assertSame('150000.00', $item->unit_price);
        $this->assertSame('300000.00', $item->subtotal);
        $this->assertInstanceOf(Carbon::class, $order->expires_at);
        $this->assertIsArray($order->shipping_address_snapshot);
    }

    public function test_address_and_item_snapshots_do_not_change_with_source_records(): void
    {
        $customer = $this->createCustomerUser();
        $address = $this->createAddress($customer->id);
        [$product, $variant] = $this->createPublishedProduct();
        $snapshotFactory = app(OrderSnapshotFactory::class);
        $addressSnapshot = $snapshotFactory->address($address);
        $itemSnapshot = $snapshotFactory->item($variant, 2);
        $order = $this->createOrder($customer->id, $address, [
            'shipping_address_snapshot' => $addressSnapshot,
        ]);
        $item = $order->items()->create($itemSnapshot);

        $address->update(['recipient_name' => 'Changed Recipient', 'address_line' => 'Changed address']);
        $product->update(['name' => 'Changed product', 'base_price' => 999999]);
        $variant->update(['sku' => 'CHANGED-SKU', 'price_override' => 1]);

        $this->assertSame('Recipient One', $order->fresh()->shipping_address_snapshot['recipient_name']);
        $this->assertSame('Jl. Snapshot No. 1', $order->fresh()->shipping_address_snapshot['address_line']);
        $this->assertSame('Test Piece', $item->fresh()->product_name);
        $this->assertSame($itemSnapshot['sku'], $item->fresh()->sku);
        $this->assertSame('CHANGED-SKU', $variant->fresh()->sku);
        $this->assertSame('300000.00', $item->fresh()->subtotal);

        $address->forceDelete();
        $this->assertNull($order->fresh()->shipping_address_id);
        $this->assertSame('Recipient One', $order->fresh()->shipping_address_snapshot['recipient_name']);

        $variant->forceDelete();
        $product->forceDelete();

        $this->assertNull($item->fresh()->product_variant_id);
        $this->assertNull($item->fresh()->product_id);
        $this->assertSame('Test Piece', $item->fresh()->product_name);
        $this->assertSame('150000.00', $item->fresh()->unit_price);
    }

    public function test_daily_order_numbers_follow_the_required_format_and_sequence(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-01 12:00:00', 'UTC'));

        try {
            $allocator = app(DailyOrderNumberAllocator::class);

            $this->assertSame('SEL-20261201-000001', $allocator->allocate());
            $this->assertSame('SEL-20261201-000002', $allocator->allocate());
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_daily_order_numbers_reset_for_a_different_business_date(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-01 23:59:59', 'UTC'));

        try {
            $allocator = app(DailyOrderNumberAllocator::class);
            $this->assertSame('SEL-20261201-000001', $allocator->allocate());

            Carbon::setTestNow(Carbon::parse('2026-12-02 00:00:01', 'UTC'));
            $this->assertSame('SEL-20261202-000001', $allocator->allocate());
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_order_foreign_keys_and_unique_constraints_reject_invalid_records(): void
    {
        $customer = $this->createCustomerUser();
        $address = $this->createAddress($customer->id);
        $order = $this->createOrder($customer->id, $address);

        try {
            Order::query()->create([
                'user_id' => 999999,
                'order_number' => 'SEL-20261201-000002',
                'status' => OrderStatus::PendingPayment,
                'subtotal' => '0.00',
                'shipping_fee' => '10000.00',
                'total' => '10000.00',
                'shipping_address_snapshot' => [],
                'expires_at' => now()->addDay(),
            ]);
            $this->fail('Expected the customer foreign key to reject an unknown user.');
        } catch (QueryException) {
            $this->assertDatabaseCount('orders', 1);
        }

        $this->expectException(QueryException::class);
        $this->createOrder($customer->id, $address, ['order_number' => $order->order_number]);
    }

    public function test_sequence_exhaustion_fails_without_changing_the_approved_format(): void
    {
        \DB::table('order_number_sequences')->insert([
            'business_date' => '2026-12-01',
            'last_value' => 999999,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        Carbon::setTestNow(Carbon::parse('2026-12-01 12:00:00', 'UTC'));

        try {
            $this->expectException(\OverflowException::class);
            app(DailyOrderNumberAllocator::class)->allocate();
        } finally {
            Carbon::setTestNow();
        }
    }

    private function createAddress(int $userId): Address
    {
        return Address::query()->create([
            'user_id' => $userId,
            'label' => 'Home',
            'recipient_name' => 'Recipient One',
            'phone' => '081234567890',
            'address_line' => 'Jl. Snapshot No. 1',
            'province' => 'DKI Jakarta',
            'city' => 'Jakarta Selatan',
            'district' => 'Kebayoran Baru',
            'postal_code' => '12110',
            'country_code' => 'ID',
            'is_default' => true,
        ]);
    }

    private function createOrder(int $userId, Address $address, array $overrides = []): Order
    {
        return Order::query()->create(array_merge([
            'user_id' => $userId,
            'order_number' => 'SEL-20261201-'.str_pad((string) random_int(3, 999999), 6, '0', STR_PAD_LEFT),
            'status' => OrderStatus::PendingPayment,
            'currency' => 'IDR',
            'subtotal' => '150000.00',
            'shipping_fee' => '10000.00',
            'total' => '160000.00',
            'shipping_address_id' => $address->id,
            'shipping_address_snapshot' => app(OrderSnapshotFactory::class)->address($address),
            'expires_at' => now()->addDay(),
        ], $overrides));
    }
}
