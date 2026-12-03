<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Jetstream\Http\Livewire\UpdateProfileInformationForm;
use Livewire\Livewire;
use Tests\TestCase;

class ProfileInformationTest extends TestCase
{
    use RefreshDatabase;

    public function test_current_profile_information_is_available(): void
    {
        $this->actingAs($user = User::factory()->create());

        $component = Livewire::test(UpdateProfileInformationForm::class);

        $this->assertEquals($user->name, $component->state['name']);
        $this->assertEquals($user->email, $component->state['email']);
    }

    public function test_profile_information_can_be_updated(): void
    {
        $this->actingAs($user = User::factory()->create());

        Livewire::test(UpdateProfileInformationForm::class)
            ->set('state', ['name' => 'Test Name', 'email' => 'test@example.com'])
            ->call('updateProfileInformation');

        $this->assertEquals('Test Name', $user->fresh()->name);
        $this->assertEquals('test@example.com', $user->fresh()->email);
    }

    public function test_profile_information_can_update_the_login_username(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put('/user/profile-information', [
            'name' => 'Test Name',
            'username' => 'New.Username',
            'email' => $user->email,
        ])->assertSessionHasNoErrors();

        $this->assertSame('new.username', $user->fresh()->username);
    }

    public function test_profile_page_renders_role_specific_information_and_mobile_navigation(): void
    {
        $siswa = User::factory()->create(['role' => 'siswa', 'is_active' => true]);

        $studentProfile = $this->actingAs($siswa)->get(route('siswa.profile'))
            ->assertOk()
            ->assertSee('<title>Dispensasi - Profil Siswa</title>', false)
            ->assertDontSee('Dispensasi — Dispensasi')
            ->assertSee('Profil Siswa')
            ->assertSee('NIS')
            ->assertSee('Navigasi siswa')
            ->assertSee('sidebarCollapsed: false', false)
            ->assertSee('sidebarReady: false', false)
            ->assertSee('flex min-h-screen min-w-0 flex-1 flex-col', false)
            ->assertSee('sidebar-label', false)
            ->assertSee('app-header-title', false)
            ->assertSee('app-flash-container', false)
            ->assertSee('smoothNavigate', false)
            ->assertSee('Tutup sidebar')
            ->assertSee('Buka sidebar')
            ->assertSee('bottom-[calc(5.25rem+env(safe-area-inset-bottom))]', false)
            ->assertSee('page-skeleton', false)
            ->assertSee('data-skeleton-variant="dashboard-admin"', false)
            ->assertSee('data-skeleton-variant="dashboard-piket"', false)
            ->assertSee('data-skeleton-variant="dashboard"', false)
            ->assertSee('data-skeleton-variant="master-import"', false)
            ->assertSee('data-skeleton-variant="letters-table"', false)
            ->assertSee('data-skeleton-variant="signatories"', false)
            ->assertSee('data-skeleton-variant="table"', false)
            ->assertSee('data-skeleton-variant="form"', false)
            ->assertSee('data-skeleton-variant="detail-siswa"', false)
            ->assertSee('data-skeleton-variant="detail"', false)
            ->assertSee('data-skeleton-variant="reports"', false)
            ->assertSee('data-skeleton-variant="profile"', false)
            ->assertSee('data-skeleton-variant="notifications"', false)
            ->assertSee(route('siswa.profile'), false)
            ->assertSee(route('siswa.dashboard'), false)
            ->assertSee(route('siswa.dispensations.index'), false)
            ->assertSee(route('siswa.dispensations.create'), false)
            ->assertSee(route('siswa.student-dispensations.create'), false)
            ->assertSee(route('siswa.notifications.index'), false)
            ->assertSee(route('logout'), false)
            ->assertDontSee('Buka navigasi')
            ->assertDontSee('Keamanan — Two-Factor Authentication');

        $this->actingAs($siswa)->get(route('siswa.dashboard'))
            ->assertOk()
            ->assertSee('<title>Dispensasi - Dashboard</title>', false)
            ->assertSee('app-stat-card', false)
            ->assertSee('data-count-target', false)
            ->assertSee('notif-bell-icon', false)
            ->assertSee('closeAppModal', false)
            ->assertSee('animateCounters', false);

        $this->actingAs($siswa)->get(route('siswa.dispensations.index'))
            ->assertOk()
            ->assertSee('<title>Dispensasi - Riwayat Surat Saya</title>', false);
        $studentHtml = $studentProfile->getContent();
        $this->assertSame(1, substr_count($studentHtml, '<aside'));
        $this->assertStringContainsString('hidden lg:flex', $studentHtml);
        if (preg_match('/<nav class="app-bottom-nav.*?<\/nav>/s', $studentHtml, $studentNavMatch) === 1) {
            $this->assertStringNotContainsString('/notifications', $studentNavMatch[0]);
            $this->assertStringNotContainsString('Notifikasi', $studentNavMatch[0]);
            $this->assertStringNotContainsString('bg-primary text-white', $studentNavMatch[0]);
        } else {
            $this->fail('Bottom navigation untuk siswa tidak ditemukan.');
        }

        $guru = User::factory()->create(['role' => 'guru', 'is_active' => true]);

        $guruProfile = $this->actingAs($guru)->get(route('guru.profile'))
            ->assertOk()
            ->assertSee('Profil Guru')
            ->assertSee('NIP')
            ->assertSee('Navigasi guru')
            ->assertSee('Menu lainnya')
            ->assertSee('moreOpen', false)
            ->assertSee('bottom-[calc(5.25rem+env(safe-area-inset-bottom))]', false)
            ->assertSee(route('guru.profile'), false)
            ->assertSee(route('guru.dispensations.create'), false)
            ->assertSee(route('guru.teacher-permits.create'), false)
            ->assertSee(route('guru.activities.create'), false)
            ->assertSee(route('guru.activities.index'), false)
            ->assertSee(route('guru.notifications.index'), false)
            ->assertDontSee('aria-label="Buka sidebar"', false)
            ->assertDontSee('Profil Administrator');
        $guruHtml = $guruProfile->getContent();
        $this->assertStringContainsString('hidden lg:flex', $guruHtml);
        if (preg_match('/<nav class="app-bottom-nav.*?<\/nav>/s', $guruHtml, $guruNavMatch) === 1) {
            $this->assertStringNotContainsString('bg-primary text-white', $guruNavMatch[0]);
            $this->assertStringNotContainsString('aria-controls="app-sidebar"', $guruNavMatch[0]);
        } else {
            $this->fail('Bottom navigation untuk guru tidak ditemukan.');
        }

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($admin)->get(route('admin.profile'))
            ->assertOk()
            ->assertSee('<title>Dispensasi - Profil Tata Usaha</title>', false)
            ->assertSee('Profil Tata Usaha')
            ->assertSee('Tata Usaha (TU)')
            ->assertSee('aria-label="Buka sidebar"', false)
            ->assertSee(route('admin.profile'), false)
            ->assertDontSee('Profil Siswa')
            ->assertDontSee('app-bottom-nav');

        $piket = User::factory()->create(['role' => 'guru_piket', 'is_active' => true]);

        $piketProfile = $this->actingAs($piket)->get(route('guru_piket.profile'))
            ->assertOk()
            ->assertSee('<title>Dispensasi - Profil Guru Piket</title>', false)
            ->assertSee('Profil Guru Piket')
            ->assertSee('Guru Piket')
            ->assertSee('Navigasi guru piket')
            ->assertSee('sidebarCollapsed', false)
            ->assertSee('toast-message', false)
            ->assertSee(route('piket.notifications.index'), false)
            ->assertSee(route('piket.permits.create'), false)
            ->assertSee(route('guru_piket.profile'), false)
            ->assertDontSee('aria-label="Buka sidebar"', false);

        $this->assertStringContainsString('hidden lg:flex', $piketProfile->getContent());

        $this->actingAs($piket)->get(route('piket.dashboard'))
            ->assertOk()
            ->assertSee('<title>Dispensasi - Dashboard Piket</title>', false);

        if (preg_match('/<nav class="app-bottom-nav.*?<\/nav>/s', $piketProfile->getContent(), $piketNavMatch) === 1) {
            $this->assertStringNotContainsString('/notifications', $piketNavMatch[0]);
            $this->assertStringNotContainsString('Notifikasi', $piketNavMatch[0]);
            $this->assertStringNotContainsString('bg-primary text-white', $piketNavMatch[0]);
        } else {
            $this->fail('Bottom navigation untuk guru piket tidak ditemukan.');
        }

        $admin->update(['two_factor_secret' => 'secret', 'two_factor_confirmed_at' => now()]);
        $confirmedHtml = $this->actingAs($admin)->get(route('admin.profile'))
            ->assertOk()
            ->assertSee('twoFactorConfirmed: true', false)
            ->getContent();
        $this->assertStringContainsString('two-factor-status', $confirmedHtml);

        $this->actingAs($admin)->get(route('admin.reports.index', ['tab' => 'student-permit']))
            ->assertOk()
            ->assertSee('<title>Dispensasi - Laporan Izin Siswa</title>', false);
    }

    public function test_admin_profile_route_rejects_a_student_account(): void
    {
        $student = User::factory()->create(['role' => 'siswa', 'is_active' => true]);

        $this->actingAs($student)->get(route('admin.profile'))->assertForbidden();
    }
}
