@props([
    'title',
    'description',
    'actionLabel' => null,
    'actionHref' => null,
])

<section
    {{ $attributes->merge(['class' => 'relative overflow-hidden rounded-2xl bg-[#123f31] px-6 py-6 text-white sm:px-8']) }}>
    {{-- Aksen latar halus senada dengan halaman login --}}
    <div class="pointer-events-none absolute -right-16 -top-16 size-56 rounded-full bg-[#1e5f4b]/50 blur-3xl"></div>
    <div class="pointer-events-none absolute -bottom-20 left-1/3 size-48 rounded-full bg-[#0b2a20]/60 blur-3xl"></div>

    <div class="relative z-10 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="max-w-xl">
            <h2 class="text-lg font-bold tracking-tight sm:text-xl">{{ $title }}</h2>
            <p class="mt-1 text-sm text-emerald-50/80">{{ $description }}</p>
        </div>

        @if ($actionLabel && $actionHref)
            <a href="{{ $actionHref }}"
                class="inline-flex shrink-0 items-center justify-center rounded-xl bg-white px-4 py-2.5 text-sm font-semibold text-[#123f31] shadow-xs transition hover:bg-emerald-50 active:scale-[0.99]">
                {{ $actionLabel }}
            </a>
        @endif
    </div>
</section>
