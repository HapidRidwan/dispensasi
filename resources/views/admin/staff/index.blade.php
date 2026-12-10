<x-app-layout>
    <div class="max-w-6xl mx-auto space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-ink">Staf Tata Usaha &amp; Guru Piket</h2>
                <p class="text-sm text-muted">Kelola akun staf Tata Usaha dan akun petugas Guru Piket (tambah, edit, reset password, atau hapus).</p>
            </div>
            <x-ui.button onclick="document.getElementById('create-staff').classList.remove('hidden')">Tambah Staf / Piket</x-ui.button>
        </div>

        <div class="flex flex-wrap gap-2 text-sm">
            @foreach(['' => 'Semua', 'admin' => 'Tata Usaha', 'guru_piket' => 'Guru Piket'] as $value => $label)
                <a href="{{ route('admin.staff.index', $value ? ['role' => $value] : []) }}"
                   class="px-3 py-1.5 rounded-full border {{ request('role', '') === $value ? 'bg-primary text-white border-primary' : 'border-line text-muted hover:bg-background' }}">{{ $label }}</a>
            @endforeach
        </div>

        <x-data-search placeholder="Cari nama, username, atau email..." />

        <div class="bg-surface border border-line rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs uppercase tracking-wide text-muted border-b border-line">
                            <th class="px-5 py-3 font-medium">Nama</th>
                            <th class="px-5 py-3 font-medium">Username</th>
                            <th class="px-5 py-3 font-medium">Email Pemulihan</th>
                            <th class="px-5 py-3 font-medium">Peran</th>
                            <th class="px-5 py-3 font-medium">Status</th>
                            <th class="px-5 py-3 font-medium text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse($staff as $member)
                            <tr>
                                <td class="px-5 py-3 text-ink font-medium">{{ $member->name }}</td>
                                <td class="px-5 py-3 text-muted">{{ $member->username }}</td>
                                <td class="px-5 py-3 text-muted">{{ $member->email ?: '—' }}</td>
                                <td class="px-5 py-3 text-muted">
                                    {{ $member->roleLabel() }}
                                    @if($member->isGuruPiket() && $member->security_name)
                                        <span class="block text-xs">Security: {{ $member->security_name }}</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    <span class="inline-flex items-center gap-1.5 text-xs {{ $member->is_active ? 'text-green-700' : 'text-red-600' }}">
                                        <span class="h-1.5 w-1.5 rounded-full {{ $member->is_active ? 'bg-green-500' : 'bg-red-500' }}"></span>
                                        {{ $member->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-right whitespace-nowrap space-x-3">
                                    <button type="button" onclick="document.getElementById('edit-staff-{{ $member->id }}').classList.remove('hidden')" class="text-sm text-primary hover:underline">Edit</button>
                                    <form method="POST" action="{{ route('admin.users.toggle-active', $member) }}" class="inline">
                                        @csrf
                                        <button class="text-sm {{ $member->is_active ? 'text-amber-700' : 'text-green-700' }} hover:underline">{{ $member->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                    </form>
                                    @if($member->id !== auth()->id())
                                        <form method="POST" action="{{ route('admin.users.destroy', $member) }}" class="inline" onsubmit="return confirm('Hapus akun staf/piket ini secara permanen?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="text-sm text-red-600 hover:underline">Hapus</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6"><x-ui.empty-state title="Belum ada staf atau guru piket" /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-5 py-3 border-t border-line">{{ $staff->links() }}</div>
        </div>
    </div>

    <x-ui.modal title="Tambah Staf TU / Guru Piket" id="create-staff" class="{{ $errors->any() ? '' : 'hidden' }}">
        <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-4">
            @csrf
            <x-ui.input label="Nama" name="name" :value="old('name')" required :error="$errors->first('name')" />
            <x-ui.input label="Username" name="username" :value="old('username')" required :error="$errors->first('username')" />
            <x-ui.input label="Email Pemulihan (opsional)" name="email" type="email" :value="old('email')" :error="$errors->first('email')" />
            <div x-data="{ role: @js(old('role', 'guru_piket')) }">
                <x-ui.select label="Peran" name="role" required x-model="role">
                    <option value="guru_piket">Guru Piket</option>
                    <option value="admin">Tata Usaha</option>
                </x-ui.select>
                <div x-show="role === 'guru_piket'" x-cloak class="mt-4">
                    <x-ui.input label="Nama Security" name="security_name" :value="old('security_name')" required :error="$errors->first('security_name')" placeholder="Nama petugas keamanan" />
                </div>
            </div>
            <x-ui.input label="Password" name="password" type="password" required :error="$errors->first('password')" />
            <div class="flex justify-end gap-3">
                <x-ui.button type="button" variant="secondary" onclick="document.getElementById('create-staff').classList.add('hidden')">Batal</x-ui.button>
                <x-ui.button type="submit">Simpan</x-ui.button>
            </div>
        </form>
    </x-ui.modal>

    @foreach($staff as $member)
        <x-ui.modal title="Edit Akun — {{ $member->name }}" id="edit-staff-{{ $member->id }}" class="hidden">
            <form method="POST" action="{{ route('admin.users.update', $member) }}" class="space-y-4">
                @csrf
                @method('PUT')
                <x-ui.input label="Nama" name="name" :value="$member->name" required />
                <x-ui.input label="Username" name="username" :value="$member->username" required />
                <x-ui.input label="Email Pemulihan (opsional)" name="email" type="email" :value="$member->email" />
                <div x-data="{ role: @js($member->role) }">
                    <x-ui.select label="Peran" name="role" required x-model="role">
                        <option value="guru_piket">Guru Piket</option>
                        <option value="admin">Tata Usaha</option>
                    </x-ui.select>
                    <div x-show="role === 'guru_piket'" x-cloak class="mt-4">
                        <x-ui.input label="Nama Security" name="security_name" :value="$member->security_name" required placeholder="Nama petugas keamanan" />
                    </div>
                </div>
                <x-ui.input label="Password Baru (kosongkan jika tidak diubah)" name="password" type="password" />
                <div class="flex justify-end gap-3">
                    <x-ui.button type="button" variant="secondary" onclick="document.getElementById('edit-staff-{{ $member->id }}').classList.add('hidden')">Batal</x-ui.button>
                    <x-ui.button type="submit">Simpan Perubahan</x-ui.button>
                </div>
            </form>
        </x-ui.modal>
    @endforeach
</x-app-layout>
