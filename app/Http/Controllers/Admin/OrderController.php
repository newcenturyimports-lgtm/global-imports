<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->get('status');

        $orders = Order::query()
            ->withCount('items')
            // Abandoned checkouts are noise; hide them unless asked for.
            ->when($status, fn ($q) => $q->where('status', $status), fn ($q) => $q->where('status', '!=', Order::PENDING))
            ->when($request->get('q'), fn ($q, $term) => $q->where(fn ($q) => $q
                ->where('number', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%")
                ->orWhere('name', 'like', "%{$term}%")))
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders,
            'filters' => $request->only(['q', 'status']),
        ]);
    }

    public function show(Order $order)
    {
        return view('admin.orders.show', ['order' => $order->load('items', 'events')]);
    }

    public function collected(Request $request, Order $order)
    {
        $moved = $order->transition(Order::COLLECTED, $request->user()->email, 'Picked up in store');

        return back()->with($moved ? 'status' : 'error', $moved
            ? "Order {$order->number} marked as collected."
            : "Order {$order->number} can't be marked collected while it is \"{$order->statusLabel()}\".");
    }
}
