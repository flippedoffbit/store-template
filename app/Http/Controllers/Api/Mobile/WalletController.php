<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Domain\Wallet\Services\WalletService;
use App\Http\Controllers\Controller;
use App\Http\Resources\Mobile\Concerns\FormatsMoney;
use App\Http\Resources\Mobile\WalletTransactionResource;
use App\Models\Currency;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Read-only view of the authenticated user's store-credit wallet: current
 * balance plus a paginated ledger of transactions. Money movement happens only
 * through Domain services (refunds, downgrades) — never from the API.
 */
class WalletController extends Controller
{
    use FormatsMoney;

    public function __construct(private readonly WalletService $wallet) {}

    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        $transactions = $user->wallet
            ? $user->wallet->transactions()->latest('created_at')->paginate(20)
            : null;

        return response()->json([
            'balance' => $this->money($this->wallet->balanceFor($user)),
            'currency' => Currency::query()->where('is_base', true)->value('code') ?? 'INR',
            'transactions' => $transactions
                ? WalletTransactionResource::collection($transactions)->response()->getData(true)
                : ['data' => []],
        ]);
    }
}
