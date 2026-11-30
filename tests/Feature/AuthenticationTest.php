<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertSee('<title>Dispensasi - Masuk</title>', false);
        $response->assertSee('guest-login-skeleton', false);
        $response->assertSee('Username');
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create(['role' => 'guru']);

        $response = $this->post('/login', [
            'username' => $user->username,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));

        $following = $this->followingRedirects()->get(route('dashboard'));
        $following->assertOk();
        $following->assertSee('<title>Dispensasi - Dashboard</title>', false);
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'username' => $user->username,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_cannot_authenticate_with_their_email_address(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertGuest();
    }

    public function test_root_page_redirects_guests_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_seeded_guru_piket_can_authenticate_with_username_or_email_in_username_field(): void
    {
        $this->seed();

        $this->post('/login', [
            'username' => 'piket',
            'password' => 'password123',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticated();
        $this->post('/logout');

        $this->post('/login', [
            'username' => 'piket@sekolah.test',
            'password' => 'password123',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticated();
    }

    public function test_stale_intended_url_from_other_role_is_ignored_after_login_and_two_factor_challenge(): void
    {
        $this->seed();
        $siswa = User::where('email', 'siswa@sekolah.test')->firstOrFail();
        $guru = User::where('email', 'guru@sekolah.test')->firstOrFail();
        $admin = User::where('email', 'admin@sekolah.test')->firstOrFail();
        $admin->update([
            'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
            'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1'])),
            'two_factor_confirmed_at' => now(),
        ]);

        // Simulasikan setelah siswa logout, browser/tab menyentuh /siswa/dashboard sehingga url.intended terisi.
        $this->actingAs($siswa)->post('/logout')->assertRedirect(route('login'));
        $this->get('/siswa/dashboard')->assertRedirect('/login');

        // Login sebagai guru -> tidak boleh dilempar ke /siswa/dashboard.
        $this->post('/login', [
            'username' => $guru->username,
            'password' => 'password123',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->post('/logout')->assertRedirect(route('login'));

        // Ulangi: url.intended = /siswa/dashboard, lalu login sebagai admin yang memakai 2FA.
        $this->get('/siswa/dashboard')->assertRedirect('/login');
        $this->post('/login', [
            'username' => $admin->username,
            'password' => 'password123',
        ])->assertRedirect('/two-factor-challenge');

        $this->post('/two-factor-challenge', [
            'recovery_code' => 'recovery-code-1',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->get('/dashboard')->assertRedirect(route('admin.dashboard', absolute: false));
    }

    public function test_matching_role_intended_url_is_preserved_after_login(): void
    {
        $this->seed();
        $guru = User::where('email', 'guru@sekolah.test')->firstOrFail();

        $this->get('/guru/activities')->assertRedirect('/login');

        $this->post('/login', [
            'username' => $guru->username,
            'password' => 'password123',
        ])->assertRedirect(url('/guru/activities'));
    }
}
