<?php

namespace App\Services;

use App\Models\Order;
use App\Models\SiteEvent;
use Illuminate\Support\Facades\Mail;

/**
 * The emails a customer gets about their order: confirmation when Stripe
 * confirms payment, "ready for pickup", and "your courier is on the way".
 * Each links to the order's own page, where they can follow its progress.
 *
 * Best-effort like InquiryMailer: the order is already saved, so a mail
 * server being down is logged in Activity and never breaks the request.
 */
class OrderMailer
{
    public function confirmation(Order $order): void
    {
        $next = $order->isDelivery()
            ? "We'll pack your order and send an Uber courier to {$order->deliveryAddressLine()}.\n"
                ."When the courier is on the way you'll get a text and an email with a live tracking link.\n"
                .$this->whenOpen()
            : "We'll email you as soon as it's ready to collect from ".config('store.address').".\n"
                .'We\'re open '.config('store.hours').'.';

        $this->send($order, "Order {$order->number} confirmed — Global Market",
            "Thank you for your order. We've received your payment.\n\n"
            .$this->summary($order)
            ."\n{$next}\n\n"
            ."Follow your order here:\n{$order->statusUrl()}\n");
    }

    public function readyForPickup(Order $order): void
    {
        $this->send($order, "Order {$order->number} is ready for pickup — Global Market",
            "Good news: your order {$order->number} is packed and ready.\n\n"
            ."Collect it from Global Market, ".config('store.address').".\n"
            .'We\'re open '.config('store.hours').".\n"
            ."Give your name or order number at the counter. We'll hold it for ".config('store.pickup_hold_days')." days.\n\n"
            .$this->summary($order)
            ."\nYour order page:\n{$order->statusUrl()}\n");
    }

    public function courierOnTheWay(Order $order): void
    {
        $this->send($order, "Your order {$order->number} is on its way — Global Market",
            "An Uber courier is collecting your order {$order->number} from our shop now, "
            ."and will bring it to {$order->deliveryAddressLine()}.\n\n"
            .($order->tracking_url ? "Track the courier live:\n{$order->tracking_url}\n\n" : '')
            ."The courier may call or text {$order->phone} if they need directions.\n\n"
            .$this->summary($order)
            ."\nYour order page:\n{$order->statusUrl()}\n");
    }

    protected function summary(Order $order): string
    {
        return "Order {$order->number}\n"
            .$order->items->map(fn ($i) => sprintf('  %3d x  %s%s  %s', $i->qty, $i->name, $i->weight ? " ({$i->weight})" : '', Order::money($i->line_cents)))->implode("\n")."\n"
            .($order->delivery_fee_cents ? '  Delivery by Uber  '.Order::money($order->delivery_fee_cents)."\n" : '')
            .($order->tax_cents ? '  Tax  '.Order::money($order->tax_cents)."\n" : '')
            .'  Total  '.Order::money($order->total_cents)."\n";
    }

    /** Orders paid while the shop is shut go out when it opens; say so. */
    protected function whenOpen(): string
    {
        return 'Deliveries go out while the shop is open, '.config('store.hours').'.';
    }

    protected function send(Order $order, string $subject, string $body): void
    {
        if (! $order->email) {
            return;
        }

        $inbox = config('mail.inquiry_notify');

        $body = "Hello {$order->name},\n\n{$body}\n"
            ."Questions? Just reply to this email or call ".config('store.phone').".\n\n"
            ."Global Market — New Century Imports\n"
            .config('store.address')."\n";

        try {
            Mail::raw($body, function ($m) use ($order, $subject, $inbox) {
                $m->to($order->email, $order->name)->subject($subject);

                if ($inbox) {
                    $m->replyTo($inbox, 'Global Market');
                }
            });
        } catch (\Throwable $e) {
            SiteEvent::error('email', "\"{$subject}\" could not be sent to the customer: ".$e->getMessage(), [], $order);

            return;
        }

        SiteEvent::info('email', "Emailed the customer: \"{$subject}\"", [], $order);
    }
}
