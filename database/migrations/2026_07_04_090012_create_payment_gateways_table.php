<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_gateways', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('driver');
            $table->string('display_name');
            $table->boolean('is_enabled')->default(true);
            $table->string('mode')->default('sandbox');
            $table->json('credentials')->nullable();
            $table->json('config')->nullable();
            $table->boolean('supports_webhooks')->default(false);
            $table->boolean('supports_polling')->default(false);
            $table->json('fee_rules')->nullable();
            $table->integer('sort_order')->default(0);
            $table->string('logo_path')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_gateways');
    }
};
