@extends('layouts.app')

@section('title', 'Notifikasi')
@section('breadcrumb', 'Notifikasi')

@section('content')
    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-[#1a2b23] sm:text-3xl">Notifikasi</h1>
            <p class="mt-1 text-sm text-[#5c6862]">
                Peringatan stok menipis dan pergerakan stok dalam 7 hari terakhir.
            </p>
        </div>

        @if ($unreadCount > 0)
            <form method="POST" action="{{ route('notifications.read') }}">
                @csrf
                <button
                    type="submit"
                    class="cursor-pointer rounded-xl border border-[#dce1d8] bg-white px-4 py-2 text-sm font-semibold text-[#1a2b23] transition hover:bg-[#f4f6f2]"
                >
                    Tandai semua dibaca
                </button>
            </form>
        @endif
    </div>

    <div class="mb-5 flex items-center gap-1 border-b border-[#e3e7e0]">
        @foreach (['all' => "Semua ({$totalCount})", 'unread' => "Belum dibaca ({$unreadCount})"] as $value => $label)
            <a
                href="{{ route('notifications.index', $value === 'unread' ? ['filter' => 'unread'] : []) }}"
                class="border-b-2 px-4 py-2.5 text-sm transition {{ $filter === $value ? 'border-[#164b3b] font-semibold text-[#164b3b]' : 'border-transparent font-medium text-[#5c6862] hover:text-[#1a2b23]' }}"
            >
                {{ $label }}
            </a>
        @endforeach
    </div>

    <div class="overflow-hidden rounded-2xl border border-[#e3e7e0] bg-white shadow-xs">
        @if ($items->isNotEmpty())
            <ul class="divide-y divide-[#e3e7e0]">
                @foreach ($items as $item)
                    <x-notifications.item :item="$item" :timezone="$timezone" :show-mark-button="true" />
                @endforeach
            </ul>
        @else
            <p class="px-5 py-14 text-center text-sm text-[#5c6862]">
                {{ $filter === 'unread' ? 'Semua notifikasi sudah dibaca.' : 'Belum ada notifikasi.' }}
            </p>
        @endif
    </div>
@endsection
