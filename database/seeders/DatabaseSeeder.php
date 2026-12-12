<?php

namespace Database\Seeders;

use App\Models\DispensationType;
use App\Models\SchoolClass;
use App\Models\SchoolSignatory;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\Teacher;
use App\Models\TeacherAssignment;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        SchoolSignatory::updateOrCreate(
            ['position' => 'Security'],
            ['name' => 'Nama Security', 'is_active' => true]
        );

        $initialCredentials = [];
        $passwordSequence = 0;
        $admin = User::firstOrNew(['username' => 'admin']);
        $admin->fill([
            'name' => 'Tata Usaha',
            'email' => 'admin@sekolah.test',
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $this->setInitialPassword($admin, ++$passwordSequence, $initialCredentials);
        $admin->save();

        $picket = User::firstOrNew(['username' => 'piket']);
        $picket->fill([
            'name' => 'Guru Piket',
            'email' => 'piket@sekolah.test',
            'role' => User::ROLE_GURU_PIKET,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $this->setInitialPassword($picket, ++$passwordSequence, $initialCredentials);
        $picket->save();

        $rosterClass = SchoolClass::updateOrCreate(
            ['name' => 'XII-RPL2', 'academic_year' => '2026/2027'],
            ['grade' => 'XII', 'major' => 'RPL', 'is_active' => true]
        );

        $homeroomUser = User::firstOrNew(['username' => 'hasan.widianto']);
        $homeroomUser->fill([
            'name' => 'Hasan Widianto, S.Kom',
            'email' => null,
            'role' => User::ROLE_GURU,
            'is_active' => true,
            'email_verified_at' => null,
        ]);
        $this->setInitialPassword($homeroomUser, ++$passwordSequence, $initialCredentials);
        $homeroomUser->save();

        $homeroomTeacher = Teacher::updateOrCreate(
            ['user_id' => $homeroomUser->id],
            ['nip' => null, 'position' => 'Wali Kelas', 'is_active' => true]
        );

        $roster = [
            ['24251269', 'ADITYA RAMDANI'],
            ['24251035', 'AGNIA RAHMA NURPADILAH'],
            ['24251204', 'ALMIRA DWI RAMADANI'],
            ['24251138', 'ANDRI ADITYA'],
            ['24251171', 'CINDY PUTRI AULIA'],
            ['24251007', 'DAFFA AZWA HAIDAR'],
            ['24251306', 'DEDEN URHAENI'],
            ['24251073', 'DEWI ASTUTI'],
            ['24251308', 'ENDAH IRAWATI'],
            ['24251043', 'FAISAL NURROHMAN'],
            ['24251111', 'FAJAR FADILLAH MAULANA'],
            ['24251112', 'FEBBY YULIANTI'],
            ['24251281', 'HAPID RIDWAN HIDAYAT'],
            ['24251014', 'HILDAN HASAN FADILAH'],
            ['24251016', 'KEVIN FIRMANSYAH'],
            ['24251051', 'MUHAMAD IKHWAN ZAHIDIN'],
            ['24251052', 'MUHAMMAD ALFATHIRA'],
            ['24251221', 'MUHAMMAD RAFFY ATHARY'],
            ['24251257', 'MUHAMMAD SYAHRIL'],
            ['24251087', 'MUHAMMAD SYARIF BADRUDIN'],
            ['24251152', 'NENDEN LAELASARI'],
            ['24251125', 'PENDI IRMAWAN'],
            ['24251320', 'PUTRI RAHMAWATI SURYADI'],
            ['24251324', 'RIKA OKTAVIANY'],
            ['24251325', 'RIZAL AGUNG NUGRAHA'],
            ['24251195', 'SALSABIL NABILA WULANDARI'],
            ['24251232', 'SALWA FAUZIAH'],
            ['24251097', 'SEPTI CLARISTA'],
            ['24251234', 'SITI ZULFA INAYAH'],
            ['24251198', 'SYAHRIL NURSIDIK'],
            ['24251266', 'SYIFA HANIFAH KHOIRUNNISA'],
            ['24251166', 'VRITIA YUNIARTI'],
            ['24251299', 'YUNIARTI NUR HERLINA'],
        ];

        foreach ($roster as [$nis, $name]) {
            $user = User::firstOrNew(['username' => $nis]);
            $user->fill([
                'name' => $name,
                'email' => null,
                'role' => User::ROLE_SISWA,
                'is_active' => true,
                'email_verified_at' => null,
            ]);
            $this->setInitialPassword($user, ++$passwordSequence, $initialCredentials);
            $user->save();

            $student = Student::updateOrCreate(
                ['nis' => $nis],
                ['user_id' => $user->id, 'gender' => null, 'is_active' => true]
            );

            StudentEnrollment::updateOrCreate(
                ['student_id' => $student->id, 'academic_year' => $rosterClass->academic_year],
                ['class_id' => $rosterClass->id, 'start_date' => '2026-07-15', 'is_active' => true]
            );
        }

        TeacherAssignment::updateOrCreate(
            ['teacher_id' => $homeroomTeacher->id, 'assignment_type' => 'HOMEROOM', 'class_id' => $rosterClass->id],
            ['start_date' => '2026-07-01', 'end_date' => '2027-06-30', 'is_active' => true]
        );

        if (! app()->environment('testing')) {
            $this->storeInitialCredentials($initialCredentials);
        }

        if (isset($this->command) && ! app()->environment('testing')) {
            $disk = Storage::disk('local');
            $displayedMarker = 'akun-awal-ditampilkan';

            if (! $disk->exists($displayedMarker)) {
                $credentialsToDisplay = $this->loadStoredInitialCredentials();
                $credentialsToDisplay = $credentialsToDisplay !== [] ? $credentialsToDisplay : $initialCredentials;
            } else {
                $credentialsToDisplay = $initialCredentials;
            }

            if ($credentialsToDisplay !== []) {
                $this->displayInitialCredentials($credentialsToDisplay);

                if (! $disk->exists($displayedMarker) && ! $disk->put($displayedMarker, now()->toIso8601String())) {
                    throw new RuntimeException('Penanda tampilan kredensial awal tidak dapat disimpan.');
                }
            }
        }

        if (app()->environment('testing')) {
            $this->call(TestingSeeder::class);
        }

        foreach (['Keluar', 'Masuk / Terlambat', 'Pulang', 'Kesehatan', 'Keperluan Keluarga', 'Lainnya'] as $name) {
            DispensationType::updateOrCreate(['name' => $name, 'category' => 'STUDENT'], ['is_active' => true]);
        }

        foreach (['Lomba', 'OSIS', 'Pramuka', 'PMR', 'Paskibra', 'Ekstrakurikuler', 'Seminar', 'Workshop', 'Kunjungan', 'Pengayaan', 'Event Sekolah', 'Kegiatan Sekolah', 'Kegiatan Formal', 'Lainnya'] as $name) {
            DispensationType::updateOrCreate(['name' => $name, 'category' => 'ACTIVITY'], ['is_active' => true]);
        }

        foreach (['Menjenguk Orang Sakit', 'Takziah / Duka', 'Keperluan Keluarga', 'Kesehatan', 'Urusan Dinas', 'Lainnya'] as $name) {
            DispensationType::updateOrCreate(['name' => $name, 'category' => 'TEACHER'], ['is_active' => true]);
        }
    }

    /**
     * @param  array<int, array{0: string, 1: string, 2: string}>  $credentials
     */
    private function setInitialPassword(User $user, int $sequence, array &$credentials): void
    {
        if ($user->exists && ! Hash::check('password123', $user->password)) {
            return;
        }

        $password = bin2hex(random_bytes(12)).'!'.str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);
        $user->password = Hash::make($password);

        $credentials[] = [$user->name, $user->username, $password];
    }

    /**
     * @param  array<int, array{0: string, 1: string, 2: string}>  $credentials
     */
    private function displayInitialCredentials(array $credentials): void
    {
        $this->command->warn('Simpan kredensial awal berikut dengan aman.');
        $this->command->line('Nama | Username | Password');

        foreach ($credentials as [$name, $username, $password]) {
            $this->command->line("{$name} | {$username} | {$password}");
        }
    }

    /**
     * @return array<int, array{0: string, 1: string, 2: string}>
     */
    private function loadStoredInitialCredentials(): array
    {
        $storedCredentials = $this->readStoredInitialCredentials();
        $names = User::query()
            ->whereIn('username', array_keys($storedCredentials))
            ->get(['username', 'name', 'password'])
            ->keyBy('username');

        $credentials = [];
        foreach ($storedCredentials as $username => $password) {
            $user = $names->get($username);

            if ($user && Hash::check($password, $user->password)) {
                $credentials[] = [$user->name, $username, $password];
            }
        }

        return $credentials;
    }

    /**
     * @param  array<int, array{0: string, 1: string, 2: string}>  $credentials
     */
    private function storeInitialCredentials(array $credentials): void
    {
        $path = 'akun-awal.csv';
        $disk = Storage::disk('local');
        $storedCredentials = $this->readStoredInitialCredentials();
        $users = User::query()
            ->whereIn('username', array_keys($storedCredentials))
            ->get(['username', 'password'])
            ->keyBy('username');

        foreach ($storedCredentials as $username => $password) {
            $user = $users->get($username);

            if (! $user || ! Hash::check($password, $user->password)) {
                unset($storedCredentials[$username]);
            }
        }

        foreach ($credentials as [, $username, $password]) {
            $storedCredentials[$username] = $password;
        }

        $rows = ['username,password'];
        foreach ($storedCredentials as $username => $password) {
            $rows[] = $username.','.$password;
        }

        $stored = $disk->put($path, implode(PHP_EOL, $rows).PHP_EOL);

        if (! $stored) {
            throw new RuntimeException('Kredensial awal tidak dapat disimpan ke storage/app/private/akun-awal.csv.');
        }
    }

    /**
     * @return array<string, string>
     */
    private function readStoredInitialCredentials(): array
    {
        $disk = Storage::disk('local');
        $path = 'akun-awal.csv';

        if (! $disk->exists($path)) {
            return [];
        }

        $lines = preg_split('/\r\n|\n|\r/', trim($disk->get($path)));

        if ($lines === false || $lines === ['']) {
            return [];
        }

        if (str_getcsv(array_shift($lines)) !== ['username', 'password']) {
            throw new RuntimeException('Format file kredensial awal tidak valid.');
        }

        $credentials = [];
        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }

            $row = str_getcsv($line);

            if (count($row) !== 2 || $row[0] === '' || $row[1] === '') {
                throw new RuntimeException('Baris pada file kredensial awal tidak valid.');
            }

            $credentials[$row[0]] = $row[1];
        }

        return $credentials;
    }
}
