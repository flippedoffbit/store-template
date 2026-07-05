<?php

use App\Http\Controllers\Api\Mobile\AddressController;
use App\Http\Controllers\Api\Mobile\AuthController;
use App\Http\Controllers\Api\Mobile\BrandController;
use App\Http\Controllers\Api\Mobile\CartController;
use App\Http\Controllers\Api\Mobile\CategoryController;
use App\Http\Controllers\Api\Mobile\CheckoutController;
use App\Http\Controllers\Api\Mobile\ContentController;
use App\Http\Controllers\Api\Mobile\CurrencyController;
use App\Http\Controllers\Api\Mobile\DownloadController;
use App\Http\Controllers\Api\Mobile\GiftCardController;
use App\Http\Controllers\Api\Mobile\LoyaltyController;
use App\Http\Controllers\Api\Mobile\NewsletterController;
use App\Http\Controllers\Api\Mobile\OrderController;
use App\Http\Controllers\Api\Mobile\OverviewController;
use App\Http\Controllers\Api\Mobile\ProductController;
use App\Http\Controllers\Api\Mobile\ProfileController;
use App\Http\Controllers\Api\Mobile\QuestionController;
use App\Http\Controllers\Api\Mobile\ReferralController;
use App\Http\Controllers\Api\Mobile\ReviewController;
use App\Http\Controllers\Api\Mobile\SearchController;
use App\Http\Controllers\Api\Mobile\StockNotificationController;
use App\Http\Controllers\Api\Mobile\SubscriptionController;
use App\Http\Controllers\Api\Mobile\WalletController;
use App\Http\Controllers\Api\Mobile\WishlistController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Mobile app API (v1) — mounted at /api/mobile/v1 (see routes/api.php)
|--------------------------------------------------------------------------
|
| Parity with the Livewire storefront for a native mobile client. Public
| endpoints (catalog, cart, guest checkout) are open + throttled; account
| endpoints sit behind auth:sanctum. Every write reuses the same Domain
| service the web uses. Guest carts are keyed by the X-Cart-Token header.
*/

/*
| Auth ---------------------------------------------------------------------
*/
Route::middleware('throttle:mobile-auth')->group(function () {
    Route::post('/auth/register', [AuthController::class, 'register'])->name('auth.register');
    Route::post('/auth/login', [AuthController::class, 'login'])->name('auth.login');
    Route::post('/auth/forgot-password', [AuthController::class, 'forgotPassword'])->name('auth.forgot');
    Route::post('/auth/reset-password', [AuthController::class, 'resetPassword'])->name('auth.reset');
});

Route::middleware(['auth:sanctum', 'throttle:mobile'])->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
    Route::get('/auth/me', [AuthController::class, 'me'])->name('auth.me');
});

/*
| Catalog (public reads) ---------------------------------------------------
*/
Route::middleware('throttle:mobile')->group(function () {
    // Products — literal paths declared before the {slug} wildcard.
    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    Route::get('/recently-viewed', [ProductController::class, 'recentlyViewed'])->name('products.recently-viewed');
    Route::get('/products/{product:slug}', [ProductController::class, 'show'])->name('products.show');
    Route::get('/products/{product:slug}/reviews', [ReviewController::class, 'index'])->name('products.reviews.index');
    Route::get('/products/{product:slug}/questions', [QuestionController::class, 'index'])->name('products.questions.index');

    // Categories
    Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::get('/categories/{category:slug}', [CategoryController::class, 'show'])->name('categories.show');

    // Search
    Route::get('/search/suggest', [SearchController::class, 'suggest'])->name('search.suggest');
    Route::get('/search', [SearchController::class, 'index'])->name('search.index');

    // Brands
    Route::get('/brands', [BrandController::class, 'index'])->name('brands.index');
    Route::get('/brands/{brand:slug}', [BrandController::class, 'show'])->name('brands.show');

    // CMS content
    Route::get('/pages/{page:slug}', [ContentController::class, 'page'])->name('pages.show');
    Route::get('/menus', [ContentController::class, 'menus'])->name('menus.index');
    Route::get('/menus/{location}', [ContentController::class, 'menuByLocation'])->name('menus.location');
    Route::get('/faqs', [ContentController::class, 'faqs'])->name('faqs.index');
    Route::get('/testimonials', [ContentController::class, 'testimonials'])->name('testimonials.index');
    Route::get('/home', [ContentController::class, 'home'])->name('home');

    // Stock notifications (public write — mirrors ProductVariantPicker::subscribeToStock)
    Route::post('/stock-notifications', [StockNotificationController::class, 'store'])->name('stock-notifications.store');
});

/*
| Catalog writes (auth required) -------------------------------------------
*/
Route::middleware(['auth:sanctum', 'throttle:mobile'])->group(function () {
    Route::post('/products/{product:slug}/reviews', [ReviewController::class, 'store'])->name('products.reviews.store');
    Route::post('/products/{product:slug}/questions', [QuestionController::class, 'store'])->name('products.questions.store');
});

/*
| Cart + Checkout (public; guest shopping & checkout supported, auth optional)
| POST /checkout keeps its own per-user/IP rate limit inside the controller.
*/
Route::middleware('throttle:mobile')->group(function () {
    // Cart
    Route::get('/cart', [CartController::class, 'show'])->name('cart.show');
    Route::post('/cart/items', [CartController::class, 'addItem'])->name('cart.items.add');
    Route::patch('/cart/items/{item}', [CartController::class, 'updateItem'])->name('cart.items.update');
    Route::delete('/cart/items/{item}', [CartController::class, 'removeItem'])->name('cart.items.remove');
    Route::post('/cart/coupon', [CartController::class, 'applyCoupon'])->name('cart.coupon.apply');
    Route::delete('/cart/coupon', [CartController::class, 'removeCoupon'])->name('cart.coupon.remove');
    Route::post('/cart/quote', [CartController::class, 'quote'])->name('cart.quote');

    // Checkout
    Route::get('/checkout/payment-gateways', [CheckoutController::class, 'paymentGateways'])->name('checkout.gateways');
    Route::get('/checkout/shipping-options', [CheckoutController::class, 'shippingOptions'])->name('checkout.shipping-options');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');

    // Order status polling by unguessable ULID (guest-safe)
    Route::get('/orders/{order:ulid}/status', [CheckoutController::class, 'status'])->name('orders.status');
});

/*
| Value-adds — public reads ------------------------------------------------
*/
Route::middleware('throttle:mobile')->group(function () {
    Route::get('/gift-cards/{code}/balance', [GiftCardController::class, 'balance'])->name('gift-cards.balance');
    Route::post('/newsletter/subscribe', [NewsletterController::class, 'subscribe'])->name('newsletter.subscribe');
    Route::get('/currencies', [CurrencyController::class, 'index'])->name('currencies.index');
});

/*
| Account + value-adds (auth required) -------------------------------------
*/
Route::middleware(['auth:sanctum', 'throttle:mobile'])->group(function () {
    // Profile
    Route::get('/account/profile', [ProfileController::class, 'show'])->name('account.profile.show');
    Route::patch('/account/profile', [ProfileController::class, 'update'])->name('account.profile.update');
    Route::patch('/account/password', [ProfileController::class, 'updatePassword'])->name('account.password.update');

    // Overview
    Route::get('/account/overview', [OverviewController::class, 'index'])->name('account.overview');

    // Addresses
    Route::get('/account/addresses', [AddressController::class, 'index'])->name('account.addresses.index');
    Route::post('/account/addresses', [AddressController::class, 'store'])->name('account.addresses.store');
    Route::get('/account/addresses/{address}', [AddressController::class, 'show'])->name('account.addresses.show');
    Route::patch('/account/addresses/{address}', [AddressController::class, 'update'])->name('account.addresses.update');
    Route::delete('/account/addresses/{address}', [AddressController::class, 'destroy'])->name('account.addresses.destroy');
    Route::post('/account/addresses/{address}/default-billing', [AddressController::class, 'makeDefaultBilling'])->name('account.addresses.default-billing');
    Route::post('/account/addresses/{address}/default-shipping', [AddressController::class, 'makeDefaultShipping'])->name('account.addresses.default-shipping');

    // Orders
    Route::get('/account/orders', [OrderController::class, 'index'])->name('account.orders.index');
    Route::get('/account/orders/{order:ulid}', [OrderController::class, 'show'])->name('account.orders.show');
    Route::get('/account/orders/{order:ulid}/invoice', [OrderController::class, 'invoice'])->name('account.orders.invoice');

    // Referrals
    Route::get('/account/referrals', [ReferralController::class, 'index'])->name('account.referrals.index');
    Route::post('/account/referrals/invite', [ReferralController::class, 'invite'])->name('account.referrals.invite');

    // Wishlist
    Route::get('/account/wishlist', [WishlistController::class, 'index'])->name('account.wishlist.index');
    Route::post('/account/wishlist/items', [WishlistController::class, 'store'])->name('account.wishlist.items.store');
    Route::delete('/account/wishlist/items/{item}', [WishlistController::class, 'destroy'])->name('account.wishlist.items.destroy');

    // Gift card redemption → wallet store credit
    Route::post('/gift-cards/{code}/redeem', [GiftCardController::class, 'redeem'])->name('gift-cards.redeem');

    // Wallet / loyalty / downloads
    Route::get('/wallet', [WalletController::class, 'show'])->name('wallet.show');
    Route::get('/loyalty', [LoyaltyController::class, 'show'])->name('loyalty.show');
    Route::post('/loyalty/redeem', [LoyaltyController::class, 'redeem'])->name('loyalty.redeem');
    Route::get('/downloads', [DownloadController::class, 'index'])->name('downloads.index');

    // Subscriptions
    Route::get('/subscriptions', [SubscriptionController::class, 'index'])->name('subscriptions.index');
    Route::get('/subscriptions/{subscription:ulid}', [SubscriptionController::class, 'show'])->name('subscriptions.show');
    Route::post('/subscriptions/{subscription:ulid}/pause', [SubscriptionController::class, 'pause'])->name('subscriptions.pause');
    Route::post('/subscriptions/{subscription:ulid}/resume', [SubscriptionController::class, 'resume'])->name('subscriptions.resume');
    Route::post('/subscriptions/{subscription:ulid}/cancel', [SubscriptionController::class, 'cancel'])->name('subscriptions.cancel');
});
