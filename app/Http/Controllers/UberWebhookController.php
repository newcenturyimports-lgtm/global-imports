<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\UberDirect;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Delivery status updates pushed by Uber. Trusted only after the signature
 * checks out; replays are harmless because UberDirect::sync() only ever
 * moves a delivery forward.
 */
class UberWebhookController extends Controller
{
    public function __invoke(Request $request, UberDirect $uber)
    {
        if (! config('services.uber_direct.webhook_secret')) {
            Log::warning('Uber webhook received but UBER_DIRECT_WEBHOOK_SECRET is not set.');

            return response('Webhook not configured', 500);
        }

        $signature = $request->header('x-uber-signature') ?? $request->header('x-postmates-signature');

        if (! UberDirect::validSignature($request->getContent(), $signature)) {
            return response('Invalid signature', 400);
        }

        $event = $request->json()->all();

        // Courier location pings arrive every few seconds; only status changes matter here.
        if (($event['kind'] ?? null) !== 'event.delivery_status') {
            return response('Ignored');
        }

        $order = Order::where('uber_delivery_id', (string) ($event['delivery_id'] ?? ''))->first();

        if (! $order) {
            return response('Unknown delivery');
        }

        $uber->sync($order, ($event['data'] ?? []) + ['status' => $event['status'] ?? null], 'uber');

        return response('OK');
    }
}
