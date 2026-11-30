@props(['class' => 'h-4 w-full rounded-lg'])

<div {{ $attributes->merge(['class' => "skeleton-shimmer $class"]) }} aria-hidden="true"></div>
