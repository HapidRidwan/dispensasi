<x-app-layout>
    <div class="mx-auto max-w-6xl space-y-6 lg:space-y-8" data-realtime-refresh="guru-dashboard">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.14em] text-primary">Ruang guru</p>
                <h1 class="mt-2 text-2xl font-semibold tracking-tight text-ink sm:text-3xl">Dashboard guru</h1>
                <p class="mt-1.5 text-sm text-muted">Konfirmasi surat izin siswa perwalian, ajukan dispensasi guru, atau surat tugas lomba.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-ui.button variant="secondary" onclick="window.location='{{ route('guru.dispensations.create') }}'">Buat Izin Siswa</x-ui.button>
                <x-ui.button variant="secondary" onclick="window.location='{{ route('guru.student-dispensations.create') }}'">Dispensasi Kegiatan</x-ui.button>
                <x-ui.button variant="secondary" onclick="window.location='{{ route('guru.teacher-permits.create') }}'">Dispensasi Guru</x-ui.button>
                <x-ui.button onclick="window.location='{{ route('guru.activities.create') }}'">Ajukan Surat Tugas</x-ui.button>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
            <x-cards.stat-card label="Perlu Diverifikasi" :value="$needVerification" />
            <x-cards.stat-card label="Pengajuan Saya" :value="$mine" />
            <x-cards.stat-card label="Kegiatan Aktif" :value="$activities" />
            <x-cards.stat-card label="Dispensasi Hari Ini" :value="$today" />
        </div>

        <section class="rounded-2xl border border-line bg-white p-5 shadow-sm sm:p-6">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold tracking-tight text-ink">Penugasan Aktif Anda</h2>
                    <p class="mt-1 text-xs text-muted">Penugasan Wali Kelas, Pembina Ekstrakurikuler, atau Jadwal Piket dari Tata Usaha.</p>
                </div>
                <a href="{{ route('guru.assignments.index') }}" class="text-sm font-medium text-primary hover:underline">Detail →</a>
            </div>
            <div class="mt-3 flex flex-wrap gap-2">
                @forelse($activeAssignments as $assignment)
                    @php($assignmentDetail = match ($assignment->assignment_type) {
                        \App\Models\TeacherAssignment::TYPE_HOMEROOM => $assignment->class?->name ?? '-',
                        \App\Models\TeacherAssignment::TYPE_EXTRACURRICULAR => $assignment->activity_name,
                        \App\Models\TeacherAssignment::TYPE_DUTY => $assignment->day_of_week.' ('.substr((string) $assignment->start_time, 0, 5).'–'.substr((string) $assignment->end_time, 0, 5).')',
                        default => 'Aktif',
                    })
                    <span class="inline-flex items-center gap-2 rounded-full border border-blue-200 bg-blue-50 px-3 py-1 text-xs font-medium text-primary">
                        {{ $assignment->assignmentTypeLabel().': '.$assignmentDetail }}
                    </span>
                @empty
                    <span class="text-sm text-muted">Belum ada penugasan aktif dari Tata Usaha.</span>
                @endforelse
            </div>
        </section>

        @if($responsible->isNotEmpty())
            <section class="overflow-hidden rounded-2xl border border-line bg-white shadow-sm">
                <div class="border-b border-line px-5 py-4 sm:px-6">
                    <h2 class="text-base font-semibold tracking-tight text-ink">Kegiatan yang Anda tanggung jawab / bina</h2>
                    <p class="mt-1 text-xs text-muted">Kegiatan aktif yang memerlukan verifikasi atau pemantauan.</p>
                </div>
                <div class="divide-y divide-line/80">
                    @foreach($responsible as $d)
                        @php($respUrl = $d->letter_kind === \App\Models\Dispensation::KIND_TEACHER_DUTY ? route('guru.activities.show', $d) : route('guru.dispensations.show', $d))
                        <a href="{{ $respUrl }}" class="flex flex-col gap-3 px-5 py-4 text-sm transition hover:bg-slate-50/70 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                            <div class="min-w-0">
                                <div class="font-medium text-ink">{{ $d->title }}</div>
                                <div class="mt-1 text-xs text-muted">{{ $d->letterKindLabel() }} <span class="px-1">·</span> {{ $d->date_start->format('d M Y') }} <span class="px-1">·</span> {{ $d->recipients()->count() }} peserta</div>
                            </div>
                            <div class="self-start sm:self-auto"><x-ui.badge :status="$d->status">{{ $d->status }}</x-ui.badge></div>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="overflow-hidden rounded-2xl border border-line bg-white shadow-sm">
            <div class="flex items-center justify-between gap-3 border-b border-line px-5 py-4 sm:px-6">
                <div>
                    <h2 class="text-base font-semibold tracking-tight text-ink">Pengajuan terbaru</h2>
                    <p class="mt-1 text-xs text-muted">Pengajuan yang Anda buat atau perlu ditinjau.</p>
                </div>
                <a href="{{ route('guru.dispensations.index') }}" class="flex-shrink-0 text-sm font-medium text-primary transition hover:text-primary-dark">Lihat semua <span aria-hidden="true">→</span></a>
            </div>
            <div class="divide-y divide-line/80 md:hidden">
                @forelse($latest as $d)
                    @php($detailRoute = match ($d->letter_kind) {
                        \App\Models\Dispensation::KIND_TEACHER_DUTY => route('guru.activities.show', $d),
                        \App\Models\Dispensation::KIND_TEACHER_PERMIT => route('guru.teacher-permits.show', $d),
                        default => route('guru.dispensations.show', $d),
                    })
                    <a href="{{ $detailRoute }}" class="block px-5 py-4 transition hover:bg-slate-50/70">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-ink">{{ $d->title }}</p>
                                <p class="mt-1 text-xs text-muted">{{ $d->letterKindLabel() }} · {{ $d->date_start->format('d M Y') }}</p>
                            </div>
                            <svg class="mt-0.5 h-4 w-4 flex-shrink-0 text-muted" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="m9 18 6-6-6-6"/>
                            </svg>
                        </div>
                        <div class="mt-3"><x-ui.badge :status="$d->status">{{ $d->status }}</x-ui.badge></div>
                    </a>
                @empty
                    <x-ui.empty-state title="Belum ada pengajuan" />
                @endforelse
            </div>
            <div class="overflow-x-auto">
                <table class="hidden w-full min-w-[560px] text-sm md:table">
                    <thead>
                        <tr class="border-b border-line bg-slate-50/70 text-left text-[11px] font-semibold uppercase tracking-[0.1em] text-muted">
                            <th class="px-5 py-3.5 font-medium sm:px-6">Judul</th>
                            <th class="px-5 py-3.5 font-medium">Kategori</th>
                            <th class="px-5 py-3.5 font-medium">Tanggal</th>
                            <th class="px-5 py-3.5 font-medium">Status</th>
                            <th class="px-5 py-3.5 font-medium"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line/80">
                        @forelse($latest as $d)
                            @php($detailRoute = match ($d->letter_kind) {
                                \App\Models\Dispensation::KIND_TEACHER_DUTY => route('guru.activities.show', $d),
                                \App\Models\Dispensation::KIND_TEACHER_PERMIT => route('guru.teacher-permits.show', $d),
                                default => route('guru.dispensations.show', $d),
                            })
                            <tr class="transition hover:bg-slate-50/70">
                                <td class="px-5 py-4 font-medium text-ink sm:px-6">{{ $d->title }}</td>
                                <td class="px-5 py-4 text-muted">{{ $d->letterKindLabel() }}</td>
                                <td class="px-5 py-4 text-muted">{{ $d->date_start->format('d M Y') }}</td>
                                <td class="px-5 py-4"><x-ui.badge :status="$d->status">{{ $d->status }}</x-ui.badge></td>
                                <td class="px-5 py-4 text-right whitespace-nowrap space-x-3">
                                    <a href="{{ $detailRoute }}" class="font-medium text-primary hover:text-primary-dark">Detail</a>
                                    @if($d->isReadyForPrint())
                                        <a href="{{ route('dispensations.download', $d) }}" class="font-medium text-emerald-700 hover:underline">Unduh PDF</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5"><x-ui.empty-state title="Belum ada pengajuan" /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-app-layout>
