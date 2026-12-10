<x-app-layout>
    <div class="max-w-5xl mx-auto space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-ink">Daftar Penandatangan</h2>
                <p class="text-sm text-muted">Atur nama dan jabatan penandatangan dokumen, termasuk Security.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-ui.button variant="secondary" onclick="document.getElementById('import-school-signatories').scrollIntoView({ behavior: 'smooth' })">Import Excel</x-ui.button>
                <a href="{{ route('admin.documents.index') }}" class="text-sm text-primary hover:underline self-center">Kembali ke Dokumen</a>
            </div>
        </div>

        <x-data-import
            dataset="school-signatories"
            title="Import daftar penandatangan"
            description="Kolom wajib: Jabatan dan Nama. Contoh jabatan: Security."
        />

        <form method="POST" action="{{ route('admin.school-signatories.store') }}" class="bg-surface border border-line rounded-xl p-5 space-y-4">
            @csrf
            <h3 class="text-sm font-semibold text-ink">Tambah Nama</h3>
            <div class="grid sm:grid-cols-2 gap-4">
                <x-ui.input label="Jabatan" name="position" placeholder="Contoh: Security, Kepala Sekolah, Wakasek" required :value="old('position')" :error="$errors->first('position')" />
                <x-ui.input label="Nama" name="name" required :value="old('name')" :error="$errors->first('name')" />
            </div>
            <x-ui.button type="submit">Tambah Penandatangan</x-ui.button>
        </form>

        <div class="bg-surface border border-line rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs uppercase tracking-wide text-muted border-b border-line">
                            <th class="px-5 py-3 font-medium">Jabatan</th>
                            <th class="px-5 py-3 font-medium">Nama</th>
                            <th class="px-5 py-3 font-medium">Status</th>
                            <th class="px-5 py-3 font-medium text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse($schoolSignatories as $schoolSignatory)
                            <tr>
                                <td class="px-5 py-3 text-ink">{{ $schoolSignatory->position }}</td>
                                <td class="px-5 py-3 text-muted">{{ $schoolSignatory->name }}</td>
                                <td class="px-5 py-3 text-muted">{{ $schoolSignatory->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                                <td class="px-5 py-3 text-right space-x-3">
                                    <button type="button"
                                            onclick="document.getElementById('edit-signatory-{{ $schoolSignatory->id }}').classList.remove('hidden')"
                                            class="text-primary hover:underline">Edit</button>
                                    <form method="POST" action="{{ route('admin.school-signatories.toggle-active', $schoolSignatory) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="text-primary hover:underline">{{ $schoolSignatory->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4"><x-ui.empty-state title="Belum ada penandatangan" /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-5 py-3 border-t border-line">{{ $schoolSignatories->links() }}</div>
        </div>
    </div>

    @foreach($schoolSignatories as $schoolSignatory)
        <x-ui.modal title="Edit Penandatangan — {{ $schoolSignatory->name }}" id="edit-signatory-{{ $schoolSignatory->id }}" class="hidden">
            <form method="POST" action="{{ route('admin.school-signatories.update', $schoolSignatory) }}" class="space-y-4">
                @csrf
                @method('PUT')
                <x-ui.input label="Jabatan" name="position" :value="$schoolSignatory->position" required />
                <x-ui.input label="Nama" name="name" :value="$schoolSignatory->name" required />
                <div class="flex justify-end gap-3">
                    <x-ui.button type="button" variant="secondary" onclick="document.getElementById('edit-signatory-{{ $schoolSignatory->id }}').classList.add('hidden')">Batal</x-ui.button>
                    <x-ui.button type="submit">Simpan Perubahan</x-ui.button>
                </div>
            </form>
        </x-ui.modal>
    @endforeach
</x-app-layout>
