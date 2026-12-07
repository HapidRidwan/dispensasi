<x-app-layout>
    <div class="max-w-6xl mx-auto space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-ink">Guru</h2>
                <p class="text-sm text-muted">Kelola akun login, profil, status, dan penghapusan data guru langsung di sini.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-ui.button variant="secondary" onclick="document.getElementById('import-teachers').scrollIntoView({ behavior: 'smooth' })">Import Excel</x-ui.button>
                <x-ui.button onclick="document.getElementById('create-teacher').classList.remove('hidden')">Tambah Guru</x-ui.button>
            </div>
        </div>

        <x-data-search placeholder="Cari nama, username, NIP, atau jabatan..." />
        <x-data-import dataset="teachers" title="Import data guru" description="Buat akun guru bersamaan dengan profilnya. Kolom wajib: Nama, Username, Password." />

        <div class="bg-surface border border-line rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs uppercase tracking-wide text-muted border-b border-line">
                            <th class="px-5 py-3 font-medium">NIP</th>
                            <th class="px-5 py-3 font-medium">Nama</th>
                            <th class="px-5 py-3 font-medium">Username</th>
                            <th class="px-5 py-3 font-medium">Jabatan</th>
                            <th class="px-5 py-3 font-medium">Status</th>
                            <th class="px-5 py-3 font-medium text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse($teachers as $teacher)
                            <tr>
                                <td class="px-5 py-3 text-muted">{{ $teacher->nip ?? '-' }}</td>
                                <td class="px-5 py-3 text-ink font-medium">{{ $teacher->user->name }}</td>
                                <td class="px-5 py-3 text-muted">{{ $teacher->user->username }}</td>
                                <td class="px-5 py-3 text-muted">
                                    @php($roles = $teacher->roleLabelsSummary())
                                    @if($roles !== [])
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach($roles as $roleLabel)
                                                <span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-ink">{{ $roleLabel }}</span>
                                            @endforeach
                                        </div>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    <span class="inline-flex items-center gap-1.5 text-xs {{ $teacher->is_active ? 'text-green-700' : 'text-red-600' }}">
                                        <span class="h-1.5 w-1.5 rounded-full {{ $teacher->is_active ? 'bg-green-500' : 'bg-red-500' }}"></span>
                                        {{ $teacher->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-right whitespace-nowrap space-x-3">
                                    <button type="button" onclick="document.getElementById('edit-teacher-{{ $teacher->id }}').classList.remove('hidden')" class="text-sm text-primary hover:underline">Edit</button>
                                    <form method="POST" action="{{ route('admin.teachers.toggle-active', $teacher) }}" class="inline">
                                        @csrf
                                        <button class="text-sm {{ $teacher->is_active ? 'text-amber-700' : 'text-green-700' }} hover:underline">{{ $teacher->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.teachers.destroy', $teacher) }}" class="inline" onsubmit="return confirm('Hapus akun dan data guru ini secara permanen?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="text-sm text-red-600 hover:underline">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6"><x-ui.empty-state title="Belum ada guru" /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-5 py-3 border-t border-line">{{ $teachers->links() }}</div>
        </div>
    </div>

    <x-ui.modal title="Tambah Guru" id="create-teacher" class="{{ $errors->any() ? '' : 'hidden' }}">
        <form method="POST" action="{{ route('admin.teachers.store') }}" class="space-y-4">
            @csrf
            <x-ui.input label="Nama" name="name" :value="old('name')" required :error="$errors->first('name')" />
            <x-ui.input label="Username" name="username" :value="old('username')" required :error="$errors->first('username')" />
            <x-ui.input label="Email Pemulihan (opsional)" name="email" type="email" :value="old('email')" :error="$errors->first('email')" />
            <x-ui.input label="Password" name="password" type="password" required :error="$errors->first('password')" />
            <div class="grid grid-cols-2 gap-3">
                <x-ui.input label="NIP" name="nip" :value="old('nip')" :error="$errors->first('nip')" />
                <x-ui.input label="Telepon (opsional)" name="phone" :value="old('phone')" />
            </div>
            <x-ui.input label="Jabatan" name="position" list="teacher-position-options" :value="old('position')" placeholder="Contoh: Guru, Wali Kelas, Pembina Ekstrakurikuler" help="Guru dapat merangkap beberapa jabatan melalui menu Penugasan Guru." :error="$errors->first('position')" />
            <datalist id="teacher-position-options">
                @foreach(\App\Models\Teacher::positionOptions() as $positionOption)
                    <option value="{{ $positionOption }}"></option>
                @endforeach
            </datalist>
            <div class="flex justify-end gap-3">
                <x-ui.button type="button" variant="secondary" onclick="document.getElementById('create-teacher').classList.add('hidden')">Batal</x-ui.button>
                <x-ui.button type="submit">Simpan</x-ui.button>
            </div>
        </form>
    </x-ui.modal>

    @foreach($teachers as $teacher)
        <x-ui.modal title="Edit Guru — {{ $teacher->user->name }}" id="edit-teacher-{{ $teacher->id }}" class="hidden">
            <form method="POST" action="{{ route('admin.teachers.update', $teacher) }}" class="space-y-4">
                @csrf
                @method('PUT')
                <x-ui.input label="Nama" name="name" :value="$teacher->user->name" required />
                <x-ui.input label="Username" name="username" :value="$teacher->user->username" required />
                <x-ui.input label="Email Pemulihan (opsional)" name="email" type="email" :value="$teacher->user->email" />
                <x-ui.input label="Password Baru (kosongkan jika tidak diubah)" name="password" type="password" />
                <div class="grid grid-cols-2 gap-3">
                    <x-ui.input label="NIP" name="nip" :value="$teacher->nip" />
                    <x-ui.input label="Telepon (opsional)" name="phone" :value="$teacher->phone" />
                </div>
                <x-ui.input label="Jabatan" name="position" list="teacher-position-options" :value="$teacher->position" placeholder="Contoh: Guru, Wali Kelas, Pembina Ekstrakurikuler" />
                <div class="flex justify-end gap-3">
                    <x-ui.button type="button" variant="secondary" onclick="document.getElementById('edit-teacher-{{ $teacher->id }}').classList.add('hidden')">Batal</x-ui.button>
                    <x-ui.button type="submit">Simpan Perubahan</x-ui.button>
                </div>
            </form>
        </x-ui.modal>
    @endforeach
</x-app-layout>
