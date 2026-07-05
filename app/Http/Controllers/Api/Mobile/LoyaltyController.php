<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Controller;
use App\Http\Resources\Mobile\LoyaltyTransactionResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Read-only view of the authenticated user's loyalty account. Points are plain
 * integers (not money). No earn/redeem logic is wired in the codebase, so this
 * controller only reads. Users without an account yet see zeros.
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
}
