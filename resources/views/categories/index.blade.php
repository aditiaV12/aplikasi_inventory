@extends('layouts.app')

@section('title', 'Master Data')
@section('breadcrumb', 'Workspace / Master Data')

@section('header_actions')
    <button
        type="button"
        data-open-category-create
        class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl bg-[#164b3b] px-4 py-2 text-sm font-semibold text-white shadow-xs transition hover:bg-[#10382c] active:scale-[0.99]"
    >
        <span>+ Tambah Kategori</span>
    </button>
@endsection

@section('content')
    @php
        $currentStatus = request('status');
    @endphp

    {{-- Flash Notifications --}}
    @if (session('success'))
        <div class="mb-5 flex items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
            <div class="flex items-center gap-2">
                <span class="size-2 rounded-full bg-emerald-500"></span>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="cursor-pointer text-xs font-semibold text-emerald-700 hover:underline">
                Tutup
            </button>
        </div>
    @endif

    @if (session('error'))
        <div class="mb-5 flex items-center justify-between gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <span>{{ session('error') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="cursor-pointer text-xs font-semibold text-red-700 hover:underline">
                Tutup
            </button>
        </div>
    @endif

    {{-- Page Heading --}}
    <div class="mb-5">
        <h1 class="text-2xl font-bold tracking-tight text-[#1a2b23] sm:text-3xl">Master Data</h1>
        <p class="mt-1 text-sm text-[#5c6862]">Kelola pengelompokan barang untuk memudahkan pencarian dan pelaporan stok.</p>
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
            class="border-b-2 border-[#164b3b] px-4 py-2.5 text-sm font-semibold text-[#164b3b]"
        >
            Kategori
        </a>
        <a
            href="{{ Route::has('partners.index') ? route('partners.index') : '#' }}"
            class="border-b-2 border-transparent px-4 py-2.5 text-sm font-medium text-[#5c6862] transition hover:text-[#1a2b23]"
        >
            Mitra
        </a>
    </div>

    {{-- 3 Summary Pills --}}
    <div class="mb-5 flex flex-wrap items-center gap-2.5">
        <a
            href="{{ route('categories.index') }}"
            class="inline-flex items-center gap-2 rounded-full border px-3.5 py-1.5 text-xs font-medium transition {{ ! $currentStatus ? 'border-[#164b3b] bg-[#164b3b] text-white' : 'border-[#dce1d8] bg-white text-[#1a2b23] hover:bg-[#f4f6f2]' }}"
        >
            <span>Semua kategori</span>
            <strong class="font-bold">{{ number_format($summary['total'], 0, ',', '.') }}</strong>
        </a>

        <a
            href="{{ route('categories.index', ['status' => 'active']) }}"
            class="inline-flex items-center gap-2 rounded-full border px-3.5 py-1.5 text-xs font-medium transition {{ $currentStatus === 'active' ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-[#dce1d8] bg-white text-[#1a2b23] hover:bg-[#f4f6f2]' }}"
        >
            <span class="size-1.5 rounded-full {{ $currentStatus === 'active' ? 'bg-white' : 'bg-emerald-500' }}"></span>
            <span>Aktif</span>
            <strong class="font-bold">{{ number_format($summary['active'], 0, ',', '.') }}</strong>
        </a>

        <a
            href="{{ route('categories.index', ['status' => 'inactive']) }}"
            class="inline-flex items-center gap-2 rounded-full border px-3.5 py-1.5 text-xs font-medium transition {{ $currentStatus === 'inactive' ? 'border-slate-600 bg-slate-600 text-white' : 'border-[#dce1d8] bg-white text-[#1a2b23] hover:bg-[#f4f6f2]' }}"
        >
            <span class="size-1.5 rounded-full {{ $currentStatus === 'inactive' ? 'bg-white' : 'bg-slate-400' }}"></span>
            <span>Nonaktif</span>
            <strong class="font-bold">{{ number_format($summary['inactive'], 0, ',', '.') }}</strong>
        </a>
    </div>

    {{-- Card Utama Tabel Kategori --}}
    <div class="overflow-hidden rounded-2xl border border-[#e3e7e0] bg-white shadow-xs">
        {{-- Toolbar Pencarian & Filter Status --}}
        <div class="flex flex-col gap-3 border-b border-[#eff1ec] px-5 py-4 lg:flex-row lg:items-center lg:justify-between">
            <form method="GET" action="{{ route('categories.index') }}" class="flex flex-1 flex-col gap-2.5 sm:flex-row sm:items-center">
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
                        placeholder="Cari nama atau deskripsi kategori..."
                        class="w-full rounded-xl border border-[#dce1d8] bg-white py-2 pr-3 pl-9 text-sm text-[#1a2b23] placeholder:text-[#98a29d] focus:border-[#164b3b] focus:outline-none focus:ring-2 focus:ring-[#164b3b]/15"
                    >
                </div>

                <select
                    name="status"
                    onchange="this.form.submit()"
                    class="rounded-xl border border-[#dce1d8] bg-white px-3.5 py-2 text-sm text-[#1a2b23] focus:border-[#164b3b] focus:outline-none focus:ring-2 focus:ring-[#164b3b]/15"
                >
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

                @if (request()->hasAny(['search', 'status']))
                    <a
                        href="{{ route('categories.index') }}"
                        class="px-2 py-2 text-xs font-semibold text-[#5c6862] transition hover:text-[#1a2b23] hover:underline"
                    >
                        Reset
                    </a>
                @endif
            </form>
        </div>

        {{-- Tabel Kategori --}}
        <div class="overflow-x-auto">
            <table class="w-full min-w-[680px] text-left text-sm">
                <thead class="border-b border-[#eff1ec] bg-[#fafbf9] text-[11px] font-semibold tracking-wide text-[#5c6862] uppercase">
                    <tr>
                        <th class="px-5 py-3">ID</th>
                        <th class="px-5 py-3">Nama Kategori</th>
                        <th class="px-5 py-3">Deskripsi</th>
                        <th class="px-5 py-3 text-center">Jumlah Barang</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#eff1ec]">
                    @forelse ($categories as $category)
                        @php
                            $catCode = 'CAT-' . str_pad((string) $category->id, 3, '0', STR_PAD_LEFT);
                            $hasProducts = $category->products_count > 0;
                        @endphp
                        <tr class="transition hover:bg-[#fafbf9]">
                            <td class="whitespace-nowrap px-5 py-3.5 font-mono text-xs font-medium text-[#5c6862]">
                                {{ $catCode }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 font-semibold text-[#1a2b23]">
                                {{ $category->name }}
                            </td>
                            <td class="max-w-xs px-5 py-3.5 text-[#5c6862]">
                                {{ $category->description ?: '-' }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-center">
                                @if ($hasProducts)
                                    <a
                                        href="{{ route('products.index', ['category_id' => $category->id]) }}"
                                        class="inline-flex items-center rounded-full bg-[#f4f6f2] px-2.5 py-0.5 text-xs font-semibold text-[#164b3b] transition hover:bg-[#e3ece7]"
                                    >
                                        {{ number_format($category->products_count, 0, ',', '.') }} barang
                                    </a>
                                @else
                                    <span class="text-xs text-[#98a29d]">0 barang</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5">
                                @if ($category->is_active)
                                    <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 ring-1 ring-emerald-200 ring-inset">
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-600">
                                        Nonaktif
                                    </span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5">
                                <div class="flex items-center justify-end gap-1.5">
                                    <button
                                        type="button"
                                        title="Edit kategori"
                                        data-open-category-edit
                                        data-action="{{ route('categories.update', $category) }}"
                                        data-name="{{ $category->name }}"
                                        data-description="{{ $category->description }}"
                                        data-is-active="{{ $category->is_active ? '1' : '0' }}"
                                        class="inline-flex size-8 cursor-pointer items-center justify-center rounded-lg border border-transparent text-[#5c6862] transition hover:border-[#dce1d8] hover:bg-[#eff1ec] hover:text-[#164b3b]"
                                    >
                                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"
                                            stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z" />
                                        </svg>
                                    </button>

                                    @if ($hasProducts)
                                        <button
                                            type="button"
                                            disabled
                                            title="Masih digunakan oleh barang — nonaktifkan lewat tombol Edit"
                                            class="inline-flex size-8 cursor-not-allowed items-center justify-center rounded-lg text-[#c2cac5]"
                                        >
                                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"
                                                stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M3 6h18" />
                                                <path d="M8 6V4h8v2" />
                                                <path d="M19 6l-1 14H6L5 6" />
                                            </svg>
                                        </button>
                                    @else
                                        <form
                                            method="POST"
                                            action="{{ route('categories.destroy', $category) }}"
                                            data-confirm="Hapus kategori &quot;{{ $category->name }}&quot; secara permanen?"
                                            onsubmit="return confirm(this.dataset.confirm);"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                title="Hapus kategori"
                                                class="inline-flex size-8 cursor-pointer items-center justify-center rounded-lg border border-transparent text-[#5c6862] transition hover:border-red-200 hover:bg-red-50 hover:text-red-600"
                                            >
                                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"
                                                    stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M3 6h18" />
                                                    <path d="M8 6V4h8v2" />
                                                    <path d="M19 6l-1 14H6L5 6" />
                                                </svg>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-14 text-center">
                                <p class="text-sm font-medium text-[#1a2b23]">Belum ada kategori ditemukan.</p>
                                <p class="mt-1 text-xs text-[#5c6862]">
                                    Klik <strong>+ Tambah Kategori</strong> untuk menambahkan kategori barang pertama.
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
                @if ($categories->total() > 0)
                    Menampilkan <strong>{{ $categories->firstItem() }}-{{ $categories->lastItem() }}</strong>
                    dari <strong>{{ number_format($categories->total(), 0, ',', '.') }}</strong> kategori
                @else
                    Menampilkan 0 kategori
                @endif
            </p>

            <div>
                {{ $categories->onEachSide(1)->links() }}
            </div>
        </div>
    </div>

    {{-- Catatan Bawah --}}
    <div class="mt-4 flex flex-wrap items-center justify-between gap-2 text-xs text-[#7b8781]">
        <span>Kategori yang masih terhubung dengan barang tidak dapat dihapus permanen.</span>
        <span>Terakhir disinkronkan {{ $lastSynced }}</span>
    </div>

    {{-- Modal Tambah & Edit Kategori --}}
    <x-master-data.category-modal />
@endsection
