<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NavigationRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_admin_navigation_routes_return_ok_when_two_factor_is_confirmed(): void
    {
        $this->seed();

        $admin = User::where('email', 'admin@sekolah.test')->firstOrFail();
        $admin->update(['two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'), 'two_factor_confirmed_at' => now()]);

        foreach ([
            route('admin.dashboard'),
            route('admin.dispensations.index'),
            route('admin.dispensations.create'),
            route('admin.teacher-permits.create'),
            route('admin.activities.create'),
            route('admin.dispensation-types.index'),
            route('admin.students.index'),
            route('admin.teachers.index'),
            route('admin.staff.index'),
            route('admin.classes.index'),
            route('admin.teacher-assignments.index'),
            route('admin.documents.index'),
            route('admin.school-signatories.index'),
            route('admin.reports.index', ['tab' => 'traffic']),
            route('admin.reports.index', ['tab' => 'student-permit']),
            route('admin.reports.index', ['tab' => 'student-dispensation']),
            route('admin.reports.index', ['tab' => 'teacher-permit']),
            route('admin.reports.index', ['tab' => 'teacher-duty']),
            route('admin.notifications.index'),
            route('admin.profile'),
        ] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_all_piket_navigation_routes_return_ok(): void
    {
        $this->seed();

        $piket = User::where('email', 'piket@sekolah.test')->firstOrFail();

        foreach ([
            route('piket.dashboard'),
            route('piket.permits.index'),
            route('piket.permits.create'),
            route('piket.notifications.index'),
            route('guru_piket.profile'),
        ] as $url) {
            $this->actingAs($piket)->get($url)->assertOk();
        }
    }

    public function test_all_guru_navigation_routes_return_ok(): void
    {
        $this->seed();

        $guru = User::where('email', 'guru@sekolah.test')->firstOrFail();

        foreach ([
            route('guru.dashboard'),
            route('guru.assignments.index'),
            route('guru.dispensations.index'),
            route('guru.dispensations.create'),
            route('guru.student-dispensations.create'),
            route('guru.teacher-permits.index'),
            route('guru.teacher-permits.create'),
            route('guru.activities.index'),
            route('guru.activities.create'),
            route('guru.notifications.index'),
            route('guru.profile'),
        ] as $url) {
            $this->actingAs($guru)->get($url)->assertOk();
        }
    }

    public function test_all_siswa_navigation_routes_return_ok(): void
    {
        $this->seed();

        $siswa = User::where('email', 'siswa@sekolah.test')->firstOrFail();

        $this->actingAs($siswa)->get(route('siswa.dashboard'))
            ->assertOk()
            ->assertSee('scheduleSkeleton', false)
            ->assertSee('pagehide', false);

        foreach ([
            route('siswa.dispensations.index'),
            route('siswa.dispensations.create'),
            route('siswa.student-dispensations.create'),
            route('siswa.notifications.index'),
            route('siswa.profile'),
        ] as $url) {
            $this->actingAs($siswa)->get($url)->assertOk();
        }
    }
}
