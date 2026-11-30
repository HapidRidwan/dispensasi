<x-app-layout>
    <div class="max-w-6xl mx-auto space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-ink">Siswa</h2>
                <p class="text-sm text-muted">Kelola akun login, profil, kelas, status, dan penghapusan data siswa langsung di sini.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-ui.button variant="secondary" onclick="document.getElementById('import-students').scrollIntoView({ behavior: 'smooth' })">Import Excel</x-ui.button>
                <x-ui.button onclick="document.getElementById('create-student').classList.remove('hidden')">Tambah Siswa</x-ui.button>
            </div>
        </div>

        <x-data-search placeholder="Cari nama, username, NIS, atau kelas..." />

        <x-data-import dataset="students" title="Import data siswa" description="Buat akun siswa dan kelas aktif sekaligus. Kolom wajib: Nama, Username, Password, NIS." />

        <div class="bg-surface border border-line rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs uppercase tracking-wide text-muted border-b border-line">
                            <th class="px-5 py-3 font-medium">NIS</th>
                            <th class="px-5 py-3 font-medium">Nama</th>
                            <th class="px-5 py-3 font-medium">Username</th>
                            <th class="px-5 py-3 font-medium">Kelas</th>
                            <th class="px-5 py-3 font-medium">Status</th>
                            <th class="px-5 py-3 font-medium text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse($students as $student)
                            @php($activeEnrollment = $student->enrollments->firstWhere('is_active', true))
                            <tr>
                                <td class="px-5 py-3 text-muted">{{ $student->nis }}</td>
                                <td class="px-5 py-3 text-ink font-medium">{{ $student->user->name }}</td>
                                <td class="px-5 py-3 text-muted">{{ $student->user->username }}</td>
                                <td class="px-5 py-3 text-muted">{{ $activeEnrollment?->class?->name ?? '-' }}</td>
                                <td class="px-5 py-3">
                                    <span class="inline-flex items-center gap-1.5 text-xs {{ $student->is_active ? 'text-green-700' : 'text-red-600' }}">
                                        <span class="h-1.5 w-1.5 rounded-full {{ $student->is_active ? 'bg-green-500' : 'bg-red-500' }}"></span>
                                        {{ $student->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-right whitespace-nowrap space-x-3">
                                    <button type="button" onclick="document.getElementById('edit-student-{{ $student->id }}').classList.remove('hidden')" class="text-sm text-primary hover:underline">Edit</button>
                                    <form method="POST" action="{{ route('admin.students.toggle-active', $student) }}" class="inline">
                                        @csrf
                                        <button class="text-sm {{ $student->is_active ? 'text-amber-700' : 'text-green-700' }} hover:underline">{{ $student->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.students.destroy', $student) }}" class="inline" onsubmit="return confirm('Hapus akun dan data siswa ini secara permanen?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="text-sm text-red-600 hover:underline">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6"><x-ui.empty-state title="Belum ada siswa" /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-5 py-3 border-t border-line">{{ $students->links() }}</div>
        </div>
    </div>

    <x-ui.modal title="Tambah Siswa" id="create-student" class="{{ $errors->any() ? '' : 'hidden' }}">
        <form method="POST" action="{{ route('admin.students.store') }}" class="space-y-4">
            @csrf
            <x-ui.input label="Nama" name="name" :value="old('name')" required :error="$errors->first('name')" />
            <x-ui.input label="Username" name="username" :value="old('username')" required :error="$errors->first('username')" />
            <x-ui.input label="Email Pemulihan (opsional)" name="email" type="email" :value="old('email')" :error="$errors->first('email')" />
            <x-ui.input label="Password" name="password" type="password" required :error="$errors->first('password')" />
            <div class="grid grid-cols-2 gap-3">
                <x-ui.input label="NIS" name="nis" :value="old('nis')" required :error="$errors->first('nis')" />
                <x-ui.input label="NISN" name="nisn" :value="old('nisn')" :error="$errors->first('nisn')" />
            </div>
            <div class="grid grid-cols-2 gap-3">
                <x-ui.select label="Jenis Kelamin" name="gender">
                    <option value="">— Pilih —</option>
                    <option value="L" @selected(old('gender') === 'L')>Laki-laki</option>
                    <option value="P" @selected(old('gender') === 'P')>Perempuan</option>
                </x-ui.select>
                <x-ui.input label="Telepon (opsional)" name="phone" :value="old('phone')" />
            </div>
            <x-ui.select label="Kelas" name="class_id">
                <option value="">— Pilih Kelas —</option>
                @foreach($classes as $class)
                    <option value="{{ $class->id }}" @selected(old('class_id') == $class->id)>{{ $class->name }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.input label="Tahun Ajaran" name="academic_year" :value="old('academic_year', date('Y').'/'.(date('Y') + 1))" />
            <div class="flex justify-end gap-3">
                <x-ui.button type="button" variant="secondary" onclick="document.getElementById('create-student').classList.add('hidden')">Batal</x-ui.button>
                <x-ui.button type="submit">Simpan</x-ui.button>
            </div>
        </form>
    </x-ui.modal>

    @foreach($students as $student)
        @php($activeEnrollment = $student->enrollments->firstWhere('is_active', true))
        <x-ui.modal title="Edit Siswa — {{ $student->user->name }}" id="edit-student-{{ $student->id }}" class="hidden">
            <form method="POST" action="{{ route('admin.students.update', $student) }}" class="space-y-4">
                @csrf
                @method('PUT')
                <x-ui.input label="Nama" name="name" :value="$student->user->name" required />
                <x-ui.input label="Username" name="username" :value="$student->user->username" required />
                <x-ui.input label="Email Pemulihan (opsional)" name="email" type="email" :value="$student->user->email" />
                <x-ui.input label="Password Baru (kosongkan jika tidak diubah)" name="password" type="password" />
                <div class="grid grid-cols-2 gap-3">
                    <x-ui.input label="NIS" name="nis" :value="$student->nis" required />
                    <x-ui.input label="NISN" name="nisn" :value="$student->nisn" />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <x-ui.select label="Jenis Kelamin" name="gender">
                        <option value="">— Pilih —</option>
                        <option value="L" @selected($student->gender === 'L')>Laki-laki</option>
                        <option value="P" @selected($student->gender === 'P')>Perempuan</option>
                    </x-ui.select>
                    <x-ui.input label="Telepon (opsional)" name="phone" :value="$student->phone" />
                </div>
                <x-ui.input label="Alamat (opsional)" name="address" :value="$student->address" />
                <x-ui.select label="Kelas" name="class_id">
                    <option value="">— Tanpa Kelas —</option>
                    @foreach($classes as $class)
                        <option value="{{ $class->id }}" @selected($activeEnrollment?->class_id == $class->id)>{{ $class->name }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.input label="Tahun Ajaran" name="academic_year" :value="$activeEnrollment?->academic_year ?? date('Y').'/'.(date('Y') + 1)" />
                <div class="flex justify-end gap-3">
                    <x-ui.button type="button" variant="secondary" onclick="document.getElementById('edit-student-{{ $student->id }}').classList.add('hidden')">Batal</x-ui.button>
                    <x-ui.button type="submit">Simpan Perubahan</x-ui.button>
                </div>
            </form>
        </x-ui.modal>
    @endforeach
</x-app-layout>
