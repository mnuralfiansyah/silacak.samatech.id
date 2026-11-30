<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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
        $response->assertRedirect(route('dashboard', absolute: false));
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

    public function test_school_users_are_redirected_to_school_verification_after_login(): void
    {
        $customerId = DB::table('customers')->insertGetId([
            'nama_customer' => 'Sekolah Pengujian',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $user = User::factory()->create(['customer_id' => $customerId]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('verifikasi_sekolah.index', absolute: false));
    }

    public function test_school_users_cannot_open_dashboard_routes(): void
    {
        $customerId = DB::table('customers')->insertGetId([
            'nama_customer' => 'Sekolah Pengujian',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $user = User::factory()->create(['customer_id' => $customerId]);

        $this->actingAs($user)
            ->get('/')
            ->assertRedirect(route('verifikasi_sekolah.index', absolute: false));

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertRedirect(route('verifikasi_sekolah.index', absolute: false));
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }
}
