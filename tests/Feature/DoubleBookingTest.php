<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\User;
use App\Models\Venue;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DoubleBookingTest extends TestCase
{
    use RefreshDatabase;

    private BookingService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->startOfDay()->setHour(7));
        $this->service = app(BookingService::class);
    }

    public function test_overlapping_booking_on_same_court_and_date_throws_validation_exception_and_keeps_single_booking(): void
    {
        $customerA = User::factory()->create(['role' => 'customer']);
        $customerB = User::factory()->create(['role' => 'customer']);

        $venue = Venue::factory()->create([
            'open_hour' => 8,
            'close_hour' => 23,
            'status' => 'active',
        ]);

        $court = Court::factory()->create([
            'venue_id' => $venue->id,
            'price_per_hour' => 150000,
            'is_active' => true,
        ]);

        $tomorrow = now()->addDay()->toDateString();

        $bookingA = $this->service->create($customerA, $court, $tomorrow, 19, 21);

        $this->assertSame(1, Booking::count());
        $this->assertSame(2, $bookingA->slots()->where('is_active', true)->count());

        try {
            $this->service->create($customerB, $court, $tomorrow, 20, 22);
            $this->fail('Expected ValidationException was not thrown for overlapping slot.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('start_hour', $e->errors());
        }

        $this->assertSame(1, Booking::count());
        $this->assertSame(2, BookingSlot::where('is_active', true)->count());
    }

    public function test_releasing_cancelled_booking_allows_new_booking_on_same_slot_and_sets_previous_slots_is_active_null(): void
    {
        $customerA = User::factory()->create(['role' => 'customer']);
        $customerB = User::factory()->create(['role' => 'customer']);

        $venue = Venue::factory()->create([
            'open_hour' => 8,
            'close_hour' => 23,
            'status' => 'active',
        ]);

        $court = Court::factory()->create([
            'venue_id' => $venue->id,
            'price_per_hour' => 150000,
            'is_active' => true,
        ]);

        $tomorrow = now()->addDay()->toDateString();

        $bookingA = $this->service->create($customerA, $court, $tomorrow, 19, 21);
        $this->service->release($bookingA, 'dibatalkan');

        $bookingA->refresh();
        $this->assertSame('dibatalkan', $bookingA->status);

        foreach ($bookingA->slots()->get() as $slotA) {
            $this->assertNull($slotA->is_active);
        }

        $bookingB = $this->service->create($customerB, $court, $tomorrow, 20, 22);

        $this->assertSame('menunggu_pembayaran', $bookingB->status);
        $this->assertSame(2, $bookingB->slots()->where('is_active', true)->count());
        $this->assertSame(0, $bookingA->slots()->whereNotNull('is_active')->count());
        $this->assertSame(2, $bookingA->slots()->whereNull('is_active')->count());
    }

    public function test_rejects_five_hour_duration_past_date_out_of_hours_inactive_court_and_pending_venue(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $activeVenue = Venue::factory()->create([
            'open_hour' => 8,
            'close_hour' => 22,
            'status' => 'active',
        ]);

        $activeCourt = Court::factory()->create([
            'venue_id' => $activeVenue->id,
            'price_per_hour' => 150000,
            'is_active' => true,
        ]);

        $inactiveCourt = Court::factory()->inactive()->create([
            'venue_id' => $activeVenue->id,
            'price_per_hour' => 150000,
        ]);

        $pendingVenue = Venue::factory()->pending()->create([
            'open_hour' => 8,
            'close_hour' => 22,
        ]);

        $courtInPendingVenue = Court::factory()->create([
            'venue_id' => $pendingVenue->id,
            'price_per_hour' => 150000,
            'is_active' => true,
        ]);

        $tomorrow = now()->addDay()->toDateString();
        $yesterday = now()->subDay()->toDateString();

        // 1. Durasi 5 jam ditolak
        $this->assertValidationField(
            fn () => $this->service->create($customer, $activeCourt, $tomorrow, 10, 15),
            'duration',
        );

        // 2. Tanggal kemarin ditolak
        $this->assertValidationField(
            fn () => $this->service->create($customer, $activeCourt, $yesterday, 10, 12),
            'date',
        );

        // 3. Jam di luar jam operasional ditolak (sebelum open_hour dan melewati close_hour)
        $this->assertValidationField(
            fn () => $this->service->create($customer, $activeCourt, $tomorrow, 7, 9),
            'start_hour',
        );
        $this->assertValidationField(
            fn () => $this->service->create($customer, $activeCourt, $tomorrow, 21, 23),
            'start_hour',
        );

        // 4. Lapangan nonaktif ditolak
        $this->assertValidationField(
            fn () => $this->service->create($customer, $inactiveCourt, $tomorrow, 10, 12),
            'court_id',
        );

        // 5. Venue berstatus pending ditolak
        $this->assertValidationField(
            fn () => $this->service->create($customer, $courtInPendingVenue, $tomorrow, 10, 12),
            'court_id',
        );

        $this->assertSame(0, Booking::count());
    }

    public function test_calculates_dp_with_ceil_and_sets_expires_at_from_payment_window_minutes(): void
    {
        $frozenNow = now()->startOfSecond();
        $this->travelTo($frozenNow);

        $customer = User::factory()->create(['role' => 'customer']);
        $venue = Venue::factory()->create([
            'open_hour' => 8,
            'close_hour' => 23,
            'status' => 'active',
        ]);

        // Harga ganjil agar pembulatan ke atas (ceil) untuk 50% teruji
        $court = Court::factory()->create([
            'venue_id' => $venue->id,
            'price_per_hour' => 150001,
            'is_active' => true,
        ]);

        $tomorrow = now()->addDay()->toDateString();

        $booking = $this->service->create($customer, $court, $tomorrow, 10, 11);

        $expectedTotal = 150001;
        $expectedDp = (int) ceil($expectedTotal * config('kapanmain.dp_percent') / 100);
        $expectedExpiresAt = $frozenNow->copy()->addMinutes((int) config('kapanmain.payment_window_minutes'));

        $this->assertSame($expectedTotal, $booking->total_price);
        $this->assertSame(75001, $expectedDp);
        $this->assertSame($expectedDp, $booking->dp_amount);
        $this->assertNotNull($booking->expires_at);
        $this->assertTrue($booking->expires_at->equalTo($expectedExpiresAt));
    }

    public function test_booking_on_different_court_at_same_date_and_hour_succeeds(): void
    {
        $customerA = User::factory()->create(['role' => 'customer']);
        $customerB = User::factory()->create(['role' => 'customer']);

        $venue = Venue::factory()->create([
            'open_hour' => 8,
            'close_hour' => 23,
            'status' => 'active',
        ]);

        $court1 = Court::factory()->create([
            'venue_id' => $venue->id,
            'name' => 'Lapangan 1',
            'price_per_hour' => 150000,
            'is_active' => true,
        ]);

        $court2 = Court::factory()->create([
            'venue_id' => $venue->id,
            'name' => 'Lapangan 2',
            'price_per_hour' => 150000,
            'is_active' => true,
        ]);

        $tomorrow = now()->addDay()->toDateString();

        $booking1 = $this->service->create($customerA, $court1, $tomorrow, 19, 21);
        $booking2 = $this->service->create($customerB, $court2, $tomorrow, 19, 21);

        $this->assertSame(2, Booking::count());
        $this->assertSame($court1->id, $booking1->court_id);
        $this->assertSame($court2->id, $booking2->court_id);
        $this->assertSame(4, BookingSlot::where('is_active', true)->count());
    }

    private function assertValidationField(callable $callback, string $expectedField): void
    {
        try {
            $callback();
            $this->fail("Expected ValidationException for field [{$expectedField}] was not thrown.");
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($expectedField, $e->errors());
        }
    }
}

