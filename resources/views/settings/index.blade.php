@extends('layouts.app')

@php
    $isGeneral = $tab === 'general';
    $inputClass = 'w-full rounded-xl border border-[#dce1d8] bg-white px-3.5 py-2 text-sm text-[#1a2b23] focus:border-[#164b3b] focus:outline-none focus:ring-2 focus:ring-[#164b3b]/15';
    $labelClass = 'mb-1.5 block text-xs font-semibold text-[#1a2b23]';
@endphp

@section('title', 'Settings')
@section('breadcrumb', $isGeneral ? 'Settings / Umum' : 'Settings / Notifikasi')

@section('content')
    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-[#1a2b23] sm:text-3xl">Settings</h1>
            <p class="mt-1 text-sm text-[#5c6862]">
                {{ $isGeneral
                    ? 'Atur identitas gudang, format tampilan, dan nilai bawaan barang baru.'
                    : 'Atur aktivitas yang memunculkan notifikasi.' }}
            </p>
        </div>

        <button
            type="submit"
            form="settings-form"
            class="shrink-0 cursor-pointer rounded-xl bg-[#164b3b] px-4 py-2 text-sm font-semibold text-white shadow-xs transition hover:bg-[#10382c] active:scale-[0.99]"
        >
            Simpan perubahan
        </button>
    </div>

    <div class="mb-5 flex items-center gap-1 border-b border-[#e3e7e0]">
        @foreach (['general' => 'Umum', 'notifications' => 'Notifikasi'] as $value => $label)
            <a
                href="{{ route('settings.index', $value === 'general' ? [] : ['tab' => $value]) }}"
                class="border-b-2 px-4 py-2.5 text-sm transition {{ $tab === $value ? 'border-[#164b3b] font-semibold text-[#164b3b]' : 'border-transparent font-medium text-[#5c6862] hover:text-[#1a2b23]' }}"
            >
                {{ $label }}
            </a>
        @endforeach
    </div>

    @if ($isGeneral)
        <form id="settings-form" method="POST" action="{{ route('settings.general.update') }}" class="grid items-start gap-6 lg:grid-cols-2">
            @csrf
            @method('PUT')

            <section class="rounded-2xl border border-[#e3e7e0] bg-white p-6">
                <h2 class="text-base font-bold text-[#1a2b23]">Gudang &amp; format</h2>
                <p class="mt-0.5 text-xs text-[#5c6862]">Berlaku untuk seluruh pengguna.</p>

                <div class="mt-5 space-y-4">
                    <div>
                        <label for="warehouse_name" class="{{ $labelClass }}">Nama gudang</label>
                        <input id="warehouse_name" type="text" name="warehouse_name" maxlength="100" required
                            value="{{ old('warehouse_name', $settings['warehouse_name']) }}" class="{{ $inputClass }}">
                    </div>

                    <div>
                        <label for="timezone" class="{{ $labelClass }}">Zona waktu</label>
                        <select id="timezone" name="timezone" class="{{ $inputClass }}">
                            @foreach ($timezones as $zone => $abbreviation)
                                <option value="{{ $zone }}" @selected(old('timezone', $settings['timezone']) === $zone)>
                                    {{ $abbreviation }} ({{ $zone }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="price_decimals" class="{{ $labelClass }}">Format mata uang</label>
                        <select id="price_decimals" name="price_decimals" class="{{ $inputClass }}">
                            <option value="0" @selected((int) old('price_decimals', $settings['price_decimals']) === 0)>Rp 15.000</option>
                            <option value="2" @selected((int) old('price_decimals', $settings['price_decimals']) === 2)>Rp 15.000,00</option>
                        </select>
                        <p class="mt-1 text-[11px] text-[#5c6862]">Dipakai pada harga di Master Data Barang.</p>
                    </div>
                </div>
            </section>

            <section class="rounded-2xl border border-[#e3e7e0] bg-white p-6">
                <h2 class="text-base font-bold text-[#1a2b23]">Nilai bawaan barang baru</h2>
                <p class="mt-0.5 text-xs text-[#5c6862]">Terisi otomatis di form Tambah Barang dan tetap bisa diubah.</p>

                <div class="mt-5 space-y-4">
                    <div>
                        <label for="default_unit" class="{{ $labelClass }}">Satuan</label>
                        <input id="default_unit" type="text" name="default_unit" maxlength="30" required
                            placeholder="unit, pcs, box, rim..."
                            value="{{ old('default_unit', $settings['default_unit']) }}" class="{{ $inputClass }}">
                    </div>

                    <div>
                        <label for="default_min_stock" class="{{ $labelClass }}">Stok minimum</label>
                        <input id="default_min_stock" type="number" step="0.0001" min="0" name="default_min_stock" required
                            value="{{ old('default_min_stock', $settings['default_min_stock']) }}" class="{{ $inputClass }}">
                        <p class="mt-1 text-[11px] text-[#5c6862]">
                            Peringatan muncul saat stok sama dengan atau di bawah angka ini. Barang yang sudah ada tidak berubah.
                        </p>
                    </div>
                </div>
            </section>
        </form>
    @else
        <form id="settings-form" method="POST" action="{{ route('settings.notifications.update') }}">
            @csrf
            @method('PUT')

            <section class="overflow-hidden rounded-2xl border border-[#e3e7e0] bg-white">
                <div class="px-6 py-5">
                    <h2 class="text-base font-bold text-[#1a2b23]">Jenis notifikasi</h2>
                    <p class="mt-0.5 text-xs text-[#5c6862]">Pilih aktivitas yang tampil di daftar notifikasi.</p>
                </div>

                <div class="flex items-center justify-between bg-[#f4f6f2] px-6 py-2.5 text-[11px] font-semibold tracking-wide text-[#5c6862] uppercase">
                    <span>Aktivitas</span>
                    <span>Dalam aplikasi</span>
                </div>

                <ul class="divide-y divide-[#eff1ec]">
                    @foreach ([
                        'notify_low_stock' => ['Stok minimum', 'Barang mencapai batas stok minimum.'],
                        'notify_stock_movement' => ['Pergerakan stok', 'Barang masuk dan keluar yang sudah diposting.'],
                    ] as $name => [$label, $description])
                        <li class="flex items-center justify-between gap-4 px-6 py-4">
                            <div>
                                <p class="text-sm font-semibold text-[#1a2b23]">{{ $label }}</p>
                                <p class="mt-0.5 text-xs text-[#5c6862]">{{ $description }}</p>
                            </div>
                            <x-ui.toggle :name="$name" :label="$label" :checked="$settings[$name]" />
                        </li>
                    @endforeach
                </ul>
            </section>

            <p class="mt-4 rounded-2xl bg-[#e3ece7] px-6 py-4 text-xs text-[#37463f]">
                <strong class="block text-sm text-[#1a2b23]">Low Stock Alert di Dashboard selalu aktif</strong>
                Mematikan notifikasi stok minimum hanya menyembunyikannya dari daftar notifikasi.
            </p>
        </form>
    @endif
@endsection
