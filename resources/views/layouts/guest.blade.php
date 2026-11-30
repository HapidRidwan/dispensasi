@php
    $guestPageTitle = match (true) {
        request()->routeIs('login') => 'Masuk',
        request()->routeIs('two-factor.login') => 'Verifikasi Dua Faktor',
        request()->routeIs('password.request') => 'Lupa Password',
        request()->routeIs('password.reset') => 'Reset Password',
        default => 'Autentikasi',
    };
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Dispensasi') }} - {{ $guestPageTitle }}</title>
        <link rel="icon" type="image/png" href="{{ asset('images/icon/icon.png') }}">
        <link rel="manifest" href="/manifest.json">
        <meta name="theme-color" content="#163A5F">

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        @livewireStyles
    </head>
    <body class="min-h-screen bg-background font-sans antialiased text-ink">
        <div id="guest-loading-bar" class="pointer-events-none fixed inset-x-0 top-0 z-[80] hidden h-0.5 overflow-hidden bg-blue-100">
            <div class="nav-progress-bar h-full w-1/2 rounded-full bg-gradient-to-r from-blue-400 via-primary to-blue-400"></div>
        </div>

        <div id="guest-login-skeleton" class="hidden min-h-screen bg-background" aria-hidden="true">
            <aside class="fixed inset-y-0 left-0 hidden w-64 flex-col border-r border-line bg-white lg:flex">
                <div class="flex items-center gap-3 border-b border-line px-5 py-5">
                    <x-ui.skeleton class="h-10 w-10 rounded-xl flex-shrink-0" />
                    <div class="space-y-1.5 flex-1">
                        <x-ui.skeleton class="h-4 w-24 rounded-md" />
                        <x-ui.skeleton class="h-3 w-32 rounded-md" />
                    </div>
                </div>
                <div class="flex-1 space-y-2.5 px-4 py-5">
                    @for($s = 0; $s < 6; $s++)
                        <x-ui.skeleton class="h-9 w-full rounded-xl" />
                    @endfor
                </div>
            </aside>
            <div class="flex min-h-screen flex-col lg:ml-64">
                <header class="sticky top-0 z-20 border-b border-line bg-white/90 px-4 py-3 sm:px-6 lg:px-8">
                    <div class="flex h-10 items-center justify-between gap-3">
                        <x-ui.skeleton class="h-5 w-32 rounded-lg" />
                        <div class="flex items-center gap-3">
                            <x-ui.skeleton class="h-9 w-9 rounded-xl" />
                            <x-ui.skeleton class="hidden sm:block h-9 w-9 rounded-full" />
                        </div>
                    </div>
                </header>
                <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                    <div class="mx-auto max-w-6xl space-y-6 lg:space-y-8">
                        <div class="space-y-2.5">
                            <x-ui.skeleton class="h-3 w-28 rounded-full" />
                            <x-ui.skeleton class="h-8 w-56 max-w-full rounded-xl" />
                            <x-ui.skeleton class="h-3.5 w-72 max-w-full rounded-lg" />
                        </div>
                        <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
                            @for($i = 0; $i < 4; $i++)
                                <div class="rounded-2xl border border-line bg-white p-5 shadow-sm space-y-3">
                                    <x-ui.skeleton class="h-3.5 w-24 rounded-md" />
                                    <x-ui.skeleton class="h-8 w-16 rounded-lg" />
                                </div>
                            @endfor
                        </div>
                        <div class="rounded-2xl border border-line bg-white overflow-hidden shadow-sm">
                            <div class="border-b border-line px-5 py-4 flex items-center justify-between gap-3">
                                <div class="space-y-2">
                                    <x-ui.skeleton class="h-4 w-44 rounded-lg" />
                                    <x-ui.skeleton class="h-3 w-56 max-w-full rounded-md" />
                                </div>
                                <x-ui.skeleton class="h-4 w-20 rounded-md" />
                            </div>
                            <div class="divide-y divide-line/80 md:hidden">
                                @for($m = 0; $m < 4; $m++)
                                    <div class="p-4 space-y-2.5">
                                        <x-ui.skeleton class="h-4 w-44 rounded-md" />
                                        <x-ui.skeleton class="h-3 w-32 rounded-md" />
                                        <x-ui.skeleton class="h-6 w-24 rounded-full" />
                                    </div>
                                @endfor
                            </div>
                            <div class="hidden md:block divide-y divide-line/80">
                                @for($r = 0; $r < 5; $r++)
                                    <div class="px-6 py-4 grid grid-cols-5 gap-4 items-center">
                                        <x-ui.skeleton class="h-4 w-40 rounded-md" />
                                        <x-ui.skeleton class="h-4 w-28 rounded-md" />
                                        <x-ui.skeleton class="h-4 w-24 rounded-md" />
                                        <x-ui.skeleton class="h-6 w-24 rounded-full" />
                                        <x-ui.skeleton class="h-4 w-14 rounded-md justify-self-end" />
                                    </div>
                                @endfor
                            </div>
                        </div>
                    </div>
                </main>
            </div>
        </div>

        <div id="guest-auth-shell" class="app-page-enter min-h-screen lg:grid lg:grid-cols-2">
            <section class="relative hidden min-h-screen flex-col justify-between overflow-hidden bg-gradient-to-br from-primary via-[#194c77] to-primary-dark p-10 text-white lg:flex xl:p-14">
                <div class="app-ambient-float-slow pointer-events-none absolute -right-24 -top-20 h-80 w-80 rounded-full border border-white/10"></div>
                <div class="app-ambient-float pointer-events-none absolute -bottom-32 -left-20 h-96 w-96 rounded-full border border-white/10"></div>
                <div class="app-ambient-float pointer-events-none absolute right-20 top-1/3 h-40 w-40 rounded-full bg-white/5 blur-2xl"></div>

                <a href="{{ route('login') }}" class="relative z-10 flex items-center gap-3">
                    <img src="{{ asset('images/icon/icon.png') }}" alt="" class="h-12 w-12 rounded-2xl object-cover ring-1 ring-white/20">
                    <span>
                        <span class="block text-base font-semibold tracking-tight">{{ config('app.name', 'Dispensasi') }}</span>
                        <span class="mt-0.5 block text-xs text-white/65">Sistem Informasi Sekolah</span>
                    </span>
                </a>

                <div class="relative z-10 max-w-xl py-16">
                    <h1 class="text-4xl font-semibold leading-tight tracking-tight xl:text-5xl">
                        Semua urusan dispensasi, lebih mudah.
                    </h1>
                    <p class="mt-5 max-w-md text-base leading-7 text-blue-100/80">
                        Ajukan dan pantau dispensasi sekolah melalui satu tempat yang praktis, aman, dan mudah digunakan.
                    </p>
                </div>

                <p class="relative z-10 text-xs text-white/50">© {{ date('Y') }} {{ config('app.name', 'Dispensasi') }}</p>
            </section>

            <main class="flex min-h-screen items-center justify-center px-4 py-8 sm:px-8 lg:bg-white lg:px-12 xl:px-20">
                <div class="w-full max-w-md">
                    <div class="mb-8 flex items-center gap-3 lg:hidden">
                        <img src="{{ asset('images/icon/icon.png') }}" alt="" class="h-12 w-12 rounded-2xl object-cover shadow-sm">
                        <span>
                            <span class="block text-sm font-semibold text-ink">{{ config('app.name', 'Dispensasi') }}</span>
                            <span class="mt-0.5 block text-xs text-muted">Sistem Informasi Sekolah</span>
                        </span>
                    </div>

                    @if (request()->routeIs('login'))
                        <div class="mb-6">
                            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-primary">Selamat datang</p>
                            <h2 class="mt-2 text-2xl font-semibold tracking-tight text-ink sm:text-3xl">Masuk ke akun Anda</h2>
                            <p class="mt-2 text-sm leading-6 text-muted">Gunakan username dan password untuk melanjutkan.</p>
                        </div>
                    @elseif (request()->routeIs('password.request'))
                        <div class="mb-6">
                            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-primary">Pemulihan akun</p>
                            <h2 class="mt-2 text-2xl font-semibold tracking-tight text-ink sm:text-3xl">Lupa password?</h2>
                            <p class="mt-2 text-sm leading-6 text-muted">Ikuti langkah berikut untuk mendapatkan akses kembali.</p>
                        </div>
                    @elseif (request()->routeIs('password.reset'))
                        <div class="mb-6">
                            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-primary">Pemulihan akun</p>
                            <h2 class="mt-2 text-2xl font-semibold tracking-tight text-ink sm:text-3xl">Buat password baru</h2>
                            <p class="mt-2 text-sm leading-6 text-muted">Gunakan password baru untuk mengamankan akun Anda.</p>
                        </div>
                    @endif

                    <div class="rounded-2xl border border-line bg-white p-5 shadow-xl shadow-slate-900/5 sm:p-8 lg:rounded-none lg:border-0 lg:p-0 lg:shadow-none">
                        {{ $slot }}
                    </div>

                    <p class="mt-8 text-center text-xs text-muted lg:text-left">
                        © {{ date('Y') }} {{ config('app.name', 'Dispensasi') }}
                    </p>
                </div>
            </main>
        </div>

        @livewireScripts
        <script>
            (function () {
                const authShell = document.getElementById('guest-auth-shell');
                const loginSkeleton = document.getElementById('guest-login-skeleton');
                const loadingBar = document.getElementById('guest-loading-bar');

                const resetLoginTransition = () => {
                    if (loadingBar) loadingBar.classList.add('hidden');
                    if (loginSkeleton) loginSkeleton.classList.add('hidden');
                    if (authShell) authShell.classList.remove('hidden');
                };

                window.addEventListener('pageshow', resetLoginTransition);

                document.addEventListener('submit', (event) => {
                    const form = event.target;
                    if (!form || !authShell || !authShell.contains(form) || event.defaultPrevented) {
                        return;
                    }
                    window.setTimeout(() => {
                        if (event.defaultPrevented) {
                            return;
                        }
                        if (loadingBar) loadingBar.classList.remove('hidden');
                        if (authShell) authShell.classList.add('hidden');
                        if (loginSkeleton) loginSkeleton.classList.remove('hidden');
                    }, 0);
                });
            })();
        </script>
        <script>
            if ('caches' in window) {
                caches.delete('dispensasi-v1').catch(() => {});
            }
            if ('serviceWorker' in navigator) {
                navigator.serviceWorker.getRegistrations().then((registrations) => {
                    registrations.forEach((reg) => reg.update());
                }).catch(() => {});
            }
        </script>
    </body>
</html>
