<?php

namespace Tests\Feature;

use App\Livewire\VenueBooking;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PublicVenueScheduleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->startOfDay()->setHour(7));
    }

    public function test_home_displays_active_venues_and_hides_pending_or_inactive_venues(): void
    {
        $activeVenue = Venue::factory()->create([
            'name' => 'Borneo Sport Center',
            'city' => 'Banjarmasin',
            'status' => 'active',
        ]);

        Court::factory()->create([
            'venue_id' => $activeVenue->id,
            'name' => 'Lapangan Futsal A',
            'sport_type' => 'futsal',
            'price_per_hour' => 150000,
            'is_active' => true,
        ]);

        $pendingVenue = Venue::factory()->pending()->create([
            'name' => 'Kayu Tangi Pending Hall',
            'city' => 'Banjarmasin',
        ]);

        $inactiveVenue = Venue::factory()->inactive()->create([
            'name' => 'Arena Nonaktif Lama',
            'city' => 'Banjarbaru',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Borneo Sport Center')
            ->assertSee('Rp 150.000')
            ->assertSee('Lihat jadwal')
            ->assertDontSee($pendingVenue->name)
            ->assertDontSee($inactiveVenue->name);
    }

    public function test_home_can_filter_venues_by_city_and_sport_type(): void
    {
        $banjarmasinFutsal = Venue::factory()->create([
            'name' => 'GOR Futsal Banjarmasin',
            'city' => 'Banjarmasin',
            'status' => 'active',
        ]);
        Court::factory()->create([
            'venue_id' => $banjarmasinFutsal->id,
            'sport_type' => 'futsal',
            'is_active' => true,
        ]);

        $banjarbaruBadminton = Venue::factory()->create([
            'name' => 'Hall Badminton Banjarbaru',
            'city' => 'Banjarbaru',
            'status' => 'active',
        ]);
        Court::factory()->create([
            'venue_id' => $banjarbaruBadminton->id,
            'sport_type' => 'badminton',
            'is_active' => true,
        ]);

        $this->get(route('home', ['city' => 'Banjarmasin']))
            ->assertOk()
            ->assertSee('GOR Futsal Banjarmasin')
            ->assertDontSee('Hall Badminton Banjarbaru');

        $this->get(route('home', ['sport_type' => 'badminton']))
            ->assertOk()
            ->assertSee('Hall Badminton Banjarbaru')
            ->assertDontSee('GOR Futsal Banjarmasin');
    }

    public function test_venue_detail_returns_404_for_pending_and_inactive_venues(): void
    {
        $pendingVenue = Venue::factory()->pending()->create([
            'slug' => 'venue-pending-test',
        ]);

        $inactiveVenue = Venue::factory()->inactive()->create([
            'slug' => 'venue-inactive-test',
        ]);

        $this->get(route('venues.show', $pendingVenue))->assertNotFound();
        $this->get(route('venues.show', $inactiveVenue))->assertNotFound();
    }

    public function test_schedule_grid_marks_active_booking_slots_as_occupied_and_ignores_null_is_active_slots(): void
    {
        $venue = Venue::factory()->create([
            'name' => 'Banua Arena Sport',
            'slug' => 'banua-arena-sport',
            'open_hour' => 8,
            'close_hour' => 14,
            'status' => 'active',
        ]);

        $court = Court::factory()->create([
            'venue_id' => $venue->id,
            'name' => 'Lapangan Futsal 1',
            'sport_type' => 'futsal',
            'price_per_hour' => 150000,
            'is_active' => true,
        ]);

        $customer = User::factory()->create(['role' => 'customer']);
        $targetDate = now()->addDay()->toDateString();

        $activeBooking = Booking::create([
            'code' => 'KM-ACTV0001',
            'court_id' => $court->id,
            'customer_id' => $customer->id,
            'booking_date' => $targetDate,
            'start_hour' => 10,
            'end_hour' => 11,
            'total_price' => 150000,
            'dp_amount' => 75000,
            'status' => 'terkonfirmasi',
            'expires_at' => now()->addMinutes(30),
        ]);

        BookingSlot::create([
            'booking_id' => $activeBooking->id,
            'court_id' => $court->id,
            'slot_date' => $targetDate,
            'slot_hour' => 10,
            'is_active' => true,
        ]);

        $releasedBooking = Booking::create([
            'code' => 'KM-CANC0002',
            'court_id' => $court->id,
            'customer_id' => $customer->id,
            'booking_date' => $targetDate,
            'start_hour' => 11,
            'end_hour' => 12,
            'total_price' => 150000,
            'dp_amount' => 75000,
            'status' => 'dibatalkan',
            'expires_at' => now()->addMinutes(30),
        ]);

        BookingSlot::create([
            'booking_id' => $releasedBooking->id,
            'court_id' => $court->id,
            'slot_date' => $targetDate,
            'slot_hour' => 11,
            'is_active' => null,
        ]);

        $response = $this->get(route('venues.show', [
            'venue' => $venue,
            'date' => $targetDate,
        ]));

        $response->assertOk()
            ->assertSee('Banua Arena Sport')
            ->assertSee('Lapangan Futsal 1');

        // Jam 10 dengan is_active = 1 ditandai terisi
        $this->assertMatchesRegularExpression(
            sprintf(
                '/data-slot="%d-10"\s+data-court-id="%d"\s+data-hour="10"\s+data-slot-status="terisi"/',
                $court->id,
                $court->id,
            ),
            $response->getContent(),
        );

        // Jam 11 dengan is_active = NULL tetap ditandai kosong (tersedia)
        $this->assertMatchesRegularExpression(
            sprintf(
                '/data-slot="%d-11"\s+data-court-id="%d"\s+data-hour="11"\s+data-slot-status="kosong"/',
                $court->id,
                $court->id,
            ),
            $response->getContent(),
        );
    }

    public function test_summary_panel_calculates_total_and_dp_and_handles_roles(): void
    {
        $venue = Venue::factory()->create([
            'open_hour' => 8,
            'close_hour' => 22,
            'status' => 'active',
        ]);

        $court = Court::factory()->create([
            'venue_id' => $venue->id,
            'name' => 'Lapangan Mini Soccer',
            'sport_type' => 'mini_soccer',
            'price_per_hour' => 300000,
            'is_active' => true,
        ]);

        $tomorrow = now()->addDay()->toDateString();

        // Tamu memilih slot & durasi 2 jam -> total Rp 600.000, DP Rp 300.000; klik Booking Sekarang -> redirect login
        Livewire::test(VenueBooking::class, ['venue' => $venue, 'initialDate' => $tomorrow])
            ->call('selectSlot', $court->id, 14)
            ->call('setDuration', 2)
            ->assertSet('selectedCourtId', $court->id)
            ->assertSet('selectedStartHour', 14)
            ->assertSet('duration', 2)
            ->assertSee('Rp 600.000')
            ->assertSee('Rp 300.000')
            ->call('bookNow')
            ->assertRedirect(route('login'));

        // Pemilik melihat catatan "Masuk sebagai pelanggan untuk memesan"
        $owner = User::factory()->create(['role' => 'owner']);
        $this->actingAs($owner);

        Livewire::test(VenueBooking::class, ['venue' => $venue, 'initialDate' => $tomorrow])
            ->assertSee('Masuk sebagai pelanggan untuk memesan');
    }
}
