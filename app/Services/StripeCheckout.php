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
            ])->when($order->delivery_fee_cents > 0, fn ($lines) => $lines->push([
                'quantity' => 1,
                'price_data' => [
                    'currency' => $order->currency,
                    'unit_amount' => $order->delivery_fee_cents,
                    // Stripe Tax's shipping code, so the fee isn't taxed as groceries.
                    'product_data' => ['name' => 'Delivery by Uber', 'tax_code' => 'txcd_92010001'],
                ],
            ]))->all(),
            // Name and phone were taken on our checkout page; the email is
            // prefilled so Stripe's receipt goes to the same address.
            'customer_email' => $order->email,
            'custom_text' => [
                'submit' => ['message' => $order->isDelivery()
                    ? 'Delivered by an Uber courier to '.$order->deliveryAddressLine().'. You will get a text with a tracking link when the courier is on the way.'
                    : 'Pickup at Global Market, 9926 W 87th St, Overland Park, KS. We will email you when your order is ready.'],
            ],
            // Stripe swaps {CHECKOUT_SESSION_ID} in itself, so it must not be URL-encoded.
            'success_url' => route('checkout.success').'?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('checkout.show'),
        ];

        if (config('services.stripe.automatic_tax')) {
            // Stripe Tax rates a sale by the customer's shipping address when
            // it has one, so give it where the goods actually change hands:
            // the shop for pickup, the customer's door for delivery. Their
            // card's billing address (maybe another state) is never used.
            $where = $order->isDelivery() ? $order->delivery_address : config('store.pickup');

            $customer = $this->client()->customers->create([
                'email' => $order->email,
                'name' => $order->name,
                'phone' => $order->phone,
                'shipping' => [
                    'name' => $order->name,
                    'address' => [
                        'line1' => $where['street'],
                        'line2' => $where['unit'] ?? null,
                        'city' => $where['city'],
                        'state' => $where['state'],
                        'postal_code' => $where['zip'],
                        'country' => $where['country'] ?? 'US',
                    ],
                ],
                'metadata' => ['order_number' => $order->number],
            ], ['idempotency_key' => 'checkout-customer-'.$order->id]);

            unset($params['customer_email']);
            $params['customer'] = $customer->id;
            $params['automatic_tax'] = ['enabled' => true];
        }

        $session = $this->client()->checkout->sessions->create($params, [
            'idempotency_key' => 'checkout-order-'.$order->id,
        ]);

        return ['id' => $session->id, 'url' => $session->url];
    }
}
