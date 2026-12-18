<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

/**
 * Store prices sent over WhatsApp on 26 Nov – 2 Dec for products that were
 * already in the catalogue, so the create-only seeders never priced them.
 *
 * Fill-only: a price is written only where the product has none, so a price
 * set in the admin panel always wins and re-running this on every deploy
 * changes nothing once they are in.
 */
class StorePriceFillSeeder extends Seeder
{
    public const PRICES = [
        // Fufu flours
        'golden-tropics-plantain-fufu'  => 7.86,
        'neat-plantain-fufu'            => 11.79,
        'tropiway-plantain-fufu'        => 7.86,
        'tropiway-cocoyam-fufu'         => 7.56,

        // Palm oil and palm soup bases
        'eposi-palm-oil'                => 55.00,
        'lum-palm-oil'                  => 55.00,
        'trofai-palmnut-spicy'          => 7.00,
        'nkulenus-prekese-abedru'       => 4.99,
        'nkulenus-palm-soup-base'       => 7.86,
        'ghanafresh-palmnut-cream'      => 7.10,
        'praise-abemudro-palm-cream'    => 8.22,

        // Seasonings and sauces ("Goya Adobo All Purpose 8oz" covers both flavours)
        'goya-adobo-bitter-orange'      => 1.99,
        'goya-adobo-with-pepper'        => 1.99,
        'tropical-heat-pilau-masala'    => 5.99,
        'tropical-heat-chicken-masala'  => 4.99,
        'royco-mchuzi-mix-chicken'      => 6.99,
        'maggi-seasoning-sauce'         => 9.99,
        'traditional-taste-hot-pepper'  => 3.99,
        'madam-jas-suya-powder'         => 8.99,
        'caygy-spices-pepper-soup-mix'  => 6.99,
        'goya-alcaparrado'              => 3.99,
        'walkerswood-jerk-hot'          => 6.49,

        // Tins and oils
        'geisha-mackerel-tomato-sauce'  => 3.93,
        'geisha-mackerel-chili'         => 4.20,
        'delay-mackerel'                => 3.12,
        'africa-queen-mackerel'         => 4.39,
        'esimu-pi-maquereau'            => 3.56,
        'chaokoh-coconut-milk'          => 3.89,
        'grace-ackees'                  => 16.99,
        'goya-corn-oil'                 => 4.11,
    ];

    public function run(): void
    {
        $filled = 0;

        foreach (self::PRICES as $slug => $price) {
            $filled += Product::where('slug', $slug)->whereNull('price')->update(['price' => $price]);
        }

        $this->command?->info("Store prices: filled {$filled} products that had no price.");
    }
}
