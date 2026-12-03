@php($role = auth()->user()->role)

<aside
    id="app-sidebar"
    class="app-sidebar max-lg:fixed max-lg:inset-y-0 max-lg:left-0 z-[60] {{ $role === 'admin' ? 'flex' : 'hidden lg:flex' }} w-72 flex-col border-r border-line bg-white text-ink shadow-xl shadow-slate-900/5 lg:sticky lg:top-0 lg:h-screen lg:w-64 lg:flex-shrink-0 lg:shadow-none"
    :class="[
        sidebarReady ? 'max-lg:transition-[transform,opacity] max-lg:duration-[360ms] max-lg:ease-[cubic-bezier(0.16,1,0.3,1)]' : '',
        sidebarOpen ? 'app-sidebar-open max-lg:translate-x-0 max-lg:opacity-100' : 'max-lg:-translate-x-full max-lg:opacity-0 max-lg:pointer-events-none'
    ]"
>
    <div class="sidebar-header-row flex flex-shrink-0 items-center justify-between gap-2 border-b border-line px-4 py-4 sm:px-5 sm:py-5">
        <a href="{{ route('dashboard') }}" title="Dashboard" class="sidebar-brand-link flex min-w-0 flex-1 items-center gap-3 rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/30">
            <img src="{{ asset('images/icon/icon.png') }}" alt="" class="h-10 w-10 flex-shrink-0 rounded-xl object-cover ring-4 ring-blue-50">
            <span class="sidebar-label min-w-0">
                <span class="block truncate text-sm font-semibold leading-tight tracking-tight text-ink">{{ config('app.name', 'Dispensasi') }}</span>
                <span class="mt-0.5 block truncate text-xs text-muted">Sistem Informasi Sekolah</span>
            </span>
        </a>
        <button
            type="button"
            @click="sidebarReady = true; if (window.innerWidth >= 1024) { sidebarCollapsed = !sidebarCollapsed; } else { sidebarOpen = false; }"
            class="inline-flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-lg text-muted transition duration-200 hover:scale-105 hover:bg-slate-100 hover:text-ink active:scale-95"
            :aria-label="window.innerWidth >= 1024 ? (sidebarCollapsed ? 'Buka sidebar' : 'Tutup sidebar') : 'Tutup sidebar'"
            :title="window.innerWidth >= 1024 ? (sidebarCollapsed ? 'Buka sidebar' : 'Tutup sidebar') : 'Tutup sidebar'"
            :aria-expanded="window.innerWidth >= 1024 ? (!sidebarCollapsed).toString() : sidebarOpen.toString()"
        >
            <svg class="hidden h-4 w-4 transition-transform duration-300 lg:block" :class="sidebarCollapsed ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path d="M15 18l-6-6 6-6"/>
            </svg>
            <svg class="h-4 w-4 lg:hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path d="m6 6 12 12M18 6 6 18"/>
            </svg>
        </button>
    </div>

    <nav class="flex-1 space-y-1 overflow-y-auto px-4 py-5 text-sm" aria-label="Navigasi utama">
        @if($role === 'admin')
            @include('layouts.partials.menu-admin')
        @elseif($role === 'guru_piket')
            @include('layouts.partials.menu-piket')
        @elseif($role === 'guru')
            @include('layouts.partials.menu-guru')
        @else
            @include('layouts.partials.menu-siswa')
        @endif
    </nav>

    <div class="sidebar-footer flex-shrink-0 border-t border-line bg-slate-50/70 px-4 py-4">
        <a href="{{ route($role.'.profile') }}"
           title="Profil"
           class="flex items-center gap-3 rounded-xl border-l-2 px-3 py-2.5 text-[13px] font-medium transition {{ request()->routeIs($role.'.profile') ? 'border-primary bg-blue-50 text-primary' : 'border-transparent text-slate-600 hover:bg-slate-50 hover:text-ink' }}">
            <svg class="h-[18px] w-[18px] flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                <path d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
            </svg>
            <span class="sidebar-label truncate">Profil</span>
        </a>
    </div>
</aside>
