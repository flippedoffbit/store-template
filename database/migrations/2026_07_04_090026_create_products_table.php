<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('brand_id')->nullable()->constrained('brands')->nullOnDelete();
            $table->string('product_type')->default('simple');
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('sku')->nullable();
            $table->text('short_description')->nullable();
            $table->longText('description')->nullable();
            $table->foreignId('hsn_code_id')->nullable()->constrained('hsn_codes')->nullOnDelete();
            $table->foreignId('tax_class_id')->nullable()->constrained('tax_classes')->nullOnDelete();
            $table->foreignId('shipping_class_id')->nullable()->constrained('shipping_classes')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_virtual')->default(false);
            $table->boolean('is_downloadable')->default(false);
            $table->boolean('is_sold_individually')->default(false);
            $table->boolean('is_gift_card')->default(false);
            $table->string('status')->default('draft');
            $table->string('catalog_visibility')->default('visible');
            $table->unsignedInteger('weight_grams')->nullable();
            $table->unsignedInteger('min_order_qty')->nullable();
            $table->unsignedInteger('max_order_qty')->nullable();
            $table->string('external_url')->nullable();
            $table->string('button_text')->nullable();
            $table->text('purchase_note')->nullable();
            $table->bigInteger('min_price_paise')->nullable();
            $table->bigInteger('max_price_paise')->nullable();
            // Soft pointer only (no FK constraint): product_variants references
            // products.id, so constraining this the other way round would be circular.
            $table->unsignedBigInteger('default_variant_id')->nullable();
            $table->decimal('rating_avg', 3, 2)->default(0);
            $table->unsignedInteger('rating_count')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->string('meta_title')->nullable();
            $table->string('meta_description')->nullable();
            $table->string('og_image_path')->nullable();
            $table->json('search_synonyms')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
