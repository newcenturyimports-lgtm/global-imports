<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Street, unit, city, state and ZIP, as typed at checkout.
            $table->json('delivery_address')->nullable()->after('phone');
            $table->string('delivery_notes', 280)->nullable()->after('delivery_address');
            // Uber's quoted fee, charged to the customer as its own line on Stripe.
            $table->unsignedInteger('delivery_fee_cents')->default(0)->after('subtotal_cents');
            $table->string('uber_delivery_id')->nullable()->unique()->after('stripe_payment_intent');
            $table->string('delivery_status')->nullable()->after('uber_delivery_id');
            $table->text('tracking_url')->nullable()->after('delivery_status');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['uber_delivery_id']);
            $table->dropColumn(['delivery_address', 'delivery_notes', 'delivery_fee_cents', 'uber_delivery_id', 'delivery_status', 'tracking_url']);
        });
    }
};
