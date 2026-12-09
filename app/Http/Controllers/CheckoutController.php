<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Checkout\CheckoutReviewService;
use App\Services\Checkout\PlaceOrderService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CheckoutController extends Controller
{
    public function show(Request $request, CheckoutReviewService $checkoutReview): View
    {
        $customer = $request->user();
        abort_unless($customer instanceof User, 403);

        $addressId = null;
        if ($request->query->has('address_id')) {
            $rawAddressId = $request->query('address_id');
            abort_unless(
                (\is_string($rawAddressId) || \is_int($rawAddressId))
                    && filter_var($rawAddressId, FILTER_VALIDATE_INT) !== false
                    && (int) $rawAddressId > 0,
                404,
            );

            $addressId = (int) $rawAddressId;
        }

        return view('checkout.review', array_merge(
            $checkoutReview->review($customer, $addressId),
            ['idempotencyKey' => (string) Str::uuid()],
        ));
    }

    public function store(Request $request, PlaceOrderService $placeOrder): RedirectResponse
    {
        $customer = $request->user();
        abort_unless($customer instanceof User, 403);

        $validated = $request->validate([
            'address_id' => ['required', 'integer', 'min:1'],
            'idempotency_key' => ['required', 'string', 'max:100'],
        ]);

        $order = $placeOrder->placeOrder(
            $customer,
            (int) $validated['address_id'],
            $validated['idempotency_key'],
        );

        return redirect()->route('orders.confirmation', $order);
    }
}
