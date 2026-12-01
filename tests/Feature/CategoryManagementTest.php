<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_category(): void
    {
        $this->actingAs($this->createAdminUser())
            ->post(route('admin.categories.store'), [
                'name' => 'Essentials',
                'slug' => 'essentials',
                'description' => 'Everyday pieces.',
            ])
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('categories', [
            'name' => 'Essentials',
            'slug' => 'essentials',
            'is_active' => true,
        ]);
    }

    public function test_admin_can_hide_a_category_without_deleting_it(): void
    {
        $category = Category::query()->create([
            'name' => 'Essentials',
            'slug' => 'essentials',
        ]);

        $this->actingAs($this->createAdminUser())
            ->put(route('admin.categories.update', $category), [
                'name' => $category->name,
                'slug' => $category->slug,
                'description' => $category->description,
                'is_active' => '0',
                'sort_order' => 3,
            ])
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'is_active' => false,
            'sort_order' => 3,
        ]);
    }

    public function test_category_slug_must_be_unique(): void
    {
        $category = Category::query()->create([
            'name' => 'Essentials',
            'slug' => 'essentials',
        ]);

        $this->actingAs($this->createAdminUser())
            ->post(route('admin.categories.store'), [
                'name' => 'Another Essentials',
                'slug' => $category->slug,
                'description' => null,
            ])
            ->assertSessionHasErrors('slug');
    }

    public function test_category_with_products_cannot_be_deleted(): void
    {
        $category = Category::query()->create([
            'name' => 'Essentials',
            'slug' => 'essentials',
        ]);

        Product::query()->create([
            'category_id' => $category->id,
            'name' => 'Essential Tee',
            'slug' => 'essential-tee',
            'description' => 'A simple tee.',
            'price' => 189000,
            'stock' => 10,
            'size' => 'S, M, L',
            'color' => 'Ivory',
        ]);

        $this->actingAs($this->createAdminUser())
            ->delete(route('admin.categories.destroy', $category))
            ->assertSessionHasErrors('category');

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }
}
