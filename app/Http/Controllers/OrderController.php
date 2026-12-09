<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function confirmation(Request $request, Order $order): View
    {
        $this->authorize('view', $order);

        $order->loadMissing('items');

        return view('orders.show', [
            'order' => $order,
            'isConfirmation' => true,
        ]);
    }

    public function show(Request $request, Order $order): View
    {
        $this->authorize('view', $order);

        $order->loadMissing('items');

        return view('orders.show', [
            'order' => $order,
            'isConfirmation' => false,
        ]);
    }
}
