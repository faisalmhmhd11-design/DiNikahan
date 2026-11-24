<?php

use App\Services\ExpirePendingBookings;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('bookings:expire', function (ExpirePendingBookings $expiry): void {
    $expiredCount = $expiry->handle();
    $this->info("{$expiredCount} booking kedaluwarsa diproses.");
})->purpose('Expire bookings whose DP deadline has passed');

Schedule::command('bookings:expire')->everyMinute();
