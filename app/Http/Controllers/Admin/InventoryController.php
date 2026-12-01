<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Inventory\InventoryService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class InventoryController extends Controller
{
    public function show(Product $product): View
    {
        $variants = ProductVariant::withTrashed()
            ->where('product_id', $product->id)
            ->orderByDesc('is_legacy_unallocated')
            ->orderBy('size')
            ->get();

        $movements = InventoryMovement::query()
            ->whereIn('product_variant_id', $variants->modelKeys())
            ->with(['variant' => fn ($query) => $query->withTrashed(), 'actor'])
            ->latest('created_at')
            ->paginate(25);

        return view('admin.products.inventory', [
            'product' => $product,
            'variants' => $variants,
            'movements' => $movements,
            'needsBackfill' => (int) $product->stock !== (int) $variants->sum('stock_on_hand'),
        ]);
    }

    public function adjust(Request $request, Product $product, InventoryService $inventory): RedirectResponse
    {
        $validated = $request->validate([
            'variant_id' => ['required', 'integer'],
            'direction' => ['required', 'in:increase,decrease'],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'reason' => ['required', 'string', 'max:1000'],
            'reference' => ['nullable', 'string', 'max:100'],
            'idempotency_key' => ['required', 'uuid'],
        ]);
        $variant = $product->variants()->findOrFail($validated['variant_id']);

        $inventory->adjustStock(
            $variant,
            $validated['direction'],
            $validated['quantity'],
            $validated['reason'],
            $validated['reference'] ?? null,
            $validated['idempotency_key'],
            (int) $request->user()->id,
        );

        return redirect()
            ->route('admin.products.inventory.show', $product)
            ->with('success', 'Variant stock updated successfully.');
    }

    public function allocate(Request $request, Product $product, InventoryService $inventory): RedirectResponse
    {
        $validated = $request->validate([
            'legacy_variant_id' => ['required', 'integer'],
            'allocations' => ['required', 'array'],
            'allocations.*' => ['required', 'integer', 'min:0', 'max:1000000'],
            'reason' => ['required', 'string', 'max:1000'],
            'reference' => ['nullable', 'string', 'max:100'],
            'idempotency_key' => ['required', 'uuid'],
        ]);
        $legacyVariant = $product->variants()
            ->whereKey($validated['legacy_variant_id'])
            ->where('is_legacy_unallocated', true)
            ->first();

        if ($legacyVariant === null) {
            throw ValidationException::withMessages([
                'legacy_variant_id' => 'The legacy stock bucket could not be found for this product.',
            ]);
        }

        $inventory->allocateLegacyStock(
            $legacyVariant,
            $validated['allocations'],
            $validated['reason'],
            $validated['reference'] ?? null,
            $validated['idempotency_key'],
            (int) $request->user()->id,
        );

        return redirect()
            ->route('admin.products.inventory.show', $product)
            ->with('success', 'Stock allocation recorded without changing the product stock total.');
    }
}
