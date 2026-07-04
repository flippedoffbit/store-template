<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('number')->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('status')->default('pending');
            $table->string('currency')->default('INR');
            $table->bigInteger('items_subtotal_paise')->default(0);
            $table->bigInteger('discount_total_paise')->default(0);
            $table->bigInteger('shipping_total_paise')->default(0);
            $table->bigInteger('tax_total_paise')->default(0);
            $table->bigInteger('fee_total_paise')->default(0);
            $table->bigInteger('grand_total_paise')->default(0);
            $table->bigInteger('paid_total_paise')->default(0);
            $table->bigInteger('refunded_total_paise')->default(0);
            $table->foreignId('coupon_id')->nullable()->constrained('coupons')->nullOnDelete();
            $table->string('coupon_code')->nullable();
            $table->string('shipping_method')->nullable();
            $table->string('created_via')->default('storefront');
            $table->boolean('is_editable')->default(true);
            $table->text('customer_note')->nullable();
            $table->string('gift_message')->nullable();
            $table->foreignId('parent_order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->timestamp('placed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('notes')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
