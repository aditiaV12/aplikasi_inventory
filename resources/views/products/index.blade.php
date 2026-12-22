@extends('layouts.app')

@section('title', 'Master Data')
@section('breadcrumb', 'Workspace / Master Data')

@section('header_actions')
    <button
        type="button"
        data-open-product-create
        class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl bg-[#164b3b] px-4 py-2 text-sm font-semibold text-white shadow-xs transition hover:bg-[#10382c] active:scale-[0.99]"
    >
        <span>+ Add New Item</span>
    </button>
@endsection

@section('content')
    @php
        $currentFilter = request('filter');
        $cleanNumber = function ($val): string {
            $num = (float) $val;
            $decimals = fmod($num, 1.0) === 0.0 ? 0 : 2;
            return number_format($num, $decimals, ',', '.');
        };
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
        <p class="mt-1 text-sm text-[#5c6862]">Satu daftar untuk seluruh barang dan persediaan Anda.</p>
    </div>

    {{-- Tab 3 Entitas Master Data: Barang, Kategori, Mitra --}}
    <div class="mb-5 flex items-center gap-1 border-b border-[#e3e7e0]">
        <a
            href="{{ route('products.index') }}"
            class="border-b-2 border-[#164b3b] px-4 py-2.5 text-sm font-semibold text-[#164b3b]"
        >
            Barang
        </a>
        <a
            href="{{ Route::has('categories.index') ? route('categories.index') : '#' }}"
            class="border-b-2 border-transparent px-4 py-2.5 text-sm font-medium text-[#5c6862] transition hover:text-[#1a2b23]"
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
            href="{{ route('products.index') }}"
            class="inline-flex items-center gap-2 rounded-full border px-3.5 py-1.5 text-xs font-medium transition {{ ! $currentFilter ? 'border-[#164b3b] bg-[#164b3b] text-white' : 'border-[#dce1d8] bg-white text-[#1a2b23] hover:bg-[#f4f6f2]' }}"
        >
            <span>Semua barang</span>
            <strong class="font-bold">{{ number_format($summary['total'], 0, ',', '.') }}</strong>
        </a>

        <a
            href="{{ route('products.index', ['filter' => 'low_stock']) }}"
            class="inline-flex items-center gap-2 rounded-full border px-3.5 py-1.5 text-xs font-medium transition {{ $currentFilter === 'low_stock' ? 'border-amber-500 bg-amber-500 text-white' : 'border-[#dce1d8] bg-white text-[#1a2b23] hover:bg-[#f4f6f2]' }}"
        >
            <span class="size-1.5 rounded-full {{ $currentFilter === 'low_stock' ? 'bg-white' : 'bg-amber-500' }}"></span>
            <span>Stok rendah</span>
            <strong class="font-bold">{{ number_format($summary['low_stock'], 0, ',', '.') }}</strong>
        </a>

        <a
            href="{{ Route::has('categories.index') ? route('categories.index') : '#' }}"
            class="inline-flex items-center gap-1.5 rounded-full border border-[#dce1d8] bg-white px-3.5 py-1.5 text-xs font-medium text-[#1a2b23] transition hover:bg-[#f4f6f2]"
        >
            <strong class="font-bold">{{ number_format($summary['categories'], 0, ',', '.') }}</strong>
            <span>kategori</span>
        </a>
    </div>

    {{-- Card Utama Tabel Barang --}}
    <div class="overflow-hidden rounded-2xl border border-[#e3e7e0] bg-white shadow-xs">
        {{-- Toolbar Pencarian, Filter Kategori & Export --}}
        <div class="flex flex-col gap-3 border-b border-[#eff1ec] px-5 py-4 lg:flex-row lg:items-center lg:justify-between">
            <form method="GET" action="{{ route('products.index') }}" class="flex flex-1 flex-col gap-2.5 sm:flex-row sm:items-center">
                @if ($currentFilter)
                    <input type="hidden" name="filter" value="{{ $currentFilter }}">
                @endif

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
                        placeholder="Cari nama, SKU, atau barcode..."
                        class="w-full rounded-xl border border-[#dce1d8] bg-white py-2 pr-3 pl-9 text-sm text-[#1a2b23] placeholder:text-[#98a29d] focus:border-[#164b3b] focus:outline-none focus:ring-2 focus:ring-[#164b3b]/15"
                    >
                </div>

                <select
                    name="category_id"
                    onchange="this.form.submit()"
                    class="rounded-xl border border-[#dce1d8] bg-white py-2 pr-9 pl-3.5 text-sm text-[#1a2b23] focus:border-[#164b3b] focus:outline-none focus:ring-2 focus:ring-[#164b3b]/15"
                >
                    <option value="">Semua kategori</option>
                    @foreach ($filterCategories as $category)
                        <option value="{{ $category->id }}" @selected((string) request('category_id') === (string) $category->id)>
                            {{ $category->name }}{{ $category->is_active ? '' : ' (nonaktif)' }}
                        </option>
                    @endforeach
                </select>

                <button
                    type="submit"
                    class="cursor-pointer rounded-xl border border-[#dce1d8] bg-[#f4f6f2] px-4 py-2 text-sm font-semibold text-[#1a2b23] transition hover:bg-[#e8ece4]"
                >
                    Cari
                </button>

                @if (request()->hasAny(['search', 'category_id', 'filter']))
                    <a
                        href="{{ route('products.index') }}"
                        class="px-2 py-2 text-xs font-semibold text-[#5c6862] transition hover:text-[#1a2b23] hover:underline"
                    >
                        Reset
                    </a>
                @endif
            </form>

            <a
                href="{{ route('products.export', request()->only(['search', 'category_id', 'filter'])) }}"
                class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-[#dce1d8] bg-white px-4 py-2 text-sm font-semibold text-[#1a2b23] transition hover:bg-[#f4f6f2]"
            >
                <svg class="size-4 text-[#5c6862]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                    stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                    <polyline points="7 10 12 15 17 10" />
                    <line x1="12" x2="12" y1="15" y2="3" />
                </svg>
                <span>Export</span>
            </a>
        </div>

        {{-- Tabel Barang --}}
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-sm">
                <thead class="border-b border-[#eff1ec] bg-[#fafbf9] text-[11px] font-semibold tracking-wide text-[#5c6862] uppercase">
                    <tr>
                        <th class="px-5 py-3">ID</th>
                        <th class="px-5 py-3">Item Name</th>
                        <th class="px-5 py-3">Category</th>
                        <th class="px-5 py-3 text-right">Price</th>
                        <th class="px-5 py-3">Stock</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#eff1ec]">
                    @forelse ($products as $product)
                        @php
                            $itemCode = 'ITM-' . str_pad((string) $product->id, 3, '0', STR_PAD_LEFT);
                            $isLowStock = $product->is_active && (float) $product->stock <= (float) $product->min_stock;
                            $hasHistory = $product->transaction_items_count > 0;
                        @endphp
                        <tr class="transition hover:bg-[#fafbf9]">
                            <td class="whitespace-nowrap px-5 py-3.5 font-mono text-xs font-medium text-[#5c6862]">
                                {{ $itemCode }}
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="font-semibold text-[#1a2b23]">{{ $product->name }}</div>
                                <div class="mt-0.5 text-xs text-[#7b8781]">
                                    {{ $product->sku }}
                                    @if ($product->rack_location)
                                        <span>· Rak {{ $product->rack_location }}</span>
                                    @endif
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-[#37463f]">
                                {{ $product->category?->name ?? '-' }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-right font-medium text-[#1a2b23]">
                                {{ $settings->formatPrice($product->avg_unit_cost) }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5">
                                <div class="flex items-center gap-2.5">
                                    <span class="font-bold text-[#1a2b23]">
                                        {{ $cleanNumber($product->stock) }}
                                    </span>
                                    @if (! $product->is_active)
                                        <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-600">
                                            Nonaktif
                                        </span>
                                    @elseif ($isLowStock)
                                        <span class="inline-flex items-center rounded-full bg-rose-50 px-2.5 py-0.5 text-[11px] font-semibold text-rose-700 ring-1 ring-rose-200 ring-inset">
                                            Low stock
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 ring-1 ring-emerald-200 ring-inset">
                                            Tersedia
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5">
                                <div class="flex items-center justify-end gap-1.5">
                                    <button
                                        type="button"
                                        title="Edit barang"
                                        data-open-product-edit
                                        data-action="{{ route('products.update', $product) }}"
                                        data-name="{{ $product->name }}"
                                        data-sku="{{ $product->sku }}"
                                        data-category-id="{{ $product->category_id }}"
                                        data-unit="{{ $product->unit }}"
                                        data-barcode="{{ $product->barcode }}"
                                        data-rack-location="{{ $product->rack_location }}"
                                        data-min-stock="{{ (float) $product->min_stock }}"
                                        data-target-stock="{{ $product->target_stock !== null ? (float) $product->target_stock : '' }}"
                                        data-description="{{ $product->description }}"
                                        data-is-active="{{ $product->is_active ? '1' : '0' }}"
                                        data-stock="{{ (float) $product->stock }}"
                                        data-avg-cost="{{ (float) $product->avg_unit_cost }}"
                                        class="inline-flex size-8 cursor-pointer items-center justify-center rounded-lg border border-transparent text-[#5c6862] transition hover:border-[#dce1d8] hover:bg-[#eff1ec] hover:text-[#164b3b]"
                                    >
                                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"
                                            stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z" />
                                        </svg>
                                    </button>

                                    @if ($hasHistory)
                                        <button
                                            type="button"
                                            disabled
                                            title="Sudah ada riwayat transaksi — nonaktifkan lewat tombol Edit"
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
                                            action="{{ route('products.destroy', $product) }}"
                                            onsubmit="return confirm('Hapus barang {{ addslashes($product->name) }} secara permanen?');"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                title="Hapus barang"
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
                                <p class="text-sm font-medium text-[#1a2b23]">Belum ada barang ditemukan.</p>
                                <p class="mt-1 text-xs text-[#5c6862]">
                                    Ubah kata kunci pencarian atau klik <strong>+ Add New Item</strong> untuk menambahkan barang pertama.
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
                @if ($products->total() > 0)
                    Menampilkan <strong>{{ $products->firstItem() }}-{{ $products->lastItem() }}</strong>
                    dari <strong>{{ number_format($products->total(), 0, ',', '.') }}</strong> barang
                @else
                    Menampilkan 0 barang
                @endif
            </p>

            <div>
                {{ $products->onEachSide(1)->links() }}
            </div>
        </div>
    </div>

    {{-- Catatan Bawah --}}
    <div class="mt-4 flex flex-wrap items-center justify-between gap-2 text-xs text-[#7b8781]">
        <div class="flex items-center gap-4">
            <span>Harga dalam Rupiah (IDR)</span>
            <span>Stok dalam unit masing-masing barang</span>
        </div>
        <span>Terakhir disinkronkan {{ $lastSynced }}</span>
    </div>

    {{-- Modal Tambah & Edit Barang --}}
    <x-master-data.form-modal :categories="$categories" />
@endsection
