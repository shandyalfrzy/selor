<?php

namespace App\Services\Cart;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CartService
{
    public const MAX_QUANTITY = 10;

    public function activeCart(User $user): Cart
    {
        $cart = Cart::query()
            ->where('user_id', $user->id)
            ->where('status', Cart::STATUS_ACTIVE)
            ->first();

        if ($cart !== null) {
            return $cart;
        }

        try {
            return Cart::query()->create([
                'user_id' => $user->id,
                'active_user_id' => $user->id,
                'status' => Cart::STATUS_ACTIVE,
                'currency' => 'IDR',
            ]);
        } catch (UniqueConstraintViolationException) {
            return Cart::query()
                ->where('user_id', $user->id)
                ->where('status', Cart::STATUS_ACTIVE)
                ->firstOrFail();
        }
    }

    public function addItem(User $user, int $variantId, int $quantity): CartItem
    {
        $this->assertQuantity($quantity);

        return DB::transaction(function () use ($user, $variantId, $quantity) {
            $cart = $this->lockActiveCart($user);
            $variant = $this->findPurchasableVariant($variantId, $quantity);

            $item = CartItem::query()
                ->where('cart_id', $cart->id)
                ->where('product_variant_id', $variant->id)
                ->lockForUpdate()
                ->first();

            if ($item !== null) {
                // Absolute quantity keeps identical retries idempotent instead of
                // silently incrementing the line.
                $item->forceFill(['quantity' => $quantity])->save();

                return $item->refresh();
            }

            return CartItem::query()->create([
                'cart_id' => $cart->id,
                'product_variant_id' => $variant->id,
                'quantity' => $quantity,
                'unit_price_snapshot' => $variant->effective_price,
            ]);
        });
    }

    public function updateItem(User $user, CartItem $cartItem, int $quantity): CartItem
    {
        $this->assertQuantity($quantity);

        return DB::transaction(function () use ($user, $cartItem, $quantity) {
            $cart = Cart::query()->whereKey($cartItem->cart_id)->lockForUpdate()->first();

            abort_unless(
                $cart !== null
                && $cart->isActive()
                && $cart->user_id === $user->id,
                403,
            );

            $item = CartItem::query()->whereKey($cartItem->id)->lockForUpdate()->firstOrFail();

            $this->findPurchasableVariant($item->product_variant_id, $quantity);

            $item->forceFill(['quantity' => $quantity])->save();

            return $item->refresh();
        });
    }

    public function removeItem(User $user, CartItem $cartItem): void
    {
        DB::transaction(function () use ($user, $cartItem) {
            $cart = Cart::query()->whereKey($cartItem->cart_id)->lockForUpdate()->first();

            abort_unless(
                $cart !== null
                && $cart->isActive()
                && $cart->user_id === $user->id,
                403,
            );

            $cartItem->delete();
        });
    }

    /**
     * @return array{
     *     cart: Cart,
     *     lines: array<int, array<string, mixed>>,
     *     subtotal: float,
     *     item_count: int,
     *     has_price_change: bool,
     *     has_availability_issue: bool,
     *     requires_review: bool,
     *     currency: string
     * }
     */
    public function summary(Cart $cart): array
    {
        $cart->loadMissing([
            'items.variant.product.primaryImage',
            'items.variant.product.category',
        ]);

        $lines = [];
        $subtotal = 0.0;
        $itemCount = 0;
        $hasPriceChange = false;
        $hasAvailabilityIssue = false;

        foreach ($cart->items->sortBy('id') as $item) {
            $variant = $item->variant;
            $product = $variant?->product;

            // Current server price is authoritative; the snapshot only flags drift.
            $currentPrice = $variant !== null ? (float) $variant->effective_price : 0.0;
            $snapshotPrice = $item->unit_price_snapshot !== null
                ? (float) $item->unit_price_snapshot
                : null;
            $priceChanged = $snapshotPrice !== null
                && abs($snapshotPrice - $currentPrice) > 0.005;
            $availableStock = $variant?->available_stock ?? 0;
            $isSellable = $variant?->isSellable() ?? false;
            $isAvailable = $isSellable && $availableStock >= $item->quantity;
            $lineTotal = $currentPrice * $item->quantity;

            $subtotal += $lineTotal;
            $itemCount += $item->quantity;
            $hasPriceChange = $hasPriceChange || $priceChanged;
            $hasAvailabilityIssue = $hasAvailabilityIssue || ! $isAvailable;

            $lines[] = [
                'item' => $item,
                'variant' => $variant,
                'product' => $product,
                'unit_price' => $currentPrice,
                'snapshot_price' => $snapshotPrice,
                'price_changed' => $priceChanged,
                'line_total' => $lineTotal,
                'available_stock' => $availableStock,
                'is_available' => $isAvailable,
            ];
        }

        return [
            'cart' => $cart,
            'lines' => $lines,
            'subtotal' => $subtotal,
            'item_count' => $itemCount,
            'has_price_change' => $hasPriceChange,
            'has_availability_issue' => $hasAvailabilityIssue,
            'requires_review' => $hasPriceChange || $hasAvailabilityIssue,
            'currency' => $cart->currency,
        ];
    }

    private function lockActiveCart(User $user): Cart
    {
        $cart = $this->activeCart($user);

        return Cart::query()->whereKey($cart->id)->lockForUpdate()->firstOrFail();
    }

    private function findPurchasableVariant(int $variantId, int $quantity): ProductVariant
    {
        $variant = ProductVariant::query()
            ->with(['product.category'])
            ->find($variantId);

        if ($variant === null || ! $variant->isSellable()) {
            throw ValidationException::withMessages([
                'variant_id' => 'This size is not available for purchase.',
            ]);
        }

        if ($quantity > $variant->available_stock) {
            throw ValidationException::withMessages([
                'quantity' => 'Only '.$variant->available_stock.' unit(s) are currently available.',
            ]);
        }

        return $variant;
    }

    private function assertQuantity(int $quantity): void
    {
        if ($quantity < 1 || $quantity > self::MAX_QUANTITY) {
            throw ValidationException::withMessages([
                'quantity' => 'Quantity must be between 1 and '.self::MAX_QUANTITY.'.',
            ]);
        }
    }
}
