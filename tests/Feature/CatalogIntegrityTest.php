<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Data-shape checks on the catalogue itself. A missing image file or a
 * product pointing at a brand that no longer exists renders a blank card
 * rather than an error, so nothing else would catch it.
 */
class CatalogIntegrityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogSeeder::class);
    }

    public function test_every_product_image_file_exists(): void
    {
        $missing = Product::all()
            ->reject(fn (Product $p) => file_exists(public_path('images/products/'.$p->image)))
            ->map(fn (Product $p) => "{$p->slug} -> {$p->image}")
            ->values()
            ->all();

        $this->assertSame([], $missing,
            'Products pointing at image files that do not exist: '.implode(', ', $missing));
    }

    public function test_no_two_products_share_an_image(): void
    {
        // Reusing one photo across different pack sizes is the thing to avoid:
        // a 210 g tin and a 400 g tin must not show the same picture.
        $shared = Product::all()
            ->groupBy('image')
            ->filter(fn ($group) => $group->count() > 1)
            ->map(fn ($group) => $group->pluck('slug')->implode(' + '))
            ->values()
            ->all();

        $this->assertSame([], $shared,
            'These products share one image file: '.implode(' | ', $shared));
    }

    public function test_every_product_points_at_a_real_brand_and_category(): void
    {
        $brands = Brand::pluck('slug')->all();
        $categories = Category::pluck('slug')->all();

        foreach (Product::all() as $product) {
            $this->assertContains($product->brand, $brands,
                "Product {$product->slug} has unknown brand '{$product->brand}'");
            $this->assertContains($product->category, $categories,
                "Product {$product->slug} has unknown category '{$product->category}'");
        }
    }

    public function test_product_slugs_are_unique(): void
    {
        $slugs = Product::pluck('slug');
        $this->assertSame($slugs->count(), $slugs->unique()->count(), 'Duplicate product slugs found');
    }

    public function test_seeding_twice_does_not_duplicate_the_catalogue(): void
    {
        // The deploy runs db:seed on every push, so the seeder has to upsert.
        $before = Product::count();
        $this->seed(CatalogSeeder::class);

        $this->assertSame($before, Product::count(),
            'Re-seeding changed the product count — the deploy would duplicate the catalogue.');
    }
}
