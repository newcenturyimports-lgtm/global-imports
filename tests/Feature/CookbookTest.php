<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Support\Cookbook;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\DecemberCatalogSeeder;
use Database\Seeders\NovemberCatalogSeeder;
use Database\Seeders\PantryStaplesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Recipes, guides and the SEO plumbing around them. The content files name
 * products by slug, so these tests are what catch a renamed or deleted
 * product before a recipe quietly stops linking to it.
 */
class CookbookTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([CatalogSeeder::class, NovemberCatalogSeeder::class, DecemberCatalogSeeder::class, PantryStaplesSeeder::class]);
    }

    /** Every JSON-LD block on a page, decoded. Fails if any is not valid JSON. */
    protected function jsonLd(string $html): array
    {
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);

        return array_map(function ($json) {
            $data = json_decode($json, true);
            $this->assertIsArray($data, 'Invalid JSON-LD: '.$json);

            return $data;
        }, $m[1]);
    }

    public function test_every_product_the_content_mentions_is_in_the_catalogue(): void
    {
        $slugs = collect(Cookbook::recipes())->flatMap(fn ($r) => Cookbook::productSlugs($r))
            ->merge(collect(Cookbook::guides())->flatMap(fn ($g) => $g['products'] ?? []))
            ->merge(collect(Cookbook::guides())->flatMap(fn ($g) => collect($g['glossary'] ?? [])->flatten(1)->flatMap(fn ($e) => $e[3])))
            ->unique();

        $missing = $slugs->diff(Product::pluck('slug'));
        $this->assertEmpty($missing, 'Content links to products that do not exist: '.$missing->implode(', '));
    }

    public function test_recipe_links_between_pages_point_at_real_recipes(): void
    {
        $recipes = Cookbook::recipes();

        foreach ($recipes as $slug => $recipe) {
            foreach ($recipe['related'] as $related) {
                $this->assertArrayHasKey($related, $recipes, "{$slug} links to unknown recipe {$related}");
            }
        }
        foreach (Cookbook::guides() as $guide) {
            foreach ($guide['recipes'] as $r) {
                $this->assertArrayHasKey($r, $recipes);
            }
        }
    }

    public function test_every_recipe_page_renders_with_its_answer_and_recipe_schema(): void
    {
        $this->withoutVite();

        foreach (Cookbook::recipes() as $slug => $recipe) {
            $html = $this->get(route('recipes.show', $slug))->assertOk()
                ->assertSee($recipe['answer'])
                ->assertSee('<link rel="canonical" href="'.route('recipes.show', $slug).'">', false)
                ->getContent();

            $types = array_column($this->jsonLd($html), '@type');
            $this->assertContains('Recipe', $types, $slug);
            $this->assertContains('BreadcrumbList', $types, $slug);
        }
    }

    public function test_dish_photos_show_with_their_credit_and_missing_ones_are_skipped(): void
    {
        $this->withoutVite();

        $html = $this->get(route('recipes.show', 'jollof-rice'))->assertOk()
            ->assertSee(asset('images/dishes/jollof-rice.webp'), false)
            ->assertSee('Wikimedia Commons')
            ->getContent();
        $recipe = collect($this->jsonLd($html))->firstWhere('@type', 'Recipe');
        $this->assertSame(asset('images/dishes/jollof-rice.webp'), $recipe['image']);

        // No licensed photo for this one: no image, no credit, no broken tag.
        $html = $this->get(route('recipes.show', 'njahi-stew'))->assertOk()->assertDontSee('Wikimedia Commons')->getContent();
        $this->assertArrayNotHasKey('image', collect($this->jsonLd($html))->firstWhere('@type', 'Recipe'));

        // Every listed photo file is really there.
        foreach (require resource_path('content/dish-photos.php') as $slug => $photo) {
            $this->assertFileExists(public_path('images/dishes/'.$photo['file']), $slug);
            $this->assertNotEmpty($photo['author'], $slug);
            $this->assertNotEmpty($photo['license'], $slug);
        }
    }

    public function test_the_old_recipes_address_redirects(): void
    {
        $this->get('/recipes')->assertRedirect('/african-food-discovery');
    }

    public function test_the_recipe_page_offers_one_of_each_ingredient_for_the_cart(): void
    {
        $this->withoutVite();

        // Fufu lists three alternative flours: one goes in "add all", not three.
        $this->get(route('recipes.show', 'fufu'))->assertOk()
            ->assertSee('African Beauty · Cocoyam Instant Fufu')
            ->assertDontSee('Add all 3 to cart');

        $this->get(route('recipes.show', 'jollof-rice'))->assertOk()->assertSee('Add all');
    }

    public function test_index_guides_and_store_page_render(): void
    {
        $this->withoutVite();

        $this->get(route('recipes.index'))->assertOk()->assertSee('African Food Discovery')->assertSee('Jollof rice')->assertSee('Ugali')->assertSee('Africa in the Caribbean');
        $this->get(route('guides.show', 'fufu-flour-guide'))->assertOk()->assertSee('Side by side');
        $html = $this->get(route('guides.show', 'african-pantry-glossary'))->assertOk()
            ->assertSee('What is Gari?')->assertSee('What is Ogbono?')->getContent();
        $this->assertContains('DefinedTermSet', array_column($this->jsonLd($html), '@type'));

        $html = $this->get(route('visit'))->assertOk()->assertSee('9926 W 87th Street')->getContent();
        $this->assertContains('GroceryStore', array_column($this->jsonLd($html), '@type'));

        $this->get('/recipes/not-a-dish')->assertNotFound();
        $this->get('/guides/not-a-guide')->assertNotFound();
    }

    public function test_product_pages_carry_product_schema_and_link_to_recipes(): void
    {
        $this->withoutVite();

        $html = $this->get(route('product.show', 'traditional-taste-ground-ogbono'))->assertOk()
            ->assertSee('Cook with this')
            ->assertSee(route('recipes.show', 'ogbono-soup'), false)
            ->getContent();

        $product = collect($this->jsonLd($html))->firstWhere('@type', 'Product');
        $this->assertSame('4.61', $product['offers']['price']);
        $this->assertSame('USD', $product['offers']['priceCurrency']);
        $this->assertArrayNotHasKey('aggregateRating', $product);
        $this->assertArrayNotHasKey('availability', $product['offers']);

        // An unpriced product has no Offer at all rather than a made-up one.
        $html = $this->get(route('product.show', 'traditional-foods-oporo'))->getContent();
        $this->assertArrayNotHasKey('offers', collect($this->jsonLd($html))->firstWhere('@type', 'Product'));
    }

    /**
     * The live host runs PHP with short_open_tag on, where Blade reads a
     * literal "<?" in a template as the start of PHP code. That broke the
     * sitemap there while it passed here.
     */
    public function test_no_template_contains_a_php_short_open_tag(): void
    {
        $files = \Illuminate\Support\Facades\File::allFiles(resource_path('views'));

        $offenders = collect($files)
            ->filter(fn ($f) => str_contains($f->getContents(), '<'.'?'))
            ->map(fn ($f) => $f->getRelativePathname())
            ->values()
            ->all();

        $this->assertSame([], $offenders);
    }

    public function test_the_sitemap_lists_public_pages_only(): void
    {
        $response = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $xml = simplexml_load_string($response->getContent());
        $this->assertNotFalse($xml);

        $locs = collect();
        foreach ($xml->url as $url) {
            $locs->push((string) $url->loc);
        }
        $this->assertContains(route('recipes.show', 'jollof-rice'), $locs);
        $this->assertContains(route('guides.show', 'fufu-flour-guide'), $locs);
        $this->assertContains(route('product.show', 'traditional-taste-white-gari'), $locs);
        $this->assertContains(route('visit'), $locs);
        $this->assertEmpty($locs->filter(fn ($l) => str_contains($l, 'newcadp') || str_contains($l, 'checkout') || str_contains($l, 'cart')));
    }

    public function test_private_pages_are_noindex_and_public_ones_are_not(): void
    {
        $this->withoutVite();

        $this->get(route('cart.show'))->assertSee('<meta name="robots" content="noindex, follow">', false);
        $this->get(route('checkout.show'))->assertSee('<meta name="robots" content="noindex, follow">', false);
        $this->get(route('recipes.index'))->assertDontSee('noindex', false);

        // Search and filter query strings don't make new pages.
        $this->get('/?q=fufu')->assertSee('<link rel="canonical" href="'.route('home').'">', false);
    }

    public function test_robots_txt_points_at_the_sitemap_without_naming_the_admin(): void
    {
        $robots = file_get_contents(public_path('robots.txt'));

        $this->assertStringContainsString('Sitemap: https://newcenturyimport.com/sitemap.xml', $robots);
        $this->assertStringNotContainsString('newcadp', $robots);
        $this->assertStringNotContainsString("Disallow: /\n", $robots);
    }
}
