<x-app-layout>
    @php
        $notificationRoute = match (auth()->user()->role) {
            'admin' => 'admin.notifications.index',
            'guru' => 'guru.notifications.index',
            'guru_piket' => 'piket.notifications.index',
            default => 'siswa.notifications.index',
        };
    @endphp
    <div class="max-w-3xl mx-auto" data-realtime-refresh="notifications-list">
        <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="text-lg font-semibold text-ink">Notifikasi</h2>
            <x-data-search placeholder="Cari judul, pesan, atau tipe notifikasi..." />
        </div>

        <div class="bg-surface border border-line rounded-xl divide-y divide-line">
            @forelse($notifications as $n)
                @php
                    $dispensationRoute = match (true) {
                        auth()->user()->role === 'admin' => 'admin.dispensations.show',
                        auth()->user()->role === 'guru' && $n->dispensation?->letter_kind === \App\Models\Dispensation::KIND_TEACHER_DUTY => 'guru.activities.show',
                        auth()->user()->role === 'guru' && $n->dispensation?->letter_kind === \App\Models\Dispensation::KIND_TEACHER_PERMIT => 'guru.teacher-permits.show',
                        auth()->user()->role === 'guru' => 'guru.dispensations.show',
                        auth()->user()->role === 'guru_piket' => 'piket.permits.show',
                        default => 'siswa.dispensations.show',
                    };
                @endphp
                <a
                    href="{{ $n->dispensation_id ? route($dispensationRoute, $n->dispensation_id) : route($notificationRoute) }}"
                    data-notification-id="{{ $n->id }}"
                    class="block px-5 py-4 transition hover:bg-background"
                >
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <div class="text-sm font-medium text-ink">{{ $n->title }}</div>
                            <div class="text-sm text-muted mt-0.5">{{ $n->message }}</div>
                            <div class="text-xs text-muted mt-1">{{ $n->created_at->diffForHumans() }}</div>
                        </div>
                        @unless($n->is_read)
                            <span class="mt-1 inline-flex h-2 w-2 rounded-full bg-accent"></span>
                        @endunless
                    </div>
                </a>
            @empty
                <x-ui.empty-state title="Belum ada notifikasi" description="Notifikasi terbaru akan muncul di sini." />
            @endforelse
        </div>

        <div class="mt-4">{{ $notifications->links() }}</div>
    </div>
</x-app-layout>
