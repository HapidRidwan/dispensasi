<x-app-layout>
    @php
        $dispensationTypes = \App\Models\DispensationType::where('category', 'STUDENT')->where('is_active', true)->get();
        $otherTypeId = $dispensationTypes->first(fn ($type) => mb_strtolower(trim($type->name)) === 'lainnya')?->id;
        $isOtherTypeSelected = $otherTypeId && (int) old('type_id') === $otherTypeId;
    @endphp
    <div class="max-w-4xl mx-auto space-y-6">
        <div>
            <h2 class="text-lg font-semibold text-ink">Buat Surat Izin Siswa</h2>
            <p class="text-sm text-muted">Surat izin yang dibuat oleh Guru otomatis terkonfirmasi Wali Kelas dan langsung diteruskan ke Guru Piket untuk pencetakan.</p>
        </div>

        <form method="POST" action="{{ route('guru.dispensations.store') }}" enctype="multipart/form-data" class="grid lg:grid-cols-3 gap-6">
            @csrf
            <div class="lg:col-span-2 bg-surface border border-line rounded-xl p-5 space-y-4">
                <h3 class="text-sm font-semibold text-ink">Data Surat Izin</h3>
                <div x-data="{ isOtherType: @js($isOtherTypeSelected) }">
                    <x-ui.select label="Kategori Izin" name="type_id" required :error="$errors->first('type_id')" @change="isOtherType = $event.target.selectedOptions[0].dataset.other === 'true'">
                        <option value="">Pilih kategori izin</option>
                        @foreach($dispensationTypes as $type)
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
                <x-ui.input label="Judul / Keperluan" name="title" :value="old('title')" required :error="$errors->first('title')" />
                <x-ui.select label="Arah Izin" name="permit_direction" required :error="$errors->first('permit_direction')">
                    <option value="KELUAR" @selected(old('permit_direction', 'KELUAR') === 'KELUAR')>Keluar kelas / sekolah</option>
                    <option value="MASUK" @selected(old('permit_direction') === 'MASUK')>Masuk kelas / terlambat</option>
                </x-ui.select>
                <div class="grid sm:grid-cols-2 gap-4">
                    <x-ui.input label="Tanggal Mulai" name="date_start" type="date" :value="old('date_start', now()->toDateString())" required :error="$errors->first('date_start')" />
                    <x-ui.input label="Tanggal Selesai" name="date_end" type="date" :value="old('date_end')" :error="$errors->first('date_end')" />
                </div>
                <div class="grid sm:grid-cols-2 gap-4">
                    <x-ui.input label="Waktu Mulai" name="time_start" type="time" :value="old('time_start')" />
                    <x-ui.input label="Waktu Selesai" name="time_end" type="time" :value="old('time_end')" />
                </div>
                <x-ui.input label="Alasan" name="reason" :value="old('reason')" required :error="$errors->first('reason')" />
            </div>

            <div class="space-y-6">
                <div class="bg-surface border border-line rounded-xl p-5 space-y-4">
                    <h3 class="text-sm font-semibold text-ink">Siswa</h3>
                    <x-ui.select label="Pilih Siswa" name="student_ids[]" required multiple class="h-44">
                        @foreach(\App\Models\Student::with('user')->where('is_active', true)->orderBy('nis')->get() as $s)
                            <option value="{{ $s->id }}" @selected(in_array($s->id, (array) old('student_ids', [])))>{{ $s->user->name }} ({{ $s->nis }})</option>
                        @endforeach
                    </x-ui.select>
                    @error('student_ids')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                </div>

                <div class="bg-surface border border-line rounded-xl p-5 space-y-4">
                    <h3 class="text-sm font-semibold text-ink">Bukti / Lampiran</h3>
                    <x-ui.input label="File (opsional)" name="file" type="file" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" help="PDF, JPG, PNG, DOC. Maks 5MB." :error="$errors->first('file')" />
                </div>

                <x-ui.button type="submit" class="w-full">Kirim ke Guru Piket</x-ui.button>
            </div>
        </form>
    </div>
</x-app-layout>
