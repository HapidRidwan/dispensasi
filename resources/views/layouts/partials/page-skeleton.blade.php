<div id="page-loading-bar" class="pointer-events-none fixed inset-x-0 top-0 z-[80] hidden h-0.5 overflow-hidden bg-blue-100">
    <div class="nav-progress-bar h-full w-1/2 rounded-full bg-gradient-to-r from-blue-400 via-primary to-blue-400"></div>
</div>

<div id="page-skeleton" class="hidden" aria-hidden="true">
    {{-- 1. Dashboard Tata Usaha (/admin/dashboard) --}}
    <div data-skeleton-variant="dashboard-admin" class="hidden mx-auto max-w-6xl space-y-6 lg:space-y-8">
        <div class="space-y-2.5">
            <x-ui.skeleton class="h-3 w-36 rounded-full" />
            <x-ui.skeleton class="h-8 w-64 max-w-full rounded-xl" />
            <x-ui.skeleton class="h-3.5 w-80 max-w-full rounded-lg" />
        </div>

        <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
            @for($i = 0; $i < 4; $i++)
                <div class="rounded-2xl border border-line bg-white p-5 shadow-sm space-y-3">
                    <x-ui.skeleton class="h-3.5 w-28 rounded-md" />
                    <x-ui.skeleton class="h-8 w-16 rounded-lg" />
                </div>
            @endfor
        </div>

        <section class="overflow-hidden rounded-2xl border border-line bg-white shadow-sm">
            <div class="border-b border-line px-5 py-4 sm:px-6 space-y-2">
                <x-ui.skeleton class="h-4 w-44 rounded-lg" />
                <x-ui.skeleton class="h-3 w-56 max-w-full rounded-md" />
            </div>
            <div class="space-y-5 p-5 sm:p-6">
                <div class="flex flex-wrap items-end gap-3">
                    @for($f = 0; $f < 2; $f++)
                        <div class="space-y-1.5">
                            <x-ui.skeleton class="h-3 w-20 rounded-md" />
                            <div class="rounded-lg border border-line p-1.5">
                                <x-ui.skeleton class="h-6 w-32 rounded-md" />
                            </div>
                        </div>
                    @endfor
                    <x-ui.skeleton class="h-10 w-24 rounded-lg" />
                    <x-ui.skeleton class="h-10 w-28 rounded-lg border border-line" />
                    <x-ui.skeleton class="h-10 w-28 rounded-lg" />
                </div>
                <div class="space-y-2.5">
                    @for($b = 0; $b < 6; $b++)
                        <div class="grid grid-cols-[4rem_minmax(0,1fr)_2.5rem] items-center gap-3">
                            <x-ui.skeleton class="h-3 w-12 rounded-md justify-self-end" />
                            <x-ui.skeleton class="h-3 w-full rounded-full" />
                            <x-ui.skeleton class="h-3 w-8 rounded-md justify-self-end" />
                        </div>
                    @endfor
                </div>
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-line bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-4 sm:px-6">
                <div class="space-y-2">
                    <x-ui.skeleton class="h-4 w-40 rounded-lg" />
                    <x-ui.skeleton class="h-3 w-52 max-w-full rounded-md" />
                </div>
                <x-ui.skeleton class="h-4 w-36 rounded-md" />
            </div>
            <div class="divide-y divide-line md:hidden">
                @for($m = 0; $m < 4; $m++)
                    <div class="p-4 space-y-2.5">
                        <div class="flex items-center justify-between gap-3">
                            <x-ui.skeleton class="h-4 w-40 rounded-md" />
                            <x-ui.skeleton class="h-6 w-20 rounded-full" />
                        </div>
                        <x-ui.skeleton class="h-3 w-52 max-w-full rounded-md" />
                        <x-ui.skeleton class="h-3 w-28 rounded-md" />
                    </div>
                @endfor
            </div>
            <div class="hidden md:block">
                <div class="border-b border-line bg-slate-50/70 px-5 py-3.5 grid grid-cols-7 gap-4">
                    @for($h = 0; $h < 7; $h++)
                        <x-ui.skeleton class="h-3 w-16 rounded-md" />
                    @endfor
                </div>
                <div class="divide-y divide-line/80">
                    @for($row = 0; $row < 5; $row++)
                        <div class="px-5 py-4 grid grid-cols-7 gap-4 items-center">
                            <x-ui.skeleton class="h-4 w-20 rounded-md" />
                            <x-ui.skeleton class="h-4 w-32 rounded-md" />
                            <x-ui.skeleton class="h-4 w-20 rounded-md" />
                            <x-ui.skeleton class="h-4 w-28 rounded-md" />
                            <x-ui.skeleton class="h-4 w-24 rounded-md" />
                            <x-ui.skeleton class="h-6 w-20 rounded-full" />
                            <x-ui.skeleton class="h-4 w-12 rounded-md justify-self-end" />
                        </div>
                    @endfor
                </div>
            </div>
            <div class="border-t border-line px-5 py-3 flex items-center justify-between">
                <x-ui.skeleton class="h-3.5 w-36 rounded-md" />
                <x-ui.skeleton class="h-8 w-44 rounded-lg" />
            </div>
        </section>
    </div>

    {{-- 2. Dashboard Guru Piket (/piket/dashboard) --}}
    <div data-skeleton-variant="dashboard-piket" class="hidden mx-auto max-w-6xl space-y-6 lg:space-y-8">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="space-y-2.5">
                <x-ui.skeleton class="h-3 w-32 rounded-full" />
                <x-ui.skeleton class="h-8 w-56 max-w-full rounded-xl" />
                <x-ui.skeleton class="h-3.5 w-80 max-w-full rounded-lg" />
            </div>
            <div class="flex flex-wrap gap-2">
                <x-ui.skeleton class="h-10 w-40 rounded-lg border border-line" />
                <x-ui.skeleton class="h-10 w-40 rounded-lg" />
            </div>
        </div>

        <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
            @for($i = 0; $i < 4; $i++)
                <div class="rounded-2xl border border-line bg-white p-5 shadow-sm space-y-3">
                    <x-ui.skeleton class="h-3.5 w-28 rounded-md" />
                    <x-ui.skeleton class="h-8 w-14 rounded-lg" />
                </div>
            @endfor
        </div>

        <section class="rounded-2xl border border-line bg-white p-5 shadow-sm sm:p-6 space-y-3">
            <x-ui.skeleton class="h-4 w-56 rounded-lg" />
            <x-ui.skeleton class="h-3 w-72 max-w-full rounded-md" />
            <div class="flex flex-wrap gap-2 pt-1">
                <x-ui.skeleton class="h-7 w-52 rounded-full border border-blue-200/80" />
                <x-ui.skeleton class="h-7 w-48 rounded-full border border-blue-200/80" />
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-line bg-white shadow-sm">
            <div class="flex items-center justify-between gap-3 border-b border-line px-5 py-4 sm:px-6">
                <div class="space-y-2">
                    <x-ui.skeleton class="h-4 w-52 rounded-lg" />
                    <x-ui.skeleton class="h-3 w-64 max-w-full rounded-md" />
                </div>
                <x-ui.skeleton class="h-4 w-16 rounded-md" />
            </div>
            <div class="divide-y divide-line/80 md:hidden">
                @for($m = 0; $m < 4; $m++)
                    <div class="p-4 space-y-2.5">
                        <div class="flex items-center justify-between gap-3">
                            <x-ui.skeleton class="h-4 w-36 rounded-md" />
                            <x-ui.skeleton class="h-6 w-20 rounded-full" />
                        </div>
                        <x-ui.skeleton class="h-3 w-48 max-w-full rounded-md" />
                        <x-ui.skeleton class="h-3 w-24 rounded-md" />
                    </div>
                @endfor
            </div>
            <div class="hidden md:block">
                <div class="border-b border-line bg-slate-50/70 px-5 py-3.5 grid grid-cols-6 gap-4">
                    @for($h = 0; $h < 6; $h++)
                        <x-ui.skeleton class="h-3 w-20 rounded-md" />
                    @endfor
                </div>
                <div class="divide-y divide-line/80">
                    @for($row = 0; $row < 5; $row++)
                        <div class="px-5 py-3.5 grid grid-cols-6 gap-4 items-center">
                            <div class="space-y-1.5">
                                <x-ui.skeleton class="h-4 w-32 rounded-md" />
                                <x-ui.skeleton class="h-3 w-16 rounded-md" />
                            </div>
                            <x-ui.skeleton class="h-4 w-36 rounded-md" />
                            <x-ui.skeleton class="h-4 w-16 rounded-md" />
                            <x-ui.skeleton class="h-4 w-24 rounded-md" />
                            <x-ui.skeleton class="h-6 w-20 rounded-full" />
                            <x-ui.skeleton class="h-4 w-20 rounded-md justify-self-end" />
                        </div>
                    @endfor
                </div>
            </div>
        </section>
    </div>

    {{-- 3. Dashboard Guru & Siswa (/guru/dashboard, /siswa/dashboard) --}}
    <div data-skeleton-variant="dashboard" class="hidden mx-auto max-w-6xl space-y-6 lg:space-y-8">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="space-y-2.5">
                <x-ui.skeleton class="h-3 w-28 rounded-full" />
                <x-ui.skeleton class="h-8 w-56 max-w-full rounded-xl" />
                <x-ui.skeleton class="h-3.5 w-72 max-w-full rounded-lg" />
            </div>
            <div class="hidden sm:flex flex-wrap gap-2">
                <x-ui.skeleton class="h-10 w-36 rounded-lg border border-line" />
                <x-ui.skeleton class="h-10 w-44 rounded-lg" />
            </div>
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
            <div class="border-b border-line px-5 py-4 sm:px-6 flex items-center justify-between gap-3">
                <div class="space-y-2">
                    <x-ui.skeleton class="h-4 w-44 rounded-lg" />
                    <x-ui.skeleton class="h-3 w-56 max-w-full rounded-md" />
                </div>
                <x-ui.skeleton class="h-4 w-24 rounded-md" />
            </div>
            <div class="divide-y divide-line/80 md:hidden">
                @for($m = 0; $m < 4; $m++)
                    <div class="px-5 py-4 space-y-2.5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="space-y-1.5 flex-1">
                                <x-ui.skeleton class="h-4 w-44 max-w-full rounded-md" />
                                <x-ui.skeleton class="h-3 w-36 rounded-md" />
                            </div>
                            <x-ui.skeleton class="h-4 w-4 rounded-full flex-shrink-0" />
                        </div>
                        <x-ui.skeleton class="h-6 w-24 rounded-full" />
                    </div>
                @endfor
            </div>
            <div class="hidden md:block">
                <div class="border-b border-line bg-slate-50/70 px-6 py-3.5 grid grid-cols-5 gap-4">
                    @for($h = 0; $h < 5; $h++)
                        <x-ui.skeleton class="h-3 w-20 rounded-md" />
                    @endfor
                </div>
                <div class="divide-y divide-line/80">
                    @for($row = 0; $row < 5; $row++)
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
    </div>

    {{-- 4. Master Data + Import Excel (/admin/students, /admin/teachers, /admin/classes) --}}
    <div data-skeleton-variant="master-import" class="hidden max-w-6xl mx-auto space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="space-y-2">
                <x-ui.skeleton class="h-6 w-36 rounded-lg" />
                <x-ui.skeleton class="h-3.5 w-80 max-w-full rounded-md" />
            </div>
            <div class="flex flex-wrap gap-2">
                <x-ui.skeleton class="h-10 w-28 rounded-lg border border-line" />
                <x-ui.skeleton class="h-10 w-32 rounded-lg" />
            </div>
        </div>

        <div class="rounded-xl border border-line bg-white p-2.5 flex items-center gap-3">
            <x-ui.skeleton class="h-6 w-full rounded-lg" />
            <x-ui.skeleton class="h-8 w-20 rounded-lg flex-shrink-0" />
        </div>

        <div class="rounded-xl border border-line bg-white p-5 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="space-y-1.5">
                    <x-ui.skeleton class="h-4 w-40 rounded-md" />
                    <x-ui.skeleton class="h-3 w-72 max-w-full rounded-md" />
                </div>
                <x-ui.skeleton class="h-8 w-32 rounded-lg border border-line" />
            </div>
            <div class="flex flex-wrap items-center gap-3 pt-1">
                <div class="flex-1 min-w-[200px] rounded-lg border border-line p-2">
                    <x-ui.skeleton class="h-5 w-48 rounded-md" />
                </div>
                <x-ui.skeleton class="h-9 w-28 rounded-lg" />
            </div>
        </div>

        <div class="rounded-xl border border-line bg-white overflow-hidden">
            <div class="divide-y divide-line md:hidden">
                @for($m = 0; $m < 5; $m++)
                    <div class="p-4 space-y-2.5">
                        <div class="flex items-center justify-between gap-3">
                            <x-ui.skeleton class="h-4 w-40 rounded-md" />
                            <x-ui.skeleton class="h-5 w-16 rounded-full" />
                        </div>
                        <x-ui.skeleton class="h-3 w-48 max-w-full rounded-md" />
                        <div class="flex items-center justify-between pt-1">
                            <x-ui.skeleton class="h-3 w-24 rounded-md" />
                            <div class="flex gap-3">
                                <x-ui.skeleton class="h-3.5 w-10 rounded-md" />
                                <x-ui.skeleton class="h-3.5 w-14 rounded-md" />
                            </div>
                        </div>
                    </div>
                @endfor
            </div>
            <div class="hidden md:block">
                <div class="border-b border-line bg-slate-50/70 px-5 py-3 grid grid-cols-6 gap-4">
                    @for($h = 0; $h < 6; $h++)
                        <x-ui.skeleton class="h-3 w-16 rounded-md" />
                    @endfor
                </div>
                <div class="divide-y divide-line">
                    @for($row = 0; $row < 6; $row++)
                        <div class="px-5 py-3.5 grid grid-cols-6 gap-4 items-center">
                            <x-ui.skeleton class="h-4 w-24 rounded-md" />
                            <x-ui.skeleton class="h-4 w-36 rounded-md" />
                            <x-ui.skeleton class="h-4 w-24 rounded-md" />
                            <x-ui.skeleton class="h-4 w-20 rounded-md" />
                            <x-ui.skeleton class="h-5 w-16 rounded-full" />
                            <x-ui.skeleton class="h-4 w-28 rounded-md justify-self-end" />
                        </div>
                    @endfor
                </div>
            </div>
            <div class="border-t border-line px-5 py-3 flex justify-between items-center">
                <x-ui.skeleton class="h-3.5 w-36 rounded-md" />
                <x-ui.skeleton class="h-8 w-44 rounded-lg" />
            </div>
        </div>
    </div>

    {{-- 5. Filtered Letters List (/admin/dispensations, /piket/permits, /guru/dispensations, /siswa/dispensations) --}}
    <div data-skeleton-variant="letters-table" class="hidden max-w-6xl mx-auto space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="space-y-2">
                <x-ui.skeleton class="h-6 w-52 rounded-lg" />
                <x-ui.skeleton class="h-3.5 w-80 max-w-full rounded-md" />
            </div>
            <div class="flex flex-wrap gap-2">
                <x-ui.skeleton class="h-10 w-32 rounded-lg border border-line" />
                <x-ui.skeleton class="h-10 w-36 rounded-lg" />
            </div>
        </div>

        <div class="flex flex-wrap gap-2">
            @for($p = 0; $p < 4; $p++)
                <x-ui.skeleton class="h-8 w-28 rounded-full border border-line" />
            @endfor
        </div>

        <div class="rounded-xl border border-line bg-white p-2.5 flex items-center gap-3">
            <x-ui.skeleton class="h-6 w-full rounded-lg" />
            <x-ui.skeleton class="h-8 w-20 rounded-lg flex-shrink-0" />
        </div>

        <div class="rounded-xl border border-line bg-white overflow-hidden">
            <div class="divide-y divide-line md:hidden">
                @for($m = 0; $m < 5; $m++)
                    <div class="p-4 space-y-2.5">
                        <div class="flex items-center justify-between gap-3">
                            <x-ui.skeleton class="h-4 w-44 rounded-md" />
                            <x-ui.skeleton class="h-6 w-20 rounded-full" />
                        </div>
                        <x-ui.skeleton class="h-3 w-52 max-w-full rounded-md" />
                        <div class="flex justify-between pt-1">
                            <x-ui.skeleton class="h-3 w-24 rounded-md" />
                            <x-ui.skeleton class="h-3.5 w-20 rounded-md" />
                        </div>
                    </div>
                @endfor
            </div>
            <div class="hidden md:block">
                <div class="border-b border-line bg-slate-50/70 px-5 py-3 grid grid-cols-6 gap-4">
                    @for($h = 0; $h < 6; $h++)
                        <x-ui.skeleton class="h-3 w-20 rounded-md" />
                    @endfor
                </div>
                <div class="divide-y divide-line">
                    @for($row = 0; $row < 6; $row++)
                        <div class="px-5 py-3.5 grid grid-cols-6 gap-4 items-center">
                            <x-ui.skeleton class="h-4 w-32 rounded-md" />
                            <x-ui.skeleton class="h-4 w-28 rounded-md" />
                            <x-ui.skeleton class="h-4 w-32 rounded-md" />
                            <x-ui.skeleton class="h-4 w-24 rounded-md" />
                            <x-ui.skeleton class="h-6 w-20 rounded-full" />
                            <x-ui.skeleton class="h-4 w-20 rounded-md justify-self-end" />
                        </div>
                    @endfor
                </div>
            </div>
            <div class="border-t border-line px-5 py-3 flex justify-between items-center">
                <x-ui.skeleton class="h-3.5 w-36 rounded-md" />
                <x-ui.skeleton class="h-8 w-44 rounded-lg" />
            </div>
        </div>
    </div>

    {{-- 6. Inline Form + Table (/admin/school-signatories) --}}
    <div data-skeleton-variant="signatories" class="hidden max-w-5xl mx-auto space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="space-y-2">
                <x-ui.skeleton class="h-6 w-48 rounded-lg" />
                <x-ui.skeleton class="h-3.5 w-80 max-w-full rounded-md" />
            </div>
            <x-ui.skeleton class="h-4 w-32 rounded-md" />
        </div>

        <div class="rounded-xl border border-line bg-white p-5 space-y-4">
            <x-ui.skeleton class="h-4 w-32 rounded-md" />
            <div class="grid sm:grid-cols-2 gap-4">
                @for($i = 0; $i < 2; $i++)
                    <div class="space-y-1.5">
                        <x-ui.skeleton class="h-3.5 w-20 rounded-md" />
                        <div class="rounded-lg border border-line p-1.5">
                            <x-ui.skeleton class="h-7 w-full rounded-md" />
                        </div>
                    </div>
                @endfor
            </div>
            <x-ui.skeleton class="h-10 w-44 rounded-lg" />
        </div>

        <div class="rounded-xl border border-line bg-white overflow-hidden">
            <div class="divide-y divide-line md:hidden">
                @for($m = 0; $m < 4; $m++)
                    <div class="p-4 flex items-center justify-between gap-3">
                        <div class="space-y-1.5">
                            <x-ui.skeleton class="h-4 w-36 rounded-md" />
                            <x-ui.skeleton class="h-3 w-28 rounded-md" />
                        </div>
                        <x-ui.skeleton class="h-4 w-20 rounded-md" />
                    </div>
                @endfor
            </div>
            <div class="hidden md:block">
                <div class="border-b border-line bg-slate-50/70 px-5 py-3 grid grid-cols-4 gap-4">
                    @for($h = 0; $h < 4; $h++)
                        <x-ui.skeleton class="h-3 w-20 rounded-md" />
                    @endfor
                </div>
                <div class="divide-y divide-line">
                    @for($row = 0; $row < 5; $row++)
                        <div class="px-5 py-3.5 grid grid-cols-4 gap-4 items-center">
                            <x-ui.skeleton class="h-4 w-32 rounded-md" />
                            <x-ui.skeleton class="h-4 w-36 rounded-md" />
                            <x-ui.skeleton class="h-4 w-16 rounded-md" />
                            <x-ui.skeleton class="h-4 w-24 rounded-md justify-self-end" />
                        </div>
                    @endfor
                </div>
            </div>
            <div class="border-t border-line px-5 py-3 flex justify-between items-center">
                <x-ui.skeleton class="h-3.5 w-32 rounded-md" />
                <x-ui.skeleton class="h-8 w-36 rounded-lg" />
            </div>
        </div>
    </div>

    {{-- 7. Standard Table Pages (/admin/staff, teacher-assignments, dispensation-types, documents, guru/activities, teacher-permits) --}}
    <div data-skeleton-variant="table" class="hidden max-w-6xl mx-auto space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="space-y-2">
                <x-ui.skeleton class="h-6 w-48 rounded-lg" />
                <x-ui.skeleton class="h-3.5 w-72 max-w-full rounded-md" />
            </div>
            <x-ui.skeleton class="h-10 w-36 rounded-lg" />
        </div>

        <div class="rounded-xl border border-line bg-white p-2.5 flex items-center gap-3">
            <x-ui.skeleton class="h-6 w-full rounded-lg" />
            <x-ui.skeleton class="h-8 w-20 rounded-lg flex-shrink-0" />
        </div>

        <div class="rounded-xl border border-line bg-white overflow-hidden">
            <div class="divide-y divide-line md:hidden">
                @for($m = 0; $m < 5; $m++)
                    <div class="p-4 space-y-2.5">
                        <div class="flex items-center justify-between gap-3">
                            <x-ui.skeleton class="h-4 w-40 rounded-md" />
                            <x-ui.skeleton class="h-6 w-20 rounded-full" />
                        </div>
                        <x-ui.skeleton class="h-3 w-48 max-w-full rounded-md" />
                        <div class="flex justify-between pt-1">
                            <x-ui.skeleton class="h-3 w-24 rounded-md" />
                            <x-ui.skeleton class="h-3.5 w-16 rounded-md" />
                        </div>
                    </div>
                @endfor
            </div>
            <div class="hidden md:block">
                <div class="border-b border-line bg-slate-50/70 px-5 py-3 grid grid-cols-5 gap-4">
                    @for($h = 0; $h < 5; $h++)
                        <x-ui.skeleton class="h-3 w-20 rounded-md" />
                    @endfor
                </div>
                <div class="divide-y divide-line">
                    @for($row = 0; $row < 6; $row++)
                        <div class="px-5 py-3.5 grid grid-cols-5 gap-4 items-center">
                            <x-ui.skeleton class="h-4 w-36 rounded-md" />
                            <x-ui.skeleton class="h-4 w-28 rounded-md" />
                            <x-ui.skeleton class="h-4 w-24 rounded-md" />
                            <x-ui.skeleton class="h-6 w-20 rounded-full" />
                            <x-ui.skeleton class="h-4 w-24 rounded-md justify-self-end" />
                        </div>
                    @endfor
                </div>
            </div>
            <div class="border-t border-line px-5 py-3 flex justify-between items-center">
                <x-ui.skeleton class="h-3.5 w-36 rounded-md" />
                <x-ui.skeleton class="h-8 w-44 rounded-lg" />
            </div>
        </div>
    </div>

    {{-- 8. Reports & Combined Traffic (/admin/reports) --}}
    <div data-skeleton-variant="reports" class="hidden max-w-6xl mx-auto space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div class="space-y-2">
                <x-ui.skeleton class="h-6 w-52 rounded-lg" />
                <x-ui.skeleton class="h-3.5 w-80 max-w-full rounded-md" />
            </div>
            <div class="flex gap-2">
                <x-ui.skeleton class="h-10 w-32 rounded-lg border border-line" />
                <x-ui.skeleton class="h-10 w-32 rounded-lg" />
            </div>
        </div>
        <div class="flex flex-wrap gap-2">
            @for($t = 0; $t < 5; $t++)
                <x-ui.skeleton class="h-9 w-36 rounded-full border border-line" />
            @endfor
        </div>
        <div class="rounded-xl border border-line bg-white p-4 grid sm:grid-cols-4 gap-3 items-end">
            @for($f = 0; $f < 3; $f++)
                <div class="space-y-1.5">
                    <x-ui.skeleton class="h-3 w-20 rounded-md" />
                    <div class="rounded-lg border border-line p-1.5">
                        <x-ui.skeleton class="h-7 w-full rounded-md" />
                    </div>
                </div>
            @endfor
            <x-ui.skeleton class="h-10 w-full rounded-lg" />
        </div>
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
            @for($c = 0; $c < 5; $c++)
                <div class="rounded-2xl border border-line bg-white p-5 shadow-sm space-y-3">
                    <x-ui.skeleton class="h-3.5 w-24 rounded-md" />
                    <x-ui.skeleton class="h-8 w-14 rounded-lg" />
                </div>
            @endfor
        </div>
        <div class="rounded-xl border border-line bg-white p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="space-y-1.5">
                    <x-ui.skeleton class="h-4 w-48 rounded-md" />
                    <x-ui.skeleton class="h-3 w-56 max-w-full rounded-md" />
                </div>
                <div class="flex flex-wrap gap-3">
                    @for($lg = 0; $lg < 4; $lg++)
                        <x-ui.skeleton class="h-3 w-20 rounded-full" />
                    @endfor
                </div>
            </div>
            <div class="space-y-2.5">
                @for($b = 0; $b < 6; $b++)
                    <div class="grid grid-cols-[4rem_minmax(0,1fr)_2.5rem] items-center gap-3">
                        <x-ui.skeleton class="h-3 w-12 rounded-md justify-self-end" />
                        <x-ui.skeleton class="h-3.5 w-full rounded-full" />
                        <x-ui.skeleton class="h-3 w-8 rounded-md justify-self-end" />
                    </div>
                @endfor
            </div>
        </div>
        <div class="rounded-xl border border-line bg-white overflow-hidden">
            <div class="divide-y divide-line md:hidden">
                @for($m = 0; $m < 4; $m++)
                    <div class="p-4 space-y-2">
                        <div class="flex justify-between gap-2">
                            <x-ui.skeleton class="h-4 w-40 rounded-md" />
                            <x-ui.skeleton class="h-5 w-20 rounded-full" />
                        </div>
                        <x-ui.skeleton class="h-3 w-36 rounded-md" />
                    </div>
                @endfor
            </div>
            <div class="hidden md:block divide-y divide-line">
                @for($r = 0; $r < 4; $r++)
                    <div class="px-5 py-3.5 grid grid-cols-5 gap-4 items-center">
                        <x-ui.skeleton class="h-4 w-24 rounded-md" />
                        <x-ui.skeleton class="h-4 w-32 rounded-md" />
                        <x-ui.skeleton class="h-4 w-36 rounded-md" />
                        <x-ui.skeleton class="h-6 w-20 rounded-full" />
                        <x-ui.skeleton class="h-4 w-16 rounded-md justify-self-end" />
                    </div>
                @endfor
            </div>
        </div>
    </div>

    {{-- 9. Create Forms (*/create) --}}
    <div data-skeleton-variant="form" class="hidden max-w-4xl mx-auto space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="space-y-2">
                <x-ui.skeleton class="h-6 w-60 max-w-full rounded-lg" />
                <x-ui.skeleton class="h-3.5 w-80 max-w-full rounded-md" />
            </div>
            <x-ui.skeleton class="h-4 w-44 rounded-md" />
        </div>

        <div class="grid lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 rounded-xl border border-line bg-white p-5 space-y-4">
                <x-ui.skeleton class="h-4 w-36 rounded-md" />
                @for($f = 0; $f < 2; $f++)
                    <div class="space-y-1.5">
                        <x-ui.skeleton class="h-3.5 w-28 rounded-md" />
                        <div class="rounded-lg border border-line p-1.5">
                            <x-ui.skeleton class="h-7 w-full rounded-md" />
                        </div>
                    </div>
                @endfor
                <div class="grid sm:grid-cols-2 gap-4">
                    @for($c = 0; $c < 2; $c++)
                        <div class="space-y-1.5">
                            <x-ui.skeleton class="h-3.5 w-24 rounded-md" />
                            <div class="rounded-lg border border-line p-1.5">
                                <x-ui.skeleton class="h-7 w-full rounded-md" />
                            </div>
                        </div>
                    @endfor
                </div>
                <div class="grid sm:grid-cols-2 gap-4">
                    @for($c = 0; $c < 2; $c++)
                        <div class="space-y-1.5">
                            <x-ui.skeleton class="h-3.5 w-20 rounded-md" />
                            <div class="rounded-lg border border-line p-1.5">
                                <x-ui.skeleton class="h-7 w-full rounded-md" />
                            </div>
                        </div>
                    @endfor
                </div>
                <div class="space-y-1.5">
                    <x-ui.skeleton class="h-3.5 w-28 rounded-md" />
                    <div class="rounded-lg border border-line p-2">
                        <x-ui.skeleton class="h-12 w-full rounded-md" />
                    </div>
                </div>
            </div>

            <div class="space-y-5">
                <div class="rounded-xl border border-line bg-white p-5 space-y-3">
                    <x-ui.skeleton class="h-4 w-32 rounded-md" />
                    <div class="rounded-lg border border-line p-2 space-y-2">
                        <x-ui.skeleton class="h-3.5 w-full rounded-md" />
                        <x-ui.skeleton class="h-3.5 w-5/6 rounded-md" />
                        <x-ui.skeleton class="h-3.5 w-4/5 rounded-md" />
                    </div>
                </div>
                <div class="rounded-xl border border-line bg-white p-5 space-y-3">
                    <x-ui.skeleton class="h-4 w-28 rounded-md" />
                    <div class="rounded-lg border border-line p-2">
                        <x-ui.skeleton class="h-7 w-full rounded-md" />
                    </div>
                </div>
                <x-ui.skeleton class="h-10 w-full rounded-lg" />
            </div>
        </div>
    </div>

    {{-- 10. Student Detail (/siswa/dispensations/{id}) --}}
    <div data-skeleton-variant="detail-siswa" class="hidden max-w-4xl mx-auto space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="space-y-2">
                <x-ui.skeleton class="h-6 w-56 max-w-full rounded-lg" />
                <x-ui.skeleton class="h-3.5 w-64 max-w-full rounded-md" />
            </div>
            <div class="flex items-center gap-3">
                <x-ui.skeleton class="h-9 w-36 rounded-lg" />
                <x-ui.skeleton class="h-6 w-24 rounded-full" />
            </div>
        </div>

        <div class="rounded-xl border border-line bg-white p-5 space-y-4">
            <x-ui.skeleton class="h-4 w-24 rounded-md" />
            <div class="grid sm:grid-cols-2 gap-4">
                @for($d = 0; $d < 6; $d++)
                    <div class="space-y-1.5">
                        <x-ui.skeleton class="h-3 w-20 rounded-md" />
                        <x-ui.skeleton class="h-4 w-40 rounded-md" />
                    </div>
                @endfor
            </div>
        </div>

        <div class="rounded-xl border border-line bg-white p-5 space-y-3">
            <x-ui.skeleton class="h-4 w-32 rounded-md" />
            <x-ui.skeleton class="h-4 w-44 rounded-md" />
            <x-ui.skeleton class="h-3 w-28 rounded-md" />
        </div>

        <div class="rounded-xl border border-line bg-white p-5 space-y-4">
            <x-ui.skeleton class="h-4 w-24 rounded-md" />
            <div class="relative border-l border-line ml-2 space-y-4 pl-4">
                @for($t = 0; $t < 3; $t++)
                    <div class="space-y-1.5">
                        <x-ui.skeleton class="h-4 w-44 rounded-md" />
                        <x-ui.skeleton class="h-3 w-52 max-w-full rounded-md" />
                    </div>
                @endfor
            </div>
        </div>
    </div>

    {{-- 11. Detail / Review Pages (admin, guru, piket show) --}}
    <div data-skeleton-variant="detail" class="hidden max-w-5xl mx-auto space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="space-y-2">
                <x-ui.skeleton class="h-6 w-56 max-w-full rounded-lg" />
                <x-ui.skeleton class="h-3.5 w-48 max-w-full rounded-md" />
            </div>
            <div class="flex items-center gap-3">
                <x-ui.skeleton class="h-9 w-36 rounded-lg" />
                <x-ui.skeleton class="h-6 w-24 rounded-full" />
            </div>
        </div>

        <div class="grid lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 space-y-6">
                <div class="rounded-xl border border-line bg-white p-5 space-y-4">
                    <x-ui.skeleton class="h-4 w-36 rounded-md" />
                    <div class="grid sm:grid-cols-2 gap-4">
                        @for($d = 0; $d < 6; $d++)
                            <div class="space-y-1.5">
                                <x-ui.skeleton class="h-3 w-20 rounded-md" />
                                <x-ui.skeleton class="h-4 w-36 rounded-md" />
                            </div>
                        @endfor
                    </div>
                </div>
                <div class="rounded-xl border border-line bg-white p-5 space-y-3">
                    <x-ui.skeleton class="h-4 w-36 rounded-md" />
                    <div class="border-b border-line pb-2 grid grid-cols-3 gap-4">
                        @for($h = 0; $h < 3; $h++)
                            <x-ui.skeleton class="h-3 w-16 rounded-md" />
                        @endfor
                    </div>
                    <div class="divide-y divide-line">
                        @for($r = 0; $r < 3; $r++)
                            <div class="py-2.5 grid grid-cols-3 gap-4">
                                <x-ui.skeleton class="h-4 w-28 rounded-md" />
                                <x-ui.skeleton class="h-4 w-20 rounded-md" />
                                <x-ui.skeleton class="h-4 w-20 rounded-md" />
                            </div>
                        @endfor
                    </div>
                </div>
            </div>
            <div class="space-y-6">
                <div class="rounded-xl border border-line bg-white p-5 space-y-4">
                    <x-ui.skeleton class="h-4 w-28 rounded-md" />
                    <div class="border-l border-line ml-2 space-y-4 pl-4">
                        @for($t = 0; $t < 3; $t++)
                            <div class="space-y-1.5">
                                <x-ui.skeleton class="h-3.5 w-32 rounded-md" />
                                <x-ui.skeleton class="h-3 w-40 rounded-md" />
                            </div>
                        @endfor
                    </div>
                </div>
                <div class="rounded-xl border border-line bg-white p-5 space-y-3">
                    <x-ui.skeleton class="h-4 w-24 rounded-md" />
                    <div class="rounded-lg border border-line p-2">
                        <x-ui.skeleton class="h-7 w-full rounded-md" />
                    </div>
                    <x-ui.skeleton class="h-10 w-full rounded-lg" />
                </div>
            </div>
        </div>
    </div>

    {{-- 12. Profile Page (*/profile) --}}
    <div data-skeleton-variant="profile" class="hidden max-w-3xl mx-auto space-y-5">
        <div class="overflow-hidden rounded-2xl border border-line bg-white shadow-sm">
            <div class="border-b border-line bg-slate-100/90 px-5 py-6 sm:px-7 flex items-center gap-4">
                <x-ui.skeleton class="h-14 w-14 rounded-2xl border border-white/60 flex-shrink-0" />
                <div class="space-y-2 flex-1">
                    <x-ui.skeleton class="h-3 w-28 rounded-full" />
                    <x-ui.skeleton class="h-5 w-44 rounded-lg" />
                    <x-ui.skeleton class="h-3.5 w-56 max-w-full rounded-md" />
                </div>
            </div>
            <div class="grid gap-3 px-5 py-5 sm:grid-cols-2 sm:px-7">
                @for($i = 0; $i < 2; $i++)
                    <div class="rounded-xl border border-line p-4 space-y-2">
                        <x-ui.skeleton class="h-3 w-16 rounded-md" />
                        <x-ui.skeleton class="h-4 w-28 rounded-md" />
                    </div>
                @endfor
            </div>
        </div>
        @for($card = 0; $card < 2; $card++)
            <div class="rounded-xl border border-line bg-white p-5 space-y-4">
                <x-ui.skeleton class="h-4 w-36 rounded-md" />
                @for($inp = 0; $inp < 3; $inp++)
                    <div class="space-y-1.5">
                        <x-ui.skeleton class="h-3.5 w-24 rounded-md" />
                        <div class="rounded-lg border border-line p-1.5">
                            <x-ui.skeleton class="h-7 w-full rounded-md" />
                        </div>
                    </div>
                @endfor
                <x-ui.skeleton class="h-10 w-36 rounded-lg" />
            </div>
        @endfor
        @if(auth()->user()->role === 'admin')
            <div class="rounded-xl border border-line bg-white p-5 space-y-4">
                <div class="flex items-center justify-between gap-3">
                    <x-ui.skeleton class="h-4 w-56 rounded-md" />
                    <x-ui.skeleton class="h-6 w-20 rounded-full border border-line" />
                </div>
                <x-ui.skeleton class="h-3.5 w-full rounded-md" />
                <x-ui.skeleton class="h-10 w-40 rounded-lg" />
            </div>
        @endif
    </div>

    {{-- 13. Notifications Page (*/notifications) --}}
    <div data-skeleton-variant="notifications" class="hidden max-w-3xl mx-auto space-y-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <x-ui.skeleton class="h-6 w-32 rounded-lg" />
            <div class="w-full sm:w-80 rounded-xl border border-line bg-white p-2 flex items-center gap-2">
                <x-ui.skeleton class="h-6 w-full rounded-md" />
                <x-ui.skeleton class="h-7 w-16 rounded-md flex-shrink-0" />
            </div>
        </div>
        <div class="rounded-xl border border-line bg-white divide-y divide-line overflow-hidden">
            @for($n = 0; $n < 5; $n++)
                <div class="px-5 py-4 flex items-start justify-between gap-4">
                    <div class="space-y-2 flex-1">
                        <x-ui.skeleton class="h-4 w-48 max-w-full rounded-md" />
                        <x-ui.skeleton class="h-3.5 w-72 max-w-full rounded-md" />
                        <x-ui.skeleton class="h-3 w-20 rounded-md" />
                    </div>
                    <x-ui.skeleton class="mt-1 h-2.5 w-2.5 rounded-full flex-shrink-0" />
                </div>
            @endfor
        </div>
    </div>
</div>
