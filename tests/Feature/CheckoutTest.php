<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Services\StripeCheckout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Mockery;
use Tests\TestCase;

/**
 * Stripe is never called for real here: session creation is mocked, and
 * webhooks are signed locally with a test secret exactly the way Stripe
 * signs them, so the real signature check still runs.
 */
class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected const WEBHOOK_SECRET = 'whsec_test_secret';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.stripe.secret' => 'sk_test_dummy',
            'services.stripe.webhook_secret' => self::WEBHOOK_SECRET,
            'mail.inquiry_notify' => 'store@example.com',
        ]);

        Product::create(['slug' => 'chips', 'name' => 'Plantain Chips', 'brand' => 'ilham', 'category' => 'snacks', 'price' => '6.99']);
        Product::create(['slug' => 'malt', 'name' => 'Vita Malt 6-pack', 'brand' => 'vita', 'category' => 'drinks', 'price' => '11.99']);
        Product::create(['slug' => 'fufu', 'name' => 'Cocoyam Fufu', 'brand' => 'tropiway', 'category' => 'flours', 'price' => null]);
    }

    protected function fakeStripe(): void
    {
        $stripe = Mockery::mock(StripeCheckout::class);
        $stripe->shouldReceive('createSession')->andReturnUsing(fn (Order $o) => [
            'id' => 'cs_test_'.$o->id,
            'url' => 'https://checkout.stripe.com/c/pay/cs_test_'.$o->id,
        ]);
        $this->app->instance(StripeCheckout::class, $stripe);
    }

    protected function checkout(array $items, array $contact = [])
    {
        return $this->post('/checkout', $contact + [
            'items' => json_encode($items),
            'name'  => 'Wanjiru Kamau',
            'email' => 'wanjiru@example.com',
            'phone' => '913-555-0100',
        ]);
    }

    protected function webhook(string $type, array $object, ?string $id = null, ?string $secret = null)
    {
        $payload = json_encode([
            'id' => $id ?? 'evt_'.uniqid(),
            'object' => 'event',
            'type' => $type,
            'data' => ['object' => $object],
        ]);
        $t = time();
        $sig = hash_hmac('sha256', "{$t}.{$payload}", $secret ?? self::WEBHOOK_SECRET);

        return $this->call('POST', '/stripe/webhook', [], [], [], [
            'HTTP_STRIPE_SIGNATURE' => "t={$t},v1={$sig}",
            'CONTENT_TYPE' => 'application/json',
        ], $payload);
    }

    protected function paidSession(Order $order, array $overrides = []): array
    {
        return array_merge([
            'id' => $order->stripe_session_id,
            'object' => 'checkout.session',
            'payment_status' => 'paid',
            'amount_total' => $order->total_cents,
            'currency' => 'usd',
            'payment_intent' => 'pi_test_1',
            'metadata' => ['order_id' => (string) $order->id],
            'customer_details' => ['email' => 'buyer@example.com', 'name' => 'Wanjiru', 'phone' => '+19135550100'],
            'total_details' => ['amount_tax' => 0],
        ], $overrides);
    }

    public function test_prices_come_from_the_database_not_the_browser(): void
    {
        $this->fakeStripe();

        $this->checkout([
            ['slug' => 'chips', 'qty' => 2, 'cents' => 1, 'price' => 0.01],
            ['slug' => 'malt', 'qty' => 1],
        ])->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_1');

        $order = Order::with('items')->sole();
        $this->assertSame(Order::PENDING, $order->status);
        $this->assertSame(2 * 699 + 1199, $order->subtotal_cents);
        $this->assertSame('cs_test_1', $order->stripe_session_id);
        $this->assertSame([699, 1199], $order->items->pluck('unit_cents')->all());
    }

    public function test_the_cart_and_checkout_pages_render(): void
    {
        $this->get(route('cart.show'))->assertOk()->assertSee('Proceed to checkout');
        $this->get(route('checkout.show'))->assertOk()
            ->assertSee('Continue to secure payment')
            ->assertSee(route('checkout.start'), false);
    }

    public function test_checkout_keeps_the_customer_details_and_needs_all_of_them(): void
    {
        $this->fakeStripe();

        $this->from(route('checkout.show'))->checkout([['slug' => 'chips', 'qty' => 1]], ['email' => 'not-an-email', 'phone' => ''])
            ->assertRedirect(route('checkout.show'))
            ->assertSessionHasErrors(['email', 'phone']);
        $this->assertSame(0, Order::count());

        $this->checkout([['slug' => 'chips', 'qty' => 1]]);
        $order = Order::sole();
        $this->assertSame(['Wanjiru Kamau', 'wanjiru@example.com', '913-555-0100'], [$order->name, $order->email, $order->phone]);

        // Stripe often sends no name or phone back; what the customer typed stays.
        $this->webhook('checkout.session.completed', $this->paidSession($order, [
            'customer_details' => ['email' => 'wanjiru@example.com', 'name' => null, 'phone' => null],
        ]));
        $order->refresh();
        $this->assertSame(Order::PAID, $order->status);
        $this->assertSame(['Wanjiru Kamau', '913-555-0100'], [$order->name, $order->phone]);
    }

    public function test_the_stripe_session_is_prefilled_with_the_email_and_returns_to_checkout(): void
    {
        $order = Order::create([
            'number' => 'GM-TEST0001', 'status' => Order::PENDING, 'currency' => 'usd',
            'subtotal_cents' => 699, 'total_cents' => 699, 'email' => 'wanjiru@example.com',
        ]);
        $order->items()->create(['product_slug' => 'chips', 'name' => 'Plantain Chips', 'unit_cents' => 699, 'qty' => 1, 'line_cents' => 699]);

        $sent = null;
        $sessions = Mockery::mock();
        $sessions->shouldReceive('create')->once()->andReturnUsing(function ($params) use (&$sent) {
            $sent = $params;

            return (object) ['id' => 'cs_test_x', 'url' => 'https://checkout.stripe.com/x'];
        });
        $client = Mockery::mock(\Stripe\StripeClient::class);
        $client->checkout = (object) ['sessions' => $sessions];

        $stripe = Mockery::mock(StripeCheckout::class)->makePartial();
        $stripe->shouldReceive('client')->andReturn($client);
        $stripe->createSession($order->load('items'));

        $this->assertSame('wanjiru@example.com', $sent['customer_email']);
        $this->assertSame(route('checkout.show'), $sent['cancel_url']);
        $this->assertSame(699, $sent['line_items'][0]['price_data']['unit_amount']);
        $this->assertArrayNotHasKey('automatic_tax', $sent);
    }

    public function test_with_stripe_tax_on_sales_are_rated_where_the_goods_are_handed_over(): void
    {
        config(['services.stripe.automatic_tax' => true]);

        $pickup = Order::create([
            'number' => 'GM-TEST0002', 'status' => Order::PENDING, 'currency' => 'usd', 'fulfilment' => 'pickup',
            'subtotal_cents' => 699, 'total_cents' => 699, 'email' => 'wanjiru@example.com', 'name' => 'Wanjiru Kamau',
        ]);
        $delivery = Order::create([
            'number' => 'GM-TEST0003', 'status' => Order::PENDING, 'currency' => 'usd', 'fulfilment' => 'delivery',
            'subtotal_cents' => 699, 'delivery_fee_cents' => 1099, 'total_cents' => 1798, 'email' => 'wanjiru@example.com', 'name' => 'Wanjiru Kamau',
            'delivery_address' => ['street' => '6800 W 135th Street', 'unit' => null, 'city' => 'Overland Park', 'state' => 'KS', 'zip' => '66223'],
        ]);

        $customers = [];
        $sessions = [];
        $client = Mockery::mock(\Stripe\StripeClient::class);
        $client->customers = Mockery::mock();
        $client->customers->shouldReceive('create')->andReturnUsing(function ($params) use (&$customers) {
            $customers[] = $params;

            return (object) ['id' => 'cus_'.count($customers)];
        });
        $client->checkout = (object) ['sessions' => Mockery::mock()];
        $client->checkout->sessions->shouldReceive('create')->andReturnUsing(function ($params) use (&$sessions) {
            $sessions[] = $params;

            return (object) ['id' => 'cs_test_'.count($sessions), 'url' => 'https://checkout.stripe.com/x'];
        });

        $stripe = Mockery::mock(StripeCheckout::class)->makePartial();
        $stripe->shouldReceive('client')->andReturn($client);
        $stripe->createSession($pickup->load('items'));
        $stripe->createSession($delivery->load('items'));

        // Pickup is taxed at the shop, delivery at the customer's door.
        $this->assertSame('66212', $customers[0]['shipping']['address']['postal_code']);
        $this->assertSame('66223', $customers[1]['shipping']['address']['postal_code']);
        $this->assertSame('cus_1', $sessions[0]['customer']);
        $this->assertArrayNotHasKey('customer_email', $sessions[0]);
        $this->assertTrue($sessions[1]['automatic_tax']['enabled']);
        $this->assertSame('txcd_92010001', end($sessions[1]['line_items'])['price_data']['product_data']['tax_code']);
    }

    public function test_only_priced_products_can_go_in_the_cart_and_whatsapp_ordering_is_gone(): void
    {
        $this->withoutVite();
        // The product page shows its brand and category, so they must exist.
        \App\Models\Category::create(['slug' => 'snacks', 'name' => 'Snacks']);
        \App\Models\Category::create(['slug' => 'flours', 'name' => 'Flours']);
        \App\Models\Brand::create(['slug' => 'ilham', 'name' => 'Ilham']);
        \App\Models\Brand::create(['slug' => 'tropiway', 'name' => 'Tropiway']);

        $this->get(route('product.show', 'chips'))->assertOk()
            ->assertSee('Add to cart')->assertDontSee('Order on WhatsApp');

        // No price: it can be asked about, not added.
        $this->get(route('product.show', 'fufu'))->assertOk()
            ->assertSee('Ask about price')->assertSee(route('inquire', 'fufu'), false)
            ->assertDontSee('$store.quote.add(line)', false);

        $this->get(route('cart.show'))->assertOk()->assertSee('Proceed to checkout')->assertDontSee('Order on WhatsApp');
        $this->post('/order/whatsapp', ['items' => '[]'])->assertNotFound();
    }

    public function test_unpriced_or_unknown_products_cannot_be_paid_for(): void
    {
        $this->fakeStripe();

        $this->checkout([['slug' => 'chips', 'qty' => 1], ['slug' => 'fufu', 'qty' => 1]])
            ->assertSessionHasErrors('checkout');
        $this->checkout([['slug' => 'does-not-exist', 'qty' => 1]])
            ->assertSessionHasErrors('checkout');

        $this->assertSame(0, Order::count());
    }

    public function test_the_success_page_alone_does_not_mark_an_order_paid(): void
    {
        $this->fakeStripe();
        $this->checkout([['slug' => 'chips', 'qty' => 1]]);

        $this->get('/checkout/success?session_id=cs_test_1')->assertOk()->assertSee('GM-');

        $this->assertSame(Order::PENDING, Order::sole()->status);
    }

    public function test_a_verified_webhook_marks_the_order_paid_exactly_once(): void
    {
        Mail::fake();
        $this->fakeStripe();
        $this->checkout([['slug' => 'chips', 'qty' => 1]]);
        $order = Order::sole();

        $session = $this->paidSession($order);
        $this->webhook('checkout.session.completed', $session, 'evt_1')->assertOk();
        // Stripe redelivers the same event, then a different event for the same payment.
        $this->webhook('checkout.session.completed', $session, 'evt_1')->assertOk();
        $this->webhook('checkout.session.async_payment_succeeded', $session, 'evt_2')->assertOk();

        $order->refresh();
        $this->assertSame(Order::PAID, $order->status);
        $this->assertSame('buyer@example.com', $order->email);
        $this->assertSame('pi_test_1', $order->stripe_payment_intent);
        $this->assertSame(1, $order->events()->where('to_status', Order::PAID)->count());
    }

    public function test_a_bad_signature_is_rejected(): void
    {
        $this->fakeStripe();
        $this->checkout([['slug' => 'chips', 'qty' => 1]]);
        $order = Order::sole();

        $this->webhook('checkout.session.completed', $this->paidSession($order), null, 'whsec_wrong')
            ->assertStatus(400);

        $this->assertSame(Order::PENDING, $order->fresh()->status);
    }

    public function test_an_underpaid_session_does_not_mark_the_order_paid(): void
    {
        $this->fakeStripe();
        $this->checkout([['slug' => 'malt', 'qty' => 3]]);
        $order = Order::sole();

        $this->webhook('checkout.session.completed', $this->paidSession($order, ['amount_total' => 100]))->assertOk();

        $this->assertSame(Order::PENDING, $order->fresh()->status);
    }

    public function test_an_unpaid_completed_session_waits_and_expiry_cancels(): void
    {
        $this->fakeStripe();
        $this->checkout([['slug' => 'chips', 'qty' => 1]]);
        $order = Order::sole();

        $this->webhook('checkout.session.completed', $this->paidSession($order, ['payment_status' => 'unpaid']));
        $this->assertSame(Order::PENDING, $order->fresh()->status);

        $this->webhook('checkout.session.expired', $this->paidSession($order, ['payment_status' => 'unpaid']));
        $this->assertSame(Order::CANCELLED, $order->fresh()->status);
    }

    public function test_a_full_refund_marks_the_order_refunded(): void
    {
        $this->fakeStripe();
        $this->checkout([['slug' => 'chips', 'qty' => 1]]);
        $order = Order::sole();
        $this->webhook('checkout.session.completed', $this->paidSession($order));

        $this->webhook('charge.refunded', ['id' => 'ch_1', 'object' => 'charge', 'refunded' => true, 'payment_intent' => 'pi_test_1']);

        $this->assertSame(Order::REFUNDED, $order->fresh()->status);
    }

    public function test_orders_admin_requires_login(): void
    {
        $this->get(route('admin.orders.index'))->assertRedirect(route('login'));
    }

    public function test_staff_can_view_and_collect_a_paid_order(): void
    {
        $this->fakeStripe();
        $this->checkout([['slug' => 'chips', 'qty' => 1]]);
        $order = Order::sole();
        $admin = \App\Models\User::factory()->create();

        // A pending order can't be collected.
        $this->actingAs($admin)->post(route('admin.orders.collected', $order));
        $this->assertSame(Order::PENDING, $order->fresh()->status);

        $this->webhook('checkout.session.completed', $this->paidSession($order));

        $this->actingAs($admin)->get(route('admin.orders.index'))->assertOk()->assertSee($order->number);
        $this->actingAs($admin)->get(route('admin.orders.show', $order))->assertOk()->assertSee('Plantain Chips');
        $this->actingAs($admin)->post(route('admin.orders.collected', $order));

        $this->assertSame(Order::COLLECTED, $order->fresh()->status);
    }

    public function test_price_cents_parses_without_float_errors(): void
    {
        $this->assertSame(29, (new Product(['price' => '0.29']))->priceCents());
        $this->assertSame(1150, (new Product(['price' => '11.5']))->priceCents());
        $this->assertNull((new Product(['price' => null]))->priceCents());
        $this->assertNull((new Product(['price' => '0.00']))->priceCents());
    }
}
