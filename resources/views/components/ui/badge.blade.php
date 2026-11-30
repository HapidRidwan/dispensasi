@props(['status' => 'DRAFT'])

@php
    $styles = match ($status) {
        'APPROVED', 'FINALIZED', 'COMPLETED' => 'bg-green-50 text-green-700 border-green-200',
        'REJECTED' => 'bg-red-50 text-red-700 border-red-200',
        'SUBMITTED', 'ADMIN_REVIEW', 'PDF_GENERATED', 'WAITING_ENDORSEMENT', 'TEACHER_VERIFIED' => 'bg-amber-50 text-amber-700 border-amber-200',
        default => 'bg-slate-50 text-slate-600 border-slate-200',
    };

    $isPendingLive = in_array($status, ['SUBMITTED', 'TEACHER_VERIFIED', 'ADMIN_REVIEW', 'WAITING_ENDORSEMENT'], true);
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium transition-colors duration-200 $styles"]) }}>
    @if($isPendingLive)
        <span class="relative mr-1.5 flex h-2 w-2 flex-shrink-0" aria-hidden="true">
            <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-amber-400 opacity-75"></span>
            <span class="relative inline-flex h-2 w-2 rounded-full bg-amber-500"></span>
        </span>
    @endif
    {{ $slot ?? $status }}
</span>
