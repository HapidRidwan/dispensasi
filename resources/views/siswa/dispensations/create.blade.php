<x-app-layout>
    @php
        $dispensationTypes = \App\Models\DispensationType::where('category', 'STUDENT')->where('is_active', true)->get();
        $otherTypeId = $dispensationTypes->first(fn ($type) => mb_strtolower(trim($type->name)) === 'lainnya')?->id;
        $isOtherTypeSelected = $otherTypeId && (int) old('type_id') === $otherTypeId;
    @endphp
    <div class="max-w-4xl mx-auto space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-ink">Ajukan Surat Izin Pribadi</h2>
                <p class="text-sm text-muted">Untuk izin keluar/masuk/pulang perorangan. Diteruskan ke Wali Kelas lalu dikonfirmasi &amp; dicetak Guru Piket.</p>
            </div>
            <a href="{{ route('siswa.student-dispensations.create') }}" class="text-sm font-medium text-primary hover:underline">Ingin mengajukan Dispensasi Lomba/Acara? →</a>
        </div>

        <form method="POST" action="{{ route('siswa.dispensations.store') }}" enctype="multipart/form-data" class="grid lg:grid-cols-3 gap-6">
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
                <x-ui.input label="Judul / Keperluan Singkat" name="title" :value="old('title')" required :error="$errors->first('title')" />
                <x-ui.select label="Arah Izin" name="permit_direction" required :error="$errors->first('permit_direction')">
                    <option value="KELUAR" @selected(old('permit_direction', 'KELUAR') === 'KELUAR')>Keluar kelas / sekolah</option>
                    <option value="MASUK" @selected(old('permit_direction') === 'MASUK')>Masuk kelas / terlambat</option>
                </x-ui.select>
                <div class="grid sm:grid-cols-2 gap-4">
                    <x-ui.input label="Tanggal Mulai" name="date_start" type="date" :value="old('date_start', now()->toDateString())" required :error="$errors->first('date_start')" />
                    <x-ui.input label="Tanggal Selesai (opsional)" name="date_end" type="date" :value="old('date_end')" :error="$errors->first('date_end')" />
                </div>
                <div class="grid sm:grid-cols-2 gap-4">
                    <x-ui.input label="Jam Mulai" name="time_start" type="time" :value="old('time_start')" />
                    <x-ui.input label="Jam Selesai" name="time_end" type="time" :value="old('time_end')" />
                </div>
                <x-ui.input label="Alasan Lengkap (opsional)" name="reason" :value="old('reason')" :error="$errors->first('reason')" />
            </div>

            <div class="bg-surface border border-line rounded-xl p-5 space-y-4 h-fit">
                <h3 class="text-sm font-semibold text-ink">Alur Persetujuan</h3>
                <ol class="text-xs text-muted space-y-1.5 list-decimal list-inside">
                    <li>Konfirmasi Wali Kelas</li>
                    <li>Konfirmasi &amp; Cetak oleh Guru Piket</li>
                    <li>Surat Izin dapat diunduh siswa</li>
                </ol>
                <h3 class="text-sm font-semibold text-ink pt-2">Bukti / Lampiran</h3>
                <x-ui.input label="File (opsional)" name="file" type="file" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" help="PDF, JPG, PNG, DOC. Maks 5MB." :error="$errors->first('file')" />
                <x-ui.button type="submit" class="w-full">Kirim Surat Izin</x-ui.button>
            </div>
        </form>
    </div>
</x-app-layout>
