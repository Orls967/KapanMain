<?php

namespace Tests\Feature;

use App\Livewire\VenueBooking;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\User;
use App\Models\Venue;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BookingManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->startOfDay()->setHour(7));
    }

    public function test_customer_can_create_booking_from_livewire_grid_and_post_route(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $venue = Venue::factory()->create([
            'name' => 'Borneo Sport Center',
            'slug' => 'borneo-sport-center',
            'open_hour' => 8,
            'close_hour' => 23,
            'status' => 'active',
        ]);
        $court = Court::factory()->create([
            'venue_id' => $venue->id,
            'name' => 'Lapangan Futsal A',
            'sport_type' => 'futsal',
            'price_per_hour' => 150000,
            'is_active' => true,
        ]);

        $tomorrow = now()->addDay()->toDateString();

        $this->actingAs($customer);

        // 1. Pemesanan dari aksi Livewire grid (bookNow)
        Livewire::test(VenueBooking::class, ['venue' => $venue, 'initialDate' => $tomorrow])
            ->call('selectSlot', $court->id, 10)
            ->call('setDuration', 2)
            ->call('bookNow')
            ->assertHasNoErrors();

        $booking = Booking::where('customer_id', $customer->id)->first();
        $this->assertNotNull($booking);
        $this->assertSame('menunggu_pembayaran', $booking->status);
        $this->assertSame(300000, $booking->total_price);
        $this->assertSame(150000, $booking->dp_amount);
        $this->assertDatabaseHas('booking_slots', [
            'booking_id' => $booking->id,
            'court_id' => $court->id,
            'slot_hour' => 10,
            'is_active' => 1,
        ]);
        $this->assertDatabaseHas('booking_slots', [
            'booking_id' => $booking->id,
            'court_id' => $court->id,
            'slot_hour' => 11,
            'is_active' => 1,
        ]);

        // Detail booking pelanggan menampilkan kode, total, DP, dan hitung mundur expires_at
        $this->get(route('customer.bookings.show', $booking))
            ->assertOk()
            ->assertSee($booking->code)
            ->assertSee('Borneo Sport Center')
            ->assertSee('Lapangan Futsal A')
            ->assertSee('Rp 300.000')
            ->assertSee('Rp 150.000')
            ->assertSee('data-test="payment-countdown"', false);

        // 2. Pemesanan lewat rute POST /bookings
        $response = $this->post(route('customer.bookings.store'), [
            'court_id' => $court->id,
            'date' => $tomorrow,
            'start_hour' => 14,
            'duration' => 1,
        ]);

        $secondBooking = Booking::where('customer_id', $customer->id)
            ->where('start_hour', 14)
            ->first();

        $this->assertNotNull($secondBooking);
        $response->assertRedirect(route('customer.bookings.show', $secondBooking));
    }

    public function test_booking_rejects_five_hour_duration_and_past_date(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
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
        $yesterday = now()->subDay()->toDateString();

        $this->actingAs($customer);

        // Durasi 5 jam ditolak lewat POST /bookings
        $this->post(route('customer.bookings.store'), [
            'court_id' => $court->id,
            'date' => $tomorrow,
            'start_hour' => 10,
            'duration' => 5,
        ])->assertSessionHasErrors('duration');

        // Tanggal lampau ditolak lewat POST /bookings
        $this->post(route('customer.bookings.store'), [
            'court_id' => $court->id,
            'date' => $yesterday,
            'start_hour' => 10,
            'duration' => 2,
        ])->assertSessionHasErrors('date');

        // Durasi 5 jam dan tanggal lampau ditolak di komponen Livewire serta pesan error tampil di panel
        Livewire::test(VenueBooking::class, ['venue' => $venue, 'initialDate' => $tomorrow])
            ->call('selectSlot', $court->id, 10)
            ->call('setDuration', 5)
            ->call('bookNow')
            ->assertHasErrors('duration')
            ->assertSee('Durasi pemesanan 1 sampai 4 jam.');

        Livewire::test(VenueBooking::class, ['venue' => $venue, 'initialDate' => $tomorrow])
            ->call('selectSlot', $court->id, 10)
            ->set('date', $yesterday)
            ->set('selectedCourtId', $court->id)
            ->set('selectedStartHour', 10)
            ->call('bookNow')
            ->assertHasErrors('date')
            ->assertSee('Tanggal harus antara hari ini dan 30 hari ke depan.');

        $this->assertSame(0, Booking::count());
    }

    public function test_other_customer_gets_403_when_viewing_or_cancelling_another_customers_booking(): void
    {
        $customerA = User::factory()->create(['role' => 'customer']);
        $customerB = User::factory()->create(['role' => 'customer']);
        $venue = Venue::factory()->create(['status' => 'active']);
        $court = Court::factory()->create(['venue_id' => $venue->id, 'is_active' => true]);

        $bookingA = Booking::create([
            'code' => 'KM-CUSTA001',
            'court_id' => $court->id,
            'customer_id' => $customerA->id,
            'booking_date' => now()->addDay()->toDateString(),
            'start_hour' => 10,
            'end_hour' => 12,
            'total_price' => 300000,
            'dp_amount' => 150000,
            'status' => 'menunggu_pembayaran',
            'expires_at' => now()->addMinutes(30),
        ]);

        $this->actingAs($customerB);

        $this->get(route('customer.bookings.show', $bookingA))->assertForbidden();
        $this->patch(route('customer.bookings.cancel', $bookingA))->assertForbidden();
    }

    public function test_cancellation_releases_slots_and_updates_status_to_dibatalkan(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $venue = Venue::factory()->create([
            'slug' => 'arena-uji-batal',
            'open_hour' => 8,
            'close_hour' => 14,
            'status' => 'active',
        ]);
        $court = Court::factory()->create([
            'venue_id' => $venue->id,
            'price_per_hour' => 120000,
            'is_active' => true,
        ]);

        $tomorrow = now()->addDay()->toDateString();

        $this->actingAs($customer);

        $this->post(route('customer.bookings.store'), [
            'court_id' => $court->id,
            'date' => $tomorrow,
            'start_hour' => 9,
            'duration' => 2,
        ]);

        $booking = Booking::firstOrFail();

        // Sebelum dibatalkan, slot jam 9 berstatus terisi di grid
        $beforeCancelResponse = $this->get(route('venues.show', ['venue' => $venue, 'date' => $tomorrow]));
        $beforeCancelResponse->assertOk();
        $this->assertMatchesRegularExpression(
            sprintf(
                '/data-slot="%d-9"\s+data-court-id="%d"\s+data-hour="9"\s+data-slot-status="terisi"/',
                $court->id,
                $court->id,
            ),
            $beforeCancelResponse->getContent(),
        );

        // Batalkan booking
        $this->patch(route('customer.bookings.cancel', $booking))
            ->assertRedirect(route('customer.bookings.show', $booking));

        $booking->refresh();
        $this->assertSame('dibatalkan', $booking->status);

        $slots = BookingSlot::where('booking_id', $booking->id)->get();
        $this->assertCount(2, $slots);
        foreach ($slots as $slot) {
            $this->assertNull($slot->is_active);
        }

        // Setelah dibatalkan, grid langsung menampilkan slot kosong kembali
        $afterCancelResponse = $this->get(route('venues.show', ['venue' => $venue, 'date' => $tomorrow]));
        $afterCancelResponse->assertOk();
        $this->assertMatchesRegularExpression(
            sprintf(
                '/data-slot="%d-9"\s+data-court-id="%d"\s+data-hour="9"\s+data-slot-status="kosong"/',
                $court->id,
                $court->id,
            ),
            $afterCancelResponse->getContent(),
        );
    }

    public function test_owner_can_view_and_cancel_own_venue_booking_and_other_owner_gets_403(): void
    {
        $ownerA = User::factory()->create(['role' => 'owner']);
        $ownerB = User::factory()->create(['role' => 'owner']);
        $customer = User::factory()->create(['role' => 'customer']);

        $venueA = Venue::factory()->create(['owner_id' => $ownerA->id, 'status' => 'active']);
        $courtA = Court::factory()->create(['venue_id' => $venueA->id, 'is_active' => true]);

        $venueB = Venue::factory()->create(['owner_id' => $ownerB->id, 'status' => 'active']);
        Court::factory()->create(['venue_id' => $venueB->id, 'is_active' => true]);

        $tomorrow = now()->addDay()->toDateString();

        $bookingA = Booking::create([
            'code' => 'KM-OWNRA001',
            'court_id' => $courtA->id,
            'customer_id' => $customer->id,
            'booking_date' => $tomorrow,
            'start_hour' => 15,
            'end_hour' => 17,
            'total_price' => 300000,
            'dp_amount' => 150000,
            'status' => 'terkonfirmasi',
            'expires_at' => now()->addMinutes(30),
        ]);

        BookingSlot::create([
            'booking_id' => $bookingA->id,
            'court_id' => $courtA->id,
            'slot_date' => $tomorrow,
            'slot_hour' => 15,
            'is_active' => true,
        ]);

        BookingSlot::create([
            'booking_id' => $bookingA->id,
            'court_id' => $courtA->id,
            'slot_date' => $tomorrow,
            'slot_hour' => 16,
            'is_active' => true,
        ]);

        // Pemilik B membuka /owner/bookings/{bookingA} -> 403
        $this->actingAs($ownerB);
        $this->get(route('owner.bookings.show', $bookingA))->assertForbidden();
        $this->patch(route('owner.bookings.cancel', $bookingA))->assertForbidden();

        // Pemilik A dapat melihat daftar, detail, dan membatalkan booking terkonfirmasi di venue miliknya
        $this->actingAs($ownerA);

        $this->get(route('owner.bookings.index'))
            ->assertOk()
            ->assertSee('KM-OWNRA001');

        $this->get(route('owner.bookings.show', $bookingA))
            ->assertOk()
            ->assertSee('KM-OWNRA001');

        $this->patch(route('owner.bookings.cancel', $bookingA))
            ->assertRedirect(route('owner.bookings.show', $bookingA));

        $this->assertSame('dibatalkan', $bookingA->fresh()->status);
        $this->assertDatabaseHas('booking_slots', [
            'booking_id' => $bookingA->id,
            'slot_hour' => 15,
            'is_active' => null,
        ]);
    }

    public function test_booking_lists_show_cards_for_phones_and_a_table_for_desktop(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $customer = User::factory()->create(['role' => 'customer', 'name' => 'Budi Santoso']);
        $venue = Venue::factory()->create(['owner_id' => $owner->id, 'open_hour' => 8, 'close_hour' => 22]);
        $court = Court::factory()->create(['venue_id' => $venue->id, 'name' => 'Lapangan Kartu']);
        $booking = app(BookingService::class)
            ->create($customer, $court, now()->addDay()->toDateString(), 10, 12);

        foreach (['customer' => $customer, 'owner' => $owner] as $role => $user) {
            $html = (string) $this->actingAs($user)->get(route("{$role}.bookings.index"))->assertOk()->getContent();
            [$cards, $table] = explode('<!-- Tabel booking (desktop) -->', explode('data-test="booking-cards"', $html)[1]);
            $modalName = "cancel-{$role}-booking-{$booking->id}";

            foreach ([$booking->code, 'Lapangan Kartu', '10.00–12.00', 'Menunggu pembayaran', 'Detail', 'Batalkan', $modalName] as $text) {
                $this->assertStringContainsString($text, $cards);
                $this->assertStringContainsString($text, $table);
            }

            // Dialog hanya dirender sekali dan berada di luar bagian yang disembunyikan per ukuran layar.
            $this->assertSame(1, substr_count($html, 'data-modal="'.$modalName.'"'));
            $this->assertStringContainsString('data-modal="'.$modalName.'"', explode('</table>', $table)[1]);
        }
    }
}
