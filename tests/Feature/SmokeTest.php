<?php

namespace Tests\Feature;

use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Every page a visitor can reach must render. These are the checks that were
 * previously done by hand with curl after each change; running them in CI is
 * what stops a broken route reaching the live site.
 */
class SmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogSeeder::class);
    }

    public static function publicPages(): array
    {
        return [
            'home'      => ['/'],
            'quote'     => ['/quote'],
            'cart'      => ['/cart'],
            'checkout'  => ['/checkout'],
            'wholesale' => ['/wholesale'],
            'contact'   => ['/contact'],
            'our story' => ['/our-story'],
            'inquire'   => ['/inquire'],
            'thanks'    => ['/thanks'],
            'refunds'   => ['/refunds'],
            'pickup'    => ['/pickup-delivery'],
            'privacy'   => ['/privacy'],
            'terms'     => ['/terms'],
        ];
    }

    public function test_the_catalogue_is_the_landing_page(): void
    {
        // / serves the catalogue itself, and the old /shop URL still has to
        // reach it so existing links and bookmarks keep working.
        $this->get('/')->assertOk()->assertSee('data-product', false);
        $this->get('/shop')->assertRedirect('/');
    }

    /** @dataProvider publicPages */
    public function test_public_pages_render(string $path): void
    {
        $this->get($path)->assertOk();
    }

    public function test_shop_lists_products(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('data-product', false);
        $response->assertSee('What are you looking for today?', false);
    }

    public function test_every_category_page_renders(): void
    {
        foreach (\App\Models\Category::pluck('slug') as $slug) {
            $this->get("/shop/category/{$slug}")->assertOk();
        }
    }

    public function test_every_brand_page_renders(): void
    {
        foreach (\App\Models\Brand::pluck('slug') as $slug) {
            $this->get("/shop/brand/{$slug}")->assertOk();
        }
    }

    public function test_every_product_page_renders(): void
    {
        foreach (\App\Models\Product::pluck('slug') as $slug) {
            $this->get("/product/{$slug}")->assertOk();
        }
    }

    public function test_unknown_slugs_404_rather_than_error(): void
    {
        $this->get('/product/no-such-product')->assertNotFound();
        $this->get('/shop/brand/no-such-brand')->assertNotFound();
        $this->get('/shop/category/no-such-category')->assertNotFound();
    }

    public function test_admin_is_locked_to_guests(): void
    {
        $this->get(route('admin.products.index'))->assertRedirect(route('login'));
        $this->get(route('login'))->assertOk();

        // The whole point of the custom prefix is that /admin is not it.
        $this->get('/admin')->assertNotFound();
        $this->get('/admin/login')->assertNotFound();
    }
}
