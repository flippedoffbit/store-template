<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_callbacks', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('payment_gateway_id')->constrained()->cascadeOnDelete();
            $table->string('gateway_code');
            $table->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();
            $table->string('direction');
            $table->json('headers');
            $table->longText('body');
            $table->string('signature')->nullable();
            $table->boolean('signature_valid')->nullable();
            $table->string('ip')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->string('process_status')->default('pending');
            $table->string('dedupe_hash')->unique();
            $table->text('error')->nullable();
            $table->foreignId('replay_of_id')->nullable()->constrained('payment_callbacks')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_callbacks');
    }
};
