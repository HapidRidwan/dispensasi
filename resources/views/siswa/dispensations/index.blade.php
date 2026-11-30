<x-app-layout>
    <div class="max-w-6xl mx-auto space-y-5" data-realtime-refresh="siswa-dispensations">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-ink">Riwayat Surat Izin &amp; Dispensasi Saya</h2>
                <p class="text-sm text-muted">Pantau status surat izin pribadi maupun surat dispensasi kegiatan/lomba Anda.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-ui.button variant="secondary" onclick="window.location='{{ route('siswa.dispensations.create') }}'">Ajukan Surat Izin</x-ui.button>
                <x-ui.button onclick="window.location='{{ route('siswa.student-dispensations.create') }}'">Ajukan Dispensasi Lomba/Acara</x-ui.button>
            </div>
        </div>

        <div class="flex flex-wrap gap-2 text-sm">
            @foreach(['' => 'Semua', 'STUDENT_PERMIT' => 'Surat Izin Pribadi', 'STUDENT_DISPENSATION' => 'Dispensasi Kegiatan', 'TEACHER_DUTY' => 'Dispensasi dari Surat Tugas'] as $val => $label)
                <a href="{{ route('siswa.dispensations.index', $val ? ['kind' => $val] : []) }}"
                   class="px-3 py-1.5 rounded-full border {{ request('kind', '') === $val ? 'bg-primary text-white border-primary' : 'border-line text-muted hover:bg-background' }}">{{ $label }}</a>
            @endforeach
        </div>

        <x-data-search placeholder="Cari judul, jenis, atau status..." />

        <div class="bg-surface border border-line rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs uppercase tracking-wide text-muted border-b border-line">
                            <th class="px-5 py-3 font-medium">Judul</th>
                            <th class="px-5 py-3 font-medium">Kategori Surat</th>
                            <th class="px-5 py-3 font-medium">Jenis</th>
                            <th class="px-5 py-3 font-medium">Tanggal</th>
                            <th class="px-5 py-3 font-medium">Status</th>
                            <th class="px-5 py-3 font-medium text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse($dispensations as $d)
                            <tr>
                                <td class="px-5 py-3 text-ink font-medium">{{ $d->title }}</td>
                                <td class="px-5 py-3 text-muted">{{ $d->letter_kind === \App\Models\Dispensation::KIND_TEACHER_DUTY ? 'Dispensasi Surat Tugas' : $d->letterKindLabel() }}</td>
                                <td class="px-5 py-3 text-muted">{{ $d->other_type ?: $d->type->name }}</td>
                                <td class="px-5 py-3 text-muted">{{ $d->date_start->format('d M Y') }}</td>
                                <td class="px-5 py-3"><x-ui.badge :status="$d->status">{{ $d->status }}</x-ui.badge></td>
                                <td class="px-5 py-3 text-right whitespace-nowrap space-x-3">
                                    <a href="{{ route('siswa.dispensations.show', $d) }}" class="text-primary hover:underline">Detail</a>
                                    @if(in_array($d->status, ['APPROVED', 'PDF_GENERATED', 'WAITING_ENDORSEMENT', 'FINALIZED', 'COMPLETED'], true))
                                        <a href="{{ route('dispensations.print', $d) }}" target="_blank" class="text-green-700 hover:underline">Unduh / Cetak</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6"><x-ui.empty-state title="Belum ada pengajuan" description="Ajukan surat izin atau dispensasi pertama Anda." /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-5 py-3 border-t border-line">{{ $dispensations->links() }}</div>
        </div>
    </div>
</x-app-layout>
