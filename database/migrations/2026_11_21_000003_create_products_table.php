<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('brand');    // brands.slug — kept as a plain string to match the
            $table->string('category'); // categories.slug — old config/catalog.php data model
            $table->string('image')->nullable();
            $table->string('weight')->nullable();
            $table->string('origin')->nullable();
            $table->string('short')->nullable();
            $table->text('long')->nullable();
            $table->json('badges')->nullable();
            $table->boolean('featured')->default(false);
            $table->boolean('is_new')->default(false);
            $table->decimal('price', 8, 2)->nullable();
            $table->timestamps();

            $table->index('brand');
            $table->index('category');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
