<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerAddressTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_address_is_forced_to_default(): void
    {
        $user = $this->createCustomerUser();

        $response = $this->actingAs($user)->post(route('account.addresses.store'), $this->addressData());

        $response->assertRedirect(route('account.addresses.index'));

        $address = Address::query()->where('user_id', $user->id)->firstOrFail();

        $this->assertTrue($address->is_default);
        $this->assertSame('ID', $address->country_code);
    }

    public function test_second_address_does_not_replace_the_existing_default(): void
    {
        $user = $this->createCustomerUser();

        $this->actingAs($user)->post(route('account.addresses.store'), $this->addressData());
        $this->actingAs($user)->post(route('account.addresses.store'), $this->addressData([
            'label' => 'Office',
            'address_line' => 'Jl. Kedua No. 2',
        ]));

        $addresses = Address::query()->where('user_id', $user->id)->orderBy('id')->get();

        $this->assertCount(2, $addresses);
        $this->assertTrue($addresses[0]->is_default);
        $this->assertFalse($addresses[1]->is_default);
    }

    public function test_making_an_address_default_unsets_the_previous_default(): void
    {
        $user = $this->createCustomerUser();

        $this->actingAs($user)->post(route('account.addresses.store'), $this->addressData());
        $second = Address::query()->where('user_id', $user->id)->latest('id')->firstOrFail();

        $this->actingAs($user)
            ->patch(route('account.addresses.default', $second))
            ->assertRedirect(route('account.addresses.index'));

        $addresses = Address::query()->where('user_id', $user->id)->get();

        $this->assertSame(1, $addresses->where('is_default', true)->count());
        $this->assertTrue($second->fresh()->is_default);
    }

    public function test_deleting_the_default_address_promotes_another_address(): void
    {
        $user = $this->createCustomerUser();

        $this->actingAs($user)->post(route('account.addresses.store'), $this->addressData());
        $this->actingAs($user)->post(route('account.addresses.store'), $this->addressData(['label' => 'Office']));

        $addresses = Address::query()->where('user_id', $user->id)->orderBy('id')->get();
        $default = $addresses->firstWhere('is_default', true);
        $remaining = $addresses->firstWhere('id', '!=', $default->id);

        $this->actingAs($user)
            ->delete(route('account.addresses.destroy', $default))
            ->assertRedirect(route('account.addresses.index'));

        $this->assertNull(Address::query()->find($default->id));
        $this->assertTrue($remaining->fresh()->is_default);
    }

    public function test_customer_cannot_read_or_mutate_another_customers_address(): void
    {
        $owner = $this->createCustomerUser();
        $intruder = $this->createCustomerUser();

        $address = $this->makeAddress($owner);

        $this->actingAs($intruder)
            ->get(route('account.addresses.edit', $address))
            ->assertForbidden();

        $this->actingAs($intruder)
            ->patch(route('account.addresses.update', $address), $this->addressData(['label' => 'Changed']))
            ->assertForbidden();

        $this->actingAs($intruder)
            ->patch(route('account.addresses.default', $address))
            ->assertForbidden();

        $this->actingAs($intruder)
            ->delete(route('account.addresses.destroy', $address))
            ->assertForbidden();

        $address->refresh();

        $this->assertSame('Home', $address->label);
        $this->assertTrue($address->is_default);
    }

    public function test_address_validation_rejects_invalid_phone_and_postal_code(): void
    {
        $user = $this->createCustomerUser();

        $response = $this->actingAs($user)->from(route('account.addresses.create'))->post(
            route('account.addresses.store'),
            $this->addressData([
                'phone' => 'abc',
                'postal_code' => '12',
            ]),
        );

        $response->assertSessionHasErrors(['phone', 'postal_code']);
        $this->assertSame(0, Address::query()->where('user_id', $user->id)->count());
    }

    public function test_guest_is_redirected_to_customer_login_for_address_pages(): void
    {
        $this->get(route('account.addresses.index'))
            ->assertRedirect(route('customer.login'));
    }

    public function test_administrator_can_manage_own_address_pages(): void
    {
        $admin = $this->createAdminUser();

        $this->actingAs($admin)
            ->get(route('account.addresses.index'))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('account.addresses.create'))
            ->assertOk();

        $this->actingAs($admin)
            ->post(route('account.addresses.store'), $this->addressData())
            ->assertRedirect(route('account.addresses.index'));

        $this->assertSame(1, Address::query()->where('user_id', $admin->id)->count());
    }

    /**
     * @return array<string, string>
     */
    private function addressData(array $overrides = []): array
    {
        return array_merge([
            'label' => 'Home',
            'recipient_name' => 'Ayu Lestari',
            'phone' => '081234567890',
            'address_line' => 'Jl. Contoh No. 1',
            'province' => 'DKI Jakarta',
            'city' => 'Jakarta Selatan',
            'district' => 'Kebayoran Baru',
            'subdistrict' => 'Senayan',
            'postal_code' => '12110',
            'notes' => '',
        ], $overrides);
    }

    private function makeAddress(User $user): Address
    {
        return Address::query()->create([
            'user_id' => $user->id,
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
        ]);
    }
}
