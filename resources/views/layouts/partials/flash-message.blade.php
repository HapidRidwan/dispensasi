<div id="app-flash-container">
@if(session('status'))
    <div x-data="{ show: true }"
         x-init="setTimeout(() => show = false, 5500)"
         x-show="show"
         x-transition:leave="transition ease-in duration-[220ms]"
         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
         x-transition:leave-end="opacity-0 -translate-y-2 scale-[0.98]"
         class="app-flash-enter relative mx-4 sm:mx-6 lg:mx-8 mt-4 overflow-hidden flex items-center justify-between gap-3 rounded-xl border border-green-200 bg-green-50/95 px-4 py-3 text-sm text-green-800 shadow-sm backdrop-blur-sm">
        <span>{{ session('status') }}</span>
        <button type="button" @click="show = false" class="rounded-lg p-1 text-green-700/70 transition hover:bg-green-100 hover:text-green-900" aria-label="Tutup pesan">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="m6 6 12 12M18 6 6 18"/></svg>
        </button>
        <span class="app-flash-timer absolute inset-x-0 bottom-0 h-0.5 bg-green-400/70" aria-hidden="true"></span>
    </div>
@endif

@if(session('warning'))
    <div x-data="{ show: true }"
         x-show="show"
         x-transition:leave="transition ease-in duration-[220ms]"
         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
         x-transition:leave-end="opacity-0 -translate-y-2 scale-[0.98]"
         class="app-flash-enter mx-4 sm:mx-6 lg:mx-8 mt-4 flex items-center justify-between gap-3 rounded-xl border border-amber-200 bg-amber-50/95 px-4 py-3 text-sm text-amber-800 shadow-sm backdrop-blur-sm">
        <span>{{ session('warning') }}</span>
        <button type="button" @click="show = false" class="rounded-lg p-1 text-amber-700/70 transition hover:bg-amber-100 hover:text-amber-900" aria-label="Tutup peringatan">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="m6 6 12 12M18 6 6 18"/></svg>
        </button>
    </div>
@endif

@if($errors->any())
    <div x-data="{ show: true }"
         x-show="show"
         x-transition:leave="transition ease-in duration-[220ms]"
         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
         x-transition:leave-end="opacity-0 -translate-y-2 scale-[0.98]"
         class="app-flash-enter mx-4 sm:mx-6 lg:mx-8 mt-4 flex items-start justify-between gap-3 rounded-xl border border-red-200 bg-red-50/95 px-4 py-3 text-sm text-red-800 shadow-sm backdrop-blur-sm">
        <ul class="list-disc list-inside space-y-1">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
        <button type="button" @click="show = false" class="rounded-lg p-1 text-red-700/70 transition hover:bg-red-100 hover:text-red-900" aria-label="Tutup daftar kesalahan">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="m6 6 12 12M18 6 6 18"/></svg>
        </button>
    </div>
@endif
</div>
