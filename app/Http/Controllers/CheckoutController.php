<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Order;
use App\Models\Product;
use App\Services\StripeCheckout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CheckoutController extends Controller
{
    /**
     * Turn the cart into a pending order and send the customer to Stripe.
     *
     * Only slugs and quantities come from the browser. Every price, name and
     * total is read from the database here.
     */
    public function start(Request $request, StripeCheckout $stripe)
    {
        if (! config('services.stripe.secret')) {
            return back()->withErrors(['checkout' => 'Online payment isn\'t switched on yet. Please send a quote request instead.']);
        }

        $data = $request->validate([
            'items' => 'required|string|max:40000',
        ]);

        $wanted = $this->wanted($data['items']);

        if ($wanted->isEmpty()) {
            return back()->withErrors(['checkout' => 'Your list is empty. Add a product before paying.']);
        }

        $products = Product::whereIn('slug', $wanted->keys())->get()->keyBy('slug');

        $unpayable = $wanted->keys()
            ->reject(fn ($slug) => $products->get($slug)?->priceCents())
            ->map(fn ($slug) => $products->get($slug)?->name ?? $slug);

        if ($unpayable->isNotEmpty()) {
            return back()->withErrors([
                'checkout' => 'These items don\'t have an online price yet, so they can only be quoted: '
                    .$unpayable->implode(', ').'. Remove them to pay for the rest.',
            ]);
        }

        $order = DB::transaction(function () use ($wanted, $products) {
            $lines = $wanted->map(function ($qty, $slug) use ($products) {
                $product = $products[$slug];
                $unit = $product->priceCents();

                return [
                    'product_slug' => $product->slug,
                    'name'         => $product->name,
                    'brand'        => Brand::remembered($product->brand)?->name ?? $product->brand,
                    'weight'       => $product->weight,
                    'unit_cents'   => $unit,
                    'qty'          => $qty,
                    'line_cents'   => $unit * $qty,
                ];
            })->values();

            $subtotal = $lines->sum('line_cents');

            $order = Order::create([
                'number'         => Order::newNumber(),
                'status'         => Order::PENDING,
                'fulfilment'     => 'pickup',
                'currency'       => config('services.stripe.currency'),
                'subtotal_cents' => $subtotal,
                'total_cents'    => $subtotal,
            ]);

            $order->items()->createMany($lines->all());
            $order->events()->create(['to_status' => Order::PENDING, 'actor' => 'customer', 'note' => 'Checkout started']);

            return $order;
        });

        try {
            $session = $stripe->createSession($order->load('items'));
        } catch (\Throwable $e) {
            Log::error('Stripe checkout session failed for order '.$order->number.': '.$e->getMessage());
            $order->transition(Order::CANCELLED, 'system', 'Could not start Stripe checkout');

            return back()->withErrors(['checkout' => 'We couldn\'t reach the payment page just now. Please try again in a minute.']);
        }

        $order->update(['stripe_session_id' => $session['id']]);

        return redirect()->away($session['url']);
    }

    /**
     * Where Stripe sends the customer afterwards. This page only *shows* the
     * order; it never marks it paid. That happens in the webhook, which is
     * the only signal Stripe signs.
     */
    public function success(Request $request)
    {
        $order = Order::with('items')
            ->where('stripe_session_id', (string) $request->query('session_id'))
            ->first();

        if (! $order) {
            return redirect()->route('home');
        }

        return view('checkout.success', compact('order'));
    }

    protected function wanted(string $json)
    {
        $posted = json_decode($json, true);

        if (! is_array($posted)) {
            return collect();
        }

        return collect($posted)
            ->filter(fn ($row) => is_array($row) && ! empty($row['slug']) && is_string($row['slug']))
            ->mapWithKeys(fn ($row) => [
                $row['slug'] => max(1, min(999, (int) ($row['qty'] ?? 1))),
            ])
            ->take(100);
    }
}
