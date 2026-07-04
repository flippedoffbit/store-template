<?php

use App\Mail\AbandonedCartReminderMail;
use App\Models\AbandonedCart;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

function abandonedCartWithItem(array $overrides = []): AbandonedCart
{
    $variant = ProductVariant::factory()->create();
    $cart = Cart::factory()->create();
    CartItem::factory()->create(['cart_id' => $cart->id, 'product_variant_id' => $variant->id]);

    return AbandonedCart::factory()->create(array_merge(['cart_id' => $cart->id], $overrides));
}

test('a first reminder due an hour after abandonment is sent', function () {
    Mail::fake();

    $abandonedCart = abandonedCartWithItem(['reminders_sent' => 0, 'created_at' => now()->subHours(2)]);

    $this->artisan('carts:send-abandoned-reminders')->assertSuccessful();

    Mail::assertSent(AbandonedCartReminderMail::class);
    expect($abandonedCart->fresh()->reminders_sent)->toBe(1);
});

test('a reminder not yet due is skipped', function () {
    Mail::fake();

    abandonedCartWithItem(['reminders_sent' => 0, 'created_at' => now()->subMinutes(30)]);

    $this->artisan('carts:send-abandoned-reminders')->assertSuccessful();

    Mail::assertNothingSent();
});

test('a recovered cart is never reminded', function () {
    Mail::fake();

    abandonedCartWithItem(['reminders_sent' => 0, 'created_at' => now()->subHours(2), 'recovered_at' => now()]);

    $this->artisan('carts:send-abandoned-reminders')->assertSuccessful();

    Mail::assertNothingSent();
});

test('a cart at the max reminder count is never reminded again', function () {
    Mail::fake();

    abandonedCartWithItem(['reminders_sent' => 3, 'last_reminder_at' => now()->subDays(10)]);

    $this->artisan('carts:send-abandoned-reminders')->assertSuccessful();

    Mail::assertNothingSent();
});
