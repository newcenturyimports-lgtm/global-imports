<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Lets staff tick off a quote request once they've replied to it.
        Schema::table('inquiries', function (Blueprint $table) {
            $table->timestamp('handled_at')->nullable()->after('message');
        });
    }

    public function down(): void
    {
        Schema::table('inquiries', function (Blueprint $table) {
            $table->dropColumn('handled_at');
        });
    }
};
