<?php

namespace App\Services\Checkout;

use App\Models\Address;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Orders\OrderTotalsCalculator;
use Illuminate\Database\Eloquent\Collection;

class CheckoutReviewService
{
    public function __construct(private readonly OrderTotalsCalculator $totalsCalculator) {}

    /**
     * @return array{
     *     addresses: Collection<int, Address>,
     *     cart: Cart|null,
     *     item_count: int,
     *     lines: list<array{
     *         item: CartItem,
     *         product: Product|null,
     *         variant: ProductVariant|null,
     *         unit_price: string|null,
     *         snapshot_price: string|null,
     *         price_changed: bool,
     *         line_total: string|null,
     *         available_stock: int,
     *         issues: list<string>
     *     }>,
     *     selectedAddress: Address|null,
     *     totals: array{subtotal: string, shipping_fee: string, total: string}|null
     * }
     */
    public function review(User $customer, ?int $addressId = null): array
    {
        $addresses = $customer->addresses()
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->get();

        if ($addressId !== null) {
            $selectedAddress = $addresses->firstWhere('id', $addressId);
            abort_if($selectedAddress === null, 404);
        } else {
            $selectedAddress = $addresses->firstWhere('is_default', true) ?? $addresses->first();
        }

        $cart = Cart::query()
            ->where('user_id', $customer->getKey())
            ->where('status', Cart::STATUS_ACTIVE)
            ->with([
                'items.variant.product.category',
                'items.variant.product.primaryImage',
            ])
            ->first();

        $lines = [];
        $pricedItems = [];
        $allLinesHaveCurrentPrices = true;
        $itemCount = 0;

        foreach ($cart?->items->sortBy('id') ?? [] as $item) {
            $itemCount += $item->quantity;
            $variant = $item->variant;
            $product = $variant?->product;
            $unitPrice = $product !== null && $variant !== null
                ? ($variant->price_override ?? $product->base_price)
                : null;
            $availableStock = $variant?->available_stock ?? 0;
            $issues = [];

            if ($variant === null) {
                $issues[] = 'This size is no longer available.';
            } elseif (! $variant->isSellable()) {
                $issues[] = 'This product or size is no longer available.';
            }

            if ($availableStock < $item->quantity) {
                $issues[] = $availableStock > 0
                    ? "Only {$availableStock} unit(s) are available for this quantity."
                    : 'This item is currently out of stock.';
            }

            $snapshotPrice = $item->unit_price_snapshot;
            $priceChanged = $snapshotPrice !== null
                && $unitPrice !== null
                && $snapshotPrice !== $unitPrice;
            $lineTotal = null;

            if ($unitPrice !== null) {
                $lineTotal = $this->totalsCalculator->lineSubtotal($unitPrice, $item->quantity);
                $pricedItems[] = [
                    'unit_price' => $unitPrice,
                    'quantity' => $item->quantity,
                ];
            } else {
                $allLinesHaveCurrentPrices = false;
            }

            $lines[] = [
                'item' => $item,
                'product' => $product,
                'variant' => $variant,
                'unit_price' => $unitPrice,
                'snapshot_price' => $snapshotPrice,
                'price_changed' => $priceChanged,
                'line_total' => $lineTotal,
                'available_stock' => $availableStock,
                'issues' => $issues,
            ];
        }

        $totals = $lines !== [] && $allLinesHaveCurrentPrices
            ? $this->totalsCalculator->calculate($pricedItems)
            : null;

        return [
            'addresses' => $addresses,
            'cart' => $cart,
            'item_count' => $itemCount,
            'lines' => $lines,
            'selectedAddress' => $selectedAddress,
            'totals' => $totals,
        ];
    }
}
