<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Domain\Wallet\Services\LoyaltyRedemptionService;
use App\Http\Controllers\Controller;
use App\Http\Resources\Mobile\LoyaltyTransactionResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The authenticated user's loyalty account: read the balance/history, and
 * redeem points into wallet store credit at the configured rate. Points are
 * plain integers (not money); redemption converts them to a Money credit.
 */
class LoyaltyController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $account = $request->user()->loyaltyAccount;

        if ($account === null) {
            return response()->json([
                'points_balance' => 0,
                'lifetime_points' => 0,
                'tier' => null,
                'transactions' => ['data' => []],
            ]);
        }

        $transactions = $account->transactions()->latest('created_at')->paginate(20);

        return response()->json([
            'points_balance' => (int) $account->points_balance,
            'lifetime_points' => (int) $account->lifetime_points,
            'tier' => $account->tier,
            'transactions' => LoyaltyTransactionResource::collection($transactions)->response()->getData(true),
        ]);
    }

    public function redeem(Request $request, LoyaltyRedemptionService $service): JsonResponse
    {
        $validated = $request->validate(['points' => ['required', 'integer', 'min:1']]);

        try {
            $result = $service->redeemToWallet($request->user(), $validated['points']);
        } catch (\InvalidArgumentException|\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Points redeemed to your wallet.',
            'points_redeemed' => $result['points_redeemed'],
            'points_balance' => $result['points_balance'],
            'credited' => ['paise' => $result['credited']->paise(), 'formatted' => $result['credited']->format()],
            'wallet_balance' => ['paise' => $result['wallet_balance']->paise(), 'formatted' => $result['wallet_balance']->format()],
        ]);
    }
}
