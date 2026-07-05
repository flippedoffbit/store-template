<?php

use App\Domain\Wallet\Services\WalletService;
use App\Enums\GiftCardStatus;
use App\Models\GiftCard;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('a gift card balance is publicly checkable by code', function () {
    $card = GiftCard::factory()->create(['code' => 'GIFT-100', 'balance_paise' => 50000, 'status' => GiftCardStatus::Active]);

    $this->getJson('/api/mobile/v1/gift-cards/'.$card->code.'/balance')
        ->assertOk()
        ->assertJsonPath('data.balance.paise', 50000);
});

test('redeeming a gift card moves its balance into the wallet as store credit', function () {
    $user = User::factory()->create();
    $card = GiftCard::factory()->create(['code' => 'GIFT-500', 'balance_paise' => 50000, 'status' => GiftCardStatus::Active]);

    Sanctum::actingAs($user);

    $this->postJson('/api/mobile/v1/gift-cards/'.$card->code.'/redeem')
        ->assertOk()
        ->assertJsonPath('credited.paise', 50000)
        ->assertJsonPath('wallet_balance.paise', 50000);

    $card->refresh();
    expect($card->status)->toBe(GiftCardStatus::Redeemed);
    expect($card->balance_paise->paise())->toBe(0);

    // The credit is real store credit the user can now spend.
    expect(app(WalletService::class)->balanceFor($user)->paise())->toBe(50000);
});

test('a redeemed gift card cannot be redeemed again', function () {
    $user = User::factory()->create();
    $card = GiftCard::factory()->create(['code' => 'GIFT-ONCE', 'balance_paise' => 10000, 'status' => GiftCardStatus::Active]);

    Sanctum::actingAs($user);
    $this->postJson('/api/mobile/v1/gift-cards/'.$card->code.'/redeem')->assertOk();
    $this->postJson('/api/mobile/v1/gift-cards/'.$card->code.'/redeem')->assertStatus(422);
});

test('gift card redemption requires authentication', function () {
    $card = GiftCard::factory()->create(['code' => 'GIFT-AUTH', 'status' => GiftCardStatus::Active]);

    $this->postJson('/api/mobile/v1/gift-cards/'.$card->code.'/redeem')->assertUnauthorized();
});
