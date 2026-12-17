<?php

namespace App\Services;

use App\Models\Order;
use App\Models\SiteEvent;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * The only place that talks to Uber Direct. Quotes are always fetched here,
 * on the server, so the delivery fee a customer pays is Uber's number and
 * never one sent up by the browser.
 */
class UberDirect
{
    public const API = 'https://api.uber.com/v1/customers/';

    // Uber's delivery statuses, in the order a delivery moves through them.
    // A late webhook for an earlier step never overwrites a later one.
    public const STATUSES = ['pending', 'pickup', 'pickup_complete', 'dropoff', 'delivered', 'canceled', 'returned'];
    public const FINISHED = ['delivered', 'canceled', 'returned'];

    public static function enabled(): bool
    {
        return (bool) (config('services.uber_direct.customer_id')
            && config('services.uber_direct.client_id')
            && config('services.uber_direct.client_secret'));
    }

    public static function statusLabel(?string $status): string
    {
        return match ($status) {
            null, '' => 'Courier not requested yet',
            'pending' => 'Finding a courier',
            'pickup' => 'Courier on the way to the store',
            'pickup_complete' => 'Picked up',
            'dropoff' => 'On the way to the customer',
            'delivered' => 'Delivered',
            'canceled' => 'Delivery cancelled',
            'returned' => 'Returned to the store',
            default => $status,
        };
    }

    /** US numbers in the +1XXXXXXXXXX form Uber asks for, or null if it isn't one. */
    public static function phone(?string $phone): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);

        if (strlen($digits) === 11 && $digits[0] === '1') {
            $digits = substr($digits, 1);
        }

        return strlen($digits) === 10 ? '+1'.$digits : null;
    }

    /**
     * Price a delivery from the store to an address.
     *
     * @return array{id: string, fee_cents: int, minutes: int|null, expires: string|null}
     */
    public function quote(array $address): array
    {
        $response = $this->api()->post('delivery_quotes', [
            'pickup_address' => $this->address(config('store.pickup')),
            'dropoff_address' => $this->address($address),
        ]);

        $this->check($response, 'quote');

        return [
            'id' => $response['id'],
            'fee_cents' => (int) $response['fee'],
            'minutes' => isset($response['duration']) ? (int) $response['duration'] : null,
            'expires' => $response['expires'] ?? null,
        ];
    }

    /**
     * Book a courier for a paid order. Prices it again first, because the
     * quote taken at checkout lasts minutes and the order may sit for longer
     * while it is packed.
     */
    public function createDelivery(Order $order): array
    {
        $quote = $this->quote($order->delivery_address);

        $payload = [
            'quote_id' => $quote['id'],
            'external_id' => $order->number,
            'manifest_reference' => $order->number,
            'pickup_name' => config('store.trading_name'),
            'pickup_business_name' => config('store.trading_name'),
            'pickup_address' => $this->address(config('store.pickup')),
            'pickup_phone_number' => config('store.pickup.phone'),
            'dropoff_name' => $order->name,
            'dropoff_address' => $this->address($order->delivery_address),
            'dropoff_phone_number' => static::phone($order->phone),
            'dropoff_notes' => (string) $order->delivery_notes,
            'manifest_total_value' => $order->subtotal_cents,
            'manifest_items' => $order->items->map(fn ($item) => [
                'name' => $item->name.($item->weight ? " ({$item->weight})" : ''),
                'quantity' => $item->qty,
                'size' => 'small',
            ])->values()->all(),
        ];

        // Test keys only: Uber's simulated courier walks the delivery through
        // every status on its own, so the whole flow can be watched end to end.
        if (config('services.uber_direct.robo_courier')) {
            $payload['test_specifications'] = ['robo_courier_specification' => ['mode' => 'auto']];
        }

        $response = $this->api()->post('deliveries', $payload);
        $this->check($response, 'delivery for '.$order->number);

        return $response->json();
    }

    public function getDelivery(string $id): array
    {
        $response = $this->api()->get('deliveries/'.rawurlencode($id));
        $this->check($response, 'status of '.$id);

        return $response->json();
    }

    public function cancelDelivery(string $id): array
    {
        $response = $this->api()->post('deliveries/'.rawurlencode($id).'/cancel');
        $this->check($response, 'cancel of '.$id);

        return $response->json();
    }

    /**
     * Copy what Uber says about a delivery onto the order. Safe to call with
     * the same or older news more than once: statuses only move forward, and
     * a delivered order is marked delivered exactly once.
     */
    public function sync(Order $order, array $delivery, string $actor): void
    {
        $status = $delivery['status'] ?? null;

        if (! in_array($status, self::STATUSES, true)) {
            return;
        }

        $current = $order->delivery_status;
        $behind = in_array($current, self::FINISHED, true)
            || array_search($status, self::STATUSES, true) < array_search($current, self::STATUSES, true);

        if ($current && $status !== $current && $behind) {
            return;
        }

        $order->forceFill([
            'delivery_status' => $status,
            'tracking_url' => $delivery['tracking_url'] ?? $order->tracking_url,
        ])->save();

        if ($status === $current) {
            return;
        }

        if ($status === 'delivered') {
            $order->transition(Order::DELIVERED, $actor, 'Delivered by Uber');
        } else {
            $order->note($actor, 'Uber: '.static::statusLabel($status));
        }

        SiteEvent::record(in_array($status, ['canceled', 'returned'], true) ? 'warning' : 'info', 'delivery',
            "{$order->number}: Uber delivery is now \"".static::statusLabel($status).'"', [], $order);
    }

    /** Verify an Uber webhook: an HMAC-SHA256 of the raw body with the signing key. */
    public static function validSignature(string $body, ?string $signature): bool
    {
        $secret = config('services.uber_direct.webhook_secret');

        return $secret && $signature
            && hash_equals(hash_hmac('sha256', $body, $secret), strtolower(trim($signature)));
    }

    protected function api(): PendingRequest
    {
        return Http::baseUrl(self::API.rawurlencode((string) config('services.uber_direct.customer_id')).'/')
            ->withToken($this->token())
            ->acceptJson()
            ->asJson()
            ->timeout(20);
    }

    /** OAuth token, cached until shortly before it expires (Uber issues them for 30 days). */
    protected function token(): string
    {
        $key = 'uber-direct-token-'.md5((string) config('services.uber_direct.client_id'));

        if ($token = Cache::get($key)) {
            return $token;
        }

        $response = Http::asForm()->timeout(20)->post('https://auth.uber.com/oauth/v2/token', [
            'client_id' => config('services.uber_direct.client_id'),
            'client_secret' => config('services.uber_direct.client_secret'),
            'grant_type' => 'client_credentials',
            'scope' => 'eats.deliveries',
        ]);

        if (! $response->successful() || ! $response->json('access_token')) {
            SiteEvent::error('delivery', 'Uber refused our login (OAuth token), so no delivery can be priced or booked. Check UBER_DIRECT_CLIENT_ID and UBER_DIRECT_CLIENT_SECRET on the server.', [
                'http' => $response->status(),
                'code' => $response['error'] ?? null,
            ]);

            throw new UberDirectException('We couldn\'t reach Uber just now. Please try again or choose pickup.');
        }

        Cache::put($key, $response['access_token'], max(60, (int) ($response['expires_in'] ?? 3600) - 3600));

        return $response['access_token'];
    }

    /** Uber wants each address as a JSON string inside the JSON body. */
    protected function address(array $a): string
    {
        return json_encode([
            'street_address' => array_values(array_filter([$a['street'] ?? '', $a['unit'] ?? ''])),
            'city' => $a['city'] ?? '',
            'state' => $a['state'] ?? '',
            'zip_code' => $a['zip'] ?? '',
            'country' => $a['country'] ?? 'US',
        ]);
    }

    protected function check(Response $response, string $what): void
    {
        if ($response->successful()) {
            return;
        }

        $code = (string) ($response['code'] ?? '');
        Log::warning("Uber Direct {$what} failed: HTTP {$response->status()} {$code} ".($response['message'] ?? ''));

        throw new UberDirectException(match (true) {
            str_starts_with($code, 'address_undeliverable') => 'Uber can\'t deliver to that address from our store right now. Please check the address or choose pickup.',
            $code === 'invalid_params' => 'Uber couldn\'t read that address. Please check the street, city and ZIP code.',
            default => 'We couldn\'t get a delivery from Uber just now. Please try again in a minute or choose pickup.',
        }, $code);
    }
}
