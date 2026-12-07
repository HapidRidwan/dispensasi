<x-app-layout>
    <div class="max-w-6xl mx-auto space-y-5" data-realtime-refresh="guru-dispensations">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-ink">Izin &amp; Dispensasi Siswa</h2>
                <p class="text-sm text-muted">Verifikasi surat izin siswa perwalian, dispensasi kegiatan sebagai Pembina/Pembimbing, dan pantau dispensasi siswa perwalian yang siap cetak.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-ui.button variant="secondary" onclick="window.location='{{ route('guru.dispensations.create') }}'">Buat Izin Siswa</x-ui.button>
                <x-ui.button onclick="window.location='{{ route('guru.student-dispensations.create') }}'">Ajukan Dispensasi Kegiatan</x-ui.button>
            </div>
        </div>

        <x-data-search placeholder="Cari judul, jenis, siswa, atau status..." />

        <div class="bg-surface border border-line rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs uppercase tracking-wide text-muted border-b border-line">
                            <th class="px-5 py-3 font-medium">Judul</th>
                            <th class="px-5 py-3 font-medium">Kategori Surat</th>
                            <th class="px-5 py-3 font-medium">Siswa / Pembina</th>
                            <th class="px-5 py-3 font-medium">Tanggal</th>
                            <th class="px-5 py-3 font-medium">Status</th>
                            <th class="px-5 py-3 font-medium text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse($dispensations as $d)
                            @php($showRoute = $d->letter_kind === \App\Models\Dispensation::KIND_TEACHER_DUTY ? route('guru.activities.show', $d) : route('guru.dispensations.show', $d))
                            <tr>
                                <td class="px-5 py-3 text-ink font-medium">{{ $d->title }}</td>
                                <td class="px-5 py-3 text-muted">
                                    <div>{{ $d->letterKindLabel() }}</div>
                                    <div class="text-xs">{{ $d->other_type ?: $d->type->name }}</div>
                                </td>
                                <td class="px-5 py-3 text-muted">
                                    <div>{{ $d->recipients->map(fn ($r) => $r->student?->user?->name)->filter()->take(3)->implode(', ') ?: '-' }}@if($d->recipients->count() > 3) +{{ $d->recipients->count() - 3 }} lainnya @endif</div>
                                    @if($d->responsibles->isNotEmpty())
                                        <div class="text-xs">Pembina: {{ $d->responsibles->map(fn ($r) => $r->teacher?->user?->name)->filter()->implode(', ') }}</div>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-muted whitespace-nowrap">{{ $d->date_start->format('d M Y') }}</td>
                                <td class="px-5 py-3"><x-ui.badge :status="$d->status">{{ $d->status }}</x-ui.badge></td>
                                <td class="px-5 py-3 text-right whitespace-nowrap space-x-3">
                                    <a href="{{ $showRoute }}" class="text-primary hover:underline">Detail</a>
                                    @if($d->isReadyForPrint())
                                        <a href="{{ route('dispensations.download', $d) }}" class="text-emerald-700 hover:underline">Unduh PDF</a>
                                        <a href="{{ route('dispensations.print', $d) }}" target="_blank" class="text-green-700 hover:underline">Cetak</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6"><x-ui.empty-state title="Belum ada pengajuan" description="Belum ada surat izin atau dispensasi siswa terkait." /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-5 py-3 border-t border-line">{{ $dispensations->links() }}</div>
        </div>
    </div>
</x-app-layout>
