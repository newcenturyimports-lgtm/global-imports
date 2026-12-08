<?php

namespace Tests\Feature;

use App\Models\Inquiry;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuoteRequestTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.whatsapp.number' => '+1 (913) 227-9959']);
        Product::create(['slug' => 'white-gari', 'name' => 'Traditional Taste · White Gari', 'brand' => 'traditional-taste', 'category' => 'grains-flours', 'weight' => '3 lb']);
    }

    protected function sendQuote()
    {
        return $this->post('/quote', [
            'name' => 'Ama',
            'email' => 'ama@example.com',
            'phone' => '+1 816 555 0100',
            'items' => json_encode([['slug' => 'white-gari', 'qty' => 4], ['slug' => 'not-a-product', 'qty' => 2]]),
        ]);
    }

    public function test_a_quote_is_saved_and_handed_to_whatsapp(): void
    {
        $this->sendQuote()->assertRedirect(route('inquire.thanks'));

        $inquiry = Inquiry::sole();
        $this->assertSame([['slug' => 'white-gari', 'name' => 'Traditional Taste · White Gari', 'brand' => 'traditional-taste', 'weight' => '3 lb', 'qty' => 4]], $inquiry->items);

        $url = $inquiry->whatsappUrl();
        $this->assertStringStartsWith('https://wa.me/19132279959?text=', $url);
        $this->assertStringContainsString('4 × Traditional Taste · White Gari (3 lb)', rawurldecode($url));
        $this->assertStringNotContainsString('not-a-product', rawurldecode($url));

        $this->followingRedirects()->sendQuote()->assertSee('Send on WhatsApp')->assertSee('wa.me/19132279959', false);
    }

    public function test_a_contact_message_does_not_go_to_whatsapp(): void
    {
        $this->followingRedirects()->post('/inquire', [
            'type' => 'contact', 'name' => 'Kofi', 'email' => 'kofi@example.com', 'message' => 'Opening hours?',
        ])->assertDontSee('Send on WhatsApp');

        $this->assertSame(1, Inquiry::count());
    }

    public function test_staff_see_quotes_in_the_admin_and_can_mark_them_handled(): void
    {
        $this->sendQuote();
        $inquiry = Inquiry::sole();

        $this->get(route('admin.inquiries.index'))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create());
        $this->get(route('admin.inquiries.index'))->assertOk()->assertSee($inquiry->reference());
        $this->get(route('admin.inquiries.show', $inquiry))->assertOk()->assertSee('White Gari')->assertSee('ama@example.com')->assertSee('+1 816 555 0100')->assertSee('Reply on WhatsApp');

        $this->post(route('admin.inquiries.handled', $inquiry))->assertRedirect();
        $this->assertNotNull($inquiry->fresh()->handled_at);
        $this->get(route('admin.inquiries.index'))->assertSee('No quote requests here.');
    }

    public function test_staff_can_download_the_filtered_list_as_csv(): void
    {
        $this->sendQuote();
        $this->post('/inquire', ['type' => 'contact', 'name' => 'Kofi', 'email' => 'kofi@example.com', 'message' => 'Opening hours?']);

        $this->get(route('admin.inquiries.export'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create());

        $csv = $this->get(route('admin.inquiries.export', ['show' => 'all']))
            ->assertOk()->assertDownload('quote-requests-'.now()->format('Y-m-d').'.csv')->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBFReference,", $csv);
        $this->assertStringContainsString('4 × Traditional Taste · White Gari (3 lb)', $csv);
        $this->assertStringContainsString('Kofi', $csv);

        $csv = $this->get(route('admin.inquiries.export', ['show' => 'all', 'type' => 'wholesale']))->streamedContent();
        $this->assertStringContainsString('Ama', $csv);
        $this->assertStringNotContainsString('Kofi', $csv);

        $csv = $this->get(route('admin.inquiries.export', ['show' => 'all', 'from' => now()->addDay()->format('Y-m-d')]))->streamedContent();
        $this->assertStringNotContainsString('Ama', $csv);
    }
}
