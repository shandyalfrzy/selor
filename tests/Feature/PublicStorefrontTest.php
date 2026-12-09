<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicStorefrontTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_renders_categories_and_products_from_the_database(): void
    {
        $category = Category::query()->create([
            'name' => 'Essentials',
            'slug' => 'essentials',
        ]);

        Product::query()->create([
            'category_id' => $category->id,
            'name' => 'Essential Tee',
            'slug' => 'essential-tee',
            'description' => 'A simple everyday tee.',
            'price' => 189000,
            'base_price' => 189000,
            'stock' => 8,
            'size' => 'S, M, L',
            'color' => 'Ivory',
            'published_at' => now(),
            'is_featured' => true,
        ]);
        ProductVariant::query()->create([
            'product_id' => Product::query()->firstOrFail()->id,
            'sku' => 'SLR-ESSENTIAL-TEE-M',
            'size' => 'M',
            'color' => 'Ivory',
            'stock_on_hand' => 8,
            'stock_reserved' => 0,
            'is_active' => true,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('border-b border-border bg-bg py-4', false)
            ->assertSee('class="hero-stage"', false)
            ->assertDontSee('hero-stage--dark', false)
            ->assertSee('btn-primary btn-slide btn-slide-primary', false)
            ->assertSee('Essentials')
            ->assertSee('Essential Tee')
            ->assertSee('Rp 189.000')
            ->assertSee('Style without boundaries.')
            ->assertSee('Explore the collection')
            ->assertSee('The signature collection')
            ->assertSee('Selected pieces')
            ->assertSee('images/Sélor Fashion Trio Cutout.png')
            ->assertSee('aria-label="Shopping cart"', false)
            ->assertSee('aria-label="Customer account"', false)
            ->assertSee('href="'.e(route('catalog.index', ['category' => $category->id])).'"', false)
            ->assertDontSee('data-section-link', false)
            ->assertDontSee('Shop now')
            ->assertSee('images/S%C3%A9lor%20Logo.png');
    }

    public function test_about_and_contact_are_standalone_pages_with_only_confirmed_contact_information(): void
    {
        $this->get(route('about'))
            ->assertOk()
            ->assertSee('Defined by Simplicity.')
            ->assertSee('The SÉLOR approach')
            ->assertSee('contemporary unisex clothing')
            ->assertSee('aria-current="page"', false);

        $this->get(route('contact'))
            ->assertOk()
            ->assertSee('Contact SÉLOR')
            ->assertSee('mailto:admin_selor@gmail.com', false)
            ->assertSee('admin_selor@gmail.com')
            ->assertSee('https://wa.me/6285212345678', false)
            ->assertSee('+62 852 1234 5678')
            ->assertDontSee('tel:')
            ->assertSee(route('catalog.index'));
    }

    public function test_homepage_shows_empty_states_when_the_catalog_is_empty(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('No collections are available yet.')
            ->assertSee('The collection is being prepared.')
            ->assertSee('Browse products');
    }

    public function test_catalog_category_navigation_preserves_search_sort_and_active_category(): void
    {
        $category = Category::query()->create([
            'name' => 'Signature Layers',
            'slug' => 'signature-layers',
            'is_active' => true,
        ]);

        $response = $this->get(route('catalog.index', [
            'q' => 'linen',
            'sort' => 'latest',
            'category' => $category->id,
        ]));

        $response->assertOk()
            ->assertSee('aria-label="Product categories"', false)
            ->assertSee('All Products')
            ->assertSee('Signature Layers')
            ->assertSee(e(route('catalog.index', [
                'q' => 'linen',
                'sort' => 'latest',
                'category' => $category->id,
            ])), false)
            ->assertSee('href="'.e(route('catalog.index', [
                'q' => 'linen',
                'sort' => 'latest',
            ])).'"', false)
            ->assertSee('name="category" value="'.$category->id.'"', false)
            ->assertSee('name="q"', false)
            ->assertSee('name="sort"', false)
            ->assertDontSee('catalog-category', false);

        $this->assertMatchesRegularExpression(
            '/href="'.preg_quote(e(route('catalog.index', [
                'q' => 'linen',
                'sort' => 'latest',
                'category' => $category->id,
            ])), '/').'"\s+aria-current="page"/',
            $response->getContent(),
        );
    }

    public function test_all_products_category_is_current_without_a_category_filter(): void
    {
        $response = $this->get(route('catalog.index'));

        $response->assertOk()
            ->assertSee(e(route('catalog.index')), false);

        $this->assertMatchesRegularExpression(
            '/href="'.preg_quote(e(route('catalog.index')), '/').'"\s+aria-current="page"/',
            $response->getContent(),
        );
    }

    public function test_catalog_pagination_retains_category_search_and_sort_filters(): void
    {
        $category = Category::query()->create([
            'name' => 'Pagination Test',
            'slug' => 'pagination-test',
            'is_active' => true,
        ]);

        for ($index = 1; $index <= 13; $index++) {
            $product = Product::query()->create([
                'category_id' => $category->id,
                'name' => 'Pagination Tee '.$index,
                'slug' => 'pagination-tee-'.$index,
                'description' => 'A considered everyday piece.',
                'base_price' => 189000,
                'price' => 189000,
                'stock' => 1,
                'size' => 'M',
                'color' => 'Ivory',
                'status' => 'active',
                'published_at' => now(),
            ]);

            ProductVariant::query()->create([
                'product_id' => $product->id,
                'sku' => 'PAGINATION-TEE-'.$index,
                'size' => 'M',
                'color' => 'Ivory',
                'stock_on_hand' => 1,
                'stock_reserved' => 0,
                'is_active' => true,
                'is_legacy_unallocated' => false,
            ]);
        }

        $response = $this->get(route('catalog.index', [
            'q' => 'Pagination',
            'category' => $category->id,
            'sort' => 'price_low',
        ]));

        $response->assertOk()
            ->assertSee('13 products')
            ->assertSee('page=2', false);

        $this->assertMatchesRegularExpression(
            '/href="(?=[^"]*q=Pagination)(?=[^"]*category='.$category->id.')(?=[^"]*sort=price_low)(?=[^"]*page=2)[^"]*"/',
            $response->getContent(),
        );
    }
}
