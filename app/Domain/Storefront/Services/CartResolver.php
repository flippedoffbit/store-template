<?php

namespace App\Domain\Storefront\Services;

use App\Enums\CartStatus;
use App\Models\Cart;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

/**
 * Finds-or-creates the "current" cart for a request: the authenticated
 * user's active cart, or a guest cart keyed by a long-lived cookie (not the
 * session ID, so it survives session-driver changes/expiry). See
 * THEME_GUIDE.md for the full cart/session contract.
 */
class CartResolver
{
    public const COOKIE_NAME = 'store_cart_token';

    private const COOKIE_MINUTES = 60 * 24 * 365;

    public function resolve(?Request $request = null): Cart
    {
        $request ??= request();

        if (Auth::check()) {
            return $this->resolveForUser(Auth::user());
        }

        return $this->resolveForGuest($request);
    }

    /**
     * Stateless resolution for the mobile REST API. There is no cookie jar:
     * an authenticated user resolves to their account cart; a guest resolves
     * to the active cart whose `session_token` equals the client-held token
     * (echoed back to the client so it can persist it), creating one when
     * absent. Mirrors resolve() without touching the cookie queue.
     */
    public function resolveForApi(?User $user, ?string $guestToken): Cart
    {
        if ($user !== null) {
            return $this->resolveForUser($user);
        }

        if ($guestToken) {
            $cart = Cart::query()
                ->where('session_token', $guestToken)
                ->where('status', CartStatus::Active)
                ->first();

            if ($cart) {
                return $cart;
            }
        }

        return Cart::create([
            'session_token' => (string) Str::uuid(),
            'status' => CartStatus::Active,
            'currency' => 'INR',
        ]);
    }

    private function resolveForUser(User $user): Cart
    {
        return Cart::query()->firstOrCreate(
            ['user_id' => $user->id, 'status' => CartStatus::Active],
            ['currency' => 'INR'],
        );
    }

    private function resolveForGuest(Request $request): Cart
    {
        $token = $request->cookie(self::COOKIE_NAME);

        if ($token) {
            $cart = Cart::query()->where('session_token', $token)->where('status', CartStatus::Active)->first();

            if ($cart) {
                return $cart;
            }
        }

        $token ??= (string) Str::uuid();
        Cookie::queue(self::COOKIE_NAME, $token, self::COOKIE_MINUTES);

        return Cart::create(['session_token' => $token, 'status' => CartStatus::Active, 'currency' => 'INR']);
    }

    /**
     * Called from the Login event listener (AppServiceProvider::boot()):
     * folds a just-authenticated user's guest cart into their account cart,
     * summing quantities for duplicate variants.
     */
    public function mergeGuestCartIntoUser(string $guestToken, User $user): void
    {
        $guestCart = Cart::query()
            ->where('session_token', $guestToken)
            ->where('status', CartStatus::Active)
            ->first();

        if ($guestCart === null || $guestCart->items->isEmpty()) {
            return;
        }

        $userCart = $this->resolveForUser($user);

        $this->mergeItems($guestCart, $userCart);

        $guestCart->update(['status' => CartStatus::Merged]);
    }

    /**
     * Sums quantities into $into for every line item in $from (duplicate
     * variants combine rather than duplicate). Shared by the login-merge
     * flow above and abandoned-cart recovery.
     */
    public function mergeItems(Cart $from, Cart $into): void
    {
        foreach ($from->items as $item) {
            $existing = $into->items()->where('product_variant_id', $item->product_variant_id)->first();

            if ($existing) {
                $existing->update(['quantity' => $existing->quantity + $item->quantity]);
            } else {
                $into->items()->create([
                    'product_variant_id' => $item->product_variant_id,
                    'quantity' => $item->quantity,
                    'unit_price_paise' => $item->unit_price_paise,
                    'added_at' => now(),
                ]);
            }
        }
    }
}
