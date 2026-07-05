<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Controller;
use App\Http\Resources\Mobile\GiftCardResource;
use App\Models\GiftCard;
use Illuminate\Http\Request;

/**
 * Public gift-card balance lookup by code. Read-only — redemption is not
 * implemented anywhere in the codebase, so this never moves money.
 */
class GiftCardController extends Controller
{
    public function balance(Request $request, string $code): GiftCardResource
    {
        $giftCard = GiftCard::query()->where('code', $code)->first();

        abort_if($giftCard === null, 404);

        return new GiftCardResource($giftCard);
    }
}
