@php
    $unread = \App\Models\Notification::where('user_id', auth()->id())->where('is_read', false)->count();
    $latest = \App\Models\Notification::where('user_id', auth()->id())->latest()->limit(5)->get();
    $notifRoute = match (auth()->user()->role) {
        'admin' => 'admin.notifications.index',
        'guru' => 'guru.notifications.index',
        'guru_piket' => 'piket.notifications.index',
        default => 'siswa.notifications.index',
    };
@endphp

<div x-data="{ open: false }" class="relative">
    <button id="notif-bell-btn" @click="open = !open" class="relative rounded-xl p-2.5 text-muted transition duration-200 hover:bg-blue-50 hover:text-primary active:scale-95" aria-label="Notifikasi" :aria-expanded="open.toString()">
        <svg id="notif-bell-icon" class="h-5 w-5 transition-transform duration-200" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 00-4-5.7V5a2 2 0 10-4 0v.3A6 6 0 006 11v3.2a2 2 0 01-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
        <span id="notif-count" class="absolute right-0.5 top-0.5 inline-flex h-[18px] min-w-[18px] items-center justify-center rounded-full bg-primary px-1 text-[10px] font-semibold text-white ring-2 ring-white transition-transform duration-200 {{ $unread > 0 ? '' : 'hidden' }}">{{ $unread }}</span>
    </button>

    <div x-show="open"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 -translate-y-2 scale-95"
         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
         x-transition:leave-end="opacity-0 -translate-y-2 scale-95"
         class="absolute right-0 z-50 mt-2 w-80 max-w-[calc(100vw-2rem)] origin-top-right overflow-hidden rounded-2xl border border-line bg-white/95 shadow-2xl backdrop-blur-md"
         @click.outside="open = false"
         x-cloak>
        <div id="notif-list" class="max-h-80 overflow-y-auto">
            @forelse($latest as $n)
                <a href="{{ route($notifRoute) }}" class="block border-b border-line px-4 py-3 text-sm transition hover:bg-slate-50">
                    <div class="font-medium text-ink">{{ $n->title }}</div>
                    <div class="mt-1 text-xs text-muted">{{ $n->created_at->diffForHumans() }}</div>
                </a>
            @empty
                <div class="notification-empty-state px-4 py-6 text-sm text-muted text-center">Belum ada notifikasi.</div>
            @endforelse
        </div>
        <a href="{{ route($notifRoute) }}" class="block border-t border-line px-4 py-3 text-center text-sm font-medium text-primary transition hover:bg-blue-50">Lihat semua</a>
    </div>
</div>
