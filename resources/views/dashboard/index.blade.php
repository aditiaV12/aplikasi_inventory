@extends('layouts.app')

@section('title', 'Dashboard')
@section('breadcrumb', 'Dashboard')

@section('header_actions')
    <button
        type="button"
        data-open-modal="movement-modal"
        class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl bg-[#164b3b] px-4 py-2 text-sm font-semibold text-white shadow-xs transition hover:bg-[#10382c] active:scale-[0.99]"
    >
        <span>+ Catat pergerakan</span>
    </button>
@endsection

@section('content')
    @php
        $nowWib = \Carbon\Carbon::now('Asia/Jakarta');
        $hour = (int) $nowWib->format('H');
        $greeting = match (true) {
            $hour >= 4 && $hour < 11 => 'Selamat pagi',
            $hour >= 11 && $hour < 15 => 'Selamat siang',
            $hour >= 15 && $hour < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };

        $firstName = \Illuminate\Support\Str::before(auth()->user()?->name ?? 'Pengguna', ' ');
        $updatedLabel = $lastUpdated ?? 'hari ini, ' . $nowWib->format('H:i') . ' WIB';

        // Preview data sementara — otomatis terganti saat DashboardController mengirim variabel asli
        $kpi = $stats ?? [
            'total_items' => '1.248',
            'total_items_meta' => '+48 item bulan ini',
            'stock_in' => '248',
            'stock_in_meta' => '+12,8% dari bulan lalu',
            'stock_out' => '186',
            'stock_out_meta' => '+8,2% dari bulan lalu',
            'categories' => '12',
            'categories_meta' => 'Semua kategori aktif',
        ];

        $activities = collect($recentActivities ?? [
            ['type' => 'in',  'title' => 'Stok masuk Wireless Mouse',      'actor' => 'Andi Pratama', 'reference' => 'PO-2026-084', 'quantity' => 50, 'unit' => 'unit', 'time' => '09:42'],
            ['type' => 'out', 'title' => 'Stok keluar Buku Catatan A5',    'actor' => 'Rina Putri',   'reference' => 'SO-2026-128', 'quantity' => 24, 'unit' => 'unit', 'time' => '09:18'],
            ['type' => 'in',  'title' => 'Stok masuk Kopi Arabika 250 g',  'actor' => 'Andi Pratama', 'reference' => 'PO-2026-083', 'quantity' => 8,  'unit' => 'unit', 'time' => '08:56'],
            ['type' => 'out', 'title' => 'Stok keluar Kertas A4 80 gsm',   'actor' => 'Rina Putri',   'reference' => 'SO-2026-127', 'quantity' => 15, 'unit' => 'unit', 'time' => '08:31'],
            ['type' => 'in',  'title' => 'Stok masuk Kabel USB-C',         'actor' => 'Andi Pratama', 'reference' => 'PO-2026-082', 'quantity' => 40, 'unit' => 'unit', 'time' => '08:10'],
        ]);

        $lowStocks = collect($lowStockItems ?? [
            ['name' => 'Kopi Arabika 250 g',   'category' => 'Konsumsi',   'current_stock' => 8,  'min_stock' => 20, 'unit' => 'unit'],
            ['name' => 'Kertas A4 80 gsm',     'category' => 'Alat tulis', 'current_stock' => 12, 'min_stock' => 25, 'unit' => 'unit'],
            ['name' => 'Tinta Printer Hitam',  'category' => 'Elektronik', 'current_stock' => 5,  'min_stock' => 15, 'unit' => 'unit'],
        ]);
    @endphp

    {{-- Flash Message Sukses --}}
    @if (session('success'))
        <div class="mb-5 flex items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
            <div class="flex items-center gap-2">
                <span class="size-2 rounded-full bg-emerald-500"></span>
                <span>{{ session('success') }}</span>
            </div>
            <button
                type="button"
                onclick="this.parentElement.remove()"
                class="cursor-pointer text-xs font-semibold text-emerald-700 hover:underline"
            >
                Tutup
            </button>
        </div>
    @endif

    {{-- Greeting Header --}}
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-[#1a2b23] sm:text-3xl">
                {{ $greeting }}, {{ $firstName }}
            </h1>
            <p class="mt-1 text-sm text-[#5c6862]">
                Berikut ringkasan inventaris gudang Anda hari ini.
            </p>
        </div>

        <p class="inline-flex items-center gap-2 text-xs text-[#5c6862]">
            <span class="size-2 rounded-full bg-emerald-500"></span>
            <span>Data diperbarui {{ $updatedLabel }}</span>
        </p>
    </div>

    {{-- 4 Kartu KPI --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-dashboard.stat-card
            label="Total Items"
            :value="data_get($kpi, 'total_items', 0)"
            :meta="data_get($kpi, 'total_items_meta')"
            meta-tone="success"
            :href="Route::has('products.index') ? route('products.index') : null"
        >
            <x-slot:icon>
                <svg class="size-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"
                    stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z" />
                    <path d="m3.3 7 8.7 5 8.7-5" />
                    <path d="M12 22V12" />
                </svg>
            </x-slot:icon>
        </x-dashboard.stat-card>

        <x-dashboard.stat-card
            label="Stock In"
            :value="data_get($kpi, 'stock_in', 0)"
            :meta="data_get($kpi, 'stock_in_meta')"
            meta-tone="success"
            tone="success"
            :href="Route::has('transactions.index') ? route('transactions.index') : null"
        >
            <x-slot:icon>
                <svg class="size-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"
                    stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 3v12" />
                    <path d="m7 10 5 5 5-5" />
                    <path d="M5 20h14" />
                </svg>
            </x-slot:icon>
        </x-dashboard.stat-card>

        <x-dashboard.stat-card
            label="Stock Out"
            :value="data_get($kpi, 'stock_out', 0)"
            :meta="data_get($kpi, 'stock_out_meta')"
            meta-tone="danger"
            tone="danger"
            :href="Route::has('transactions.index') ? route('transactions.index') : null"
        >
            <x-slot:icon>
                <svg class="size-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"
                    stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 17V5" />
                    <path d="m7 10 5-5 5 5" />
                    <path d="M5 20h14" />
                </svg>
            </x-slot:icon>
        </x-dashboard.stat-card>

        <x-dashboard.stat-card
            label="Categories"
            :value="data_get($kpi, 'categories', 0)"
            :meta="data_get($kpi, 'categories_meta')"
            :href="Route::has('categories.index') ? route('categories.index') : null"
        >
            <x-slot:icon>
                <svg class="size-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"
                    stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12.586 2.586A2 2 0 0 0 11.172 2H4a2 2 0 0 0-2 2v7.172a2 2 0 0 0 .586 1.414l8.704 8.704a2.426 2.426 0 0 0 3.42 0l6.58-6.58a2.426 2.426 0 0 0 0-3.42z" />
                    <circle cx="7.5" cy="7.5" r=".5" fill="currentColor" />
                </svg>
            </x-slot:icon>
        </x-dashboard.stat-card>
    </div>

    {{-- Grid Utama: Recent Activities & Low Stock Alert --}}
    <div class="mt-6 grid gap-6 xl:grid-cols-12">
        <x-dashboard.section-card
            class="xl:col-span-7"
            title="Recent Activities"
            subtitle="Pergerakan terbaru di gudang Anda."
            action-label="Lihat semua"
            :action-href="Route::has('transactions.index') ? route('transactions.index') : '#'"
        >
            @if ($activities->isNotEmpty())
                <ul class="divide-y divide-[#eff1ec]">
                    @foreach ($activities as $activity)
                        <x-dashboard.activity-item
                            :type="data_get($activity, 'type', 'in')"
                            :title="data_get($activity, 'title', '-')"
                            :actor="data_get($activity, 'actor')"
                            :reference="data_get($activity, 'reference')"
                            :quantity="data_get($activity, 'quantity', 0)"
                            :unit="data_get($activity, 'unit', 'unit')"
                            :time="data_get($activity, 'time')"
                        />
                    @endforeach
                </ul>
            @else
                <div class="px-6 py-12 text-center text-sm text-[#5c6862]">
                    Belum ada pergerakan stok tercatat.
                </div>
            @endif
        </x-dashboard.section-card>

        <x-dashboard.section-card
            class="xl:col-span-5"
            title="Low Stock Alert"
            subtitle="Segera restok agar operasional tetap lancar."
        >
            <x-slot:badge>
                <x-ui.badge variant="warning" :dot="true">
                    {{ $lowStocks->count() }} items
                </x-ui.badge>
            </x-slot:badge>

            @if ($lowStocks->isNotEmpty())
                <ul class="divide-y divide-[#eff1ec]">
                    @foreach ($lowStocks as $item)
                        <x-dashboard.low-stock-item
                            :name="data_get($item, 'name', '-')"
                            :category="data_get($item, 'category', 'Umum')"
                            :current-stock="data_get($item, 'current_stock', 0)"
                            :min-stock="data_get($item, 'min_stock', 0)"
                            :unit="data_get($item, 'unit', 'unit')"
                            :href="data_get($item, 'href')"
                        />
                    @endforeach
                </ul>
            @else
                <div class="px-6 py-12 text-center text-sm text-[#5c6862]">
                    Semua stok berada di atas batas minimum.
                </div>
            @endif

            <x-slot:footer>
                <a href="{{ Route::has('products.index') ? route('products.index', ['filter' => 'low_stock']) : '#' }}"
                    class="inline-flex items-center gap-1.5 text-sm font-semibold text-[#164b3b] transition hover:text-[#10382c] hover:underline">
                    <span>Lihat semua stok rendah</span>
                    <span aria-hidden="true">&rarr;</span>
                </a>
            </x-slot:footer>
        </x-dashboard.section-card>
    </div>

    {{-- Banner Operasional Bawah --}}
    <x-dashboard.hero-banner
        class="mt-6"
        title="Inventaris terkendali, bisnis terus berjalan."
        description="Catat pergerakan barang hari ini untuk menjaga stok selalu akurat."
        action-label="+ Catat pergerakan"
        action-href="#catat-pergerakan"
    />

    {{-- Modal Catat Pergerakan Stok --}}
    <x-transactions.movement-modal
        :products="$products ?? collect()"
        :partners="$partners ?? collect()"
    />
@endsection
