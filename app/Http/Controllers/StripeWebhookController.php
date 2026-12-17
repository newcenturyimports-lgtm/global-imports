<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\SiteEvent;
use App\Models\User;
use App\Services\OrderMailer;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;

class StripeWebhookController extends Controller
{
    public function __invoke(Request $request)
    {
        $secret = config('services.stripe.webhook_secret');

        if (! $secret) {
            SiteEvent::once('error', 'payment', 'Stripe sent a payment update, but STRIPE_WEBHOOK_SECRET is not set on the server. Paid orders will not be marked paid until it is.');

            return response('Webhook not configured', 500);
        }

        try {
            $event = Webhook::constructEvent(
                $request->getContent(),
                (string) $request->header('Stripe-Signature'),
                $secret,
            );
        } catch (SignatureVerificationException|\UnexpectedValueException $e) {
            SiteEvent::once('error', 'payment', 'A Stripe payment update was rejected because its signature did not match STRIPE_WEBHOOK_SECRET. If paid orders are not showing as paid, that secret on the server is wrong (live and test mode have different ones).');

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
            SiteEvent::error('payment', "Handling Stripe's {$event->type} update failed (Stripe will retry it): ".$e->getMessage(), [
                'stripe_event' => $event->id,
            ]);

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
                $order = $this->orderFor($object);
                $order?->transition(Order::FAILED, 'stripe', 'Payment failed');
                SiteEvent::warning('payment', ($order?->number ?? 'An order').': the bank payment failed after checkout.', [], $order);
                break;

            case 'checkout.session.expired':
                $order = $this->orderFor($object);

                if ($order?->transition(Order::CANCELLED, 'stripe', 'Checkout expired without payment')) {
                    SiteEvent::info('payment', "{$order->number}: the customer left the payment page without paying (checkout expired).", [], $order);
                }
                break;

            // A card declined on Stripe's page. The customer can try another
            // card on the same page, so the order is left as it is.
            case 'payment_intent.payment_failed':
                $order = Order::find((int) ($object->metadata->order_id ?? 0));
                $error = $object->last_payment_error ?? null;
                $card = $error->payment_method->card ?? null;

                SiteEvent::warning('payment', ($order?->number ?? 'An order').': card payment failed: '.($error->message ?? 'no reason given'), [
                    'code' => $error->code ?? null,
                    'decline_code' => $error->decline_code ?? null,
                    'card' => $card ? ucfirst((string) $card->brand).' ending '.$card->last4 : null,
                ], $order);
                break;

            case 'charge.refunded':
                // Partial refunds keep the order as it is; staff can see them in Stripe.
                if ($object->refunded && $object->payment_intent) {
                    $order = Order::where('stripe_payment_intent', $object->payment_intent)->first();

                    if ($order?->transition(Order::REFUNDED, 'stripe', 'Refunded in full')) {
                        SiteEvent::info('payment', "{$order->number}: refunded in full.", [], $order);
                    }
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
            SiteEvent::error('payment', "Stripe took a payment (session {$session->id}) that matches no order here. Check it in the Stripe dashboard.");

            return;
        }

        if ((int) $session->amount_total < $order->subtotal_cents + $order->delivery_fee_cents ||$session->currency !== $order->currency) {
            SiteEvent::error('payment', "{$order->number}: Stripe's paid amount (".Order::money((int) $session->amount_total).") doesn't match the order total, so it was NOT marked paid. Check it in Stripe.", [], $order);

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
            SiteEvent::info('payment', "{$order->number}: payment received, ".Order::money($order->total_cents).($order->isDelivery() ? ' (delivery)' : ' (pickup)'), [], $order);
            $this->notifyStore($order->load('items'));
            app(OrderMailer::class)->confirmation($order);
        }
    }

    protected function notifyStore(Order $order): void
    {
        $notify = collect([config('mail.inquiry_notify')])
            ->merge(User::where('notify_orders', true)->pluck('email'))
            ->filter()
            ->unique()
            ->values()
            ->all();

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
            SiteEvent::error('email', "The paid-order email for {$order->number} to ".implode(', ', $notify).' could not be sent: '.$e->getMessage(), [], $order);
        }
    }
}
