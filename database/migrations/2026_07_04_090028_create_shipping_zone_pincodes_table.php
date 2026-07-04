<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipping_zone_pincodes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipping_zone_id')->constrained()->cascadeOnDelete();
            $table->string('pincode_start');
            $table->string('pincode_end');
            $table->integer('priority')->default(0);
            $table->timestamps();

            $table->index(['pincode_start', 'pincode_end']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipping_zone_pincodes');
    }
};
