<x-app-layout>
    <div class="max-w-6xl mx-auto space-y-5" data-realtime-refresh="guru-teacher-permits">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-ink">Dispensasi / Surat Izin Guru</h2>
                <p class="text-sm text-muted">Pengajuan izin guru (menjenguk, takziah, keperluan pribadi/dinas) langsung ke Tata Usaha.</p>
            </div>
            <x-ui.button onclick="window.location='{{ route('guru.teacher-permits.create') }}'">Ajukan Dispensasi Guru</x-ui.button>
        </div>

        <x-data-search placeholder="Cari keperluan, jenis, atau status..." />

        <div class="bg-surface border border-line rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs uppercase tracking-wide text-muted border-b border-line">
                            <th class="px-5 py-3 font-medium">Keperluan</th>
                            <th class="px-5 py-3 font-medium">Jenis</th>
                            <th class="px-5 py-3 font-medium">Tanggal</th>
                            <th class="px-5 py-3 font-medium">Kelas Ditinggalkan</th>
                            <th class="px-5 py-3 font-medium">Status</th>
                            <th class="px-5 py-3 font-medium text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse($permits as $permit)
                            <tr>
                                <td class="px-5 py-3 text-ink font-medium">{{ $permit->title }}</td>
                                <td class="px-5 py-3 text-muted">{{ $permit->other_type ?: $permit->type?->name }}</td>
                                <td class="px-5 py-3 text-muted">{{ $permit->date_start->format('d M Y') }}</td>
                                <td class="px-5 py-3 text-muted">{{ $permit->missed_classes ?: '-' }}</td>
                                <td class="px-5 py-3"><x-ui.badge :status="$permit->status">{{ $permit->status }}</x-ui.badge></td>
                                <td class="px-5 py-3 text-right whitespace-nowrap space-x-3">
                                    <a href="{{ route('guru.teacher-permits.show', $permit) }}" class="text-primary hover:underline">Detail</a>
                                    @if(in_array($permit->status, ['APPROVED', 'PDF_GENERATED', 'WAITING_ENDORSEMENT', 'FINALIZED', 'COMPLETED'], true))
                                        <a href="{{ route('dispensations.print', $permit) }}" target="_blank" class="text-green-700 hover:underline">Cetak Surat</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6"><x-ui.empty-state title="Belum ada dispensasi guru" /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-5 py-3 border-t border-line">{{ $permits->links() }}</div>
        </div>
    </div>
</x-app-layout>
