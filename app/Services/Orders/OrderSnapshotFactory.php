<?php

namespace App\Services\Orders;

use App\Models\Address;
use App\Models\ProductVariant;
use InvalidArgumentException;

class OrderSnapshotFactory
{
    public function __construct(private readonly OrderTotalsCalculator $totalsCalculator) {}

    /** @return array<string, mixed> */
    public function address(Address $address): array
    {
        return collect([
            'label',
            'recipient_name',
            'phone',
            'address_line',
            'province',
            'city',
            'district',
            'subdistrict',
            'postal_code',
            'country_code',
            'notes',
        ])->mapWithKeys(fn (string $field) => [$field => $address->getAttribute($field)])->all();
    }

    /** @return array<string, int|string|null> */
    public function item(ProductVariant $variant, int $quantity): array
    {
        if ($quantity < 1) {
            throw new InvalidArgumentException('Order item quantity must be a positive integer.');
        }

        $variant->loadMissing('product');
        $product = $variant->product;

        if ($product === null) {
            throw new InvalidArgumentException('A product variant must reference an existing product to be snapshotted.');
        }

        $variantLabel = collect([$variant->size, $variant->color])
            ->filter(fn ($value) => is_string($value) && trim($value) !== '')
            ->implode(' / ');

        if ($variantLabel === '' && is_array($variant->option_values)) {
            $variantLabel = collect($variant->option_values)
                ->map(fn ($value, $key) => is_string($key) ? "{$key}: {$value}" : (string) $value)
                ->implode(', ');
        }

        return [
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'product_name' => $product->name,
            'sku' => $variant->sku,
            'variant_label' => $variantLabel !== '' ? $variantLabel : 'Standard',
            'unit_price' => $variant->price_override ?? $product->base_price,
            'quantity' => $quantity,
            'subtotal' => $this->totalsCalculator->lineSubtotal(
                $variant->price_override ?? $product->base_price,
                $quantity,
            ),
        ];
    }
}
