@extends('layouts.app')

@section('title', 'Master Data')
@section('breadcrumb', 'Workspace / Master Data')

@section('header_actions')
    <button
        type="button"
        data-open-partner-create
        class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl bg-[#164b3b] px-4 py-2 text-sm font-semibold text-white shadow-xs transition hover:bg-[#10382c] active:scale-[0.99]"
    >
        <span>+ Tambah Mitra</span>
    </button>
@endsection

@section('content')
    @php
        $currentType = request('type');
        $currentStatus = request('status');

        $pills = [
            ['label' => 'Semua mitra', 'count' => $summary['total'], 'params' => [], 'active' => ! $currentType && ! $currentStatus],
            ['label' => 'Supplier', 'count' => $summary['supplier'], 'params' => ['type' => 'supplier'], 'active' => $currentType === 'supplier'],
            ['label' => 'Pelanggan', 'count' => $summary['recipient'], 'params' => ['type' => 'recipient'], 'active' => $currentType === 'recipient'],
            ['label' => 'Nonaktif', 'count' => $summary['inactive'], 'params' => ['status' => 'inactive'], 'active' => $currentStatus === 'inactive'],
        ];

        $selectClass = 'rounded-xl border border-[#dce1d8] bg-white px-3.5 py-2 pr-9 text-sm text-[#1a2b23] focus:border-[#164b3b] focus:outline-none focus:ring-2 focus:ring-[#164b3b]/15';
    @endphp

    {{-- Page Heading --}}
    <div class="mb-5">
        <h1 class="text-2xl font-bold tracking-tight text-[#1a2b23] sm:text-3xl">Master Data</h1>
        <p class="mt-1 text-sm text-[#5c6862]">Kelola supplier dan pelanggan yang terlibat dalam transaksi stok.</p>
    </div>

    {{-- Tab 3 Entitas Master Data: Barang, Kategori, Mitra --}}
    <div class="mb-5 flex items-center gap-1 border-b border-[#e3e7e0]">
        <a
            href="{{ route('products.index') }}"
            class="border-b-2 border-transparent px-4 py-2.5 text-sm font-medium text-[#5c6862] transition hover:text-[#1a2b23]"
        >
            Barang
        </a>
        <a
            href="{{ route('categories.index') }}"
            class="border-b-2 border-transparent px-4 py-2.5 text-sm font-medium text-[#5c6862] transition hover:text-[#1a2b23]"
        >
            Kategori
        </a>
        <a
            href="{{ route('partners.index') }}"
            class="border-b-2 border-[#164b3b] px-4 py-2.5 text-sm font-semibold text-[#164b3b]"
        >
            Mitra
        </a>
    </div>

    {{-- Summary Pills --}}
    <div class="mb-5 flex flex-wrap items-center gap-2.5">
        @foreach ($pills as $pill)
            <a
                href="{{ route('partners.index', $pill['params']) }}"
                class="inline-flex items-center gap-2 rounded-full border px-3.5 py-1.5 text-xs font-medium transition {{ $pill['active'] ? 'border-[#164b3b] bg-[#164b3b] text-white' : 'border-[#dce1d8] bg-white text-[#1a2b23] hover:bg-[#f4f6f2]' }}"
            >
                <span>{{ $pill['label'] }}</span>
                <strong class="font-bold">{{ number_format($pill['count'], 0, ',', '.') }}</strong>
            </a>
        @endforeach
    </div>

    {{-- Card Utama Tabel Mitra --}}
    <div class="overflow-hidden rounded-2xl border border-[#e3e7e0] bg-white shadow-xs">
        {{-- Toolbar Pencarian & Filter --}}
        <div class="border-b border-[#eff1ec] px-5 py-4">
            <form method="GET" action="{{ route('partners.index') }}" class="flex flex-col gap-2.5 sm:flex-row sm:flex-wrap sm:items-center">
                <div class="relative flex-1 sm:max-w-xs">
                    <svg class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-[#7b8781]"
                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="8" />
                        <path d="m21 21-4.3-4.3" />
                    </svg>
                    <input
                        type="text"
                        name="search"
                        value="{{ request('search') }}"
                        aria-label="Cari mitra"
                        placeholder="Cari nama, kode, atau kontak..."
                        class="w-full rounded-xl border border-[#dce1d8] bg-white py-2 pr-3 pl-9 text-sm text-[#1a2b23] placeholder:text-[#98a29d] focus:border-[#164b3b] focus:outline-none focus:ring-2 focus:ring-[#164b3b]/15"
                    >
                </div>

                <select name="type" aria-label="Filter jenis mitra" onchange="this.form.submit()" class="{{ $selectClass }}">
                    <option value="">Semua jenis</option>
                    <option value="supplier" @selected($currentType === 'supplier')>Supplier</option>
                    <option value="recipient" @selected($currentType === 'recipient')>Pelanggan</option>
                </select>

                <select name="status" aria-label="Filter status mitra" onchange="this.form.submit()" class="{{ $selectClass }}">
                    <option value="">Semua status</option>
                    <option value="active" @selected($currentStatus === 'active')>Aktif</option>
                    <option value="inactive" @selected($currentStatus === 'inactive')>Nonaktif</option>
                </select>

                <button
                    type="submit"
                    class="cursor-pointer rounded-xl border border-[#dce1d8] bg-[#f4f6f2] px-4 py-2 text-sm font-semibold text-[#1a2b23] transition hover:bg-[#e8ece4]"
                >
                    Cari
                </button>

                @if (request()->hasAny(['search', 'type', 'status']))
                    <a
                        href="{{ route('partners.index') }}"
                        class="px-2 py-2 text-xs font-semibold text-[#5c6862] transition hover:text-[#1a2b23] hover:underline"
                    >
                        Reset
                    </a>
                @endif
            </form>
        </div>

        {{-- Tabel Mitra --}}
        <div class="overflow-x-auto">
            <table class="w-full min-w-[860px] text-left text-sm">
                <thead class="border-b border-[#eff1ec] bg-[#fafbf9] text-[11px] font-semibold tracking-wide text-[#5c6862] uppercase">
                    <tr>
                        <th class="px-5 py-3">Kode</th>
                        <th class="px-5 py-3">Nama Mitra</th>
                        <th class="px-5 py-3">Jenis</th>
                        <th class="px-5 py-3">Telepon</th>
                        <th class="px-5 py-3 text-center">Transaksi</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#eff1ec]">
                    @forelse ($partners as $partner)
                        @php
                            $hasHistory = $partner->transactions_count > 0;
                        @endphp
                        <tr class="transition hover:bg-[#fafbf9]">
                            <td class="px-5 py-3.5 font-mono text-xs font-medium whitespace-nowrap text-[#5c6862]">
                                {{ $partner->code }}
                            </td>
                            <td class="max-w-xs px-5 py-3.5">
                                <div class="font-semibold break-words text-[#1a2b23]">{{ $partner->name }}</div>
                                <div class="mt-0.5 text-xs break-words text-[#7b8781]">{{ $partner->address ?: 'Alamat belum diisi' }}</div>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <x-ui.badge :variant="$partner->type === \App\Enums\PartnerType::Recipient ? 'info' : 'success'">
                                    {{ $partner->type->label() }}
                                </x-ui.badge>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-[#37463f]">{{ $partner->phone ?: '-' }}</td>
                            <td class="px-5 py-3.5 text-center tabular-nums text-[#37463f]">
                                {{ number_format($partner->transactions_count, 0, ',', '.') }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                @if ($partner->is_active)
                                    <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 ring-1 ring-emerald-200 ring-inset">
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-600">
                                        Nonaktif
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <div class="flex items-center justify-end gap-1.5">
                                    <button
                                        type="button"
                                        title="Edit mitra"
                                        data-open-partner-edit
                                        data-action="{{ route('partners.update', $partner) }}"
                                        data-code="{{ $partner->code }}"
                                        data-name="{{ $partner->name }}"
                                        data-type="{{ $partner->type->value }}"
                                        data-phone="{{ $partner->phone }}"
                                        data-address="{{ $partner->address }}"
                                        data-is-active="{{ $partner->is_active ? '1' : '0' }}"
                                        class="inline-flex size-8 cursor-pointer items-center justify-center rounded-lg border border-transparent text-[#5c6862] transition hover:border-[#dce1d8] hover:bg-[#eff1ec] hover:text-[#164b3b]"
                                    >
                                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"
                                            stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z" />
                                        </svg>
                                    </button>

                                    <form
                                        method="POST"
                                        action="{{ route('partners.destroy', $partner) }}"
                                        data-confirm="Hapus mitra &quot;{{ $partner->name }}&quot; secara permanen?"
                                        onsubmit="return confirm(this.dataset.confirm);"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            @disabled($hasHistory)
                                            title="{{ $hasHistory ? 'Sudah ada riwayat transaksi — nonaktifkan lewat tombol Edit' : 'Hapus mitra' }}"
                                            class="inline-flex size-8 cursor-pointer items-center justify-center rounded-lg border border-transparent text-[#5c6862] transition enabled:hover:border-red-200 enabled:hover:bg-red-50 enabled:hover:text-red-600 disabled:cursor-not-allowed disabled:text-[#c2cac5]"
                                        >
                                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"
                                                stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M3 6h18" />
                                                <path d="M8 6V4h8v2" />
                                                <path d="M19 6l-1 14H6L5 6" />
                                            </svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-14 text-center">
                                <p class="text-sm font-medium text-[#1a2b23]">Belum ada mitra ditemukan.</p>
                                <p class="mt-1 text-xs text-[#5c6862]">
                                    Ubah kata kunci pencarian atau klik <strong>+ Tambah Mitra</strong> untuk menambahkan supplier atau pelanggan.
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Footer Pagination --}}
        <div class="flex flex-col gap-3 border-t border-[#eff1ec] px-5 py-3.5 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-xs text-[#5c6862]">
                @if ($partners->total() > 0)
                    Menampilkan <strong>{{ $partners->firstItem() }}-{{ $partners->lastItem() }}</strong>
                    dari <strong>{{ number_format($partners->total(), 0, ',', '.') }}</strong> mitra
                @else
                    Menampilkan 0 mitra
                @endif
            </p>

            <div>
                {{ $partners->onEachSide(1)->links() }}
            </div>
        </div>
    </div>

    {{-- Catatan Bawah --}}
    <div class="mt-4 flex flex-wrap items-center justify-between gap-2 text-xs text-[#7b8781]">
        <span>Mitra yang sudah memiliki riwayat transaksi tidak dapat dihapus permanen.</span>
        <span>Terakhir disinkronkan {{ $lastSynced }}</span>
    </div>

    {{-- Modal Tambah & Edit Mitra --}}
    <x-master-data.partner-modal />
@endsection
