<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Product;
use Illuminate\Database\Seeder;

/**
 * Dec 2026 photo drop: gari, banku and kokonte flours, Traditional Taste
 * pantry pouches, Knorr cubes, Goya oils and vinegar. Prices are the store
 * prices sent over WhatsApp on 28 Nov – 2 Dec.
 *
 * Create-only: a product that already exists is left exactly as the admin
 * panel has it, so re-running this on every deploy never undoes an edit.
 */
class PantryStaplesSeeder extends Seeder
{
    public function run(): void
    {
        $brands = [
            ['slug' => 'knorr',      'name' => 'Knorr',      'country' => 'Nigeria', 'blurb' => 'Seasoning cubes fortified with iron and iodine, since 1838.'],
            ['slug' => 'oloye',      'name' => 'Oloye',      'country' => 'Nigeria', 'blurb' => 'Fermented corn flour for ogi, akamu and pap.'],
            ['slug' => 'deer-brand', 'name' => 'Deer Brand', 'country' => 'Asia',    'blurb' => 'Tapioca pearls for puddings and sweet drinks.'],
        ];

        $sort = 100;
        foreach ($brands as $b) {
            Brand::firstOrCreate(['slug' => $b['slug']], $b + ['sort' => $sort++]);
        }

        $products = [
            // === Seasonings ===
            [
                'slug' => 'jumbo-jollof-rice-seasoning', 'name' => 'Jumbo · Jollof Rice Seasoning', 'price' => 10.08,
                'brand' => 'jumbo', 'category' => 'spices-seasonings', 'image' => 'jumbo-jollof-rice-seasoning.jpg',
                'weight' => '1 kg tub', 'origin' => 'West Africa',
                'short' => 'The seasoning blend behind a proper pot of jollof.',
                'long' => 'A savoury blend made for jollof rice — stir it into the tomato and pepper base and the rice comes out rich, red and full of flavour. Works just as well in fried rice and other savoury rice dishes.',
            ],
            [
                'slug' => 'knorr-seasoning-cubes', 'name' => 'Knorr · Seasoning Cubes', 'price' => 6.99,
                'brand' => 'knorr', 'category' => 'spices-seasonings', 'image' => 'knorr-seasoning-cubes.jpg',
                'weight' => '50 cubes (400 g)', 'origin' => 'Nigeria',
                'short' => 'Everyday seasoning cubes, fortified with iron and iodine.',
                'long' => 'The all-purpose Knorr cube West African kitchens are built on. Crumble one into soups, stews, sauces and vegetables for a deeper savoury taste. A 50-cube family bag.',
            ],
            [
                'slug' => 'knorr-chicken-seasoning-cubes', 'name' => 'Knorr · Chicken Seasoning Cubes', 'price' => 6.99,
                'brand' => 'knorr', 'category' => 'spices-seasonings', 'image' => 'knorr-chicken-seasoning-cubes.jpg',
                'weight' => '50 cubes (400 g)', 'origin' => 'Nigeria',
                'short' => 'Chicken seasoning cubes made with real chicken.',
                'long' => 'Rich chicken-flavour cubes made with real chicken and fortified with iron and iodine. Made for jollof, chicken stew, pepper soup and sauces. A 50-cube family bag.',
            ],
            [
                'slug' => 'bonjour-afrique-okra-powder', 'name' => 'Bonjour Afrique · Okra Powder (Gombo Sec)', 'price' => 3.90,
                'brand' => 'bonjour-afrique', 'category' => 'spices-seasonings', 'image' => 'bonjour-afrique-okra-powder.jpg',
                'weight' => '150 g jar', 'origin' => 'West Africa',
                'short' => '100% natural dried okra for draw soups.',
                'long' => 'Dried, ground okra — gombo sec — for okra soup and sauces any time of year. Stir it in near the end of cooking for the okra flavour and the thick, drawing texture without slicing fresh pods.',
            ],
            [
                'slug' => 'traditional-taste-ground-ogbono', 'name' => 'Traditional Taste · Ground Ogbono', 'price' => 4.61,
                'brand' => 'traditional-taste', 'category' => 'spices-seasonings', 'image' => 'traditional-taste-ground-ogbono.jpg',
                'weight' => '2 oz (56.6 g)', 'origin' => 'West Africa',
                'short' => 'Ground ogbono seed for a proper drawing ogbono soup.',
                'long' => 'Ogbono (wild mango) seed, already ground. Fry it lightly in palm oil and add stock to get the thick, stretchy texture ogbono soup is known for. Serve with eba, fufu or pounded yam.',
            ],

            // === Oils & vinegar ===
            [
                'slug' => 'goya-canola-oil-96oz', 'name' => 'Goya · Canola Oil (96 oz)', 'price' => 11.39,
                'brand' => 'goya', 'category' => 'cooking-oils', 'image' => 'goya-canola-oil-96oz.jpg',
                'weight' => '96 fl oz (2.84 L)', 'origin' => 'USA / Caribbean',
                'short' => 'Mild, all-purpose canola oil in a family-size jug.',
                'long' => 'A light, neutral canola oil for frying, sautéing and baking — it lets the food carry the flavour. The 96 oz jug is sized for a busy family kitchen.',
            ],
            [
                'slug' => 'goya-oleo-olive-oil-blend', 'name' => 'Goya · Olé-O Premium Spanish Olive Oil Blend', 'price' => 22.76,
                'brand' => 'goya', 'category' => 'cooking-oils', 'image' => 'goya-oleo-olive-oil-blend.jpg',
                'weight' => '1.5 L (50.7 fl oz)', 'origin' => 'Spain',
                'short' => '50% extra virgin olive oil, blended for everyday cooking.',
                'long' => 'A Spanish blend of 50% extra virgin olive oil, 30% high-oleic sunflower oil and 20% corn oil. You get the olive oil taste at a price that suits daily cooking and sautéing. Non-GMO, no cholesterol.',
            ],
            [
                'slug' => 'goya-distilled-white-vinegar', 'name' => 'Goya · Distilled White Vinegar', 'price' => 1.69,
                'brand' => 'goya', 'category' => 'breakfast-pantry', 'image' => 'goya-distilled-white-vinegar.jpg',
                'weight' => '32 fl oz (946 mL)', 'origin' => 'USA / Caribbean',
                'short' => 'Clean 5% acidity white vinegar for cooking and pickling.',
                'long' => 'Distilled white vinegar at 5% acidity — for marinades, salad dressings, pickling and a sharp finish on sauces and stews.',
            ],

            // === Banku, kokonte & ogi ===
            [
                'slug' => 'maame-yaa-quick-banku-2lb', 'name' => 'Maame-Yaa · Quick Banku (2 lb)', 'price' => 6.25,
                'brand' => 'maame-yaa', 'category' => 'grains-flours', 'image' => 'maame-yaa-quick-banku-2lb.jpg',
                'weight' => '2 lb (906 g)', 'origin' => 'Ghana',
                'short' => 'Fermented corn and cassava flour — banku in about 10 minutes.',
                'long' => 'Pre-fermented white corn and cassava flour for quick Ghanaian banku. One cup flour to one cup cold water, then stir over medium heat for 8–10 minutes until thick, smooth and stretchy. Serve with okra stew, pepper and grilled tilapia.',
            ],
            [
                'slug' => 'madam-jas-banku-mix', 'name' => 'Madam Jas · Banku Mix Flour', 'price' => 6.79,
                'brand' => 'madam-jas', 'category' => 'grains-flours', 'image' => 'madam-jas-banku-mix.jpg',
                'weight' => '1 kg (2.2 lb)', 'origin' => 'Ghana',
                'short' => 'Ready-blended corn and cassava flour for banku.',
                'long' => 'The corn and cassava are already blended and balanced, so making banku at home is simple. Serve it with soups, stews, fried fish and shito.',
            ],
            [
                'slug' => 'madam-jas-kokonte-flour', 'name' => 'Madam Jas · Kokonte Flour', 'price' => 4.75,
                'brand' => 'madam-jas', 'category' => 'specialty-foods', 'image' => 'madam-jas-kokonte-flour.jpg',
                'weight' => '1 kg (2.2 lb)', 'origin' => 'Ghana',
                'short' => '100% natural cassava flour for kokonte.',
                'long' => 'Dried cassava flour with no artificial additives, for kokonte (face-the-wall). Stir into boiling water until smooth and firm. It goes best with groundnut soup and palm nut soup.',
            ],
            [
                'slug' => 'oloye-fermented-corn-flour', 'name' => 'Oloye · Fermented Corn Flour (Ogi / Pap)', 'price' => 10.42,
                'brand' => 'oloye', 'category' => 'grains-flours', 'image' => 'oloye-fermented-corn-flour.jpg',
                'weight' => '2 lb (908 g)', 'origin' => 'Nigeria',
                'short' => 'Fermented corn flour for ogi, akamu, koko and pap.',
                'long' => 'Fermented corn flour for the West African breakfast porridge — ogi, akamu, koko or pap, depending on where you are from. It cooks quickly to a smooth, creamy porridge. Pair it with akara or moin moin.',
            ],

            // === Gari ===
            [
                'slug' => 'traditional-taste-white-gari', 'name' => 'Traditional Taste · White Gari', 'price' => 6.79,
                'brand' => 'traditional-taste', 'category' => 'grains-flours', 'image' => 'traditional-taste-white-gari.jpg',
                'weight' => '3 lb (1.36 kg)', 'origin' => 'West Africa',
                'short' => 'Crisp white cassava gari for eba or soaking.',
                'long' => 'Roasted, granulated cassava. Stir into hot water for eba to serve with egusi, okra or ogbono soup. Or soak it in cold water with sugar, milk and groundnuts for a quick snack.',
            ],
            [
                'slug' => 'traditional-taste-ijebu-gari', 'name' => 'Traditional Taste · Ijebu Gari', 'price' => 6.49,
                'brand' => 'traditional-taste', 'category' => 'grains-flours', 'image' => 'traditional-taste-ijebu-gari.jpg',
                'weight' => '3 lb (1.36 kg)', 'origin' => 'Nigeria',
                'short' => 'Fine, sour Ijebu-style gari — the one for soaking.',
                'long' => 'Ijebu gari is finer, crisper and more tart than regular gari. It is the favourite for soaking with cold water, sugar and groundnuts, and it also makes a smooth eba.',
            ],
            [
                'slug' => 'traditional-taste-yellow-gari', 'name' => 'Traditional Taste · Yellow Gari', 'price' => 7.33,
                'brand' => 'traditional-taste', 'category' => 'grains-flours', 'image' => 'traditional-taste-yellow-gari.jpg',
                'weight' => '3 lb (1.36 kg)', 'origin' => 'West Africa',
                'short' => 'Golden cassava gari, roasted with palm oil.',
                'long' => 'Yellow gari gets its colour from palm oil added during roasting, which gives it a softer, richer eba. Serve it with any traditional soup or stew, or soak it as a snack.',
            ],

            // === Flours & grains ===
            [
                'slug' => 'traditional-taste-farina', 'name' => 'Traditional Taste · Farina', 'price' => 4.61,
                'brand' => 'traditional-taste', 'category' => 'grains-flours', 'image' => 'traditional-taste-farina.jpg',
                'weight' => '3 lb (1.36 kg)', 'origin' => 'West Africa',
                'short' => 'Finely milled wheat farina for warm breakfast porridge.',
                'long' => 'A fine, smooth farina that cooks into a warm, comforting breakfast porridge. Add milk and sugar, or use it in your favourite cereal-based recipes.',
            ],
            [
                'slug' => 'traditional-taste-semolina', 'name' => 'Traditional Taste · Semolina', 'price' => 4.89,
                'brand' => 'traditional-taste', 'category' => 'grains-flours', 'image' => 'traditional-taste-semolina.jpg',
                'weight' => '3 lb (1.36 kg)', 'origin' => 'West Africa',
                'short' => 'Semolina for a smooth, filling swallow.',
                'long' => 'Stir semolina into boiling water for a smooth, filling swallow. Serve with egusi, efo riro, okra or any soup or stew.',
            ],
            [
                'slug' => 'traditional-taste-rice-flour', 'name' => 'Traditional Taste · Rice Flour', 'price' => 5.70,
                'brand' => 'traditional-taste', 'category' => 'grains-flours', 'image' => 'traditional-taste-rice-flour.jpg',
                'weight' => '3 lb (1.36 kg)', 'origin' => 'West Africa',
                'short' => 'Finely milled rice flour for baking, porridge and tuwo.',
                'long' => 'A finely milled, naturally gluten-free flour. Use it for baking, to thicken sauces, for porridge, or for tuwo shinkafa to serve with miyan kuka and other northern soups.',
            ],

            // === Specialty ===
            [
                'slug' => 'traditional-taste-ukazi-leaves', 'name' => 'Traditional Taste · Ukazi Leaves', 'price' => 6.92,
                'brand' => 'traditional-taste', 'category' => 'specialty-foods', 'image' => 'traditional-taste-ukazi-leaves.jpg',
                'weight' => '4 oz (113 g)', 'origin' => 'Nigeria',
                'short' => 'Dried ukazi (okazi) leaves for afang and okazi soup.',
                'long' => 'Dried ukazi leaves for afang soup, okazi soup and other Nigerian vegetable soups. Soak or grind them before cooking. They keep in the pantry far longer than fresh leaves.',
            ],
            [
                'slug' => 'deer-brand-tapioca-pearls', 'name' => 'Deer Brand · Tapioca Pearls', 'price' => 3.99,
                'brand' => 'deer-brand', 'category' => 'breakfast-pantry', 'image' => 'deer-brand-tapioca-pearls.jpg',
                'weight' => '14 oz (400 g)', 'origin' => 'Asia',
                'short' => 'Small white tapioca pearls for puddings and sweet drinks.',
                'long' => 'Small cassava-starch pearls that turn soft and chewy when cooked. Use them for tapioca pudding, coconut desserts and sweet drinks.',
            ],
        ];

        foreach ($products as $p) {
            Product::firstOrCreate(
                ['slug' => $p['slug']],
                $p + ['badges' => null, 'featured' => false, 'is_new' => true]
            );
        }

        $this->command?->info(sprintf('Pantry staples batch: %d products, %d brands.', count($products), count($brands)));
    }
}
