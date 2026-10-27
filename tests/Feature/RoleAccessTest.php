<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    public function test_customer_gets_403_on_owner_and_admin_dashboards(): void
    {
        $this->actingAs($this->userWithRole('customer'));

        $this->get('/owner/dashboard')->assertForbidden();
        $this->get('/admin/dashboard')->assertForbidden();
    }

    public function test_owner_gets_403_on_admin_dashboard(): void
    {
        $this->actingAs($this->userWithRole('owner'));

        $this->get('/admin/dashboard')->assertForbidden();
    }

    public function test_owner_and_admin_get_403_on_customer_pages(): void
    {
        $this->actingAs($this->userWithRole('owner'))->get('/my-bookings')->assertForbidden();
        $this->actingAs($this->userWithRole('admin'))->get('/my-bookings')->assertForbidden();
    }

    public function test_guests_are_redirected_to_login_from_role_pages(): void
    {
        $this->get('/admin/dashboard')->assertRedirect(route('login'));
        $this->get('/owner/dashboard')->assertRedirect(route('login'));
        $this->get('/my-bookings')->assertRedirect(route('login'));
    }

    public function test_each_role_is_redirected_to_its_own_dashboard(): void
    {
        $this->actingAs($this->userWithRole('admin'))
            ->get('/dashboard')
            ->assertRedirect(route('admin.dashboard'));

        $this->actingAs($this->userWithRole('owner'))
            ->get('/dashboard')
            ->assertRedirect(route('owner.dashboard'));

        $this->actingAs($this->userWithRole('customer'))
            ->get('/dashboard')
            ->assertRedirect(route('customer.bookings.index'));
    }

    public function test_each_role_can_open_its_own_dashboard(): void
    {
        $this->actingAs($this->userWithRole('admin'))->get('/admin/dashboard')->assertOk();
        $this->actingAs($this->userWithRole('owner'))->get('/owner/dashboard')->assertOk();
        $this->actingAs($this->userWithRole('customer'))
            ->get('/my-bookings')
            ->assertOk()
            ->assertSee('Booking Saya');
    }

    public function test_inactive_user_is_rejected_by_role_middleware(): void
    {
        $user = $this->userWithRole('owner');
        $user->forceFill(['is_active' => false])->save();

        $this->actingAs($user)->get('/owner/dashboard')->assertForbidden();
    }
}
