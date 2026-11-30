<x-app-layout>
    <div class="max-w-6xl mx-auto space-y-5" data-realtime-refresh="piket-permits">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-ink">Daftar Surat Izin Pribadi Siswa</h2>
                <p class="text-sm text-muted">Konfirmasi pengajuan yang telah disetujui Wali Kelas lalu cetak surat izin.</p>
            </div>
            <x-ui.button onclick="window.location='{{ route('piket.permits.create') }}'">Buat Surat Izin Siswa</x-ui.button>
        </div>

        <div class="flex flex-wrap gap-2 text-sm">
            @foreach(['' => 'Semua', 'TEACHER_VERIFIED' => 'Perlu Konfirmasi Piket', 'APPROVED' => 'Disetujui / Siap Cetak', 'SUBMITTED' => 'Menunggu Walas', 'REJECTED' => 'Ditolak'] as $val => $label)
                <a href="{{ route('piket.permits.index', $val ? ['status' => $val] : []) }}"
                   class="px-3 py-1.5 rounded-full border {{ request('status', '') === $val ? 'bg-primary text-white border-primary' : 'border-line text-muted hover:bg-background' }}">{{ $label }}</a>
            @endforeach
        </div>

        <x-data-search placeholder="Cari nama siswa, judul izin, atau alasan..." />

        <div class="bg-surface border border-line rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs uppercase tracking-wide text-muted border-b border-line">
                            <th class="px-5 py-3 font-medium">Siswa</th>
                            <th class="px-5 py-3 font-medium">Keperluan</th>
                            <th class="px-5 py-3 font-medium">Jenis</th>
                            <th class="px-5 py-3 font-medium">Tanggal</th>
                            <th class="px-5 py-3 font-medium">Status</th>
                            <th class="px-5 py-3 font-medium text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse($permits as $permit)
                            @php($student = $permit->recipients->first()?->student)
                            <tr>
                                <td class="px-5 py-3">
                                    <div class="text-ink font-medium">{{ $student?->user?->name ?? $permit->applicant?->name }}</div>
                                    <div class="text-xs text-muted">{{ $student?->enrollments->firstWhere('is_active', true)?->class?->name ?? '-' }}</div>
                                </td>
                                <td class="px-5 py-3 text-ink">{{ $permit->title }}</td>
                                <td class="px-5 py-3 text-muted">{{ $permit->other_type ?: $permit->type?->name }} ({{ $permit->permit_direction }})</td>
                                <td class="px-5 py-3 text-muted">{{ $permit->date_start->format('d M Y') }}</td>
                                <td class="px-5 py-3"><x-ui.badge :status="$permit->status">{{ $permit->status }}</x-ui.badge></td>
                                <td class="px-5 py-3 text-right whitespace-nowrap space-x-3">
                                    <a href="{{ route('piket.permits.show', $permit) }}" class="text-primary hover:underline">Detail</a>
                                    @if(in_array($permit->status, ['APPROVED', 'PDF_GENERATED', 'WAITING_ENDORSEMENT', 'FINALIZED', 'COMPLETED'], true))
                                        <a href="{{ route('dispensations.print', $permit) }}" target="_blank" class="text-green-700 hover:underline">Cetak</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6"><x-ui.empty-state title="Tidak ada surat izin ditemukan" /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-5 py-3 border-t border-line">{{ $permits->links() }}</div>
        </div>
    </div>
</x-app-layout>
