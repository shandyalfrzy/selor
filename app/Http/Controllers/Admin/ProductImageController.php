<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class ProductImageController extends Controller
{
    public function makePrimary(Product $product, ProductImage $productImage): RedirectResponse
    {
        abort_unless($productImage->product_id === $product->id, 404);

        DB::transaction(function () use ($product, $productImage): void {
            $lockedProduct = Product::query()->whereKey($product->id)->lockForUpdate()->firstOrFail();
            $image = $lockedProduct->images()->whereKey($productImage->id)->firstOrFail();
            $lockedProduct->images()->update(['is_primary' => false]);
            $image->update(['is_primary' => true]);
            $lockedProduct->update(['image' => $image->path]);
        });

        return redirect()
            ->route('admin.products.edit', $product)
            ->with('success', 'Primary product image updated successfully.');
    }

    public function destroy(Product $product, ProductImage $productImage): RedirectResponse
    {
        abort_unless($productImage->product_id === $product->id, 404);
        $path = null;

        DB::transaction(function () use ($product, $productImage, &$path): void {
            $lockedProduct = Product::query()->whereKey($product->id)->lockForUpdate()->firstOrFail();
            $image = $lockedProduct->images()->whereKey($productImage->id)->firstOrFail();
            $path = $image->path;
            $wasPrimary = $image->is_primary;
            $image->delete();

            if ($wasPrimary) {
                $lockedProduct->images()->update(['is_primary' => false]);
                $nextImage = $lockedProduct->images()
                    ->whereKeyNot($image->id)
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->first();

                if ($nextImage !== null) {
                    $nextImage->update(['is_primary' => true]);
                    $lockedProduct->update(['image' => $nextImage->path]);
                } else {
                    $lockedProduct->update(['image' => null]);
                }
            }
        });

        if ($path === null) {
            throw new RuntimeException('The selected product image could not be resolved.');
        }

        $pathIsReferenced = Product::withTrashed()->where('image', $path)->exists()
            || ProductImage::query()->where('path', $path)->exists();

        if (! $pathIsReferenced) {
            $disk = Storage::disk('public');

            if ($disk->exists($path) && ! $disk->delete($path)) {
                throw new RuntimeException('The product image could not be deleted from public storage.');
            }
        }

        return redirect()
            ->route('admin.products.edit', $product)
            ->with('success', 'Product image deleted successfully.');
    }
}
