<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('billing_interval');
            $table->unsignedInteger('interval_count')->default(1);
            $table->bigInteger('price_paise');
            $table->bigInteger('signup_fee_paise')->default(0);
            $table->unsignedInteger('trial_days')->default(0);
            $table->unsignedInteger('max_cycles')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_plans');
    }
};
