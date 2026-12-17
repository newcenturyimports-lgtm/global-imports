<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\StripeCheckout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Mockery;
use Tests\TestCase;

class OrderTrackingTest extends TestCase
{
    use RefreshDatabase;

    protected const WEBHOOK_SECRET = 'whsec_test_secret';

    protected function setUp(): void
    {
        parent::setUp();

        // The array mailer keeps every message in memory instead of sending it.
        config([
            'mail.default' => 'array',
            'mail.inquiry_notify' => 'store@example.com',
            'services.stripe.secret' => 'sk_test_dummy',
            'services.stripe.webhook_secret' => self::WEBHOOK_SECRET,
            'services.uber_direct.customer_id' => 'cust-123',
            'services.uber_direct.client_id' => 'client-123',
            'services.uber_direct.client_secret' => 'secret-123',
        ]);

        Product::create(['slug' => 'chips', 'name' => 'Plantain Chips', 'brand' => 'ilham', 'category' => 'snacks', 'price' => '6.99']);

        $stripe = Mockery::mock(StripeCheckout::class);
        $stripe->shouldReceive('createSession')->andReturnUsing(fn (Order $o) => ['id' => 'cs_test_'.$o->id, 'url' => 'https://checkout.stripe.com/c/pay/cs_test_'.$o->id]);
        $this->app->instance(StripeCheckout::class, $stripe);

        Http::fake([
            'auth.uber.com/*' => Http::response(['access_token' => 'tok', 'expires_in' => 2592000]),
            'api.uber.com/v1/customers/cust-123/delivery_quotes' => Http::response(['id' => 'dqt_1', 'fee' => 1099, 'duration' => 45]),
            'api.uber.com/v1/customers/cust-123/deliveries' => Http::response(['id' => 'del_1', 'status' => 'pending', 'fee' => 1099, 'tracking_url' => 'https://track.uber.com/x']),
        ]);
    }

    /** Emails sent so far, to whom and with what subject and body. */
    protected function emails()
    {
        return collect(app('mailer')->getSymfonyTransport()->messages())->map(fn ($m) => [
            'to' => $m->getOriginalMessage()->getTo()[0]->getAddress(),
            'subject' => $m->getOriginalMessage()->getSubject(),
            'body' => $m->getOriginalMessage()->getTextBody(),
        ]);
    }

    protected function paidOrder(string $fulfilment = 'pickup'): Order
    {
        $this->post('/checkout', [
            'items' => json_encode([['slug' => 'chips', 'qty' => 2]]),
            'name' => 'Wanjiru Kamau',
            'email' => 'wanjiru@example.com',
            'phone' => '913-555-0100',
            'fulfilment' => $fulfilment,
        ] + ($fulfilment === 'delivery' ? ['street' => '6800 W 135th Street', 'city' => 'Overland Park', 'state' => 'KS', 'zip' => '66223'] : []));

        $order = Order::sole();
        $payload = json_encode(['id' => 'evt_'.uniqid(), 'object' => 'event', 'type' => 'checkout.session.completed', 'data' => ['object' => [
            'id' => $order->stripe_session_id, 'object' => 'checkout.session', 'payment_status' => 'paid',
            'amount_total' => $order->total_cents, 'currency' => 'usd', 'payment_intent' => 'pi_1',
            'customer_details' => ['email' => 'wanjiru@example.com'], 'total_details' => ['amount_tax' => 0],
        ]]]);
        $t = time();
        $this->call('POST', '/stripe/webhook', [], [], [], [
            'HTTP_STRIPE_SIGNATURE' => "t={$t},v1=".hash_hmac('sha256', "{$t}.{$payload}", self::WEBHOOK_SECRET),
            'CONTENT_TYPE' => 'application/json',
        ], $payload)->assertOk();

        return $order->fresh();
    }

    public function test_payment_emails_the_customer_a_link_to_their_order_page(): void
    {
        $order = $this->paidOrder();

        $mail = $this->emails()->firstWhere('to', 'wanjiru@example.com');
        $this->assertSame("Order {$order->number} confirmed — Global Market", $mail['subject']);
        $this->assertStringContainsString($order->statusUrl(), $mail['body']);
        $this->assertStringContainsString('2 x  Plantain Chips', $mail['body']);
        $this->assertSame(1, $this->emails()->where('to', 'store@example.com')->count());

        $this->get($order->statusUrl())
            ->assertOk()
            ->assertSee('We&#039;re packing your order', false)
            ->assertSee('Plantain Chips')
            ->assertSee('$13.98');
    }

    public function test_the_order_page_needs_the_exact_token(): void
    {
        $order = $this->paidOrder();

        $this->get('/order/'.str_repeat('a', 40))->assertNotFound();
        $this->get('/order/'.substr($order->access_token, 0, 39))->assertNotFound();
        $this->assertSame(40, strlen($order->access_token));
    }

    public function test_staff_mark_a_pickup_ready_once_and_the_customer_is_told(): void
    {
        $order = $this->paidOrder();
        $admin = User::factory()->create();

        $this->actingAs($admin)->get(route('admin.orders.show', $order))->assertSee('Ready for pickup: email the customer');
        $this->actingAs($admin)->post(route('admin.orders.ready', $order))->assertSessionHas('status');
        $this->actingAs($admin)->post(route('admin.orders.ready', $order))->assertSessionHas('error');

        $ready = $this->emails()->where('to', 'wanjiru@example.com')->filter(fn ($m) => str_contains($m['subject'], 'ready for pickup'));
        $this->assertCount(1, $ready);
        $this->assertStringContainsString('9926 W 87th Street', $ready->first()['body']);

        $this->get($order->statusUrl())->assertSee('Ready for pickup');

        $this->actingAs($admin)->post(route('admin.orders.collected', $order));
        $this->get($order->statusUrl())->assertSee('Collected. Thank you!');
    }

    public function test_booking_the_courier_emails_the_tracking_link(): void
    {
        $order = $this->paidOrder('delivery');

        $this->actingAs(User::factory()->create())->post(route('admin.orders.courier', $order))->assertSessionHas('status');

        $mail = $this->emails()->first(fn ($m) => $m['to'] === 'wanjiru@example.com' && str_contains($m['subject'], 'on its way'));
        $this->assertStringContainsString('https://track.uber.com/x', $mail['body']);

        $this->get($order->statusUrl())
            ->assertSee('A courier is booked and heading to our shop')
            ->assertSee('Track the courier live')
            ->assertSee('https://track.uber.com/x');
    }

    public function test_an_unpaid_or_cancelled_order_says_so(): void
    {
        $this->post('/checkout', [
            'items' => json_encode([['slug' => 'chips', 'qty' => 1]]),
            'name' => 'Wanjiru Kamau', 'email' => 'wanjiru@example.com', 'phone' => '913-555-0100',
        ]);
        $order = Order::sole();

        $this->get($order->statusUrl())->assertSee('confirming your payment');
        $this->assertCount(0, $this->emails());

        $order->transition(Order::CANCELLED, 'stripe');
        $this->get($order->statusUrl())->assertSee('so it was cancelled');
    }
}
