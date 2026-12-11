<x-app-layout>
    @php
        $otherTypeId = $types->first(fn ($type) => mb_strtolower(trim($type->name)) === 'lainnya')?->id;
        $isOtherTypeSelected = $otherTypeId && (int) old('type_id') === $otherTypeId;
    @endphp
    <div class="max-w-4xl mx-auto space-y-6">
        <div>
            <h2 class="text-lg font-semibold text-ink">Buat Dispensasi / Surat Izin Guru</h2>
            <p class="text-sm text-muted">Tata Usaha menerbitkan Surat Dinas izin guru untuk keperluan sosial, keluarga, atau dinas.</p>
        </div>

        <form method="POST" action="{{ route('admin.teacher-permits.store') }}" enctype="multipart/form-data" class="grid lg:grid-cols-3 gap-6">
            @csrf
            <div class="lg:col-span-2 bg-surface border border-line rounded-xl p-5 space-y-4">
                <h3 class="text-sm font-semibold text-ink">Data Surat Dinas Guru</h3>
                <x-ui.select label="Guru Bersangkutan" name="teacher_id" required :error="$errors->first('teacher_id')">
                    <option value="">Pilih guru</option>
                    @foreach($teachers as $teacher)
                        <option value="{{ $teacher->id }}" @selected(old('teacher_id') == $teacher->id)>{{ $teacher->user->name }} ({{ $teacher->nip ?: 'Tanpa NIP' }})</option>
                    @endforeach
                </x-ui.select>
                <div x-data="{ isOtherType: @js($isOtherTypeSelected) }">
                    <x-ui.select label="Jenis Keperluan" name="type_id" required :error="$errors->first('type_id')" @change="isOtherType = $event.target.selectedOptions[0].dataset.other === 'true'">
                        <option value="">Pilih jenis keperluan</option>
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
                        <x-ui.input class="mt-3" label="Nama keperluan lainnya" name="other_type" :value="old('other_type')" x-bind:required="isOtherType" x-bind:disabled="!isOtherType" :error="$errors->first('other_type')" />
                    </div>
                </div>
                <x-ui.input label="Judul / Perihal" name="title" :value="old('title')" required :error="$errors->first('title')" />
                <x-ui.input label="Alamat Tujuan" name="address" :value="old('address')" required :error="$errors->first('address')" />
                <div class="grid sm:grid-cols-2 gap-4">
                    <x-ui.input label="Tanggal Mulai" name="date_start" type="date" :value="old('date_start', now()->toDateString())" required :error="$errors->first('date_start')" />
                    <x-ui.input label="Tanggal Selesai" name="date_end" type="date" :value="old('date_end')" :error="$errors->first('date_end')" />
                </div>
                <div class="grid sm:grid-cols-2 gap-4">
                    <x-ui.input label="Jam Mulai" name="time_start" type="time" :value="old('time_start')" />
                    <x-ui.input label="Jam Selesai" name="time_end" type="time" :value="old('time_end')" />
                </div>
                <x-ui.input label="Kelas / Jam Mengajar yang Ditinggalkan" name="missed_classes" :value="old('missed_classes')" required :error="$errors->first('missed_classes')" />
                <x-ui.input label="Alasan / Keterangan (opsional)" name="reason" :value="old('reason')" :error="$errors->first('reason')" />
            </div>

            <div class="space-y-6">
                <x-signatory-picker :signatories="$schoolSignatories" :teacher-assignments="$signatoryAssignments" />

                <div class="bg-surface border border-line rounded-xl p-5 space-y-4">
                    <h3 class="text-sm font-semibold text-ink">Lampiran</h3>
                    <x-ui.input label="File (opsional)" name="file" type="file" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" help="PDF, JPG, PNG, DOC. Maks 5MB." :error="$errors->first('file')" />
                </div>

                <x-ui.button type="submit" class="w-full">Buat dan Setujui</x-ui.button>
            </div>
        </form>
    </div>
</x-app-layout>
