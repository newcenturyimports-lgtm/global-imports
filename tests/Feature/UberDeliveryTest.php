<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\StripeCheckout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Mockery;
use Tests\TestCase;

/**
 * Uber is never called for real here: every request to it is faked, and its
 * webhooks are signed locally the same way Uber signs them.
 */
class UberDeliveryTest extends TestCase
{
    use RefreshDatabase;

    protected const WEBHOOK_SECRET = 'uber_signing_key_test';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.stripe.secret' => 'sk_test_dummy',
            'services.uber_direct.customer_id' => 'cust-123',
            'services.uber_direct.client_id' => 'client-123',
            'services.uber_direct.client_secret' => 'secret-123',
            'services.uber_direct.webhook_secret' => self::WEBHOOK_SECRET,
            'services.uber_direct.robo_courier' => true,
        ]);

        Product::create(['slug' => 'chips', 'name' => 'Plantain Chips', 'brand' => 'ilham', 'category' => 'snacks', 'price' => '6.99']);

        $stripe = Mockery::mock(StripeCheckout::class);
        $stripe->shouldReceive('createSession')->andReturnUsing(fn (Order $o) => ['id' => 'cs_test_'.$o->id, 'url' => 'https://checkout.stripe.com/c/pay/cs_test_'.$o->id]);
        $this->app->instance(StripeCheckout::class, $stripe);
    }

    protected function fakeUber(array $quote = ['id' => 'dqt_1', 'fee' => 1099, 'duration' => 45], int $quoteStatus = 200): void
    {
        Http::fake([
            'auth.uber.com/*' => Http::response(['access_token' => 'tok', 'expires_in' => 2592000]),
            'api.uber.com/v1/customers/cust-123/delivery_quotes' => Http::response($quote, $quoteStatus),
            'api.uber.com/v1/customers/cust-123/deliveries' => Http::response(['id' => 'del_1', 'status' => 'pending', 'fee' => 1099, 'tracking_url' => 'https://track.uber.com/x']),
            'api.uber.com/v1/customers/cust-123/deliveries/del_1' => Http::response(['id' => 'del_1', 'status' => 'pickup', 'tracking_url' => 'https://track.uber.com/x']),
        ]);
    }

    protected function address(): array
    {
        return ['street' => '6800 W 135th Street', 'unit' => 'Apt 4', 'city' => 'Overland Park', 'state' => 'ks', 'zip' => '66223'];
    }

    protected function checkoutDelivery(array $extra = [])
    {
        return $this->post('/checkout', $extra + $this->address() + [
            'items' => json_encode([['slug' => 'chips', 'qty' => 2]]),
            'name' => 'Wanjiru Kamau',
            'email' => 'wanjiru@example.com',
            'phone' => '(913) 555-0100',
            'fulfilment' => 'delivery',
            'delivery_notes' => 'Blue door',
        ]);
    }

    protected function paidDeliveryOrder(): Order
    {
        $this->fakeUber();
        $this->checkoutDelivery();
        $order = Order::first();
        $order->transition(Order::PAID, 'stripe');

        return $order;
    }

    public function test_the_quote_endpoint_prices_an_address_from_the_store(): void
    {
        $this->fakeUber();

        $this->postJson(route('checkout.delivery-quote'), $this->address())
            ->assertOk()->assertJson(['fee_cents' => 1099, 'minutes' => 45]);

        Http::assertSent(function (HttpRequest $r) {
            if (! str_ends_with($r->url(), '/delivery_quotes')) {
                return false;
            }
            $pickup = json_decode($r['pickup_address'], true);
            $dropoff = json_decode($r['dropoff_address'], true);

            return $r->hasHeader('Authorization', 'Bearer tok')
                && $pickup['street_address'] === ['9926 W 87th Street'] && $pickup['zip_code'] === '66212'
                && $dropoff['street_address'] === ['6800 W 135th Street', 'Apt 4'] && $dropoff['state'] === 'KS';
        });
    }

    public function test_an_address_uber_cannot_reach_gets_a_plain_answer(): void
    {
        $this->fakeUber(['code' => 'address_undeliverable', 'message' => 'outside area'], 400);

        $this->postJson(route('checkout.delivery-quote'), $this->address())
            ->assertStatus(422)->assertJson(['message' => 'Uber can\'t deliver to that address from our store right now. Please check the address or choose pickup.']);

        $this->postJson(route('checkout.delivery-quote'), ['zip' => 'abc'] + $this->address())->assertStatus(422)->assertJsonValidationErrors('zip');
    }

    public function test_delivery_is_hidden_and_refused_without_uber_keys(): void
    {
        config(['services.uber_direct.client_secret' => null]);
        $this->withoutVite();

        $this->get(route('checkout.show'))->assertOk()->assertSee('Delivery is coming soon.')->assertDontSee('Deliver it to me');
        $this->checkoutDelivery()->assertSessionHasErrors('checkout');
        $this->assertSame(0, Order::count());
    }

    public function test_checkout_charges_uber_s_fee_not_the_browser_s(): void
    {
        $this->fakeUber();

        $this->checkoutDelivery(['fee_cents' => 1])->assertRedirect();

        $order = Order::first();
        $this->assertSame('delivery', $order->fulfilment);
        $this->assertSame(1398, $order->subtotal_cents);
        $this->assertSame(1099, $order->delivery_fee_cents);
        $this->assertSame(2497, $order->total_cents);
        $this->assertSame('KS', $order->delivery_address['state']);
        $this->assertSame('Blue door', $order->delivery_notes);
        $this->assertSame('6800 W 135th Street Apt 4, Overland Park, KS 66223', $order->deliveryAddressLine());
    }

    public function test_delivery_needs_a_us_phone_and_a_reachable_address(): void
    {
        $this->fakeUber();
        $this->checkoutDelivery(['phone' => '12345'])->assertSessionHasErrors('phone');
        $this->assertSame(0, Order::count());
    }

    public function test_no_order_is_made_for_an_address_uber_cannot_reach(): void
    {
        $this->fakeUber(['code' => 'address_undeliverable'], 400);

        $this->checkoutDelivery()->assertSessionHasErrors('checkout');
        $this->assertSame(0, Order::count());
    }

    public function test_staff_book_one_courier_for_a_paid_order_only(): void
    {
        $this->fakeUber();
        $this->checkoutDelivery();
        $order = Order::first();
        $admin = User::factory()->create();

        // Not paid yet: no courier.
        $this->actingAs($admin)->post(route('admin.orders.courier', $order))->assertSessionHas('error');
        Http::assertNotSent(fn ($r) => str_ends_with($r->url(), '/deliveries'));

        $order->transition(Order::PAID, 'stripe');
        $this->actingAs($admin)->get(route('admin.orders.show', $order))->assertSee('Request Uber courier');
        $this->actingAs($admin)->post(route('admin.orders.courier', $order))->assertSessionHas('status');

        $order->refresh();
        $this->assertSame('del_1', $order->uber_delivery_id);
        $this->assertSame('pending', $order->delivery_status);
        $this->assertSame('https://track.uber.com/x', $order->tracking_url);

        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/deliveries')
            && $r['external_id'] === $order->number
            && $r['dropoff_phone_number'] === '+19135550100'
            && $r['dropoff_notes'] === 'Blue door'
            && $r['manifest_items'][0]['quantity'] === 2
            && $r['test_specifications']['robo_courier_specification']['mode'] === 'auto');

        // A second press does nothing.
        $this->actingAs($admin)->post(route('admin.orders.courier', $order))->assertSessionHas('error');
        Http::assertSentCount(4); // one token (cached after), the checkout quote, then a fresh quote + one delivery
    }

    public function test_refresh_pulls_the_latest_status(): void
    {
        $order = $this->paidDeliveryOrder();
        $order->forceFill(['uber_delivery_id' => 'del_1', 'delivery_status' => 'pending'])->save();

        $this->actingAs(User::factory()->create())->post(route('admin.orders.courier.refresh', $order))->assertSessionHas('status');

        $this->assertSame('pickup', $order->fresh()->delivery_status);
    }

    protected function uberWebhook(array $payload, ?string $secret = null)
    {
        $body = json_encode($payload);

        return $this->call('POST', '/uber/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_UBER_SIGNATURE' => hash_hmac('sha256', $body, $secret ?? self::WEBHOOK_SECRET),
        ], $body);
    }

    public function test_a_signed_webhook_moves_the_delivery_forward_and_marks_it_delivered_once(): void
    {
        $order = $this->paidDeliveryOrder();
        $order->forceFill(['uber_delivery_id' => 'del_1', 'delivery_status' => 'pending'])->save();
        $event = fn ($status) => ['kind' => 'event.delivery_status', 'status' => $status, 'delivery_id' => 'del_1', 'data' => ['status' => $status]];

        $this->uberWebhook($event('dropoff'))->assertOk();
        $this->assertSame('dropoff', $order->fresh()->delivery_status);

        $this->uberWebhook($event('delivered'))->assertOk();
        $this->uberWebhook($event('delivered'))->assertOk();
        // A late "pickup" never drags it backwards.
        $this->uberWebhook($event('pickup'))->assertOk();

        $order->refresh();
        $this->assertSame('delivered', $order->delivery_status);
        $this->assertSame(Order::DELIVERED, $order->status);
        $this->assertSame(1, $order->events()->where('to_status', Order::DELIVERED)->where('from_status', Order::PAID)->count());
    }

    public function test_an_unsigned_or_badly_signed_webhook_is_rejected(): void
    {
        $order = $this->paidDeliveryOrder();
        $order->forceFill(['uber_delivery_id' => 'del_1', 'delivery_status' => 'pending'])->save();

        $this->uberWebhook(['kind' => 'event.delivery_status', 'status' => 'delivered', 'delivery_id' => 'del_1'], 'wrong')->assertStatus(400);
        $this->assertSame('pending', $order->fresh()->delivery_status);
    }

    public function test_the_phone_is_normalised_for_uber(): void
    {
        $this->assertSame('+19132279959', \App\Services\UberDirect::phone('+1 (913) 227-9959'));
        $this->assertSame('+19132279959', \App\Services\UberDirect::phone('913.227.9959'));
        $this->assertNull(\App\Services\UberDirect::phone('227-9959'));
    }
}
