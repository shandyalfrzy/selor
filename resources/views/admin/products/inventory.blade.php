@extends('layouts.admin')

@section('title', 'Inventory — '.$product->name.' — SÉLOR Admin')
@section('heading', 'Inventory')
@section('description', $product->name.' · stock by variant, adjustments, and an append-only movement history.')
@section('header_action')
    <a class="inline-flex min-h-11 items-center justify-center border border-border px-5 text-xs font-medium hover:bg-ivory" href="{{ route('admin.products.index') }}">Back to products</a>
@endsection

@section('content')
    @php
        $legacyVariant = $variants->first(fn ($variant) => $variant->is_legacy_unallocated && ! $variant->trashed());
        $sellableVariants = $variants->filter(fn ($variant) => ! $variant->is_legacy_unallocated && ! $variant->trashed() && $variant->is_active);
        $editableVariants = $variants->filter(fn ($variant) => ! $variant->trashed());
    @endphp

    <section class="border border-border bg-white">
        <div class="flex flex-col justify-between gap-3 border-b border-border px-5 py-4 sm:flex-row sm:items-center sm:px-6">
            <div>
                <h2 class="font-display text-2xl">Stock by variant</h2>
                <p class="mt-1 text-xs text-muted">Sellable availability excludes legacy-unallocated stock and active reservations.</p>
            </div>
            <p class="text-sm">Available to sell: <strong>{{ $product->available_stock }}</strong></p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[42rem] text-left text-sm">
                <thead class="bg-ivory/70 text-[0.625rem] uppercase tracking-[0.12em] text-muted">
                    <tr>
                        <th class="px-5 py-3 font-medium sm:px-6">Variant / SKU</th>
                        <th class="px-5 py-3 font-medium">Physical</th>
                        <th class="px-5 py-3 font-medium">Reserved</th>
                        <th class="px-5 py-3 font-medium">Available</th>
                        <th class="px-5 py-3 font-medium">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse ($variants as $variant)
                        <tr>
                            <td class="px-5 py-4 sm:px-6">
                                <span class="font-medium">{{ $variant->is_legacy_unallocated ? 'Legacy stock — unallocated' : ($variant->size ?: 'One size') }}</span>
                                <span class="mt-1 block text-xs text-muted">{{ $variant->sku }}{{ $variant->color ? ' · '.$variant->color : '' }}</span>
                            </td>
                            <td class="px-5 py-4">{{ $variant->stock_on_hand }}</td>
                            <td class="px-5 py-4">{{ $variant->stock_reserved }}</td>
                            <td class="px-5 py-4">{{ $variant->is_legacy_unallocated ? '—' : $variant->available_stock }}</td>
                            <td class="px-5 py-4 text-xs {{ $variant->is_active && ! $variant->is_legacy_unallocated && ! $variant->trashed() ? 'text-olive' : 'text-muted' }}">
                                @if ($variant->trashed())
                                    Archived
                                @elseif ($variant->is_legacy_unallocated)
                                    Not sellable
                                @else
                                    {{ $variant->is_active ? 'Active' : 'Inactive' }}
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td class="px-5 py-8 text-sm text-muted sm:px-6" colspan="5">No variants are registered for this product.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @if ($needsBackfill)
        <div class="mt-6 border border-danger/30 bg-danger/5 px-5 py-4 text-sm text-danger" role="alert">
            <p class="font-medium">Legacy stock mapping is incomplete.</p>
            <p class="mt-1 text-xs leading-5">Inventory changes are disabled until every legacy product stock total matches its variants. Run `php artisan catalog:backfill-legacy` in dry-run mode and review its report first.</p>
        </div>
    @endif

    <div class="mt-6 grid gap-6 xl:grid-cols-2">
        <section class="border border-border bg-white p-5 sm:p-6">
            <p class="eyebrow text-olive">Inventory control</p>
            <h2 class="mt-2 font-display text-3xl">Record a stock adjustment</h2>
            <p class="mt-2 text-xs leading-5 text-muted">Use a verified physical count or supplier receipt. Every adjustment is recorded with its actor and reason.</p>
            <form class="mt-6 space-y-4" action="{{ route('admin.products.inventory.adjustments.store', $product) }}" method="POST">
                @csrf
                <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                <div>
                    <label class="block text-xs font-medium" for="adjust-variant">Variant</label>
                    <select class="mt-2 min-h-11 w-full border border-border bg-white px-3 text-sm" id="adjust-variant" name="variant_id" required>
                        @foreach ($editableVariants as $variant)
                            <option value="{{ $variant->id }}">{{ $variant->is_legacy_unallocated ? 'Legacy — unallocated' : ($variant->size ?: 'One size') }} · {{ $variant->sku }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs font-medium" for="adjust-direction">Adjustment</label>
                        <select class="mt-2 min-h-11 w-full border border-border bg-white px-3 text-sm" id="adjust-direction" name="direction" required>
                            <option value="increase">Increase stock</option>
                            <option value="decrease">Decrease stock</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium" for="adjust-quantity">Quantity</label>
                        <input class="mt-2 min-h-11 w-full border border-border px-3 text-sm" id="adjust-quantity" name="quantity" type="number" min="1" max="1000000" required>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium" for="adjust-reason">Reason <span class="text-danger">*</span></label>
                    <input class="mt-2 min-h-11 w-full border border-border px-3 text-sm" id="adjust-reason" name="reason" type="text" maxlength="1000" required>
                </div>
                <div>
                    <label class="block text-xs font-medium" for="adjust-reference">Reference (optional)</label>
                    <input class="mt-2 min-h-11 w-full border border-border px-3 text-sm" id="adjust-reference" name="reference" type="text" maxlength="100">
                </div>
                <button class="min-h-11 bg-charcoal px-5 text-xs font-medium uppercase tracking-[0.13em] text-white hover:bg-olive" type="submit" @disabled($editableVariants->isEmpty() || $needsBackfill)>Save adjustment</button>
            </form>
        </section>

        <section class="border border-border bg-white p-5 sm:p-6">
            <p class="eyebrow text-olive">Legacy inventory</p>
            <h2 class="mt-2 font-display text-3xl">Allocate imported stock</h2>
            @if ($needsBackfill)
                <p class="mt-3 border-t border-border pt-4 text-sm text-danger">Resolve the legacy stock mapping before making inventory changes.</p>
            @elseif ($legacyVariant && $legacyVariant->stock_on_hand > 0)
                <p class="mt-2 text-xs leading-5 text-muted">
                    The original aggregate stock is preserved in a non-sellable bucket ({{ $legacyVariant->stock_on_hand }} physical, {{ $legacyVariant->stock_reserved }} reserved). Allocate only after confirming the quantity for each size.
                </p>
                <form class="mt-6 space-y-4" action="{{ route('admin.products.inventory.allocations.store', $product) }}" method="POST">
                    @csrf
                    <input type="hidden" name="legacy_variant_id" value="{{ $legacyVariant->id }}">
                    <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                    <fieldset>
                        <legend class="text-xs font-medium">Quantity to allocate by size</legend>
                        <div class="mt-3 grid gap-3 sm:grid-cols-2">
                            @forelse ($sellableVariants as $variant)
                                <label class="border border-border p-3">
                                    <span class="flex items-center justify-between gap-3 text-sm">
                                        <span>{{ $variant->size ?: 'One size' }}</span>
                                        <span class="text-xs text-muted">Current: {{ $variant->stock_on_hand }}</span>
                                    </span>
                                    <input class="mt-3 min-h-10 w-full border border-border px-3 text-sm" name="allocations[{{ $variant->id }}]" type="number" min="0" max="1000000" value="{{ old('allocations.'.$variant->id, 0) }}" aria-label="Quantity to allocate to {{ $variant->size ?: 'One size' }}">
                                </label>
                            @empty
                                <p class="text-xs text-muted">Create an active size variant before allocating stock.</p>
                            @endforelse
                        </div>
                    </fieldset>
                    <div>
                        <label class="block text-xs font-medium" for="allocation-reason">Reason <span class="text-danger">*</span></label>
                        <input class="mt-2 min-h-11 w-full border border-border px-3 text-sm" id="allocation-reason" name="reason" type="text" maxlength="1000" value="{{ old('reason', 'Confirmed size allocation') }}" required>
                    </div>
                    <div>
                        <label class="block text-xs font-medium" for="allocation-reference">Reference (optional)</label>
                        <input class="mt-2 min-h-11 w-full border border-border px-3 text-sm" id="allocation-reference" name="reference" type="text" maxlength="100" value="{{ old('reference') }}">
                    </div>
                    <button class="min-h-11 bg-charcoal px-5 text-xs font-medium uppercase tracking-[0.13em] text-white hover:bg-olive" type="submit" @disabled($sellableVariants->isEmpty() || $needsBackfill)>Allocate confirmed units</button>
                </form>
            @else
                <p class="mt-3 border-t border-border pt-4 text-sm text-muted">No legacy stock remains to allocate. New stock should be added directly to its size variants.</p>
            @endif
        </section>
    </div>

    <section class="mt-8 border border-border bg-white">
        <div class="border-b border-border px-5 py-4 sm:px-6">
            <h2 class="font-display text-2xl">Movement history</h2>
            <p class="mt-1 text-xs text-muted">Ledger entries are append-only and cannot be edited from this screen.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[48rem] text-left text-sm">
                <thead class="bg-ivory/70 text-[0.625rem] uppercase tracking-[0.12em] text-muted">
                    <tr>
                        <th class="px-5 py-3 font-medium sm:px-6">Date</th>
                        <th class="px-5 py-3 font-medium">Variant</th>
                        <th class="px-5 py-3 font-medium">Movement</th>
                        <th class="px-5 py-3 font-medium">Change</th>
                        <th class="px-5 py-3 font-medium">Reason / actor</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse ($movements as $movement)
                        <tr>
                            <td class="whitespace-nowrap px-5 py-4 text-xs text-muted sm:px-6">{{ $movement->created_at?->format('d M Y, H:i') }}</td>
                            <td class="px-5 py-4">{{ $movement->variant?->sku ?? 'Archived variant' }}</td>
                            <td class="px-5 py-4 text-xs">{{ str_replace('_', ' ', ucfirst($movement->movement_type)) }}</td>
                            <td class="px-5 py-4">{{ $movement->stock_on_hand_delta > 0 ? '+' : '' }}{{ $movement->stock_on_hand_delta }}</td>
                            <td class="px-5 py-4">
                                <span class="block max-w-sm truncate">{{ $movement->reason }}</span>
                                <span class="mt-1 block text-xs text-muted">{{ $movement->actor?->name ?? 'System' }}{{ $movement->reference ? ' · '.$movement->reference : '' }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr><td class="px-5 py-8 text-sm text-muted sm:px-6" colspan="5">No stock movements have been recorded.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($movements->hasPages())
            <div class="border-t border-border px-5 py-4 sm:px-6">{{ $movements->links() }}</div>
        @endif
    </section>
@endsection
