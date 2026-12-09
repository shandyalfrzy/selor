<?php

namespace App\Services\Checkout;

use App\Enums\OrderStatus;
use App\Models\Address;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\IdempotencyKey;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Inventory\InventoryService;
use App\Services\Orders\DailyOrderNumberAllocator;
use App\Services\Orders\OrderSnapshotFactory;
use App\Services\Orders\OrderTotalsCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PlaceOrderService
{
    public const OPERATION = 'checkout.place_order';

    public function __construct(
        private readonly DailyOrderNumberAllocator $orderNumberAllocator,
        private readonly OrderSnapshotFactory $snapshotFactory,
        private readonly OrderTotalsCalculator $totalsCalculator,
        private readonly InventoryService $inventoryService,
    ) {}

    public function placeOrder(User $customer, int $addressId, string $idempotencyKey): Order
    {
        if (! $customer->isCustomer()) {
            throw ValidationException::withMessages([
                'checkout' => 'An active customer account is required to place an order.',
            ]);
        }

        $trimmedKey = trim($idempotencyKey);

        if ($trimmedKey === '' || strlen($trimmedKey) > 100) {
            throw ValidationException::withMessages([
                'idempotency_key' => 'A valid checkout submission key is required.',
            ]);
        }

        $requestHash = hash('sha256', json_encode([
            'address_id' => $addressId,
        ], JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($customer, $addressId, $trimmedKey, $requestHash): Order {
            $now = CarbonImmutable::now();
            $idempotencyRecord = $this->acquireIdempotencyKey($customer->id, $trimmedKey, $requestHash, $now);

            if ($idempotencyRecord->status === IdempotencyKey::STATUS_COMPLETED && $idempotencyRecord->resource_id !== null) {
                return Order::query()
                    ->with('items')
                    ->findOrFail($idempotencyRecord->resource_id);
            }

            if ($idempotencyRecord->status === IdempotencyKey::STATUS_FAILED) {
                throw ValidationException::withMessages([
                    'checkout' => 'This checkout submission could not be completed. Please review your order and try again.',
                ]);
            }

            $cart = Cart::query()
                ->where('user_id', $customer->id)
                ->where('status', Cart::STATUS_ACTIVE)
                ->lockForUpdate()
                ->first();

            if ($cart === null) {
                throw ValidationException::withMessages([
                    'cart' => 'Your cart is empty.',
                ]);
            }

            $cartItems = CartItem::query()
                ->where('cart_id', $cart->id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($cartItems->isEmpty()) {
                throw ValidationException::withMessages([
                    'cart' => 'Your cart is empty.',
                ]);
            }

            $address = Address::query()
                ->whereKey($addressId)
                ->where('user_id', $customer->id)
                ->lockForUpdate()
                ->first();

            if ($address === null) {
                throw ValidationException::withMessages([
                    'address_id' => 'Select a valid shipping address for your account.',
                ]);
            }

            $variantIds = $cartItems
                ->pluck('product_variant_id')
                ->unique()
                ->sort()
                ->values();

            $variants = ProductVariant::query()
                ->whereIn('id', $variantIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->with(['product.category'])
                ->get()
                ->keyBy('id');

            $itemSnapshots = [];

            foreach ($cartItems as $cartItem) {
                $variant = $variants->get($cartItem->product_variant_id);

                if ($variant === null || ! $variant->isSellable()) {
                    throw ValidationException::withMessages([
                        'items' => 'One or more items in your cart are no longer available for purchase.',
                    ]);
                }

                $availableStock = $variant->available_stock;

                if ($availableStock < $cartItem->quantity) {
                    $productName = $variant->product?->name ?? 'Selected item';
                    throw ValidationException::withMessages([
                        'items' => "Insufficient stock for {$productName}. Only {$availableStock} unit(s) available.",
                    ]);
                }

                $itemSnapshots[] = $this->snapshotFactory->item($variant, $cartItem->quantity);
            }

            $totals = $this->totalsCalculator->calculate($itemSnapshots);
            $expiresAt = $now->addHours(24);
            $orderNumber = $this->orderNumberAllocator->allocate($now);

            $order = Order::query()->create([
                'user_id' => $customer->id,
                'order_number' => $orderNumber,
                'status' => OrderStatus::PendingPayment,
                'currency' => 'IDR',
                'subtotal' => $totals['subtotal'],
                'shipping_fee' => $totals['shipping_fee'],
                'total' => $totals['total'],
                'shipping_address_id' => $address->id,
                'shipping_address_snapshot' => $this->snapshotFactory->address($address),
                'expires_at' => $expiresAt,
            ]);

            $createdItems = [];

            foreach ($itemSnapshots as $snapshot) {
                $createdItems[] = OrderItem::query()->create([
                    'order_id' => $order->id,
                    ...$snapshot,
                ]);
            }

            $this->inventoryService->reserveForOrder($order, $createdItems, $expiresAt, $customer->id);

            $cart->forceFill([
                'status' => Cart::STATUS_CONVERTED,
                'active_user_id' => null,
            ])->save();

            $idempotencyRecord->forceFill([
                'resource_type' => 'order',
                'resource_id' => $order->id,
                'status' => IdempotencyKey::STATUS_COMPLETED,
            ])->save();

            return $order->load('items');
        }, attempts: 3);
    }

    private function acquireIdempotencyKey(
        int $userId,
        string $key,
        string $requestHash,
        CarbonImmutable $now,
    ): IdempotencyKey {
        $existing = IdempotencyKey::query()
            ->where('user_id', $userId)
            ->where('operation', self::OPERATION)
            ->where('key', $key)
            ->lockForUpdate()
            ->first();

        if ($existing !== null) {
            $this->assertMatchingRequestHash($existing, $requestHash);

            return $existing;
        }

        try {
            return IdempotencyKey::query()->create([
                'user_id' => $userId,
                'operation' => self::OPERATION,
                'key' => $key,
                'request_hash' => $requestHash,
                'status' => IdempotencyKey::STATUS_PROCESSING,
                'expires_at' => $now->addHours(24),
            ]);
        } catch (UniqueConstraintViolationException) {
            $existing = IdempotencyKey::query()
                ->where('user_id', $userId)
                ->where('operation', self::OPERATION)
                ->where('key', $key)
                ->lockForUpdate()
                ->firstOrFail();

            $this->assertMatchingRequestHash($existing, $requestHash);

            return $existing;
        }
    }

    private function assertMatchingRequestHash(IdempotencyKey $record, string $requestHash): void
    {
        if ($record->request_hash !== $requestHash) {
            throw ValidationException::withMessages([
                'idempotency_key' => 'This checkout submission key has already been used for a different request.',
            ]);
        }
    }
}
