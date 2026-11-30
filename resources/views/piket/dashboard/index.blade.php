<x-app-layout>
    <div class="mx-auto max-w-6xl space-y-6 lg:space-y-8" data-realtime-refresh="piket-dashboard">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.14em] text-primary">Layanan Guru Piket</p>
                <h1 class="mt-2 text-2xl font-semibold tracking-tight text-ink sm:text-3xl">Dashboard Guru Piket</h1>
                <p class="mt-1.5 text-sm text-muted">Konfirmasi dan cetak surat izin pribadi siswa yang sudah diverifikasi Wali Kelas.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-ui.button variant="secondary" onclick="window.location='{{ route('piket.permits.index') }}'">Lihat Semua Surat Izin</x-ui.button>
                <x-ui.button onclick="window.location='{{ route('piket.permits.create') }}'">Buat Surat Izin Siswa</x-ui.button>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
            <x-cards.stat-card label="Perlu Konfirmasi Piket" :value="$needConfirmation" />
            <x-cards.stat-card label="Disetujui Hari Ini" :value="$approvedToday" />
            <x-cards.stat-card label="Menunggu Wali Kelas" :value="$waitingHomeroom" />
            <x-cards.stat-card label="Total Surat Izin" :value="$totalPermits" />
        </div>

        <section class="rounded-2xl border border-line bg-white p-5 shadow-sm sm:p-6">
            <h2 class="text-base font-semibold text-ink">Petugas Piket Terjadwal Hari Ini</h2>
            <p class="mt-1 text-xs text-muted">Nama guru piket di bawah otomatis dicantumkan pada surat izin yang dicetak hari ini.</p>
            <div class="mt-3 flex flex-wrap gap-2">
                @forelse($todayPickets as $assignment)
                    <span class="inline-flex items-center gap-2 rounded-full border border-blue-200 bg-blue-50 px-3 py-1 text-xs font-medium text-primary">
                        {{ $assignment->teacher->user->name }} · {{ $assignment->day_of_week }} ({{ substr($assignment->start_time, 0, 5) }}–{{ substr($assignment->end_time, 0, 5) }})
                    </span>
                @empty
                    <span class="text-sm text-muted">Belum ada jadwal guru piket aktif hari ini (atur melalui Tata Usaha → Penugasan Guru).</span>
                @endforelse
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-line bg-white shadow-sm">
            <div class="flex items-center justify-between gap-3 border-b border-line px-5 py-4 sm:px-6">
                <div>
                    <h2 class="text-base font-semibold tracking-tight text-ink">Antrean Surat Izin Pribadi Siswa</h2>
                    <p class="mt-1 text-xs text-muted">Data diperbarui otomatis saat Wali Kelas mengonfirmasi izin siswa.</p>
                </div>
                <a href="{{ route('piket.permits.index') }}" class="text-sm font-medium text-primary hover:underline">Semua →</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[680px] text-sm">
                    <thead>
                        <tr class="border-b border-line bg-slate-50/70 text-left text-[11px] font-semibold uppercase tracking-[0.1em] text-muted">
                            <th class="px-5 py-3.5">Siswa</th>
                            <th class="px-5 py-3.5">Keperluan</th>
                            <th class="px-5 py-3.5">Arah</th>
                            <th class="px-5 py-3.5">Tanggal</th>
                            <th class="px-5 py-3.5">Status</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line/80">
                        @forelse($latest as $permit)
                            @php($student = $permit->recipients->first()?->student)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-3.5">
                                    <div class="font-medium text-ink">{{ $student?->user?->name ?? $permit->applicant?->name }}</div>
                                    <div class="text-xs text-muted">{{ $student?->enrollments->firstWhere('is_active', true)?->class?->name ?? '-' }}</div>
                                </td>
                                <td class="px-5 py-3.5 text-ink">{{ $permit->title }}</td>
                                <td class="px-5 py-3.5 text-muted">{{ $permit->permit_direction }}</td>
                                <td class="px-5 py-3.5 text-muted">{{ $permit->date_start->format('d M Y') }}</td>
                                <td class="px-5 py-3.5"><x-ui.badge :status="$permit->status">{{ $permit->status }}</x-ui.badge></td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-3">
                                    <a href="{{ route('piket.permits.show', $permit) }}" class="font-medium text-primary hover:underline">Detail</a>
                                    @if(in_array($permit->status, ['APPROVED', 'PDF_GENERATED', 'WAITING_ENDORSEMENT', 'FINALIZED', 'COMPLETED'], true))
                                        <a href="{{ route('dispensations.print', $permit) }}" target="_blank" class="font-medium text-green-700 hover:underline">Cetak</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6"><x-ui.empty-state title="Belum ada surat izin siswa" /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-app-layout>
