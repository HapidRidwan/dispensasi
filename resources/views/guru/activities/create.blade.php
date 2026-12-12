<x-app-layout>
    @php
        $activityTypes = $types;
        $otherTypeId = $activityTypes->first(fn ($type) => mb_strtolower(trim($type->name)) === 'lainnya')?->id;
        $isOtherTypeSelected = $otherTypeId && (int) old('type_id') === $otherTypeId;
    @endphp
    <div class="max-w-5xl mx-auto space-y-6">
        <div>
            <h2 class="text-lg font-semibold text-ink">Ajukan Surat Tugas Pendampingan Lomba / Acara</h2>
            <p class="text-sm text-muted">Pengajuan langsung ke Tata Usaha. Daftar siswa yang ditambahkan dicetak pada lembar terpisah dan otomatis masuk sebagai dispensasi di akun masing-masing siswa.</p>
        </div>

        @if($errors->any())
            <div role="alert" class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                <p class="font-semibold">Surat tugas belum terkirim. Periksa data berikut:</p>
                <ul class="mt-2 list-inside list-disc space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('guru.activities.store') }}" enctype="multipart/form-data" class="space-y-6" x-data="{ submitting: false }" @submit="submitting = true">
            @csrf
            <div class="bg-surface border border-line rounded-xl p-5 space-y-4">
                <h3 class="text-sm font-semibold text-ink">Data Kegiatan / Perlombaan</h3>
                <div x-data="{ isOtherType: @js($isOtherTypeSelected) }">
                    <x-ui.select label="Jenis Kegiatan" name="type_id" required :error="$errors->first('type_id')" @change="isOtherType = $event.target.selectedOptions[0].dataset.other === 'true'">
                        <option value="">Pilih jenis kegiatan</option>
                        @foreach($activityTypes as $type)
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
                <x-ui.input label="Alamat Kegiatan" name="address" :value="old('address')" :error="$errors->first('address')" />
                <x-ui.input label="Deskripsi / Keperluan (opsional)" name="reason" :value="old('reason')" :error="$errors->first('reason')" />
            </div>

            <div class="bg-surface border border-line rounded-xl p-5 space-y-4">
                <h3 class="text-sm font-semibold text-ink">Guru Pendamping &amp; Penanggung Jawab</h3>
                <div class="grid sm:grid-cols-3 gap-4">
                    <x-ui.select label="Penanggung Jawab" name="responsibles[0][teacher_id]" required>
                        @foreach($teachers as $teacher)
                            <option value="{{ $teacher->id }}" @selected(old('responsibles.0.teacher_id', auth()->user()->teacher?->id) == $teacher->id)>{{ $teacher->user->name }}</option>
                        @endforeach
                    </x-ui.select>
                    <x-ui.select label="Pembimbing (opsional)" name="responsibles[1][teacher_id]">
                        <option value="">— Tidak ada —</option>
                        @foreach($teachers as $teacher)
                            <option value="{{ $teacher->id }}" @selected(old('responsibles.1.teacher_id') == $teacher->id)>{{ $teacher->user->name }}</option>
                        @endforeach
                    </x-ui.select>
                    <x-ui.select label="Pendamping (opsional)" name="responsibles[2][teacher_id]">
                        <option value="">— Tidak ada —</option>
                        @foreach($teachers as $teacher)
                            <option value="{{ $teacher->id }}" @selected(old('responsibles.2.teacher_id') == $teacher->id)>{{ $teacher->user->name }}</option>
                        @endforeach
                    </x-ui.select>
                </div>
                <input type="hidden" name="responsibles[0][responsibility_type]" value="PENANGGUNG_JAWAB">
                <input type="hidden" name="responsibles[1][responsibility_type]" value="PEMBIMBING">
                <input type="hidden" name="responsibles[2][responsibility_type]" value="PENDAMPING">
            </div>

            <x-signatory-picker :signatories="$schoolSignatories" :teacher-assignments="$signatoryAssignments" />

            <x-student-multi-picker
                :students="$students"
                :selected-ids="old('student_ids', [])"
                title="Daftar Siswa yang Didampingi (opsional)"
                description="Siswa lintas kelas yang dipilih akan masuk ke akun masing-masing dan dicetak pada lampiran surat tugas."
                :error="$errors->first('student_ids')"
            />

            <div class="bg-surface border border-line rounded-xl p-5 space-y-4">
                <h3 class="text-sm font-semibold text-ink">Dokumen Pendukung</h3>
                <x-ui.input label="File (opsional)" name="file" type="file" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" help="Surat undangan lomba/kegiatan. Maks 5MB." :error="$errors->first('file')" />
            </div>

            <x-ui.button
                type="submit"
                class="w-full"
                x-bind:disabled="submitting"
                x-text="submitting ? 'Mengirim pengajuan...' : 'Kirim Pengajuan Surat Tugas ke Tata Usaha'"
            >Kirim Pengajuan Surat Tugas ke Tata Usaha</x-ui.button>
        </form>
    </div>
</x-app-layout>
