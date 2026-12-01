<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\InventoryMovement;
use App\Models\InventoryReservation;
use App\Models\Order;
use App\Models\User;
use App\Services\Cart\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase as BaseTestCase;

class CheckoutReviewTest extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('commerce.shipping_fee', '10000.00');
    }

    public function test_guest_is_redirected_to_customer_login(): void
    {
        $this->get(route('checkout.review'))
            ->assertRedirect(route('customer.login'));
    }

    public function test_empty_cart_shows_empty_state_without_creating_a_cart(): void
    {
        $customer = $this->createCustomerUser();

        $this->actingAs($customer)
            ->get(route('checkout.review'))
            ->assertOk()
            ->assertSee('Your cart is empty')
            ->assertDontSee('Payment summary');

        $this->assertSame(0, Cart::query()->count());
    }

    public function test_customer_cannot_select_another_customers_address(): void
    {
        $customer = $this->createCustomerUser();
        $owner = $this->createCustomerUser();
        $foreignAddress = $this->createAddress($owner, ['recipient_name' => 'Private Recipient']);

        $this->actingAs($customer)
            ->get(route('checkout.review', ['address_id' => $foreignAddress->getKey()]))
            ->assertNotFound()
            ->assertDontSee('Private Recipient');
    }

    public function test_unavailable_address_is_rejected_and_missing_addresses_are_explained(): void
    {
        $customer = $this->createCustomerUser();
        $deletedAddress = $this->createAddress($customer);
        $deletedAddress->delete();

        $this->actingAs($customer)
            ->get(route('checkout.review', ['address_id' => $deletedAddress->getKey()]))
            ->assertNotFound();

        [, $variant] = $this->createPublishedProduct();
        app(CartService::class)->addItem($customer, $variant->getKey(), 1);

        $this->actingAs($customer)
            ->get(route('checkout.review'))
            ->assertOk()
            ->assertSee('Add a shipping address')
            ->assertSee(route('account.addresses.create'));
    }

    public function test_unverified_customer_can_review_using_their_default_address(): void
    {
        $customer = $this->createCustomerUser(['email_verified_at' => null]);
        $address = $this->createAddress($customer, ['recipient_name' => 'Default Recipient']);
        [, $variant] = $this->createPublishedProduct();
        app(CartService::class)->addItem($customer, $variant->getKey(), 1);

        $this->actingAs($customer)
            ->get(route('checkout.review'))
            ->assertOk()
            ->assertSee('Default Recipient')
            ->assertSee('name="address_id"', false)
            ->assertSee('value="'.$address->getKey().'" selected', false);
    }

    public function test_customer_can_select_another_owned_address(): void
    {
        $customer = $this->createCustomerUser();
        $this->createAddress($customer, ['recipient_name' => 'Default Recipient']);
        $office = $this->createAddress($customer, [
            'label' => 'Office',
            'recipient_name' => 'Office Recipient',
            'is_default' => false,
        ]);
        [, $variant] = $this->createPublishedProduct();
        app(CartService::class)->addItem($customer, $variant->getKey(), 1);

        $this->actingAs($customer)
            ->get(route('checkout.review', ['address_id' => $office->getKey()]))
            ->assertOk()
            ->assertSee('Office Recipient')
            ->assertDontSee('Default Recipient');
    }

    public function test_inactive_product_is_flagged_and_checkout_review_does_not_mutate_data(): void
    {
        $customer = $this->createCustomerUser();
        [, $variant] = $this->createPublishedProduct([], ['stock_on_hand' => 5]);
        app(CartService::class)->addItem($customer, $variant->getKey(), 2);
        $variant->product->forceFill(['status' => 'draft'])->save();
        $item = CartItem::query()->firstOrFail();

        $this->actingAs($customer)
            ->get(route('checkout.review'))
            ->assertOk()
            ->assertSee('This product or size is no longer available.')
            ->assertSee('Rp 310.000')
            ->assertSee('No order has been created and inventory has not been reserved.');

        $this->assertSame(2, $item->fresh()->quantity);
        $this->assertSame(5, $variant->fresh()->stock_on_hand);
        $this->assertSame(0, $variant->fresh()->stock_reserved);
        $this->assertSame(0, InventoryReservation::query()->count());
        $this->assertSame(0, InventoryMovement::query()->count());
        $this->assertSame(0, Order::query()->count());
    }

    public function test_inactive_variant_is_flagged(): void
    {
        $customer = $this->createCustomerUser();
        [, $variant] = $this->createPublishedProduct();
        app(CartService::class)->addItem($customer, $variant->getKey(), 1);
        $variant->forceFill(['is_active' => false])->save();

        $this->actingAs($customer)
            ->get(route('checkout.review'))
            ->assertOk()
            ->assertSee('This product or size is no longer available.');
    }

    public function test_review_uses_current_server_price_and_ignores_browser_totals(): void
    {
        $customer = $this->createCustomerUser();
        [, $variant] = $this->createPublishedProduct([], ['stock_on_hand' => 5]);
        app(CartService::class)->addItem($customer, $variant->getKey(), 2);
        $variant->forceFill(['price_override' => '125000.00'])->save();

        $this->actingAs($customer)
            ->get(route('checkout.review', [
                'subtotal' => '1',
                'shipping_fee' => '0',
                'total' => '1',
            ]))
            ->assertOk()
            ->assertSee('Price changed from Rp 150.000.')
            ->assertSee('Rp 125.000')
            ->assertSee('Rp 250.000')
            ->assertSee('Rp 10.000')
            ->assertSee('Rp 260.000')
            ->assertDontSee('Rp 1</dd>', false);
    }

    public function test_insufficient_stock_is_flagged_without_reserving_or_removing_cart_items(): void
    {
        $customer = $this->createCustomerUser();
        [, $variant] = $this->createPublishedProduct([], ['stock_on_hand' => 5]);
        app(CartService::class)->addItem($customer, $variant->getKey(), 3);
        $variant->forceFill(['stock_on_hand' => 2])->save();
        $item = CartItem::query()->firstOrFail();

        $this->actingAs($customer)
            ->get(route('checkout.review'))
            ->assertOk()
            ->assertSee('Only 2 unit(s) are available for this quantity.');

        $this->assertSame(3, $item->fresh()->quantity);
        $this->assertSame(2, $variant->fresh()->stock_on_hand);
        $this->assertSame(0, $variant->fresh()->stock_reserved);
        $this->assertSame(0, InventoryReservation::query()->count());
        $this->assertSame(0, Order::query()->count());
    }

    public function test_review_calculates_current_subtotal_shipping_and_total_without_side_effects(): void
    {
        $customer = $this->createCustomerUser();
        $this->createAddress($customer);
        [, $variant] = $this->createPublishedProduct([], ['stock_on_hand' => 5]);
        app(CartService::class)->addItem($customer, $variant->getKey(), 2);
        $item = CartItem::query()->firstOrFail();
        $cart = Cart::query()->firstOrFail();

        $this->actingAs($customer)
            ->get(route('checkout.review'))
            ->assertOk()
            ->assertSee('2 items')
            ->assertSee('Rp 300.000')
            ->assertSee('Rp 10.000')
            ->assertSee('Rp 310.000');

        $this->assertSame(2, $item->fresh()->quantity);
        $this->assertSame(Cart::STATUS_ACTIVE, $cart->fresh()->getAttribute('status'));
        $this->assertSame(5, $variant->fresh()->stock_on_hand);
        $this->assertSame(0, $variant->fresh()->stock_reserved);
        $this->assertSame(0, InventoryReservation::query()->count());
        $this->assertSame(0, InventoryMovement::query()->count());
        $this->assertSame(0, Order::query()->count());
    }

    private function createAddress(User $user, array $overrides = []): Address
    {
        return Address::query()->create(array_merge([
            'user_id' => $user->getKey(),
            'label' => 'Home',
            'recipient_name' => 'Ayu Lestari',
            'phone' => '081234567890',
            'address_line' => 'Jl. Contoh No. 1',
            'province' => 'DKI Jakarta',
            'city' => 'Jakarta Selatan',
            'district' => 'Kebayoran Baru',
            'subdistrict' => 'Senayan',
            'postal_code' => '12110',
            'country_code' => 'ID',
            'is_default' => true,
        ], $overrides));
    }
}
