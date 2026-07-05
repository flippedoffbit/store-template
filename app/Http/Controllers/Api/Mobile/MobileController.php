<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Domain\Storefront\Services\CartResolver;
use App\Http\Controllers\Controller;
use App\Models\Cart;
use Illuminate\Http\Request;

/**
 * Base for every mobile-API controller. Centralises stateless cart
 * resolution: authenticated requests resolve the user's cart, guests resolve
 * (or lazily create) a cart keyed by the `X-Cart-Token` header. The resolved
 * cart's `session_token` is what the client must echo back on later requests.
 */
abstract class MobileController extends Controller
{
    public const CART_TOKEN_HEADER = 'X-Cart-Token';

    protected function resolveCart(Request $request): Cart
    {
        return app(CartResolver::class)->resolveForApi(
            $request->user(),
            $request->header(self::CART_TOKEN_HEADER),
        );
    }
}
