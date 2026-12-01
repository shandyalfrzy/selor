<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Services\Address\AddressService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AddressController extends Controller
{
    public function __construct(private readonly AddressService $addresses) {}

    public function index(Request $request): View
    {
        return view('account.addresses.index', [
            'addresses' => $request->user()
                ->addresses()
                ->orderByDesc('is_default')
                ->latest('id')
                ->get(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Address::class);

        return view('account.addresses.form', [
            'address' => new Address(['country_code' => 'ID']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Address::class);

        $data = $this->validated($request);
        $data['is_default'] = $request->boolean('is_default');
        $data['country_code'] = 'ID';

        $this->addresses->create($request->user(), $data);

        return redirect()
            ->route('account.addresses.index')
            ->with('status', 'Address saved.');
    }

    public function edit(Request $request, Address $address): View
    {
        $this->authorize('update', $address);

        return view('account.addresses.form', [
            'address' => $address,
        ]);
    }

    public function update(Request $request, Address $address): RedirectResponse
    {
        $this->authorize('update', $address);

        $data = $this->validated($request);
        $data['is_default'] = $request->boolean('is_default');
        $data['country_code'] = 'ID';

        $this->addresses->update($request->user(), $address, $data);

        return redirect()
            ->route('account.addresses.index')
            ->with('status', 'Address updated.');
    }

    public function destroy(Request $request, Address $address): RedirectResponse
    {
        $this->authorize('delete', $address);

        $this->addresses->delete($request->user(), $address);

        return redirect()
            ->route('account.addresses.index')
            ->with('status', 'Address removed.');
    }

    public function makeDefault(Request $request, Address $address): RedirectResponse
    {
        $this->authorize('update', $address);

        $this->addresses->makeDefault($request->user(), $address);

        return redirect()
            ->route('account.addresses.index')
            ->with('status', 'Default address updated.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'label' => ['nullable', 'string', 'max:80'],
            'recipient_name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:32', 'regex:/^[0-9+\-\s()]{6,32}$/'],
            'address_line' => ['required', 'string', 'max:500'],
            'province' => ['required', 'string', 'max:120'],
            'city' => ['required', 'string', 'max:120'],
            'district' => ['required', 'string', 'max:120'],
            'subdistrict' => ['nullable', 'string', 'max:120'],
            'postal_code' => ['required', 'string', 'regex:/^\d{5}$/'],
            'notes' => ['nullable', 'string', 'max:500'],
            'is_default' => ['sometimes', 'boolean'],
        ]);
    }
}
