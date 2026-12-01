@extends('layouts.admin')

@section('title', 'Inventory — '.$product->name.' — SÉLOR Admin')
@section('heading', 'Inventory')
@section('description', $product->name.', stock by variant, adjustments, and an append-only movement history.')
@section('header_action')
    <a class="btn-secondary" href="{{ route('admin.products.index') }}">Back to products</a>
@endsection

@section('content')
    @php
        $legacyVariant = $variants->first(fn ($variant) => $variant->is_legacy_unallocated && ! $variant->trashed());
        $sellableVariants = $variants->filter(fn ($variant) => ! $variant->is_legacy_unallocated && ! $variant->trashed() && $variant->is_active);
        $editableVariants = $variants->filter(fn ($variant) => ! $variant->trashed());
    @endphp

    <section class="rounded-sm border border-border bg-white">
        <div class="flex flex-col justify-between gap-3 border-b border-border px-5 py-4 sm:flex-row sm:items-center sm:px-6">
            <div>
                <h2 class="font-display text-xl">Stock by variant</h2>
                <p class="mt-1 text-xs text-muted">Sellable availability excludes legacy-unallocated stock and active reservations.</p>
            </div>
            <p class="text-sm">Available to sell: <strong class="tabular-nums">{{ $product->available_stock }}</strong></p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[42rem] text-left text-sm">
                <thead class="bg-surface text-xs text-muted">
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
                                <span class="mt-1 block text-xs text-muted">{{ $variant->sku }}{{ $variant->color ? ', '.$variant->color : '' }}</span>
                            </td>
                            <td class="px-5 py-4 tabular-nums">{{ $variant->stock_on_hand }}</td>
                            <td class="px-5 py-4 tabular-nums">{{ $variant->stock_reserved }}</td>
                            <td class="px-5 py-4 tabular-nums">{{ $variant->is_legacy_unallocated ? '—' : $variant->available_stock }}</td>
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
        <div class="notice notice-error mt-5 text-danger" role="alert">
            <p class="font-medium">Legacy stock mapping is incomplete.</p>
            <p class="mt-1 text-xs leading-5">Inventory changes are disabled until every legacy product stock total matches its variants. Run `php artisan catalog:backfill-legacy` in dry-run mode and review its report first.</p>
        </div>
    @endif

    <div class="mt-5 grid gap-5 xl:grid-cols-2">
        <section class="rounded-sm border border-border bg-white p-5 sm:p-6">
            <p class="text-xs font-medium text-muted">Inventory control</p>
            <h2 class="mt-2 font-display text-2xl">Record a stock adjustment</h2>
            <p class="mt-2 text-xs leading-5 text-muted">Use a verified physical count or supplier receipt. Every adjustment is recorded with its actor and reason.</p>
            <form class="mt-6 space-y-4" action="{{ route('admin.products.inventory.adjustments.store', $product) }}" method="POST">
                @csrf
                <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                <div>
                    <label class="form-label" for="adjust-variant">Variant</label>
                    <select class="form-input" id="adjust-variant" name="variant_id" required @error('variant_id') aria-invalid="true" aria-describedby="adjust-variant-error" @enderror>
                        @foreach ($editableVariants as $variant)
                            <option value="{{ $variant->id }}" @selected((string) old('variant_id') === (string) $variant->id)>{{ $variant->is_legacy_unallocated ? 'Legacy — unallocated' : ($variant->size ?: 'One size') }}, {{ $variant->sku }}</option>
                        @endforeach
                    </select>
                    @error('variant_id')
                        <p class="form-error" id="adjust-variant-error">{{ $message }}</p>
                    @enderror
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="form-label" for="adjust-direction">Adjustment</label>
                        <select class="form-input" id="adjust-direction" name="direction" required @error('direction') aria-invalid="true" aria-describedby="adjust-direction-error" @enderror>
                            <option value="increase" @selected(old('direction') === 'increase')>Increase stock</option>
                            <option value="decrease" @selected(old('direction') === 'decrease')>Decrease stock</option>
                        </select>
                        @error('direction')
                            <p class="form-error" id="adjust-direction-error">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="form-label" for="adjust-quantity">Quantity</label>
                        <input class="form-input" id="adjust-quantity" name="quantity" type="number" min="1" max="1000000" value="{{ old('quantity') }}" required @error('quantity') aria-invalid="true" aria-describedby="adjust-quantity-error" @enderror>
                        @error('quantity')
                            <p class="form-error" id="adjust-quantity-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
                <div>
                    <label class="form-label" for="adjust-reason">Reason <span class="text-danger">*</span></label>
                    <input class="form-input" id="adjust-reason" name="reason" type="text" maxlength="1000" value="{{ old('reason') }}" required @error('reason') aria-invalid="true" aria-describedby="adjust-reason-error" @enderror>
                    @error('reason')
                        <p class="form-error" id="adjust-reason-error">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="form-label" for="adjust-reference">Reference (optional)</label>
                    <input class="form-input" id="adjust-reference" name="reference" type="text" maxlength="100" value="{{ old('reference') }}" @error('reference') aria-invalid="true" aria-describedby="adjust-reference-error" @enderror>
                    @error('reference')
                        <p class="form-error" id="adjust-reference-error">{{ $message }}</p>
                    @enderror
                </div>
                <button class="btn-primary" type="submit" @disabled($editableVariants->isEmpty() || $needsBackfill)>Save adjustment</button>
            </form>
        </section>

        <section class="rounded-sm border border-border bg-white p-5 sm:p-6">
            <p class="text-xs font-medium text-muted">Legacy inventory</p>
            <h2 class="mt-2 font-display text-2xl">Allocate imported stock</h2>
            @if ($needsBackfill)
                <p class="mt-3 border-t border-border pt-4 text-sm text-danger">Resolve the legacy stock mapping before making inventory changes.</p>
            @elseif ($legacyVariant && $legacyVariant->stock_on_hand > 0)
                <p class="mt-2 text-xs leading-5 text-muted">
                    The original aggregate stock is preserved in a non-sellable bucket (<span class="tabular-nums">{{ $legacyVariant->stock_on_hand }}</span> physical, <span class="tabular-nums">{{ $legacyVariant->stock_reserved }}</span> reserved). Allocate only after confirming the quantity for each size.
                </p>
                <form class="mt-6 space-y-4" action="{{ route('admin.products.inventory.allocations.store', $product) }}" method="POST">
                    @csrf
                    <input type="hidden" name="legacy_variant_id" value="{{ $legacyVariant->id }}">
                    <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                    @error('legacy_variant_id')
                        <p class="form-error" id="allocation-legacy-error">{{ $message }}</p>
                    @enderror
                    <fieldset @error('allocations') aria-describedby="allocations-error" @enderror>
                        <legend class="text-xs font-medium">Quantity to allocate by size</legend>
                        <div class="mt-3 grid gap-3 sm:grid-cols-2">
                            @forelse ($sellableVariants as $variant)
                                <label class="rounded-sm border border-border p-3" for="allocation-{{ $variant->id }}">
                                    <span class="flex items-center justify-between gap-3 text-sm">
                                        <span>{{ $variant->size ?: 'One size' }}</span>
                                        <span class="text-xs text-muted tabular-nums">Current: {{ $variant->stock_on_hand }}</span>
                                    </span>
                                    <input
                                        class="form-input"
                                        id="allocation-{{ $variant->id }}"
                                        name="allocations[{{ $variant->id }}]"
                                        type="number"
                                        min="0"
                                        max="1000000"
                                        value="{{ old('allocations.'.$variant->id, 0) }}"
                                        aria-label="Quantity to allocate to {{ $variant->size ?: 'One size' }}"
                                        @error('allocations.'.$variant->id) aria-invalid="true" aria-describedby="allocation-{{ $variant->id }}-error" @enderror
                                    >
                                    @error('allocations.'.$variant->id)
                                        <p class="form-error" id="allocation-{{ $variant->id }}-error">{{ $message }}</p>
                                    @enderror
                                </label>
                            @empty
                                <p class="text-xs text-muted">Create an active size variant before allocating stock.</p>
                            @endforelse
                        </div>
                        @error('allocations')
                            <p class="form-error" id="allocations-error">{{ $message }}</p>
                        @enderror
                    </fieldset>
                    <div>
                        <label class="form-label" for="allocation-reason">Reason <span class="text-danger">*</span></label>
                        <input class="form-input" id="allocation-reason" name="reason" type="text" maxlength="1000" value="{{ old('reason', 'Confirmed size allocation') }}" required @error('reason') aria-invalid="true" aria-describedby="allocation-reason-error" @enderror>
                        @error('reason')
                            <p class="form-error" id="allocation-reason-error">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="form-label" for="allocation-reference">Reference (optional)</label>
                        <input class="form-input" id="allocation-reference" name="reference" type="text" maxlength="100" value="{{ old('reference') }}" @error('reference') aria-invalid="true" aria-describedby="allocation-reference-error" @enderror>
                        @error('reference')
                            <p class="form-error" id="allocation-reference-error">{{ $message }}</p>
                        @enderror
                    </div>
                    <button class="btn-primary" type="submit" @disabled($sellableVariants->isEmpty() || $needsBackfill)>Allocate confirmed units</button>
                </form>
            @else
                <p class="mt-3 border-t border-border pt-4 text-sm text-muted">No legacy stock remains to allocate. New stock should be added directly to its size variants.</p>
            @endif
        </section>
    </div>

    <section class="mt-7 rounded-sm border border-border bg-white">
        <div class="border-b border-border px-5 py-4 sm:px-6">
            <h2 class="font-display text-xl">Movement history</h2>
            <p class="mt-1 text-xs text-muted">Ledger entries are append-only and cannot be edited from this screen.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[48rem] text-left text-sm">
                <thead class="bg-surface text-xs text-muted">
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
                            <td class="px-5 py-4 tabular-nums">{{ $movement->stock_on_hand_delta > 0 ? '+' : '' }}{{ $movement->stock_on_hand_delta }}</td>
                            <td class="px-5 py-4">
                                <span class="block max-w-sm truncate">{{ $movement->reason }}</span>
                                <span class="mt-1 block text-xs text-muted">{{ $movement->actor?->name ?? 'System' }}{{ $movement->reference ? ', '.$movement->reference : '' }}</span>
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
