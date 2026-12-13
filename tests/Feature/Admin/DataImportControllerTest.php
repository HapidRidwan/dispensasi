<?php

namespace Tests\Feature\Admin;

use App\Models\DispensationType;
use App\Models\SchoolClass;
use App\Models\SchoolSignatory;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class DataImportControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_imports_students_using_human_readable_excel_headers(): void
    {
        $admin = $this->admin();
        $class = SchoolClass::create([
            'name' => 'XII RPL 1',
            'grade' => 'XII',
            'major' => 'RPL',
            'academic_year' => '2026/2027',
            'is_active' => true,
        ]);
        $upload = $this->xlsxUpload([
            ['Nama', 'Username', 'Password', 'Email', 'NIS', 'NISN', 'Jenis Kelamin', 'Telepon', 'Alamat', 'Kelas', 'Tahun Ajaran'],
            ['Siswa Impor', 'siswa.impor', 'password123', 'siswa.impor@sekolah.test', '99123', '0099123', 'P', '0812345678', 'Jl. Sekolah', 'XII RPL 1', '2026/2027'],
        ]);

        $response = $this->actingAs($admin)->post(route('admin.data-import.store'), [
            'dataset' => 'students',
            'file' => $upload,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status', '1 baris data berhasil diimpor.');
        $this->assertDatabaseHas('users', [
            'name' => 'Siswa Impor',
            'username' => 'siswa.impor',
            'role' => User::ROLE_SISWA,
        ]);

        $student = Student::where('nis', '99123')->firstOrFail();
        $this->assertDatabaseHas('student_enrollments', [
            'student_id' => $student->id,
            'class_id' => $class->id,
            'academic_year' => '2026/2027',
        ]);
    }

    public function test_admin_imports_teacher_account_and_profile_from_excel(): void
    {
        $admin = $this->admin();
        $upload = $this->xlsxUpload([
            ['Nama', 'Username', 'Password', 'Email', 'NIP', 'Telepon', 'Jabatan'],
            ['Guru Impor', 'guru.impor', 'password123', 'guru.impor@sekolah.test', 'NIP-991', '0812345678', 'Pembina'],
        ]);

        $this->actingAs($admin)
            ->post(route('admin.data-import.store'), [
                'dataset' => 'teachers',
                'file' => $upload,
            ])
            ->assertRedirect()
            ->assertSessionHas('status', '1 baris data berhasil diimpor.');

        $user = User::where('username', 'guru.impor')->firstOrFail();
        $this->assertSame(User::ROLE_GURU, $user->role);
        $this->assertTrue(Hash::check('password123', $user->password));
        $this->assertDatabaseHas('teachers', [
            'user_id' => $user->id,
            'nip' => 'NIP-991',
            'phone' => '0812345678',
            'position' => 'Pembina',
        ]);
    }

    public function test_invalid_student_row_rejects_the_whole_import(): void
    {
        $admin = $this->admin();
        $upload = $this->xlsxUpload([
            ['Nama', 'Username', 'Password', 'NIS'],
            ['Siswa Valid', 'siswa.valid', 'password123', '99124'],
            ['Siswa Tidak Valid', 'siswa.invalid', 'short', '99125'],
        ]);

        $response = $this->actingAs($admin)->post(route('admin.data-import.store'), [
            'dataset' => 'students',
            'file' => $upload,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('file');
        $this->assertDatabaseMissing('users', ['username' => 'siswa.valid']);
        $this->assertDatabaseMissing('students', ['nis' => '99124']);
    }

    public function test_class_import_rejects_a_major_other_than_dkv_or_rpl(): void
    {
        $admin = $this->admin();
        $upload = $this->xlsxUpload([
            ['Nama Kelas', 'Tingkat', 'Jurusan', 'Tahun Ajaran'],
            ['XII TKJ 2', 'XII', 'TKJ', '2026/2027'],
        ]);

        $this->actingAs($admin)
            ->post(route('admin.data-import.store'), [
                'dataset' => 'classes',
                'file' => $upload,
            ])
            ->assertRedirect()
            ->assertSessionHasErrors(['file' => 'Baris 2: Jurusan harus DKV atau RPL.']);

        $this->assertDatabaseMissing('classes', ['name' => 'XII TKJ 2']);
    }

    public function test_admin_imports_a_class_with_a_supported_major(): void
    {
        $admin = $this->admin();
        $upload = $this->xlsxUpload([
            ['Nama Kelas', 'Tingkat', 'Jurusan', 'Tahun Ajaran'],
            ['XII DKV 1', 'XII', 'DKV', '2026/2027'],
        ]);

        $this->actingAs($admin)
            ->post(route('admin.data-import.store'), [
                'dataset' => 'classes',
                'file' => $upload,
            ])
            ->assertRedirect()
            ->assertSessionHas('status', '1 baris data berhasil diimpor.');

        $this->assertDatabaseHas('classes', [
            'name' => 'XII DKV 1',
            'grade' => 'XII',
            'major' => 'DKV',
            'academic_year' => '2026/2027',
            'is_active' => true,
        ]);
    }

    public function test_admin_can_import_extracurricular_dispensation_type(): void
    {
        $admin = $this->admin();
        $upload = $this->xlsxUpload([
            ['Nama', 'Kategori', 'Deskripsi'],
            ['Ekstrakurikuler', 'Kegiatan', 'Pengajuan kegiatan ekstrakurikuler'],
        ]);

        $this->actingAs($admin)
            ->post(route('admin.data-import.store'), [
                'dataset' => 'dispensation-types',
                'file' => $upload,
            ])
            ->assertRedirect()
            ->assertSessionHas('status', '1 baris data berhasil diimpor.');

        $this->assertDatabaseHas('dispensation_types', [
            'name' => 'Ekstrakurikuler',
            'category' => DispensationType::CATEGORY_ACTIVITY,
            'description' => 'Pengajuan kegiatan ekstrakurikuler',
            'is_active' => true,
        ]);
    }

    public function test_non_admin_cannot_download_import_template(): void
    {
        $student = User::factory()->create(['role' => User::ROLE_SISWA]);

        $this->actingAs($student)
            ->get(route('admin.data-import.templates', 'students'))
            ->assertForbidden();
    }

    public function test_admin_import_pages_use_same_origin_urls_for_templates_and_uploads(): void
    {
        $admin = $this->admin();
        $pages = [
            'students' => '/admin/students',
            'teachers' => '/admin/teachers',
            'classes' => '/admin/classes',
            'school-signatories' => '/admin/school-signatories',
        ];

        foreach ($pages as $dataset => $path) {
            $this->actingAs($admin)
                ->get('https://portal.example'.$path)
                ->assertOk()
                ->assertSee('href="/admin/data-import/templates/'.$dataset.'"', false)
                ->assertSee('action="/admin/data-import"', false)
                ->assertSee('name="dataset" value="'.$dataset.'"', false);
        }
    }

    public function test_admin_can_download_dataset_template(): void
    {
        $admin = $this->admin();
        $templates = [
            'students' => [
                'filename' => 'template-siswa.xlsx',
                'headers' => ['Nama', 'Username', 'Password', 'Email', 'NIS', 'NISN', 'Jenis Kelamin', 'Telepon', 'Alamat', 'Kelas', 'Tahun Ajaran'],
            ],
            'teachers' => [
                'filename' => 'template-guru.xlsx',
                'headers' => ['Nama', 'Username', 'Password', 'Email', 'NIP', 'Telepon', 'Jabatan'],
            ],
            'classes' => [
                'filename' => 'template-kelas.xlsx',
                'headers' => ['Nama Kelas', 'Tingkat', 'Jurusan', 'Tahun Ajaran'],
            ],
            'school-signatories' => [
                'filename' => 'template-penandatangan.xlsx',
                'headers' => ['Jabatan', 'Nama'],
            ],
        ];

        foreach ($templates as $dataset => $template) {
            $response = $this->actingAs($admin)
                ->get(route('admin.data-import.templates', $dataset));

            $response->assertOk()
                ->assertHeader('content-disposition', 'attachment; filename='.$template['filename']);

            $content = $response->streamedContent();
            $templatePath = resource_path('data-import-templates/'.$template['filename']);
            $this->assertStringStartsWith('PK', $content);
            $this->assertSame(file_get_contents($templatePath), $content);

            $spreadsheet = IOFactory::createReader('Xlsx')->load($templatePath);
            $this->assertSame(
                $template['headers'],
                $spreadsheet->getActiveSheet()->toArray(null, true, false, false)[0],
            );
            $spreadsheet->disconnectWorksheets();
        }
    }

    public function test_admin_can_import_and_download_school_signatory_template(): void
    {
        $admin = $this->admin();
        SchoolSignatory::create([
            'position' => 'Security',
            'name' => 'Nama Security Lama',
            'is_active' => true,
        ]);
        $upload = $this->xlsxUpload([
            ['Jabatan', 'Nama'],
            ['Security', 'Rudi Petugas Keamanan'],
            ['Kepala Sekolah', 'Ahmad Kepala Sekolah'],
        ]);

        $this->actingAs($admin)
            ->post(route('admin.data-import.store'), [
                'dataset' => 'school-signatories',
                'file' => $upload,
            ])
            ->assertRedirect()
            ->assertSessionHas('status', '2 baris data berhasil diimpor.');

        $this->assertDatabaseHas('school_signatories', [
            'position' => 'Security',
            'name' => 'Rudi Petugas Keamanan',
            'is_active' => 1,
        ]);
        $this->assertDatabaseHas('school_signatories', [
            'position' => 'Kepala Sekolah',
            'name' => 'Ahmad Kepala Sekolah',
            'is_active' => 1,
        ]);
        $this->assertDatabaseMissing('school_signatories', [
            'position' => 'Security',
            'name' => 'Nama Security Lama',
        ]);

        $template = $this->actingAs($admin)
            ->get(route('admin.data-import.templates', 'school-signatories'));

        $template->assertOk();
        $template->assertHeader('content-disposition', 'attachment; filename=template-penandatangan.xlsx');
    }

    private function admin(): User
    {
        return User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
            'two_factor_secret' => 'test-secret',
            'two_factor_confirmed_at' => now(),
        ]);
    }

    /**
     * @param  array<int, array<int, string>>  $rows
     */
    private function xlsxUpload(array $rows): UploadedFile
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getActiveSheet()->fromArray($rows, null, 'A1');

        $temporaryPath = tempnam(sys_get_temp_dir(), 'data-import-');
        $xlsxPath = $temporaryPath.'.xlsx';
        unlink($temporaryPath);

        try {
            (new Xlsx($spreadsheet))->save($xlsxPath);
            $content = file_get_contents($xlsxPath);
        } finally {
            if (file_exists($xlsxPath)) {
                unlink($xlsxPath);
            }
        }

        if ($content === false) {
            throw new \RuntimeException('Unable to read generated Excel fixture.');
        }

        return UploadedFile::fake()->createWithContent('import.xlsx', $content);
    }
}
