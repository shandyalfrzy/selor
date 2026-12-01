<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_product_and_upload_its_image(): void
    {
        Storage::fake('public');

        $category = Category::query()->create([
            'name' => 'Essentials',
            'slug' => 'essentials',
        ]);

        $this->actingAs($this->createAdminUser())
            ->post(route('admin.products.store'), [
                'category_id' => $category->id,
                'name' => 'Essential Oversized Tee',
                'description' => 'A relaxed everyday tee.',
                'price' => 189000,
                'status' => 'active',
                'stock' => 12,
                'size' => 'S, M, L',
                'color' => 'Ivory',
                'is_featured' => '1',
                'image' => UploadedFile::fake()->image('tee.jpg'),
            ])
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHasNoErrors();

        $product = Product::query()->firstOrFail();
        $productVariants = $product->variants()->get();

        $this->assertSame('essential-oversized-tee', $product->slug);
        $this->assertSame($category->id, $product->category_id);
        $this->assertTrue($product->is_featured);
        $this->assertSame('189000.00', $product->base_price);
        $this->assertCount(4, $productVariants);
        $this->assertSame(0, $productVariants->sum('stock_on_hand'));
        $this->assertTrue($productVariants->firstWhere('is_legacy_unallocated', true)->is_legacy_unallocated);
        $this->assertStringStartsWith('products/', $product->image);
        Storage::disk('public')->assertExists($product->image);
    }

    public function test_product_requires_an_existing_category(): void
    {
        $this->actingAs($this->createAdminUser())
            ->post(route('admin.products.store'), [
                'category_id' => 999,
                'name' => 'Essential Tee',
                'description' => 'A relaxed everyday tee.',
                'price' => 189000,
                'status' => 'active',
                'stock' => 12,
                'size' => 'S, M, L',
                'color' => 'Ivory',
            ])
            ->assertSessionHasErrors('category_id');

        $this->assertDatabaseCount('products', 0);
    }

    public function test_product_image_upload_rejects_non_images_and_files_over_two_megabytes(): void
    {
        $category = Category::query()->create([
            'name' => 'Essentials',
            'slug' => 'essentials',
        ]);
        $payload = [
            'category_id' => $category->id,
            'name' => 'Essential Tee',
            'description' => 'A relaxed everyday tee.',
            'price' => 189000,
            'stock' => 12,
            'size' => 'S, M, L',
            'color' => 'Ivory',
        ];

        $this->actingAs($this->createAdminUser())
            ->post(route('admin.products.store'), [
                ...$payload,
                'image' => UploadedFile::fake()->create('payload.php', 10, 'application/x-php'),
            ])
            ->assertSessionHasErrors('image');

        $this->post(route('admin.products.store'), [
            ...$payload,
            'image' => UploadedFile::fake()->image('oversized.jpg')->size(2049),
        ])->assertSessionHasErrors('image');

        $this->assertDatabaseCount('products', 0);
    }

    public function test_admin_can_add_multiple_images_and_promote_a_replacement_primary_image(): void
    {
        Storage::fake('public');
        $category = Category::query()->create([
            'name' => 'Essentials',
            'slug' => 'essentials',
        ]);

        $this->actingAs($this->createAdminUser())
            ->post(route('admin.products.store'), [
                'category_id' => $category->id,
                'name' => 'Image Set Tee',
                'description' => 'A relaxed everyday tee.',
                'price' => 189000,
                'status' => 'active',
                'size' => 'S, M',
                'color' => 'Ivory',
                'images' => [
                    UploadedFile::fake()->image('front.jpg'),
                    UploadedFile::fake()->image('detail.jpg'),
                ],
            ])
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHasNoErrors();

        $product = Product::query()->firstOrFail();
        $images = ProductImage::query()->where('product_id', $product->id)->orderBy('sort_order')->get();
        $this->assertCount(2, $images);
        $this->assertSame(1, $images->where('is_primary', true)->count());

        $primary = $images->firstWhere('is_primary', true);
        $replacement = $images->firstWhere('is_primary', false);
        $this->assertSame($primary->path, $product->image);
        Storage::disk('public')->assertExists($primary->path);

        $this->post(route('admin.products.images.primary', [$product, $replacement]))
            ->assertRedirect(route('admin.products.edit', $product))
            ->assertSessionHasNoErrors();

        $this->delete(route('admin.products.images.destroy', [$product, $primary]))
            ->assertRedirect(route('admin.products.edit', $product))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'image' => $replacement->path,
        ]);
        $this->assertDatabaseHas('product_images', [
            'id' => $replacement->id,
            'is_primary' => true,
        ]);
        Storage::disk('public')->assertMissing($primary->path);
        Storage::disk('public')->assertExists($replacement->path);
    }

    public function test_admin_can_replace_a_primary_image_and_keep_the_previous_image_in_the_gallery(): void
    {
        Storage::fake('public');

        $category = Category::query()->create([
            'name' => 'Essentials',
            'slug' => 'essentials',
        ]);
        $oldPath = 'products/previous-primary.jpg';
        Storage::disk('public')->put($oldPath, 'previous image');

        $product = Product::query()->create([
            ...$this->productAttributes($category, 'replacement'),
            'image' => $oldPath,
        ]);
        $oldImage = ProductImage::query()->create([
            'product_id' => $product->id,
            'disk' => 'public',
            'path' => $oldPath,
            'alt_text' => $product->name,
            'sort_order' => 0,
            'is_primary' => true,
        ]);

        $this->actingAs($this->createAdminUser())
            ->put(route('admin.products.update', $product), [
                'category_id' => $category->id,
                'name' => $product->name,
                'description' => $product->description,
                'price' => $product->price,
                'status' => 'active',
                'size' => $product->size,
                'color' => $product->color,
                'images' => [UploadedFile::fake()->image('replacement.jpg')],
            ])
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHasNoErrors();

        $product->refresh();
        $oldImage->refresh();
        $newPrimary = $product->images()->where('is_primary', true)->firstOrFail();

        $this->assertNotSame($oldPath, $newPrimary->path);
        $this->assertSame($newPrimary->path, $product->image);
        $this->assertFalse($oldImage->is_primary);
        $this->assertDatabaseHas('product_images', [
            'id' => $oldImage->id,
            'path' => $oldPath,
            'is_primary' => false,
        ]);
        Storage::disk('public')->assertExists($oldPath);
        Storage::disk('public')->assertExists($newPrimary->path);

        $this->get(route('catalog.show', $product->slug))
            ->assertOk()
            ->assertSee('src="/storage/'.$newPrimary->path.'"', false);
    }

    public function test_admin_update_without_a_new_image_keeps_the_existing_primary_image(): void
    {
        Storage::fake('public');

        $category = Category::query()->create([
            'name' => 'Essentials',
            'slug' => 'essentials',
        ]);
        $oldPath = 'products/unchanged-primary.jpg';
        Storage::disk('public')->put($oldPath, 'previous image');

        $product = Product::query()->create([
            ...$this->productAttributes($category, 'unchanged'),
            'image' => $oldPath,
        ]);
        $oldImage = ProductImage::query()->create([
            'product_id' => $product->id,
            'disk' => 'public',
            'path' => $oldPath,
            'alt_text' => $product->name,
            'sort_order' => 0,
            'is_primary' => true,
        ]);

        $this->actingAs($this->createAdminUser())
            ->put(route('admin.products.update', $product), [
                'category_id' => $category->id,
                'name' => $product->name,
                'description' => $product->description,
                'price' => $product->price,
                'status' => 'active',
                'size' => $product->size,
                'color' => $product->color,
            ])
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHasNoErrors();

        $product->refresh();
        $oldImage->refresh();

        $this->assertSame($oldPath, $product->image);
        $this->assertTrue($oldImage->is_primary);
        Storage::disk('public')->assertExists($oldPath);
    }

    public function test_invalid_image_replacement_preserves_the_existing_primary_image(): void
    {
        Storage::fake('public');

        $category = Category::query()->create([
            'name' => 'Essentials',
            'slug' => 'essentials',
        ]);
        $oldPath = 'products/valid-primary.jpg';
        Storage::disk('public')->put($oldPath, 'previous image');

        $product = Product::query()->create([
            ...$this->productAttributes($category, 'invalid-replacement'),
            'image' => $oldPath,
        ]);
        $oldImage = ProductImage::query()->create([
            'product_id' => $product->id,
            'disk' => 'public',
            'path' => $oldPath,
            'alt_text' => $product->name,
            'sort_order' => 0,
            'is_primary' => true,
        ]);

        $this->actingAs($this->createAdminUser())
            ->put(route('admin.products.update', $product), [
                'category_id' => $category->id,
                'name' => $product->name,
                'description' => $product->description,
                'price' => $product->price,
                'status' => 'active',
                'size' => $product->size,
                'color' => $product->color,
                'images' => [UploadedFile::fake()->create('invalid.pdf', 10, 'application/pdf')],
            ])
            ->assertSessionHasErrors('images.0');

        $product->refresh();
        $oldImage->refresh();

        $this->assertSame($oldPath, $product->image);
        $this->assertTrue($oldImage->is_primary);
        Storage::disk('public')->assertExists($oldPath);
        $this->assertSame(1, $product->images()->count());
    }

    public function test_deleting_a_product_preserves_an_image_used_by_another_product(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('products/shared.jpg', 'image contents');

        $category = Category::query()->create([
            'name' => 'Essentials',
            'slug' => 'essentials',
        ]);

        $first = Product::query()->create($this->productAttributes($category, 'first'));
        Product::query()->create($this->productAttributes($category, 'second'));

        $this->actingAs($this->createAdminUser())
            ->delete(route('admin.products.destroy', $first))
            ->assertRedirect(route('admin.products.index'));

        Storage::disk('public')->assertExists('products/shared.jpg');
        $this->assertSoftDeleted('products', ['id' => $first->id]);
        $this->assertDatabaseCount('products', 2);
    }

    private function productAttributes(Category $category, string $suffix): array
    {
        return [
            'category_id' => $category->id,
            'name' => 'Essential Tee '.$suffix,
            'slug' => 'essential-tee-'.$suffix,
            'description' => 'A simple tee.',
            'price' => 189000,
            'stock' => 10,
            'size' => 'S, M, L',
            'color' => 'Ivory',
            'image' => 'products/shared.jpg',
        ];
    }
}
