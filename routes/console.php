<?php

use App\Services\BookingExpiryService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(fn () => app(BookingExpiryService::class)->releaseOverdue())
    ->everyMinute()
    ->name('expire-bookings')
    ->withoutOverlapping(10);
