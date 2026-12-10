<?php

namespace Tests\Feature\Admin;

use App\Models\Dispensation;
use App\Models\DispensationType;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class ReportControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_reports_separate_each_letter_kind_and_provide_combined_traffic(): void
    {
        $this->seed();
        $admin = User::where('email', 'admin@sekolah.test')->firstOrFail();
        $admin->update(['two_factor_secret' => 'test-secret', 'two_factor_confirmed_at' => now()]);

        $student = Student::where('nis', '12001')->firstOrFail();
        $teacherUser = User::where('email', 'guru@sekolah.test')->firstOrFail();
        $teacher = Teacher::where('user_id', $teacherUser->id)->firstOrFail();

        $studentType = DispensationType::where('category', DispensationType::CATEGORY_STUDENT)->firstOrFail();
        $activityType = DispensationType::where('category', DispensationType::CATEGORY_ACTIVITY)->firstOrFail();
        $teacherType = DispensationType::where('category', DispensationType::CATEGORY_TEACHER)->firstOrFail();

        $permit = Dispensation::create([
            'applicant_user_id' => $student->user_id,
            'type_id' => $studentType->id,
            'letter_kind' => Dispensation::KIND_STUDENT_PERMIT,
            'permit_direction' => 'KELUAR',
            'title' => 'Laporan Izin Pribadi A',
            'reason' => 'Sakit',
            'date_start' => now()->toDateString(),
            'status' => Dispensation::STATUS_APPROVED,
        ]);
        $permit->recipients()->create(['student_id' => $student->id, 'status' => 'PENDING']);

        $studentDispensation = Dispensation::create([
            'applicant_user_id' => $student->user_id,
            'type_id' => $activityType->id,
            'letter_kind' => Dispensation::KIND_STUDENT_DISPENSATION,
            'title' => 'Laporan Dispen Lomba B',
            'reason' => 'Lomba IT',
            'date_start' => now()->toDateString(),
            'status' => Dispensation::STATUS_APPROVED,
        ]);
        $studentDispensation->recipients()->create(['student_id' => $student->id, 'status' => 'PENDING']);

        Dispensation::create([
            'applicant_user_id' => $teacherUser->id,
            'type_id' => $teacherType->id,
            'letter_kind' => Dispensation::KIND_TEACHER_PERMIT,
            'title' => 'Laporan Izin Guru C',
            'address' => 'Sumedang',
            'missed_classes' => 'XII RPL 1',
            'reason' => 'Menjenguk keluarga',
            'date_start' => now()->toDateString(),
            'status' => Dispensation::STATUS_APPROVED,
        ]);

        $duty = Dispensation::create([
            'applicant_user_id' => $teacherUser->id,
            'type_id' => $activityType->id,
            'letter_kind' => Dispensation::KIND_TEACHER_DUTY,
            'title' => 'Laporan Surat Tugas D',
            'reason' => 'Mendampingi lomba',
            'date_start' => now()->toDateString(),
            'status' => Dispensation::STATUS_APPROVED,
        ]);
        $duty->responsibles()->create(['teacher_id' => $teacher->id, 'responsibility_type' => 'PENANGGUNG_JAWAB']);
        $duty->recipients()->create(['student_id' => $student->id, 'status' => 'PENDING']);

        // Trafik gabungan menampilkan keempat item
        $this->actingAs($admin)->get('/admin/reports?tab=traffic')
            ->assertOk()
            ->assertSee('Grafik Trafik Gabungan')
            ->assertSee('Laporan Izin Pribadi A')
            ->assertSee('Laporan Dispen Lomba B')
            ->assertSee('Laporan Izin Guru C')
            ->assertSee('Laporan Surat Tugas D');

        // Tab Laporan Izin Siswa hanya menampilkan Izin Siswa
        $this->actingAs($admin)->get('/admin/reports?tab=student-permit')
            ->assertOk()
            ->assertSee('Laporan Izin Pribadi A')
            ->assertDontSee('Laporan Dispen Lomba B')
            ->assertDontSee('Laporan Izin Guru C')
            ->assertDontSee('Laporan Surat Tugas D');

        // Tab Laporan Dispensasi Siswa hanya menampilkan Dispensasi Siswa
        $this->actingAs($admin)->get('/admin/reports?tab=student-dispensation')
            ->assertOk()
            ->assertSee('Laporan Dispen Lomba B')
            ->assertDontSee('Laporan Izin Pribadi A')
            ->assertDontSee('Laporan Izin Guru C')
            ->assertDontSee('Laporan Surat Tugas D');

        // Tab Laporan Dispensasi Guru hanya menampilkan Dispensasi Guru
        $this->actingAs($admin)->get('/admin/reports?tab=teacher-permit')
            ->assertOk()
            ->assertSee('Laporan Izin Guru C')
            ->assertDontSee('Laporan Izin Pribadi A')
            ->assertDontSee('Laporan Dispen Lomba B')
            ->assertDontSee('Laporan Surat Tugas D');

        // Tab Laporan Surat Tugas hanya menampilkan Surat Tugas
        $this->actingAs($admin)->get('/admin/reports?tab=teacher-duty')
            ->assertOk()
            ->assertSee('Laporan Surat Tugas D')
            ->assertDontSee('Laporan Izin Pribadi A')
            ->assertDontSee('Laporan Dispen Lomba B')
            ->assertDontSee('Laporan Izin Guru C');

        // Cetak & Ekspor Excel untuk tab terpisah
        $this->actingAs($admin)->get('/admin/reports/print?tab=student-permit')
            ->assertOk()
            ->assertSee('Laporan Izin Pribadi A')
            ->assertDontSee('Laporan Dispen Lomba B');

        $response = $this->actingAs($admin)->get('/admin/reports/export?tab=teacher-permit');
        $response->assertOk()->assertDownload();
        $exportPath = $response->baseResponse->getFile()->getPathname();

        try {
            file_put_contents($exportPath, $response->streamedContent());
            $workbook = IOFactory::load($exportPath);
            $sheet = $workbook->getActiveSheet();

            $this->assertSame('Laporan Izin Guru C', $sheet->getCell('D2')->getValue());
            $this->assertNull($sheet->getCell('D3')->getValue());
        } finally {
            if (is_file($exportPath)) {
                unlink($exportPath);
            }
        }

        $dashboardResponse = $this->actingAs($admin)->get('/admin/dashboard/export');
        $dashboardResponse->assertOk()->assertDownload();
        $dashboardExportPath = $dashboardResponse->baseResponse->getFile()->getPathname();

        try {
            $dashboardWorkbook = IOFactory::load($dashboardExportPath);
            $this->assertNotNull($dashboardWorkbook->getSheetByName('Ringkasan Analitik'));
        } finally {
            if (is_file($dashboardExportPath)) {
                unlink($dashboardExportPath);
            }
        }
    }

    public function test_non_admin_cannot_access_report_print_or_export(): void
    {
        $this->seed();
        $guru = User::where('email', 'guru@sekolah.test')->firstOrFail();

        $this->actingAs($guru)->get('/admin/reports')->assertForbidden();
        $this->actingAs($guru)->get('/admin/reports/print')->assertForbidden();
        $this->actingAs($guru)->get('/admin/reports/export')->assertForbidden();
    }
}
