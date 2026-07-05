<?php

use App\Domain\Wallet\Services\WalletService;
use App\Models\LoyaltyAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('a user can read their loyalty balance', function () {
    $user = User::factory()->create();
    LoyaltyAccount::factory()->create(['user_id' => $user->id, 'points_balance' => 500, 'lifetime_points' => 500]);

    Sanctum::actingAs($user);

    $this->getJson('/api/mobile/v1/loyalty')
        ->assertOk()
        ->assertJsonPath('points_balance', 500);
});

test('redeeming points credits the wallet at the configured rate', function () {
    $user = User::factory()->create();
    LoyaltyAccount::factory()->create(['user_id' => $user->id, 'points_balance' => 500, 'lifetime_points' => 500]);

    Sanctum::actingAs($user);

    // Default rate: 10 paise/point → 300 points = 3000 paise (₹30).
    $this->postJson('/api/mobile/v1/loyalty/redeem', ['points' => 300])
        ->assertOk()
        ->assertJsonPath('points_redeemed', 300)
        ->assertJsonPath('points_balance', 200)
        ->assertJsonPath('credited.paise', 3000)
        ->assertJsonPath('wallet_balance.paise', 3000);

    expect(app(WalletService::class)->balanceFor($user)->paise())->toBe(3000);
});

test('redeeming more points than the balance is rejected', function () {
    $user = User::factory()->create();
    LoyaltyAccount::factory()->create(['user_id' => $user->id, 'points_balance' => 100]);

    Sanctum::actingAs($user);

    $this->postJson('/api/mobile/v1/loyalty/redeem', ['points' => 500])->assertStatus(422);
});

test('loyalty redemption requires authentication and positive points', function () {
    $this->postJson('/api/mobile/v1/loyalty/redeem', ['points' => 100])->assertUnauthorized();

    Sanctum::actingAs(User::factory()->create());
    $this->postJson('/api/mobile/v1/loyalty/redeem', ['points' => 0])->assertStatus(422);
});
