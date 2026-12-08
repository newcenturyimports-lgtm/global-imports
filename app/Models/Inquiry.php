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

    public function whatsappUrl(): ?string
    {
        $number = preg_replace('/\D/', '', (string) config('services.whatsapp.number'));

        return $number ? 'https://wa.me/'.$number.'?text='.rawurlencode($this->whatsappMessage()) : null;
    }
}
