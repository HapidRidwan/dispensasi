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

    public function test_siswa_can_submit_group_dispensation_directly_to_tata_usaha_and_print_official_letter(): void
    {
        $siswa = User::where('email', 'siswa@sekolah.test')->firstOrFail();
        $teammate = Student::where('nis', '12002')->firstOrFail();
        $admin = User::where('email', 'admin@sekolah.test')->firstOrFail();
        $admin->update(['two_factor_secret' => 'test-secret', 'two_factor_confirmed_at' => now()]);
        $guru = User::where('email', 'guru@sekolah.test')->firstOrFail();
        $mentor = Teacher::where('user_id', User::where('email', 'guru2@sekolah.test')->value('id'))->firstOrFail();
        $guruPiket = User::where('role', User::ROLE_GURU_PIKET)->firstOrFail();
        $activityType = DispensationType::where('category', DispensationType::CATEGORY_ACTIVITY)->firstOrFail();
        TeacherAssignment::create([
            'teacher_id' => $mentor->id,
            'assignment_type' => TeacherAssignment::TYPE_EXTRACURRICULAR,
            'activity_name' => $activityType->name,
            'is_active' => true,
        ]);

        $this->actingAs($siswa)->get('/siswa/student-dispensations/create')->assertOk();

        $response = $this->actingAs($siswa)->post('/siswa/student-dispensations', [
            'type_id' => $activityType->id,
            'title' => 'Lomba LKS Web Tech',
            'reason' => 'Mengikuti seleksi tingkat provinsi',
            'date_start' => now()->toDateString(),
            'location' => 'SMKN 1 Sumedang',
            'destination' => 'Panitia LKS',
            'address' => 'Jl. Mayor Abdurahman No. 1',
            'student_ids' => [$teammate->id],
        ]);

        $dispensation = Dispensation::where('title', 'Lomba LKS Web Tech')->firstOrFail();
        $response->assertRedirect(route('siswa.dispensations.show', $dispensation));

        $this->assertSame(Dispensation::KIND_STUDENT_DISPENSATION, $dispensation->letter_kind);
        $this->assertSame(Dispensation::STATUS_ADMIN_REVIEW, $dispensation->status);
        $this->assertCount(2, $dispensation->recipients);
        $this->assertDatabaseHas('dispensation_responsibles', [
            'dispensation_id' => $dispensation->id,
            'teacher_id' => $mentor->id,
            'responsibility_type' => 'PEMBIMBING',
        ]);

        // Langsung ke TU: notifikasi ke TU, tidak ke Guru Piket
        $this->assertDatabaseHas('notifications', ['user_id' => $admin->id, 'dispensation_id' => $dispensation->id]);
        $this->assertDatabaseHas('notifications', ['user_id' => $mentor->user_id, 'dispensation_id' => $dispensation->id]);
        $this->assertDatabaseHas('notifications', ['user_id' => $guru->id, 'dispensation_id' => $dispensation->id]);
        $this->assertDatabaseMissing('notifications', ['user_id' => $guruPiket->id, 'dispensation_id' => $dispensation->id]);

        // Wali Kelas & Guru Piket tidak dapat memverifikasi/konfirmasi dispensasi lomba
        $this->actingAs($guru)->post("/guru/dispensations/{$dispensation->id}/verify", ['approved' => true])->assertForbidden();
        $this->actingAs($guruPiket)->post(route('piket.permits.confirm', $dispensation), ['approved' => 1])->assertForbidden();

        // TU menyetujui & menerbitkan nomor surat
        $this->actingAs($admin)->post(route('admin.dispensations.approve', $dispensation), ['notes' => 'Disetujui'])->assertRedirect();
        $this->actingAs($admin)->post(route('admin.dispensations.generate-document', $dispensation))->assertRedirect();

        $dispensation->refresh();
        $this->assertStringStartsWith('DSP/SMK/', $dispensation->document_number);

        // Kedua siswa anggota kelompok bisa mencetak surat dispensasi resmi tanpa teks OSIS hardcoded
        $this->actingAs($teammate->user)
            ->get(route('dispensations.print', $dispensation))
            ->assertOk()
            ->assertSee('Dispensasi Kegiatan Siswa')
            ->assertSee('Lomba LKS Web Tech')
            ->assertSee($teammate->user->name)
            ->assertDontSee('ORGANISASI SISWA INTRA SEKOLAH');

        $download = $this->actingAs($teammate->user)
            ->get(route('dispensations.download', $dispensation));
        $download->assertDownload();
        $this->assertStringStartsWith('%PDF', $download->getContent());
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
