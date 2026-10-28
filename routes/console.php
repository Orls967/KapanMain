<?php

use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(function () {
    $service = app(BookingService::class);

    Booking::where('status', 'menunggu_pembayaran')
        ->where('expires_at', '<', now())
        ->eachById(fn (Booking $booking) => $service->release($booking, 'kedaluwarsa'));
})->everyMinute()->name('expire-bookings')->withoutOverlapping();