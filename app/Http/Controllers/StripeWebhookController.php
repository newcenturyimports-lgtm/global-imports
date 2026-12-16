<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;

class StripeWebhookController extends Controller
{
    public function __invoke(Request $request)
    {
        $secret = config('services.stripe.webhook_secret');

        if (! $secret) {
            Log::warning('Stripe webhook received but STRIPE_WEBHOOK_SECRET is not set.');

            return response('Webhook not configured', 500);
        }

        try {
            $event = Webhook::constructEvent(
                $request->getContent(),
                (string) $request->header('Stripe-Signature'),
                $secret,
            );
        } catch (SignatureVerificationException|\UnexpectedValueException $e) {
            return response('Invalid signature', 400);
        }

        // Stripe retries until it gets a 2xx, so the same event can arrive
        // twice. Recording the id first means the second copy does nothing.
        try {
            DB::table('stripe_events')->insert(['id' => $event->id, 'type' => $event->type, 'created_at' => now()]);
        } catch (UniqueConstraintViolationException) {
            return response('Already processed');
        }

        try {
            $this->handle($event->type, $event->data->object);
        } catch (\Throwable $e) {
            // Forget the event so Stripe's retry gets a second chance at it.
            DB::table('stripe_events')->where('id', $event->id)->delete();
            Log::error("Stripe webhook {$event->type} {$event->id} failed: ".$e->getMessage());

            return response('Handler failed', 500);
        }

        return response('OK');
    }

    protected function handle(string $type, $object): void
    {
        switch ($type) {
            case 'checkout.session.completed':
            case 'checkout.session.async_payment_succeeded':
                // "completed" also fires for bank payments that haven't
                // cleared yet; only a "paid" session is money received.
                if ($object->payment_status === 'paid') {
                    $this->markPaid($object);
                }
                break;

            case 'checkout.session.async_payment_failed':
                $this->orderFor($object)?->transition(Order::FAILED, 'stripe', 'Payment failed');
                break;

            case 'checkout.session.expired':
                $this->orderFor($object)?->transition(Order::CANCELLED, 'stripe', 'Checkout expired without payment');
                break;

            case 'charge.refunded':
                // Partial refunds keep the order as it is; staff can see them in Stripe.
                if ($object->refunded && $object->payment_intent) {
                    Order::where('stripe_payment_intent', $object->payment_intent)->first()
                        ?->transition(Order::REFUNDED, 'stripe', 'Refunded in full');
                }
                break;
        }
    }

    protected function orderFor($session): ?Order
    {
        return Order::where('stripe_session_id', $session->id)->first()
            ?? Order::find((int) ($session->metadata->order_id ?? 0));
    }

    protected function markPaid($session): void
    {
        $order = $this->orderFor($session);

        if (! $order) {
            Log::warning("Paid Stripe session {$session->id} has no matching order.");

            return;
        }

        if ((int) $session->amount_total < $order->subtotal_cents + $order->delivery_fee_cents ||$session->currency !== $order->currency) {
            Log::error("Stripe session {$session->id} amount/currency does not match order {$order->number}.");

            return;
        }

        $details = $session->customer_details;

        $moved = $order->transition(Order::PAID, 'stripe', 'Payment received', [
            'stripe_session_id'     => $session->id,
            'stripe_payment_intent' => $session->payment_intent,
            // What the customer typed at checkout, unless Stripe has better.
            'email'                 => $details->email ?? $order->email,
            'name'                  => $order->name ?? $details->name ?? null,
            'phone'                 => $order->phone ?? $details->phone ?? null,
            'tax_cents'             => (int) ($session->total_details->amount_tax ?? 0),
            'total_cents'           => (int) $session->amount_total,
            'paid_at'               => now(),
        ]);

        if ($moved) {
            $this->notifyStore($order->load('items'));
        }
    }

    protected function notifyStore(Order $order): void
    {
        $notify = config('mail.inquiry_notify');

        if (! $notify) {
            return;
        }

        $body = "New paid order {$order->number} — ".Order::money($order->total_cents)."\n\n"
            ."Customer: {$order->name} <{$order->email}>\n"
            .($order->phone ? "Phone:    {$order->phone}\n" : '')
            .($order->isDelivery()
                ? "Fulfilment: Uber delivery to {$order->deliveryAddressLine()}".($order->delivery_notes ? "\nNotes:    {$order->delivery_notes}" : '')."\n"
                    ."Pack it, then press \"Request Uber courier\" in the admin.\n\n"
                : "Fulfilment: pickup at Global Market\n\n")
            .$order->items->map(fn ($i) => sprintf('  %3d x  %s%s  %s', $i->qty, $i->name, $i->weight ? " ({$i->weight})" : '', Order::money($i->line_cents)))->implode("\n")
            ."\n\nOpen it in the admin: ".route('admin.orders.show', $order)."\n";

        try {
            Mail::raw($body, function ($m) use ($notify, $order) {
                $m->to($notify)->subject("Paid order {$order->number} — Global Market");

                if ($order->email) {
                    $m->replyTo($order->email, $order->name);
                }
            });
        } catch (\Throwable $e) {
            Log::warning('Order email failed: '.$e->getMessage());
        }
    }
}
