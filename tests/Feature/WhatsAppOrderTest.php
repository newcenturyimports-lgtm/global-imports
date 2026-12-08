<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Inquiry;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WhatsAppOrderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.whatsapp.number' => '19132279959', 'mail.default' => 'array', 'mail.inquiry_notify' => 'store@example.com']);
        Brand::create(['slug' => 'traditional-taste', 'name' => 'Traditional Taste']);
        Category::create(['slug' => 'grains-flours', 'name' => 'Grains & Flours']);
        Product::create(['slug' => 'white-gari', 'name' => 'White Gari', 'brand' => 'traditional-taste', 'category' => 'grains-flours', 'weight' => '3 lb', 'price' => '6.79']);
        Product::create(['slug' => 'ogbono', 'name' => 'Ground Ogbono', 'brand' => 'traditional-taste', 'category' => 'grains-flours']);
    }

    private function order(array $items)
    {
        return $this->post(route('whatsapp.order'), ['items' => json_encode($items)]);
    }

    public function test_the_order_is_saved_and_the_customer_is_sent_to_whatsapp_with_it_typed_out(): void
    {
        $response = $this->order([['slug' => 'white-gari', 'qty' => 2]]);

        $inquiry = Inquiry::sole();
        $this->assertSame('whatsapp', $inquiry->type);
        $this->assertNull($inquiry->email);

        $url = $response->headers->get('Location');
        $this->assertStringStartsWith('https://wa.me/19132279959?text=', $url);

        $text = rawurldecode(substr($url, strpos($url, '=') + 1));
        $this->assertStringContainsString("I'd like to order for pickup ({$inquiry->reference()})", $text);
        $this->assertStringContainsString('2 × White Gari (3 lb) — $13.58', $text);
        $this->assertStringContainsString('Total: $13.58', $text);
        $this->assertStringContainsString('9930 W 87th Street', $text);

        // The store is emailed; there's no customer address to confirm to.
        $sent = collect(app('mailer')->getSymfonyTransport()->messages());
        $this->assertCount(1, $sent);
        $this->assertStringContainsString('whatsapp order', $sent->first()->getOriginalMessage()->getSubject());
    }

    public function test_unpriced_items_ask_the_store_to_confirm_prices(): void
    {
        $url = $this->order([['slug' => 'white-gari', 'qty' => 1], ['slug' => 'ogbono', 'qty' => 3]])->headers->get('Location');
        $text = rawurldecode(substr($url, strpos($url, '=') + 1));

        $this->assertStringContainsString('3 × Ground Ogbono', $text);
        $this->assertStringNotContainsString('Total:', $text);
        $this->assertStringContainsString('Please confirm the prices', $text);
    }

    public function test_an_empty_or_made_up_list_is_refused(): void
    {
        $this->from('/quote')->order([['slug' => 'not-a-product', 'qty' => 1]])->assertRedirect('/quote')->assertSessionHasErrors('items');
        $this->assertSame(0, Inquiry::count());
    }

    public function test_staff_see_whatsapp_orders_in_the_admin(): void
    {
        $this->order([['slug' => 'white-gari', 'qty' => 2]]);
        $inquiry = Inquiry::sole();

        $this->actingAs(User::factory()->create());
        $this->get(route('admin.inquiries.index'))->assertOk()->assertSee('WhatsApp order');
        $this->get(route('admin.inquiries.show', $inquiry))->assertOk()
            ->assertSee('White Gari')->assertSee('find the chat that starts with', false)->assertDontSee('Reply by email');
    }

    public function test_every_page_has_the_floating_button_and_product_pages_name_the_product(): void
    {
        $this->get('/')->assertOk()->assertSee('Chat with Global Market on WhatsApp');

        $this->get(route('product.show', 'white-gari'))->assertOk()
            ->assertSee(rawurlencode("Hello Global Market, I'd like to order White Gari (3 lb)"), false)
            ->assertSee(route('whatsapp.order'), false);
    }
}
