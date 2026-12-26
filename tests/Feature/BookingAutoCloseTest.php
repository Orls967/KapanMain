<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use App\Models\Venue;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class BookingAutoCloseTest extends TestCase
{
    use RefreshDatabase;

    private Court $court;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->startOfDay()->setHour(9));
        $this->court = Court::factory()->create([
            'venue_id' => Venue::factory()->create(['open_hour' => 8, 'close_hour' => 24])->id,
        ]);
    }

    public function test_unverified_booking_is_closed_only_after_its_end_hour(): void
    {
        $booking = $this->unverifiedBooking(10, 12);
        $laterToday = $this->unverifiedBooking(13, 14);

        // Batas bayar DP (30 menit) sudah lewat, tetapi buktinya masih menunggu pemilik.
        $this->travelTo(now()->setTime(11, 59));
        Artisan::call('schedule:run');
        $this->assertSame('menunggu_verifikasi', $booking->fresh()->status);

        $this->travelTo(now()->setTime(12, 1));
        Artisan::call('schedule:run');

        $this->assertSame('kedaluwarsa', $booking->fresh()->status);
        $this->assertSame(0, $booking->slots()->whereNotNull('is_active')->count());
        $this->assertSame('menunggu_verifikasi', $laterToday->fresh()->status);
        $this->assertSame(1, $laterToday->slots()->where('is_active', true)->count());
    }

    public function test_booking_ending_at_midnight_is_closed_the_next_day(): void
    {
        $booking = $this->unverifiedBooking(22, 24);

        $this->travelTo(now()->setTime(23, 59));
        Artisan::call('schedule:run');
        $this->assertSame('menunggu_verifikasi', $booking->fresh()->status);

        $this->travelTo(now()->addDay()->setTime(0, 1));
        Artisan::call('schedule:run');
        $this->assertSame('kedaluwarsa', $booking->fresh()->status);
    }

    public function test_confirmed_and_finished_bookings_are_not_closed(): void
    {
        $confirmed = $this->unverifiedBooking(10, 11);
        $confirmed->update(['status' => 'terkonfirmasi']);
        $finished = $this->unverifiedBooking(11, 12);
        $finished->update(['status' => 'selesai']);

        $this->travelTo(now()->addDay());
        Artisan::call('schedule:run');

        $this->assertSame('terkonfirmasi', $confirmed->fresh()->status);
        $this->assertSame('selesai', $finished->fresh()->status);
    }

    private function unverifiedBooking(int $start, int $end): Booking
    {
        $booking = app(BookingService::class)
            ->create(User::factory()->create(), $this->court, now()->toDateString(), $start, $end);
        $booking->update(['status' => 'menunggu_verifikasi']);

        return $booking;
    }
}
