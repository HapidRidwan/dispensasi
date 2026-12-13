<x-app-layout>
    @php
        $otherTypeId = $types->first(fn ($type) => mb_strtolower(trim($type->name)) === 'lainnya')?->id;
        $isOtherTypeSelected = $otherTypeId && (int) old('type_id') === $otherTypeId;
        $extracurricularTypeId = $types->first(fn ($type) => mb_strtolower(trim($type->name)) === 'ekstrakurikuler')?->id;
        $isExtracurricularSelected = $extracurricularTypeId && (int) old('type_id') === $extracurricularTypeId;
        $selfStudentId = auth()->user()->student?->id;
        $studentItems = $students
            ->where('id', '!=', $selfStudentId)
            ->map(fn ($s) => [
                'id' => $s->id,
                'name' => $s->user->name,
                'nis' => $s->nis,
                'class' => $s->enrollments->firstWhere('is_active', true)?->class?->name ?? '-',
            ])
            ->values();
        $selectedStudents = $studentItems->whereIn('id', array_map('intval', (array) old('student_ids', [])))->values();
        $classOptions = $studentItems->pluck('class')->unique()->sort()->values();
        $extracurricularType = $types->first(fn ($type) => mb_strtolower(trim($type->name)) === 'ekstrakurikuler');
        $extracurricularNames = collect($extracurricularType?->children ?? [])
            ->pluck('name')
            ->merge($extracurricularAssignments->pluck('activity_name'))
            ->filter()
            ->unique()
            ->sort()
            ->values();
    @endphp
    <div class="max-w-5xl mx-auto space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-ink">Ajukan Dispensasi Kegiatan / Lomba / Acara</h2>
                <p class="text-sm text-muted">Untuk pengayaan, acara, event, atau perlombaan. Pengajuan diteruskan ke pembina/pembimbing terkait dan Tata Usaha (bisa perorangan atau kelompok).</p>
            </div>
            <a href="{{ route('siswa.dispensations.create') }}" class="text-sm font-medium text-primary hover:underline">Ajukan Surat Izin Pribadi →</a>
        </div>

        <form method="POST" action="{{ route('siswa.student-dispensations.store') }}" enctype="multipart/form-data" class="space-y-6" x-data="{ isOtherType: @js($isOtherTypeSelected), isExtracurricular: @js($isExtracurricularSelected) }">
            @csrf
            <div class="grid lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 bg-surface border border-line rounded-xl p-5 space-y-4">
                    <h3 class="text-sm font-semibold text-ink">Informasi Kegiatan / Lomba</h3>
                    <div>
                        <x-ui.select label="Jenis Kegiatan" name="type_id" required :error="$errors->first('type_id')" @change="isOtherType = $event.target.selectedOptions[0].dataset.other === 'true'; isExtracurricular = $event.target.selectedOptions[0].dataset.extracurricular === 'true'">
                            <option value="">Pilih jenis kegiatan</option>
                            @foreach($types as $type)
                                <option value="{{ $type->id }}" data-other="{{ mb_strtolower(trim($type->name)) === 'lainnya' ? 'true' : 'false' }}" data-extracurricular="{{ mb_strtolower(trim($type->name)) === 'ekstrakurikuler' ? 'true' : 'false' }}" @selected(old('type_id') == $type->id)>{{ $type->name }}</option>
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
                        <div x-show="isExtracurricular" x-cloak class="mt-3">
                            <label for="extracurricular_activity" class="block text-sm font-medium text-ink">Pilih Ekstrakurikuler</label>
                            <select
                                id="extracurricular_activity"
                                name="extracurricular_activity"
                                x-bind:required="isExtracurricular"
                                x-bind:disabled="!isExtracurricular"
                                class="mt-1 block w-full rounded-lg border-line text-sm"
                            >
                                <option value="">Pilih kegiatan ekstrakurikuler</option>
                                @foreach($extracurricularNames as $activityName)
                                    <option value="{{ $activityName }}" @selected(old('extracurricular_activity') === $activityName)>{{ $activityName }}</option>
                                @endforeach
                            </select>
                            @if($extracurricularNames->isEmpty())
                                <p class="mt-1 text-xs text-amber-700">Belum ada pembina aktif. Hubungi Tata Usaha untuk mengatur penugasan.</p>
                            @endif
                            @error('extracurricular_activity')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    <x-ui.input label="Nama Kegiatan / Perlombaan" name="title" :value="old('title')" required :error="$errors->first('title')" />
                    <div class="grid sm:grid-cols-2 gap-4">
                        <x-ui.input label="Tanggal Mulai" name="date_start" type="date" :value="old('date_start', now()->toDateString())" required :error="$errors->first('date_start')" />
                        <x-ui.input label="Tanggal Selesai" name="date_end" type="date" :value="old('date_end')" :error="$errors->first('date_end')" />
                    </div>
                    <div class="grid sm:grid-cols-2 gap-4">
                        <x-ui.input label="Waktu Mulai" name="time_start" type="time" :value="old('time_start')" />
                        <x-ui.input label="Waktu Selesai" name="time_end" type="time" :value="old('time_end')" />
                    </div>
                    <div class="grid sm:grid-cols-2 gap-4">
                        <x-ui.input label="Tempat / Lokasi" name="location" :value="old('location')" />
                        <x-ui.input label="Tujuan / Penyelenggara" name="destination" :value="old('destination')" />
                    </div>
                    <x-ui.input label="Alamat Lengkap Kegiatan" name="address" :value="old('address')" :error="$errors->first('address')" />
                    <x-ui.input label="Keperluan / Keterangan (opsional)" name="reason" :value="old('reason')" :error="$errors->first('reason')" />
                </div>

                <div class="space-y-6">
                    <div x-show="!isExtracurricular" x-cloak class="bg-surface border border-line rounded-xl p-5 space-y-3">
                        <h3 class="text-sm font-semibold text-ink">Pembina / Pembimbing Kegiatan</h3>
                        <p class="text-xs text-muted">Kategori ekstrakurikuler/organisasi yang memiliki pembina terdaftar otomatis diarahkan ke pembina terkait. Untuk lomba atau kegiatan di luar ekskul, pilih guru pembimbing terkait.</p>
                        <select name="responsible_teacher_id" x-bind:disabled="isExtracurricular" class="block w-full rounded-lg border-line text-sm">
                            <option value="">Pilih otomatis berdasarkan kategori</option>
                            @if($extracurricularAssignments->isNotEmpty())
                                <optgroup label="Pembina Ekstrakurikuler / Organisasi">
                                    @foreach($extracurricularAssignments as $assignment)
                                        <option value="{{ $assignment->teacher_id }}" @selected(old('responsible_teacher_id') == $assignment->teacher_id)>
                                            {{ $assignment->activity_name }} — {{ $assignment->teacher->user->name }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endif
                            <optgroup label="Guru Pembimbing Lainnya">
                                @foreach($teachers as $teacher)
                                    <option value="{{ $teacher->id }}" @selected(old('responsible_teacher_id') == $teacher->id)>
                                        {{ $teacher->user->name }}{{ $teacher->position ? ' ('.$teacher->position.')' : '' }}
                                    </option>
                                @endforeach
                            </optgroup>
                        </select>
                        @error('responsible_teacher_id')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <x-signatory-picker :signatories="$schoolSignatories" :teacher-assignments="$signatoryAssignments" />

                    <div class="bg-surface border border-line rounded-xl p-5 space-y-4">
                        <h3 class="text-sm font-semibold text-ink">Lampiran Surat Undangan / Bukti</h3>
                        <x-ui.input label="File (opsional)" name="file" type="file" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" help="PDF, JPG, PNG, DOC. Maks 5MB." :error="$errors->first('file')" />
                    </div>
                </div>
            </div>

            <div class="bg-surface border border-line rounded-xl p-5 space-y-4" x-data="{ q: '', classFilter: '', students: @js($studentItems), classes: @js($classOptions), selected: @js($selectedStudents) }">
                <div>
                    <h3 class="text-sm font-semibold text-ink">Anggota Kelompok (Opsional)</h3>
                    <p class="text-xs text-muted">Anda otomatis tercantum sebagai pengaju. Tambahkan anggota lain jika dispensasi ini untuk tim/kelompok.</p>
                </div>
                <div class="grid sm:grid-cols-2 gap-3">
                    <x-ui.input label="Cari Teman (Nama / NIS)" x-model="q" placeholder="Ketik nama atau NIS siswa..." />
                    <select x-model="classFilter" aria-label="Filter kelas siswa" class="block w-full rounded-lg border-line text-sm">
                        <option value="">Semua kelas</option>
                        <template x-for="className in classes" :key="className">
                            <option :value="className" x-text="className"></option>
                        </template>
                    </select>
                </div>
                <div class="max-h-40 overflow-y-auto border border-line rounded-lg divide-y divide-line" x-show="q.trim().length > 0 || classFilter !== ''">
                    <template x-for="s in students.filter(x => !selected.some(y => y.id === x.id) && (q.trim() === '' || x.name.toLowerCase().includes(q.toLowerCase()) || x.nis.includes(q)) && (classFilter === '' || x.class === classFilter)).slice(0, 15)" :key="s.id">
                        <button type="button" @click="selected.push(s); q = ''" class="w-full text-left px-4 py-2 text-sm hover:bg-background flex justify-between">
                            <span x-text="s.name"></span>
                            <span class="text-muted" x-text="s.nis + ' · ' + s.class"></span>
                        </button>
                    </template>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-xs uppercase tracking-wide text-muted border-b border-line">
                                <th class="py-2 pr-4 font-medium">Nama</th>
                                <th class="py-2 pr-4 font-medium">NIS</th>
                                <th class="py-2 pr-4 font-medium">Kelas</th>
                                <th class="py-2 font-medium text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            <tr class="bg-blue-50/40">
                                <td class="py-2 pr-4 font-medium text-ink">{{ auth()->user()->name }} (Anda)</td>
                                <td class="py-2 pr-4 text-muted">{{ auth()->user()->student?->nis ?? '-' }}</td>
                                <td class="py-2 pr-4 text-muted">{{ auth()->user()->student?->enrollments()->where('is_active', true)->first()?->class?->name ?? '-' }}</td>
                                <td class="py-2 text-right text-xs text-muted">Pengaju</td>
                            </tr>
                            <template x-for="s in selected" :key="s.id">
                                <tr>
                                    <td class="py-2 pr-4 text-ink" x-text="s.name"></td>
                                    <td class="py-2 pr-4 text-muted" x-text="s.nis"></td>
                                    <td class="py-2 pr-4 text-muted" x-text="s.class"></td>
                                    <td class="py-2 text-right">
                                        <button type="button" @click="selected = selected.filter(x => x.id !== s.id)" class="text-red-600 hover:underline">Hapus</button>
                                        <input type="hidden" name="student_ids[]" :value="s.id">
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>

            <x-ui.button type="submit" class="w-full">Kirim Pengajuan Dispensasi</x-ui.button>
        </form>
    </div>
</x-app-layout>
