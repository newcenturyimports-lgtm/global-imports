<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

/**
 * Nov 2026 batch: cooking oils, palm soup bases, canned mackerel and fufu
 * flours, from the African Grocery Product Catalogue PDF + photo drop.
 *
 * Create-only by slug, so re-running on every deploy never undoes an
 * edit made in the admin panel.
 */
class NovemberCatalogSeeder extends Seeder
{
    public function run(): void
    {
        Category::firstOrCreate(
            ['slug' => 'cooking-oils'],
            [
                'name' => 'Cooking Oils',
                'icon' => 'bottle',
                'blurb' => 'Red palm oil, zomi, corn and everyday cooking oils.',
                'sort' => 6,
            ]
        );

        $brands = [
            ['slug' => 'carotino',        'name' => 'Carotino',         'country' => 'Malaysia', 'blurb' => 'Golden-orange cooking oil with natural carotenes and vitamin E.'],
            ['slug' => 'princebrim',      'name' => 'Princebrim Foods', 'country' => 'Ghana',    'blurb' => 'Flavorful ingredients to inspire delicious meals — zomi and palm oils.'],
            ['slug' => 'lum',             'name' => 'Lum',              'country' => 'Cameroon', 'blurb' => 'Cameroonian palm oil — the taste that takes you home.'],
            ['slug' => 'eposi',           'name' => 'Eposi',            'country' => 'Cameroon', 'blurb' => 'Traditional Cameroonian palm oil for soups, sauces and stews.'],
            ['slug' => 'african-beauty',  'name' => 'African Beauty',   'country' => 'Ghana',    'blurb' => 'Instant cocoyam fufu made with real cocoyam.'],
            ['slug' => 'africa-queen',    'name' => 'Africa Queen',     'country' => 'Morocco',  'blurb' => 'Canned mackerel in rich tomato sauce.'],
            ['slug' => 'delay',           'name' => 'Delay',            'country' => 'Morocco',  'blurb' => 'Mackerel in tomato sauce — a West African pantry staple.'],
            ['slug' => 'esimu-pi',        'name' => 'Esimu Pi',         'country' => 'West Africa', 'blurb' => 'Maquereau en sauce tomate — easy-open canned mackerel.'],
            ['slug' => 'grace',           'name' => 'Grace',            'country' => 'Jamaica',  'blurb' => 'Caribbean quality since 1922 — ackees and island pantry staples.'],
            ['slug' => 'nkulenus',        'name' => "Nkulenu's",        'country' => 'Ghana',    'blurb' => "Ghana's original palm soup bases, made in Madina since the 1940s."],
            ['slug' => 'trofai',          'name' => 'Trofai',           'country' => 'Ghana',    'blurb' => 'Natural palmnut pulp concentrate for soup — plain and spicy.'],
            ['slug' => 'traditional-taste', 'name' => 'Traditional Taste', 'country' => 'West Africa', 'blurb' => 'For the traditional kitchen — a taste of Africa.'],
        ];

        $sort = 60;
        foreach ($brands as $b) {
            Brand::firstOrCreate(['slug' => $b['slug']], $b + ['sort' => $sort++]);
        }

        // Existing products that just get the new photo.
        $imageUpgrades = [
            'goya-adobo-with-pepper'       => 'goya-adobo-with-pepper.jpg',
            'royco-mchuzi-mix-chicken'     => 'royco-chicken.jpg',
            'geisha-mackerel-tomato-sauce' => 'geisha-mackerel-tomato-sauce.jpg',
            'chaokoh-coconut-milk'         => 'chaokoh-coconut-milk.jpg',
            'tropical-heat-chicken-masala' => 'th-chicken-masala.jpg',
            'de-rica-tomato-paste-400g'    => 'de-rica-400.jpg',
            'tropiway-cocoyam-fufu'        => 'tropiway-cocoyam.jpg',
            'neat-plantain-fufu'           => 'neat-fufu.jpg',
            'madam-jas-suya-powder'        => 'madam-jas-suya-powder.jpg',
        ];
        foreach ($imageUpgrades as $slug => $image) {
            Product::where('slug', $slug)->update(['image' => $image]);
        }

        $products = [
            // === Cooking oils ===
            [
                'slug' => 'carotino-cooking-oil', 'name' => 'Carotino · Cooking Oil',
                'brand' => 'carotino', 'category' => 'cooking-oils', 'image' => 'carotino-cooking-oil.jpg',
                'weight' => '37.2 fl oz (1.1 L)', 'origin' => 'Malaysia', 'price' => 26.77,
                'short' => 'Golden-orange cooking oil with natural carotenes and vitamin E.',
                'long' => 'A versatile, cholesterol-free cooking oil for frying, sautéing, baking and everyday cooking. Carotino is known for its distinctive golden-orange colour and mild flavour — good for rice dishes, stews and general frying.',
            ],
            [
                'slug' => 'princebrim-zomi-palm-oil', 'name' => 'Princebrim Foods · Zomi Palm Oil',
                'brand' => 'princebrim', 'category' => 'cooking-oils', 'image' => 'princebrim-zomi-palm-oil.jpg',
                'weight' => '1 gallon (3.8 L)', 'origin' => 'Ghana', 'price' => 26.00,
                'short' => 'Traditional Ghanaian-style zomi palm oil, rich red with an earthy aroma.',
                'long' => 'Pure palm fruit oil in the Ghanaian zomi style — deep red, richly aromatic, and made for West African cooking. Ideal for egusi soup, palm nut soup, beans, stews and traditional sauces.',
            ],
            [
                'slug' => 'lum-palm-oil', 'name' => 'Lum · Palm Oil',
                'brand' => 'lum', 'category' => 'cooking-oils', 'image' => 'lum-palm-oil.jpg',
                'weight' => '5 L', 'origin' => 'Cameroon',
                'short' => 'Cameroonian palm oil — the taste that takes you home.',
                'long' => 'Palm oil for traditional cooking, adding colour, richness and the characteristic palm-oil flavour to African dishes. A five-litre jerrycan for soups, stews, sauces and frying.',
            ],
            [
                'slug' => 'eposi-palm-oil', 'name' => 'Eposi · Palm Oil',
                'brand' => 'eposi', 'category' => 'cooking-oils', 'image' => 'eposi-palm-oil.jpg',
                'weight' => '5 L', 'origin' => 'Cameroon',
                'short' => 'Traditional Cameroonian palm oil in a five-litre jerrycan.',
                'long' => 'A traditional cooking oil suitable for a wide range of African dishes. Its rich flavour makes it a staple for traditional soups, sauces, beans and stews.',
            ],
            [
                'slug' => 'dahzah-red-palm-oil', 'name' => 'Dahzah · 100% Pure Red Palm Oil',
                'brand' => 'dahzah', 'category' => 'cooking-oils', 'image' => 'dahzah-red-palm-oil.jpg',
                'weight' => '4.5 L (152.16 fl oz)', 'origin' => 'West Africa', 'price' => 10.90,
                'short' => 'Pure red palm oil, cholesterol free and high in monounsaturated fat.',
                'long' => 'Made from 100% pure oil palm fruits and free from harmful trans fatty acids. Suitable for stir frying, deep frying, baking and as a salad oil — and the colour and depth behind egusi soup, vegetable stews and palm-based sauces.',
            ],
            [
                'slug' => 'goya-corn-oil', 'name' => 'Goya · 100% Corn Oil',
                'brand' => 'goya', 'category' => 'cooking-oils', 'image' => 'goya-corn-oil.jpg',
                'weight' => '24 fl oz (710 mL)', 'origin' => 'USA / Caribbean',
                'short' => 'Pure corn oil, naturally cholesterol free.',
                'long' => 'Aceite puro de maíz — a clean, neutral corn oil for frying, sautéing and baking where you want the food, not the oil, to carry the flavour.',
            ],

            // === Palm soup bases & canned goods ===
            [
                'slug' => 'nkulenus-palm-soup-base', 'name' => "Nkulenu's · Palm Soup Base",
                'brand' => 'nkulenus', 'category' => 'canned-goods', 'image' => 'nkulenus-palm-soup-base.jpg',
                'weight' => '780 g', 'origin' => 'Ghana',
                'short' => "Ghana's original palm soup base, 100% natural with no additives.",
                'long' => 'Palm fruit pulp cooked down to a ready soup base — the shortcut to a proper palm nut soup without breaking down the fruit yourself. Made in Madina, Accra.',
                'badges' => ['100% Natural'],
            ],
            [
                'slug' => 'nkulenus-prekese-abedru', 'name' => "Nkulenu's · Prekese & Abedru Palm Soup Base",
                'brand' => 'nkulenus', 'category' => 'canned-goods', 'image' => 'nkulenus-prekese-abedru.jpg',
                'weight' => '780 g', 'origin' => 'Ghana',
                'short' => 'Palm soup base infused with prekese and abedru.',
                'long' => 'The classic palm soup base, built up with prekese (aidan fruit) and abedru for the deep, aromatic flavour that marks out a well-seasoned Ghanaian soup pot. No additives added.',
            ],
            [
                'slug' => 'ghanafresh-palmnut-cream', 'name' => 'GhanaFresh · Palmnut Cream Concentrate',
                'brand' => 'ghana-fresh', 'category' => 'canned-goods', 'image' => 'ghanafresh-palmnut-cream.jpg',
                'weight' => '800 g', 'origin' => 'Ghana',
                'short' => 'Premium palmnut cream concentrate — sauce graine.',
                'long' => 'Concentrated palm fruit cream for palm nut soup and sauce graine. Spoon it straight into the pot with meat, fish and aromatics.',
            ],
            [
                'slug' => 'trofai-palmnut-spicy', 'name' => 'Trofai · Spicy Hot Palmnut Concentrate',
                'brand' => 'trofai', 'category' => 'canned-goods', 'image' => 'trofai-palmnut-spicy.jpg',
                'weight' => '800 g (28.2 oz)', 'origin' => 'Ghana',
                'short' => 'Natural palmnut pulp for soup, with the heat already in it.',
                'long' => 'Sauce graine pimentée — natural palmnut pulp concentrate with chilli and pepper worked through, for ndambe and palm nut soups that come out hot without extra seasoning.',
            ],
            [
                'slug' => 'grace-ackees', 'name' => 'Grace · Ackees in Salt Water',
                'brand' => 'grace', 'category' => 'canned-goods', 'image' => 'grace-ackees.jpg',
                'weight' => '540 g (19 oz)', 'origin' => 'Jamaica',
                'short' => 'Jamaican ackees in salt water — half of ackee and saltfish.',
                'long' => 'Tender ackee arils packed in salt water, ready to drain and fold through saltfish, onion and scotch bonnet. Product of Jamaica, from a brand trading on quality since 1922.',
                'badges' => ['Product of Jamaica'],
            ],
            [
                'slug' => 'geisha-mackerel-chili', 'name' => 'Geisha · Mackerel in Tomato Sauce with Chili',
                'brand' => 'geisha', 'category' => 'canned-goods', 'image' => 'geisha-mackerel-chili.jpg',
                'weight' => '425 g (15 oz)', 'origin' => 'Thailand',
                'short' => 'Mackerel in tomato sauce with chili — the hot version.',
                'long' => 'The same meaty mackerel fillets in bright tomato sauce, with chili added. Drained weight 255 g. Straight from the can, or warmed through with onions and rice.',
            ],
            [
                'slug' => 'africa-queen-mackerel', 'name' => 'Africa Queen · Mackerel in Tomato Sauce',
                'brand' => 'africa-queen', 'category' => 'canned-goods', 'image' => 'africa-queen-mackerel.jpg',
                'weight' => '425 g (15 oz)', 'origin' => 'Morocco',
                'short' => 'Whole mackerel in a rich tomato sauce.',
                'long' => 'An easy-open tin of mackerel in tomato sauce — protein-rich, ready to eat, and equally at home on bread, over rice or stirred into a quick stew.',
            ],
            [
                'slug' => 'delay-mackerel', 'name' => 'Delay · Mackerel in Tomato Sauce',
                'brand' => 'delay', 'category' => 'canned-goods', 'image' => 'delay-mackerel.jpg',
                'weight' => '425 g (15 oz)', 'origin' => 'Morocco',
                'short' => 'Mackerel fillets in tomato sauce.',
                'long' => 'Generous mackerel pieces in a deep tomato sauce. A dependable tin for fast weeknight meals — rice, yam, bread or stew.',
            ],
            [
                'slug' => 'esimu-pi-maquereau', 'name' => 'Esimu Pi · Maquereau en Sauce Tomate avec Chili',
                'brand' => 'esimu-pi', 'category' => 'canned-goods', 'image' => 'esimu-pi-maquereau.jpg',
                'weight' => '425 g', 'origin' => 'West Africa',
                'short' => 'Mackerel in chili-spiked tomato sauce, easy-open tin.',
                'long' => 'Whole mackerel in tomato sauce with chili, drained weight 235 g. An easy-open tin built for the francophone West African kitchen.',
            ],

            // === Seasonings ===
            [
                'slug' => 'maggi-seasoning-sauce', 'name' => 'Maggi · Seasoning',
                'brand' => 'maggi', 'category' => 'spices-seasonings', 'image' => 'maggi-seasoning-sauce.jpg',
                'weight' => '27 fl oz (800 mL)', 'origin' => 'Switzerland',
                'short' => 'The umami seasoning bottle — a few drops lift anything savoury.',
                'long' => 'Maggi liquid seasoning adds umami to soups, sauces, salads and vegetable dishes. The big 800 mL bottle for kitchens that reach for it daily.',
            ],
            [
                'slug' => 'tropical-heat-pilau-masala', 'name' => 'Tropical Heat · Pilau Masala',
                'brand' => 'tropical-heat', 'category' => 'spices-seasonings', 'image' => 'tropical-heat-pilau-masala.jpg',
                'weight' => '50 g', 'origin' => 'Kenya',
                'short' => 'Pure ground pilau masala — the spice behind East African pilau.',
                'long' => 'Cumin, cardamom, clove and pepper ground for pilau. Bloom it in the onions at the start and the whole pot takes on the colour and smell of a Mombasa kitchen. 100% pure and natural.',
                'badges' => ['100% Pure & Natural'],
            ],
            [
                'slug' => 'traditional-taste-hot-pepper', 'name' => 'Traditional Taste · Hot Pepper Powder',
                'brand' => 'traditional-taste', 'category' => 'spices-seasonings', 'image' => 'traditional-taste-hot-pepper.jpg',
                'weight' => '4 oz (113.3 g)', 'origin' => 'West Africa',
                'short' => 'Ground hot pepper for the traditional kitchen.',
                'long' => 'A straightforward ground hot pepper powder — the heat behind stews, soups, jollof and pepper sauces. For the traditional kitchen.',
            ],

            // === Fufu & flours ===
            [
                'slug' => 'tropiway-plantain-fufu', 'name' => 'Tropiway · Instant Plantain Fufu',
                'brand' => 'tropiway', 'category' => 'specialty-foods', 'image' => 'tropiway-plantain-fufu.jpg',
                'weight' => '24 oz (680 g)', 'origin' => 'Ghana',
                'short' => 'Instant plantain fufu flour — gluten free and vegan.',
                'long' => 'Convenient instant plantain fufu for a traditional plantain-based swallow. Five 136 g sachets to a box, so you make only what you need. Serve with egusi, okra, groundnut or light soup.',
                'badges' => ['Gluten Free'],
            ],
            [
                'slug' => 'mamas-choice-plantain-fufu', 'name' => "Mama's Choice · Plantain Fufu Mix (Enriched)",
                'brand' => 'mamas-choice', 'category' => 'specialty-foods', 'image' => 'mamas-choice-plantain-fufu.jpg',
                'weight' => '22 oz (624 g)', 'origin' => 'Ghana', 'price' => 9.60,
                'short' => 'Enriched plantain fufu mix made with real plantain.',
                'long' => 'A convenient plantain-based fufu mix that lets you put a traditional staple on the table without pounding. Gluten free, enriched, and made with real plantain — enjoy with egusi, okra, bitterleaf and other traditional soups.',
                'badges' => ['Gluten Free'],
            ],
            [
                'slug' => 'african-beauty-cocoyam-fufu', 'name' => 'African Beauty · Cocoyam Instant Fufu',
                'brand' => 'african-beauty', 'category' => 'specialty-foods', 'image' => 'african-beauty-cocoyam-fufu.jpg',
                'weight' => '680 g', 'origin' => 'Ghana', 'price' => 4.84,
                'short' => 'Instant cocoyam fufu made with real cocoyam.',
                'long' => 'Traditional cocoyam fufu flour for a smooth, filling African swallow. Pairs with egusi, okra and vegetable soups, and comes together in minutes at home.',
                'badges' => ['Real cocoyam inside'],
            ],
        ];

        foreach ($products as $p) {
            Product::firstOrCreate(
                ['slug' => $p['slug']],
                $p + ['badges' => null, 'price' => null, 'featured' => false, 'is_new' => true]
            );
        }

        $this->command?->info(sprintf(
            'November batch: %d new/updated products, %d brands, %d image upgrades.',
            count($products), count($brands), count($imageUpgrades)
        ));
    }
}
