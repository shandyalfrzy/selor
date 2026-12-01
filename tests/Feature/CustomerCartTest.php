<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\InventoryReservation;
use App\Models\Role;
use App\Models\User;
use App\Services\Cart\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerCartTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_add_an_item_without_reserving_stock(): void
    {
        $user = $this->createCustomerUser();
        [, $variant] = $this->createPublishedProduct([], ['stock_on_hand' => 5]);

        $response = $this->actingAs($user)->post(route('cart.items.store'), [
            'variant_id' => $variant->id,
            'quantity' => 2,
        ]);

        $response->assertRedirect(route('cart.index'));

        $cart = $this->activeCartFor($user);
        $item = CartItem::query()->where('cart_id', $cart->id)->firstOrFail();

        $this->assertSame(2, $item->quantity);
        $this->assertSame('150000.00', $item->unit_price_snapshot);

        $variant->refresh();

        $this->assertSame(5, $variant->stock_on_hand);
        $this->assertSame(0, $variant->stock_reserved);
        $this->assertSame(0, InventoryReservation::query()->count());
    }

    public function test_unverified_customer_can_prepare_a_cart(): void
    {
        $user = $this->createCustomerUser(['email_verified_at' => null]);
        [, $variant] = $this->createPublishedProduct([], ['stock_on_hand' => 5]);

        $this->actingAs($user)->post(route('cart.items.store'), [
            'variant_id' => $variant->id,
            'quantity' => 1,
        ])->assertRedirect(route('cart.index'));

        $this->assertSame(1, CartItem::query()->count());
    }

    public function test_repeated_identical_add_request_is_idempotent(): void
    {
        $user = $this->createCustomerUser();
        [, $variant] = $this->createPublishedProduct([], ['stock_on_hand' => 5]);

        $payload = [
            'variant_id' => $variant->id,
            'quantity' => 2,
        ];

        $this->actingAs($user)->post(route('cart.items.store'), $payload);
        $this->actingAs($user)->post(route('cart.items.store'), $payload);

        $cart = $this->activeCartFor($user);
        $items = CartItem::query()->where('cart_id', $cart->id)->get();

        $this->assertCount(1, $items);
        $this->assertSame(2, $items->first()->quantity);
    }

    public function test_quantity_update_uses_an_absolute_quantity(): void
    {
        $user = $this->createCustomerUser();
        [, $variant] = $this->createPublishedProduct([], ['stock_on_hand' => 6]);

        $this->actingAs($user)->post(route('cart.items.store'), [
            'variant_id' => $variant->id,
            'quantity' => 1,
        ]);

        $item = CartItem::query()->firstOrFail();

        $this->actingAs($user)
            ->patch(route('cart.items.update', $item), ['quantity' => 4])
            ->assertRedirect(route('cart.index'));

        $this->assertSame(4, $item->fresh()->quantity);
    }

    public function test_customer_cannot_mutate_another_customers_cart_item(): void
    {
        $owner = $this->createCustomerUser();
        $intruder = $this->createCustomerUser();
        [, $variant] = $this->createPublishedProduct([], ['stock_on_hand' => 5]);

        $this->actingAs($owner)->post(route('cart.items.store'), [
            'variant_id' => $variant->id,
            'quantity' => 2,
        ]);

        $item = CartItem::query()->firstOrFail();

        $this->actingAs($intruder)
            ->patch(route('cart.items.update', $item), ['quantity' => 5])
            ->assertForbidden();

        $this->actingAs($intruder)
            ->delete(route('cart.items.destroy', $item))
            ->assertForbidden();

        $this->assertSame(2, $item->fresh()->quantity);
    }

    public function test_legacy_unallocated_variant_is_never_sellable(): void
    {
        $user = $this->createCustomerUser();
        [, $variant] = $this->createPublishedProduct([], [
            'stock_on_hand' => 10,
            'is_active' => false,
            'is_legacy_unallocated' => true,
        ]);

        $response = $this->actingAs($user)->post(route('cart.items.store'), [
            'variant_id' => $variant->id,
            'quantity' => 1,
        ]);

        $response->assertSessionHasErrors('variant_id');
        $this->assertSame(0, CartItem::query()->count());
    }

    public function test_unpublished_product_is_rejected_by_the_cart_service(): void
    {
        $user = $this->createCustomerUser();
        [, $variant] = $this->createPublishedProduct(['status' => 'draft'], ['stock_on_hand' => 5]);

        $response = $this->actingAs($user)->post(route('cart.items.store'), [
            'variant_id' => $variant->id,
            'quantity' => 1,
        ]);

        $response->assertSessionHasErrors('variant_id');
        $this->assertSame(0, CartItem::query()->count());
    }

    public function test_quantity_above_available_stock_is_rejected(): void
    {
        $user = $this->createCustomerUser();
        [, $variant] = $this->createPublishedProduct([], ['stock_on_hand' => 2]);

        $response = $this->actingAs($user)->post(route('cart.items.store'), [
            'variant_id' => $variant->id,
            'quantity' => 3,
        ]);

        $response->assertSessionHasErrors('quantity');
        $this->assertSame(0, CartItem::query()->count());
    }

    public function test_price_override_is_used_and_price_changes_are_flagged(): void
    {
        $user = $this->createCustomerUser();
        [, $variant] = $this->createPublishedProduct([], [
            'stock_on_hand' => 5,
            'price_override' => 120000,
        ]);

        $this->actingAs($user)->post(route('cart.items.store'), [
            'variant_id' => $variant->id,
            'quantity' => 1,
        ]);

        $cart = $this->activeCartFor($user);
        $service = app(CartService::class);

        $before = $service->summary($cart);

        $this->assertFalse($before['has_price_change']);
        $this->assertSame(120000.0, $before['lines'][0]['unit_price']);
        $this->assertSame(120000.0, $before['lines'][0]['snapshot_price']);

        $variant->forceFill(['price_override' => 130000])->save();

        $after = $service->summary($cart->fresh());

        $this->assertTrue($after['has_price_change']);
        $this->assertTrue($after['requires_review']);
        $this->assertSame(130000.0, $after['lines'][0]['unit_price']);
        $this->assertSame(120000.0, $after['lines'][0]['snapshot_price']);

        $this->actingAs($user)
            ->get(route('cart.index'))
            ->assertSee('Price changed')
            ->assertSee('Rp 130.000')
            ->assertSee('Rp 120.000');
    }

    public function test_stock_loss_is_flagged_without_touching_reserved_stock(): void
    {
        $user = $this->createCustomerUser();
        [, $variant] = $this->createPublishedProduct([], ['stock_on_hand' => 3]);

        $this->actingAs($user)->post(route('cart.items.store'), [
            'variant_id' => $variant->id,
            'quantity' => 2,
        ]);

        $variant->forceFill(['stock_on_hand' => 0])->save();

        $cart = $this->activeCartFor($user);
        $summary = app(CartService::class)->summary($cart->fresh());

        $this->assertTrue($summary['has_availability_issue']);
        $this->assertTrue($summary['requires_review']);
        $this->assertFalse($summary['lines'][0]['is_available']);

        $this->actingAs($user)
            ->get(route('cart.index'))
            ->assertSee('Currently out of stock');

        $variant->refresh();

        $this->assertSame(0, $variant->stock_on_hand);
        $this->assertSame(0, $variant->stock_reserved);
        $this->assertSame(0, InventoryReservation::query()->count());
    }

    public function test_only_one_active_cart_exists_per_customer(): void
    {
        $user = $this->createCustomerUser();
        $service = app(CartService::class);

        $first = $service->activeCart($user);
        $second = $service->activeCart($user);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(
            1,
            Cart::query()->where('user_id', $user->id)->where('status', Cart::STATUS_ACTIVE)->count(),
        );
    }

    public function test_guest_is_redirected_to_customer_login_for_cart_actions(): void
    {
        [, $variant] = $this->createPublishedProduct([], ['stock_on_hand' => 5]);

        $this->get(route('cart.index'))->assertRedirect(route('customer.login'));

        $this->post(route('cart.items.store'), [
            'variant_id' => $variant->id,
            'quantity' => 1,
        ])->assertRedirect(route('customer.login'));

        $this->assertSame(0, Cart::query()->count());
    }

    public function test_administrator_can_use_cart_and_account(): void
    {
        $admin = $this->createAdminUser();
        [, $variant] = $this->createPublishedProduct([], ['stock_on_hand' => 5]);

        $this->actingAs($admin)
            ->get(route('cart.index'))
            ->assertOk()
            ->assertSee('Your cart is empty');

        $this->actingAs($admin)
            ->get(route('account.index'))
            ->assertOk()
            ->assertSee('Administrator account')
            ->assertDontSee('Verify your email address');

        $this->actingAs($admin)
            ->get(route('account.profile.edit'))
            ->assertOk();

        $this->actingAs($admin)
            ->post(route('cart.items.store'), [
                'variant_id' => $variant->id,
                'quantity' => 1,
            ])
            ->assertRedirect(route('cart.index'));

        $this->assertSame(1, Cart::query()->where('user_id', $admin->id)->count());
        $this->assertSame(1, CartItem::query()->count());

        $this->actingAs($admin)
            ->get(route('checkout.review'))
            ->assertRedirect(route('home'));
    }

    public function test_administrator_with_customer_role_can_use_cart_and_account(): void
    {
        $admin = $this->createAdminUser();
        $admin->roles()->attach(Role::query()->firstOrCreate(['name' => 'customer']));

        $this->actingAs($admin)
            ->get(route('cart.index'))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('account.index'))
            ->assertOk();
    }

    public function test_invalid_variant_id_is_rejected(): void
    {
        $user = $this->createCustomerUser();

        $response = $this->actingAs($user)->post(route('cart.items.store'), [
            'variant_id' => 999999,
            'quantity' => 1,
        ]);

        $response->assertSessionHasErrors('variant_id');
        $this->assertSame(0, CartItem::query()->count());
    }

    private function activeCartFor(User $user): Cart
    {
        return Cart::query()
            ->where('user_id', $user->id)
            ->where('status', Cart::STATUS_ACTIVE)
            ->firstOrFail();
    }
}
