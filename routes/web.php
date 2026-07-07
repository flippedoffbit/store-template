<?php

use App\Http\Controllers\DownloadController;
use App\Http\Controllers\NewsletterUnsubscribeController;
use App\Http\Controllers\OrderInvoiceController;
use App\Http\Controllers\RecoverAbandonedCartController;
use App\Http\Controllers\RobotsController;
use App\Http\Controllers\SitemapController;
use App\Livewire\Storefront\Account\Addresses;
use App\Livewire\Storefront\Account\OrderHistory;
use App\Livewire\Storefront\Account\OrderShow as AccountOrderShow;
use App\Livewire\Storefront\Account\Overview as AccountOverview;
use App\Livewire\Storefront\Account\Profile;
use App\Livewire\Storefront\Account\Referrals;
use App\Livewire\Storefront\Account\WishlistPage;
use App\Livewire\Storefront\Auth\ForgotPassword;
use App\Livewire\Storefront\Auth\Login;
use App\Livewire\Storefront\Auth\Logout;
use App\Livewire\Storefront\Auth\Register;
use App\Livewire\Storefront\Auth\ResetPassword;
use App\Livewire\Storefront\BlogIndex;
use App\Livewire\Storefront\BlogShow;
use App\Livewire\Storefront\CartPage;
use App\Livewire\Storefront\CategoryShow;
use App\Livewire\Storefront\Checkout;
use App\Livewire\Storefront\Faqs;
use App\Livewire\Storefront\Home;
use App\Livewire\Storefront\OrderConfirmation;
use App\Livewire\Storefront\PageShow;
use App\Livewire\Storefront\ProductShow;
use App\Livewire\Storefront\SearchResults;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Storefront routes
|--------------------------------------------------------------------------
|
| Every page below is a full-page Livewire 3 component (Route points
| directly at the component class, no separate controller) — see
| THEME_GUIDE.md for the view-resolution/layout contract each one follows.
| Route-model-binding uses an explicit column (`{category:slug}` etc.)
| rather than relying on a model's default route key.
*/

Route::get('/', Home::class)->name('home');
Route::get('/search', SearchResults::class)->name('search');
Route::get('/c/{category:slug}', CategoryShow::class)->name('category.show');
Route::get('/p/{product:slug}', ProductShow::class)->name('product.show');
Route::get('/pages/{page:slug}', PageShow::class)->name('pages.show');
Route::get('/faqs', Faqs::class)->name('faqs');
Route::get('/blog', BlogIndex::class)->name('blog.index');
Route::get('/blog/{post:slug}', BlogShow::class)->name('blog.show');

Route::get('/cart', CartPage::class)->name('cart');
Route::get('/cart/recover/{abandonedCart}', RecoverAbandonedCartController::class)->name('cart.recover');
Route::get('/checkout', Checkout::class)->name('checkout');
Route::get('/orders/{order:ulid}/confirmation', OrderConfirmation::class)->name('orders.confirmation');

Route::middleware('guest')->group(function () {
    Route::get('/login', Login::class)->name('login');
    Route::get('/register', Register::class)->name('register');
    Route::get('/forgot-password', ForgotPassword::class)->name('password.request');
    Route::get('/reset-password/{token}', ResetPassword::class)->name('password.reset');
});

Route::middleware('auth')->prefix('account')->name('account.')->group(function () {
    Route::get('/', AccountOverview::class)->name('overview');
    Route::get('/orders', OrderHistory::class)->name('orders');
    Route::get('/orders/{order:ulid}', AccountOrderShow::class)->name('orders.show');
    Route::get('/orders/{order:ulid}/invoice', OrderInvoiceController::class)->name('orders.invoice');
    Route::get('/profile', Profile::class)->name('profile');
    Route::get('/addresses', Addresses::class)->name('addresses');
    Route::get('/wishlist', WishlistPage::class)->name('wishlist');
    Route::get('/referrals', Referrals::class)->name('referrals');
    Route::post('/logout', Logout::class)->name('logout');
});

Route::get('/downloads/{accessToken}', DownloadController::class)->name('downloads.show');

Route::get('/newsletter/unsubscribe/{subscriber}', NewsletterUnsubscribeController::class)->name('newsletter.unsubscribe');

Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('/robots.txt', RobotsController::class)->name('robots');
