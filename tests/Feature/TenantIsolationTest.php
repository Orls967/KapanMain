<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    private function createOwner(): User
    {
        $owner = User::factory()->create();
        $owner->forceFill(['role' => 'owner', 'is_active' => true])->save();

        return $owner;
    }

    public function test_owner_cannot_edit_update_or_delete_another_owners_court(): void
    {
        $ownerA = $this->createOwner();
        $ownerB = $this->createOwner();

        $venueB = Venue::factory()->create(['owner_id' => $ownerB->id]);
        $courtB = Court::factory()->create([
            'venue_id' => $venueB->id,
            'name' => 'Lapangan Milik B',
            'sport_type' => 'futsal',
            'price_per_hour' => 150000,
            'is_active' => true,
        ]);

        $this->actingAs($ownerA);

        $this->get(route('owner.courts.edit', $courtB))
            ->assertForbidden();

        $this->put(route('owner.courts.update', $courtB), [
            'name' => 'Diubah oleh A',
            'sport_type' => 'badminton',
            'price_per_hour' => 75000,
            'is_active' => false,
        ])->assertForbidden();

        $this->delete(route('owner.courts.destroy', $courtB))
            ->assertForbidden();

        $courtB->refresh();
        $this->assertSame('Lapangan Milik B', $courtB->name);
        $this->assertSame('futsal', $courtB->sport_type);
        $this->assertSame(150000, $courtB->price_per_hour);
        $this->assertTrue($courtB->is_active);
        $this->assertNotSoftDeleted('courts', ['id' => $courtB->id]);
    }

    public function test_owner_cannot_access_or_modify_another_owners_venue(): void
    {
        $ownerA = $this->createOwner();
        $ownerB = $this->createOwner();

        $venueB = Venue::factory()->create([
            'owner_id' => $ownerB->id,
            'name' => 'GOR Milik B',
        ]);

        $this->actingAs($ownerA);

        $this->get(route('owner.venues.show', $venueB))->assertForbidden();
        $this->get(route('owner.venues.edit', $venueB))->assertForbidden();
        $this->put(route('owner.venues.update', $venueB), [
            'name' => 'Dibajak A',
            'address' => 'Jl. Baru',
            'city' => 'Banjarmasin',
            'open_hour' => 8,
            'close_hour' => 22,
        ])->assertForbidden();
        $this->get(route('owner.venues.courts.index', $venueB))->assertForbidden();
        $this->post(route('owner.venues.courts.store', $venueB), [
            'name' => 'Lapangan Penyusup',
            'sport_type' => 'futsal',
            'price_per_hour' => 120000,
        ])->assertForbidden();

        $this->assertSame('GOR Milik B', $venueB->fresh()->name);
        $this->assertDatabaseMissing('courts', ['name' => 'Lapangan Penyusup']);
    }

    public function test_owner_can_create_venue_with_pending_status_and_auto_slug(): void
    {
        $owner = $this->createOwner();
        $this->actingAs($owner);

        $this->get(route('owner.venues.index'))
            ->assertOk()
            ->assertSee('Tambah venue');

        $response = $this->post(route('owner.venues.store'), [
            'name' => 'Arena Borneo Jaya',
            'address' => 'Jl. Pramuka No. 10',
            'city' => 'Banjarmasin',
            'phone' => '081251112222',
            'open_hour' => 8,
            'close_hour' => 23,
        ]);

        $venue = Venue::where('owner_id', $owner->id)->first();
        $this->assertNotNull($venue);
        $this->assertSame('pending', $venue->status);
        $this->assertMatchesRegularExpression('/^arena-borneo-jaya-[a-z0-9]{4}$/', $venue->slug);

        $response->assertRedirect(route('owner.venues.courts.index', $venue));

        $this->get(route('owner.venues.courts.index', $venue))
            ->assertOk()
            ->assertSee('Arena Borneo Jaya')
            ->assertSee('Menunggu verifikasi admin');
    }

    public function test_owner_can_perform_full_crud_on_own_courts(): void
    {
        $owner = $this->createOwner();
        $venue = Venue::factory()->create([
            'owner_id' => $owner->id,
            'status' => 'active',
        ]);

        $this->actingAs($owner);

        // Create (T01)
        $this->post(route('owner.venues.courts.store', $venue), [
            'name' => 'Lapangan Futsal 1',
            'sport_type' => 'futsal',
            'price_per_hour' => 150000,
            'is_active' => true,
        ])->assertRedirect(route('owner.venues.courts.index', $venue));

        $court = Court::where('venue_id', $venue->id)->first();
        $this->assertNotNull($court);
        $this->assertSame('Lapangan Futsal 1', $court->name);
        $this->assertSame(150000, $court->price_per_hour);

        // Read (T02)
        $this->get(route('owner.venues.courts.index', $venue))
            ->assertOk()
            ->assertSee('Lapangan Futsal 1')
            ->assertSee('Rp 150.000');

        // Edit & Update (T03)
        $this->get(route('owner.courts.edit', $court))
            ->assertOk()
            ->assertSee('Ubah lapangan');

        $this->put(route('owner.courts.update', $court), [
            'name' => 'Lapangan Futsal Utama',
            'sport_type' => 'mini_soccer',
            'price_per_hour' => 300000,
            'is_active' => false,
        ])->assertRedirect(route('owner.venues.courts.index', $venue));

        $court->refresh();
        $this->assertSame('Lapangan Futsal Utama', $court->name);
        $this->assertSame('mini_soccer', $court->sport_type);
        $this->assertSame(300000, $court->price_per_hour);
        $this->assertFalse($court->is_active);

        // Delete (soft delete) when no active bookings
        $this->delete(route('owner.courts.destroy', $court))
            ->assertRedirect(route('owner.venues.courts.index', $venue));

        $this->assertSoftDeleted('courts', ['id' => $court->id]);
    }

    public function test_deleting_court_with_active_booking_is_rejected(): void
    {
        $owner = $this->createOwner();
        $customer = User::factory()->create(['role' => 'customer']);
        $venue = Venue::factory()->create(['owner_id' => $owner->id]);
        $court = Court::factory()->create(['venue_id' => $venue->id]);

        Booking::create([
            'code' => 'KM-TEST0001',
            'court_id' => $court->id,
            'customer_id' => $customer->id,
            'booking_date' => now()->addDay()->toDateString(),
            'start_hour' => 10,
            'end_hour' => 12,
            'total_price' => 300000,
            'dp_amount' => 150000,
            'status' => 'terkonfirmasi',
            'expires_at' => now()->addMinutes(30),
        ]);

        $this->actingAs($owner)
            ->delete(route('owner.courts.destroy', $court))
            ->assertRedirect(route('owner.venues.courts.index', $venue))
            ->assertSessionHasErrors('court');

        $this->assertNotSoftDeleted('courts', ['id' => $court->id]);
    }

    public function test_court_validation_rejects_negative_non_numeric_and_empty_prices(): void
    {
        $owner = $this->createOwner();
        $venue = Venue::factory()->create(['owner_id' => $owner->id]);

        $this->actingAs($owner);

        foreach ([-5, 'abc', ''] as $invalidPrice) {
            $this->post(route('owner.venues.courts.store', $venue), [
                'name' => 'Lapangan Uji',
                'sport_type' => 'futsal',
                'price_per_hour' => $invalidPrice,
            ])->assertSessionHasErrors('price_per_hour');
        }

        $this->assertDatabaseMissing('courts', ['name' => 'Lapangan Uji']);
    }
}

