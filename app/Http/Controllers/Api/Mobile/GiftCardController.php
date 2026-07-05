<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Domain\Wallet\Services\GiftCardRedemptionService;
use App\Http\Controllers\Controller;
use App\Http\Resources\Mobile\GiftCardResource;
use App\Models\GiftCard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Public gift-card balance lookup, plus authenticated redemption. Redeeming
 * moves the card's balance into the user's wallet (store credit), which is
 * then spendable at checkout — so no parallel gift-card tender is introduced.
 */
class GiftCardController extends Controller
{
    public function balance(Request $request, string $code): GiftCardResource
    {
        $giftCard = GiftCard::query()->where('code', $code)->first();

        abort_if($giftCard === null, 404);

        return new GiftCardResource($giftCard);
    }

    public function redeem(Request $request, string $code, GiftCardRedemptionService $service): JsonResponse
    {
        $giftCard = GiftCard::query()->where('code', $code)->first();

        abort_if($giftCard === null, 404);

        try {
            $result = $service->redeemToWallet($giftCard, $request->user());
        } catch (\InvalidArgumentException|\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Gift card redeemed to your wallet.',
            'credited' => ['paise' => $result['credited']->paise(), 'formatted' => $result['credited']->format()],
            'wallet_balance' => ['paise' => $result['wallet_balance']->paise(), 'formatted' => $result['wallet_balance']->format()],
            'gift_card' => new GiftCardResource($result['gift_card']),
        ]);
    }
}
