<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // The customer's private link to their order page. Long and random,
            // because it is the only thing standing between it and a stranger.
            $table->string('access_token', 40)->nullable()->unique()->after('number');
            $table->timestamp('ready_at')->nullable()->after('paid_at');
        });

        DB::table('orders')->whereNull('access_token')->pluck('id')->each(
            fn ($id) => DB::table('orders')->where('id', $id)->update(['access_token' => Str::random(40)])
        );
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['access_token']);
            $table->dropColumn(['access_token', 'ready_at']);
        });
    }
};
