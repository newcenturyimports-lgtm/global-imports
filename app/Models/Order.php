<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Order extends Model
{
    public const PENDING   = 'pending_payment';
    public const PAID      = 'paid';
    public const FAILED    = 'payment_failed';
    public const CANCELLED = 'cancelled';
    public const COLLECTED = 'collected';
    public const REFUNDED  = 'refunded';
    public const DELIVERED = 'delivered';

    // Which status may move to which. Anything not listed is refused, so a
    // late or duplicated webhook can never drag a paid order back to pending.
    protected const TRANSITIONS = [
        self::PENDING   => [self::PAID, self::FAILED, self::CANCELLED],
        self::FAILED    => [self::PAID, self::CANCELLED],
        self::PAID      => [self::COLLECTED, self::DELIVERED, self::REFUNDED],
        self::COLLECTED => [self::REFUNDED],
        self::DELIVERED => [self::REFUNDED],
        self::CANCELLED => [],
        self::REFUNDED  => [],
    ];

    protected $fillable = [
        'number', 'status', 'fulfilment', 'currency', 'subtotal_cents', 'delivery_fee_cents',
        'tax_cents', 'total_cents', 'email', 'name', 'phone', 'delivery_address',
        'delivery_notes', 'stripe_session_id', 'stripe_payment_intent', 'paid_at',
    ];

    protected $casts = [
        'paid_at' => 'datetime',
        'ready_at' => 'datetime',
        'delivery_address' => 'array',
    ];

    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            $order->access_token ??= Str::random(40);
        });
    }

    /** The customer's private page for following this order. */
    public function statusUrl(): string
    {
        return route('order.status', $this->access_token);
    }

    /**
     * Paid orders still waiting on the shop: a pickup not yet marked ready,
     * or a delivery with no courier (or one Uber cancelled or brought back).
     */
    public function scopeToHandle($query)
    {
        return $query->where('status', self::PAID)->where(fn ($q) => $q
            ->where(fn ($q) => $q->where('fulfilment', 'pickup')->whereNull('ready_at'))
            ->orWhere(fn ($q) => $q->where('fulfilment', 'delivery')->where(fn ($q) => $q
                ->whereNull('uber_delivery_id')
                ->orWhereIn('delivery_status', ['canceled', 'returned']))));
    }

    public function canMarkReady(): bool
    {
        return ! $this->isDelivery() && $this->status === self::PAID && ! $this->ready_at;
    }

    /** One line for the customer, in their terms rather than ours. */
    public function customerHeadline(): string
    {
        $courier = $this->delivery_status;

        return match (true) {
            $this->status === self::PENDING   => 'We\'re confirming your payment',
            $this->status === self::FAILED    => 'Your payment didn\'t go through',
            $this->status === self::CANCELLED => 'This order was not paid for, so it was cancelled',
            $this->status === self::REFUNDED  => 'This order was refunded',
            $this->status === self::COLLECTED => 'Collected. Thank you!',
            $this->status === self::DELIVERED => 'Delivered. Enjoy!',
            ! $this->isDelivery()             => $this->ready_at ? 'Ready for pickup' : 'We\'re packing your order',
            $courier === 'pending'            => 'A courier is booked and heading to our shop',
            $courier === 'pickup'             => 'The courier is collecting your order',
            $courier === 'pickup_complete'    => 'On its way to you',
            $courier === 'dropoff'            => 'Arriving soon',
            $courier === 'returned'           => 'The courier couldn\'t deliver it. We\'ll be in touch',
            default                           => 'We\'re packing your order',
        };
    }

    /**
     * The progress steps on the customer's order page.
     *
     * @return list<array{label: string, done: bool}>
     */
    public function customerSteps(): array
    {
        $paid = in_array($this->status, [self::PAID, self::COLLECTED, self::DELIVERED], true);

        if (! $this->isDelivery()) {
            return [
                ['label' => 'Order received', 'done' => $paid],
                ['label' => 'Ready for pickup', 'done' => $this->status === self::COLLECTED || ($paid && $this->ready_at)],
                ['label' => 'Collected', 'done' => $this->status === self::COLLECTED],
            ];
        }

        $moving = in_array($this->delivery_status, ['pending', 'pickup', 'pickup_complete', 'dropoff', 'delivered'], true);

        return [
            ['label' => 'Order received', 'done' => $paid],
            ['label' => 'Courier on the way', 'done' => $this->status === self::DELIVERED || ($paid && $moving)],
            ['label' => 'Delivered', 'done' => $this->status === self::DELIVERED],
        ];
    }

    public function isDelivery(): bool
    {
        return $this->fulfilment === 'delivery';
    }

    public function deliveryAddressLine(): string
    {
        $a = $this->delivery_address ?? [];

        return trim(implode(', ', array_filter([
            trim(($a['street'] ?? '').' '.($a['unit'] ?? '')),
            $a['city'] ?? null,
            trim(($a['state'] ?? '').' '.($a['zip'] ?? '')),
        ])));
    }

    /** A courier can be booked once paid, and again if Uber cancelled or returned the last one. */
    public function canRequestCourier(): bool
    {
        return $this->isDelivery() && $this->status === self::PAID
            && (! $this->uber_delivery_id || in_array($this->delivery_status, ['canceled', 'returned'], true));
    }

    /** Add a line to the order history without changing its status. */
    public function note(string $actor, string $note): void
    {
        $this->events()->create(['from_status' => $this->status, 'to_status' => $this->status, 'actor' => $actor, 'note' => $note]);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function events()
    {
        return $this->hasMany(OrderEvent::class)->orderBy('id');
    }

    /** What went wrong along the way: declined cards, courier trouble, failed emails. */
    public function problems()
    {
        return $this->hasMany(SiteEvent::class)->whereIn('level', ['warning', 'error'])->orderBy('id');
    }

    public static function newNumber(): string
    {
        do {
            $number = 'GM-'.strtoupper(Str::random(8));
        } while (static::where('number', $number)->exists());

        return $number;
    }

    public function canMoveTo(string $status): bool
    {
        return in_array($status, self::TRANSITIONS[$this->status] ?? [], true);
    }

    /**
     * Move to a new status under a row lock and record who did it.
     *
     * Returns false (and changes nothing) when the move isn't allowed, which
     * is what makes repeated webhooks harmless: the second "paid" is a no-op.
     */
    public function transition(string $to, string $actor, ?string $note = null, array $attributes = []): bool
    {
        return DB::transaction(function () use ($to, $actor, $note, $attributes) {
            $fresh = static::whereKey($this->id)->lockForUpdate()->first();

            if (! $fresh || ! $fresh->canMoveTo($to)) {
                return false;
            }

            $from = $fresh->status;
            $fresh->forceFill(['status' => $to] + $attributes)->save();
            $fresh->events()->create([
                'from_status' => $from,
                'to_status'   => $to,
                'actor'       => $actor,
                'note'        => $note,
            ]);

            $this->setRawAttributes($fresh->getAttributes(), true);

            return true;
        });
    }

    public static function money(int $cents): string
    {
        return '$'.number_format($cents / 100, 2);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::PENDING   => 'Awaiting payment',
            self::PAID      => 'Paid — ready to prepare',
            self::DELIVERED => 'Delivered',
            self::FAILED    => 'Payment failed',
            self::CANCELLED => 'Cancelled',
            self::COLLECTED => 'Collected',
            self::REFUNDED  => 'Refunded',
            default         => $this->status,
        };
    }
}
