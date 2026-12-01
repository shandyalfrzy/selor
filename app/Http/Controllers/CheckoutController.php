<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Checkout\CheckoutReviewService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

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

        return view('checkout.review', $checkoutReview->review($customer, $addressId));
    }
}
