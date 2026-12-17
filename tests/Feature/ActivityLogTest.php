<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\SiteEvent;
use App\Models\User;
use App\Services\StripeCheckout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Mockery;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    protected const WEBHOOK_SECRET = 'whsec_test_secret';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.stripe.secret' => 'sk_test_dummy',
            'services.stripe.webhook_secret' => self::WEBHOOK_SECRET,
        ]);

        Product::create(['slug' => 'chips', 'name' => 'Plantain Chips', 'brand' => 'ilham', 'category' => 'snacks', 'price' => '6.99']);
        Product::create(['slug' => 'fufu', 'name' => 'Cocoyam Fufu', 'brand' => 'tropiway', 'category' => 'flours', 'price' => null]);
    }

    protected function checkout(array $items, array $extra = [])
    {
        return $this->post('/checkout', $extra + [
            'items' => json_encode($items),
            'name'  => 'Wanjiru Kamau',
            'email' => 'wanjiru@example.com',
            'phone' => '913-555-0100',
        ]);
    }

    protected function webhook(string $type, array $object, ?string $secret = null)
    {
        $payload = json_encode(['id' => 'evt_'.uniqid(), 'object' => 'event', 'type' => $type, 'data' => ['object' => $object]]);
        $t = time();
        $sig = hash_hmac('sha256', "{$t}.{$payload}", $secret ?? self::WEBHOOK_SECRET);

        return $this->call('POST', '/stripe/webhook', [], [], [], [
            'HTTP_STRIPE_SIGNATURE' => "t={$t},v1={$sig}",
            'CONTENT_TYPE' => 'application/json',
        ], $payload);
    }

    public function test_a_checkout_that_reaches_stripe_is_logged_against_the_order(): void
    {
        $stripe = Mockery::mock(StripeCheckout::class);
        $stripe->shouldReceive('createSession')->andReturn(['id' => 'cs_1', 'url' => 'https://checkout.stripe.com/c/pay/cs_1']);
        $this->app->instance(StripeCheckout::class, $stripe);

        $this->checkout([['slug' => 'chips', 'qty' => 2]])->assertRedirect();

        $event = SiteEvent::sole();
        $this->assertSame('info', $event->level);
        $this->assertSame(Order::first()->id, $event->order_id);
        $this->assertStringContainsString('$13.98', $event->message);
    }

    public function test_when_stripe_cannot_be_reached_the_reason_is_logged_as_an_error(): void
    {
        $stripe = Mockery::mock(StripeCheckout::class);
        $stripe->shouldReceive('createSession')->andThrow(new \RuntimeException('Invalid API Key provided'));
        $this->app->instance(StripeCheckout::class, $stripe);

        $this->checkout([['slug' => 'chips', 'qty' => 1]]);

        $event = SiteEvent::where('level', 'error')->sole();
        $this->assertSame('payment', $event->category);
        $this->assertStringContainsString('Invalid API Key provided', $event->message);
        $this->assertNotNull($event->order_id);
    }

    public function test_checkouts_the_shopper_could_not_get_past_are_logged(): void
    {
        $this->checkout([['slug' => 'fufu', 'qty' => 1]]);
        $this->assertSame(['Cocoyam Fufu'], SiteEvent::where('level', 'warning')->sole()->context['items']);

        $this->checkout([['slug' => 'chips', 'qty' => 1]], ['email' => 'not-an-email']);
        $rejected = SiteEvent::latest('id')->first();
        $this->assertStringContainsString('Checkout form not accepted', $rejected->message);
        $this->assertSame(['email'], $rejected->context['fields']);
        $this->assertStringNotContainsString('not-an-email', json_encode($rejected->toArray()));
    }

    public function test_a_declined_card_is_logged_with_the_bank_s_reason(): void
    {
        $order = Order::create(['number' => 'GM-TEST1', 'status' => Order::PENDING, 'currency' => 'usd', 'subtotal_cents' => 699, 'total_cents' => 699]);

        $this->webhook('payment_intent.payment_failed', [
            'id' => 'pi_1',
            'object' => 'payment_intent',
            'metadata' => ['order_id' => (string) $order->id],
            'last_payment_error' => [
                'code' => 'card_declined',
                'decline_code' => 'insufficient_funds',
                'message' => 'Your card has insufficient funds.',
                'payment_method' => ['card' => ['brand' => 'visa', 'last4' => '4242']],
            ],
        ])->assertOk();

        $event = SiteEvent::sole();
        $this->assertSame($order->id, $event->order_id);
        $this->assertStringContainsString('Your card has insufficient funds.', $event->message);
        $this->assertSame('insufficient_funds', $event->context['decline_code']);
        $this->assertSame('Visa ending 4242', $event->context['card']);
        $this->assertSame(Order::PENDING, $order->fresh()->status);
    }

    public function test_a_wrong_webhook_secret_is_flagged(): void
    {
        $this->webhook('checkout.session.completed', ['id' => 'cs_1'], 'whsec_wrong')->assertStatus(400);

        $this->assertStringContainsString('STRIPE_WEBHOOK_SECRET', SiteEvent::where('level', 'error')->sole()->message);
    }

    public function test_an_address_uber_cannot_reach_is_logged_without_the_street(): void
    {
        config([
            'services.uber_direct.customer_id' => 'cust-123',
            'services.uber_direct.client_id' => 'client-123',
            'services.uber_direct.client_secret' => 'secret-123',
        ]);
        Http::fake([
            'auth.uber.com/*' => Http::response(['access_token' => 'tok', 'expires_in' => 2592000]),
            'api.uber.com/*' => Http::response(['code' => 'address_undeliverable', 'message' => 'too far'], 400),
        ]);

        $this->postJson(route('checkout.delivery-quote'), ['street' => '1 Far Away Rd', 'city' => 'Wichita', 'state' => 'KS', 'zip' => '67202'])
            ->assertStatus(422);

        $event = SiteEvent::sole();
        $this->assertSame('delivery', $event->category);
        $this->assertSame('Wichita, KS 67202', $event->context['area']);
        $this->assertSame('address_undeliverable', $event->context['code']);
        $this->assertStringNotContainsString('Far Away', json_encode($event->toArray()));
    }

    public function test_server_errors_are_logged_once_per_burst(): void
    {
        Route::get('/_boom', fn () => throw new \LogicException('Sitemap exploded'));

        $this->get('/_boom')->assertStatus(500);
        $this->get('/_boom')->assertStatus(500);

        $event = SiteEvent::sole();
        $this->assertSame('server', $event->category);
        $this->assertStringContainsString('LogicException: Sitemap exploded', $event->message);
        $this->assertStringContainsString('ActivityLogTest.php', $event->context['at']);
    }

    public function test_browser_errors_are_accepted_without_a_csrf_token_and_deduplicated(): void
    {
        $error = ['message' => 'TypeError: x is undefined', 'source' => '/build/assets/app.js:1:200', 'page' => '/checkout'];

        $this->post('/log/client', $error)->assertNoContent();
        $this->post('/log/client', $error)->assertNoContent();

        $event = SiteEvent::sole();
        $this->assertSame('browser', $event->category);
        $this->assertSame('/checkout', $event->context['page']);
    }

    public function test_only_staff_can_read_the_log_and_errors_show_in_the_menu(): void
    {
        SiteEvent::error('payment', 'Something broke at checkout');
        SiteEvent::info('checkout', 'GM-1: sent to Stripe');

        $this->get(route('admin.activity.index'))->assertRedirect(route('login'));

        $admin = User::factory()->create();
        $this->actingAs($admin)->get(route('admin.activity.index'))
            ->assertOk()
            ->assertSee('Something broke at checkout')
            ->assertSee('GM-1: sent to Stripe');

        $this->actingAs($admin)->get(route('admin.activity.index', ['show' => 'errors']))
            ->assertSee('Something broke at checkout')
            ->assertDontSee('GM-1: sent to Stripe');
    }
}
