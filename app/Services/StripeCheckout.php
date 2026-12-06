<?php

namespace App\Services;

use App\Models\Order;
use Stripe\StripeClient;

/**
 * The only place that talks to Stripe. Controllers hand it an order whose
 * totals were already worked out on the server; nothing here reads a price
 * from the request.
 */
class StripeCheckout
{
    public function client(): StripeClient
    {
        return new StripeClient(config('services.stripe.secret'));
    }

    /** @return array{id: string, url: string} */
    public function createSession(Order $order): array
    {
        $params = [
            'mode' => 'payment',
            'client_reference_id' => (string) $order->id,
            'metadata' => ['order_id' => (string) $order->id, 'order_number' => $order->number],
            'payment_intent_data' => [
                'metadata' => ['order_id' => (string) $order->id, 'order_number' => $order->number],
            ],
            'line_items' => $order->items->map(fn ($item) => [
                'quantity' => $item->qty,
                'price_data' => [
                    'currency' => $order->currency,
                    'unit_amount' => $item->unit_cents,
                    'product_data' => [
                        'name' => $item->name.($item->weight ? " ({$item->weight})" : ''),
                    ],
                ],
            ])->all(),
            'phone_number_collection' => ['enabled' => true],
            'custom_text' => [
                'submit' => ['message' => 'Pickup at Global Market, 9930 W 87th St, Overland Park, KS. We will email you when your order is ready.'],
            ],
            // Stripe swaps {CHECKOUT_SESSION_ID} in itself, so it must not be URL-encoded.
            'success_url' => route('checkout.success').'?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('quote.show'),
        ];

        if (config('services.stripe.automatic_tax')) {
            $params['automatic_tax'] = ['enabled' => true];
            // Stripe Tax works from the customer's address, so it must be asked for.
            $params['billing_address_collection'] = 'required';
        }

        $session = $this->client()->checkout->sessions->create($params, [
            'idempotency_key' => 'checkout-order-'.$order->id,
        ]);

        return ['id' => $session->id, 'url' => $session->url];
    }
}
