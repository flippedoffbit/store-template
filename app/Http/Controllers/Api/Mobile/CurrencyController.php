<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Controller;
use App\Http\Resources\Mobile\CurrencyResource;
use App\Models\Currency;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Public list of active currencies (with base rates) so the client can display
 * and convert prices.
 */
class CurrencyController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $currencies = Currency::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        return CurrencyResource::collection($currencies);
    }
}
