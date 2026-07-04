<?php

namespace App\Providers;

use App\Domain\Imports\Contracts\TextRewriter;
use App\Domain\Imports\Drivers\NullTextRewriter;
use App\Domain\Storefront\Services\CartResolver;
use Illuminate\Auth\Events\Login;
use Illuminate\Database\Events\ConnectionEstablished;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Laravel\Pennant\Feature;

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
    }
}
