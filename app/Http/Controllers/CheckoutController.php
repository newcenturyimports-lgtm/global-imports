<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Order;
use App\Models\Product;
use App\Models\SiteEvent;
use App\Services\StripeCheckout;
use App\Services\UberDirect;
use App\Services\UberDirectException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CheckoutController extends Controller
{
    /**
     * The details step. The cart itself lives in the browser, so the summary
     * on this page is drawn by Alpine; the server re-prices it on submit.
     */
    public function show()
    {
        return view('checkout.show');
    }

    /**
     * Turn the cart into a pending order and send the customer to Stripe.
     *
     * Only slugs and quantities come from the browser. Every price, name and
     * total is read from the database here.
     */
    public function start(Request $request, StripeCheckout $stripe, UberDirect $uber)
    {
        $address = $notes = null;

        if (! config('services.stripe.secret')) {
            SiteEvent::error('checkout', 'A shopper tried to pay, but STRIPE_SECRET is not set on the server, so online payment is off.');

            return back()->withErrors(['checkout' => 'Online payment isn\'t switched on yet. Please send a quote request instead.']);
        }

        $data = $request->validate([
            'name'       => 'required|string|max:120',
            'email'      => 'required|email|max:160',
            'phone'      => 'required|string|max:40',
            'items'      => 'required|string|max:40000',
            'fulfilment' => 'nullable|in:pickup,delivery',
        ]);

        $delivery = ($data['fulfilment'] ?? 'pickup') === 'delivery';

        if ($delivery && ! UberDirect::enabled()) {
            SiteEvent::warning('checkout', 'A shopper chose delivery, but the Uber Direct keys are not set on the server.');

            return back()->withInput()->withErrors(['checkout' => 'Delivery isn\'t available right now. Please choose pickup.']);
        }

        if ($delivery) {
            $address = $this->validateAddress($request);
            $notes = $request->validate(['delivery_notes' => 'nullable|string|max:280'])['delivery_notes'] ?? null;

            if (! UberDirect::phone($data['phone'])) {
                SiteEvent::warning('checkout', 'Delivery checkout stopped: the phone number is not a US number the courier can call.');

                return back()->withInput()->withErrors(['phone' => 'The courier needs a US phone number, like 913-555-0100.']);
            }
        }

        $wanted = $this->wanted($data['items']);

        if ($wanted->isEmpty()) {
            SiteEvent::warning('checkout', 'Checkout stopped: the cart arrived empty.');

            return back()->withErrors(['checkout' => 'Your list is empty. Add a product before paying.']);
        }

        $products = Product::whereIn('slug', $wanted->keys())->get()->keyBy('slug');

        $unpayable = $wanted->keys()
            ->reject(fn ($slug) => $products->get($slug)?->priceCents())
            ->map(fn ($slug) => $products->get($slug)?->name ?? $slug);

        if ($unpayable->isNotEmpty()) {
            SiteEvent::warning('checkout', 'Checkout stopped: items without an online price were in the cart.', [
                'items' => $unpayable->values()->all(),
            ]);

            return back()->withErrors([
                'checkout' => 'These items don\'t have an online price yet, so they can only be quoted: '
                    .$unpayable->implode(', ').'. Remove them to pay for the rest.',
            ]);
        }

        // The fee shown in the browser is only a preview: price it again here.
        $fee = 0;

        if ($delivery) {
            try {
                $fee = $uber->quote($address)['fee_cents'];
            } catch (UberDirectException $e) {
                SiteEvent::warning('checkout', 'Delivery checkout stopped: '.$e->getMessage(), [
                    'area' => "{$address['city']}, {$address['state']} {$address['zip']}",
                    'code' => $e->uberCode,
                ]);

                return back()->withInput()->withErrors(['checkout' => $e->getMessage()]);
            }
        }

        $order = DB::transaction(function () use ($wanted, $products, $data, $delivery, $fee, $address, $notes) {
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
                'number'             => Order::newNumber(),
                'status'             => Order::PENDING,
                'fulfilment'         => $delivery ? 'delivery' : 'pickup',
                'currency'           => config('services.stripe.currency'),
                'subtotal_cents'     => $subtotal,
                'delivery_fee_cents' => $fee,
                'total_cents'        => $subtotal + $fee,
                'name'               => $data['name'],
                'email'              => $data['email'],
                'phone'              => $data['phone'],
                'delivery_address'   => $delivery ? $address : null,
                'delivery_notes'     => $delivery ? $notes : null,
            ]);

            $order->items()->createMany($lines->all());
            $order->events()->create(['to_status' => Order::PENDING, 'actor' => 'customer', 'note' => 'Checkout started']);

            return $order;
        });

        try {
            $session = $stripe->createSession($order->load('items'));
        } catch (\Throwable $e) {
            SiteEvent::error('payment', "Couldn't open the Stripe payment page for {$order->number}: ".$e->getMessage(), [], $order);
            $order->transition(Order::CANCELLED, 'system', 'Could not start Stripe checkout');

            return back()->withErrors(['checkout' => 'We couldn\'t reach the payment page just now. Please try again in a minute.']);
        }

        $order->update(['stripe_session_id' => $session['id']]);
        SiteEvent::info('checkout', "{$order->number}: sent to Stripe to pay ".Order::money($order->total_cents), [
            'fulfilment' => $order->fulfilment,
            'items' => $order->items->sum('qty'),
        ], $order);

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

    /**
     * Price delivery to an address so the checkout page can show it before
     * paying. Nothing is saved; start() asks Uber again when the order is made.
     */
    public function deliveryQuote(Request $request, UberDirect $uber)
    {
        if (! UberDirect::enabled()) {
            return response()->json(['message' => 'Delivery isn\'t available right now. Please choose pickup.'], 422);
        }

        $address = $this->validateAddress($request);

        try {
            $quote = $uber->quote($address);
        } catch (UberDirectException $e) {
            SiteEvent::warning('delivery', 'Delivery price check failed: '.$e->getMessage(), [
                'area' => "{$address['city']}, {$address['state']} {$address['zip']}",
                'code' => $e->uberCode,
            ]);

            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['fee_cents' => $quote['fee_cents'], 'minutes' => $quote['minutes']]);
    }

    protected function validateAddress(Request $request): array
    {
        $address = $request->validate([
            'street' => 'required|string|max:120',
            'unit'   => 'nullable|string|max:40',
            'city'   => 'required|string|max:80',
            'state'  => ['required', 'string', 'regex:/^[A-Za-z]{2}$/'],
            'zip'    => ['required', 'string', 'regex:/^\d{5}(-\d{4})?$/'],
        ], [
            'state.regex' => 'Use the two-letter state, like KS or MO.',
            'zip.regex'   => 'Enter a 5-digit ZIP code.',
        ]);

        return ['state' => strtoupper($address['state']), 'unit' => $address['unit'] ?? null] + $address;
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
