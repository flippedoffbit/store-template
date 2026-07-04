<?php

namespace App\Http\Controllers;

use App\Domain\Storefront\Services\CartResolver;
use App\Enums\CartStatus;
use App\Models\AbandonedCart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

class RecoverAbandonedCartController extends Controller
{
    public function __construct(private readonly CartResolver $cartResolver) {}

    public function __invoke(Request $request, AbandonedCart $abandonedCart)
    {
        abort_unless($request->hasValidSignature(), 403);

        if ($abandonedCart->recovered_at !== null) {
            return redirect()->route('cart');
        }

        $cart = $abandonedCart->cart;

        // CartResolver only ever returns Active carts, so this is always a
        // different (possibly brand new, possibly empty) cart from the one
        // being recovered — merge anything in it before retiring it, so we
        // never end up with two Active carts for the same shopper.
        $current = $this->cartResolver->resolve($request);
        $this->cartResolver->mergeItems($current, $cart);
        $current->update(['status' => CartStatus::Merged]);

        $cart->update(['status' => CartStatus::Active]);

        if ($cart->session_token) {
            Cookie::queue(CartResolver::COOKIE_NAME, $cart->session_token, 60 * 24 * 365);
        }

        return redirect()->route('cart');
    }
}
