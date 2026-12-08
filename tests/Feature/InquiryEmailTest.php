<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class InquiryEmailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The array mailer keeps every message in memory instead of sending it.
        config(['mail.default' => 'array', 'mail.inquiry_notify' => 'store@example.com']);
        Product::create(['slug' => 'white-gari', 'name' => 'Traditional Taste · White Gari', 'brand' => 'traditional-taste', 'category' => 'grains-flours', 'weight' => '3 lb']);
    }

    /** @return Collection<int, Email> */
    protected function sent(): Collection
    {
        return collect(app('mailer')->getSymfonyTransport()->messages())->map->getOriginalMessage();
    }

    protected function sentTo(string $address): Email
    {
        return $this->sent()->first(fn (Email $m) => $m->getTo()[0]->getAddress() === $address)
            ?? $this->fail("Nothing was emailed to {$address}.");
    }

    public function test_a_quote_emails_the_store_and_the_customer(): void
    {
        $this->post('/quote', [
            'name' => 'Ama', 'email' => 'ama@example.com', 'phone' => '+1 816 555 0100',
            'items' => json_encode([['slug' => 'white-gari', 'qty' => 4]]),
        ]);

        $this->assertCount(2, $this->sent());

        $store = $this->sentTo('store@example.com');
        $this->assertStringContainsString('Q-0001', $store->getSubject());
        $this->assertStringContainsString('4 x  Traditional Taste · White Gari (3 lb)', $store->getTextBody());
        $this->assertSame('ama@example.com', $store->getReplyTo()[0]->getAddress());

        $customer = $this->sentTo('ama@example.com');
        $this->assertStringContainsString('We received your request Q-0001', $customer->getSubject());
        $this->assertStringContainsString('Traditional Taste · White Gari', $customer->getTextBody());
        $this->assertSame('store@example.com', $customer->getReplyTo()[0]->getAddress());
    }

    public function test_a_contact_message_is_emailed_too(): void
    {
        $this->post('/inquire', ['type' => 'contact', 'name' => 'Kofi', 'email' => 'kofi@example.com', 'message' => 'Opening hours?']);

        $this->assertStringContainsString('Opening hours?', $this->sentTo('store@example.com')->getTextBody());
        $this->assertStringContainsString('Opening hours?', $this->sentTo('kofi@example.com')->getTextBody());
    }

    public function test_a_broken_mail_server_does_not_lose_the_request(): void
    {
        config(['mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1, 'mail.mailers.smtp.timeout' => 1, 'mail.default' => 'smtp']);

        $this->post('/inquire', ['type' => 'contact', 'name' => 'Kofi', 'email' => 'kofi@example.com', 'message' => 'Hi'])
            ->assertRedirect(route('inquire.thanks'));

        $this->assertDatabaseHas('inquiries', ['email' => 'kofi@example.com']);
    }

    public function test_the_admin_test_button_reports_when_email_is_switched_off(): void
    {
        $this->actingAs(User::factory()->create());

        config(['mail.default' => 'log']);
        $this->post(route('admin.inquiries.test-email'))->assertSessionHas('error', fn ($e) => str_contains($e, 'switched off'));

        config(['mail.default' => 'array']);
        $this->post(route('admin.inquiries.test-email'))->assertSessionHas('status');
        $this->assertSame('Test email — Global Market admin', $this->sentTo('store@example.com')->getSubject());
    }
}
