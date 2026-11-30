<x-app-layout>
    <div class="max-w-6xl mx-auto space-y-6" data-realtime-refresh="admin-reports">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-ink">{{ $activeMeta['label'] }}</h2>
                <p class="text-sm text-muted">{{ $activeMeta['description'] }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.reports.print', ['tab' => $activeTab, 'period' => $period, 'date' => $selectedDate, 'q' => $search]) }}" target="_blank" class="inline-flex items-center justify-center rounded-lg border border-line bg-surface px-4 py-2 text-sm font-medium text-ink hover:bg-background">Cetak Laporan</a>
                <a href="{{ route('admin.reports.export', ['tab' => $activeTab, 'period' => $period, 'date' => $selectedDate, 'q' => $search]) }}" class="inline-flex items-center justify-center rounded-lg bg-green-700 px-4 py-2 text-sm font-medium text-white hover:bg-green-800">Unduh Excel</a>
            </div>
        </div>

        {{-- Navigasi Tab Laporan Terpisah + Trafik Gabungan --}}
        <div class="flex flex-wrap gap-2 text-sm">
            @foreach($tabs as $tabKey => $tabInfo)
                <a href="{{ route('admin.reports.index', array_filter(['tab' => $tabKey, 'period' => $period, 'date' => $selectedDate, 'q' => $search])) }}"
                   class="px-3.5 py-2 rounded-full border font-medium transition {{ $activeTab === $tabKey ? 'bg-primary text-white border-primary' : 'border-line bg-surface text-muted hover:text-ink hover:bg-background' }}">
                    {{ $tabInfo['label'] }}
                </a>
            @endforeach
        </div>

        {{-- Filter Periode & Pencarian --}}
        <form method="GET" action="{{ route('admin.reports.index') }}" class="bg-surface border border-line rounded-xl p-4 flex flex-wrap items-end gap-3">
            <input type="hidden" name="tab" value="{{ $activeTab }}">
            <div>
                <label for="report-period" class="block text-sm font-medium text-ink">Periode Trafik</label>
                <select id="report-period" name="period" class="mt-1 rounded-lg border-line text-sm">
                    <option value="day" @selected($period === 'day')>Harian (14 hari)</option>
                    <option value="week" @selected($period === 'week')>Mingguan (12 minggu)</option>
                    <option value="month" @selected($period === 'month')>Bulanan (12 bulan)</option>
                    <option value="year" @selected($period === 'year')>Tahunan (5 tahun)</option>
                </select>
            </div>
            <x-ui.input label="Acuan Tanggal" name="date" type="date" :value="$selectedDate" />
            <x-ui.input label="Cari Data" name="q" :value="$search" placeholder="Nama, judul, nomor surat..." />
            <x-ui.button type="submit">Terapkan</x-ui.button>
        </form>

        {{-- Ringkasan Statistik --}}
        @if($activeTab === \App\Services\ReportService::TAB_TRAFFIC)
            <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
                <x-cards.stat-card label="Total Gabungan" :value="$total" />
                <x-cards.stat-card label="Izin Siswa" :value="$kindTotals[\App\Models\Dispensation::KIND_STUDENT_PERMIT] ?? 0" />
                <x-cards.stat-card label="Dispensasi Siswa" :value="$kindTotals[\App\Models\Dispensation::KIND_STUDENT_DISPENSATION] ?? 0" />
                <x-cards.stat-card label="Dispensasi Guru" :value="$kindTotals[\App\Models\Dispensation::KIND_TEACHER_PERMIT] ?? 0" />
                <x-cards.stat-card label="Surat Tugas Guru" :value="$kindTotals[\App\Models\Dispensation::KIND_TEACHER_DUTY] ?? 0" />
            </div>
        @else
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <x-cards.stat-card label="Total dalam Periode" :value="$total" />
                <x-cards.stat-card label="Disetujui / Terbit" :value="($byStatus['APPROVED'] ?? 0) + ($byStatus['PDF_GENERATED'] ?? 0) + ($byStatus['FINALIZED'] ?? 0) + ($byStatus['COMPLETED'] ?? 0)" />
                <x-cards.stat-card label="Menunggu Proses" :value="($byStatus['SUBMITTED'] ?? 0) + ($byStatus['TEACHER_VERIFIED'] ?? 0) + ($byStatus['ADMIN_REVIEW'] ?? 0)" />
                <x-cards.stat-card label="Ditolak" :value="$byStatus['REJECTED'] ?? 0" />
            </div>
        @endif

        {{-- Grafik Trafik --}}
        <section class="bg-surface border border-line rounded-xl p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-base font-semibold text-ink">
                        {{ $activeTab === \App\Services\ReportService::TAB_TRAFFIC ? 'Grafik Trafik Gabungan' : 'Grafik Trafik '.$activeMeta['label'] }}
                    </h3>
                    <p class="text-xs text-muted">{{ $periodLabel }} · {{ $start->locale('id')->translatedFormat('d M Y') }} – {{ $end->locale('id')->translatedFormat('d M Y') }}</p>
                </div>
                @if($activeTab === \App\Services\ReportService::TAB_TRAFFIC)
                    <div class="flex flex-wrap items-center gap-3 text-xs text-muted">
                        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-amber-500"></span> Izin Siswa</span>
                        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-primary"></span> Dispensasi Siswa</span>
                        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-emerald-600"></span> Dispensasi Guru</span>
                        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-violet-600"></span> Surat Tugas</span>
                    </div>
                @endif
            </div>

            <div class="space-y-2.5" role="img" aria-label="Grafik trafik {{ strtolower($periodLabel) }}">
                @foreach($trend as $point)
                    @php
                        $pointTotal = max(1, $point['total']);
                        $wPermit = $point['total'] > 0 ? round(($point['student_permit'] / $pointTotal) * $point['percentage'], 2) : 0;
                        $wStudDisp = $point['total'] > 0 ? round(($point['student_dispensation'] / $pointTotal) * $point['percentage'], 2) : 0;
                        $wTeacherPerm = $point['total'] > 0 ? round(($point['teacher_permit'] / $pointTotal) * $point['percentage'], 2) : 0;
                        $wDuty = max(0, $point['percentage'] - $wPermit - $wStudDisp - $wTeacherPerm);
                    @endphp
                    <div class="grid grid-cols-[4.5rem_minmax(0,1fr)_auto] items-center gap-3 rounded-lg px-1.5 py-0.5 text-xs transition hover:bg-slate-50/80">
                        <span class="text-right text-muted">{{ $point['label'] }}</span>
                        <div class="flex h-3.5 overflow-hidden rounded-full bg-slate-100">
                            @if($activeTab === \App\Services\ReportService::TAB_TRAFFIC)
                                <div class="app-bar-fill h-full bg-amber-500" style="width: {{ $wPermit }}%" title="Izin Siswa: {{ $point['student_permit'] }}"></div>
                                <div class="app-bar-fill h-full bg-primary" style="width: {{ $wStudDisp }}%" title="Dispensasi Siswa: {{ $point['student_dispensation'] }}"></div>
                                <div class="app-bar-fill h-full bg-emerald-600" style="width: {{ $wTeacherPerm }}%" title="Dispensasi Guru: {{ $point['teacher_permit'] }}"></div>
                                <div class="app-bar-fill h-full bg-violet-600" style="width: {{ $wDuty }}%" title="Surat Tugas: {{ $point['teacher_duty'] }}"></div>
                            @else
                                <div class="app-bar-fill h-full bg-primary" style="width: {{ $point['percentage'] }}%"></div>
                            @endif
                        </div>
                        <span class="text-right font-medium text-ink whitespace-nowrap">
                            {{ $point['total'] }}
                            @if($activeTab === \App\Services\ReportService::TAB_TRAFFIC && $point['total'] > 0)
                                <span class="text-muted font-normal">
                                    ({{ $point['student_permit'] }}/{{ $point['student_dispensation'] }}/{{ $point['teacher_permit'] }}/{{ $point['teacher_duty'] }})
                                </span>
                            @endif
                        </span>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Tabel Data Terpisah / Gabungan --}}
        <section class="bg-surface border border-line rounded-xl overflow-hidden">
            <div class="px-5 py-4 border-b border-line flex items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm font-semibold text-ink">Rincian Data — {{ $activeMeta['label'] }}</h3>
                    <p class="text-xs text-muted">{{ $items->total() }} data ditemukan pada rentang periode ini.</p>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[780px] text-sm">
                    <thead>
                        <tr class="text-left text-xs uppercase tracking-wide text-muted border-b border-line">
                            <th class="px-5 py-3 font-medium">Tanggal</th>
                            @if($activeTab === \App\Services\ReportService::TAB_TRAFFIC)
                                <th class="px-5 py-3 font-medium">Kategori Surat</th>
                            @endif
                            <th class="px-5 py-3 font-medium">Judul / Keperluan</th>
                            @if($activeTab === \App\Services\ReportService::TAB_STUDENT_PERMIT)
                                <th class="px-5 py-3 font-medium">Siswa</th>
                                <th class="px-5 py-3 font-medium">Arah</th>
                                <th class="px-5 py-3 font-medium">Guru Piket</th>
                            @elseif($activeTab === \App\Services\ReportService::TAB_STUDENT_DISPENSATION)
                                <th class="px-5 py-3 font-medium">Siswa Peserta</th>
                                <th class="px-5 py-3 font-medium">Tujuan / Lokasi</th>
                                <th class="px-5 py-3 font-medium">No. Surat</th>
                            @elseif($activeTab === \App\Services\ReportService::TAB_TEACHER_PERMIT)
                                <th class="px-5 py-3 font-medium">Guru</th>
                                <th class="px-5 py-3 font-medium">Kelas Ditinggalkan</th>
                                <th class="px-5 py-3 font-medium">No. Surat</th>
                            @elseif($activeTab === \App\Services\ReportService::TAB_TEACHER_DUTY)
                                <th class="px-5 py-3 font-medium">Guru Pendamping</th>
                                <th class="px-5 py-3 font-medium">Peserta Siswa</th>
                                <th class="px-5 py-3 font-medium">No. Surat</th>
                            @else
                                <th class="px-5 py-3 font-medium">Pengaju / Terkait</th>
                                <th class="px-5 py-3 font-medium">Jenis</th>
                            @endif
                            <th class="px-5 py-3 font-medium">Status</th>
                            <th class="px-5 py-3 font-medium text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse($items as $item)
                            <tr>
                                <td class="px-5 py-3 text-muted whitespace-nowrap">{{ $item->date_start->format('d M Y') }}</td>
                                @if($activeTab === \App\Services\ReportService::TAB_TRAFFIC)
                                    <td class="px-5 py-3 text-muted">{{ $item->letterKindLabel() }}</td>
                                @endif
                                <td class="px-5 py-3 text-ink font-medium">{{ $item->title }}</td>
                                @if($activeTab === \App\Services\ReportService::TAB_STUDENT_PERMIT)
                                    <td class="px-5 py-3 text-muted">{{ $item->recipients->map(fn ($r) => $r->student?->user?->name)->filter()->implode(', ') ?: $item->applicant->name }}</td>
                                    <td class="px-5 py-3 text-muted">{{ $item->permit_direction }}</td>
                                    <td class="px-5 py-3 text-muted">{{ $item->resolvedPicketAssignment()?->teacher?->user?->name ?? '-' }}</td>
                                @elseif($activeTab === \App\Services\ReportService::TAB_STUDENT_DISPENSATION)
                                    <td class="px-5 py-3 text-muted">{{ $item->recipients->map(fn ($r) => $r->student?->user?->name)->filter()->implode(', ') ?: '-' }}</td>
                                    <td class="px-5 py-3 text-muted">{{ $item->destination ?: $item->location ?: '-' }}</td>
                                    <td class="px-5 py-3 text-muted">{{ $item->document_number ?? '-' }}</td>
                                @elseif($activeTab === \App\Services\ReportService::TAB_TEACHER_PERMIT)
                                    <td class="px-5 py-3 text-muted">{{ $item->applicant->name }}</td>
                                    <td class="px-5 py-3 text-muted">{{ $item->missed_classes ?: '-' }}</td>
                                    <td class="px-5 py-3 text-muted">{{ $item->document_number ?? '-' }}</td>
                                @elseif($activeTab === \App\Services\ReportService::TAB_TEACHER_DUTY)
                                    <td class="px-5 py-3 text-muted">{{ $item->responsibles->map(fn ($r) => $r->teacher?->user?->name)->filter()->implode(', ') ?: $item->applicant->name }}</td>
                                    <td class="px-5 py-3 text-muted">{{ $item->recipients->count() }} siswa</td>
                                    <td class="px-5 py-3 text-muted">{{ $item->document_number ?? '-' }}</td>
                                @else
                                    <td class="px-5 py-3 text-muted">{{ $item->applicant->name }}</td>
                                    <td class="px-5 py-3 text-muted">{{ $item->other_type ?: $item->type?->name }}</td>
                                @endif
                                <td class="px-5 py-3"><x-ui.badge :status="$item->status">{{ $item->status }}</x-ui.badge></td>
                                <td class="px-5 py-3 text-right"><a href="{{ route('admin.dispensations.show', $item) }}" class="text-primary hover:underline">Detail</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="7"><x-ui.empty-state title="Belum ada data pada laporan ini" /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-5 py-3 border-t border-line">{{ $items->links() }}</div>
        </section>

        {{-- Log Aktivitas Terfilter --}}
        <div class="bg-surface border border-line rounded-xl">
            <div class="px-5 py-4 border-b border-line">
                <h3 class="text-sm font-semibold text-ink">Log Aktivitas Terbaru</h3>
            </div>
            <div class="divide-y divide-line">
                @forelse($logs as $log)
                    <div class="px-5 py-3 text-sm">
                        <span class="text-ink font-medium">{{ $log->user->name }}</span>
                        <span class="text-muted">— {{ $log->description ?? $log->action }}</span>
                        @if($log->dispensation)
                            <span class="text-xs text-muted">({{ $log->dispensation->title }})</span>
                        @endif
                        @if($log->new_status)
                            <x-ui.badge :status="$log->new_status">{{ $log->new_status }}</x-ui.badge>
                        @endif
                        <span class="text-xs text-muted ml-2">{{ $log->created_at?->diffForHumans() }}</span>
                    </div>
                @empty
                    <x-ui.empty-state title="Belum ada aktivitas" />
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
