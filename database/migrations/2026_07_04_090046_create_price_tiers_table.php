<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('price_tiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_variant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_group_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('min_quantity');
            $table->bigInteger('price_paise');
            $table->timestamps();

            $table->unique(['product_variant_id', 'customer_group_id', 'min_quantity'], 'price_tiers_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('price_tiers');
    }
};
