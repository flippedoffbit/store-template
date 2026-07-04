<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_lookup', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_item_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('product_id')->nullable();
            $table->unsignedBigInteger('variant_id')->nullable();
            $table->date('date');
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->unsignedInteger('quantity');
            $table->bigInteger('net_revenue_paise');
            $table->string('coupon_code')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_lookup');
    }
};
