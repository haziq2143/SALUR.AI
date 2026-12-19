<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_are_accessible_without_login(): void
    {
        $this->get('/')->assertOk();
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();
    }

    public function test_guests_cannot_access_main_feature_pages(): void
    {
        $protectedRoutes = [
            '/portal',
            '/peta',
            '/laporan',
            '/dashboard',
            '/intake',
            '/inventaris',
            '/alokasi',
            '/verifikasi',
            '/approval',
            '/laporan/draft',
        ];

        foreach ($protectedRoutes as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_guests_receive_401_on_protected_api_endpoints(): void
    {
        $this->getJson('/api/map/live')->assertStatus(401);
        $this->getJson('/api/internal/state')->assertStatus(401);
        $this->postJson('/api/intake/parse', ['raw_text' => 'beras 10 kg'])->assertStatus(401);
        $this->postJson('/api/allocations/run')->assertStatus(401);
        $this->postJson('/api/demo/role', ['role' => 'COORDINATOR'])->assertStatus(401);
        $this->postJson('/api/demo/reset')->assertStatus(401);
    }

    public function test_user_can_register_and_access_main_features(): void
    {
        $res = $this->post('/register', [
            'name' => 'Rina Relawan',
            'email' => 'rina@example.test',
            'role' => 'VOLUNTEER',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $res->assertRedirect('/dashboard');
        $this->assertAuthenticated();
        $this->assertSame('VOLUNTEER', session('demo_role'));

        $user = User::where('email', 'rina@example.test')->firstOrFail();
        $this->assertTrue(Hash::check('password123', $user->password));

        $this->get('/dashboard')->assertOk()->assertSee('href="'.route('portal').'"', false);
        $this->get('/portal')->assertOk()->assertSee('Kebutuhan Mendesak Saat Ini');
        $this->get('/peta')->assertOk();
    }

    public function test_register_rejects_duplicate_email_and_short_password(): void
    {
        User::factory()->create(['email' => 'dup@example.test']);

        $this->from('/register')->post('/register', [
            'name' => 'Test User',
            'email' => 'dup@example.test',
            'password' => 'short',
            'password_confirmation' => 'different',
        ])->assertRedirect('/register')
          ->assertSessionHasErrors(['email', 'password']);

        $this->assertGuest();
    }

    public function test_login_validates_credentials_and_redirects_to_intended_page(): void
    {
        $user = User::factory()->create([
            'email' => 'budi@example.test',
            'role' => 'COORDINATOR',
            'password' => 'secret1234',
        ]);

        // Try visiting protected page first so url.intended is recorded
        $this->get('/peta')->assertRedirect('/login');

        // Wrong password fails
        $this->from('/login')->post('/login', [
            'email' => 'budi@example.test',
            'password' => 'wrongpass',
        ])->assertRedirect('/login')
          ->assertSessionHasErrors('email');
        $this->assertGuest();

        // Correct password logs in and redirects to /peta
        $this->post('/login', [
            'email' => 'budi@example.test',
            'password' => 'secret1234',
        ])->assertRedirect('/peta');

        $this->assertAuthenticatedAs($user);
        $this->assertSame('COORDINATOR', session('demo_role'));
    }

    public function test_authenticated_user_is_redirected_away_from_login_and_can_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/login')->assertRedirect('/dashboard');
        $this->actingAs($user)->get('/register')->assertRedirect('/dashboard');

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
        $this->get('/dashboard')->assertRedirect('/login');
    }
}
