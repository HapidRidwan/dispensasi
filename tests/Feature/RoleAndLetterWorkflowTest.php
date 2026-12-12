<?php

namespace Tests\Feature;

use App\Events\DispensationUpdated;
use App\Events\NotificationCreated;
use App\Events\TeacherAssignmentUpdated;
use App\Models\Dispensation;
use App\Models\DispensationType;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TeacherAssignment;
use App\Models\User;
use App\Services\DocumentService;
use Illuminate\Broadcasting\BroadcastManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class RoleAndLetterWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_siswa_submits_group_dispensation_to_pembina_then_tata_usaha_and_notifies_homeroom(): void
    {
        $siswa = User::where('email', 'siswa@sekolah.test')->firstOrFail();
        $teammate = Student::where('nis', '12002')->firstOrFail();
        $admin = User::where('email', 'admin@sekolah.test')->firstOrFail();
        $admin->update(['two_factor_secret' => 'test-secret', 'two_factor_confirmed_at' => now()]);
        $guru = User::where('email', 'guru@sekolah.test')->firstOrFail();
        $mentor = Teacher::where('user_id', User::where('email', 'guru2@sekolah.test')->value('id'))->firstOrFail();
        $guruPiket = User::where('role', User::ROLE_GURU_PIKET)->firstOrFail();
        $activityType = DispensationType::where('name', 'OSIS')->firstOrFail();
        TeacherAssignment::create([
            'teacher_id' => $mentor->id,
            'assignment_type' => TeacherAssignment::TYPE_EXTRACURRICULAR,
            'activity_name' => $activityType->name,
            'is_active' => true,
        ]);

        $this->actingAs($siswa)->get('/siswa/student-dispensations/create')->assertOk();

        $response = $this->actingAs($siswa)->post('/siswa/student-dispensations', [
            'type_id' => $activityType->id,
            'title' => 'Rapat Kerja OSIS',
            'reason' => 'Mengikuti rapat kerja tahunan',
            'date_start' => now()->toDateString(),
            'location' => 'Aula Sekolah',
            'destination' => 'OSIS SMK',
            'address' => 'Jl. Angkrek Situ No. 19',
            'student_ids' => [$teammate->id],
        ]);

        $dispensation = Dispensation::where('title', 'Rapat Kerja OSIS')->firstOrFail();
        $response->assertRedirect(route('siswa.dispensations.show', $dispensation));

        $this->assertSame(Dispensation::KIND_STUDENT_DISPENSATION, $dispensation->letter_kind);
        $this->assertSame(Dispensation::STATUS_SUBMITTED, $dispensation->status);
        $this->assertCount(2, $dispensation->recipients);
        $this->assertDatabaseHas('dispensation_responsibles', [
            'dispensation_id' => $dispensation->id,
            'teacher_id' => $mentor->id,
            'responsibility_type' => 'PEMBIMBING',
        ]);

        // Masuk ke Pembina OSIS untuk diverifikasi & Wali Kelas tetap mendapat notifikasi; belum ke TU atau Guru Piket
        $this->assertDatabaseHas('notifications', ['user_id' => $mentor->user_id, 'dispensation_id' => $dispensation->id]);
        $this->assertDatabaseHas('notifications', ['user_id' => $guru->id, 'dispensation_id' => $dispensation->id]);
        $this->assertDatabaseMissing('notifications', ['user_id' => $admin->id, 'dispensation_id' => $dispensation->id]);
        $this->assertDatabaseMissing('notifications', ['user_id' => $guruPiket->id, 'dispensation_id' => $dispensation->id]);

        // Wali Kelas (bukan Pembina), Guru Piket, & TU belum dapat memproses sebelum Pembina verifikasi
        $this->actingAs($guru)->post("/guru/dispensations/{$dispensation->id}/verify", ['approved' => true])->assertForbidden();
        $this->actingAs($guruPiket)->post(route('piket.permits.confirm', $dispensation), ['approved' => 1])->assertForbidden();
        $this->actingAs($admin)->post(route('admin.dispensations.approve', $dispensation), ['notes' => 'Disetujui'])->assertForbidden();

        // Pembina OSIS memverifikasi -> status menjadi ADMIN_REVIEW dan notifikasi masuk ke TU
        $this->actingAs($mentor->user)->post("/guru/dispensations/{$dispensation->id}/verify", [
            'approved' => true,
            'notes' => 'Diketahui Pembina OSIS',
        ])->assertRedirect();

        $dispensation->refresh();
        $this->assertSame(Dispensation::STATUS_ADMIN_REVIEW, $dispensation->status);
        $this->assertDatabaseHas('dispensation_approvals', [
            'dispensation_id' => $dispensation->id,
            'reviewer_id' => $mentor->user_id,
            'stage' => 'PEMBINA',
            'status' => 'APPROVED',
        ]);
        $this->assertDatabaseHas('notifications', ['user_id' => $admin->id, 'dispensation_id' => $dispensation->id]);

        // TU menyetujui & menerbitkan nomor surat -> siap cetak & data masuk ke akun guru terkait (Pembina & Wali Kelas)
        $this->actingAs($admin)->post(route('admin.dispensations.approve', $dispensation), ['notes' => 'Disetujui'])->assertRedirect();
        $this->actingAs($admin)->post(route('admin.dispensations.generate-document', $dispensation))->assertRedirect();

        $dispensation->refresh();
        $this->assertStringStartsWith('DSP/SMK/', $dispensation->document_number);

        $this->actingAs($guru)->get('/guru/dispensations')->assertOk()->assertSee('Rapat Kerja OSIS');
        $this->actingAs($mentor->user)->get('/guru/dispensations')->assertOk()->assertSee('Rapat Kerja OSIS');

        // Kedua siswa anggota kelompok bisa mencetak surat dispensasi resmi tanpa teks OSIS hardcoded
        $this->actingAs($teammate->user)
            ->get(route('dispensations.print', $dispensation))
            ->assertOk()
            ->assertSee('Dispensasi Kegiatan Siswa')
            ->assertSee('Rapat Kerja OSIS')
            ->assertSee($teammate->user->name)
            ->assertDontSee('ORGANISASI SISWA INTRA SEKOLAH');

        $download = $this->actingAs($teammate->user)
            ->get(route('dispensations.download', $dispensation));
        $download->assertDownload();
        $this->assertStringStartsWith('%PDF', $download->getContent());

        foreach (Student::query()->whereNotIn('id', $dispensation->recipients()->pluck('student_id'))->get() as $student) {
            $dispensation->recipients()->create([
                'student_id' => $student->id,
                'status' => 'PENDING',
            ]);
        }

        $this->flushSession();
        $groupDownload = $this->actingAs($mentor->user)
            ->get(route('dispensations.download', $dispensation));
        $groupDownload->assertDownload();
        $groupPdf = $groupDownload->getContent();
        $this->assertStringStartsWith('%PDF', $groupPdf);
        $this->assertSame(1, preg_match('/\/MediaBox\s+\[0\.000\s+0\.000\s+595\.\d+\s+841\.\d+\]/', $groupPdf));
        $this->assertSame(3, preg_match_all('/\/Type\s*\/Page\b/', $groupPdf));
    }

    public function test_siswa_can_select_any_teacher_as_mentor_for_non_extracurricular_competition(): void
    {
        $siswa = User::where('email', 'siswa@sekolah.test')->firstOrFail();
        $mentorUser = User::where('email', 'guru2@sekolah.test')->firstOrFail();
        $mentorTeacher = Teacher::where('user_id', $mentorUser->id)->firstOrFail();
        $lombaType = DispensationType::where('name', 'Lomba')->firstOrFail();

        $this->actingAs($siswa)->post('/siswa/student-dispensations', [
            'type_id' => $lombaType->id,
            'title' => 'Lomba LKS Provinsi',
            'reason' => 'Mengikuti seleksi LKS',
            'date_start' => now()->toDateString(),
            'responsible_teacher_id' => $mentorTeacher->id,
        ])->assertRedirect();

        $dispensation = Dispensation::where('title', 'Lomba LKS Provinsi')->firstOrFail();
        $this->assertSame(Dispensation::STATUS_SUBMITTED, $dispensation->status);
        $this->assertDatabaseHas('dispensation_responsibles', [
            'dispensation_id' => $dispensation->id,
            'teacher_id' => $mentorTeacher->id,
            'responsibility_type' => 'PEMBIMBING',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $mentorUser->id,
            'dispensation_id' => $dispensation->id,
        ]);
    }

    public function test_homeroom_created_activity_dispensation_requires_mentor_verification_while_mentor_created_goes_straight_to_tu(): void
    {
        $walasUser = User::where('email', 'guru@sekolah.test')->firstOrFail();
        $pembimbingUser = User::where('email', 'guru2@sekolah.test')->firstOrFail();
        $pembimbingTeacher = Teacher::where('user_id', $pembimbingUser->id)->firstOrFail();
        $admin = User::where('email', 'admin@sekolah.test')->firstOrFail();
        $student = Student::where('nis', '12001')->firstOrFail();
        $lombaType = DispensationType::where('name', 'Lomba')->firstOrFail();

        $this->actingAs($walasUser)->get('/guru/student-dispensations/create')->assertOk();

        // 1. Dibuat oleh Wali Kelas dengan memilih Guru Pembimbing lain -> menunggu verifikasi Pembimbing (SUBMITTED)
        $this->actingAs($walasUser)->post('/guru/student-dispensations', [
            'type_id' => $lombaType->id,
            'title' => 'Lomba oleh Walas',
            'reason' => 'Dispensasi lomba siswa perwalian',
            'date_start' => now()->toDateString(),
            'student_ids' => [$student->id],
            'responsible_teacher_id' => $pembimbingTeacher->id,
        ])->assertRedirect();

        $byWalas = Dispensation::where('title', 'Lomba oleh Walas')->firstOrFail();
        $this->assertSame(Dispensation::STATUS_SUBMITTED, $byWalas->status);
        $this->assertDatabaseHas('notifications', ['user_id' => $pembimbingUser->id, 'dispensation_id' => $byWalas->id]);
        $this->assertDatabaseMissing('notifications', ['user_id' => $admin->id, 'dispensation_id' => $byWalas->id]);

        // 2. Dibuat langsung oleh Guru Pembimbing sendiri -> langsung ke Tata Usaha (ADMIN_REVIEW) dan Wali Kelas tetap dinotifikasi
        $this->actingAs($pembimbingUser)->post('/guru/student-dispensations', [
            'type_id' => $lombaType->id,
            'title' => 'Lomba oleh Pembimbing',
            'reason' => 'Dispensasi lomba langsung oleh pembimbing',
            'date_start' => now()->toDateString(),
            'student_ids' => [$student->id],
            'responsible_teacher_id' => $pembimbingTeacher->id,
        ])->assertRedirect();

        $byMentor = Dispensation::where('title', 'Lomba oleh Pembimbing')->firstOrFail();
        $this->assertSame(Dispensation::STATUS_ADMIN_REVIEW, $byMentor->status);
        $this->assertDatabaseHas('dispensation_approvals', [
            'dispensation_id' => $byMentor->id,
            'reviewer_id' => $pembimbingUser->id,
            'stage' => 'PEMBINA',
            'status' => 'APPROVED',
        ]);
        $this->assertDatabaseHas('notifications', ['user_id' => $admin->id, 'dispensation_id' => $byMentor->id]);
        $this->assertDatabaseHas('notifications', ['user_id' => $walasUser->id, 'dispensation_id' => $byMentor->id]);
    }

    public function test_guru_can_submit_teacher_permit_directly_to_tata_usaha_and_print_official_letter(): void
    {
        $guru = User::where('email', 'guru@sekolah.test')->firstOrFail();
        $guruPiket = User::where('role', User::ROLE_GURU_PIKET)->firstOrFail();
        $admin = User::where('email', 'admin@sekolah.test')->firstOrFail();
        $admin->update(['two_factor_secret' => 'test-secret', 'two_factor_confirmed_at' => now()]);
        $teacherType = DispensationType::where('category', DispensationType::CATEGORY_TEACHER)->firstOrFail();

        $this->actingAs($guru)->get('/guru/teacher-permits/create')->assertOk();

        $response = $this->actingAs($guru)->post('/guru/teacher-permits', [
            'type_id' => $teacherType->id,
            'title' => 'Menjenguk Keluarga Sakit',
            'address' => 'RSUD Sumedang',
            'missed_classes' => 'XII RPL 1 (Jam 1-4)',
            'date_start' => now()->toDateString(),
            'time_start' => '08:00',
            'time_end' => '12:00',
            'reason' => 'Menjenguk orang tua yang dirawat.',
        ]);

        $permit = Dispensation::where('title', 'Menjenguk Keluarga Sakit')->firstOrFail();
        $response->assertRedirect(route('guru.teacher-permits.show', $permit));
        $this->assertSame(Dispensation::KIND_TEACHER_PERMIT, $permit->letter_kind);
        $this->assertSame(Dispensation::STATUS_ADMIN_REVIEW, $permit->status);

        // Tidak masuk ke Guru Piket, langsung ke TU
        $this->assertDatabaseHas('notifications', ['user_id' => $admin->id, 'dispensation_id' => $permit->id]);
        $this->assertDatabaseMissing('notifications', ['user_id' => $guruPiket->id, 'dispensation_id' => $permit->id]);

        $this->actingAs($admin)->post(route('admin.dispensations.approve', $permit), [])->assertRedirect();
        $this->actingAs($admin)->post(route('admin.dispensations.generate-document', $permit))->assertRedirect();

        $permit->refresh();
        $this->assertStringStartsWith('SI/SMK/', $permit->document_number);

        $this->actingAs($guru)
            ->get(route('dispensations.print', $permit))
            ->assertOk()
            ->assertSee('Surat Izin / Dispensasi Guru')
            ->assertSee('RSUD Sumedang')
            ->assertSee('XII RPL 1 (Jam 1-4)')
            ->assertSee($guru->name);
    }

    public function test_student_activity_requires_a_matching_or_selected_mentor(): void
    {
        $siswa = User::where('email', 'siswa@sekolah.test')->firstOrFail();
        $activityType = DispensationType::where('name', 'Lomba')->firstOrFail();

        $this->actingAs($siswa)->post('/siswa/student-dispensations', [
            'type_id' => $activityType->id,
            'title' => 'Lomba Tanpa Pembimbing',
            'reason' => 'Mengikuti perlombaan.',
            'date_start' => now()->toDateString(),
        ])->assertSessionHasErrors('responsible_teacher_id');

        $this->assertDatabaseMissing('dispensations', ['title' => 'Lomba Tanpa Pembimbing']);
    }

    public function test_extracurricular_dispensation_links_all_active_mentors_and_accepts_cross_class_students_without_reason(): void
    {
        $siswa = User::where('email', 'siswa@sekolah.test')->firstOrFail();
        $activityType = DispensationType::where('name', 'Ekstrakurikuler')
            ->where('category', DispensationType::CATEGORY_ACTIVITY)
            ->firstOrFail();
        $studentClassId = $siswa->student->enrollments()->where('is_active', true)->value('class_id');
        $crossClassStudent = Student::whereHas('enrollments', fn ($query) => $query
            ->where('is_active', true)
            ->where('class_id', '!=', $studentClassId))
            ->firstOrFail();
        $mentorTeachers = Teacher::whereIn(
            'user_id',
            User::whereIn('username', ['guru', 'guru2'])->pluck('id'),
        )->get();

        foreach ($mentorTeachers as $mentorTeacher) {
            TeacherAssignment::create([
                'teacher_id' => $mentorTeacher->id,
                'assignment_type' => TeacherAssignment::TYPE_EXTRACURRICULAR,
                'activity_name' => 'Teater',
                'is_active' => true,
            ]);
        }

        $this->actingAs($siswa)->post('/siswa/student-dispensations', [
            'type_id' => $activityType->id,
            'extracurricular_activity' => 'Teater',
            'title' => 'Pentas Teater',
            'date_start' => now()->toDateString(),
            'student_ids' => [$crossClassStudent->id],
        ])->assertRedirect();

        $dispensation = Dispensation::where('title', 'Pentas Teater')->firstOrFail();
        $this->assertDatabaseHas('dispensations', [
            'id' => $dispensation->id,
            'other_type' => 'Teater',
            'reason' => null,
        ]);
        $this->assertCount(2, $dispensation->recipients);
        $this->assertCount($mentorTeachers->count(), $dispensation->responsibles);

        foreach ($mentorTeachers as $mentorTeacher) {
            $this->assertDatabaseHas('notifications', [
                'user_id' => $mentorTeacher->user_id,
                'dispensation_id' => $dispensation->id,
            ]);
        }
    }

    public function test_extracurricular_dispensation_cannot_be_submitted_without_an_assigned_mentor(): void
    {
        $siswa = User::where('email', 'siswa@sekolah.test')->firstOrFail();
        $activityType = DispensationType::where('name', 'Ekstrakurikuler')
            ->where('category', DispensationType::CATEGORY_ACTIVITY)
            ->firstOrFail();

        $this->actingAs($siswa)->post('/siswa/student-dispensations', [
            'type_id' => $activityType->id,
            'extracurricular_activity' => 'Ekskul Belum Ditugaskan',
            'title' => 'Pengajuan Tanpa Pembina',
            'date_start' => now()->toDateString(),
        ])->assertSessionHasErrors('extracurricular_activity');

        $this->assertDatabaseMissing('dispensations', ['title' => 'Pengajuan Tanpa Pembina']);
    }

    public function test_tata_usaha_can_create_guru_piket_account_and_notify_scheduled_picket_teachers_via_websocket(): void
    {
        Event::fake([NotificationCreated::class, DispensationUpdated::class, TeacherAssignmentUpdated::class]);

        $admin = User::where('email', 'admin@sekolah.test')->firstOrFail();
        $admin->update(['two_factor_secret' => 'test-secret', 'two_factor_confirmed_at' => now()]);
        $teacherUser = User::where('email', 'guru2@sekolah.test')->firstOrFail();
        $teacher = Teacher::where('user_id', $teacherUser->id)->firstOrFail();

        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'Petugas Piket 2',
            'username' => 'piket2',
            'role' => User::ROLE_GURU_PIKET,
            'password' => 'password123',
        ])->assertRedirect();

        $this->assertDatabaseHas('users', ['username' => 'piket2', 'role' => User::ROLE_GURU_PIKET]);

        $this->actingAs($admin)->post('/admin/teacher-assignments', [
            'teacher_ids' => [$teacher->id],
            'assignment_type' => TeacherAssignment::TYPE_DUTY,
            'day_of_week' => 'Selasa',
            'start_time' => '07:00',
            'end_time' => '15:00',
        ])->assertRedirect();

        $this->assertDatabaseHas('notifications', [
            'user_id' => $teacherUser->id,
            'notification_type' => 'PICKET_SCHEDULE',
        ]);
        Event::assertDispatched(NotificationCreated::class);
    }

    public function test_only_guru_piket_can_subscribe_to_guru_piket_channel_and_access_piket_routes(): void
    {
        config()->set('broadcasting.default', 'pusher');
        config()->set('broadcasting.connections.pusher.key', config('broadcasting.connections.pusher.key') ?: 'test-key');
        config()->set('broadcasting.connections.pusher.secret', config('broadcasting.connections.pusher.secret') ?: 'test-secret');
        config()->set('broadcasting.connections.pusher.app_id', config('broadcasting.connections.pusher.app_id') ?: '123456');
        app(BroadcastManager::class)->forgetDrivers();
        include base_path('routes/channels.php');

        $guruPiket = User::where('role', User::ROLE_GURU_PIKET)->firstOrFail();
        $guru = User::where('email', 'guru@sekolah.test')->firstOrFail();
        $siswa = User::where('email', 'siswa@sekolah.test')->firstOrFail();

        $this->actingAs($guruPiket)->postJson('/broadcasting/auth', ['channel_name' => 'private-guru-piket', 'socket_id' => '1234.5678'])->assertOk();
        $this->actingAs($guru)->postJson('/broadcasting/auth', ['channel_name' => 'private-guru-piket', 'socket_id' => '1234.5678'])->assertForbidden();

        $this->actingAs($guruPiket)->get('/piket/dashboard')->assertOk();
        $this->actingAs($guruPiket)->get('/piket/permits')->assertOk();
        $this->actingAs($guru)->get('/piket/dashboard')->assertForbidden();
        $this->actingAs($siswa)->get('/piket/dashboard')->assertForbidden();
    }

    public function test_document_numbering_differentiates_dispensation_teacher_permit_and_duty(): void
    {
        $service = new DocumentService;

        $this->assertStringStartsWith('DSP/SMK/', $service->nextDocumentNumber(Dispensation::KIND_STUDENT_DISPENSATION));
        $this->assertStringStartsWith('SI/SMK/', $service->nextDocumentNumber(Dispensation::KIND_TEACHER_PERMIT));
        $this->assertStringStartsWith('ST/SMK/', $service->nextDocumentNumber(Dispensation::KIND_TEACHER_DUTY));
    }

    public function test_guru_piket_can_create_and_print_student_permit_directly_with_scheduled_teacher_name(): void
    {
        $guruPiket = User::where('role', User::ROLE_GURU_PIKET)->firstOrFail();
        $guru = User::where('email', 'guru@sekolah.test')->firstOrFail();
        $teacher = Teacher::where('user_id', $guru->id)->firstOrFail();
        $student = Student::where('nis', '12001')->firstOrFail();
        $type = DispensationType::where('category', DispensationType::CATEGORY_STUDENT)->firstOrFail();

        $days = [1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
        $assignment = TeacherAssignment::create([
            'teacher_id' => $teacher->id,
            'assignment_type' => TeacherAssignment::TYPE_DUTY,
            'day_of_week' => $days[now()->dayOfWeekIso],
            'start_time' => '07:00',
            'end_time' => '15:00',
            'is_active' => true,
        ]);

        $this->actingAs($guruPiket)->get('/piket/permits/create')->assertOk()->assertSee('Buat Surat Izin Siswa');

        $response = $this->actingAs($guruPiket)->post('/piket/permits', [
            'type_id' => $type->id,
            'permit_direction' => 'KELUAR',
            'title' => 'Izin Pulang Cepat',
            'reason' => 'Sakit di sekolah',
            'date_start' => now()->toDateString(),
            'time_start' => '10:00',
            'student_ids' => [$student->id],
        ]);

        $permit = Dispensation::where('title', 'Izin Pulang Cepat')->firstOrFail();
        $response->assertRedirect(route('piket.permits.show', $permit));

        $this->assertSame(Dispensation::KIND_STUDENT_PERMIT, $permit->letter_kind);
        $this->assertSame(Dispensation::STATUS_APPROVED, $permit->status);
        $this->assertSame($assignment->id, $permit->picket_assignment_id);
        $this->assertDatabaseHas('dispensation_approvals', [
            'dispensation_id' => $permit->id,
            'reviewer_id' => $guruPiket->id,
            'stage' => 'GURU_PIKET',
            'status' => 'APPROVED',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $student->user_id,
            'dispensation_id' => $permit->id,
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $guru->id,
            'dispensation_id' => $permit->id,
        ]);

        $this->actingAs($guruPiket)
            ->get(route('dispensations.print', $permit))
            ->assertOk()
            ->assertSee('KETERANGAN IZIN')
            ->assertSee($guru->name)
            ->assertSee($student->user->name);
    }

    public function test_guru_piket_cannot_create_student_permit_without_selecting_students(): void
    {
        $guruPiket = User::where('role', User::ROLE_GURU_PIKET)->firstOrFail();
        $type = DispensationType::where('category', DispensationType::CATEGORY_STUDENT)->firstOrFail();

        $this->actingAs($guruPiket)->post('/piket/permits', [
            'type_id' => $type->id,
            'permit_direction' => 'KELUAR',
            'title' => 'Tanpa Siswa',
            'reason' => 'Alasan',
            'date_start' => now()->toDateString(),
        ])->assertSessionHasErrors('student_ids');

        $this->assertDatabaseMissing('dispensations', ['title' => 'Tanpa Siswa']);
    }
}
