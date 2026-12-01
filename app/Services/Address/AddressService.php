<?php

namespace App\Services\Address;

use App\Models\Address;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AddressService
{
    public function create(User $user, array $data): Address
    {
        return DB::transaction(function () use ($user, $data) {
            $this->lockUser($user);

            $hasAddresses = $user->addresses()->exists();
            $makeDefault = ! $hasAddresses || (bool) ($data['is_default'] ?? false);

            if ($makeDefault) {
                $user->addresses()->update(['is_default' => false]);
            }

            unset($data['is_default']);

            $address = $user->addresses()->create([
                ...$data,
                'is_default' => $makeDefault,
            ]);

            $this->normalizeDefault($user);

            return $address->refresh();
        });
    }

    public function update(User $user, Address $address, array $data): Address
    {
        return DB::transaction(function () use ($user, $address, $data) {
            $this->lockUser($user);

            $makeDefault = array_key_exists('is_default', $data)
                ? (bool) $data['is_default']
                : $address->is_default;

            unset($data['is_default']);

            if ($makeDefault) {
                $user->addresses()
                    ->where('id', '!=', $address->id)
                    ->update(['is_default' => false]);
            }

            $address->fill($data);
            $address->is_default = $makeDefault;
            $address->save();

            $this->normalizeDefault($user);

            return $address->refresh();
        });
    }

    public function delete(User $user, Address $address): void
    {
        DB::transaction(function () use ($user, $address) {
            $this->lockUser($user);

            $address->delete();

            $this->normalizeDefault($user);
        });
    }

    public function makeDefault(User $user, Address $address): void
    {
        DB::transaction(function () use ($user, $address) {
            $this->lockUser($user);

            $user->addresses()->update(['is_default' => false]);
            $address->forceFill(['is_default' => true])->save();

            $this->normalizeDefault($user);
        });
    }

    private function lockUser(User $user): void
    {
        User::query()->whereKey($user->id)->lockForUpdate()->first();
    }

    /**
     * Keep exactly one default address whenever the customer has addresses.
     */
    private function normalizeDefault(User $user): void
    {
        $addresses = $user->addresses()
            ->lockForUpdate()
            ->orderByDesc('id')
            ->get(['id', 'is_default']);

        if ($addresses->isEmpty()) {
            return;
        }

        $defaults = $addresses->where('is_default', true);

        if ($defaults->count() > 1) {
            $keep = $defaults->sortByDesc('id')->first();

            $user->addresses()
                ->where('id', '!=', $keep->id)
                ->update(['is_default' => false]);

            return;
        }

        if ($defaults->isEmpty()) {
            $latest = $addresses->sortByDesc('id')->first();

            $latest->forceFill(['is_default' => true])->save();
        }
    }
}
