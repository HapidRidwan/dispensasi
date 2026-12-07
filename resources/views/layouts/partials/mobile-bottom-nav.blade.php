@php($role = auth()->user()->role)

@if($role === 'siswa')
    @php($siswaCreateActive = request()->routeIs('siswa.dispensations.create', 'siswa.student-dispensations.create'))
    <div x-data="{ quickOpen: false }" @keydown.escape.window="quickOpen = false" @app:navigating.window="quickOpen = false" class="lg:hidden">
        <div x-show="quickOpen"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @click="quickOpen = false"
             class="fixed inset-0 z-40 bg-slate-950/35 backdrop-blur-[2px]"
             x-cloak></div>

        <div x-show="quickOpen"
             x-transition:enter="transition ease-[cubic-bezier(0.16,1,0.3,1)] duration-[340ms]"
             x-transition:enter-start="opacity-0 translate-y-12 scale-[0.98]"
             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
             x-transition:leave="transition ease-in duration-[220ms]"
             x-transition:leave-start="opacity-100 translate-y-0 scale-100"
             x-transition:leave-end="opacity-0 translate-y-10 scale-[0.98]"
             class="fixed inset-x-3 sm:inset-x-4 bottom-[calc(5.25rem+env(safe-area-inset-bottom))] z-[55] mx-auto max-w-md max-h-[calc(100dvh-6.75rem-env(safe-area-inset-bottom))] overflow-y-auto rounded-2xl border border-line bg-white p-4 shadow-2xl"
             x-cloak>
            <div class="mb-3 flex items-center justify-between">
                <p class="text-xs font-semibold uppercase tracking-[0.12em] text-muted">Pilih Jenis Pengajuan</p>
                <button type="button" @click="quickOpen = false" class="rounded-lg p-1 text-muted hover:bg-slate-100 hover:text-ink" aria-label="Tutup">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="m6 6 12 12M18 6 6 18"/></svg>
                </button>
            </div>
            <div class="grid gap-2.5">
                <a href="{{ route('siswa.dispensations.create') }}" class="flex items-center gap-3 rounded-xl border border-line bg-slate-50/70 p-3 transition hover:border-primary/40 hover:bg-blue-50/60">
                    <span class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    </span>
                    <span class="min-w-0">
                        <span class="block text-sm font-semibold text-ink">Surat Izin Pribadi</span>
                        <span class="block text-xs text-muted">Izin keluar/masuk kelas (Walas → Guru Piket)</span>
                    </span>
                </a>
                <a href="{{ route('siswa.student-dispensations.create') }}" class="flex items-center gap-3 rounded-xl border border-line bg-slate-50/70 p-3 transition hover:border-primary/40 hover:bg-blue-50/60">
                    <span class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-xl bg-blue-100 text-primary">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    </span>
                    <span class="min-w-0">
                        <span class="block text-sm font-semibold text-ink">Dispensasi Lomba / Acara</span>
                        <span class="block text-xs text-muted">Kelompok atau perorangan langsung ke Tata Usaha</span>
                    </span>
                </a>
            </div>
        </div>

        <nav class="app-bottom-nav fixed inset-x-0 bottom-0 z-50 border-t border-line bg-white/95 pb-[env(safe-area-inset-bottom)] shadow-[0_-8px_24px_rgba(15,39,64,0.06)] backdrop-blur" data-bottom-nav aria-label="Navigasi siswa">
            <div class="mx-auto grid h-[4.5rem] max-w-xl grid-cols-4 px-1">
                <a href="{{ route('siswa.dashboard') }}"
                   @class(['flex flex-col items-center justify-center gap-1 text-[10px] font-medium transition-all duration-200', 'text-primary' => request()->routeIs('siswa.dashboard'), 'text-muted hover:text-ink' => !request()->routeIs('siswa.dashboard')])
                   aria-current="{{ request()->routeIs('siswa.dashboard') ? 'page' : 'false' }}">
                    <span @class(['flex h-8 w-10 items-center justify-center rounded-xl transition-all duration-200', 'bg-blue-50 -translate-y-0.5' => request()->routeIs('siswa.dashboard')])>
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path d="M3 10.5 12 3l9 7.5M5.5 9v11h13V9M9 20v-6h6v6"/>
                        </svg>
                    </span>
                    Beranda
                </a>
                <a href="{{ route('siswa.dispensations.index') }}"
                   @class(['flex flex-col items-center justify-center gap-1 text-[10px] font-medium transition-all duration-200', 'text-primary' => request()->routeIs('siswa.dispensations.index') || request()->routeIs('siswa.dispensations.show'), 'text-muted hover:text-ink' => !request()->routeIs('siswa.dispensations.index') && !request()->routeIs('siswa.dispensations.show')])
                   aria-current="{{ request()->routeIs('siswa.dispensations.index') || request()->routeIs('siswa.dispensations.show') ? 'page' : 'false' }}">
                    <span @class(['flex h-8 w-10 items-center justify-center rounded-xl transition-all duration-200', 'bg-blue-50 -translate-y-0.5' => request()->routeIs('siswa.dispensations.index') || request()->routeIs('siswa.dispensations.show')])>
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path d="M7 3h7l5 5v13H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Zm7 0v5h5M9 13h6m-6 4h6"/>
                        </svg>
                    </span>
                    Riwayat
                </a>
                <button type="button" @click="quickOpen = !quickOpen"
                        class="flex flex-col items-center justify-center gap-1 text-[10px] font-medium transition-all duration-200"
                        :class="(quickOpen || @js($siswaCreateActive)) ? 'text-primary' : 'text-muted hover:text-ink'"
                        :aria-expanded="quickOpen.toString()">
                    <span class="flex h-8 w-10 items-center justify-center rounded-xl transition-all duration-200"
                          :class="(quickOpen || @js($siswaCreateActive)) ? 'bg-blue-50 -translate-y-0.5' : ''">
                        <svg class="h-5 w-5 transition-transform duration-[260ms] ease-[cubic-bezier(0.16,1,0.3,1)]" :class="quickOpen ? 'rotate-45' : ''" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path d="M12 5v14m7-7H5"/>
                        </svg>
                    </span>
                    Ajukan
                </button>
                <a href="{{ route('siswa.profile') }}"
                   @class(['flex flex-col items-center justify-center gap-1 text-[10px] font-medium transition-all duration-200', 'text-primary' => request()->routeIs('siswa.profile'), 'text-muted hover:text-ink' => !request()->routeIs('siswa.profile')])
                   aria-current="{{ request()->routeIs('siswa.profile') ? 'page' : 'false' }}">
                    <span @class(['flex h-8 w-10 items-center justify-center rounded-xl transition-all duration-200', 'bg-blue-50 -translate-y-0.5' => request()->routeIs('siswa.profile')])>
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path d="M16 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0ZM12 14a7 7 0 0 0-7 7h14a7 7 0 0 0-7-7Z"/>
                        </svg>
                    </span>
                    Profil
                </a>
            </div>
        </nav>
    </div>
@elseif($role === 'guru')
    @php($guruCreateActive = request()->routeIs('guru.dispensations.create', 'guru.student-dispensations.create', 'guru.teacher-permits.create', 'guru.activities.create'))
    @php($guruMoreActive = request()->routeIs('guru.assignments.*', 'guru.activities.index', 'guru.activities.show', 'guru.notifications.*', 'guru.profile'))
    <div x-data="{ quickOpen: false, moreOpen: false }" @keydown.escape.window="quickOpen = false; moreOpen = false" @app:navigating.window="quickOpen = false; moreOpen = false" class="lg:hidden">
        <div x-show="quickOpen"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @click="quickOpen = false"
             class="fixed inset-0 z-40 bg-slate-950/35 backdrop-blur-[2px]"
             x-cloak></div>

        <div x-show="moreOpen"
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-100"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @click="moreOpen = false"
             class="fixed inset-0 z-40 bg-slate-950/15"
             x-cloak></div>

        <div x-show="quickOpen"
             x-transition:enter="transition ease-[cubic-bezier(0.16,1,0.3,1)] duration-[340ms]"
             x-transition:enter-start="opacity-0 translate-y-12 scale-[0.98]"
             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
             x-transition:leave="transition ease-in duration-[220ms]"
             x-transition:leave-start="opacity-100 translate-y-0 scale-100"
             x-transition:leave-end="opacity-0 translate-y-10 scale-[0.98]"
             class="fixed inset-x-3 sm:inset-x-4 bottom-[calc(5.25rem+env(safe-area-inset-bottom))] z-[55] mx-auto max-w-md max-h-[calc(100dvh-6.75rem-env(safe-area-inset-bottom))] overflow-y-auto rounded-2xl border border-line bg-white p-4 shadow-2xl"
             x-cloak>
            <div class="mb-3 flex items-center justify-between">
                <p class="text-xs font-semibold uppercase tracking-[0.12em] text-muted">Buat Surat Baru</p>
                <button type="button" @click="quickOpen = false" class="rounded-lg p-1 text-muted hover:bg-slate-100 hover:text-ink" aria-label="Tutup">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="m6 6 12 12M18 6 6 18"/></svg>
                </button>
            </div>
            <div class="grid gap-2.5">
                <a href="{{ route('guru.dispensations.create') }}" class="flex items-center gap-3 rounded-xl border border-line bg-slate-50/70 p-3 transition hover:border-primary/40 hover:bg-blue-50/60">
                    <span class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    </span>
                    <span class="min-w-0">
                        <span class="block text-sm font-semibold text-ink">Buat Surat Izin Siswa</span>
                        <span class="block text-xs text-muted">Langsung terkonfirmasi menuju Guru Piket</span>
                    </span>
                </a>
                <a href="{{ route('guru.student-dispensations.create') }}" class="flex items-center gap-3 rounded-xl border border-line bg-slate-50/70 p-3 transition hover:border-primary/40 hover:bg-blue-50/60">
                    <span class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    </span>
                    <span class="min-w-0">
                        <span class="block text-sm font-semibold text-ink">Dispensasi Kegiatan Siswa</span>
                        <span class="block text-xs text-muted">Melalui Pembina / Pembimbing ke Tata Usaha</span>
                    </span>
                </a>
                <a href="{{ route('guru.teacher-permits.create') }}" class="flex items-center gap-3 rounded-xl border border-line bg-slate-50/70 p-3 transition hover:border-primary/40 hover:bg-blue-50/60">
                    <span class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                    </span>
                    <span class="min-w-0">
                        <span class="block text-sm font-semibold text-ink">Dispensasi Guru (Surat Dinas)</span>
                        <span class="block text-xs text-muted">Menjenguk / urusan dinas langsung ke Tata Usaha</span>
                    </span>
                </a>
                <a href="{{ route('guru.activities.create') }}" class="flex items-center gap-3 rounded-xl border border-line bg-slate-50/70 p-3 transition hover:border-primary/40 hover:bg-blue-50/60">
                    <span class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-xl bg-blue-100 text-primary">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    </span>
                    <span class="min-w-0">
                        <span class="block text-sm font-semibold text-ink">Surat Tugas Lomba / Acara</span>
                        <span class="block text-xs text-muted">Pendampingan siswa langsung ke Tata Usaha</span>
                    </span>
                </a>
            </div>
        </div>

        <div class="pointer-events-none fixed inset-x-0 bottom-[calc(5rem+env(safe-area-inset-bottom))] z-[55]">
            <div class="mx-auto flex max-w-xl justify-end px-2">
                <div x-show="moreOpen"
                     x-transition:enter="transition ease-[cubic-bezier(0.16,1,0.3,1)] duration-200"
                     x-transition:enter-start="opacity-0 translate-y-2 scale-95"
                     x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                     x-transition:leave="transition ease-in duration-150"
                     x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                     x-transition:leave-end="opacity-0 translate-y-2 scale-95"
                     class="pointer-events-auto w-52 origin-bottom-right rounded-2xl border border-line bg-white p-1.5 shadow-xl shadow-slate-900/10"
                     role="menu"
                     aria-label="Menu lainnya"
                     x-cloak>
                    <a href="{{ route('guru.assignments.index') }}"
                       @click="moreOpen = false"
                       role="menuitem"
                       @class([
                           'flex items-center gap-2.5 rounded-xl px-3 py-2.5 text-xs font-medium transition',
                           'bg-blue-50 text-primary' => request()->routeIs('guru.assignments.*'),
                           'text-slate-700 hover:bg-slate-50 hover:text-ink' => !request()->routeIs('guru.assignments.*'),
                       ])>
                        <svg class="h-4 w-4 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path d="M9 5h6m-8 4h10M7 13h10M7 17h6m-8 4h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                        </svg>
                        Penugasan Saya
                    </a>
                    <a href="{{ route('guru.activities.index') }}"
                       @click="moreOpen = false"
                       role="menuitem"
                       @class([
                           'flex items-center gap-2.5 rounded-xl px-3 py-2.5 text-xs font-medium transition',
                           'bg-blue-50 text-primary' => request()->routeIs('guru.activities.*') && !request()->routeIs('guru.activities.create'),
                           'text-slate-700 hover:bg-slate-50 hover:text-ink' => !request()->routeIs('guru.activities.*') || request()->routeIs('guru.activities.create'),
                       ])>
                        <svg class="h-4 w-4 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        Surat Tugas
                    </a>
                    <a href="{{ route('guru.notifications.index') }}"
                       @click="moreOpen = false"
                       role="menuitem"
                       @class([
                           'flex items-center gap-2.5 rounded-xl px-3 py-2.5 text-xs font-medium transition',
                           'bg-blue-50 text-primary' => request()->routeIs('guru.notifications.*'),
                           'text-slate-700 hover:bg-slate-50 hover:text-ink' => !request()->routeIs('guru.notifications.*'),
                       ])>
                        <svg class="h-4 w-4 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 00-4-5.7V5a2 2 0 10-4 0v.3A6 6 0 006 11v3.2a2 2 0 01-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                        </svg>
                        Notifikasi
                    </a>
                    <a href="{{ route('guru.profile') }}"
                       @click="moreOpen = false"
                       role="menuitem"
                       @class([
                           'flex items-center gap-2.5 rounded-xl px-3 py-2.5 text-xs font-medium transition',
                           'bg-blue-50 text-primary' => request()->routeIs('guru.profile'),
                           'text-slate-700 hover:bg-slate-50 hover:text-ink' => !request()->routeIs('guru.profile'),
                       ])>
                        <svg class="h-4 w-4 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path d="M16 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0ZM12 14a7 7 0 0 0-7 7h14a7 7 0 0 0-7-7Z"/>
                        </svg>
                        Profil
                    </a>
                </div>
            </div>
        </div>

        <nav class="app-bottom-nav fixed inset-x-0 bottom-0 z-50 border-t border-line bg-white/95 pb-[env(safe-area-inset-bottom)] shadow-[0_-8px_24px_rgba(15,39,64,0.06)] backdrop-blur" data-bottom-nav aria-label="Navigasi guru">
            <div class="mx-auto grid h-[4.5rem] max-w-xl grid-cols-5 px-1">
                <a href="{{ route('guru.dashboard') }}"
                   @class(['flex flex-col items-center justify-center gap-1 text-[10px] font-medium transition-all duration-200', 'text-primary' => request()->routeIs('guru.dashboard'), 'text-muted hover:text-ink' => !request()->routeIs('guru.dashboard')])
                   aria-current="{{ request()->routeIs('guru.dashboard') ? 'page' : 'false' }}">
                    <span @class(['flex h-8 w-10 items-center justify-center rounded-xl transition-all duration-200', 'bg-blue-50 -translate-y-0.5' => request()->routeIs('guru.dashboard')])>
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path d="M3 10.5 12 3l9 7.5M5.5 9v11h13V9M9 20v-6h6v6"/>
                        </svg>
                    </span>
                    Beranda
                </a>
                <a href="{{ route('guru.dispensations.index') }}"
                   @class(['flex flex-col items-center justify-center gap-1 text-[10px] font-medium transition-all duration-200', 'text-primary' => request()->routeIs('guru.dispensations.index') || request()->routeIs('guru.dispensations.show'), 'text-muted hover:text-ink' => !request()->routeIs('guru.dispensations.index') && !request()->routeIs('guru.dispensations.show')])
                   aria-current="{{ request()->routeIs('guru.dispensations.index') || request()->routeIs('guru.dispensations.show') ? 'page' : 'false' }}">
                    <span @class(['flex h-8 w-10 items-center justify-center rounded-xl transition-all duration-200', 'bg-blue-50 -translate-y-0.5' => request()->routeIs('guru.dispensations.index') || request()->routeIs('guru.dispensations.show')])>
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path d="M7 3h7l5 5v13H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Zm7 0v5h5M9 13h6m-6 4h6"/>
                        </svg>
                    </span>
                    Izin Siswa
                </a>
                <button type="button" @click="moreOpen = false; quickOpen = !quickOpen"
                        class="flex flex-col items-center justify-center gap-1 text-[10px] font-medium transition-all duration-200"
                        :class="(quickOpen || @js($guruCreateActive)) ? 'text-primary' : 'text-muted hover:text-ink'"
                        :aria-expanded="quickOpen.toString()">
                    <span class="flex h-8 w-10 items-center justify-center rounded-xl transition-all duration-200"
                          :class="(quickOpen || @js($guruCreateActive)) ? 'bg-blue-50 -translate-y-0.5' : ''">
                        <svg class="h-5 w-5 transition-transform duration-[260ms] ease-[cubic-bezier(0.16,1,0.3,1)]" :class="quickOpen ? 'rotate-45' : ''" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path d="M12 5v14m7-7H5"/>
                        </svg>
                    </span>
                    Ajukan
                </button>
                <a href="{{ route('guru.teacher-permits.index') }}"
                   @class(['flex flex-col items-center justify-center gap-1 text-[10px] font-medium transition-all duration-200', 'text-primary' => request()->routeIs('guru.teacher-permits.*'), 'text-muted hover:text-ink' => !request()->routeIs('guru.teacher-permits.*')])
                   aria-current="{{ request()->routeIs('guru.teacher-permits.*') ? 'page' : 'false' }}">
                    <span @class(['flex h-8 w-10 items-center justify-center rounded-xl transition-all duration-200', 'bg-blue-50 -translate-y-0.5' => request()->routeIs('guru.teacher-permits.*')])>
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path d="M16 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0ZM12 14a7 7 0 0 0-7 7h14a7 7 0 0 0-7-7Z"/>
                        </svg>
                    </span>
                    Dispensasi
                </a>
                <button type="button" @click="quickOpen = false; moreOpen = !moreOpen"
                        :aria-expanded="moreOpen.toString()"
                        aria-haspopup="menu"
                        class="flex flex-col items-center justify-center gap-1 text-[10px] font-medium transition-all duration-200"
                        :class="(moreOpen || @js($guruMoreActive)) ? 'text-primary' : 'text-muted hover:text-ink'">
                    <span class="flex h-8 w-10 items-center justify-center rounded-xl transition-all duration-200"
                          :class="(moreOpen || @js($guruMoreActive)) ? 'bg-blue-50 -translate-y-0.5' : ''">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </span>
                    Lainnya
                </button>
            </div>
        </nav>
    </div>
@elseif($role === 'guru_piket')
    <nav class="app-bottom-nav fixed inset-x-0 bottom-0 z-50 border-t border-line bg-white/95 pb-[env(safe-area-inset-bottom)] shadow-[0_-8px_24px_rgba(15,39,64,0.06)] backdrop-blur lg:hidden" data-bottom-nav aria-label="Navigasi guru piket">
        <div class="mx-auto grid h-[4.5rem] max-w-xl grid-cols-4 px-1">
            <a href="{{ route('piket.dashboard') }}"
               @class(['flex flex-col items-center justify-center gap-1 text-[10px] font-medium transition-all duration-200', 'text-primary' => request()->routeIs('piket.dashboard'), 'text-muted hover:text-ink' => !request()->routeIs('piket.dashboard')])
               aria-current="{{ request()->routeIs('piket.dashboard') ? 'page' : 'false' }}">
                <span @class(['flex h-8 w-10 items-center justify-center rounded-xl transition-all duration-200', 'bg-blue-50 -translate-y-0.5' => request()->routeIs('piket.dashboard')])>
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path d="M3 10.5 12 3l9 7.5M5.5 9v11h13V9M9 20v-6h6v6"/>
                    </svg>
                </span>
                Beranda
            </a>
            <a href="{{ route('piket.permits.index') }}"
               @class(['flex flex-col items-center justify-center gap-1 text-[10px] font-medium transition-all duration-200', 'text-primary' => request()->routeIs('piket.permits.index') || request()->routeIs('piket.permits.show'), 'text-muted hover:text-ink' => !request()->routeIs('piket.permits.index') && !request()->routeIs('piket.permits.show')])
               aria-current="{{ request()->routeIs('piket.permits.index') || request()->routeIs('piket.permits.show') ? 'page' : 'false' }}">
                <span @class(['flex h-8 w-10 items-center justify-center rounded-xl transition-all duration-200', 'bg-blue-50 -translate-y-0.5' => request()->routeIs('piket.permits.index') || request()->routeIs('piket.permits.show')])>
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path d="M7 3h7l5 5v13H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Zm7 0v5h5M9 13h6m-6 4h6"/>
                    </svg>
                </span>
                Izin Siswa
            </a>
            <a href="{{ route('piket.permits.create') }}"
               @class(['flex flex-col items-center justify-center gap-1 text-[10px] font-medium transition-all duration-200', 'text-primary' => request()->routeIs('piket.permits.create'), 'text-muted hover:text-ink' => !request()->routeIs('piket.permits.create')])
               aria-current="{{ request()->routeIs('piket.permits.create') ? 'page' : 'false' }}">
                <span @class(['flex h-8 w-10 items-center justify-center rounded-xl transition-all duration-200', 'bg-blue-50 -translate-y-0.5' => request()->routeIs('piket.permits.create')])>
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path d="M12 5v14m7-7H5"/>
                    </svg>
                </span>
                Buat Izin
            </a>
            <a href="{{ route('guru_piket.profile') }}"
               @class(['flex flex-col items-center justify-center gap-1 text-[10px] font-medium transition-all duration-200', 'text-primary' => request()->routeIs('guru_piket.profile'), 'text-muted hover:text-ink' => !request()->routeIs('guru_piket.profile')])
               aria-current="{{ request()->routeIs('guru_piket.profile') ? 'page' : 'false' }}">
                <span @class(['flex h-8 w-10 items-center justify-center rounded-xl transition-all duration-200', 'bg-blue-50 -translate-y-0.5' => request()->routeIs('guru_piket.profile')])>
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path d="M16 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0ZM12 14a7 7 0 0 0-7 7h14a7 7 0 0 0-7-7Z"/>
                    </svg>
                </span>
                Profil
            </a>
        </div>
    </nav>
@endif
