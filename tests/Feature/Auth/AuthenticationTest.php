<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect();
    }

    public function test_seeded_admin_can_authenticate_with_documented_credentials(): void
    {
        $this->seed(DatabaseSeeder::class);

        $response = $this->post('/login', [
            'email' => 'admin@garrisol.in',
            'password' => 'admin123',
        ]);

        $this->assertAuthenticatedAs(User::where('email', 'admin@garrisol.in')->firstOrFail());
        $response->assertRedirect(route('command.overview', absolute: false));
    }

    public function test_authenticated_admin_can_view_the_garrisol_console(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@garrisol.in')->firstOrFail();

        $response = $this->actingAs($admin)->get(route('command.overview'));

        $response->assertOk()
            ->assertSee('GARRISOL')
            ->assertSee('Overview')
            ->assertSee('Approvals');
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }
}
