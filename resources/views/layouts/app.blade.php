@php($currentPageTitle = $resolvedTitle ?? ($pageTitle ?? ($title ?? \App\View\Components\AppLayout::resolveDefaultTitle())))
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Dispensasi') }} - {{ $currentPageTitle }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/icon/icon.png') }}">
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#163A5F">

    @livewireStyles
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-background text-ink">
    <div id="app-shell"
         x-data="{ sidebarOpen: false, sidebarCollapsed: false, sidebarReady: false }"
         x-init="requestAnimationFrame(() => requestAnimationFrame(() => { sidebarReady = true }))"
         :data-sidebar-collapsed="sidebarCollapsed ? 'true' : 'false'"
         :data-sidebar-ready="sidebarReady ? 'true' : 'false'"
         @keydown.escape.window="sidebarOpen = false"
         @app:navigating.window="sidebarOpen = false"
         class="min-h-screen lg:flex">
        @if(auth()->user()->role === 'admin')
            <div
                x-show="sidebarOpen"
                x-transition:enter="transition ease-out duration-[260ms]"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="transition ease-in duration-[180ms]"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                class="fixed inset-0 z-50 bg-slate-950/30 backdrop-blur-sm lg:hidden"
                @click="sidebarOpen = false"
                x-cloak
            ></div>
        @endif

        @include('layouts.partials.sidebar')

        <div id="app-main-column" class="flex min-h-screen min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-20 border-b border-line bg-white/90 backdrop-blur">
                <div class="flex h-16 items-center justify-between gap-3 px-4 sm:px-6 lg:px-8">
                    <div class="flex min-w-0 items-center gap-3">
                        @if(auth()->user()->role === 'admin')
                            <button
                                type="button"
                                @click="sidebarReady = true; sidebarOpen = !sidebarOpen"
                                class="inline-flex h-10 w-10 items-center justify-center rounded-xl text-muted transition duration-200 hover:bg-blue-50 hover:text-primary active:scale-95 lg:hidden"
                                aria-label="Buka sidebar"
                                aria-controls="app-sidebar"
                                :aria-expanded="sidebarOpen.toString()"
                            >
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                    <path d="M4 6h16M4 12h16M4 18h16"/>
                                </svg>
                            </button>
                        @endif

                        <span id="app-header-title" class="truncate text-sm font-semibold tracking-tight text-ink transition-opacity duration-200 sm:text-base">
                            {{ $currentPageTitle }}
                        </span>
                    </div>

                    <div class="flex flex-shrink-0 items-center gap-2 sm:gap-4">
                        @include('components.navigation.notification-dropdown')

                        <div class="hidden items-center gap-2.5 sm:flex">
                            <div class="flex h-9 w-9 items-center justify-center rounded-full bg-blue-50 text-sm font-semibold text-primary">
                                {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                            </div>
                            <div class="max-w-40">
                                <div class="truncate text-sm font-medium leading-tight text-ink">{{ auth()->user()->name }}</div>
                                <div class="mt-0.5 text-xs text-muted">{{ auth()->user()->roleLabel() }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            @include('layouts.partials.flash-message')

            <main class="app-page-enter flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-8 {{ in_array(auth()->user()->role, ['guru', 'guru_piket', 'siswa'], true) ? 'pb-28 lg:pb-8' : '' }}">
                @include('layouts.partials.page-skeleton')
                <div id="page-content" data-realtime-refresh-root>
                    {{ $slot }}
                </div>
            </main>
        </div>

        @if(in_array(auth()->user()->role, ['guru', 'guru_piket', 'siswa'], true))
            @include('layouts.partials.mobile-bottom-nav')
        @endif
    </div>

    <div id="toast"
         role="status"
         aria-live="polite"
         class="pointer-events-none fixed bottom-24 right-4 z-50 flex max-w-sm items-start gap-3 rounded-2xl border border-primary/20 bg-primary/95 px-4 py-3 text-sm text-white shadow-xl shadow-primary/20 backdrop-blur-md opacity-0 translate-y-3 scale-95 transition-all duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] lg:bottom-5">
        <svg class="mt-0.5 h-4 w-4 flex-shrink-0 text-blue-200" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 00-4-5.7V5a2 2 0 10-4 0v.3A6 6 0 006 11v3.2a2 2 0 01-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
        </svg>
        <span id="toast-message" class="flex-1 leading-snug"></span>
    </div>

    @livewireScripts

    <script>
        (function () {
            const registerEchoListeners = () => {
                if (!window.Echo || !document.getElementById('notif-count') || window._notifListenerRegistered) {
                    return;
                }
                window._notifListenerRegistered = true;

                const markPageContentDirty = (event) => {
                    if (!(event.target instanceof Element) || !event.target.closest('#page-content')) {
                        return;
                    }
                    const form = event.target.closest('form');
                    if (form && (form.getAttribute('method') || 'GET').toUpperCase() === 'GET') {
                        return;
                    }
                    document.getElementById('page-content')?.setAttribute('data-realtime-dirty', 'true');
                };
                document.addEventListener('input', markPageContentDirty);
                document.addEventListener('change', markPageContentDirty);

                const showRealtimeToast = (prefix, e) => {
                    const toast = document.getElementById('toast');
                    const toastMessage = document.getElementById('toast-message');
                    if (toast && toastMessage) {
                        toastMessage.textContent = (prefix ? prefix + ' ' : '') + (e.title ? e.title + ': ' : '') + (e.message || '');
                        toast.classList.remove('opacity-0', 'translate-y-3', 'scale-95', 'pointer-events-none');
                        toast.classList.add('opacity-100', 'translate-y-0', 'scale-100');
                        clearTimeout(window._toastTimer);
                        window._toastTimer = setTimeout(() => {
                            toast.classList.remove('opacity-100', 'translate-y-0', 'scale-100');
                            toast.classList.add('opacity-0', 'translate-y-3', 'scale-95', 'pointer-events-none');
                        }, 5000);
                    }
                };

                const refreshRealtimeContainers = async () => {
                    const pageContent = document.getElementById('page-content');
                    if (pageContent?.dataset.realtimeDirty === 'true') {
                        return;
                    }

                    const markedTargets = Array.from(document.querySelectorAll('[data-realtime-refresh]'));
                    const targets = markedTargets.length
                        ? markedTargets
                        : pageContent
                            ? [pageContent]
                            : [];
                    if (!targets.length) {
                        return;
                    }

                    try {
                        const response = await fetch(window.location.href, {
                            cache: 'no-store',
                            headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        });
                        if (!response.ok) {
                            console.error('Gagal mengambil pembaruan real-time.', response.status);
                            return;
                        }
                        const html = await response.text();
                        const doc = new DOMParser().parseFromString(html, 'text/html');
                        if (document.getElementById('page-content')?.dataset.realtimeDirty === 'true') {
                            return;
                        }
                        targets.forEach((el) => {
                            const key = el.getAttribute('data-realtime-refresh');
                            const next = key
                                ? Array.from(doc.querySelectorAll('[data-realtime-refresh]'))
                                    .find((candidate) => candidate.getAttribute('data-realtime-refresh') === key)
                                : doc.getElementById('page-content');
                            if (next) {
                                el.innerHTML = next.innerHTML;
                            }
                        });
                        const curNotifCount = document.getElementById('notif-count');
                        const nextNotifCount = doc.getElementById('notif-count');
                        if (curNotifCount && nextNotifCount) {
                            curNotifCount.textContent = nextNotifCount.textContent;
                            curNotifCount.className = nextNotifCount.className;
                        }
                        const curNotifList = document.getElementById('notif-list');
                        const nextNotifList = doc.getElementById('notif-list');
                        if (curNotifList && nextNotifList) {
                            curNotifList.innerHTML = nextNotifList.innerHTML;
                        }
                    } catch (error) {
                        console.error('Gagal memperbarui data real-time.', error);
                    }
                };
                let refreshTimer = null;
                const scheduleRealtimeRefresh = () => {
                    clearTimeout(refreshTimer);
                    refreshTimer = setTimeout(refreshRealtimeContainers, 150);
                };

                window.Echo.private('user.{{ auth()->id() }}')
                    .listen('.notification.created', (e) => {
                        window._receivedNotificationIds = window._receivedNotificationIds || new Set();
                        if (window._receivedNotificationIds.has(e.id)) {
                            return;
                        }
                        window._receivedNotificationIds.add(e.id);

                        const count = document.getElementById('notif-count');
                        if (count) {
                            const next = (parseInt(count.textContent || '0') + 1);
                            count.textContent = next.toString();
                            count.classList.remove('hidden', 'app-badge-pop');
                            void count.offsetWidth;
                            count.classList.add('app-badge-pop');
                        }

                        const bellIcon = document.getElementById('notif-bell-icon');
                        if (bellIcon) {
                            bellIcon.classList.remove('app-bell-ring');
                            void bellIcon.offsetWidth;
                            bellIcon.classList.add('app-bell-ring');
                        }

                        const list = document.getElementById('notif-list');
                        if (list) {
                            const item = document.createElement('a');
                            item.href = e.url || window.location.href;
                            item.className = 'block px-4 py-3 hover:bg-background border-b border-line text-sm';
                            item.dataset.notificationId = e.id;
                            const title = document.createElement('div');
                            title.className = 'font-medium text-ink';
                            title.textContent = e.title || '';
                            const message = document.createElement('div');
                            message.className = 'text-xs text-muted mt-0.5';
                            message.textContent = e.message || '';
                            const time = document.createElement('div');
                            time.className = 'text-[11px] text-muted mt-1';
                            time.textContent = 'Baru saja';
                            item.append(title, message, time);
                            list.querySelector('.notification-empty-state')?.remove();
                            list.prepend(item);
                        }

                        showRealtimeToast('', e);
                        scheduleRealtimeRefresh();
                    })
                    .listen('.dispensation.updated', () => {
                        scheduleRealtimeRefresh();
                    })
                    .listen('.teacher-assignment.updated', () => {
                        scheduleRealtimeRefresh();
                    });

                @if(auth()->user()->role === 'admin')
                window.Echo.private('admin')
                    .listen('.dispensation.updated', () => {
                        scheduleRealtimeRefresh();
                    })
                    .listen('.teacher-assignment.updated', () => {
                        scheduleRealtimeRefresh();
                    });
                @endif

                @if(auth()->user()->role === 'guru_piket')
                window.Echo.private('guru-piket')
                    .listen('.dispensation.updated', () => {
                        scheduleRealtimeRefresh();
                    })
                    .listen('.teacher-assignment.updated', () => {
                        scheduleRealtimeRefresh();
                    });
                @endif
            };

            registerEchoListeners();
            window.addEventListener('echo:ready', registerEchoListeners, { once: true });
            document.addEventListener('DOMContentLoaded', registerEchoListeners, { once: true });
        })();
    </script>
    @stack('scripts')
    <script>
        (function () {
            const bar = document.getElementById('page-loading-bar');
            const skeleton = document.getElementById('page-skeleton');
            const content = document.getElementById('page-content');
            const headerTitle = document.getElementById('app-header-title');
            const variants = skeleton ? skeleton.querySelectorAll('[data-skeleton-variant]') : [];
            const rolePrefix = @js(match (auth()->user()->role) {
                'admin' => '/admin',
                'guru_piket' => '/piket',
                'guru' => '/guru',
                default => '/siswa',
            });
            let pendingSkeletonTimer = null;
            let loginSkeletonTimer = null;
            let activeNavController = null;

            const resolveSkeletonVariant = (pathname) => {
                if (/\/admin\/dashboard\/?$/.test(pathname)) return 'dashboard-admin';
                if (/\/piket\/dashboard\/?$/.test(pathname)) return 'dashboard-piket';
                if (/\/dashboard\/?$/.test(pathname)) return 'dashboard';
                if (pathname.includes('/reports')) return 'reports';
                if (/\/profile\/?$/.test(pathname)) return 'profile';
                if (/\/notifications\/?$/.test(pathname)) return 'notifications';
                if (/\/create\/?$/.test(pathname)) return 'form';
                if (/\/siswa\/dispensations\/\d+\/?$/.test(pathname)) return 'detail-siswa';
                if (/\/(dispensations|permits|teacher-permits|activities|documents)\/\d+\/?$/.test(pathname)) return 'detail';
                if (/\/admin\/school-signatories\/?$/.test(pathname)) return 'signatories';
                if (/\/admin\/(students|teachers|classes)\/?$/.test(pathname)) return 'master-import';
                if (/\/(admin\/dispensations|piket\/permits|guru\/dispensations|siswa\/dispensations)\/?$/.test(pathname)) return 'letters-table';
                return 'table';
            };

            const showSkeleton = (targetPath = window.location.pathname) => {
                if (loginSkeletonTimer) {
                    window.clearTimeout(loginSkeletonTimer);
                    loginSkeletonTimer = null;
                }
                const candidate = resolveSkeletonVariant(targetPath);
                const hasMatch = skeleton && skeleton.querySelector(`[data-skeleton-variant="${candidate}"]`);
                const chosen = hasMatch ? candidate : 'table';
                variants.forEach((el) => {
                    el.classList.toggle('hidden', el.getAttribute('data-skeleton-variant') !== chosen);
                });
                if (bar) bar.classList.remove('hidden');
                if (content) {
                    content.classList.remove('app-page-leaving');
                    content.classList.add('hidden');
                }
                if (skeleton) skeleton.classList.remove('hidden');
            };

            const scheduleSkeleton = (targetPath) => {
                if (pendingSkeletonTimer) {
                    window.clearTimeout(pendingSkeletonTimer);
                }
                if (bar) bar.classList.remove('hidden');
                pendingSkeletonTimer = window.setTimeout(() => {
                    pendingSkeletonTimer = null;
                    showSkeleton(targetPath);
                }, 25);
            };

            const hideSkeleton = () => {
                if (pendingSkeletonTimer) {
                    window.clearTimeout(pendingSkeletonTimer);
                    pendingSkeletonTimer = null;
                }
                if (bar) bar.classList.add('hidden');
                if (skeleton) skeleton.classList.add('hidden');
                if (content) {
                    content.classList.remove('app-page-leaving', 'hidden');
                }
            };

            const animateCounters = () => {
                if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                    return;
                }
                document.querySelectorAll('[data-count-target]').forEach((el) => {
                    const target = parseInt(el.getAttribute('data-count-target') || '0', 10);
                    if (!Number.isFinite(target) || target <= 0 || el.dataset.counted === 'true') {
                        return;
                    }
                    el.dataset.counted = 'true';
                    const duration = 450;
                    const start = performance.now();
                    const step = (now) => {
                        const progress = Math.min(1, (now - start) / duration);
                        const eased = 1 - Math.pow(1 - progress, 3);
                        el.textContent = Math.round(target * eased).toString();
                        if (progress < 1) {
                            requestAnimationFrame(step);
                        } else {
                            el.textContent = target.toString();
                        }
                    };
                    requestAnimationFrame(step);
                });
            };

            const supportsSmoothUrl = (url) => {
                if (url.origin !== window.location.origin) return false;
                if (url.pathname.includes('/export') || url.pathname.includes('/print') || url.pathname.includes('/templates/')) return false;
                if (url.pathname === '/logout' || url.pathname.endsWith('/profile') || window.location.pathname.endsWith('/profile')) return false;
                return url.pathname.startsWith(rolePrefix + '/') || url.pathname === rolePrefix;
            };

            const syncBottomNavActive = (nextDoc) => {
                const currentLinks = document.querySelectorAll('[data-bottom-nav] a[href]');
                const nextLinks = nextDoc.querySelectorAll('[data-bottom-nav] a[href]');
                if (!currentLinks.length || currentLinks.length !== nextLinks.length) return;
                currentLinks.forEach((el, idx) => {
                    const nextEl = nextLinks[idx];
                    el.className = nextEl.className;
                    el.setAttribute('aria-current', nextEl.getAttribute('aria-current') || 'false');
                    const curIcon = el.querySelector('span');
                    const nextIcon = nextEl.querySelector('span');
                    if (curIcon && nextIcon) curIcon.className = nextIcon.className;
                });
            };

            const smoothNavigate = async (targetHref, pushHistory = true) => {
                const targetUrl = new URL(targetHref, window.location.origin);
                if (activeNavController) {
                    activeNavController.abort();
                }
                activeNavController = new AbortController();
                const signal = activeNavController.signal;

                window.dispatchEvent(new CustomEvent('app:navigating'));
                if (bar) bar.classList.remove('hidden');

                const leaveTimer = new Promise((resolve) => {
                    if (content && !content.classList.contains('hidden')) {
                        content.classList.add('app-page-leaving');
                        window.setTimeout(resolve, 150);
                    } else {
                        resolve();
                    }
                });

                const fetchPromise = fetch(targetUrl.href, {
                    method: 'GET',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-Smooth-Navigation': '1',
                        'Accept': 'text/html',
                    },
                    credentials: 'same-origin',
                    signal,
                });

                try {
                    await leaveTimer;
                    if (signal.aborted) return;

                    showSkeleton(targetUrl.pathname);

                    const minSkeletonDelay = new Promise((resolve) => window.setTimeout(resolve, 240));
                    const [response] = await Promise.all([fetchPromise, minSkeletonDelay]);
                    if (signal.aborted) return;

                    const finalUrl = new URL(response.url || targetUrl.href, window.location.origin);
                    if (!response.ok || finalUrl.pathname === '/login' || finalUrl.pathname === '/two-factor-challenge' || !supportsSmoothUrl(finalUrl)) {
                        window.location.assign(finalUrl.href);
                        return;
                    }

                    const html = await response.text();
                    if (signal.aborted) return;

                    const nextDoc = new DOMParser().parseFromString(html, 'text/html');
                    const nextContent = nextDoc.getElementById('page-content');
                    if (!nextContent || !content) {
                        window.location.assign(finalUrl.href);
                        return;
                    }

                    document.title = nextDoc.title || document.title;

                    const nextHeaderTitle = nextDoc.getElementById('app-header-title');
                    if (headerTitle && nextHeaderTitle) {
                        headerTitle.textContent = nextHeaderTitle.textContent.trim();
                    }

                    const curNav = document.querySelector('#app-sidebar nav');
                    const nextNav = nextDoc.querySelector('#app-sidebar nav');
                    if (curNav && nextNav) {
                        const prevScroll = curNav.scrollTop;
                        curNav.innerHTML = nextNav.innerHTML;
                        curNav.scrollTop = prevScroll;
                    }

                    syncBottomNavActive(nextDoc);

                    const curFlash = document.getElementById('app-flash-container');
                    const nextFlash = nextDoc.getElementById('app-flash-container');
                    if (curFlash && nextFlash) {
                        curFlash.innerHTML = nextFlash.innerHTML;
                    }

                    const curCount = document.getElementById('notif-count');
                    const nextCount = nextDoc.getElementById('notif-count');
                    if (curCount && nextCount) {
                        curCount.textContent = nextCount.textContent;
                        curCount.className = nextCount.className;
                    }

                    const curList = document.getElementById('notif-list');
                    const nextList = nextDoc.getElementById('notif-list');
                    if (curList && nextList) {
                        curList.innerHTML = nextList.innerHTML;
                    }

                    content.innerHTML = nextContent.innerHTML;
                    content.removeAttribute('data-realtime-dirty');
                    hideSkeleton();

                    if (pushHistory && finalUrl.href !== window.location.href) {
                        window.history.pushState({ smoothUrl: finalUrl.href }, '', finalUrl.href);
                    }

                    window.scrollTo({ top: 0, behavior: 'instant' });
                    animateCounters();
                } catch (err) {
                    if (err && err.name === 'AbortError') {
                        return;
                    }
                    window.location.assign(targetUrl.href);
                }
            };

            if (window.history && typeof window.history.replaceState === 'function') {
                window.history.replaceState({ smoothUrl: window.location.href }, '', window.location.href);
            }

            const justLoggedIn = @js((bool) session('just_logged_in'));
            if (justLoggedIn) {
                showSkeleton(window.location.pathname);
                loginSkeletonTimer = window.setTimeout(hideSkeleton, 360);
            }

            window.addEventListener('pageshow', (event) => {
                if (event.persisted || !justLoggedIn) {
                    hideSkeleton();
                }
                document.querySelectorAll('[data-submitting="true"]').forEach((btn) => {
                    delete btn.dataset.submitting;
                    btn.classList.remove('opacity-75', 'pointer-events-none');
                });
            });

            window.addEventListener('pagehide', () => {
                if (pendingSkeletonTimer) {
                    window.clearTimeout(pendingSkeletonTimer);
                    pendingSkeletonTimer = null;
                }
            });

            window.addEventListener('popstate', () => {
                if (window.location.pathname.endsWith('/profile')) {
                    window.location.reload();
                    return;
                }
                smoothNavigate(window.location.href, false);
            });

            document.addEventListener('click', (event) => {
                if (event.defaultPrevented || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                    return;
                }
                if (typeof event.button === 'number' && event.button !== 0) {
                    return;
                }
                const link = event.target.closest('a[href]');
                if (!link) return;
                if (link.target === '_blank' || link.hasAttribute('download')) return;

                const href = link.getAttribute('href');
                if (!href || href.startsWith('#') || href.startsWith('javascript:')) return;

                try {
                    const url = new URL(link.href, window.location.origin);
                    if (url.origin !== window.location.origin) return;
                    if (url.pathname.includes('/export') || url.pathname.includes('/print') || url.pathname.includes('/templates/')) return;
                    if (url.href === window.location.href) return;

                    if (supportsSmoothUrl(url)) {
                        event.preventDefault();
                        smoothNavigate(url.href, true);
                        return;
                    }

                    window.dispatchEvent(new CustomEvent('app:navigating'));
                    window.setTimeout(() => {
                        if (!event.defaultPrevented) {
                            scheduleSkeleton(url.pathname);
                        }
                    }, 0);
                } catch (_) {}
            });

            document.addEventListener('submit', (event) => {
                const form = event.target;
                if (!form || event.defaultPrevented) return;
                if ((form.getAttribute('method') || 'GET').toUpperCase() === 'GET') {
                    try {
                        const actionUrl = new URL(form.action || window.location.href, window.location.origin);
                        const formData = new FormData(form);
                        const params = new URLSearchParams();
                        for (const [k, v] of formData.entries()) {
                            if (typeof v === 'string') params.append(k, v);
                        }
                        actionUrl.search = params.toString();
                        if (supportsSmoothUrl(actionUrl)) {
                            event.preventDefault();
                            smoothNavigate(actionUrl.href, true);
                            return;
                        }
                        window.setTimeout(() => {
                            if (!event.defaultPrevented) {
                                scheduleSkeleton(actionUrl.pathname);
                            }
                        }, 0);
                    } catch (_) {
                        window.setTimeout(() => {
                            if (!event.defaultPrevented) {
                                scheduleSkeleton();
                            }
                        }, 0);
                    }
                } else {
                    if (bar) {
                        bar.classList.remove('hidden');
                    }
                    const submitter = event.submitter || form.querySelector('button[type="submit"]');
                    if (submitter && !submitter.disabled && !submitter.dataset.submitting) {
                        window.setTimeout(() => {
                            if (event.defaultPrevented) {
                                return;
                            }
                            submitter.dataset.submitting = 'true';
                            submitter.classList.add('opacity-75', 'pointer-events-none');
                        }, 0);
                    }
                }
            });

            window.closeAppModal = (modalEl) => {
                if (!modalEl || modalEl.classList.contains('hidden')) {
                    return;
                }
                modalEl.classList.add('app-modal-closing');
                window.setTimeout(() => {
                    modalEl.classList.add('hidden');
                    modalEl.classList.remove('app-modal-closing');
                }, 190);
            };

            document.addEventListener('keydown', (event) => {
                if (event.key !== 'Escape') {
                    return;
                }
                document.querySelectorAll('.app-modal-backdrop:not(.hidden)').forEach((modalEl) => {
                    if (!modalEl.hasAttribute('static')) {
                        window.closeAppModal(modalEl);
                    }
                });
            });

            animateCounters();
        })();
    </script>
    <script>
        if ('caches' in window) {
            caches.delete('dispensasi-v1').catch(() => {});
            caches.delete('dispensasi-v2').catch(() => {});
        }
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.getRegistrations().then((registrations) => {
                registrations.forEach((reg) => reg.update());
            }).catch(() => {});
        }
    </script>
</body>
</html>
