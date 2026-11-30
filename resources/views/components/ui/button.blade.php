@props(['type' => 'button', 'variant' => 'primary', 'disabled' => false])

@php
    $classes = match ($variant) {
        'secondary' => 'bg-surface border border-line text-ink hover:bg-background hover:border-slate-300',
        'danger' => 'bg-red-600 text-white hover:bg-red-700 hover:shadow-sm hover:shadow-red-600/20',
        'ghost' => 'text-ink hover:bg-background',
        default => 'bg-primary text-white hover:bg-primary-dark hover:shadow-md hover:shadow-primary/20',
    };
@endphp

<button {!! $attributes->merge([
    'type' => $type,
    'class' => "inline-flex items-center justify-center rounded-lg px-4 py-2 text-sm font-medium transition-all duration-200 ease-out hover:-translate-y-0.5 active:translate-y-0 active:scale-[0.97] focus:outline-none focus:ring-2 focus:ring-primary/30 disabled:opacity-50 disabled:cursor-not-allowed $classes",
    'disabled' => $disabled,
]) !!}>{{ $slot }}</button>
