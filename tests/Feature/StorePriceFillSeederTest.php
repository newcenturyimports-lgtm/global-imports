<?php

namespace Tests\Feature;

use App\Models\Product;
use Database\Seeders\StorePriceFillSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorePriceFillSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_prices_only_products_without_a_price(): void
    {
        Product::create(['slug' => 'grace-ackees', 'name' => 'Grace · Ackees', 'brand' => 'grace', 'category' => 'tins', 'price' => null]);
        Product::create(['slug' => 'delay-mackerel', 'name' => 'Delay · Mackerel', 'brand' => 'delay', 'category' => 'tins', 'price' => '2.50']);

        $this->seed(StorePriceFillSeeder::class);
        $this->seed(StorePriceFillSeeder::class);

        $this->assertSame('16.99', Product::where('slug', 'grace-ackees')->value('price'));
        // Set in the admin already, so left alone.
        $this->assertSame('2.50', Product::where('slug', 'delay-mackerel')->value('price'));
    }

    public function test_every_slug_in_the_price_list_is_a_real_catalogue_product(): void
    {
        $this->seed();

        $missing = collect(array_keys(StorePriceFillSeeder::PRICES))
            ->reject(fn ($slug) => Product::where('slug', $slug)->exists())
            ->values()
            ->all();

        $this->assertSame([], $missing);
        $this->assertSame(0, Product::whereIn('slug', array_keys(StorePriceFillSeeder::PRICES))->whereNull('price')->count());
    }
}
