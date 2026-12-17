@props([
    'name',
    'category' => 'Umum',
    'currentStock' => 0,
    'minStock' => 0,
    'unit' => 'unit',
    'href' => null,
])

@php
    $current = (float) $currentStock;
    $min = (float) $minStock;

    $formattedCurrent = fmod($current, 1.0) == 0.0
        ? number_format($current, 0, ',', '.')
        : rtrim(rtrim(number_format($current, 2, ',', '.'), '0'), ',');

    $formattedMin = fmod($min, 1.0) == 0.0
        ? number_format($min, 0, ',', '.')
        : rtrim(rtrim(number_format($min, 2, ',', '.'), '0'), ',');

    $ratio = $min > 0 ? $current / $min : 0;
    $percent = $min > 0 ? min(100, max(6, (int) round($ratio * 100))) : 0;
    $isCritical = $current <= 0 || $ratio <= 0.35;

    $barColor = $isCritical ? 'bg-rose-500' : 'bg-amber-500';
    $badgeVariant = $isCritical ? 'danger' : 'warning';
@endphp

<li class="px-6 py-4 transition hover:bg-[#f8f8f4]/70">
    @if ($href)
        <a href="{{ $href }}" class="block">
    @endif
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold text-[#1a2b23]">{{ $name }}</p>
                    <p class="mt-0.5 truncate text-xs text-[#5c6862]">
                        {{ $category }} · Min. {{ $formattedMin }} {{ $unit }}
                    </p>
                </div>

                <x-ui.badge :variant="$badgeVariant" class="shrink-0 tabular-nums">
                    {{ $formattedCurrent }} left
                </x-ui.badge>
            </div>

            <div class="mt-3 h-1.5 w-full overflow-hidden rounded-full bg-[#eff1ec]" role="progressbar"
                aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100"
                aria-label="Sisa stok {{ $name }}">
                <div class="h-full rounded-full {{ $barColor }}" style="width: {{ $percent }}%"></div>
            </div>
    @if ($href)
        </a>
    @endif
</li>
