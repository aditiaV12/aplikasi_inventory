@props([
    'item',
    'timezone' => 'Asia/Jakarta',
    'showMarkButton' => false,
])

@php
    $iconBox = match ($item['type']) {
        'low_stock' => 'bg-rose-50 text-rose-700',
        'stock_out' => 'bg-amber-50 text-amber-700',
        default => 'bg-emerald-50 text-[#164b3b]',
    };

    $time = $item['time']?->copy()->timezone($timezone)->locale('id');
@endphp

<li
    data-notification-read="{{ $item['is_read'] ? '1' : '0' }}"
    class="flex items-start gap-3 px-5 py-4 {{ $item['is_read'] ? 'bg-white' : 'bg-[#f4f6f2]' }}"
>
    <div class="flex size-9 shrink-0 items-center justify-center rounded-xl {{ $iconBox }}">
        @if ($item['type'] === 'low_stock')
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"
                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="m21.73 18-8-14a2 2 0 0 0-3.46 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z" />
                <path d="M12 9v4" />
                <path d="M12 17h.01" />
            </svg>
        @elseif ($item['type'] === 'stock_out')
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"
                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 17V5" />
                <path d="m7 10 5-5 5 5" />
                <path d="M5 20h14" />
            </svg>
        @else
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"
                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 3v12" />
                <path d="m7 10 5 5 5-5" />
                <path d="M5 20h14" />
            </svg>
        @endif
    </div>

    <div class="min-w-0 flex-1">
        <a href="{{ $item['href'] }}" class="text-sm font-semibold break-words text-[#1a2b23] hover:underline">
            {{ $item['title'] }}
        </a>
        <p class="mt-0.5 text-xs leading-relaxed break-words text-[#5c6862]">{{ $item['body'] }}</p>
        <p class="mt-1.5 text-[11px] text-[#7b8781]">
            @if ($time)
                <span title="{{ $time->translatedFormat('d F Y, H:i') }}">{{ $time->diffForHumans() }}</span> ·
            @endif
            {{ $item['source'] }}
        </p>
    </div>

    @unless ($item['is_read'])
        @if ($showMarkButton)
            <form method="POST" action="{{ route('notifications.read') }}" class="shrink-0">
                @csrf
                <input type="hidden" name="key" value="{{ $item['key'] }}">
                <button type="submit" class="cursor-pointer text-xs font-semibold text-[#164b3b] hover:underline">
                    Tandai dibaca
                </button>
            </form>
        @else
            <span class="mt-1.5 size-2 shrink-0 rounded-full bg-[#164b3b]">
                <span class="sr-only">Belum dibaca</span>
            </span>
        @endif
    @endunless
</li>
