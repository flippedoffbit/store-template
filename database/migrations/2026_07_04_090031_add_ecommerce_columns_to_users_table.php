<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone')->nullable()->after('email');
            $table->timestamp('phone_verified_at')->nullable()->after('phone');
            // Soft pointers only: addresses references users.id, so constraining
            // this the other way round would be circular.
            $table->unsignedBigInteger('default_billing_address_id')->nullable();
            $table->unsignedBigInteger('default_shipping_address_id')->nullable();
            $table->string('gstin')->nullable();
            $table->boolean('is_admin')->default(false);
            $table->string('avatar_path')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'phone',
                'phone_verified_at',
                'default_billing_address_id',
                'default_shipping_address_id',
                'gstin',
                'is_admin',
                'avatar_path',
            ]);
        });
    }
};
