<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Money is stored in cents throughout. products.price is still a
        // decimal, so it is converted once, at checkout, by Product::priceCents().
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->string('status')->default('pending_payment');
            $table->string('fulfilment')->default('pickup');
            $table->string('currency', 3)->default('usd');
            $table->unsignedInteger('subtotal_cents');
            $table->unsignedInteger('tax_cents')->default(0);
            $table->unsignedInteger('total_cents');

            // Filled from the verified Stripe webhook, not from the browser.
            $table->string('email')->nullable();
            $table->string('name')->nullable();
            $table->string('phone')->nullable();

            $table->string('stripe_session_id')->nullable()->unique();
            $table->string('stripe_payment_intent')->nullable()->index();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index('status');
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            // Snapshots, so renaming or repricing a product later never
            // rewrites what a customer actually paid for.
            $table->string('product_slug');
            $table->string('name');
            $table->string('brand')->nullable();
            $table->string('weight')->nullable();
            $table->unsignedInteger('unit_cents');
            $table->unsignedInteger('qty');
            $table->unsignedInteger('line_cents');
            $table->timestamps();
        });

        Schema::create('order_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('from_status')->nullable();
            $table->string('to_status');
            $table->string('actor');   // "customer", "stripe", or an admin's email
            $table->string('note')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        // Stripe retries webhooks and may deliver one more than once; an
        // event id we have already seen is acknowledged and ignored.
        Schema::create('stripe_events', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('type');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stripe_events');
        Schema::dropIfExists('order_events');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
