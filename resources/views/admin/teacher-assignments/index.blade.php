<x-app-layout>
    @php($oldTeacherIds = is_array(old('teacher_ids')) ? old('teacher_ids') : [])
    <div class="max-w-6xl mx-auto space-y-5" data-realtime-refresh="admin-teacher-assignments">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-ink">Penugasan Guru</h2>
                <p class="text-sm text-muted">Atur wali kelas, jadwal guru piket, dan penugasan lainnya.</p>
            </div>
            <x-ui.button onclick="document.getElementById('create-assignment').classList.remove('hidden')">Tambah Penugasan</x-ui.button>
        </div>

        <x-data-search placeholder="Cari guru, kelas, jenis tugas, atau tahun ajaran..." />

        <div class="bg-surface border border-line rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs uppercase tracking-wide text-muted border-b border-line">
                            <th class="px-5 py-3 font-medium">Guru</th>
                            <th class="px-5 py-3 font-medium">Tugas</th>
                            <th class="px-5 py-3 font-medium">Kelas / Jadwal</th>
                            <th class="px-5 py-3 font-medium">Status</th>
                            <th class="px-5 py-3 font-medium text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse($assignments as $a)
                            <tr>
                                <td class="px-5 py-3 text-ink">{{ $a->teacher->user->name }}</td>
                                <td class="px-5 py-3 text-muted">
                                    {{ match($a->assignment_type) { 'HOMEROOM' => 'Wali Kelas', 'DUTY' => 'Guru Piket', 'EXTRACURRICULAR' => 'Pembina Ekstrakurikuler', default => 'Lainnya' } }}
                                </td>
                                <td class="px-5 py-3 text-muted">
                                    @if($a->assignment_type === 'DUTY')
                                        {{ $a->day_of_week }} · {{ substr($a->start_time, 0, 5) }}–{{ substr($a->end_time, 0, 5) }}
                                        @if($a->security_name)
                                            <span class="block">Security: {{ $a->security_name }}</span>
                                        @endif
                                    @elseif($a->assignment_type === 'EXTRACURRICULAR')
                                        {{ $a->activity_name }}
                                    @else
                                        {{ $a->class?->name ?? '-' }}{{ $a->class ? ' · '.$a->class->academic_year : '' }}
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    <span class="inline-flex items-center gap-1.5 text-xs {{ $a->is_active ? 'text-green-700' : 'text-red-600' }}">
                                        <span class="h-1.5 w-1.5 rounded-full {{ $a->is_active ? 'bg-green-500' : 'bg-red-500' }}"></span>
                                        {{ $a->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-right whitespace-nowrap space-x-3">
                                    @if($a->assignment_type === 'DUTY' && $a->is_active)
                                        <button type="button" onclick="document.getElementById('edit-assignment-{{ $a->id }}').classList.remove('hidden')" class="text-sm text-primary hover:underline">Edit</button>
                                        <form method="POST" action="{{ route('admin.teacher-assignments.notify-picket', $a) }}" class="inline">
                                            @csrf
                                            <button class="text-sm text-primary hover:underline">Kirim Notif Piket</button>
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('admin.teacher-assignments.destroy', $a) }}" class="inline">
                                        @csrf @method('DELETE')
                                        <button class="text-sm text-red-600 hover:underline">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6"><x-ui.empty-state title="Belum ada penugasan" /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-5 py-3 border-t border-line">{{ $assignments->links() }}</div>
        </div>
    </div>

    <x-ui.modal title="Tambah Penugasan" id="create-assignment" class="hidden">
        <form method="POST" action="{{ route('admin.teacher-assignments.store') }}" class="space-y-4">
            @csrf
            <div x-data="{ assignmentType: @js(old('assignment_type', 'HOMEROOM')) }" class="space-y-4">
                <div x-show="assignmentType !== 'DUTY'" x-cloak>
                    <x-ui.select label="Guru" name="teacher_id" x-bind:required="assignmentType !== 'DUTY'" x-bind:disabled="assignmentType === 'DUTY'">
                        <option value="">Pilih guru</option>
                        @foreach($teachers as $t)
                            <option value="{{ $t->id }}" @selected(old('teacher_id') == $t->id)>{{ $t->user->name }}</option>
                        @endforeach
                    </x-ui.select>
                </div>
                <x-ui.select label="Jenis Tugas" name="assignment_type" required x-model="assignmentType">
                    <option value="HOMEROOM">Wali Kelas</option>
                    <option value="DUTY">Guru Piket</option>
                    <option value="EXTRACURRICULAR">Pembina Ekstrakurikuler</option>
                    <option value="OTHER">Lainnya</option>
                </x-ui.select>
                <div x-show="assignmentType === 'HOMEROOM'" x-cloak>
                    <x-ui.select class="mt-4" label="Kelas (tahun ajaran)" name="class_id">
                        <option value="">Pilih kelas</option>
                        @foreach($classes as $class)
                            <option value="{{ $class->id }}" @selected(old('class_id') == $class->id)>{{ $class->name }} ({{ $class->academic_year }})</option>
                        @endforeach
                    </x-ui.select>
                </div>
                <div x-show="assignmentType === 'EXTRACURRICULAR'" x-cloak>
                    <x-ui.input class="mt-4" label="Nama Ekstrakurikuler / Organisasi" name="activity_name" list="extracurricular-activity-options" :value="old('activity_name')" x-bind:required="assignmentType === 'EXTRACURRICULAR'" x-bind:disabled="assignmentType !== 'EXTRACURRICULAR'" placeholder="Contoh: OSIS, Pramuka, PMR, Paskibra, Futsal" />
                    <datalist id="extracurricular-activity-options">
                        @foreach(\App\Models\DispensationType::where('category', \App\Models\DispensationType::CATEGORY_ACTIVITY)->where('is_active', true)->orderBy('name')->pluck('name') as $activityOption)
                            <option value="{{ $activityOption }}"></option>
                        @endforeach
                    </datalist>
                </div>
                <div x-show="assignmentType === 'DUTY'" x-cloak class="mt-4 space-y-4">
                    <div>
                        <label for="teacher_ids" class="block text-sm font-medium text-ink">Guru Piket</label>
                        <select id="teacher_ids" name="teacher_ids[]" multiple size="5" x-bind:required="assignmentType === 'DUTY'" x-bind:disabled="assignmentType !== 'DUTY'" class="mt-1 block w-full rounded-lg border-line text-sm">
                            @foreach($teachers as $t)
                                <option value="{{ $t->id }}" @selected(in_array((string) $t->id, $oldTeacherIds, true))>{{ $t->user->name }}</option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-xs text-muted">Pilih satu atau beberapa guru untuk jadwal yang sama.</p>
                        @error('teacher_ids')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                        @error('teacher_ids.*')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <x-ui.input
                        label="Nama Security"
                        name="security_name"
                        :value="old('security_name')"
                        x-bind:disabled="assignmentType !== 'DUTY'"
                        placeholder="Nama petugas keamanan"
                    />
                    @error('security_name')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                    <x-ui.select label="Hari Piket" name="day_of_week">
                        <option value="">Pilih hari</option>
                        @foreach(['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'] as $day)
                            <option value="{{ $day }}" @selected(old('day_of_week') === $day)>{{ $day }}</option>
                        @endforeach
                    </x-ui.select>
                    <div class="grid grid-cols-2 gap-3">
                        <x-ui.input label="Mulai" name="start_time" type="time" :value="old('start_time')" />
                        <x-ui.input label="Selesai" name="end_time" type="time" :value="old('end_time')" />
                    </div>
                    @error('day_of_week')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                    @error('start_time')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                    @error('end_time')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
            </div>
            @error('class_id')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
            <div class="flex justify-end gap-3">
                <x-ui.button type="button" variant="secondary" onclick="document.getElementById('create-assignment').classList.add('hidden')">Batal</x-ui.button>
                <x-ui.button type="submit">Simpan</x-ui.button>
            </div>
        </form>
    </x-ui.modal>

    @foreach($assignments as $assignment)
        @if($assignment->assignment_type === 'DUTY')
            <x-ui.modal title="Edit Penugasan Guru Piket" id="edit-assignment-{{ $assignment->id }}" class="hidden">
                <form method="POST" action="{{ route('admin.teacher-assignments.update', $assignment) }}" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <x-ui.input label="Nama Security" name="security_name" :value="$assignment->security_name" placeholder="Nama petugas keamanan" />
                    <x-ui.select label="Hari Piket" name="day_of_week" required>
                        @foreach(['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'] as $day)
                            <option value="{{ $day }}" @selected($assignment->day_of_week === $day)>{{ $day }}</option>
                        @endforeach
                    </x-ui.select>
                    <div class="grid grid-cols-2 gap-3">
                        <x-ui.input label="Mulai" name="start_time" type="time" :value="$assignment->start_time" required />
                        <x-ui.input label="Selesai" name="end_time" type="time" :value="$assignment->end_time" required />
                    </div>
                    <div class="flex justify-end gap-3">
                        <x-ui.button type="button" variant="secondary" onclick="document.getElementById('edit-assignment-{{ $assignment->id }}').classList.add('hidden')">Batal</x-ui.button>
                        <x-ui.button type="submit">Simpan Perubahan</x-ui.button>
                    </div>
                </form>
            </x-ui.modal>
        @endif
    @endforeach
</x-app-layout>
