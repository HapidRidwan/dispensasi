<x-app-layout>
    @php($picketTeacher = $dispensation->resolvedPicketAssignment()?->teacher?->user?->name)
    <div class="max-w-4xl mx-auto space-y-6" data-realtime-refresh="siswa-show-{{ $dispensation->id }}">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-ink">{{ $dispensation->title }}</h2>
                <p class="text-sm text-muted">
                    {{ $dispensation->letter_kind === \App\Models\Dispensation::KIND_TEACHER_DUTY ? 'Dispensasi Kegiatan (Surat Tugas)' : $dispensation->letterKindLabel() }}
                    · {{ $dispensation->other_type ?: $dispensation->type->name }} · {{ $dispensation->date_start->format('d M Y') }}
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                @if($dispensation->isReadyForPrint())
                    <a href="{{ route('dispensations.download', $dispensation) }}" class="inline-flex items-center rounded-lg bg-primary px-3.5 py-2 text-sm font-medium text-white hover:bg-primary-dark">Unduh PDF</a>
                    <a href="{{ route('dispensations.print', $dispensation) }}" target="_blank" class="inline-flex items-center rounded-lg bg-green-700 px-3.5 py-2 text-sm font-medium text-white hover:bg-green-800">
                        {{ $dispensation->isStudentPermit() ? 'Cetak Surat Izin' : 'Cetak Surat Dispensasi' }}
                    </a>
                @endif
                <x-ui.badge :status="$dispensation->status">{{ $dispensation->status }}</x-ui.badge>
            </div>
        </div>

        <div class="bg-surface border border-line rounded-xl p-5">
            <h3 class="text-sm font-semibold text-ink mb-3">Detail</h3>
            <dl class="grid sm:grid-cols-2 gap-x-6 gap-y-3 text-sm">
                <div><dt class="text-muted">Tanggal</dt><dd class="text-ink">{{ $dispensation->date_start->format('d M Y') }} {{ $dispensation->date_end ? ' - '.$dispensation->date_end->format('d M Y') : '' }}</dd></div>
                <div><dt class="text-muted">Waktu</dt><dd class="text-ink">{{ $dispensation->time_start ?? '-' }} - {{ $dispensation->time_end ?? '-' }}</dd></div>
                <div><dt class="text-muted">Lokasi</dt><dd class="text-ink">{{ $dispensation->location ?? '-' }}</dd></div>
                <div><dt class="text-muted">Tujuan</dt><dd class="text-ink">{{ $dispensation->destination ?? '-' }}</dd></div>
                @if($dispensation->address)
                    <div class="sm:col-span-2"><dt class="text-muted">Alamat</dt><dd class="text-ink">{{ $dispensation->address }}</dd></div>
                @endif
                @if($dispensation->isStudentPermit())
                    <div><dt class="text-muted">Guru Piket</dt><dd class="text-ink">{{ $picketTeacher ?? 'Menunggu jadwal piket' }}</dd></div>
                    <div><dt class="text-muted">Arah Izin</dt><dd class="text-ink">{{ $dispensation->permit_direction }}</dd></div>
                @endif
                @if(filled($dispensation->reason))
                    <div class="sm:col-span-2"><dt class="text-muted">Alasan / Keperluan</dt><dd class="text-ink">{{ $dispensation->reason }}</dd></div>
                @endif
                @if($dispensation->rejection_reason)
                    <div class="sm:col-span-2"><dt class="text-muted">Alasan Penolakan</dt><dd class="text-red-600">{{ $dispensation->rejection_reason }}</dd></div>
                @endif
            </dl>
        </div>

        @if(! $dispensation->isStudentPermit() && $dispensation->recipients->count() > 1)
            <div class="bg-surface border border-line rounded-xl p-5">
                <h3 class="text-sm font-semibold text-ink mb-3">Anggota / Peserta</h3>
                <ul class="text-sm space-y-1.5">
                    @foreach($dispensation->recipients as $r)
                        <li class="text-ink">{{ $r->student->user->name }} <span class="text-muted">({{ $r->student->nis }})</span></li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if($dispensation->document)
            <div class="bg-surface border border-line rounded-xl p-5">
                <h3 class="text-sm font-semibold text-ink mb-3">Dokumen Resmi</h3>
                <div class="text-sm">
                    <div class="text-ink font-medium">{{ $dispensation->document->document_number }}</div>
                    <div class="text-muted text-xs mt-1">Status: {{ $dispensation->document->document_status }}</div>
                </div>
            </div>
        @endif

        <div class="bg-surface border border-line rounded-xl p-5">
            <h3 class="text-sm font-semibold text-ink mb-4">Riwayat</h3>
            <ol class="relative border-l border-line ml-2 pl-4 space-y-4">
                @forelse($dispensation->approvals as $approval)
                    <li class="relative">
                        <span class="absolute -left-[21px] mt-1.5 h-2.5 w-2.5 rounded-full {{ $approval->status === 'APPROVED' ? 'bg-green-500' : 'bg-red-500' }}"></span>
                        <div class="text-sm font-medium text-ink">{{ $approval->stage }} — {{ $approval->status }}</div>
                        <div class="text-xs text-muted">{{ $approval->reviewer->name }} · {{ $approval->reviewed_at?->format('d M Y H:i') }}</div>
                        @if($approval->notes)<div class="text-xs text-muted mt-1">{{ $approval->notes }}</div>@endif
                    </li>
                @empty
                    <li class="ml-4 text-sm text-muted">Menunggu proses persetujuan.</li>
                @endforelse
            </ol>
        </div>
    </div>
</x-app-layout>
