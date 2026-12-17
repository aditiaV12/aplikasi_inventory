@props([
    'label',
    'value' => 0,
    'meta' => null,
    'metaTone' => 'neutral', // neutral | success | warning | danger
    'tone' => 'default',     // default | success | warning | danger
    'href' => null,
])

@php
    $iconStyle = match ($tone) {
        'success' => 'bg-emerald-50 text-[#164b3b]',
        'warning' => 'bg-amber-50 text-amber-700',
        'danger' => 'bg-rose-50 text-rose-700',
        default => 'bg-[#eff1ec] text-[#164b3b]',
    };

    $metaClass = match ($metaTone) {
        'success' => 'text-[#164b3b]',
        'warning' => 'text-amber-700',
        'danger' => 'text-rose-700',
        default => 'text-[#5c6862]',
    };

    $baseClass = 'group block rounded-2xl border border-[#e0e3dd] bg-white p-5 transition';
    $hoverClass = $href ? 'hover:border-[#164b3b]/35 hover:shadow-xs' : '';
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => "$baseClass $hoverClass"]) }}>
@else
    <div {{ $attributes->merge(['class' => $baseClass]) }}>
@endif
        <div class="flex items-start justify-between gap-3">
            <p class="text-xs font-semibold uppercase tracking-wider text-[#5c6862]">
                {{ $label }}
            </p>

            @isset($icon)
                <div class="flex size-9 shrink-0 items-center justify-center rounded-xl {{ $iconStyle }}">
                    {{ $icon }}
                </div>
            @endisset
        </div>

        <p class="mt-3 text-3xl font-bold tracking-tight text-[#1a2b23] tabular-nums">
            {{ $value }}
        </p>

        @if ($meta)
            <p class="mt-2 text-xs font-medium {{ $metaClass }}">
                {{ $meta }}
            </p>
        @endif
@if ($href)
    </a>
@else
    </div>
@endif
