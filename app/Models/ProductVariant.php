<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductVariant extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'product_id',
        'sku',
        'size',
        'color',
        'option_values',
        'price_override',
        'stock_on_hand',
        'stock_reserved',
        'weight_grams',
        'is_active',
        'is_legacy_unallocated',
    ];

    protected function casts(): array
    {
        return [
            'product_id' => 'integer',
            'option_values' => 'array',
            'price_override' => 'decimal:2',
            'stock_on_hand' => 'integer',
            'stock_reserved' => 'integer',
            'weight_grams' => 'integer',
            'is_active' => 'boolean',
            'is_legacy_unallocated' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class);
    }

    public function inventoryMovements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(InventoryReservation::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'product_variant_id');
    }

    public function getAvailableStockAttribute(): int
    {
        return max(0, $this->stock_on_hand - $this->stock_reserved);
    }

    public function getEffectivePriceAttribute(): string
    {
        return $this->price_override ?? $this->product->base_price;
    }

    public function isSellable(): bool
    {
        $product = $this->product;
        $category = $product?->category;

        return ! $this->trashed()
            && $this->is_active
            && ! $this->is_legacy_unallocated
            && $product?->status === 'active'
            && $product?->published_at?->lte(now()) === true
            && $category?->is_active === true
            && $this->available_stock > 0;
    }
}
