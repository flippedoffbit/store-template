<?php

use App\Domain\Wallet\Exceptions\InsufficientWalletBalanceException;
use App\Domain\Wallet\Services\WalletService;
use App\Enums\WalletTransactionType;
use App\Models\Order;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('crediting a user without a wallet creates one and records the transaction', function () {
    $user = User::factory()->create();

    $transaction = app(WalletService::class)->credit($user, Money::ofRupees('100'), 'refund');

    $wallet = Wallet::query()->where('user_id', $user->id)->firstOrFail();

    expect($wallet->balance_paise->paise())->toBe(10000)
        ->and($transaction->type)->toBe(WalletTransactionType::Credit)
        ->and($transaction->amount_paise->paise())->toBe(10000)
        ->and($transaction->balance_after_paise->paise())->toBe(10000)
        ->and($transaction->source)->toBe('refund')
        ->and($transaction->wallet_id)->toBe($wallet->id);
});

test('successive credits accumulate the balance and snapshot the running total', function () {
    $user = User::factory()->create();
    Wallet::factory()->create(['user_id' => $user->id, 'balance_paise' => 5000]);

    $service = app(WalletService::class);
    $service->credit($user, Money::ofRupees('25'), 'promo');
    $second = $service->credit($user, Money::ofRupees('10'), 'promo');

    expect($second->balance_after_paise->paise())->toBe(8500)
        ->and(Wallet::query()->where('user_id', $user->id)->first()->balance_paise->paise())->toBe(8500);
});

test('a credit can be attributed to a polymorphic reference', function () {
    $user = User::factory()->create();
    $order = Order::factory()->create();

    $transaction = app(WalletService::class)->credit(
        $user,
        Money::ofRupees('50'),
        'store_credit',
        $order,
        'goodwill gesture',
    );

    expect($transaction->reference_type)->toBe($order->getMorphClass())
        ->and((string) $transaction->reference_id)->toBe((string) $order->getKey())
        ->and($transaction->note)->toBe('goodwill gesture')
        ->and($transaction->reference->is($order))->toBeTrue();
});

test('debiting spends store credit and snapshots the running balance', function () {
    $user = User::factory()->create();
    Wallet::factory()->create(['user_id' => $user->id, 'balance_paise' => 10000]);

    $transaction = app(WalletService::class)->debit($user, Money::ofRupees('30'), 'order_payment');

    expect($transaction->type)->toBe(WalletTransactionType::Debit)
        ->and($transaction->amount_paise->paise())->toBe(3000)
        ->and($transaction->balance_after_paise->paise())->toBe(7000)
        ->and(Wallet::query()->where('user_id', $user->id)->first()->balance_paise->paise())->toBe(7000);
});

test('debiting more than the balance throws and leaves the wallet untouched', function () {
    $user = User::factory()->create();
    Wallet::factory()->create(['user_id' => $user->id, 'balance_paise' => 5000]);

    expect(fn () => app(WalletService::class)->debit($user, Money::ofRupees('80'), 'order_payment'))
        ->toThrow(InsufficientWalletBalanceException::class);

    expect(Wallet::query()->where('user_id', $user->id)->first()->balance_paise->paise())->toBe(5000)
        ->and(WalletTransaction::query()->where('type', 'debit')->count())->toBe(0);
});

test('debiting and crediting reject non-positive amounts', function () {
    $user = User::factory()->create();
    $service = app(WalletService::class);

    expect(fn () => $service->debit($user, Money::zero(), 'x'))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $service->credit($user, Money::ofRupees('-5'), 'x'))->toThrow(InvalidArgumentException::class);
});

test('balanceFor returns the current balance, or zero when there is no wallet', function () {
    $withWallet = User::factory()->create();
    Wallet::factory()->create(['user_id' => $withWallet->id, 'balance_paise' => 4200]);
    $withoutWallet = User::factory()->create();

    $service = app(WalletService::class);

    expect($service->balanceFor($withWallet)->paise())->toBe(4200)
        ->and($service->balanceFor($withoutWallet)->paise())->toBe(0);
});
