<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Catalog\ProductVariantSku;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class ProductController extends Controller
{
    public function index(): View
    {
        return view('admin.products.index', [
            'products' => Product::query()
                ->with(['category', 'variants', 'primaryImage'])
                ->latest()
                ->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('admin.products.create', [
            'categories' => Category::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, ProductVariantSku $sku): RedirectResponse
    {
        $validated = $request->validate($this->rules());
        $uploads = $this->extractUploads($validated);
        unset($validated['image'], $validated['images']);

        $validated['is_featured'] = $request->boolean('is_featured');
        $validated['slug'] = $this->uniqueSlug($validated['name']);
        $validated['base_price'] = $validated['price'];
        $validated['stock'] = 0;
        $validated['published_at'] = $validated['status'] === 'active' ? now() : null;
        $storedPaths = [];

        try {
            DB::transaction(function () use ($validated, $uploads, $sku, &$storedPaths): void {
                $product = Product::query()->create($validated);
                $this->syncVariants($product, $validated['size'], $validated['color'], $sku);
                $product->variants()->create([
                    'sku' => $sku->forLegacyStock($product),
                    'stock_on_hand' => 0,
                    'stock_reserved' => 0,
                    'is_active' => false,
                    'is_legacy_unallocated' => true,
                ]);
                $this->storeImages($product, $uploads, $storedPaths);
            });
        } catch (Throwable $exception) {
            $this->deleteStoredImages($storedPaths);
            throw $exception;
        }

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'Product created. Set stock for each variant from the inventory page.');
    }

    public function edit(Product $product): View
    {
        $product->load(['images', 'variants']);

        return view('admin.products.edit', [
            'product' => $product,
            'categories' => Category::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Product $product, ProductVariantSku $sku): RedirectResponse
    {
        $validated = $request->validate($this->rules());
        $uploads = $this->extractUploads($validated);
        unset($validated['image'], $validated['images']);

        $validated['is_featured'] = $request->boolean('is_featured');
        $validated['slug'] = $this->uniqueSlug($validated['name'], $product);
        $validated['base_price'] = $validated['price'];

        if ($validated['status'] === 'active' && $product->published_at === null) {
            $validated['published_at'] = now();
        }

        $storedPaths = [];

        try {
            DB::transaction(function () use ($product, $validated, $uploads, $sku, &$storedPaths): void {
                $product->update($validated);
                $this->syncVariants($product, $validated['size'], $validated['color'], $sku);
                $this->ensureLegacyPrimaryImage($product);
                $this->storeImages($product, $uploads, $storedPaths);
            });
        } catch (Throwable $exception) {
            $this->deleteStoredImages($storedPaths);
            throw $exception;
        }

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'Product updated successfully.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'Product archived. Its images and inventory ledger have been retained.');
    }

    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'category_id' => [
                'required',
                Rule::exists('categories', 'id')->where('is_active', true)->whereNull('deleted_at'),
            ],
            'description' => ['required', 'string', 'max:5000'],
            'price' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'status' => ['required', 'in:draft,active,archived'],
            'size' => ['required', 'string', 'max:100'],
            'color' => ['required', 'string', 'max:100'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'images' => ['nullable', 'array', 'max:10'],
            'images.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_featured' => ['sometimes', 'boolean'],
        ];
    }

    private function uniqueSlug(string $name, ?Product $product = null): string
    {
        $base = Str::substr(Str::slug($name) ?: 'product', 0, 160);
        $slug = $base;
        $suffix = 1;

        while (
            Product::withTrashed()
                ->where('slug', $slug)
                ->when($product, fn ($query) => $query->whereKeyNot($product->getKey()))
                ->exists()
        ) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    private function extractUploads(array $validated): array
    {
        $uploads = [];

        if (($validated['image'] ?? null) instanceof UploadedFile) {
            $uploads[] = $validated['image'];
        }

        foreach ($validated['images'] ?? [] as $image) {
            if ($image instanceof UploadedFile) {
                $uploads[] = $image;
            }
        }

        if (count($uploads) > 10) {
            throw ValidationException::withMessages([
                'images' => 'Upload no more than 10 images for one product.',
            ]);
        }

        return $uploads;
    }

    private function syncVariants(Product $product, string $rawSizes, string $color, ProductVariantSku $sku): void
    {
        $requestedSizes = $this->parseSizes($rawSizes);
        $existingVariants = $product->variants()->where('is_legacy_unallocated', false)->get();
        $matched = [];

        foreach ($existingVariants as $variant) {
            $key = Str::lower((string) $variant->size);

            if (array_key_exists($key, $requestedSizes)) {
                $variant->update([
                    'color' => $color,
                    'is_active' => true,
                ]);
                $matched[$key] = true;

                continue;
            }

            if ($variant->stock_on_hand > 0 || $variant->stock_reserved > 0) {
                throw ValidationException::withMessages([
                    'size' => 'Size '.$variant->size.' still has stock or reservations. Reallocate the stock before removing this size.',
                ]);
            }

            $variant->update(['is_active' => false]);
        }

        foreach ($requestedSizes as $key => $size) {
            if (isset($matched[$key])) {
                continue;
            }

            $variantSize = $size === '' ? null : $size;
            $variantSku = $sku->forSize($product, $variantSize, $color);
            $existingSku = ProductVariant::withTrashed()->where('sku', $variantSku)->first();

            if ($existingSku !== null) {
                if ($existingSku->trashed()) {
                    throw ValidationException::withMessages([
                        'size' => 'The generated SKU conflicts with an archived variant. Review inventory before adding this size.',
                    ]);
                }

                if ($existingSku->product_id !== $product->id) {
                    throw new RuntimeException('The generated variant SKU is already assigned to another product.');
                }

                $existingSku->update([
                    'size' => $variantSize,
                    'color' => $color,
                    'is_active' => true,
                ]);

                continue;
            }

            $product->variants()->create([
                'sku' => $variantSku,
                'size' => $variantSize,
                'color' => $color,
                'stock_on_hand' => 0,
                'stock_reserved' => 0,
                'is_active' => true,
                'is_legacy_unallocated' => false,
            ]);
        }
    }

    private function parseSizes(string $rawSizes): array
    {
        $sizes = [];

        foreach (explode(',', $rawSizes) as $size) {
            $size = trim($size);
            $key = Str::lower($size);

            if ($size !== '') {
                $sizes[$key] = $size;
            }
        }

        if ($sizes === []) {
            throw ValidationException::withMessages([
                'size' => 'Enter at least one size, such as One Size.',
            ]);
        }

        return $sizes;
    }

    private function ensureLegacyPrimaryImage(Product $product): void
    {
        if (
            $product->image !== null
            && ! $product->images()->where('is_primary', true)->exists()
            && Storage::disk('public')->exists($product->image)
        ) {
            $product->images()->create([
                'disk' => 'public',
                'path' => $product->image,
                'alt_text' => $product->name,
                'sort_order' => 0,
                'is_primary' => true,
            ]);
        }
    }

    private function storeImages(Product $product, array $uploads, array &$storedPaths): void
    {
        $this->ensureLegacyPrimaryImage($product);

        if ($uploads !== []) {
            $product->images()->where('is_primary', true)->update(['is_primary' => false]);
        }

        foreach ($uploads as $index => $image) {
            $path = $image->store('products', 'public');

            if (! is_string($path) || $path === '') {
                throw ValidationException::withMessages([
                    'images' => 'The product image could not be saved. Please try again.',
                ]);
            }

            $storedPaths[] = $path;
            $isPrimary = $index === 0;
            $product->images()->create([
                'disk' => 'public',
                'path' => $path,
                'alt_text' => $product->name,
                'sort_order' => (int) $product->images()->max('sort_order') + 1,
                'is_primary' => $isPrimary,
            ]);

            if ($isPrimary) {
                $product->update(['image' => $path]);
            }
        }
    }

    private function deleteStoredImages(array $paths): void
    {
        foreach ($paths as $path) {
            if (! Storage::disk('public')->delete($path)) {
                throw new RuntimeException('A temporary image could not be deleted after the database transaction was rolled back.');
            }
        }
    }
}
