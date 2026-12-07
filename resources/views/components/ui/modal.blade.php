@props(['show' => false])

<div x-data="{}" x-cloak {{ $attributes->merge(['class' => 'app-modal-backdrop fixed inset-0 z-[70] flex items-center justify-center overflow-y-auto bg-ink/40 backdrop-blur-[2px] p-4']) }} @if(! $attributes->has('static')) @click.self="window.closeAppModal ? window.closeAppModal($el) : $el.classList.add('hidden')" @endif>
    <div class="app-modal-panel max-h-[calc(100dvh-2rem)] w-full max-w-lg overflow-y-auto overscroll-contain bg-surface rounded-xl border border-line p-6 shadow-xl">
        @if(isset($title))
            <h3 class="text-base font-semibold text-ink">{{ $title }}</h3>
        @endif
        <div class="mt-3 text-sm text-muted">{{ $slot }}</div>
        @isset($footer)
            <div class="mt-5 flex justify-end gap-3">{{ $footer }}</div>
        @endisset
    </div>
</div>
