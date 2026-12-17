<?php

namespace App\Http\Controllers;

use App\Models\Order;

/**
 * The customer's own order page, reached from the link in their emails.
 * There is no login: the long random token in the link is the key.
 */
class OrderStatusController extends Controller
{
    public function show(string $token)
    {
        $order = Order::with('items')->where('access_token', $token)->firstOrFail();

        return view('orders.status', compact('order'));
    }
}
