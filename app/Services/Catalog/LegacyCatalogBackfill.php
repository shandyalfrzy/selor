<?php

namespace App\Services\Catalog;

use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class LegacyCatalogBackfill
{
    public function __construct(private readonly ProductVariantSku $sku)
    {
    }

    public function preview(Product $product): array
    {
        $color = trim((string) $product->color);
        $rawSize = trim((string) $product->size);
        $imageAvailable = $product->image === null
            || Storage::disk('public')->exists($product->image);
        $variants = ProductVariant::withTrashed()
            ->where('product_id', $product->id)
            ->get();
        $legacyVariants = $variants->where('is_legacy_unallocated', true);
        $variantStock = (int) $variants->sum('stock_on_hand');
        $issues = [];

        if ($color !== '' && str_contains($color, ',')) {
            $issues[] = 'Legacy color contains a comma and cannot be safely split into variants.';
        }

        if (preg_match('/[;|]/', $rawSize) === 1) {
            $issues[] = 'Legacy size uses an unsupported delimiter and requires manual review.';
        }

        if ($legacyVariants->count() > 1) {
            $issues[] = 'More than one legacy inventory bucket exists for this product.';
        } elseif ($legacyVariants->isNotEmpty()) {
            $legacyVariant = $legacyVariants->first();

            if (
                $legacyVariant->trashed()
                || $legacyVariant->is_active
                || $legacyVariant->size !== null
                || $legacyVariant->color !== null
                || $legacyVariant->stock_reserved > 0
            ) {
                $issues[] = 'The existing legacy inventory bucket is archived or sellable and requires manual review.';
            }

            if ($variantStock !== (int) $product->stock) {
                $issues[] = 'Existing variant stock does not match the legacy product stock total.';
            }

            $openingKey = 'legacy-opening-'.$product->id.'-'.$legacyVariant->id;
            $openingMovement = InventoryMovement::query()
                ->where('idempotency_key', $openingKey)
                ->first();
            $legacyMovements = $legacyVariant->inventoryMovements()->get();

            if ($openingMovement === null && $legacyMovements->isNotEmpty()) {
                $onlyRecordedAdjustments = $legacyMovements->every(fn (InventoryMovement $movement) => in_array(
                    $movement->movement_type,
                    ['restock', 'adjustment'],
                    true,
                ));

                if (! $onlyRecordedAdjustments || (int) $legacyMovements->sum('stock_on_hand_delta') !== $legacyVariant->stock_on_hand) {
                    $issues[] = 'Legacy stock movements do not reconcile to the bucket balance.';
                }
            } elseif (
                $openingMovement !== null
                && (
                    $openingMovement->product_variant_id !== $legacyVariant->id
                    || $openingMovement->movement_type !== 'opening_balance'
                    || $openingMovement->stock_on_hand_delta <= 0
                    || $openingMovement->quantity !== $openingMovement->stock_on_hand_delta
                    || (int) $legacyMovements->sum('stock_on_hand_delta') !== $legacyVariant->stock_on_hand
                )
            ) {
                $issues[] = 'The existing legacy opening movement is inconsistent and requires manual review.';
            }
        } elseif ($variantStock > 0 || $variants->sum('stock_reserved') > 0) {
            $issues[] = 'Existing variants already contain stock without a legacy bucket; review before importing.';
        }

        return [
            'product_id' => $product->getKey(),
            'slug' => $product->slug,
            'size_variants' => count($this->legacySizes($product)),
            'product_stock_total' => (int) $product->stock,
            'legacy_bucket_stock' => (int) ($legacyVariants->first()?->stock_on_hand ?? $product->stock),
            'variant_stock_total' => $variantStock,
            'stock_total_matches' => $variantStock === (int) $product->stock,
            'planned_stock_total_matches' => (
                $legacyVariants->isNotEmpty()
                    ? $variantStock
                    : $variantStock + (int) $product->stock
            ) === (int) $product->stock,
            'image_available' => $imageAvailable,
            'issues' => $issues,
            'warnings' => ! $imageAvailable
                ? ['Legacy image file is missing from the public storage disk.']
                : [],
        ];
    }

    public function backfill(Product $product): array
    {
        return DB::transaction(function () use ($product): array {
            $product = Product::withTrashed()
                ->whereKey($product->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $preview = $this->preview($product);

            if ($preview['issues'] !== []) {
                throw new RuntimeException(implode(' ', $preview['issues']));
            }

            $createdVariants = 0;
            $legacyStock = (int) $product->stock;

            foreach ($this->legacySizes($product) as $size) {
                $variant = $this->findOrCreateVariant($product, $this->sku->forSize($product, $size, $product->color), [
                    'size' => $size,
                    'color' => $this->nullableText($product->color),
                    'option_values' => null,
                    'price_override' => null,
                    'stock_on_hand' => 0,
                    'stock_reserved' => 0,
                    'weight_grams' => null,
                    'is_active' => true,
                    'is_legacy_unallocated' => false,
                ], $createdVariants);

                if ($variant->product_id !== $product->id) {
                    throw new RuntimeException('A deterministic legacy SKU is already assigned to another product.');
                }
            }

            $legacyVariant = $this->findOrCreateVariant($product, $this->sku->forLegacyStock($product), [
                'size' => null,
                'color' => null,
                'option_values' => null,
                'price_override' => null,
                'stock_on_hand' => $legacyStock,
                'stock_reserved' => 0,
                'weight_grams' => null,
                'is_active' => false,
                'is_legacy_unallocated' => true,
            ], $createdVariants);

            if (
                $legacyVariant->product_id !== $product->id
                || ! $legacyVariant->is_legacy_unallocated
            ) {
                throw new RuntimeException('The deterministic legacy inventory SKU conflicts with existing variant data.');
            }

            $variantStockTotal = (int) ProductVariant::withTrashed()
                ->where('product_id', $product->id)
                ->sum('stock_on_hand');

            if ($variantStockTotal !== $product->stock) {
                throw new RuntimeException('Backfilled variant stock does not match the legacy product total.');
            }

            $openingKey = 'legacy-opening-'.$product->id.'-'.$legacyVariant->id;
            $openingMovement = InventoryMovement::query()
                ->where('idempotency_key', $openingKey)
                ->first();

            if ($openingMovement === null && $legacyStock > 0) {
                $existingLegacyMovements = $legacyVariant->inventoryMovements()->get();

                if ($existingLegacyMovements->isNotEmpty()) {
                    if ((int) $existingLegacyMovements->sum('stock_on_hand_delta') !== $legacyStock) {
                        throw new RuntimeException('Legacy stock movements do not reconcile to the bucket balance.');
                    }
                } else {
                    InventoryMovement::query()->create([
                        'product_variant_id' => $legacyVariant->id,
                        'actor_user_id' => null,
                        'movement_type' => 'opening_balance',
                        'quantity' => $legacyStock,
                        'stock_on_hand_delta' => $legacyStock,
                        'stock_reserved_delta' => 0,
                        'idempotency_key' => $openingKey,
                        'reference' => 'legacy-product-'.$product->id,
                        'reason' => 'legacy_stock_import',
                    ]);
                }
            }

            if ($product->image !== null && $preview['image_available']) {
                $image = ProductImage::query()
                    ->where('product_id', $product->id)
                    ->where('path', $product->image)
                    ->first();

                if ($image === null) {
                    ProductImage::query()
                        ->where('product_id', $product->id)
                        ->where('is_primary', true)
                        ->update(['is_primary' => false]);

                    ProductImage::query()->create([
                        'product_id' => $product->id,
                        'disk' => 'public',
                        'path' => $product->image,
                        'alt_text' => $product->name,
                        'sort_order' => 0,
                        'is_primary' => true,
                    ]);
                } elseif (! $image->is_primary) {
                    ProductImage::query()
                        ->where('product_id', $product->id)
                        ->where('is_primary', true)
                        ->update(['is_primary' => false]);
                    $image->update(['is_primary' => true]);
                }
            }

            return [
                'product_id' => $product->id,
                'slug' => $product->slug,
                'variants_created' => $createdVariants,
                'product_stock_total' => (int) $product->stock,
                'legacy_bucket_stock' => (int) $legacyVariant->stock_on_hand,
                'variant_stock_total' => $variantStockTotal,
                'stock_total_matches' => $variantStockTotal === $product->stock,
                'image_imported' => $product->image !== null && $preview['image_available'],
            ];
        });
    }

    private function legacySizes(Product $product): array
    {
        $rawSize = trim((string) $product->size);

        if ($rawSize === '') {
            return [null];
        }

        $sizes = [];
        $normalized = [];

        foreach (explode(',', $rawSize) as $size) {
            $size = trim($size);
            $key = Str::lower($size);

            if ($size !== '' && ! isset($normalized[$key])) {
                $sizes[] = $size;
                $normalized[$key] = true;
            }
        }

        return $sizes === [] ? [null] : $sizes;
    }

    private function findOrCreateVariant(Product $product, string $sku, array $attributes, int &$created): ProductVariant
    {
        $variant = ProductVariant::withTrashed()
            ->where('product_id', $product->id)
            ->where('is_legacy_unallocated', $attributes['is_legacy_unallocated'])
            ->get()
            ->first(fn (ProductVariant $candidate) => $this->sameAttribute($candidate->size, $attributes['size'])
                && $this->sameAttribute($candidate->color, $attributes['color']));

        $variant ??= ProductVariant::withTrashed()->where('sku', $sku)->first();

        if ($variant !== null) {
            if ($variant->trashed()) {
                throw new RuntimeException('A legacy SKU belongs to an archived variant and requires manual review.');
            }

            if (
                $variant->product_id !== $product->id
                || $variant->is_legacy_unallocated !== $attributes['is_legacy_unallocated']
                || ! $this->sameAttribute($variant->size, $attributes['size'])
                || ! $this->sameAttribute($variant->color, $attributes['color'])
            ) {
                throw new RuntimeException('A legacy SKU conflicts with existing variant attributes and requires manual review.');
            }

            return $variant;
        }

        $variant = new ProductVariant();
        $variant->fill([...$attributes, 'product_id' => $product->id, 'sku' => $sku]);
        $variant->save();
        $created++;

        return $variant;
    }

    private function sameAttribute(?string $current, ?string $expected): bool
    {
        return Str::lower(trim((string) $current)) === Str::lower(trim((string) $expected));
    }

    private function nullableText(mixed $value): ?string
    {
        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }
}
