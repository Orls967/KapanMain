<?php

namespace Tests\Feature;

use App\Livewire\VenueBooking;
use App\Models\Court;
use App\Models\User;
use App\Models\Venue;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ScheduleGridTest extends TestCase
{
    use RefreshDatabase;

    private Venue $venue;

    private Court $courtA;

    private Court $courtB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->startOfDay()->setTime(12, 30));

        $this->venue = Venue::factory()->create(['open_hour' => 8, 'close_hour' => 16]);
        $this->courtA = Court::factory()->create(['venue_id' => $this->venue->id]);
        $this->courtB = Court::factory()->create(['venue_id' => $this->venue->id]);
    }

    public function test_customer_grid_points_to_first_free_hour_and_follows_date_changes(): void
    {
        $today = now()->toDateString();
        $tomorrow = now()->addDay()->toDateString();

        // Jam 13 penuh di kedua lapangan, jam 14 hanya terisi di satu lapangan.
        $this->book($this->courtA, $today, 13, 15);
        $this->book($this->courtB, $today, 13, 14);
        $this->book($this->courtA, $tomorrow, 8, 9);
        $this->book($this->courtB, $tomorrow, 8, 10);

        Livewire::test(VenueBooking::class, ['venue' => $this->venue])
            ->assertViewHas('firstFreeHour', 14)
            ->assertSeeHtml('data-first-free-hour="14"')
            ->assertSeeHtml('data-hour-column="14"')
            ->assertSeeHtml('schedule-sticky')
            ->set('date', $tomorrow)
            ->assertViewHas('firstFreeHour', 9)
            ->assertSeeHtml('data-first-free-hour="9"');
    }

    public function test_customer_grid_has_no_target_when_every_hour_is_unavailable(): void
    {
        $this->travelTo(now()->setHour(15));

        Livewire::test(VenueBooking::class, ['venue' => $this->venue])
            ->assertViewHas('firstFreeHour', null)
            ->assertSeeHtml('data-first-free-hour=""');
    }

    public function test_owner_grid_points_to_first_free_hour_of_each_venue(): void
    {
        $tomorrow = now()->addDay()->toDateString();
        $this->book($this->courtA, $tomorrow, 8, 10);
        $this->book($this->courtB, $tomorrow, 8, 9);
        $otherVenue = Venue::factory()->create([
            'owner_id' => $this->venue->owner_id,
            'open_hour' => 6,
            'close_hour' => 24,
        ]);
        Court::factory()->create(['venue_id' => $otherVenue->id]);

        $expected = [
            now()->toDateString() => [13, 13],
            $tomorrow => [9, 6],
            now()->subDay()->toDateString() => [null, null],
        ];

        foreach ($expected as $date => [$first, $second]) {
            $hours = $this->actingAs($this->venue->owner)
                ->get(route('owner.bookings.index', ['date' => $date]))
                ->assertOk()
                ->assertSee('data-first-free-hour="'.$first.'"', false)
                ->viewData('firstFreeHours');

            $this->assertSame($first, $hours[$this->venue->id]);
            $this->assertSame($second, $hours[$otherVenue->id]);
        }
    }

    private function book(Court $court, string $date, int $start, int $end): void
    {
        app(BookingService::class)->create(User::factory()->create(), $court, $date, $start, $end);
    }
}
