<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $cart = $user->activeCart()->withCount('items')->first();
        $orders = $user->isCustomer()
            ? $user->orders()->latest('id')->limit(10)->get()
            : collect();

        return view('account.index', [
            'user' => $user,
            'addressCount' => $user->addresses()->count(),
            'cartItemCount' => (int) ($cart?->items_count ?? 0),
            'orders' => $orders,
        ]);
    }
}
