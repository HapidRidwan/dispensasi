@props([
    'students',
    'selectedIds' => [],
    'title' => 'Siswa Peserta',
    'description' => 'Pilih satu atau beberapa siswa dari kelas mana pun.',
    'required' => false,
    'error' => null,
])

@php
    $studentOptions = $students->map(fn ($student) => [
        'id' => $student->id,
        'name' => $student->user->name,
        'nis' => $student->nis,
        'class' => $student->enrollments->firstWhere('is_active', true)?->class?->name ?? 'Tanpa kelas',
    ])->values();
    $selectedStudentIds = array_map('intval', (array) $selectedIds);
    $selectedStudents = $studentOptions->whereIn('id', $selectedStudentIds)->values();
    $classOptions = $studentOptions->pluck('class')->unique()->sort()->values();
@endphp

<div
    class="bg-surface border border-line rounded-xl p-5 space-y-4"
    x-data="{ search: '', classFilter: '', students: @js($studentOptions), selected: @js($selectedStudents), classes: @js($classOptions) }"
>
    <div>
        <h3 class="text-sm font-semibold text-ink">{{ $title }}@if($required) <span class="text-red-600">*</span>@endif</h3>
        <p class="text-xs text-muted">{{ $description }}</p>
    </div>

    <div class="grid sm:grid-cols-2 gap-3">
        <input
            type="search"
            x-model="search"
            placeholder="Cari nama atau NIS..."
            aria-label="Cari siswa berdasarkan nama atau NIS"
            class="block w-full rounded-lg border-line text-sm"
        >
        <select
            x-model="classFilter"
            aria-label="Filter kelas siswa"
            class="block w-full rounded-lg border-line text-sm"
        >
            <option value="">Semua kelas</option>
            <template x-for="className in classes" :key="className">
                <option :value="className" x-text="className"></option>
            </template>
        </select>
    </div>

    <div class="max-h-48 overflow-y-auto border border-line rounded-lg divide-y divide-line">
        <template
            x-for="student in students.filter(student => !selected.some(item => item.id === student.id)
                && (search.trim() === '' || student.name.toLowerCase().includes(search.toLowerCase()) || student.nis.includes(search))
                && (classFilter === '' || student.class === classFilter)).slice(0, 20)"
            :key="student.id"
        >
            <button
                type="button"
                @click="selected.push(student); search = ''"
                class="w-full text-left px-4 py-2 text-sm hover:bg-background flex flex-wrap justify-between gap-2"
            >
                <span x-text="student.name"></span>
                <span class="text-muted" x-text="student.nis + ' · ' + student.class"></span>
            </button>
        </template>
    </div>

    <div class="space-y-2">
        <p class="text-xs font-medium text-ink" x-text="'Siswa terpilih: ' + selected.length"></p>
        <template x-for="student in selected" :key="student.id">
            <div class="flex items-center justify-between gap-3 rounded-lg bg-background px-3 py-2 text-sm">
                <span class="text-ink" x-text="student.name + ' (' + student.nis + ') · ' + student.class"></span>
                <button type="button" @click="selected = selected.filter(item => item.id !== student.id)" class="shrink-0 text-red-600 hover:underline">
                    Hapus
                </button>
                <input type="hidden" name="student_ids[]" :value="student.id">
            </div>
        </template>
        <p x-show="selected.length === 0" class="text-sm text-muted">Belum ada siswa yang dipilih.</p>
        @if($required)
            <p class="text-xs text-muted">Pilih minimal satu siswa.</p>
        @endif
    </div>

    @if($error)
        <p class="text-xs text-red-600">{{ $error }}</p>
    @endif
    @error('student_ids.*')
        <p class="text-xs text-red-600">{{ $message }}</p>
    @enderror
</div>
