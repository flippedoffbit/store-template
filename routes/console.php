<?php

use App\Console\Commands\ExpirePayments;
use App\Console\Commands\MarkAbandonedCarts;
use App\Console\Commands\ProcessSubscriptionRenewals;
use App\Console\Commands\RebuildAnalytics;
use App\Console\Commands\ReconcilePayments;
use App\Console\Commands\ReleaseExpiredReservations;
use App\Console\Commands\SendAbandonedCartReminders;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command(ExpirePayments::class)->everyMinute();
Schedule::command(ReconcilePayments::class)->everyFiveMinutes();
Schedule::command(ReleaseExpiredReservations::class)->everyMinute();
Schedule::command(ProcessSubscriptionRenewals::class)->hourly();
Schedule::command(MarkAbandonedCarts::class)->hourly();
Schedule::command(SendAbandonedCartReminders::class)->hourly();
Schedule::command(RebuildAnalytics::class)->dailyAt('02:00');
