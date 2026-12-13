<?php

namespace Tests\Feature;

use App\Models\Dispensation;
use App\Models\DispensationType;
use App\Models\Notification;
use App\Models\SchoolSignatory;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TeacherAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class DispensationFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_siswa_can_create_own_personal_permit(): void
    {
        $siswa = User::where('email', 'siswa@sekolah.test')->firstOrFail();
        $type = DispensationType::where('category', DispensationType::CATEGORY_STUDENT)->firstOrFail();

        $this->actingAs($siswa)->post('/siswa/dispensations', [
            'type_id' => $type->id,
            'permit_direction' => 'KELUAR',
            'title' => 'Sakit',
            'date_start' => now()->toDateString(),
        ])->assertRedirect();

        $dispensation = Dispensation::where('title', 'Sakit')->firstOrFail();
        $this->assertDatabaseHas('dispensations', [
            'id' => $dispensation->id,
            'title' => 'Sakit',
            'letter_kind' => Dispensation::KIND_STUDENT_PERMIT,
            'status' => Dispensation::STATUS_SUBMITTED,
            'reason' => null,
        ]);

        // Notifikasi ke guru wali kelas
        $guru = User::where('email', 'guru@sekolah.test')->firstOrFail();
        $this->assertDatabaseHas('notifications', ['user_id' => $guru->id]);
    }

    public function test_siswa_personal_permit_always_uses_own_student(): void
    {
        $siswa = User::where('email', 'siswa@sekolah.test')->firstOrFail();
        $other = Student::where('user_id', '!=', $siswa->id)->firstOrFail();
        $type = DispensationType::where('category', DispensationType::CATEGORY_STUDENT)->firstOrFail();

        $this->actingAs($siswa)->post('/siswa/dispensations', [
            'type_id' => $type->id,
            'title' => 'Coba',
            'reason' => 'X',
            'date_start' => now()->toDateString(),
            'student_ids' => [$other->id],
        ]);

        $d = Dispensation::latest()->firstOrFail();
        $this->assertEquals([$siswa->student->id], $d->recipients()->pluck('student_id')->all());
    }

    public function test_guru_verifies_student_permit_and_guru_piket_confirms_and_prints_with_scheduled_teacher(): void
    {
        $siswa = User::where('email', 'siswa@sekolah.test')->firstOrFail();
        $guru = User::where('email', 'guru@sekolah.test')->firstOrFail();
        $guruPiket = User::where('role', User::ROLE_GURU_PIKET)->firstOrFail();
        $teacher = Teacher::where('user_id', $guru->id)->firstOrFail();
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

        $this->actingAs($siswa)->post('/siswa/dispensations', [
            'type_id' => $type->id,
            'permit_direction' => 'KELUAR',
            'title' => 'Izin Keluarga',
            'reason' => 'Urusan keluarga mendadak',
            'date_start' => now()->toDateString(),
        ]);

        $d = Dispensation::latest()->firstOrFail();
        $this->actingAs($siswa)->get(route('dispensations.print', $d))->assertNotFound();

        $this->actingAs($guru)->post("/guru/dispensations/{$d->id}/verify", ['approved' => true])
            ->assertRedirect();

        $this->assertEquals(Dispensation::STATUS_TEACHER_VERIFIED, $d->fresh()->status);
        $this->assertDatabaseHas('notifications', ['user_id' => $guruPiket->id, 'dispensation_id' => $d->id]);

        // Tata Usaha tidak mengonfirmasi surat izin pribadi siswa
        $admin = User::where('email', 'admin@sekolah.test')->firstOrFail();
        $admin->update(['two_factor_secret' => 'test-secret', 'two_factor_confirmed_at' => now()]);
        $this->actingAs($admin)->post("/admin/dispensations/{$d->id}/approve", ['notes' => 'OK'])
            ->assertForbidden();

        // Guru Piket mengonfirmasi dan mencetak
        $this->actingAs($guruPiket)->post(route('piket.permits.confirm', $d), [
            'approved' => 1,
        ])
            ->assertRedirect();

        $d->refresh();
        $this->assertEquals(Dispensation::STATUS_APPROVED, $d->status);
        $this->assertSame($assignment->id, $d->picket_assignment_id);
        $this->assertDatabaseHas('dispensation_logs', ['dispensation_id' => $d->id, 'new_status' => Dispensation::STATUS_APPROVED]);

        SchoolSignatory::updateOrCreate(
            ['position' => 'Security'],
            ['name' => 'Rudi Petugas Keamanan', 'is_active' => true]
        );
        $this->actingAs($siswa)
            ->get(route('dispensations.print', $d))
            ->assertOk()
            ->assertSee('Rudi Petugas Keamanan')
            ->assertSee('Security');

        $this->flushSession();
        $download = $this->actingAs($guruPiket)->get(route('dispensations.download', $d));
        $download->assertDownload();
        $this->assertStringStartsWith('%PDF', $download->getContent());
        $this->assertSame(1, preg_match('/\/MediaBox\s+\[0\.000\s+0\.000\s+419\.\d+\s+595\.\d+\]/', $download->getContent()));

        $this->flushSession();
        $this->actingAs($guruPiket)
            ->get(route('dispensations.print', $d))
            ->assertOk()
            ->assertSee('KETERANGAN IZIN')
            ->assertSee('<table class="school-header">', false)
            ->assertSee('<td class="logo-cell">', false)
            ->assertSee('<table class="fields">', false)
            ->assertSee('<td class="label">', false)
            ->assertSee('<td class="separator">:', false)
            ->assertSee('Judul / Keperluan')
            ->assertSee('Izin Keluarga')
            ->assertSee('<table class="signature-row">', false)
            ->assertSee('Rudi Petugas Keamanan')
            ->assertSee($guruPiket->name)
            ->assertSee('KELUAR');

        $this->flushSession();
        $this->actingAs($siswa)
            ->get(route('dispensations.print', $d))
            ->assertOk()
            ->assertSee('KETERANGAN IZIN')
            ->assertSee('Rudi Petugas Keamanan')
            ->assertSee($guruPiket->name);
    }

    public function test_picket_and_admin_rejection_require_reason(): void
    {
        $siswa = User::where('email', 'siswa@sekolah.test')->firstOrFail();
        $guru = User::where('email', 'guru@sekolah.test')->firstOrFail();
        $guruPiket = User::where('role', User::ROLE_GURU_PIKET)->firstOrFail();
        $studentType = DispensationType::where('category', DispensationType::CATEGORY_STUDENT)->firstOrFail();

        $this->actingAs($siswa)->post('/siswa/dispensations', [
            'type_id' => $studentType->id, 'title' => 'Izin', 'reason' => 'X', 'date_start' => now()->toDateString(),
        ]);

        $permit = Dispensation::latest()->firstOrFail();
        $this->actingAs($guru)->post("/guru/dispensations/{$permit->id}/verify", ['approved' => true]);

        $this->actingAs($guruPiket)->post(route('piket.permits.confirm', $permit), ['approved' => 0])
            ->assertSessionHasErrors('notes');

        $activityType = DispensationType::where('category', DispensationType::CATEGORY_ACTIVITY)->firstOrFail();
        $teacher = Teacher::where('user_id', User::where('email', 'guru@sekolah.test')->value('id'))->firstOrFail();
        TeacherAssignment::create([
            'teacher_id' => $teacher->id,
            'assignment_type' => TeacherAssignment::TYPE_EXTRACURRICULAR,
            'activity_name' => $activityType->name,
            'is_active' => true,
        ]);
        $this->actingAs($siswa)->post('/siswa/student-dispensations', [
            'type_id' => $activityType->id, 'title' => 'Lomba', 'reason' => 'Ikut lomba', 'date_start' => now()->toDateString(),
        ]);
        $dispensation = Dispensation::where('title', 'Lomba')->firstOrFail();
        $this->actingAs($guru)->post("/guru/dispensations/{$dispensation->id}/verify", ['approved' => true]);

        $admin = User::where('email', 'admin@sekolah.test')->firstOrFail();
        $admin->update(['two_factor_secret' => 'test-secret', 'two_factor_confirmed_at' => now()]);

        $this->actingAs($admin)->post("/admin/dispensations/{$dispensation->id}/reject", [])
            ->assertSessionHasErrors('notes');
    }

    public function test_guru_created_student_permit_is_automatically_confirmed_and_sent_to_picket(): void
    {
        $guru = User::where('email', 'guru@sekolah.test')->firstOrFail();
        $guruPiket = User::where('role', User::ROLE_GURU_PIKET)->firstOrFail();
        $type = DispensationType::where('category', DispensationType::CATEGORY_STUDENT)->firstOrFail();
        $students = Student::limit(1)->pluck('id');

        $this->actingAs($guru)->post('/guru/dispensations', [
            'type_id' => $type->id,
            'permit_direction' => 'KELUAR',
            'title' => 'Izin Rombel',
            'reason' => 'Keperluan mendadak',
            'date_start' => now()->toDateString(),
            'student_ids' => $students->all(),
        ])->assertRedirect();

        $d = Dispensation::latest()->firstOrFail();
        $this->assertEquals(Dispensation::KIND_STUDENT_PERMIT, $d->letter_kind);
        $this->assertEquals(Dispensation::STATUS_TEACHER_VERIFIED, $d->status);
        $this->assertCount(1, $d->recipients);
        $this->assertDatabaseHas('dispensation_approvals', [
            'dispensation_id' => $d->id,
            'reviewer_id' => $guru->id,
            'stage' => 'GURU',
            'status' => 'APPROVED',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $guruPiket->id,
            'dispensation_id' => $d->id,
        ]);
    }

    public function test_guru_cannot_create_a_personal_permit_for_multiple_students(): void
    {
        $guru = User::where('email', 'guru@sekolah.test')->firstOrFail();
        $type = DispensationType::where('category', DispensationType::CATEGORY_STUDENT)->firstOrFail();

        $this->actingAs($guru)->post('/guru/dispensations', [
            'type_id' => $type->id,
            'permit_direction' => 'KELUAR',
            'title' => 'Izin Banyak Siswa',
            'date_start' => now()->toDateString(),
            'student_ids' => Student::limit(2)->pluck('id')->all(),
        ])->assertSessionHasErrors('student_ids');

        $this->assertDatabaseMissing('dispensations', ['title' => 'Izin Banyak Siswa']);
    }

    public function test_admin_can_add_an_activity_category_and_create_an_approved_student_dispensation(): void
    {
        $admin = User::where('email', 'admin@sekolah.test')->firstOrFail();
        $admin->update(['two_factor_secret' => 'test-secret', 'two_factor_confirmed_at' => now()]);
        $student = Student::where('nis', '12001')->firstOrFail();
        $studentUser = $student->user;

        $this->actingAs($admin)->post('/admin/dispensation-types', [
            'name' => 'Kejuaraan Khusus',
            'category' => DispensationType::CATEGORY_ACTIVITY,
            'description' => 'Kategori dispensasi kegiatan tambahan.',
        ])->assertRedirect();

        $type = DispensationType::where('name', 'Kejuaraan Khusus')->firstOrFail();
        $mentor = Teacher::where('user_id', User::where('email', 'guru2@sekolah.test')->value('id'))->firstOrFail();
        TeacherAssignment::create([
            'teacher_id' => $mentor->id,
            'assignment_type' => TeacherAssignment::TYPE_EXTRACURRICULAR,
            'activity_name' => 'Pembimbing Lomba',
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('dispensation_types', [
            'id' => $type->id,
            'category' => DispensationType::CATEGORY_ACTIVITY,
            'is_active' => true,
        ]);

        $this->actingAs($admin)->get('/admin/dispensations/create')->assertOk()->assertSee('Kejuaraan Khusus');
        $response = $this->actingAs($admin)->post('/admin/dispensations', [
            'type_id' => $type->id,
            'title' => 'Dispensasi Lomba Khusus',
            'reason' => 'Mengikuti kejuaraan sekolah.',
            'date_start' => now()->toDateString(),
            'student_ids' => [$student->id],
            'responsible_teacher_id' => $mentor->id,
        ]);

        $dispensation = Dispensation::where('title', 'Dispensasi Lomba Khusus')->firstOrFail();

        $response->assertRedirect(route('admin.dispensations.show', $dispensation));
        $this->assertDatabaseHas('dispensations', [
            'id' => $dispensation->id,
            'applicant_user_id' => $admin->id,
            'type_id' => $type->id,
            'letter_kind' => Dispensation::KIND_STUDENT_DISPENSATION,
            'status' => Dispensation::STATUS_APPROVED,
        ]);
        $this->assertDatabaseHas('dispensation_recipients', [
            'dispensation_id' => $dispensation->id,
            'student_id' => $student->id,
        ]);
        $this->assertDatabaseHas('dispensation_approvals', [
            'dispensation_id' => $dispensation->id,
            'reviewer_id' => $admin->id,
            'stage' => 'ADMIN',
            'status' => 'APPROVED',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $studentUser->id,
            'dispensation_id' => $dispensation->id,
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $mentor->user_id,
            'dispensation_id' => $dispensation->id,
        ]);

        $this->actingAs($mentor->user)->get('/guru/dispensations')->assertOk()->assertSee('Dispensasi Lomba Khusus');
        $this->actingAs($studentUser)->get('/siswa/dispensations')->assertOk()->assertSee('Dispensasi Lomba Khusus');
        $this->actingAs($studentUser)->get('/siswa/dashboard')->assertOk()->assertSee('Dispensasi Lomba Khusus');
    }

    public function test_admin_can_add_an_extracurricular_subtype_and_students_can_select_it(): void
    {
        $admin = User::where('email', 'admin@sekolah.test')->firstOrFail();
        $admin->update(['two_factor_secret' => 'test-secret', 'two_factor_confirmed_at' => now()]);
        $student = User::where('email', 'siswa@sekolah.test')->firstOrFail();
        $extracurricularType = DispensationType::query()
            ->where('category', DispensationType::CATEGORY_ACTIVITY)
            ->whereNull('parent_id')
            ->whereRaw('LOWER(name) = ?', ['ekstrakurikuler'])
            ->firstOrFail();

        $this->actingAs($admin)->post(route('admin.dispensation-types.store'), [
            'name' => 'Robotik',
            'category' => DispensationType::CATEGORY_ACTIVITY,
            'parent_id' => $extracurricularType->id,
        ])->assertRedirect();

        $subtype = DispensationType::where('name', 'Robotik')->firstOrFail();
        $this->assertDatabaseHas('dispensation_types', [
            'name' => 'Robotik',
            'category' => DispensationType::CATEGORY_ACTIVITY,
            'parent_id' => $extracurricularType->id,
        ]);

        $this->actingAs($admin)->put(route('admin.dispensation-types.update', $subtype), [
            'name' => 'Robotik',
            'category' => DispensationType::CATEGORY_STUDENT,
        ])->assertSessionHasErrors('parent_id');

        $this->assertSame(DispensationType::CATEGORY_ACTIVITY, $subtype->fresh()->category);

        $this->actingAs($student)
            ->get(route('siswa.student-dispensations.create'))
            ->assertOk()
            ->assertSee('Robotik');
    }

    public function test_admin_cannot_create_a_student_dispensation_with_a_personal_permit_type(): void
    {
        $admin = User::where('email', 'admin@sekolah.test')->firstOrFail();
        $admin->update(['two_factor_secret' => 'test-secret', 'two_factor_confirmed_at' => now()]);
        $permitType = DispensationType::where('category', DispensationType::CATEGORY_STUDENT)->firstOrFail();
        $student = Student::firstOrFail();

        $this->actingAs($admin)->post('/admin/dispensations', [
            'type_id' => $permitType->id,
            'title' => 'Jenis Tidak Sesuai',
            'reason' => 'Alasan.',
            'date_start' => now()->toDateString(),
            'student_ids' => [$student->id],
        ])->assertSessionHasErrors('type_id');

        $this->assertDatabaseMissing('dispensations', ['title' => 'Jenis Tidak Sesuai']);
    }

    public function test_admin_can_create_and_approve_a_formal_activity_for_students_and_teacher(): void
    {
        $admin = User::where('email', 'admin@sekolah.test')->firstOrFail();
        $admin->update(['two_factor_secret' => 'test-secret', 'two_factor_confirmed_at' => now()]);
        $type = DispensationType::where('category', DispensationType::CATEGORY_ACTIVITY)->firstOrFail();
        $student = Student::where('nis', '12001')->firstOrFail();
        $teacher = Teacher::where('user_id', User::where('email', 'guru@sekolah.test')->value('id'))->firstOrFail();

        $this->actingAs($admin)->get('/admin/activities/create')->assertOk();
        $response = $this->actingAs($admin)->post('/admin/activities', [
            'type_id' => $type->id,
            'title' => 'Acara Formal Admin',
            'reason' => 'Mengikuti kegiatan resmi sekolah.',
            'date_start' => now()->toDateString(),
            'student_ids' => [$student->id],
            'responsibles' => [
                ['teacher_id' => $teacher->id, 'responsibility_type' => 'PENANGGUNG_JAWAB'],
            ],
        ]);
        $dispensation = Dispensation::where('title', 'Acara Formal Admin')->firstOrFail();

        $response->assertRedirect(route('admin.dispensations.show', $dispensation));
        $this->assertDatabaseHas('dispensations', [
            'id' => $dispensation->id,
            'type_id' => $type->id,
            'letter_kind' => Dispensation::KIND_TEACHER_DUTY,
            'status' => Dispensation::STATUS_APPROVED,
        ]);
        $this->assertDatabaseHas('dispensation_approvals', [
            'dispensation_id' => $dispensation->id,
            'reviewer_id' => $admin->id,
            'stage' => 'ADMIN',
            'status' => 'APPROVED',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $student->user_id,
            'dispensation_id' => $dispensation->id,
            'notification_type' => 'ACTIVITY',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $teacher->user_id,
            'dispensation_id' => $dispensation->id,
            'notification_type' => 'ACTIVITY',
        ]);
    }

    public function test_guru_can_create_formal_activity_with_cross_class_students_and_responsible(): void
    {
        $guru = User::where('email', 'guru@sekolah.test')->firstOrFail();
        $type = DispensationType::where('category', 'ACTIVITY')->firstOrFail();
        $students = Student::limit(4)->pluck('id')->all();
        $otherTeacherUser = User::where('email', 'guru2@sekolah.test')->firstOrFail();
        $otherTeacher = Teacher::where('user_id', $otherTeacherUser->id)->firstOrFail();
        $additionalSignatory = SchoolSignatory::create([
            'position' => 'Wakil Kepala Sekolah',
            'name' => 'Dewi Lestari',
            'is_active' => true,
        ]);

        $response = $this->actingAs($guru)->post('/guru/activities', [
            'type_id' => $type->id,
            'title' => 'Lomba Robotik',
            'reason' => 'Kompetisi',
            'date_start' => now()->toDateString(),
            'student_ids' => $students,
            'signatory_ids' => [$additionalSignatory->id],
            'responsibles' => [
                ['teacher_id' => $guru->teacher->id, 'responsibility_type' => 'PENANGGUNG_JAWAB'],
                ['teacher_id' => $otherTeacher->id, 'responsibility_type' => 'PEMBIMBING'],
            ],
        ]);

        $d = Dispensation::latest()->firstOrFail();
        $response->assertRedirect(route('guru.activities.show', $d));
        $this->assertCount(4, $d->recipients);
        $this->assertCount(2, $d->responsibles);
        $this->assertEquals(Dispensation::KIND_TEACHER_DUTY, $d->letter_kind);
        $this->assertEquals('ADMIN_REVIEW', $d->status);
        $this->actingAs($guru)->get('/guru/activities')->assertOk()->assertSee('Lomba Robotik');

        // Tata Usaha menyetujui -> semua siswa & guru pembimbing menerima notifikasi dan siswa bisa mencetak surat dispensasi perorangan
        $admin = User::where('email', 'admin@sekolah.test')->firstOrFail();
        $admin->update(['two_factor_secret' => 'test-secret', 'two_factor_confirmed_at' => now()]);
        $this->actingAs($admin)->post("/admin/dispensations/{$d->id}/approve", []);

        $this->assertDatabaseHas('notifications', ['user_id' => $otherTeacherUser->id, 'dispensation_id' => $d->id]);
        foreach ($students as $sid) {
            $student = Student::findOrFail($sid);
            $this->assertDatabaseHas('notifications', ['user_id' => $student->user_id, 'dispensation_id' => $d->id]);
        }

        // Cetak Surat Tugas oleh Guru: menampilkan SURAT TUGAS + LAMPIRAN DAFTAR SISWA PESERTA
        $this->flushSession();
        $this->actingAs($guru)->get(route('dispensations.print', $d))
            ->assertOk()
            ->assertSee('SURAT TUGAS')
            ->assertSee('LAMPIRAN DAFTAR SISWA PESERTA')
            ->assertSee('class="signatures columns-3"', false)
            ->assertSee('<tr><td>Nomor Surat Tugas</td><td>:</td><td><strong>', false)
            ->assertDontSee('<p>Nomor Surat Tugas:', false)
            ->assertSee('Penanggung Jawab')
            ->assertSee('Pembimbing')
            ->assertSee($guru->name)
            ->assertSee($otherTeacherUser->name)
            ->assertSee('Dewi Lestari')
            ->assertDontSee('Peran Tugas');

        $onePixelPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a0c8AAAAASUVORK5CYII=');
        $download = $this->actingAs($guru)->post(route('dispensations.download', $d), [
            'left_logo' => UploadedFile::fake()->createWithContent('school.png', $onePixelPng),
            'letterhead_name' => 'YAYASAN UJI',
            'letterhead_school' => 'SMK UJI',
            'letterhead_address' => 'Alamat sekolah uji',
        ]);
        $download->assertDownload();
        $this->assertStringStartsWith('%PDF', $download->getContent());
        $this->assertSame(1, preg_match('/\/MediaBox\s+\[0\.000\s+0\.000\s+595\.\d+\s+841\.\d+\]/', $download->getContent()));

        $this->actingAs($guru)
            ->from(route('dispensations.print', $d))
            ->post(route('dispensations.download', $d), [
                'left_logo' => UploadedFile::fake()->create('invalid.txt', 10, 'text/plain'),
                'letterhead_name' => 'YAYASAN UJI',
                'letterhead_school' => 'SMK UJI',
                'letterhead_address' => 'Alamat sekolah uji',
            ])
            ->assertSessionHasErrors('left_logo');

        // Cetak oleh salah satu Siswa: tampil sebagai Surat Dispensasi Perorangan siswa tersebut
        $targetStudent = Student::where('nis', '12004')->firstOrFail();
        $this->flushSession();
        $this->actingAs($targetStudent->user)->get(route('dispensations.print', $d))
            ->assertOk()
            ->assertSee('Dispensasi Kegiatan Siswa')
            ->assertSee($targetStudent->user->name)
            ->assertDontSee('LAMPIRAN DAFTAR SISWA PESERTA');
    }

    public function test_guru_surat_tugas_form_shows_validation_errors_and_only_current_student_picker(): void
    {
        $guru = User::where('email', 'guru@sekolah.test')->firstOrFail();

        $response = $this->actingAs($guru)
            ->from(route('guru.activities.create'))
            ->followingRedirects()
            ->post('/guru/activities', []);

        $response
            ->assertOk()
            ->assertSee('Surat tugas belum terkirim')
            ->assertSee('Jenis Kegiatan')
            ->assertDontSee('x-model="q"', false)
            ->assertDontSee('selected.push(s)', false);
    }

    public function test_homeroom_teacher_found_via_enrollment(): void
    {
        $siswa = User::where('email', 'siswa@sekolah.test')->firstOrFail();
        $guru = User::where('email', 'guru@sekolah.test')->firstOrFail();

        $classId = $siswa->student->enrollments()->where('is_active', true)->first()->class_id;
        $this->assertTrue(
            TeacherAssignment::where('assignment_type', 'HOMEROOM')->where('class_id', $classId)->where('teacher_id', $guru->teacher->id)->exists()
        );
    }

    public function test_notifications_created_for_correct_receivers(): void
    {
        $siswa = User::where('email', 'siswa@sekolah.test')->firstOrFail();
        $type = DispensationType::where('category', 'STUDENT')->firstOrFail();

        $this->actingAs($siswa)->post('/siswa/dispensations', [
            'type_id' => $type->id, 'title' => 'N', 'reason' => 'R', 'date_start' => now()->toDateString(),
        ]);

        $this->assertTrue(Notification::whereNotNull('user_id')->where('notification_type', 'DISPENSATION')->exists());
    }

    public function test_audit_log_created_on_status_changes(): void
    {
        $siswa = User::where('email', 'siswa@sekolah.test')->firstOrFail();
        $type = DispensationType::where('category', 'STUDENT')->firstOrFail();

        $this->actingAs($siswa)->post('/siswa/dispensations', [
            'type_id' => $type->id, 'title' => 'L', 'reason' => 'R', 'date_start' => now()->toDateString(),
        ]);

        $d = Dispensation::latest()->firstOrFail();
        $this->assertDatabaseHas('dispensation_logs', ['dispensation_id' => $d->id, 'action' => 'CREATED']);
    }

    public function test_siswa_can_submit_a_custom_permit_type(): void
    {
        $siswa = User::where('email', 'siswa@sekolah.test')->firstOrFail();
        $type = DispensationType::where('category', DispensationType::CATEGORY_STUDENT)
            ->whereRaw('LOWER(name) = ?', ['lainnya'])
            ->firstOrFail();

        $response = $this->actingAs($siswa)->post('/siswa/dispensations', [
            'type_id' => $type->id,
            'other_type' => 'Keperluan mendesak',
            'title' => 'Permohonan khusus',
            'reason' => 'Ada kebutuhan di luar daftar.',
            'date_start' => now()->toDateString(),
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('dispensations', [
            'title' => 'Permohonan khusus',
            'type_id' => $type->id,
            'other_type' => 'Keperluan mendesak',
        ]);
    }

    public function test_siswa_must_name_a_custom_permit_type(): void
    {
        $siswa = User::where('email', 'siswa@sekolah.test')->firstOrFail();
        $type = DispensationType::where('category', DispensationType::CATEGORY_STUDENT)
            ->whereRaw('LOWER(name) = ?', ['lainnya'])
            ->firstOrFail();

        $this->actingAs($siswa)->post('/siswa/dispensations', [
            'type_id' => $type->id,
            'title' => 'Permohonan khusus tanpa nama',
            'reason' => 'Alasan.',
            'date_start' => now()->toDateString(),
        ])->assertSessionHasErrors('other_type');

        $this->assertDatabaseMissing('dispensations', ['title' => 'Permohonan khusus tanpa nama']);
    }

    public function test_guru_can_submit_an_activity_with_a_custom_type(): void
    {
        $guru = User::where('email', 'guru@sekolah.test')->firstOrFail();
        $type = DispensationType::where('category', DispensationType::CATEGORY_ACTIVITY)
            ->whereRaw('LOWER(name) = ?', ['lainnya'])
            ->firstOrFail();
        $student = Student::firstOrFail();

        $response = $this->actingAs($guru)->post('/guru/activities', [
            'type_id' => $type->id,
            'other_type' => 'Olimpiade sains',
            'title' => 'Olimpiade',
            'reason' => 'Mengikuti perlombaan.',
            'date_start' => now()->toDateString(),
            'student_ids' => [$student->id],
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('dispensations', [
            'title' => 'Olimpiade',
            'type_id' => $type->id,
            'other_type' => 'Olimpiade sains',
        ]);
    }
}
