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

        $response = $this->post('/logout');
        $response->assertRedirect(route('home'));
        $response->assertSessionHas('auth_success', 'Kamu sudah keluar dari akun.');
        $this->assertGuest();
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_logout_returns_to_landing_with_confirmation(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/logout')->assertRedirect(route('home'));
        $this->assertGuest();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Kamu sudah keluar dari akun.')
            ->assertSee('Masuk')
            ->assertDontSee('action="'.route('logout').'"', false);
    }

    public function test_app_navigation_uses_dashboard_instead_of_landing_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSee('<title>Dashboard | SALUR.AI</title>', false)
            ->assertSee('href="'.route('dashboard').'"', false)
            ->assertSee('data-tab-id="dashboard"', false)
            ->assertSee('data-tab-id="laporan"', false)
            ->assertSee('id="mobile-menu-toggle"', false)
            ->assertSee('Lainnya')
            ->assertDontSee('href="'.route('home').'"', false)
            ->assertDontSee('Dasbor Operasional');
    }

    public function test_donor_sees_public_navigation_and_no_operational_controls(): void
    {
        $user = User::factory()->create(['role' => 'DONOR']);

        $this->actingAs($user)->withSession(['demo_role' => 'DONOR'])
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Portal Donatur')
            ->assertSee('href="'.route('portal').'"', false)
            ->assertDontSee('href="'.route('intake').'"', false)
            ->assertDontSee('href="'.route('alokasi').'"', false)
            ->assertDontSee('href="'.route('approval').'"', false)
            ->assertDontSee('href="'.route('laporan.draft').'"', false);

        $this->get('/intake')
            ->assertOk()
            ->assertSee('Input Logistik tidak tersedia untuk peran Donatur.')
            ->assertDontSee('id="intake-commit-form"', false)
            ->assertDontSee('id="btn-open-catalog-modal"', false);

        $this->get('/laporan/draft')
            ->assertOk()
            ->assertSee('Pembuatan dan publikasi draf hanya tersedia untuk Koordinator.')
            ->assertDontSee('id="btn-generate-draft"', false)
            ->assertDontSee('id="publish-report-form"', false);

        $this->get('/approval')
            ->assertOk()
            ->assertSee('Approval operasional tidak tersedia untuk peran Donatur.')
            ->assertDontSee('id="exec-modal"', false);
    }

    public function test_volunteer_sees_only_permitted_operational_navigation(): void
    {
        $user = User::factory()->create(['role' => 'VOLUNTEER']);

        $this->actingAs($user)->withSession(['demo_role' => 'VOLUNTEER'])
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('href="'.route('intake').'"', false)
            ->assertSee('href="'.route('verifikasi').'"', false)
            ->assertSee('href="'.route('approval').'"', false)
            ->assertDontSee('href="'.route('alokasi').'"', false)
            ->assertDontSee('href="'.route('laporan.draft').'"', false)
            ->assertDontSee('Jalankan Analisis AI');

        $this->get('/approval')
            ->assertOk()
            ->assertSee('Redistribusi Siap Dieksekusi')
            ->assertDontSee('id="exec-cost"', false)
            ->assertDontSee('id="edit-modal"', false)
            ->assertDontSee('Biaya Aktual', false);
    }

    public function test_coordinator_retains_cash_approval_controls(): void
    {
        $user = User::factory()->create(['role' => 'COORDINATOR']);

        $this->actingAs($user)->withSession(['demo_role' => 'COORDINATOR'])
            ->get('/approval')
            ->assertOk()
            ->assertSee('id="exec-cost"', false)
            ->assertSee('id="edit-modal"', false)
            ->assertSee('Antrean Aktif');
    }

    public function test_landing_shows_logout_control_for_authenticated_users(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('action="'.route('logout').'"', false)
            ->assertDontSee('aria-label="Keluar dari akun"', false);

        $user = User::factory()->create(['name' => 'Sari Koordinator']);

        $this->actingAs($user)->get(route('home'))
            ->assertOk()
            ->assertSee('action="'.route('logout').'"', false)
            ->assertSee('aria-label="Keluar dari akun"', false)
            ->assertSee('Sari Koordinator');
    }
}
