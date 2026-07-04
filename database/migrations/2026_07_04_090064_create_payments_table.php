<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_gateway_id')->constrained()->cascadeOnDelete();
            $table->string('gateway_code');
            $table->string('state')->default('created');
            $table->bigInteger('amount_paise');
            $table->bigInteger('fee_paise')->default(0);
            $table->string('currency')->default('INR');
            $table->string('gateway_payment_id')->nullable();
            $table->string('gateway_order_id')->nullable();
            $table->string('idempotency_key')->unique();
            $table->foreignId('payment_token_id')->nullable()->constrained('payment_tokens')->nullOnDelete();
            $table->boolean('is_partial')->default(false);
            $table->bigInteger('deposit_paise')->nullable();
            $table->unsignedInteger('attempt_number')->default(1);
            $table->timestamp('initiated_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->unsignedInteger('verify_attempts')->default(0);
            $table->timestamp('last_verified_at')->nullable();
            $table->string('failure_reason')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index('order_id');
            $table->index('state');
            $table->index(['state', 'expires_at']);
            $table->index(['state', 'last_verified_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
