<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Domain\Marketing\Services\ReferralService;
use App\Http\Controllers\Controller;
use App\Http\Resources\Mobile\ReferralResource;
use App\Models\Referral;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Token-based mirror of the Livewire Account\Referrals component. Invites reuse
 * the same ReferralService the web uses.
 */
class ReferralController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $referrals = Referral::query()
            ->where('referrer_user_id', $request->user()->id)
            ->latest()
            ->get();

        return ReferralResource::collection($referrals);
    }

    public function invite(Request $request, ReferralService $service): JsonResponse
    {
        $validated = $request->validate([
            'friend_email' => ['required', 'email'],
        ]);

        $referral = $service->invite($request->user(), $validated['friend_email']);

        return (new ReferralResource($referral))->response()->setStatusCode(201);
    }
}
