<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class AppLayout extends Component
{
    public function __construct(
        public ?string $title = null,
        public ?string $pageTitle = null,
    ) {}

    /**
     * Resolve a concise page title for the current route when views do not override it.
     */
    public static function resolveDefaultTitle(): string
    {
        $routeName = request()->route()?->getName() ?? '';

        return match ($routeName) {
            'admin.dashboard', 'guru.dashboard', 'siswa.dashboard' => 'Dashboard Dispensasi SMK Informatika Sumedang',
            'piket.dashboard' => 'Dashboard Piket',
            'admin.dispensations.index' => 'Semua Pengajuan',
            'admin.dispensations.create' => 'Buat Dispensasi Siswa',
            'admin.dispensations.show' => 'Detail Pengajuan',
            'admin.teacher-permits.create' => 'Buat Dispensasi Guru',
            'admin.activities.create' => 'Buat Surat Tugas',
            'admin.dispensation-types.index' => 'Jenis Dispensasi',
            'admin.students.index' => 'Siswa',
            'admin.teachers.index' => 'Guru',
            'admin.staff.index' => 'Staf TU & Piket',
            'admin.users.index' => 'Manajemen Pengguna',
            'admin.classes.index' => 'Kelas',
            'admin.teacher-assignments.index' => 'Penugasan Guru',
            'admin.documents.index' => 'Dokumen',
            'admin.documents.show' => 'Detail Dokumen',
            'admin.school-signatories.index' => 'Penandatangan',
            'admin.reports.index' => match (request('tab', 'traffic')) {
                'student-permit' => 'Laporan Izin Siswa',
                'student-dispensation' => 'Laporan Dispensasi Siswa',
                'teacher-permit' => 'Laporan Dispensasi Guru',
                'teacher-duty' => 'Laporan Surat Tugas',
                default => 'Trafik Gabungan',
            },
            'admin.notifications.index',
            'piket.notifications.index',
            'guru.notifications.index',
            'siswa.notifications.index' => 'Notifikasi',
            'admin.profile' => 'Profil Tata Usaha',
            'guru_piket.profile' => 'Profil Guru Piket',
            'guru.profile' => 'Profil Guru',
            'siswa.profile' => 'Profil Siswa',
            'piket.permits.index' => 'Surat Izin Siswa',
            'piket.permits.create' => 'Buat Surat Izin Siswa',
            'piket.permits.show' => 'Detail Surat Izin',
            'guru.dispensations.index' => 'Verifikasi Izin Siswa',
            'guru.dispensations.create' => 'Buat Surat Izin Siswa',
            'guru.dispensations.show' => 'Detail Izin Siswa',
            'guru.teacher-permits.index' => 'Riwayat Dispensasi Guru',
            'guru.teacher-permits.create' => 'Ajukan Dispensasi Guru',
            'guru.teacher-permits.show' => 'Detail Dispensasi Guru',
            'guru.activities.index' => 'Riwayat Surat Tugas',
            'guru.activities.create' => 'Ajukan Surat Tugas',
            'guru.activities.show' => 'Detail Surat Tugas',
            'siswa.dispensations.index' => 'Riwayat Surat Saya',
            'siswa.dispensations.create' => 'Ajukan Surat Izin Pribadi',
            'siswa.student-dispensations.create' => 'Ajukan Dispensasi Lomba / Acara',
            'siswa.dispensations.show' => 'Detail Pengajuan',
            default => 'Dashboard',
        };
    }

    /**
     * Get the view / contents that represents the component.
     */
    public function render(): View
    {
        $resolvedTitle = $this->pageTitle ?? ($this->title ?? self::resolveDefaultTitle());

        return view('layouts.app', [
            'resolvedTitle' => $resolvedTitle,
        ]);
    }
}
