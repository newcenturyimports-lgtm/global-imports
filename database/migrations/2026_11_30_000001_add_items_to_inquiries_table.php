<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inquiries', function (Blueprint $table) {
            // A quote request covers several products, so the single `product`
            // and `quantity` columns can't hold it. They stay for the one-off
            // product inquiry form.
            $table->json('items')->nullable()->after('quantity');
            $table->string('destination')->nullable()->after('items');
        });
    }

    public function down(): void
    {
        Schema::table('inquiries', function (Blueprint $table) {
            $table->dropColumn(['items', 'destination']);
        });
    }
};
