<?php

namespace App\Services;

use App\Models\Inquiry;
use App\Models\SiteEvent;
use Illuminate\Support\Facades\Mail;

/**
 * The two emails every inquiry produces: one to the store inbox, and a
 * confirmation to the customer so they know it arrived.
 *
 * Both are best-effort. The inquiry is already saved and shows in the admin,
 * so a mail server being down must never lose it or break the form.
 */
class InquiryMailer
{
    public function send(Inquiry $inquiry): void
    {
        $this->notifyStore($inquiry);
        $this->confirmToCustomer($inquiry);
    }

    public function notifyStore(Inquiry $inquiry): void
    {
        $inbox = config('mail.inquiry_notify');

        if (! $inbox) {
            return;
        }

        $kind = strtolower($inquiry->typeLabel());

        $body = "New {$kind} {$inquiry->reference()} from {$inquiry->name}\n\n"
            .$this->details($inquiry)
            ."\nOpen it in the admin: ".route('admin.inquiries.show', $inquiry)."\n"
            .($inquiry->email
                ? "Reply to this email to answer {$inquiry->name} directly.\n"
                : "The customer should be messaging the store's WhatsApp with this reference now.\n");

        $this->deliver($inbox, "{$inquiry->reference()} — new {$kind} from {$inquiry->name}", $body,
            replyTo: $inquiry->email ? [$inquiry->email, $inquiry->name] : null);
    }

    public function confirmToCustomer(Inquiry $inquiry): void
    {
        if (! $inquiry->email) {
            return;
        }

        $body = "Hello {$inquiry->name},\n\n"
            ."Thank you for contacting Global Market. We have received your request "
            ."and will get back to you as soon as we can, usually within one business day.\n\n"
            ."Your reference is {$inquiry->reference()}. Here is what you sent us:\n\n"
            .$this->details($inquiry)
            ."\nIf anything needs changing, just reply to this email.\n\n"
            ."Global Market — New Century Imports\n"
            ."9930 W 87th Street, Overland Park, KS 66212\n"
            ."+1 (913) 227-9959 · ".config('app.url')."\n";

        $inbox = config('mail.inquiry_notify');

        $this->deliver($inquiry->email, "We received your request {$inquiry->reference()} — Global Market", $body,
            replyTo: $inbox ? [$inbox, 'Global Market'] : null);
    }

    /** The customer's request as plain text, shared by both emails. */
    protected function details(Inquiry $inquiry): string
    {
        $lines = array_filter([
            'Name'        => $inquiry->name,
            'Email'       => $inquiry->email,
            'Phone'       => $inquiry->phone,
            'Company'     => $inquiry->company,
            'Delivery to' => $inquiry->destination,
            'Product'     => $inquiry->items ? null : $inquiry->product,
            'Quantity'    => $inquiry->items ? null : $inquiry->quantity,
        ]);

        $text = collect($lines)->map(fn ($v, $k) => str_pad($k.':', 13).$v)->implode("\n")."\n";

        if ($inquiry->items) {
            $text .= "\nProducts:\n".collect($inquiry->items)
                ->map(fn ($i) => sprintf('  %4d x  %s%s', $i['qty'], $i['name'], ! empty($i['weight']) ? " ({$i['weight']})" : ''))
                ->implode("\n")."\n";
        }

        if (filled($inquiry->message)) {
            $text .= "\nMessage:\n{$inquiry->message}\n";
        }

        return $text;
    }

    /** Send one plain-text email, logging rather than throwing on failure. */
    protected function deliver(string $to, string $subject, string $body, ?array $replyTo = null): void
    {
        try {
            Mail::raw($body, function ($m) use ($to, $subject, $replyTo) {
                $m->to($to)->subject($subject);

                if ($replyTo) {
                    $m->replyTo(...$replyTo);
                }
            });
        } catch (\Throwable $e) {
            SiteEvent::error('email', "Email \"{$subject}\" to {$to} could not be sent: ".$e->getMessage());
        }
    }
}
