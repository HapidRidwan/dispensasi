@props(['label', 'value', 'trend' => null])

<div class="app-stat-card group relative overflow-hidden rounded-2xl border border-line bg-white p-5 shadow-sm transition-all duration-200 ease-out hover:-translate-y-0.5 hover:border-primary/25 hover:shadow-md">
    <span class="absolute inset-y-5 left-0 w-1 rounded-r-full bg-primary/70 transition-all duration-200 group-hover:inset-y-3 group-hover:bg-primary"></span>
    <div class="text-sm font-medium text-muted">{{ $label }}</div>
    <div class="mt-2 text-3xl font-semibold tracking-tight text-ink transition-colors duration-200 group-hover:text-primary"
         @if(is_numeric($value)) data-count-target="{{ (int) $value }}" @endif>{{ $value }}</div>
    @if($trend)
        <div class="mt-2 text-xs text-muted">{{ $trend }}</div>
    @endif
</div>
