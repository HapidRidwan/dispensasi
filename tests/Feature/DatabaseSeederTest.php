<?php

namespace Tests\Feature;

use App\Models\DispensationType;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_all_roles_including_guru_piket_and_is_idempotent(): void
    {
        $this->seed();
        $teacherUser = User::where('username', 'guru2')->firstOrFail();
        $teacherId = Teacher::where('user_id', $teacherUser->id)->value('id');

        $this->seed();

        $this->assertDatabaseHas('users', [
            'username' => 'admin',
            'name' => 'Tata Usaha',
            'role' => User::ROLE_ADMIN,
        ]);
        $this->assertDatabaseHas('users', [
            'username' => 'piket',
            'email' => 'piket@sekolah.test',
            'role' => User::ROLE_GURU_PIKET,
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $teacherUser->id,
            'username' => 'guru2',
            'email' => 'guru2@sekolah.test',
            'role' => User::ROLE_GURU,
        ]);
        $this->assertSame(1, Teacher::where('user_id', $teacherUser->id)->count());
        $this->assertSame($teacherId, Teacher::where('user_id', $teacherUser->id)->value('id'));
        $this->assertTrue(DispensationType::where('category', DispensationType::CATEGORY_TEACHER)->exists());
    }

    public function test_seeder_creates_the_xii_rpl2_roster_and_homeroom_account_idempotently(): void
    {
        $this->seed();
        $class = SchoolClass::where('name', 'XII-RPL2')->firstOrFail();
        $homeroomUser = User::where('username', 'hasan.widianto')->firstOrFail();
        $homeroomTeacher = Teacher::where('user_id', $homeroomUser->id)->firstOrFail();
        $homeroomPasswordHash = $homeroomUser->password;
        $studentUser = User::where('username', '24251269')->firstOrFail();
        $studentPasswordHash = $studentUser->password;

        $this->seed();

        $this->assertDatabaseHas('classes', [
            'id' => $class->id,
            'grade' => 'XII',
            'major' => 'RPL',
            'academic_year' => '2026/2027',
        ]);
        $this->assertDatabaseHas('users', [
            'username' => 'hasan.widianto',
            'name' => 'Hasan Widianto, S.Kom',
            'role' => User::ROLE_GURU,
        ]);
        $this->assertFalse(Hash::check('password123', $homeroomUser->fresh()->password));
        $this->assertSame($homeroomPasswordHash, $homeroomUser->fresh()->password);
        $this->assertDatabaseHas('teacher_assignments', [
            'teacher_id' => $homeroomTeacher->id,
            'class_id' => $class->id,
            'assignment_type' => 'HOMEROOM',
        ]);
        $this->assertSame(33, Student::whereHas('enrollments', fn ($query) => $query
            ->where('class_id', $class->id)
            ->where('academic_year', '2026/2027'))->count());
        $this->assertDatabaseHas('students', ['nis' => '24251269']);
        $this->assertDatabaseHas('students', ['nis' => '24251299']);
        $studentUser->refresh();
        $this->assertSame('ADITYA RAMDANI', $studentUser->name);
        $this->assertFalse(Hash::check('password123', $studentUser->password));
        $this->assertSame($studentPasswordHash, $studentUser->password);
    }

    public function test_seeder_saves_unique_passwords_for_all_accounts_in_private_local_storage(): void
    {
        Storage::fake('local');
        $this->app->detectEnvironment(fn (): string => 'local');

        try {
            $this->artisan('db:seed', ['--class' => DatabaseSeeder::class])
                ->expectsOutputToContain('Simpan kredensial awal berikut')
                ->expectsOutputToContain('HAPID RIDWAN HIDAYAT')
                ->assertExitCode(0);

            $this->artisan('db:seed', ['--class' => DatabaseSeeder::class])
                ->doesntExpectOutputToContain('HAPID RIDWAN HIDAYAT')
                ->assertExitCode(0);

            $csvRows = array_map(
                'str_getcsv',
                array_filter(explode(PHP_EOL, trim(Storage::disk('local')->get('akun-awal.csv'))))
            );
            $credentialRows = array_slice($csvRows, 1);
            $usernames = array_column($credentialRows, 0);
            $passwords = array_column($credentialRows, 1);

            $this->assertSame(['username', 'password'], $csvRows[0]);
            $this->assertCount(36, $credentialRows);
            $this->assertSame(36, count(array_unique($usernames)));
            $this->assertSame(36, count(array_unique($passwords)));
            $this->assertContains('admin', $usernames);
            $this->assertContains('piket', $usernames);
            $this->assertContains('hasan.widianto', $usernames);
        } finally {
            Storage::disk('local')->delete('akun-awal.csv');
            Storage::disk('local')->delete('akun-awal-ditampilkan');
        }
    }

    public function test_seeder_replaces_old_passwords_instead_of_appending_duplicate_accounts(): void
    {
        Storage::fake('local');
        $this->app->detectEnvironment(fn (): string => 'local');

        try {
            $this->artisan('db:seed', ['--class' => DatabaseSeeder::class])
                ->assertExitCode(0);

            $storedCsv = trim(Storage::disk('local')->get('akun-awal.csv'));
            $credentialLines = array_slice(explode(PHP_EOL, $storedCsv), 1);
            Storage::disk('local')->put(
                'akun-awal.csv',
                $storedCsv.PHP_EOL.implode(PHP_EOL, $credentialLines).PHP_EOL.implode(PHP_EOL, $credentialLines).PHP_EOL
            );

            $this->artisan('db:seed', ['--class' => DatabaseSeeder::class])
                ->assertExitCode(0);

            $csvRows = array_map(
                'str_getcsv',
                array_filter(explode(PHP_EOL, trim(Storage::disk('local')->get('akun-awal.csv'))))
            );
            $this->assertCount(36, array_slice($csvRows, 1));

            User::query()->update(['password' => Hash::make('password123')]);

            $this->artisan('db:seed', ['--class' => DatabaseSeeder::class])
                ->assertExitCode(0);

            $csvRows = array_map(
                'str_getcsv',
                array_filter(explode(PHP_EOL, trim(Storage::disk('local')->get('akun-awal.csv'))))
            );
            $credentialRows = array_slice($csvRows, 1);
            $usernames = array_column($credentialRows, 0);

            $this->assertSame(['username', 'password'], $csvRows[0]);
            $this->assertCount(36, $credentialRows);
            $this->assertSame(36, count(array_unique($usernames)));

            foreach ($credentialRows as [$username, $password]) {
                $this->assertTrue(Hash::check($password, User::where('username', $username)->value('password')));
            }
        } finally {
            Storage::disk('local')->delete('akun-awal.csv');
            Storage::disk('local')->delete('akun-awal-ditampilkan');
        }
    }
}
