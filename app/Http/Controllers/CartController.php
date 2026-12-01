<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Services\Cart\CartService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CartController extends Controller
{
    public function __construct(private readonly CartService $carts) {}

    public function index(Request $request): View
    {
        $cart = $this->carts->activeCart($request->user());

        return view('cart.index', [
            'summary' => $this->carts->summary($cart),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'variant_id' => [
                'required',
                'integer',
                Rule::exists('product_variants', 'id')->whereNull('deleted_at'),
            ],
            'quantity' => ['required', 'integer', 'min:1', 'max:'.CartService::MAX_QUANTITY],
        ]);

        $this->carts->addItem(
            $request->user(),
            (int) $validated['variant_id'],
            (int) $validated['quantity'],
        );

        return redirect()
            ->route('cart.index')
            ->with('status', 'Added to your cart.');
    }

    public function update(Request $request, CartItem $cartItem): RedirectResponse
    {
        $this->authorize('update', $cartItem);

        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:'.CartService::MAX_QUANTITY],
        ]);

        $this->carts->updateItem(
            $request->user(),
            $cartItem,
            (int) $validated['quantity'],
        );

        return redirect()
            ->route('cart.index')
            ->with('status', 'Cart updated.');
    }

    public function destroy(Request $request, CartItem $cartItem): RedirectResponse
    {
        $this->authorize('delete', $cartItem);

        $this->carts->removeItem($request->user(), $cartItem);

        return redirect()
            ->route('cart.index')
            ->with('status', 'Item removed from your cart.');
    }
}
