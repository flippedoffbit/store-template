<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tax_rate_overrides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hsn_code_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tax_zone_id')->constrained()->cascadeOnDelete();
            $table->integer('rate_bps');
            $table->date('effective_from');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tax_rate_overrides');
    }
};
