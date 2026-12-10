<x-app-layout>
    @php($student = $dispensation->recipients->first()?->student)
    <div class="max-w-5xl mx-auto space-y-6" data-realtime-refresh="piket-show-{{ $dispensation->id }}">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-ink">{{ $dispensation->title }}</h2>
                <p class="text-sm text-muted">Surat Izin Pribadi Siswa · {{ $dispensation->date_start->format('d M Y') }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                @if($dispensation->isReadyForPrint())
                    <a href="{{ route('dispensations.download', $dispensation) }}" class="inline-flex items-center rounded-lg bg-primary px-4 py-2 text-sm font-medium text-white hover:bg-primary-dark">Unduh PDF</a>
                    <a href="{{ route('dispensations.print', $dispensation) }}" target="_blank" class="inline-flex items-center rounded-lg bg-green-700 px-4 py-2 text-sm font-medium text-white hover:bg-green-800">Cetak Surat Izin</a>
                @endif
                <x-ui.badge :status="$dispensation->status">{{ $dispensation->status }}</x-ui.badge>
            </div>
        </div>

        <div class="grid lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 space-y-6">
                <div class="bg-surface border border-line rounded-xl p-5">
                    <h3 class="text-sm font-semibold text-ink mb-3">Detail Surat Izin</h3>
                    <dl class="grid sm:grid-cols-2 gap-x-6 gap-y-3 text-sm">
                        <div><dt class="text-muted">Siswa</dt><dd class="text-ink font-medium">{{ $student?->user?->name ?? $dispensation->applicant?->name }} ({{ $student?->nis ?? '-' }})</dd></div>
                        <div><dt class="text-muted">Kelas</dt><dd class="text-ink">{{ $student?->enrollments->firstWhere('is_active', true)?->class?->name ?? '-' }}</dd></div>
                        <div><dt class="text-muted">Jenis / Arah Izin</dt><dd class="text-ink">{{ $dispensation->other_type ?: $dispensation->type?->name }} · {{ $dispensation->permit_direction }}</dd></div>
                        <div><dt class="text-muted">Guru Piket Terjadwal</dt><dd class="text-ink">{{ $scheduledPicket?->teacher?->user?->name ?? 'Belum ada jadwal piket di hari tersebut' }}</dd></div>
                        <div><dt class="text-muted">Tanggal</dt><dd class="text-ink">{{ $dispensation->date_start->format('d M Y') }}{{ $dispensation->date_end ? ' s.d. '.$dispensation->date_end->format('d M Y') : '' }}</dd></div>
                        <div><dt class="text-muted">Jam</dt><dd class="text-ink">{{ $dispensation->time_start ?? '-' }} - {{ $dispensation->time_end ?? '-' }}</dd></div>
                        <div class="sm:col-span-2"><dt class="text-muted">Alasan</dt><dd class="text-ink">{{ $dispensation->reason }}</dd></div>
                        @if($dispensation->rejection_reason)
                            <div class="sm:col-span-2"><dt class="text-muted">Alasan Penolakan</dt><dd class="text-red-600">{{ $dispensation->rejection_reason }}</dd></div>
                        @endif
                    </dl>
                </div>

                @if($dispensation->attachments->isNotEmpty())
                    <div class="bg-surface border border-line rounded-xl p-5">
                        <h3 class="text-sm font-semibold text-ink mb-3">Lampiran</h3>
                        <ul class="text-sm space-y-2">
                            @foreach($dispensation->attachments as $a)
                                <li><a href="{{ asset('storage/'.$a->file_path) }}" target="_blank" class="text-primary hover:underline">{{ $a->file_name }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>

            <div class="space-y-6">
                <div class="bg-surface border border-line rounded-xl p-5">
                    <h3 class="text-sm font-semibold text-ink mb-4">Riwayat Persetujuan</h3>
                    <ol class="relative border-l border-line ml-2 pl-4 space-y-4">
                        @forelse($dispensation->approvals as $approval)
                            <li class="relative">
                                <span class="absolute -left-[21px] mt-1.5 h-2.5 w-2.5 rounded-full {{ $approval->status === 'APPROVED' ? 'bg-green-500' : 'bg-red-500' }}"></span>
                                <div class="text-sm font-medium text-ink">{{ $approval->stage }} — {{ $approval->status }}</div>
                                <div class="text-xs text-muted">{{ $approval->reviewer->name }} · {{ $approval->reviewed_at?->format('d M Y H:i') }}</div>
                                @if($approval->notes)<div class="text-xs text-muted mt-1">{{ $approval->notes }}</div>@endif
                            </li>
                        @empty
                            <li class="ml-4 text-sm text-muted">Menunggu verifikasi Wali Kelas.</li>
                        @endforelse
                    </ol>
                </div>

                @if($dispensation->status === 'TEACHER_VERIFIED')
                    <div class="bg-surface border border-line rounded-xl p-5 space-y-3">
                        <h3 class="text-sm font-semibold text-ink">Konfirmasi Guru Piket</h3>
                        <p class="text-xs text-muted">Nama guru piket di surat cetak akan otomatis memakai nama guru piket sesuai jadwal.</p>
                        <form method="POST" action="{{ route('piket.permits.confirm', $dispensation) }}">
                            @csrf
                            <input type="hidden" name="approved" value="1">
                            <x-ui.input
                                label="Nama Security"
                                name="security_name"
                                :value="old('security_name', $dispensation->security_name ?: $scheduledPicket?->security_name ?: auth()->user()->security_name)"
                                :error="$errors->first('security_name')"
                            />
                            <x-ui.button type="submit" class="w-full">Konfirmasi &amp; Siapkan Cetak</x-ui.button>
                        </form>
                        <x-ui.button variant="danger" class="w-full" onclick="document.getElementById('reject-permit-modal').classList.remove('hidden')">Tolak Izin</x-ui.button>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <x-ui.modal title="Tolak Surat Izin" id="reject-permit-modal" class="hidden">
        <form method="POST" action="{{ route('piket.permits.confirm', $dispensation) }}" class="space-y-4">
            @csrf
            <input type="hidden" name="approved" value="0">
            <x-ui.input label="Alasan Penolakan" name="notes" required :error="$errors->first('notes')" />
            <div class="flex justify-end gap-3">
                <x-ui.button type="button" variant="secondary" onclick="document.getElementById('reject-permit-modal').classList.add('hidden')">Batal</x-ui.button>
                <x-ui.button type="submit" variant="danger">Tolak</x-ui.button>
            </div>
        </form>
    </x-ui.modal>
</x-app-layout>
