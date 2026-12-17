<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\SiteEvent;
use App\Services\OrderMailer;
use App\Services\UberDirect;
use App\Services\UberDirectException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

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
            'unpaid' => $status ? 0 : Order::where('status', Order::PENDING)->count(),
        ]);
    }

    public function show(Order $order)
    {
        return view('admin.orders.show', ['order' => $order->load('items', 'events', 'problems')]);
    }

    /** Book an Uber courier for a packed, paid delivery order. */
    public function requestCourier(Request $request, Order $order, UberDirect $uber, OrderMailer $mailer)
    {
        // Two quick clicks must not book two couriers.
        $lock = Cache::lock('uber-courier-'.$order->id, 60);

        if (! $lock->get()) {
            return back()->with('error', 'A courier is already being requested for this order.');
        }

        try {
            $order->refresh();

            if (! $order->canRequestCourier()) {
                return back()->with('error', "A courier can't be requested for {$order->number} right now.");
            }

            $delivery = $uber->createDelivery($order->load('items'));
        } catch (UberDirectException $e) {
            SiteEvent::error('delivery', "Couldn't book an Uber courier for {$order->number}: ".$e->getMessage(), ['code' => $e->uberCode], $order);

            return back()->with('error', $e->getMessage());
        } finally {
            $lock->release();
        }

        $order->forceFill([
            'uber_delivery_id' => $delivery['id'],
            'delivery_status' => $delivery['status'] ?? 'pending',
            'tracking_url' => $delivery['tracking_url'] ?? null,
        ])->save();
        $order->note($request->user()->email, 'Uber courier requested (Uber charges us '.Order::money((int) ($delivery['fee'] ?? 0)).')');
        SiteEvent::info('delivery', "{$order->number}: Uber courier booked by {$request->user()->email}", [], $order);
        $mailer->courierOnTheWay($order);

        return back()->with('status', "Uber courier requested for {$order->number}.");
    }

    /** Ask Uber for the latest status, for when its webhook hasn't arrived. */
    public function refreshCourier(Order $order, UberDirect $uber)
    {
        if (! $order->uber_delivery_id) {
            return back();
        }

        try {
            $uber->sync($order, $uber->getDelivery($order->uber_delivery_id), 'uber');
        } catch (UberDirectException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', 'Delivery status: '.UberDirect::statusLabel($order->delivery_status).'.');
    }

    public function cancelCourier(Request $request, Order $order, UberDirect $uber)
    {
        if (! $order->uber_delivery_id || in_array($order->delivery_status, UberDirect::FINISHED, true)) {
            return back();
        }

        try {
            $uber->cancelDelivery($order->uber_delivery_id);
        } catch (UberDirectException $e) {
            SiteEvent::warning('delivery', "Uber would not cancel the courier for {$order->number}: ".$e->getMessage(), ['code' => $e->uberCode], $order);

            return back()->with('error', 'Uber would not cancel it: '.$e->getMessage());
        }

        $order->forceFill(['delivery_status' => 'canceled'])->save();
        $order->note($request->user()->email, 'Uber courier cancelled');

        return back()->with('status', 'Courier cancelled. You can request a new one.');
    }

    /** A pickup order is packed: tell the customer to come for it. */
    public function ready(Request $request, Order $order, OrderMailer $mailer)
    {
        if (! $order->canMarkReady()) {
            return back()->with('error', "Order {$order->number} can't be marked ready right now.");
        }

        $order->forceFill(['ready_at' => now()])->save();
        $order->note($request->user()->email, 'Marked ready for pickup; customer emailed');
        $mailer->readyForPickup($order->load('items'));

        return back()->with('status', "Order {$order->number} is ready. We emailed {$order->email}.");
    }

    public function collected(Request $request, Order $order)
    {
        $moved = $order->transition(Order::COLLECTED, $request->user()->email, 'Picked up in store');

        return back()->with($moved ? 'status' : 'error', $moved
            ? "Order {$order->number} marked as collected."
            : "Order {$order->number} can't be marked collected while it is \"{$order->statusLabel()}\".");
    }
}
