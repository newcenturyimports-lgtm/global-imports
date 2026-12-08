<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A quote request or contact message. Rows are written by QuoteController
 * and InquiryController; the admin reads them and marks them handled.
 */
class Inquiry extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'items' => 'array',
        'handled_at' => 'datetime',
    ];

    public function reference(): string
    {
        return 'Q-'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    /**
     * The message the customer sends the store on WhatsApp. Built from the
     * saved row, so it always matches what the admin panel shows.
     */
    public function whatsappMessage(): string
    {
        if ($this->type === 'whatsapp') {
            return $this->whatsappOrderMessage();
        }

        $lines = ["Hello Global Market, I'd like a quote ({$this->reference()}):", ''];

        foreach ($this->items ?? [] as $item) {
            $lines[] = "• {$item['qty']} × {$item['name']}".(! empty($item['weight']) ? " ({$item['weight']})" : '');
        }

        if (! $this->items && $this->product) {
            $lines[] = '• '.($this->quantity ? "{$this->quantity} × " : '').$this->product;
        }

        $lines[] = '';
        $lines[] = "Name: {$this->name}";
        foreach (['company' => 'Company', 'phone' => 'Phone', 'destination' => 'Delivery'] as $field => $label) {
            if ($this->{$field}) {
                $lines[] = "{$label}: {$this->{$field}}";
            }
        }
        if ($this->message) {
            $lines[] = '';
            $lines[] = $this->message;
        }

        return implode("\n", $lines);
    }

    /**
     * An order placed straight from the quote list. The customer adds their
     * name in the chat, so the message ends by asking for it.
     */
    protected function whatsappOrderMessage(): string
    {
        $lines = ["Hello Global Market, I'd like to order for pickup ({$this->reference()}):", ''];

        $total = 0;
        $priced = true;
        foreach ($this->items ?? [] as $item) {
            $cents = $item['cents'] ?? null;
            $priced = $priced && $cents !== null;
            $total += ($cents ?? 0) * $item['qty'];

            $lines[] = "• {$item['qty']} × {$item['name']}".(! empty($item['weight']) ? " ({$item['weight']})" : '')
                .($cents !== null ? ' — '.Order::money($cents * $item['qty']) : '');
        }

        $lines[] = '';
        $lines[] = $priced
            ? 'Total: '.Order::money($total).' (before any sales tax)'
            : 'Please confirm the prices for me.';
        $lines[] = 'Pickup: '.config('store.trading_name').', '.config('store.address');
        $lines[] = '';
        $lines[] = 'My name: ';

        return implode("\n", $lines);
    }

    /** "WhatsApp" rather than "Whatsapp" wherever the type is shown. */
    public function typeLabel(): string
    {
        return $this->type === 'whatsapp' ? 'WhatsApp order' : ucfirst($this->type);
    }

    public function whatsappUrl(): ?string
    {
        $number = preg_replace('/\D/', '', (string) config('services.whatsapp.number'));

        return $number ? 'https://wa.me/'.$number.'?text='.rawurlencode($this->whatsappMessage()) : null;
    }
}
