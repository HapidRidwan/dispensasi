<x-app-layout>
    <div class="mx-auto max-w-6xl space-y-5" data-realtime-refresh="guru-assignments">
        <div>
            <h1 class="text-xl font-semibold text-ink">Penugasan Saya</h1>
            <p class="mt-1 text-sm text-muted">Daftar penugasan aktif yang diberikan oleh Tata Usaha.</p>
        </div>

        <div class="overflow-hidden rounded-xl border border-line bg-surface">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-line text-left text-xs uppercase tracking-wide text-muted">
                            <th class="px-5 py-3 font-medium">Jenis Penugasan</th>
                            <th class="px-5 py-3 font-medium">Rincian</th>
                            <th class="px-5 py-3 font-medium">Masa Berlaku</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse($assignments as $assignment)
                            <tr>
                                <td class="px-5 py-3 font-medium text-ink">
                                    {{ match($assignment->assignment_type) {
                                        \App\Models\TeacherAssignment::TYPE_HOMEROOM => 'Wali Kelas',
                                        \App\Models\TeacherAssignment::TYPE_DUTY => 'Guru Piket',
                                        \App\Models\TeacherAssignment::TYPE_EXTRACURRICULAR => 'Pembina Ekstrakurikuler',
                                        default => 'Lainnya',
                                    } }}
                                </td>
                                <td class="px-5 py-3 text-muted">
                                    @if($assignment->assignment_type === \App\Models\TeacherAssignment::TYPE_HOMEROOM)
                                        {{ $assignment->class?->name ?? '-' }}
                                    @elseif($assignment->assignment_type === \App\Models\TeacherAssignment::TYPE_DUTY)
                                        {{ $assignment->day_of_week }} · {{ substr((string) $assignment->start_time, 0, 5) }}–{{ substr((string) $assignment->end_time, 0, 5) }}
                                        @if($assignment->security_name)
                                            <span class="block text-xs">Security: {{ $assignment->security_name }}</span>
                                        @endif
                                    @elseif($assignment->assignment_type === \App\Models\TeacherAssignment::TYPE_EXTRACURRICULAR)
                                        {{ $assignment->activity_name }}
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-muted">
                                    {{ $assignment->start_date?->format('d M Y') ?? 'Tanpa batas awal' }}
                                    –
                                    {{ $assignment->end_date?->format('d M Y') ?? 'Tanpa batas akhir' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-5 py-8 text-center text-sm text-muted">Belum ada penugasan aktif.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-line px-5 py-3">{{ $assignments->links() }}</div>
        </div>
    </div>
</x-app-layout>
