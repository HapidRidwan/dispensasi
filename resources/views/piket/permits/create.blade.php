<x-app-layout>
    @php
        $otherTypeId = $types->first(fn ($type) => mb_strtolower(trim($type->name)) === 'lainnya')?->id;
        $isOtherTypeSelected = $otherTypeId && (int) old('type_id') === $otherTypeId;
        $studentItems = $students->map(fn ($s) => [
            'id' => $s->id,
            'name' => $s->user->name,
            'nis' => $s->nis,
            'class' => $s->enrollments->firstWhere('is_active', true)?->class?->name ?? '-',
        ])->values();
    @endphp
    <div class="max-w-4xl mx-auto space-y-6">
        <div>
            <h2 class="text-lg font-semibold text-ink">Buat Surat Izin Siswa</h2>
            <p class="text-sm text-muted">Surat izin pribadi siswa yang dibuat oleh Guru Piket langsung disetujui dan siap dicetak dengan nama guru piket terjadwal.</p>
        </div>

        <form method="POST" action="{{ route('piket.permits.store') }}" enctype="multipart/form-data" class="grid lg:grid-cols-3 gap-6">
            @csrf
            <div class="lg:col-span-2 bg-surface border border-line rounded-xl p-5 space-y-4">
                <h3 class="text-sm font-semibold text-ink">Data Surat Izin</h3>
                <div x-data="{ isOtherType: @js($isOtherTypeSelected) }">
                    <x-ui.select label="Kategori Izin" name="type_id" required :error="$errors->first('type_id')" @change="isOtherType = $event.target.selectedOptions[0].dataset.other === 'true'">
                        <option value="">Pilih kategori izin</option>
                        @foreach($types as $type)
                            <option value="{{ $type->id }}" data-other="{{ mb_strtolower(trim($type->name)) === 'lainnya' ? 'true' : 'false' }}" @selected(old('type_id') == $type->id)>{{ $type->name }}</option>
                        @endforeach
                    </x-ui.select>
                    <div x-show="isOtherType"
                         x-transition:enter="transition ease-out duration-250"
                         x-transition:enter-start="opacity-0 -translate-y-1.5"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-150"
                         x-transition:leave-start="opacity-100 translate-y-0"
                         x-transition:leave-end="opacity-0 -translate-y-1.5"
                         x-cloak>
                        <x-ui.input class="mt-3" label="Nama kategori lainnya" name="other_type" :value="old('other_type')" x-bind:required="isOtherType" x-bind:disabled="!isOtherType" :error="$errors->first('other_type')" />
                    </div>
                </div>
                <x-ui.input label="Judul / Keperluan" name="title" :value="old('title')" required placeholder="Contoh: Izin pulang lebih awal" :error="$errors->first('title')" />
                <x-ui.select label="Arah Izin" name="permit_direction" required :error="$errors->first('permit_direction')">
                    <option value="KELUAR" @selected(old('permit_direction', 'KELUAR') === 'KELUAR')>Keluar kelas / sekolah</option>
                    <option value="MASUK" @selected(old('permit_direction') === 'MASUK')>Masuk kelas / terlambat</option>
                </x-ui.select>
                <div class="grid sm:grid-cols-2 gap-4">
                    <x-ui.input label="Tanggal Mulai" name="date_start" type="date" :value="old('date_start', now()->toDateString())" required :error="$errors->first('date_start')" />
                    <x-ui.input label="Tanggal Selesai (opsional)" name="date_end" type="date" :value="old('date_end')" :error="$errors->first('date_end')" />
                </div>
                <div class="grid sm:grid-cols-2 gap-4">
                    <x-ui.input label="Waktu Mulai" name="time_start" type="time" :value="old('time_start')" />
                    <x-ui.input label="Waktu Selesai" name="time_end" type="time" :value="old('time_end')" />
                </div>
                <x-ui.input label="Alasan Lengkap (opsional)" name="reason" :value="old('reason')" :error="$errors->first('reason')" />
            </div>

            <div class="space-y-6">
                <div class="bg-surface border border-line rounded-xl p-5 space-y-4" x-data="{ q: '', students: @js($studentItems), selectedStudentId: @js((string) old('student_ids.0', '')) }">
                    <h3 class="text-sm font-semibold text-ink">Siswa</h3>
                    <x-ui.input label="Cari Siswa" x-model="q" placeholder="Filter nama atau NIS..." />
                    <div>
                        <label class="block text-sm font-medium text-ink mb-1">Pilih Siswa</label>
                        <select name="student_ids[]" x-model="selectedStudentId" required class="w-full rounded-lg border border-line bg-white text-sm text-ink focus:border-primary focus:ring-primary/20">
                            <option value="">Pilih satu siswa</option>
                            <template x-for="s in students.filter(x => q.trim() === '' || x.name.toLowerCase().includes(q.toLowerCase()) || x.nis.includes(q))" :key="s.id">
                                <option :value="s.id" x-text="s.name + ' (' + s.nis + ') · ' + s.class"></option>
                            </template>
                        </select>
                        <p class="mt-1 text-xs text-muted">Surat izin pribadi hanya untuk satu siswa.</p>
                        @error('student_ids')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        @error('student_ids.*')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="bg-surface border border-line rounded-xl p-5 space-y-2 text-xs text-muted">
                    <h3 class="text-sm font-semibold text-ink">Guru Piket Terjadwal Hari Ini</h3>
                    @forelse($todayPickets as $assignment)
                        <div class="text-ink">{{ $assignment->teacher->user->name }} ({{ substr($assignment->start_time, 0, 5) }}–{{ substr($assignment->end_time, 0, 5) }})</div>
                    @empty
                        <div>Belum ada jadwal piket hari ini.</div>
                    @endforelse
                </div>

                <div class="bg-surface border border-line rounded-xl p-5 space-y-4">
                    <h3 class="text-sm font-semibold text-ink">Bukti / Lampiran</h3>
                    <x-ui.input label="File (opsional)" name="file" type="file" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" help="PDF, JPG, PNG, DOC. Maks 5MB." :error="$errors->first('file')" />
                </div>

                <x-ui.button type="submit" class="w-full">Buat &amp; Siapkan Cetak</x-ui.button>
            </div>
        </form>
    </div>
</x-app-layout>
