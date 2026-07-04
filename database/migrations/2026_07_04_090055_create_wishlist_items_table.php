<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wishlist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wishlist_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $table->timestamp('added_at')->nullable();

            $table->unique(['wishlist_id', 'product_id', 'product_variant_id'], 'wishlist_items_unique_triple');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wishlist_items');
    }
};
