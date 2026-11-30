<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * "Mackerel in Tomato Sauce with Chili" and "TinAppa · Maquereau en Sauce
     * Tomate avec Chili" are the same 425 g tin entered twice — once by the
     * seeder, once through the admin panel. The duplicate is the one that
     * shows on the shop, so it is pointed at the enhanced photo rather than
     * its own now-removed file.
     *
     * The records still need merging; this only stops the live one rendering
     * a broken image in the meantime.
     */
    public function up(): void
    {
        DB::table('products')
            ->where('image', 'mackerel-in-tomato-sauce-with-chili.png')
            ->update(['image' => 'tinappa-maquereau.jpg']);
    }

    public function down(): void
    {
        DB::table('products')
            ->where('slug', 'mackerel-in-tomato-sauce-with-chili')
            ->update(['image' => 'mackerel-in-tomato-sauce-with-chili.png']);
    }
};
