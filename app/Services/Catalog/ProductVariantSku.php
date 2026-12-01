<?php

namespace App\Services\Catalog;

use App\Models\Product;
use Illuminate\Support\Str;

class ProductVariantSku
{
    public function forSize(Product $product, ?string $size, ?string $color): string
    {
        $attributes = Str::lower(trim(($size ?? '').'|'.($color ?? '')));
        $sizeSlug = Str::upper(Str::slug($size ?: 'default'));
        $hash = Str::upper(substr(hash('sha256', $attributes), 0, 10));

        return sprintf('SLR-P%d-%s-%s', $product->id, Str::limit($sizeSlug, 24, ''), $hash);
    }

    public function forLegacyStock(Product $product): string
    {
        return 'SLR-LEGACY-P'.$product->id;
    }
}
