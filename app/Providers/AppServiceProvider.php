<?php

namespace App\Providers;

use App\Domain\Imports\Contracts\TextRewriter;
use App\Domain\Imports\Drivers\NullTextRewriter;
use App\Domain\Storefront\Services\CartResolver;
use App\Domain\Wallet\Services\LoyaltyEarningService;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Review;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Events\ConnectionEstablished;
use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\ServiceProvider;
use Laravel\Pennant\Feature;
use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(TextRewriter::class, NullTextRewriter::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Feature::define('subscriptions', fn () => false);

        Event::listen(function (ConnectionEstablished $event) {
            if ($event->connection->getDriverName() !== 'sqlite') {
                return;
            }

            $event->connection->statement('PRAGMA journal_mode=WAL;');
            $event->connection->statement('PRAGMA busy_timeout=5000;');
            $event->connection->statement('PRAGMA foreign_keys=ON;');
        });

        Event::listen(function (Login $event) {
            $guestToken = request()->cookie(CartResolver::COOKIE_NAME);

            if ($guestToken) {
                app(CartResolver::class)->mergeGuestCartIntoUser($guestToken, $event->user);
            }
        });

        RateLimiter::for('webhooks', fn (Request $request) => Limit::perMinute(120)->by($request->ip()));

        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(60)->by(
            $request->attributes->get('apiCredential')?->id ?? $request->ip()
        ));

        // Mobile app API: authenticated users get a generous per-token budget;
        // guests are limited by IP. Auth endpoints (login/register/reset) get a
        // much tighter limiter to blunt credential-stuffing.
        RateLimiter::for('mobile', fn (Request $request) => Limit::perMinute(120)->by(
            $request->user()?->id ? 'user:'.$request->user()->id : 'ip:'.$request->ip()
        ));

        RateLimiter::for('mobile-auth', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));

        // Loyalty earning — entirely rule-driven and inert unless a store owner
        // has created an active LoyaltyRule for the event. Hooked via model
        // observers so no order/fulfillment code needs to know about loyalty.
        User::created(function (User $user): void {
            app(LoyaltyEarningService::class)->awardForEvent($user, 'signup');
        });

        Order::updated(function (Order $order): void {
            if ($order->wasChanged('status') && $order->status === OrderStatus::Paid) {
                app(LoyaltyEarningService::class)->awardForPaidOrder($order);
            }
        });

        Review::created(function (Review $review): void {
            if ($review->user_id !== null) {
                app(LoyaltyEarningService::class)->awardForEvent($review->user, 'review_submitted', null, $review);
            }
        });

        Event::listen(function (DiagnosingHealth $event) {
            DB::connection()->getPdo();
            Redis::connection()->ping();

            $depth = Queue::connection()->size();
            $threshold = config('health.queue_depth_threshold');

            if ($depth > $threshold) {
                throw new RuntimeException("Queue depth ({$depth}) exceeds threshold ({$threshold}).");
            }
        });
    }
}
