@props([
    'type' => 'in', // in | out | opening | adjustment | reversal
    'title',
    'actor' => null,
    'reference' => null,
    'quantity' => 0,
    'unit' => 'unit',
    'time' => null,
])

@php
    $qtyNumeric = is_numeric($quantity) ? (float) $quantity : 0.0;
    $isIn = in_array($type, ['in', 'opening'], true);
    $isOut = $type === 'out';

    $isPositive = match (true) {
        $isIn => true,
        $isOut => false,
        default => $qtyNumeric >= 0,
    };

    $absQty = abs($qtyNumeric);
    $formattedQty = fmod($absQty, 1.0) == 0.0
        ? number_format($absQty, 0, ',', '.')
        : rtrim(rtrim(number_format($absQty, 2, ',', '.'), '0'), ',');

    $sign = $qtyNumeric == 0.0 ? '' : ($isPositive ? '+' : '-');

    $iconBox = match (true) {
        $isIn => 'bg-emerald-50 text-[#164b3b]',
        $isOut => 'bg-rose-50 text-rose-700',
        default => 'bg-amber-50 text-amber-700',
    };

    $qtyColor = match (true) {
        $isIn => 'text-[#164b3b]',
        $isOut => 'text-rose-700',
        default => 'text-amber-700',
    };

    $metaLine = collect([$actor, $reference])->filter()->implode(' · ');
@endphp

<li class="flex items-center gap-4 px-6 py-3.5 transition hover:bg-[#f8f8f4]/70">
    {{-- Ikon Arah Pergerakan --}}
    <div class="flex size-10 shrink-0 items-center justify-center rounded-xl {{ $iconBox }}">
        @if ($isIn)
            <svg class="size-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 3v12" />
                <path d="m7 10 5 5 5-5" />
                <path d="M5 20h14" />
            </svg>
        @elseif ($isOut)
            <svg class="size-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 17V5" />
                <path d="m7 10 5-5 5 5" />
                <path d="M5 20h14" />
            </svg>
        @else
            <svg class="size-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="m16 3 4 4-4 4" />
                <path d="M20 7H4" />
                <path d="m8 21-4-4 4-4" />
                <path d="M4 17h16" />
            </svg>
        @endif
    </div>

    {{-- Detail Aktivitas --}}
    <div class="min-w-0 flex-1">
        <p class="truncate text-sm font-semibold text-[#1a2b23]">{{ $title }}</p>
        @if ($metaLine)
            <p class="mt-0.5 truncate text-xs text-[#5c6862]">{{ $metaLine }}</p>
        @endif
    </div>

    {{-- Jumlah & Jam --}}
    <div class="shrink-0 text-right">
        <p class="text-sm font-bold tabular-nums {{ $qtyColor }}">
            {{ $sign }}{{ $formattedQty }} {{ $unit }}
        </p>
        @if ($time)
            <p class="mt-0.5 text-xs text-[#8b948e] tabular-nums">{{ $time }}</p>
        @endif
    </div>
</li>
