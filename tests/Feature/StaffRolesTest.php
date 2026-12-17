<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffRolesTest extends TestCase
{
    use RefreshDatabase;

    protected const WEBHOOK_SECRET = 'whsec_test_secret';

    protected function orderStaff(array $attributes = []): User
    {
        return User::factory()->create(['role' => User::ORDERS, 'username' => 'packer'] + $attributes);
    }

    protected function paidPickup(): Order
    {
        $order = Order::create(['number' => 'GM-TEST0001', 'status' => Order::PENDING, 'currency' => 'usd', 'subtotal_cents' => 699, 'total_cents' => 699, 'name' => 'Wanjiru', 'email' => 'wanjiru@example.com']);
        $order->transition(Order::PAID, 'stripe');

        return $order;
    }

    public function test_order_staff_land_on_orders_and_can_handle_them(): void
    {
        $order = $this->paidPickup();
        $this->orderStaff(['password' => 'a-long-staff-password']);

        $this->post(route('admin.login.submit'), ['username' => 'packer', 'password' => 'a-long-staff-password'])
            ->assertRedirect(route('admin.home'));
        $this->get(route('admin.home'))->assertRedirect(route('admin.orders.index'));

        $this->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee($order->number)
            ->assertDontSee('Quote requests')
            ->assertDontSee('Products');

        config(['mail.default' => 'array']);
        $this->post(route('admin.orders.ready', $order))->assertSessionHas('status');
        $this->post(route('admin.orders.collected', $order));
        $this->assertSame(Order::COLLECTED, $order->fresh()->status);
    }

    public function test_order_staff_cannot_open_the_owner_s_pages(): void
    {
        $this->actingAs($this->orderStaff());

        foreach (['admin.inquiries.index', 'admin.products.index', 'admin.activity.index', 'admin.staff.index', 'admin.photos.index', 'admin.brands.index'] as $route) {
            $this->get(route($route))->assertRedirect(route('admin.orders.index'));
        }

        $this->post(route('admin.staff.store'), ['name' => 'Sneaky', 'username' => 'sneaky', 'email' => 's@example.com', 'role' => 'owner', 'password' => 'a-long-password-123'])
            ->assertForbidden();
        $this->assertDatabaseMissing('users', ['username' => 'sneaky']);
    }

    public function test_the_owner_adds_an_order_login_that_can_sign_in(): void
    {
        $owner = User::factory()->create();

        $this->actingAs($owner)->get(route('admin.staff.index'))->assertOk()->assertSee('Staff logins');
        $this->actingAs($owner)->post(route('admin.staff.store'), [
            'name' => 'Amina', 'username' => 'amina', 'email' => 'amina@example.com',
            'role' => User::ORDERS, 'notify_orders' => '1', 'password' => 'packing-orders-2026',
        ])->assertRedirect(route('admin.staff.index'));

        $amina = User::where('username', 'amina')->sole();
        $this->assertFalse($amina->isOwner());
        $this->assertTrue($amina->notify_orders);

        auth()->logout();
        $this->post(route('admin.login.submit'), ['username' => 'amina', 'password' => 'packing-orders-2026'])->assertRedirect(route('admin.home'));
    }

    public function test_the_last_owner_cannot_be_demoted_or_removed(): void
    {
        $owner = User::factory()->create(['username' => 'boss']);
        $staff = $this->orderStaff();

        $this->actingAs($owner)->put(route('admin.staff.update', $owner), [
            'name' => $owner->name, 'username' => 'boss', 'email' => $owner->email, 'role' => User::ORDERS,
        ])->assertSessionHasErrors('role');
        $this->assertTrue($owner->fresh()->isOwner());

        $this->actingAs($owner)->delete(route('admin.staff.destroy', $owner))->assertSessionHas('error');
        $this->actingAs($owner)->delete(route('admin.staff.destroy', $staff));
        $this->assertModelMissing($staff);
    }

    public function test_paid_orders_email_the_store_inbox_and_staff_who_asked(): void
    {
        config([
            'mail.default' => 'array',
            'mail.inquiry_notify' => 'orders@example.com',
            'services.stripe.webhook_secret' => self::WEBHOOK_SECRET,
        ]);
        $this->orderStaff(['email' => 'packer@example.com', 'notify_orders' => true]);
        User::factory()->create(['email' => 'quiet@example.com', 'notify_orders' => false]);

        $order = Order::create(['number' => 'GM-TEST0002', 'status' => Order::PENDING, 'currency' => 'usd', 'subtotal_cents' => 699, 'total_cents' => 699, 'stripe_session_id' => 'cs_1']);
        $payload = json_encode(['id' => 'evt_1', 'object' => 'event', 'type' => 'checkout.session.completed', 'data' => ['object' => [
            'id' => 'cs_1', 'object' => 'checkout.session', 'payment_status' => 'paid', 'amount_total' => 699, 'currency' => 'usd',
            'payment_intent' => 'pi_1', 'customer_details' => ['email' => 'buyer@example.com'], 'total_details' => ['amount_tax' => 0],
        ]]]);
        $t = time();
        $this->call('POST', '/stripe/webhook', [], [], [], [
            'HTTP_STRIPE_SIGNATURE' => "t={$t},v1=".hash_hmac('sha256', "{$t}.{$payload}", self::WEBHOOK_SECRET),
            'CONTENT_TYPE' => 'application/json',
        ], $payload)->assertOk();

        $storeMail = collect(app('mailer')->getSymfonyTransport()->messages())
            ->map->getOriginalMessage()
            ->first(fn ($m) => str_starts_with($m->getSubject(), 'Paid order'));

        $to = collect($storeMail->getTo())->map->getAddress()->all();
        $this->assertEqualsCanonicalizing(['orders@example.com', 'packer@example.com'], $to);
    }

    public function test_the_menu_counts_orders_waiting_to_be_handled(): void
    {
        $order = $this->paidPickup();
        $this->assertSame(1, Order::toHandle()->count());

        $order->forceFill(['ready_at' => now()])->save();
        $this->assertSame(0, Order::toHandle()->count());
    }
}
