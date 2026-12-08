<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('photo_enhancements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('status')->default('uploaded');
            $table->string('original_path');
            $table->string('enhanced_path')->nullable();
            $table->string('model')->nullable();
            $table->string('background')->default('white');
            $table->text('notes')->nullable();
            $table->text('error')->nullable();
            $table->decimal('cost', 10, 4)->nullable();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('published_image')->nullable();
            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('photo_enhancements');
    }
};
