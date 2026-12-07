<x-app-layout>
    @php
        $otherTypeId = $types->first(fn ($type) => mb_strtolower(trim($type->name)) === 'lainnya')?->id;
        $isOtherTypeSelected = $otherTypeId && (int) old('type_id') === $otherTypeId;
        $currentTeacherId = auth()->user()->teacher?->id;
    @endphp
    <div class="max-w-4xl mx-auto space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-ink">Ajukan Dispensasi Kegiatan / Lomba Siswa</h2>
                <p class="text-sm text-muted">Jika dibuat oleh Wali Kelas, pengajuan diteruskan untuk diverifikasi Pembina / Guru Pembimbing terkait. Jika dibuat oleh Pembina / Pembimbing sendiri, langsung diteruskan ke Tata Usaha.</p>
            </div>
            <a href="{{ route('guru.dispensations.index') }}" class="text-sm font-medium text-primary hover:underline">Kembali ke daftar →</a>
        </div>

        <form method="POST" action="{{ route('guru.student-dispensations.store') }}" enctype="multipart/form-data" class="grid lg:grid-cols-3 gap-6">
            @csrf
            <div class="lg:col-span-2 bg-surface border border-line rounded-xl p-5 space-y-4">
                <h3 class="text-sm font-semibold text-ink">Informasi Kegiatan / Perlombaan</h3>
                <div x-data="{ isOtherType: @js($isOtherTypeSelected) }">
                    <x-ui.select label="Jenis Kegiatan / Lomba" name="type_id" required :error="$errors->first('type_id')" @change="isOtherType = $event.target.selectedOptions[0].dataset.other === 'true'">
                        <option value="">Pilih jenis kegiatan</option>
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
                <x-ui.input label="Keperluan / Alasan" name="reason" :value="old('reason')" required :error="$errors->first('reason')" />
            </div>

            <div class="space-y-6">
                <div class="bg-surface border border-line rounded-xl p-5 space-y-3">
                    <h3 class="text-sm font-semibold text-ink">Pembina / Pembimbing Kegiatan</h3>
                    <p class="text-xs text-muted">Pilih Pembina Ekstrakurikuler / Guru Pembimbing kegiatan. Jika memilih Anda sendiri, pengajuan langsung ke Tata Usaha.</p>
                    <select name="responsible_teacher_id" class="block w-full rounded-lg border-line text-sm">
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
                                <option value="{{ $teacher->id }}" @selected(old('responsible_teacher_id', $currentTeacherId) == $teacher->id)>
                                    {{ $teacher->user->name }}{{ $teacher->id === $currentTeacherId ? ' (Anda)' : '' }}{{ $teacher->position ? ' · '.$teacher->position : '' }}
                                </option>
                            @endforeach
                        </optgroup>
                    </select>
                    @error('responsible_teacher_id')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                </div>

                <div class="bg-surface border border-line rounded-xl p-5 space-y-4">
                    <h3 class="text-sm font-semibold text-ink">Siswa Peserta</h3>
                    <x-ui.select label="Pilih Siswa" name="student_ids[]" required multiple class="h-44" :error="$errors->first('student_ids')">
                        @foreach($students as $student)
                            @php($activeEnrollment = $student->enrollments->firstWhere('is_active', true))
                            <option value="{{ $student->id }}" @selected(in_array($student->id, (array) old('student_ids', [])))>{{ $student->user->name }} ({{ $student->nis }}) · {{ $activeEnrollment?->class?->name ?? '-' }}</option>
                        @endforeach
                    </x-ui.select>
                    @error('student_ids.*')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                </div>

                <x-signatory-picker :signatories="$schoolSignatories" />

                <div class="bg-surface border border-line rounded-xl p-5 space-y-4">
                    <h3 class="text-sm font-semibold text-ink">Bukti / Lampiran</h3>
                    <x-ui.input label="File (opsional)" name="file" type="file" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" help="PDF, JPG, PNG, DOC. Maks 5MB." :error="$errors->first('file')" />
                </div>

                <x-ui.button type="submit" class="w-full">Kirim Pengajuan Dispensasi</x-ui.button>
            </div>
        </form>
    </div>
</x-app-layout>
