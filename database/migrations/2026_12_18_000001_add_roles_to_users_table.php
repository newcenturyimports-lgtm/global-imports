<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Everyone who already has a login is the owner; staff added from
            // the admin's Staff page are given the narrower "orders" role.
            $table->string('role', 20)->default('owner')->after('email');
            $table->boolean('notify_orders')->default(false)->after('role');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'notify_orders']);
        });
    }
};
