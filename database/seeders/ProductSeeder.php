<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Services\Catalog\ProductVariantSku;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $sku = app(ProductVariantSku::class);
        $products = [
            [
                'category' => 'essentials',
                'name' => 'Essential Oversized Tee',
                'slug' => 'essential-oversized-tee',
                'description' => 'A relaxed everyday tee with a clean, unisex silhouette.',
                'price' => 189000,
                'stock' => 24,
                'size' => 'S, M, L, XL',
                'color' => 'Ivory',
                'is_featured' => true,
            ],
            [
                'category' => 'tops',
                'name' => 'Relaxed Linen Shirt',
                'slug' => 'relaxed-linen-shirt',
                'description' => 'A considered button-up designed for easy layering.',
                'price' => 259000,
                'stock' => 18,
                'size' => 'S, M, L, XL',
                'color' => 'Soft Beige',
                'is_featured' => true,
            ],
            [
                'category' => 'outerwear',
                'name' => 'Minimalist Knit Cardigan',
                'slug' => 'minimalist-knit-cardigan',
                'description' => 'A simple knit layer with a versatile everyday fit.',
                'price' => 329000,
                'stock' => 12,
                'size' => 'S, M, L',
                'color' => 'Stone',
                'is_featured' => false,
            ],
            [
                'category' => 'bottoms',
                'name' => 'Wide Leg Trousers',
                'slug' => 'wide-leg-trousers',
                'description' => 'Relaxed trousers with a clean, wide-leg profile.',
                'price' => 289000,
                'stock' => 16,
                'size' => 'S, M, L, XL',
                'color' => 'Soft Beige',
                'is_featured' => true,
                'image_asset' => 'woman pants.jpg',
            ],
            [
                'category' => 'outerwear',
                'name' => 'Relaxed Tailored Blazer',
                'slug' => 'relaxed-tailored-blazer',
                'description' => 'A clean-lined blazer designed for relaxed, polished layering.',
                'price' => 429000,
                'stock' => 8,
                'size' => 'S, M, L, XL',
                'color' => 'Black',
                'is_featured' => false,
                'image_asset' => 'balzer.jpg',
            ],
            [
                'category' => 'outerwear',
                'name' => 'Soft Structure Blazer',
                'slug' => 'soft-structure-blazer',
                'description' => 'A light-toned blazer with an easy shape for everyday layering.',
                'price' => 429000,
                'stock' => 8,
                'size' => 'S, M, L, XL',
                'color' => 'Ivory',
                'is_featured' => false,
                'image_asset' => 'jas.jpg',
            ],
            [
                'category' => 'tops',
                'name' => 'Basic Cotton Shirt',
                'slug' => 'basic-cotton-shirt',
                'description' => 'An easy-to-style cotton shirt for a considered wardrobe.',
                'price' => 219000,
                'stock' => 4,
                'size' => 'S, M, L, XL',
                'color' => 'White',
                'is_featured' => false,
            ],
        ];

        foreach ($products as $product) {
            $imageAsset = $product['image_asset'] ?? null;
            unset($product['image_asset']);

            if ($imageAsset !== null) {
                $sourcePath = public_path('images/'.$imageAsset);

                if (is_file($sourcePath)) {
                    $imageContents = file_get_contents($sourcePath);
                    $imagePath = 'products/'.$product['slug'].'.jpg';

                    if ($imageContents === false || ! Storage::disk('public')->put($imagePath, $imageContents)) {
                        throw new RuntimeException(sprintf('Unable to seed image for product "%s".', $product['name']));
                    }

                    $product['image'] = $imagePath;
                }
            }

            $category = Category::query()
                ->where('slug', $product['category'])
                ->firstOrFail();
            unset($product['category']);

            DB::transaction(function () use ($product, $category, $sku): void {
                $catalogProduct = Product::withTrashed()->firstOrNew(['slug' => $product['slug']]);
                $hasVariants = $catalogProduct->exists
                    && ProductVariant::withTrashed()->where('product_id', $catalogProduct->id)->exists();
                $wasNew = ! $catalogProduct->exists;
                $attributes = [
                    ...$product,
                    'category_id' => $category->id,
                    'base_price' => $product['price'],
                    'status' => $catalogProduct->status ?? 'active',
                    'published_at' => $catalogProduct->published_at ?? now(),
                ];

                if (! $hasVariants) {
                    $attributes['stock'] = $product['stock'];
                }

                $catalogProduct->fill($attributes);
                $catalogProduct->save();

                if ($wasNew || ! $hasVariants) {
                    foreach (explode(',', $product['size']) as $size) {
                        $size = trim($size);
                        if ($size === '') {
                            continue;
                        }

                        $variant = $catalogProduct->variants()->firstOrCreate(
                            ['sku' => $sku->forSize($catalogProduct, $size, $product['color'])],
                            [
                                'size' => $size,
                                'color' => $product['color'],
                                'stock_on_hand' => 0,
                                'stock_reserved' => 0,
                                'is_active' => true,
                                'is_legacy_unallocated' => false,
                            ],
                        );
                    }

                    $legacyVariant = $catalogProduct->variants()->firstOrCreate(
                        ['sku' => $sku->forLegacyStock($catalogProduct)],
                        [
                            'stock_on_hand' => $product['stock'],
                            'stock_reserved' => 0,
                            'is_active' => false,
                            'is_legacy_unallocated' => true,
                        ],
                    );

                    if ($legacyVariant->wasRecentlyCreated && $product['stock'] > 0) {
                        InventoryMovement::query()->create([
                            'product_variant_id' => $legacyVariant->id,
                            'movement_type' => 'opening_balance',
                            'quantity' => $product['stock'],
                            'stock_on_hand_delta' => $product['stock'],
                            'stock_reserved_delta' => 0,
                            'idempotency_key' => 'legacy-opening-'.$catalogProduct->id.'-'.$legacyVariant->id,
                            'reference' => 'legacy-product-'.$catalogProduct->id,
                            'reason' => 'legacy_stock_import',
                        ]);
                    }
                }

                if ($catalogProduct->image !== null && Storage::disk('public')->exists($catalogProduct->image)) {
                    $image = ProductImage::query()
                        ->where('product_id', $catalogProduct->id)
                        ->where('path', $catalogProduct->image)
                        ->first();

                    if ($image === null) {
                        ProductImage::query()
                            ->where('product_id', $catalogProduct->id)
                            ->where('is_primary', true)
                            ->update(['is_primary' => false]);
                        ProductImage::query()->create([
                            'product_id' => $catalogProduct->id,
                            'disk' => 'public',
                            'path' => $catalogProduct->image,
                            'alt_text' => $catalogProduct->name,
                            'sort_order' => 0,
                            'is_primary' => true,
                        ]);
                    } elseif (! $image->is_primary) {
                        ProductImage::query()
                            ->where('product_id', $catalogProduct->id)
                            ->where('is_primary', true)
                            ->update(['is_primary' => false]);
                        $image->update(['is_primary' => true]);
                    }
                }
            });
        }
    }
}
