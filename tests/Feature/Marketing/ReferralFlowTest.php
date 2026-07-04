<?php

use App\Domain\Marketing\Services\ReferralService;
use App\Domain\Orders\Services\OrderFulfillmentService;
use App\Enums\ReferralStatus;
use App\Livewire\Storefront\Auth\Register;
use App\Mail\ReferralInviteMail;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Referral;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('inviting a friend creates a pending referral and sends the invite mail', function () {
    Mail::fake();

    $referrer = User::factory()->create();

    $referral = app(ReferralService::class)->invite($referrer, 'friend@example.com');

    expect($referral->status)->toBe(ReferralStatus::Pending)
        ->and($referral->referred_email)->toBe('friend@example.com');

    Mail::assertSent(ReferralInviteMail::class, fn ($mail) => $mail->referral->is($referral));
});

test('registering with a referral code links the new user to the referral', function () {
    $referrer = User::factory()->create();
    $referral = app(ReferralService::class)->invite($referrer, 'friend@example.com');

    Livewire::test(Register::class)
        ->set('ref', $referral->code)
        ->set('name', 'New Friend')
        ->set('email', 'friend@example.com')
        ->set('password', 'password123')
        ->set('password_confirmation', 'password123')
        ->call('submit');

    $newUser = User::where('email', 'friend@example.com')->firstOrFail();

    expect($referral->fresh()->referred_user_id)->toBe($newUser->id)
        ->and($referral->fresh()->status)->toBe(ReferralStatus::Pending);
});

test('the referrer is rewarded when the referred user pays their first order', function () {
    $referrer = User::factory()->create();
    $referredUser = User::factory()->create();
    $referral = Referral::factory()->create([
        'referrer_user_id' => $referrer->id,
        'referred_user_id' => $referredUser->id,
        'status' => ReferralStatus::Pending,
    ]);

    $order = Order::factory()->create(['user_id' => $referredUser->id, 'status' => 'awaiting_payment', 'paid_total_paise' => 0]);
    $payment = Payment::factory()->create(['order_id' => $order->id, 'amount_paise' => 100000]);

    app(OrderFulfillmentService::class)->handlePaymentPaid($payment);

    expect($referral->fresh()->status)->toBe(ReferralStatus::Rewarded)
        ->and($referral->fresh()->order_id)->toBe($order->id);

    $wallet = Wallet::where('user_id', $referrer->id)->first();
    expect($wallet)->not->toBeNull()
        ->and($wallet->balance_paise->paise())->toBe(10000)
        ->and(WalletTransaction::where('wallet_id', $wallet->id)->where('source', 'referral_reward')->exists())->toBeTrue();
});

test('a referrer is not rewarded twice for the same referred user', function () {
    $referrer = User::factory()->create();
    $referredUser = User::factory()->create();
    Referral::factory()->create([
        'referrer_user_id' => $referrer->id,
        'referred_user_id' => $referredUser->id,
        'status' => ReferralStatus::Pending,
    ]);

    $firstOrder = Order::factory()->create(['user_id' => $referredUser->id, 'status' => 'paid', 'paid_total_paise' => 100000]);
    $secondOrder = Order::factory()->create(['user_id' => $referredUser->id, 'status' => 'awaiting_payment', 'paid_total_paise' => 0]);
    $payment = Payment::factory()->create(['order_id' => $secondOrder->id, 'amount_paise' => 50000]);

    app(OrderFulfillmentService::class)->handlePaymentPaid($payment);

    expect(Wallet::where('user_id', $referrer->id)->exists())->toBeFalse();
});
