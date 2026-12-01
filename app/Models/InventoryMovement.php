<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryMovement extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'product_variant_id',
        'reservation_id',
        'order_id',
        'actor_user_id',
        'movement_type',
        'quantity',
        'stock_on_hand_delta',
        'stock_reserved_delta',
        'idempotency_key',
        'reference',
        'reason',
    ];

    protected function casts(): array
    {
        return [
            'product_variant_id' => 'integer',
            'reservation_id' => 'integer',
            'order_id' => 'integer',
            'actor_user_id' => 'integer',
            'quantity' => 'integer',
            'stock_on_hand_delta' => 'integer',
            'stock_reserved_delta' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(InventoryReservation::class);
    }
}
