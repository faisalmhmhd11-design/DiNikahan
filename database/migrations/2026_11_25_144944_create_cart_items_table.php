<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('package_id')->constrained()->restrictOnDelete();
            $table->date('event_date');
            $table->string('customer_name');
            $table->string('customer_phone', 30);
            $table->string('customer_email');
            $table->text('customer_address');
            $table->unsignedInteger('guest_count');
            $table->text('venue_address');
            $table->string('theme')->nullable();
            $table->text('additional_notes')->nullable();
            $table->unsignedBigInteger('package_price');
            $table->unsignedBigInteger('additional_cost')->default(0);
            $table->unsignedBigInteger('total_price');
            $table->timestamps();

            $table->index(['user_id', 'event_date']);
        });

        Schema::create('cart_item_addons', function (Blueprint $table) {
            $table->foreignId('cart_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('addon_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('unit_price');
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->unsignedBigInteger('total_price');
            $table->primary(['cart_item_id', 'addon_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cart_item_addons');
        Schema::dropIfExists('cart_items');
    }
};
