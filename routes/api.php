<?php

use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Developer API (v1, read-only)
|--------------------------------------------------------------------------
|
| Authenticated via a bearer "{key_id}.{secret}" token verified against
| api_credentials (see App\Http\Middleware\AuthenticateApiCredential).
*/

Route::prefix('v1')->middleware(['api.credential', 'throttle:api'])->group(function () {
    Route::get('/products', [ProductController::class, 'index']);
    Route::get('/products/{product:slug}', [ProductController::class, 'show']);
    Route::get('/orders', [OrderController::class, 'index']);
    Route::get('/orders/{order:ulid}', [OrderController::class, 'show']);
});
