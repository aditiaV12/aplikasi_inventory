@props([
    'variant' => 'default', // default | success | warning | danger | info
    'dot' => false,
])

@php
    $styles = match ($variant) {
        'success' => 'bg-emerald-50 text-[#164b3b] ring-emerald-200/80',
        'warning' => 'bg-amber-50 text-amber-800 ring-amber-200/80',
        'danger' => 'bg-rose-50 text-rose-700 ring-rose-200/80',
        'info' => 'bg-sky-50 text-sky-700 ring-sky-200/80',
        default => 'bg-[#eff1ec] text-[#5c6862] ring-[#e0e3dd]',
    };

    $dotColor = match ($variant) {
        'success' => 'bg-[#164b3b]',
        'warning' => 'bg-amber-500',
        'danger' => 'bg-rose-500',
        'info' => 'bg-sky-500',
        default => 'bg-[#8b948e]',
    };
@endphp

<span
    {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset $styles"]) }}>
    @if ($dot)
        <span class="size-1.5 rounded-full {{ $dotColor }}"></span>
    @endif
    {{ $slot }}
</span>
