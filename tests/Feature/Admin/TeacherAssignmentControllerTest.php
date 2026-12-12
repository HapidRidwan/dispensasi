<?php

namespace Tests\Feature\Admin;

use App\Models\SchoolClass;
use App\Models\Teacher;
use App\Models\TeacherAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class TeacherAssignmentControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_assigns_a_homeroom_teacher_for_the_whole_school_year(): void
    {
        $this->seed();
        $admin = User::where('email', 'admin@sekolah.test')->firstOrFail();
        $admin->update(['two_factor_secret' => 'test-secret', 'two_factor_confirmed_at' => now()]);
        $teacher = Teacher::where('user_id', User::where('email', 'guru@sekolah.test')->value('id'))->firstOrFail();
        $schoolClass = SchoolClass::where('name', 'XII RPL 1')->firstOrFail();
        TeacherAssignment::query()
            ->where('teacher_id', $teacher->id)
            ->where('class_id', $schoolClass->id)
            ->where('assignment_type', 'HOMEROOM')
            ->delete();

        $this->actingAs($admin)->post('/admin/teacher-assignments', [
            'teacher_id' => $teacher->id,
            'class_id' => $schoolClass->id,
            'assignment_type' => 'HOMEROOM',
        ])->assertRedirect();

        $assignment = TeacherAssignment::query()
            ->where('teacher_id', $teacher->id)
            ->where('class_id', $schoolClass->id)
            ->where('assignment_type', 'HOMEROOM')
            ->firstOrFail();

        $this->assertSame('2026-07-01', $assignment->start_date->toDateString());
        $this->assertSame('2027-06-30', $assignment->end_date->toDateString());
        $this->assertTrue($assignment->is_active);
    }

    public function test_admin_cannot_assign_a_homeroom_teacher_to_a_class_without_a_school_year(): void
    {
        $this->seed();
        $admin = User::where('email', 'admin@sekolah.test')->firstOrFail();
        $admin->update(['two_factor_secret' => 'test-secret', 'two_factor_confirmed_at' => now()]);
        $teacher = Teacher::where('user_id', User::where('email', 'guru@sekolah.test')->value('id'))->firstOrFail();
        $schoolClass = SchoolClass::where('name', 'XII RPL 1')->firstOrFail();
        $schoolClass->update(['academic_year' => 'Tahun 2026']);
        $assignmentCount = TeacherAssignment::query()
            ->where('teacher_id', $teacher->id)
            ->where('class_id', $schoolClass->id)
            ->where('assignment_type', 'HOMEROOM')
            ->count();

        $this->actingAs($admin)->post('/admin/teacher-assignments', [
            'teacher_id' => $teacher->id,
            'class_id' => $schoolClass->id,
            'assignment_type' => 'HOMEROOM',
        ])->assertSessionHasErrors('class_id');

        $this->assertSame($assignmentCount, TeacherAssignment::query()
            ->where('teacher_id', $teacher->id)
            ->where('class_id', $schoolClass->id)
            ->where('assignment_type', 'HOMEROOM')
            ->count());
    }

    public function test_admin_can_assign_a_teacher_to_a_picket_schedule(): void
    {
        $this->seed();
        $admin = User::where('email', 'admin@sekolah.test')->firstOrFail();
        $admin->update(['two_factor_secret' => 'test-secret', 'two_factor_confirmed_at' => now()]);
        $teacher = Teacher::where('user_id', User::where('email', 'guru@sekolah.test')->value('id'))->firstOrFail();

        $this->actingAs($admin)->post('/admin/teacher-assignments', [
            'teacher_ids' => [$teacher->id],
            'assignment_type' => TeacherAssignment::TYPE_DUTY,
            'day_of_week' => 'Senin',
            'start_time' => '07:00',
            'end_time' => '15:00',
        ])->assertRedirect();

        $this->assertDatabaseHas('teacher_assignments', [
            'teacher_id' => $teacher->id,
            'assignment_type' => TeacherAssignment::TYPE_DUTY,
            'day_of_week' => 'Senin',
            'start_time' => '07:00',
            'end_time' => '15:00',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get('/admin/teacher-assignments')
            ->assertOk()
            ->assertSee('Guru Piket');
    }

    public function test_admin_can_open_the_extracurricular_form_and_assign_a_teacher(): void
    {
        $this->seed();
        $admin = User::where('email', 'admin@sekolah.test')->firstOrFail();
        $admin->update(['two_factor_secret' => 'test-secret', 'two_factor_confirmed_at' => now()]);
        $teacher = Teacher::where('user_id', User::where('email', 'guru@sekolah.test')->value('id'))->firstOrFail();

        $this->actingAs($admin)
            ->get('/admin/teacher-assignments')
            ->assertOk()
            ->assertSee('Tambah Ekstrakurikuler')
            ->assertSee('Nama Ekstrakurikuler / Organisasi');

        $this->actingAs($admin)->post('/admin/teacher-assignments', [
            'teacher_id' => $teacher->id,
            'assignment_type' => TeacherAssignment::TYPE_EXTRACURRICULAR,
            'activity_name' => 'Robotika',
        ])->assertRedirect();

        $this->assertDatabaseHas('teacher_assignments', [
            'teacher_id' => $teacher->id,
            'assignment_type' => TeacherAssignment::TYPE_EXTRACURRICULAR,
            'activity_name' => 'Robotika',
            'is_active' => true,
        ]);
    }

    public function test_admin_can_edit_picket_schedule(): void
    {
        $this->seed();
        $admin = User::where('email', 'admin@sekolah.test')->firstOrFail();
        $admin->update(['two_factor_secret' => 'test-secret', 'two_factor_confirmed_at' => now()]);
        $teacher = Teacher::where('user_id', User::where('email', 'guru@sekolah.test')->value('id'))->firstOrFail();

        $assignment = TeacherAssignment::create([
            'teacher_id' => $teacher->id,
            'assignment_type' => TeacherAssignment::TYPE_DUTY,
            'day_of_week' => 'Senin',
            'start_time' => '07:00',
            'end_time' => '15:00',
            'is_active' => true,
        ]);

        $this->actingAs($admin)->put("/admin/teacher-assignments/{$assignment->id}", [
            'day_of_week' => 'Selasa',
            'start_time' => '08:00',
            'end_time' => '16:00',
        ])->assertRedirect();

        $this->assertDatabaseHas('teacher_assignments', [
            'id' => $assignment->id,
            'day_of_week' => 'Selasa',
            'start_time' => '08:00',
            'end_time' => '16:00',
        ]);
    }

    public function test_admin_can_assign_multiple_teachers_to_one_picket_schedule(): void
    {
        $this->seed();
        $admin = User::where('email', 'admin@sekolah.test')->firstOrFail();
        $admin->update(['two_factor_secret' => 'test-secret', 'two_factor_confirmed_at' => now()]);
        $teachers = Teacher::query()->whereIn('user_id', User::whereIn('email', [
            'guru@sekolah.test',
            'guru2@sekolah.test',
        ])->pluck('id'))->get();

        $this->actingAs($admin)->post('/admin/teacher-assignments', [
            'assignment_type' => TeacherAssignment::TYPE_DUTY,
            'teacher_ids' => $teachers->pluck('id')->all(),
            'day_of_week' => 'Rabu',
            'start_time' => '07:00',
            'end_time' => '15:00',
        ])->assertRedirect();

        $this->assertSame(2, TeacherAssignment::query()
            ->where('assignment_type', TeacherAssignment::TYPE_DUTY)
            ->where('day_of_week', 'Rabu')
            ->count());
        foreach ($teachers as $teacher) {
            $this->assertDatabaseHas('notifications', [
                'user_id' => $teacher->user_id,
                'notification_type' => 'PICKET_SCHEDULE',
            ]);
        }
    }

    public function test_teacher_can_view_their_extracurricular_assignment(): void
    {
        $this->seed();
        $teacherUser = User::where('email', 'guru@sekolah.test')->firstOrFail();
        $teacher = Teacher::where('user_id', $teacherUser->id)->firstOrFail();
        TeacherAssignment::create([
            'teacher_id' => $teacher->id,
            'assignment_type' => TeacherAssignment::TYPE_EXTRACURRICULAR,
            'activity_name' => 'OSIS',
            'is_active' => true,
        ]);

        $this->actingAs($teacherUser)
            ->get('/guru/assignments')
            ->assertOk()
            ->assertSee('Pembina Ekstrakurikuler')
            ->assertSee('OSIS')
            ->assertSee('Wali Kelas');

        $this->actingAs($teacherUser)
            ->get('/guru/dashboard')
            ->assertOk()
            ->assertSee('Penugasan Aktif Anda')
            ->assertSee('Pembina Ekstrakurikuler: OSIS');
    }

    public function test_migration_backfills_missing_homeroom_dates_from_the_school_year(): void
    {
        $this->seed();
        $assignment = TeacherAssignment::firstOrFail();
        $assignment->update(['start_date' => null, 'end_date' => null]);
        $migration = require database_path('migrations/2026_10_18_052533_backfill_homeroom_assignment_dates.php');

        $migration->up();

        $assignment->refresh();
        $this->assertSame('2026-07-01', $assignment->start_date->toDateString());
        $this->assertSame('2027-06-30', $assignment->end_date->toDateString());
    }

    public function test_migration_fails_when_a_homeroom_assignment_has_an_invalid_school_year(): void
    {
        $this->seed();
        $assignment = TeacherAssignment::firstOrFail();
        $assignment->update(['start_date' => null, 'end_date' => null]);
        $assignment->class()->update(['academic_year' => 'Tahun 2026']);
        $migration = require database_path('migrations/2026_10_18_052533_backfill_homeroom_assignment_dates.php');

        $this->expectException(RuntimeException::class);

        $migration->up();
    }
}
