<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_stats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->string('status');
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->string('gateway_code')->nullable();
            $table->bigInteger('net_total_paise');
            $table->bigInteger('tax_paise');
            $table->bigInteger('shipping_paise');
            $table->bigInteger('discount_paise');
            $table->bigInteger('refund_paise');
            $table->unsignedInteger('num_items');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_stats');
    }
};
