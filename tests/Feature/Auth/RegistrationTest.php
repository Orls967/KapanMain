<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Features;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->skipUnlessFortifyHas(Features::registration());
    }

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get(route('register'));

        $response->assertOk();
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'John Doe',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'customer',
        ]);

        $response->assertSessionHasNoErrors()
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticated();
        $this->assertSame('customer', User::where('email', 'test@example.com')->value('role'));
    }

    public function test_new_users_can_register_as_owner_with_phone(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Budi Pemilik',
            'email' => 'owner@example.com',
            'phone' => '081234567890',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'owner',
        ]);

        $response->assertSessionHasNoErrors()
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticated();

        $user = User::where('email', 'owner@example.com')->firstOrFail();
        $this->assertSame('owner', $user->role);
        $this->assertSame('081234567890', $user->phone);
        $this->assertTrue((bool) $user->is_active);

        $this->get(route('owner.dashboard'))->assertOk();
    }

    public function test_registration_rejects_admin_or_missing_role(): void
    {
        foreach (['admin', null] as $role) {
            $this->post(route('register.store'), array_filter([
                'name' => 'Penyusup',
                'email' => 'x@example.com',
                'password' => 'password',
                'password_confirmation' => 'password',
                'role' => $role,
            ], fn ($value) => $value !== null))->assertSessionHasErrors('role');
        }

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'x@example.com']);
    }
}
