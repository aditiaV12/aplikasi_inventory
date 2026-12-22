@props([
    'notifications' => collect(),
    'timezone' => 'Asia/Jakarta',
])

@php
    $unreadCount = $notifications->where('is_read', false)->count();
    // Yang belum dibaca didahulukan agar tidak terpotong batas tampilan panel
    $preview = $notifications->sortBy('is_read')->take(6);
@endphp

<div id="notificationMenu" class="relative">
    <button
        id="toggleNotifications"
        type="button"
        aria-expanded="false"
        aria-controls="notificationPanel"
        aria-label="Notifikasi, {{ $unreadCount }} belum dibaca"
        class="relative inline-flex size-9 cursor-pointer items-center justify-center rounded-xl border border-[#e0e3dd] bg-white text-[#1a2b23] transition hover:bg-[#eff1ec]"
    >
        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9" />
            <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0" />
        </svg>
        @if ($unreadCount > 0)
            <span class="absolute -top-1.5 -right-1.5 inline-flex h-[18px] min-w-[18px] items-center justify-center rounded-full bg-rose-600 px-1 text-[10px] font-bold text-white tabular-nums">
                {{ $unreadCount > 99 ? '99+' : $unreadCount }}
            </span>
        @endif
    </button>

    <div
        id="notificationPanel"
        class="fixed inset-x-4 top-16 z-30 hidden overflow-hidden rounded-2xl border border-[#e0e3dd] bg-white shadow-xl sm:absolute sm:inset-x-auto sm:top-full sm:right-0 sm:mt-2 sm:w-96"
    >
        <div class="flex items-center justify-between gap-3 px-5 pt-4">
            <div class="flex items-center gap-2">
                <h2 class="text-base font-bold text-[#1a2b23]">Notifikasi</h2>
                <span class="rounded-md bg-[#e3ece7] px-2 py-0.5 text-xs font-semibold text-[#164b3b] tabular-nums">{{ $unreadCount }}</span>
            </div>

            @if ($unreadCount > 0)
                <form method="POST" action="{{ route('notifications.read') }}">
                    @csrf
                    <button type="submit" class="cursor-pointer text-xs font-semibold text-[#164b3b] hover:underline">
                        Tandai semua dibaca
                    </button>
                </form>
            @endif
        </div>

        <div class="mt-2 flex gap-5 border-b border-[#eff1ec] px-5 text-sm">
            <button type="button" data-notification-tab="all" aria-pressed="true"
                class="cursor-pointer border-b-2 border-[#164b3b] py-2 font-semibold text-[#164b3b]">
                Semua
            </button>
            <button type="button" data-notification-tab="unread" aria-pressed="false"
                class="cursor-pointer border-b-2 border-transparent py-2 font-medium text-[#5c6862]">
                Belum dibaca ({{ $unreadCount }})
            </button>
        </div>

        <ul class="max-h-[55vh] divide-y divide-[#e3e7e0] overflow-y-auto">
            @foreach ($preview as $item)
                <x-notifications.item :item="$item" :timezone="$timezone" />
            @endforeach
        </ul>

        <p data-notification-empty
            class="{{ $preview->isEmpty() ? '' : 'hidden' }} px-5 py-10 text-center text-sm text-[#5c6862]">
            Tidak ada notifikasi.
        </p>

        <div class="flex items-center justify-between gap-3 border-t border-[#eff1ec] px-5 py-3 text-xs">
            <a href="{{ route('notifications.index') }}" class="font-semibold text-[#164b3b] hover:underline">
                Buka pusat notifikasi &rarr;
            </a>
            @can('manage-settings')
                <a href="{{ route('settings.index', ['tab' => 'notifications']) }}" class="text-[#5c6862] hover:underline">
                    Pengaturan notifikasi
                </a>
            @endcan
        </div>
    </div>
</div>
