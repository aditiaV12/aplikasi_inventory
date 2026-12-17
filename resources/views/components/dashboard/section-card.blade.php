@props([
    'title',
    'subtitle' => null,
    'actionLabel' => null,
    'actionHref' => null,
])

<section {{ $attributes->merge(['class' => 'flex flex-col overflow-hidden rounded-2xl border border-[#e0e3dd] bg-white']) }}>
    <div class="flex items-start justify-between gap-4 border-b border-[#e0e3dd] px-6 py-4">
        <div class="min-w-0">
            <h2 class="truncate text-base font-bold text-[#1a2b23]">{{ $title }}</h2>
            @if ($subtitle)
                <p class="mt-0.5 text-xs text-[#5c6862]">{{ $subtitle }}</p>
            @endif
        </div>

        @isset($badge)
            <div class="shrink-0">{{ $badge }}</div>
        @elseif ($actionLabel && $actionHref)
            <a href="{{ $actionHref }}"
                class="shrink-0 text-sm font-semibold text-[#164b3b] transition hover:text-[#10382c] hover:underline">
                {{ $actionLabel }}
            </a>
        @endisset
    </div>

    <div class="flex-1">
        {{ $slot }}
    </div>

    @isset($footer)
        <div class="border-t border-[#e0e3dd] bg-[#f8f8f4]/60 px-6 py-3">
            {{ $footer }}
        </div>
    @endisset
</section>
