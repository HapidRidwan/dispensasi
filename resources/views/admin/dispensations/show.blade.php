<x-app-layout>
    <div class="max-w-5xl mx-auto space-y-6" data-realtime-refresh="admin-show-{{ $dispensation->id }}">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-ink">{{ $dispensation->title }}</h2>
                <p class="text-sm text-muted">{{ $dispensation->letterKindLabel() }} · {{ $dispensation->other_type ?: $dispensation->type->name }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                @if($dispensation->isReadyForPrint())
                    <a href="{{ route('dispensations.download', $dispensation) }}" class="inline-flex items-center rounded-lg bg-primary px-3.5 py-2 text-sm font-medium text-white hover:bg-primary-dark">Unduh PDF</a>
                    <a href="{{ route('dispensations.print', $dispensation) }}" target="_blank" class="inline-flex items-center rounded-lg bg-green-700 px-3.5 py-2 text-sm font-medium text-white hover:bg-green-800">
                        {{ match($dispensation->letter_kind) {
                            \App\Models\Dispensation::KIND_STUDENT_PERMIT => 'Cetak Kartu Izin',
                            \App\Models\Dispensation::KIND_TEACHER_PERMIT => 'Cetak Surat Dinas Guru',
                            \App\Models\Dispensation::KIND_TEACHER_DUTY => 'Cetak Surat Tugas',
                            default => 'Cetak Surat Dispensasi',
                        } }}
                    </a>
                @endif
                <x-ui.badge :status="$dispensation->status">{{ $dispensation->status }}</x-ui.badge>
            </div>
        </div>

        <div class="grid lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 space-y-6">
                <div class="bg-surface border border-line rounded-xl p-5 space-y-4">
                    <h3 class="text-sm font-semibold text-ink">Informasi Pengajuan</h3>
                    <dl class="grid sm:grid-cols-2 gap-x-6 gap-y-3 text-sm">
                        <div><dt class="text-muted">Pengaju</dt><dd class="text-ink">{{ $dispensation->applicant->name }}</dd></div>
                        <div><dt class="text-muted">Kategori Surat</dt><dd class="text-ink">{{ $dispensation->letterKindLabel() }}</dd></div>
                        <div><dt class="text-muted">Jenis</dt><dd class="text-ink">{{ $dispensation->other_type ?: $dispensation->type->name }}</dd></div>
                        <div><dt class="text-muted">Nomor Surat</dt><dd class="text-ink">{{ $dispensation->document_number ?? '-' }}</dd></div>
                        <div><dt class="text-muted">Tanggal Mulai</dt><dd class="text-ink">{{ $dispensation->date_start->format('d M Y') }}</dd></div>
                        <div><dt class="text-muted">Tanggal Selesai</dt><dd class="text-ink">{{ $dispensation->date_end?->format('d M Y') ?? '-' }}</dd></div>
                        <div><dt class="text-muted">Waktu</dt><dd class="text-ink">{{ $dispensation->time_start ?? '-' }} - {{ $dispensation->time_end ?? '-' }}</dd></div>
                        <div><dt class="text-muted">Lokasi / Tujuan</dt><dd class="text-ink">{{ $dispensation->destination ?: $dispensation->location ?: '-' }}</dd></div>
                        @if($dispensation->address)
                            <div class="sm:col-span-2"><dt class="text-muted">Alamat</dt><dd class="text-ink">{{ $dispensation->address }}</dd></div>
                        @endif
                        @if($dispensation->missed_classes)
                            <div class="sm:col-span-2"><dt class="text-muted">Kelas / Jam Mengajar yang Ditinggalkan</dt><dd class="text-ink">{{ $dispensation->missed_classes }}</dd></div>
                        @endif
                        @if($dispensation->isStudentPermit())
                            <div><dt class="text-muted">Guru Piket</dt><dd class="text-ink">{{ $dispensation->resolvedPicketAssignment()?->teacher?->user?->name ?? '-' }}</dd></div>
                        @endif
                        @if(filled($dispensation->reason))
                            <div class="sm:col-span-2"><dt class="text-muted">Alasan / Keperluan</dt><dd class="text-ink">{{ $dispensation->reason }}</dd></div>
                        @endif
                        @if($dispensation->rejection_reason)
                            <div class="sm:col-span-2"><dt class="text-muted">Alasan Penolakan</dt><dd class="text-red-600">{{ $dispensation->rejection_reason }}</dd></div>
                        @endif
                    </dl>
                </div>

                @if($dispensation->recipients->isNotEmpty())
                    <div class="bg-surface border border-line rounded-xl p-5">
                        <h3 class="text-sm font-semibold text-ink mb-3">Peserta Siswa ({{ $dispensation->recipients->count() }})</h3>
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm">
                                <thead>
                                    <tr class="text-left text-xs uppercase tracking-wide text-muted border-b border-line">
                                        <th class="py-2 pr-4 font-medium">Nama</th>
                                        <th class="py-2 pr-4 font-medium">NIS</th>
                                        <th class="py-2 font-medium">Kelas</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-line">
                                    @foreach($dispensation->recipients as $r)
                                        <tr>
                                            <td class="py-2 pr-4 text-ink">{{ $r->student->user->name }}</td>
                                            <td class="py-2 pr-4 text-muted">{{ $r->student->nis }}</td>
                                            <td class="py-2 text-muted">{{ $r->student->enrollments->firstWhere('is_active', true)?->class?->name ?? '-' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif

                @if($dispensation->responsibles->isNotEmpty())
                    <div class="bg-surface border border-line rounded-xl p-5">
                        <h3 class="text-sm font-semibold text-ink mb-3">Guru Terkait / Pendamping</h3>
                        <ul class="text-sm space-y-2">
                            @foreach($dispensation->responsibles as $r)
                                <li class="flex justify-between"><span class="text-ink">{{ $r->teacher->user->name }}</span><span class="text-muted">{{ $r->responsibility_type }}</span></li>
                            @endforeach
                        </ul>
                    </div>
                @endif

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
                            <li class="ml-4 text-sm text-muted">Belum ada riwayat verifikasi.</li>
                        @endforelse
                    </ol>
                </div>

                @if($dispensation->isStudentPermit())
                    <div class="bg-surface border border-line rounded-xl p-5 text-xs text-muted">
                        Surat Izin Pribadi Siswa dikonfirmasi &amp; dicetak oleh <strong>Guru Piket</strong>. Tata Usaha memiliki akses lihat untuk laporan dan arsip.
                    </div>
                @elseif($dispensation->isStudentDispensation() && $dispensation->status === 'SUBMITTED')
                    <div class="bg-surface border border-line rounded-xl p-5 text-xs text-muted">
                        Dispensasi kegiatan ini masih menunggu verifikasi dari <strong>Pembina Ekstrakurikuler / Guru Pembimbing terkait</strong> sebelum dapat diproses Tata Usaha.
                    </div>
                @else
                    @if(in_array($dispensation->status, ['SUBMITTED', 'TEACHER_VERIFIED', 'ADMIN_REVIEW'], true))
                        <div class="bg-surface border border-line rounded-xl p-5 space-y-3">
                            <x-ui.button class="w-full" onclick="document.getElementById('approve-modal').classList.remove('hidden')">Setujui (Tata Usaha)</x-ui.button>
                            <x-ui.button variant="danger" class="w-full" onclick="document.getElementById('reject-modal').classList.remove('hidden')">Tolak</x-ui.button>
                        </div>
                    @elseif($dispensation->status === 'APPROVED' && ! $dispensation->document)
                        <div class="bg-surface border border-line rounded-xl p-5 space-y-3">
                            <form method="POST" action="{{ route('admin.dispensations.generate-document', $dispensation) }}">
                                @csrf
                                <x-ui.button type="submit" class="w-full">Terbitkan Nomor Surat</x-ui.button>
                            </form>
                        </div>
                    @endif
                @endif
            </div>
        </div>
    </div>

    @if(! $dispensation->isStudentPermit())
        <x-ui.modal title="Setujui Pengajuan (Tata Usaha)" id="approve-modal" class="hidden">
            <form method="POST" action="{{ route('admin.dispensations.approve', $dispensation) }}" class="space-y-4">
                @csrf
                <x-ui.input label="Catatan (opsional)" name="notes" />
                <div class="flex justify-end gap-3">
                    <x-ui.button type="button" variant="secondary" onclick="document.getElementById('approve-modal').classList.add('hidden')">Batal</x-ui.button>
                    <x-ui.button type="submit">Setujui</x-ui.button>
                </div>
            </form>
        </x-ui.modal>

        <x-ui.modal title="Tolak Pengajuan" id="reject-modal" class="hidden">
            <form method="POST" action="{{ route('admin.dispensations.reject', $dispensation) }}" class="space-y-4">
                @csrf
                <x-ui.input label="Alasan Penolakan" name="notes" required :error="$errors->first('notes')" />
                <div class="flex justify-end gap-3">
                    <x-ui.button type="button" variant="secondary" onclick="document.getElementById('reject-modal').classList.add('hidden')">Batal</x-ui.button>
                    <x-ui.button type="submit" variant="danger">Tolak</x-ui.button>
                </div>
            </form>
        </x-ui.modal>
    @endif
</x-app-layout>
