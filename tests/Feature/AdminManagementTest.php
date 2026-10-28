<?php

namespace Tests\Feature;

use App\Models\Court;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $role, bool $isActive = true): User
    {
        $user = User::factory()->create([
            'password' => 'password',
        ]);

        $user->forceFill([
            'role' => $role,
            'is_active' => $isActive,
        ])->save();

        return $user;
    }

    public function test_admin_can_activate_pending_venue_and_filter_venues(): void
    {
        $admin = $this->createUserWithRole('admin');
        $owner = $this->createUserWithRole('owner');

        $pendingVenue = Venue::factory()->pending()->create([
            'owner_id' => $owner->id,
            'name' => 'Kayu Tangi Sport Hall',
            'city' => 'Banjarmasin',
        ]);

        Court::factory()->count(2)->create(['venue_id' => $pendingVenue->id]);

        $this->actingAs($admin);

        $this->get(route('admin.venues.index', ['status' => 'pending']))
            ->assertOk()
            ->assertSee('Kayu Tangi Sport Hall')
            ->assertSee($owner->name)
            ->assertSee('Menunggu verifikasi admin')
            ->assertSee('2 lapangan');

        $this->patch(route('admin.venues.status', $pendingVenue), [
            'status' => 'active',
        ])->assertRedirect();

        $this->assertSame('active', $pendingVenue->fresh()->status);

        $this->patch(route('admin.venues.status', $pendingVenue), [
            'status' => 'inactive',
        ])->assertRedirect();

        $this->assertSame('inactive', $pendingVenue->fresh()->status);
    }

    public function test_owner_gets_403_when_opening_admin_venues(): void
    {
        $owner = $this->createUserWithRole('owner');
        $venue = Venue::factory()->pending()->create(['owner_id' => $owner->id]);

        $this->actingAs($owner);

        $this->get(route('admin.venues.index'))->assertForbidden();
        $this->patch(route('admin.venues.status', $venue), ['status' => 'active'])->assertForbidden();
        $this->get(route('admin.users.index'))->assertForbidden();
    }

    public function test_account_deactivated_by_admin_cannot_login(): void
    {
        $admin = $this->createUserWithRole('admin');
        $customer = $this->createUserWithRole('customer');

        $this->actingAs($admin)
            ->patch(route('admin.users.status', $customer), [
                'is_active' => 0,
            ])
            ->assertRedirect();

        $this->assertFalse($customer->fresh()->is_active);

        auth()->logout();

        $this->post(route('login'), [
            'email' => $customer->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_admin_cannot_deactivate_own_account(): void
    {
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->patch(route('admin.users.status', $admin), [
                'is_active' => 0,
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('user');

        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_admin_dashboard_shows_real_data_and_pending_venues(): void
    {
        $admin = $this->createUserWithRole('admin');
        $owner = $this->createUserWithRole('owner');

        Venue::factory()->create([
            'owner_id' => $owner->id,
            'name' => 'Borneo Sport Center',
            'status' => 'active',
        ]);

        Venue::factory()->pending()->create([
            'owner_id' => $owner->id,
            'name' => 'Venue Pending Uji',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Venue Pending Uji')
            ->assertSee(route('admin.venues.index', ['status' => 'pending']), false);
    }
}

