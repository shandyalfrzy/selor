<?php

namespace App\Services\Inventory;

use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class InventoryService
{
    public function adjustStock(
        ProductVariant $variant,
        string $direction,
        int $quantity,
        string $reason,
        ?string $reference,
        string $idempotencyKey,
        int $actorId,
    ): InventoryMovement {
        if (! in_array($direction, ['increase', 'decrease'], true) || $quantity < 1 || trim($reason) === '') {
            throw ValidationException::withMessages([
                'quantity' => 'Choose a valid direction, positive quantity, and adjustment reason.',
            ]);
        }

        if ($idempotencyKey === '' || strlen($idempotencyKey) > 140) {
            throw ValidationException::withMessages([
                'idempotency_key' => 'The idempotency key is invalid.',
            ]);
        }

        return DB::transaction(function () use ($variant, $direction, $quantity, $reason, $reference, $idempotencyKey, $actorId): InventoryMovement {
            $product = Product::withTrashed()
                ->whereKey($variant->product_id)
                ->lockForUpdate()
                ->firstOrFail();
            $lockedVariant = ProductVariant::query()
                ->whereKey($variant->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedVariant->product_id !== $product->id) {
                throw ValidationException::withMessages([
                    'variant_id' => 'This variant is no longer associated with the selected product.',
                ]);
            }

            $this->assertProductStockMatchesVariants($product);
            $delta = $direction === 'increase' ? $quantity : -$quantity;
            $movementType = $direction === 'increase' ? 'restock' : 'adjustment';
            $existing = InventoryMovement::query()->where('idempotency_key', $idempotencyKey)->first();

            if ($existing !== null) {
                $this->assertSameAdjustment($existing, $lockedVariant, $movementType, $quantity, $delta, $reason, $reference, $actorId);

                return $existing;
            }

            $newStock = $lockedVariant->stock_on_hand + $delta;

            if ($newStock < 0) {
                throw ValidationException::withMessages([
                    'quantity' => 'Physical stock cannot be negative.',
                ]);
            }

            if ($newStock < $lockedVariant->stock_reserved) {
                throw ValidationException::withMessages([
                    'quantity' => 'Stock cannot be reduced below the quantity currently reserved.',
                ]);
            }

            $lockedVariant->stock_on_hand = $newStock;
            $lockedVariant->save();

            $movement = InventoryMovement::query()->create([
                'product_variant_id' => $lockedVariant->id,
                'actor_user_id' => $actorId,
                'movement_type' => $movementType,
                'quantity' => $quantity,
                'stock_on_hand_delta' => $delta,
                'stock_reserved_delta' => 0,
                'idempotency_key' => $idempotencyKey,
                'reference' => $reference,
                'reason' => $reason,
            ]);

            $this->syncLegacyProductStock($lockedVariant->product_id);

            return $movement;
        }, attempts: 3);
    }

    public function allocateLegacyStock(
        ProductVariant $legacyVariant,
        array $allocations,
        string $reason,
        ?string $reference,
        string $idempotencyKey,
        int $actorId,
    ): array {
        $allocations = collect($allocations)
            ->map(fn ($quantity, $variantId) => [
                'variant_id' => (int) $variantId,
                'quantity' => (int) $quantity,
            ])
            ->filter(fn (array $allocation) => $allocation['quantity'] > 0)
            ->keyBy('variant_id')
            ->sortKeys()
            ->all();

        if ($allocations === []) {
            throw ValidationException::withMessages([
                'allocations' => 'Enter an allocation quantity for at least one variant.',
            ]);
        }

        if (trim($reason) === '' || $idempotencyKey === '' || strlen($idempotencyKey) > 100) {
            throw ValidationException::withMessages([
                'idempotency_key' => 'A valid idempotency key and allocation reason are required.',
            ]);
        }

        return DB::transaction(function () use ($legacyVariant, $allocations, $reason, $reference, $idempotencyKey, $actorId): array {
            $product = Product::withTrashed()
                ->whereKey($legacyVariant->product_id)
                ->lockForUpdate()
                ->firstOrFail();
            $this->assertProductStockMatchesVariants($product);
            $variants = ProductVariant::withTrashed()
                ->where('product_id', $legacyVariant->product_id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');
            $lockedLegacy = $variants->get($legacyVariant->id);

            if ($lockedLegacy === null || ! $lockedLegacy->is_legacy_unallocated || $lockedLegacy->trashed()) {
                throw ValidationException::withMessages([
                    'legacy_variant_id' => 'The legacy stock bucket is invalid.',
                ]);
            }

            $totalToAllocate = array_sum(array_column($allocations, 'quantity'));
            $sourceMovementKey = $idempotencyKey.':out';
            $existingSource = InventoryMovement::query()->where('idempotency_key', $sourceMovementKey)->first();

            if ($existingSource !== null) {
                return $this->assertSameAllocation(
                    $existingSource,
                    $variants,
                    $lockedLegacy,
                    $allocations,
                    $totalToAllocate,
                    $sourceMovementKey,
                    $reason,
                    $reference,
                    $actorId,
                );
            }

            $availableLegacyStock = $lockedLegacy->stock_on_hand - $lockedLegacy->stock_reserved;

            if ($totalToAllocate > $availableLegacyStock) {
                throw ValidationException::withMessages([
                    'allocations' => 'The allocation total exceeds the available legacy stock.',
                ]);
            }

            $beforeTotal = $variants->sum('stock_on_hand');

            foreach ($allocations as $allocation) {
                $target = $variants->get($allocation['variant_id']);

                if (
                    $target === null
                    || $target->trashed()
                    || $target->is_legacy_unallocated
                    || ! $target->is_active
                ) {
                    throw ValidationException::withMessages([
                        'allocations' => 'Each allocation target must be an active variant for this product.',
                    ]);
                }
            }

            $lockedLegacy->stock_on_hand -= $totalToAllocate;
            $lockedLegacy->save();

            $movements = [];
            $movements[] = InventoryMovement::query()->create([
                'product_variant_id' => $lockedLegacy->id,
                'actor_user_id' => $actorId,
                'movement_type' => 'allocation_out',
                'quantity' => $totalToAllocate,
                'stock_on_hand_delta' => -$totalToAllocate,
                'stock_reserved_delta' => 0,
                'idempotency_key' => $sourceMovementKey,
                'reference' => $reference,
                'reason' => $reason,
            ]);

            foreach ($allocations as $allocation) {
                $target = $variants->get($allocation['variant_id']);
                $target->stock_on_hand += $allocation['quantity'];
                $target->save();

                $movements[] = InventoryMovement::query()->create([
                    'product_variant_id' => $target->id,
                    'actor_user_id' => $actorId,
                    'movement_type' => 'allocation_in',
                    'quantity' => $allocation['quantity'],
                    'stock_on_hand_delta' => $allocation['quantity'],
                    'stock_reserved_delta' => 0,
                    'idempotency_key' => $idempotencyKey.':in:'.$target->id,
                    'reference' => $reference,
                    'reason' => $reason,
                ]);
            }

            $afterTotal = ProductVariant::withTrashed()
                ->where('product_id', $lockedLegacy->product_id)
                ->sum('stock_on_hand');

            if ($beforeTotal !== (int) $afterTotal) {
                throw new RuntimeException('Inventory allocation changed the product stock total unexpectedly.');
            }

            $this->syncLegacyProductStock($lockedLegacy->product_id);

            return $movements;
        }, attempts: 3);
    }

    private function syncLegacyProductStock(int $productId): void
    {
        $total = ProductVariant::withTrashed()
            ->where('product_id', $productId)
            ->sum('stock_on_hand');

        Product::withTrashed()->whereKey($productId)->update(['stock' => $total]);
    }

    private function assertProductStockMatchesVariants(Product $product): void
    {
        $variantStock = (int) ProductVariant::withTrashed()
            ->where('product_id', $product->id)
            ->sum('stock_on_hand');

        if ($variantStock !== $product->stock) {
            throw ValidationException::withMessages([
                'variant_id' => 'Legacy stock mapping is incomplete. Run the catalog backfill in dry-run mode and review the report before changing stock.',
            ]);
        }
    }

    private function assertSameAdjustment(
        InventoryMovement $movement,
        ProductVariant $variant,
        string $movementType,
        int $quantity,
        int $delta,
        string $reason,
        ?string $reference,
        int $actorId,
    ): void {
        if (
            $movement->product_variant_id !== $variant->id
            || $movement->movement_type !== $movementType
            || $movement->quantity !== $quantity
            || $movement->stock_on_hand_delta !== $delta
            || $movement->stock_reserved_delta !== 0
            || $movement->reason !== $reason
            || $movement->reference !== $reference
            || $movement->actor_user_id !== $actorId
        ) {
            throw ValidationException::withMessages([
                'idempotency_key' => 'This request key has already been used for a different adjustment.',
            ]);
        }
    }

    private function assertSameAllocation(
        InventoryMovement $sourceMovement,
        Collection $variants,
        ProductVariant $legacyVariant,
        array $allocations,
        int $totalToAllocate,
        string $sourceMovementKey,
        string $reason,
        ?string $reference,
        int $actorId,
    ): array {
        if (
            $sourceMovement->product_variant_id !== $legacyVariant->id
            || $sourceMovement->movement_type !== 'allocation_out'
            || $sourceMovement->quantity !== $totalToAllocate
            || $sourceMovement->stock_on_hand_delta !== -$totalToAllocate
            || $sourceMovement->stock_reserved_delta !== 0
            || $sourceMovement->reason !== $reason
            || $sourceMovement->reference !== $reference
            || $sourceMovement->actor_user_id !== $actorId
        ) {
            throw ValidationException::withMessages([
                'idempotency_key' => 'This request key has already been used for a different allocation.',
            ]);
        }

        $movements = [$sourceMovement];

        foreach ($allocations as $allocation) {
            $target = $variants->get($allocation['variant_id']);
            $allocationKey = substr($sourceMovementKey, 0, -strlen(':out')).':in:'.$allocation['variant_id'];
            $movement = InventoryMovement::query()
                ->where('idempotency_key', $allocationKey)
                ->first();

            if (
                $target === null
                || $movement === null
                || $movement->product_variant_id !== $target->id
                || $movement->movement_type !== 'allocation_in'
                || $movement->quantity !== $allocation['quantity']
                || $movement->stock_on_hand_delta !== $allocation['quantity']
                || $movement->stock_reserved_delta !== 0
                || $movement->reason !== $reason
                || $movement->reference !== $reference
                || $movement->actor_user_id !== $actorId
            ) {
                throw ValidationException::withMessages([
                    'idempotency_key' => 'This request key has already been used for a different allocation.',
                ]);
            }

            $movements[] = $movement;
        }

        return $movements;
    }
}
