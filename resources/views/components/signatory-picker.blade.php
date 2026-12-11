@props(['signatories', 'teacherAssignments' => collect()])

<div class="bg-surface border border-line rounded-xl p-5 space-y-3">
    <div>
        <h3 class="text-sm font-semibold text-ink">Penandatangan Dokumen</h3>
        <p class="text-xs text-muted">Pilih satu atau lebih nama. Daftar dikelola Tata Usaha.</p>
    </div>

    @forelse($signatories as $signatory)
        <label class="flex items-start gap-3 rounded-lg border border-line px-3 py-2 text-sm text-ink">
            <input
                type="checkbox"
                name="signatory_ids[]"
                value="{{ $signatory->id }}"
                @checked(in_array($signatory->id, (array) old('signatory_ids', [])))
                class="mt-0.5 rounded border-line text-primary focus:ring-primary/30"
            >
            <span>{{ $signatory->position }} — {{ $signatory->name }}</span>
        </label>
    @empty
        <p class="text-sm text-muted">Belum ada nama penandatangan. Hubungi Tata Usaha untuk menambahkan daftar.</p>
    @endforelse

    <div class="space-y-2 border-t border-line pt-3">
        <h4 class="text-xs font-semibold text-ink">Pilih dari penugasan guru</h4>
        <p class="text-xs text-muted">Pilihan ini memakai guru aktif dengan penugasan yang berlaku pada tanggal surat.</p>
        @forelse($teacherAssignments as $assignment)
            @php
                $assignmentDetail = match ($assignment->assignment_type) {
                    \App\Models\TeacherAssignment::TYPE_HOMEROOM => $assignment->class?->name,
                    \App\Models\TeacherAssignment::TYPE_DUTY => $assignment->day_of_week,
                    \App\Models\TeacherAssignment::TYPE_EXTRACURRICULAR => $assignment->activity_name,
                    default => $assignment->teacher->position,
                };
            @endphp
            <label class="flex items-start gap-3 rounded-lg border border-line px-3 py-2 text-sm text-ink">
                <input
                    type="checkbox"
                    name="signatory_assignment_ids[]"
                    value="{{ $assignment->id }}"
                    @checked(in_array($assignment->id, (array) old('signatory_assignment_ids', [])))
                    class="mt-0.5 rounded border-line text-primary focus:ring-primary/30"
                >
                <span>
                    {{ $assignment->teacher->user->name }} — {{ $assignment->assignmentTypeLabel() }}
                    @if($assignmentDetail)
                        <span class="text-muted">({{ $assignmentDetail }})</span>
                    @endif
                </span>
            </label>
        @empty
            <p class="text-sm text-muted">Belum ada penugasan guru aktif yang dapat dipilih.</p>
        @endforelse
    </div>

    @error('signatory_ids')
        <p class="text-xs text-red-600">{{ $message }}</p>
    @enderror
    @error('signatory_ids.*')
        <p class="text-xs text-red-600">{{ $message }}</p>
    @enderror
    @error('signatory_assignment_ids')
        <p class="text-xs text-red-600">{{ $message }}</p>
    @enderror
    @error('signatory_assignment_ids.*')
        <p class="text-xs text-red-600">{{ $message }}</p>
    @enderror
</div>
