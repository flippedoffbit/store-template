<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('import_staging', function (Blueprint $table) {
            $table->id();
            $table->foreignId('import_batch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('import_source_id')->constrained()->cascadeOnDelete();
            $table->string('source_url')->nullable();
            $table->string('source_sku')->nullable();
            $table->json('raw_payload');
            $table->json('normalized')->nullable();
            $table->json('validation_errors')->nullable();
            $table->string('status')->default('pending');
            $table->foreignId('duplicate_of_product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('dedupe_key')->nullable();
            $table->bigInteger('computed_price_paise')->nullable();
            $table->foreignId('imported_product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->foreignId('edited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('dedupe_key');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_staging');
    }
};
