<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'description',
        'base_price',
        'status',
        'published_at',
        'seo_title',
        'seo_description',
        'price',
        'stock',
        'size',
        'color',
        'image',
        'is_featured',
    ];

    protected function casts(): array
    {
        return [
            'base_price' => 'decimal:2',
            'price' => 'decimal:2',
            'stock' => 'integer',
            'is_featured' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)
            ->orderByDesc('is_primary')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function primaryImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)->where('is_primary', true);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function getAvailableStockAttribute(): int
    {
        if ($this->relationLoaded('variants')) {
            return $this->variants
                ->where('is_active', true)
                ->where('is_legacy_unallocated', false)
                ->sum(fn (ProductVariant $variant) => $variant->available_stock);
        }

        return (int) $this->variants()
            ->where('is_active', true)
            ->where('is_legacy_unallocated', false)
            ->selectRaw('COALESCE(SUM(stock_on_hand - stock_reserved), 0) as aggregate')
            ->value('aggregate');
    }
}
