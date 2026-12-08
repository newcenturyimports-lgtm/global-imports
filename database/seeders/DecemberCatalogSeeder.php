<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Product;
use Illuminate\Database\Seeder;

/**
 * Second Nov 2026 photo drop: Jamaican jerk/curry seasonings, more palm
 * cream concentrates, and shrimp bouillon.
 *
 * Create-only by slug, so re-running on every deploy never undoes an
 * edit made in the admin panel.
 */
class DecemberCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $brands = [
            ['slug' => 'jumbo',           'name' => 'Jumbo',           'country' => 'West Africa', 'blurb' => 'Shrimp and seasoning cubes, rich in vitamin A.'],
            ['slug' => 'liberian-fresh',  'name' => 'Liberian Fresh',  'country' => 'Liberia',     'blurb' => 'West African palm cream concentrate for moambe and sauce graine.'],
            ['slug' => 'praise',          'name' => 'Praise',          'country' => 'Ghana',       'blurb' => 'Concentrated palm cream with herbs for traditional soups.'],
            ['slug' => '2000-generation', 'name' => '2000 Generation', 'country' => 'Ghana',       'blurb' => 'Palmnut cream concentrate for palm nut soup.'],
            ['slug' => 'walkerswood',     'name' => 'Walkerswood',     'country' => 'Jamaica',     'blurb' => 'Traditional Jamaican jerk seasoning from St. Ann.'],
            ['slug' => 'pally-agro',      'name' => 'Pally Agro',      'country' => 'Nigeria',     'blurb' => 'Banga — palm fruit extracts for Nigerian banga soup.'],
        ];

        $sort = 80;
        foreach ($brands as $b) {
            Brand::firstOrCreate(['slug' => $b['slug']], $b + ['sort' => $sort++]);
        }

        // Existing products that just get a cleaner photo.
        $imageUpgrades = [
            'indian-head-corn-meal'     => 'indian-head-corn-meal.jpg',
            'gino-tomato-paste-400g'    => 'gino-400.jpg',
            'caygy-spices-locust-beans' => 'caygy-spices-locust-beans.jpg',
            'maggi-vegetable-bouillon'  => 'maggi-vegetable-bouillon.jpg',
            'madam-jas-suya-powder'     => 'madam-jas-suya-powder.jpg',
            'heinz-beanz'               => 'heinz-beanz.jpg',
            'gino-tomato-mix'           => 'gino-tomato-mix.jpg',
        ];
        foreach ($imageUpgrades as $slug => $image) {
            Product::where('slug', $slug)->update(['image' => $image]);
        }

        $products = [
            // === Palm creams / canned ===
            [
                'slug' => 'liberian-fresh-palm-cream', 'name' => 'Liberian Fresh · Palm Cream Concentrate (Moambe)',
                'brand' => 'liberian-fresh', 'category' => 'canned-goods', 'image' => 'liberian-fresh-palm-cream.jpg',
                'weight' => '800 g', 'origin' => 'West Africa',
                'short' => 'West African palm cream concentrate for moambe and sauce graine.',
                'long' => 'Concentrated palm fruit cream, ready for moambe (poulet à la moambe), sauce graine and palm nut soup. Spoon it into the pot with your meat or fish and let it simmer down.',
            ],
            [
                'slug' => 'praise-abemudro-palm-cream', 'name' => 'Praise · Abemudro Palm Cream with Herbs',
                'brand' => 'praise', 'category' => 'canned-goods', 'image' => 'praise-abemudro-palm-cream.jpg',
                'weight' => '800 g', 'origin' => 'Ghana',
                'short' => 'Concentrated palm cream already built up with herbs.',
                'long' => 'Abemudro — palm cream concentrate with the aromatic herbs worked in, so the soup starts seasoned. For sauce graine, palm nut soup and abenkwan.',
            ],
            [
                'slug' => '2000-generation-palmnut-cream', 'name' => '2000 Generation · Palmnut Cream Concentrate',
                'brand' => '2000-generation', 'category' => 'canned-goods', 'image' => '2000-generation-palmnut-cream.jpg',
                'weight' => '800 g', 'origin' => 'Ghana',
                'short' => 'Palmnut cream concentrate for palm nut soup.',
                'long' => 'Thick palm fruit cream concentrate — the base for palm nut soup without boiling and pounding the fruit yourself.',
            ],
            [
                'slug' => 'pally-agro-banga', 'name' => 'Pally Agro · Banga Palm Fruits Extracts',
                'brand' => 'pally-agro', 'category' => 'canned-goods', 'image' => 'pally-agro-banga.jpg',
                'weight' => '28 oz (800 g)', 'origin' => 'Nigeria',
                'short' => 'Palm fruit extract for Nigerian banga soup.',
                'long' => 'Banga — palm fruit extract canned for the Niger Delta classic. Simmer with catfish or beef, banga spice and scent leaf for a proper banga soup or ofe akwu.',
            ],

            // === Seasonings ===
            [
                'slug' => 'jumbo-shrimp-bouillon', 'name' => 'Jumbo · Crevette Shrimp Seasoning Cubes',
                'brand' => 'jumbo', 'category' => 'spices-seasonings', 'image' => 'jumbo-shrimp-bouillon.jpg',
                'weight' => 'tray of 16 cubes', 'origin' => 'West Africa',
                'short' => 'Shrimp-flavour seasoning cubes, rich in vitamin A.',
                'long' => 'The shrimp cube that shows up in West African kitchens from Abidjan to Lagos — crumble one into jollof, stews, soups and sauces for a savoury, seafood-backed base.',
            ],
            [
                'slug' => 'walkerswood-jerk-mild', 'name' => 'Walkerswood · Traditional Jamaican Jerk Seasoning (Mild)',
                'brand' => 'walkerswood', 'category' => 'spices-seasonings', 'image' => 'walkerswood-jerk-mild.jpg',
                'weight' => '10 oz (280 g)', 'origin' => 'Jamaica',
                'short' => 'The classic jerk marinade, in the milder version.',
                'long' => 'Scallion, thyme, pimento and scotch bonnet blended into a wet jerk rub. Massage into chicken or pork, leave it overnight, then grill. The mild jar for people who want the flavour without the full heat.',
            ],
            [
                'slug' => 'walkerswood-jerk-hot', 'name' => 'Walkerswood · Traditional Jamaican Jerk Seasoning (Hot & Spicy)',
                'brand' => 'walkerswood', 'category' => 'spices-seasonings', 'image' => 'walkerswood-jerk-hot.jpg',
                'weight' => '10 oz (280 g)', 'origin' => 'Jamaica',
                'short' => 'The jerk marinade at full scotch bonnet strength.',
                'long' => 'The same St. Ann jerk blend with the heat turned up — scotch bonnet forward, pimento and thyme behind it. The jar most Jamaican cooks reach for.',
            ],
            [
                'slug' => 'grace-jerk-seasoning-hot', 'name' => 'Grace · Jamaican Hot Jerk Seasoning',
                'brand' => 'grace', 'category' => 'spices-seasonings', 'image' => 'grace-jerk-seasoning-hot.jpg',
                'weight' => '10 oz (284 g)', 'origin' => 'Jamaica',
                'short' => 'Authentic Jamaican jerk recipe, hot.',
                'long' => 'Grace\'s hot jerk seasoning — an authentic Jamaican recipe for marinating chicken, pork and fish before they hit the grill. Quality since 1922.',
            ],
            [
                'slug' => 'blue-mountain-curry-powder', 'name' => 'Blue Mountain Country · Jamaican Curry Powder',
                'brand' => 'blue-mountain-country', 'category' => 'spices-seasonings', 'image' => 'blue-mountain-curry-powder.jpg',
                'weight' => '6 oz (170 g)', 'origin' => 'Jamaica',
                'short' => 'Jamaican-style curry powder for that true West Indian taste.',
                'long' => 'A turmeric-forward Jamaican curry blend — the one behind curry goat, curry chicken and curried shrimp. Bloom it in oil before the meat goes in.',
            ],
        ];

        foreach ($products as $p) {
            Product::firstOrCreate(
                ['slug' => $p['slug']],
                $p + ['badges' => null, 'price' => null, 'featured' => false, 'is_new' => true]
            );
        }

        $this->command?->info(sprintf(
            'December batch: %d products, %d brands, %d image upgrades.',
            count($products), count($brands), count($imageUpgrades)
        ));
    }
}
