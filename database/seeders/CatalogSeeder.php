<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

/**
 * One-time migration of the old config/catalog.php array into the database.
 * Create-only by slug: rows that already exist are left as the admin panel
 * has them, so re-running on every deploy never undoes an edit.
 */
class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = require base_path('config/catalog.php');

        foreach ($catalog['categories'] as $i => $c) {
            Category::firstOrCreate(
                ['slug' => $c['slug']],
                [
                    'name' => $c['name'],
                    'icon' => $c['icon'] ?? null,
                    'blurb' => $c['blurb'] ?? null,
                    'sort' => $i,
                ]
            );
        }

        foreach ($catalog['brands'] as $i => $b) {
            Brand::firstOrCreate(
                ['slug' => $b['slug']],
                [
                    'name' => $b['name'],
                    'house' => $b['house'] ?? false,
                    'country' => $b['country'] ?? null,
                    'blurb' => $b['blurb'] ?? null,
                    'sort' => $i,
                ]
            );
        }

        foreach ($catalog['products'] as $p) {
            Product::firstOrCreate(
                ['slug' => $p['slug']],
                [
                    'name' => $p['name'],
                    'brand' => $p['brand'],
                    'category' => $p['category'],
                    'image' => $p['image'] ?? null,
                    'weight' => $p['weight'] ?? null,
                    'origin' => $p['origin'] ?? null,
                    'short' => $p['short'] ?? null,
                    'long' => $p['long'] ?? null,
                    'badges' => $p['badges'] ?? null,
                    'featured' => $p['featured'] ?? false,
                    'is_new' => $p['new'] ?? false,
                    'price' => $p['price'] ?? null,
                ]
            );
        }

        $this->command?->info(sprintf(
            'Seeded %d categories, %d brands, %d products.',
            count($catalog['categories']), count($catalog['brands']), count($catalog['products'])
        ));
    }
}
