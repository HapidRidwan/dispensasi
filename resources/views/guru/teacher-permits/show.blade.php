<x-app-layout>
    <div class="max-w-4xl mx-auto space-y-6" data-realtime-refresh="guru-permit-{{ $permit->id }}">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-ink">{{ $permit->title }}</h2>
                <p class="text-sm text-muted">Surat Dinas Guru · {{ $permit->other_type ?: $permit->type?->name }} · {{ $permit->date_start->format('d M Y') }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                @if($permit->isReadyForPrint())
                    <a href="{{ route('dispensations.download', $permit) }}" class="inline-flex items-center rounded-lg bg-primary px-3.5 py-2 text-sm font-medium text-white hover:bg-primary-dark">Unduh PDF</a>
                    <a href="{{ route('dispensations.print', $permit) }}" target="_blank" class="inline-flex items-center rounded-lg bg-green-700 px-3.5 py-2 text-sm font-medium text-white hover:bg-green-800">Cetak Surat Dinas</a>
                @endif
                <x-ui.badge :status="$permit->status">{{ $permit->status }}</x-ui.badge>
            </div>
        </div>

        <div class="bg-surface border border-line rounded-xl p-5">
            <h3 class="text-sm font-semibold text-ink mb-3">Detail Surat Dinas</h3>
            <dl class="grid sm:grid-cols-2 gap-x-6 gap-y-3 text-sm">
                <div><dt class="text-muted">Nama Guru</dt><dd class="text-ink">{{ $permit->applicant?->name }}</dd></div>
                <div><dt class="text-muted">NIP</dt><dd class="text-ink">{{ $permit->applicant?->teacher?->nip ?: '-' }}</dd></div>
                <div><dt class="text-muted">Tanggal</dt><dd class="text-ink">{{ $permit->date_start->format('d M Y') }}{{ $permit->date_end ? ' s.d. '.$permit->date_end->format('d M Y') : '' }}</dd></div>
                <div><dt class="text-muted">Jam</dt><dd class="text-ink">{{ $permit->time_start ?? '-' }} - {{ $permit->time_end ?? '-' }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-muted">Alamat Tujuan</dt><dd class="text-ink">{{ $permit->address ?: '-' }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-muted">Kelas / Jam Mengajar yang Ditinggalkan</dt><dd class="text-ink">{{ $permit->missed_classes ?: '-' }}</dd></div>
                @if(filled($permit->reason))
                    <div class="sm:col-span-2"><dt class="text-muted">Alasan</dt><dd class="text-ink">{{ $permit->reason }}</dd></div>
                @endif
                @if($permit->rejection_reason)
                    <div class="sm:col-span-2"><dt class="text-muted">Alasan Penolakan</dt><dd class="text-red-600">{{ $permit->rejection_reason }}</dd></div>
                @endif
            </dl>
        </div>

        <div class="bg-surface border border-line rounded-xl p-5">
            <h3 class="text-sm font-semibold text-ink mb-4">Riwayat Tata Usaha</h3>
            <ol class="relative border-l border-line ml-2 pl-4 space-y-4">
                @forelse($permit->approvals as $approval)
                    <li class="relative">
                        <span class="absolute -left-[21px] mt-1.5 h-2.5 w-2.5 rounded-full {{ $approval->status === 'APPROVED' ? 'bg-green-500' : 'bg-red-500' }}"></span>
                        <div class="text-sm font-medium text-ink">{{ $approval->stage }} — {{ $approval->status }}</div>
                        <div class="text-xs text-muted">{{ $approval->reviewer->name }} · {{ $approval->reviewed_at?->format('d M Y H:i') }}</div>
                        @if($approval->notes)<div class="text-xs text-muted mt-1">{{ $approval->notes }}</div>@endif
                    </li>
                @empty
                    <li class="ml-4 text-sm text-muted">Menunggu persetujuan Tata Usaha.</li>
                @endforelse
            </ol>
        </div>
    </div>
</x-app-layout>
