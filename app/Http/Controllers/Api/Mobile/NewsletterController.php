<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Enums\NewsletterStatus;
use App\Http\Controllers\Controller;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Public newsletter signup, mirroring the storefront Home component. Idempotent
 * via firstOrCreate — re-subscribing the same email is a no-op success.
 */
class NewsletterController extends Controller
{
    public function subscribe(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $subscriber = NewsletterSubscriber::firstOrCreate(
            ['email' => $validated['email']],
            [
                'status' => NewsletterStatus::Subscribed,
                'source' => 'mobile',
                'confirmed_at' => now(),
                'user_id' => $request->user()?->id,
            ],
        );

        return response()->json(
            ['message' => 'Thanks for subscribing.'],
            $subscriber->wasRecentlyCreated ? 201 : 200,
        );
    }
}
