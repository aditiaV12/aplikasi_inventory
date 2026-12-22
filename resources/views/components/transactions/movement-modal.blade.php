@props([
    'products' => collect(),
    'partners' => collect(),
    'id' => 'movement-modal',
    'action' => null,
])

@php
    $formAction = $action ?? (Route::has('transactions.store') ? route('transactions.store') : '#');
    $movementErrors = $errors->getBag('movement');
    $shouldAutoOpen = $movementErrors->any() || request()->boolean('open_movement');

    $selectedType = old('type', 'in');
    $selectedActionMode = old('action_mode', 'post');
    $selectedPartnerId = (string) old('partner_id', '');
    $transactionDate = old('transaction_date', app(\App\Services\InventorySettings::class)->now()->toDateString());
    $idempotencyKey = old('idempotency_key', (string) \Illuminate\Support\Str::uuid());

    $initialItems = old('items', [
        [
            'product_id' => '',
            'direction' => 'in',
            'quantity' => '',
            'unit_cost' => '',
            'notes' => '',
        ],
    ]);

    if (! is_array($initialItems) || empty($initialItems)) {
        $initialItems = [
            ['product_id' => '', 'direction' => 'in', 'quantity' => '', 'unit_cost' => '', 'notes' => ''],
        ];
    }

    $initialItems = array_values($initialItems);
@endphp

<div
    id="{{ $id }}"
    role="dialog"
    aria-modal="true"
    aria-labelledby="{{ $id }}-title"
    class="fixed inset-0 z-50 {{ $shouldAutoOpen ? 'flex' : 'hidden' }} items-center justify-center p-4 sm:p-6"
>
    {{-- Backdrop --}}
    <div
        data-modal-backdrop
        class="fixed inset-0 bg-[#1a2b23]/55 backdrop-blur-[2px] transition-opacity"
    ></div>

    {{-- Panel Modal --}}
    <div class="relative z-10 flex max-h-[90vh] w-full max-w-3xl flex-col overflow-hidden rounded-2xl border border-[#e3e7e0] bg-white shadow-2xl">
        {{-- Header --}}
        <div class="flex items-start justify-between gap-4 border-b border-[#eff1ec] px-6 py-4">
            <div>
                <h2 id="{{ $id }}-title" class="text-lg font-bold tracking-tight text-[#1a2b23]">
                    Catat Pergerakan Stok
                </h2>
                <p class="mt-0.5 text-xs text-[#5c6862]">
                    Stok dan harga rata-rata produk dihitung otomatis saat transaksi di-post.
                </p>
            </div>
            <button
                type="button"
                data-close-modal="{{ $id }}"
                class="inline-flex size-8 items-center justify-center rounded-lg text-[#5c6862] transition hover:bg-[#eff1ec] hover:text-[#1a2b23]"
                aria-label="Tutup modal"
            >
                <svg class="size-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                    stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 6 6 18" />
                    <path d="m6 6 12 12" />
                </svg>
            </button>
        </div>

        {{-- Form --}}
        <form
            id="{{ $id }}-form"
            action="{{ $formAction }}"
            method="POST"
            enctype="multipart/form-data"
            class="flex min-h-0 flex-1 flex-col"
        >
            @csrf
            <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">

            {{-- Body (Scrollable) --}}
            <div class="min-h-0 flex-1 space-y-5 overflow-y-auto px-6 py-5">
                @if ($movementErrors->any())
                    <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                        <p class="font-semibold">Transaksi belum dapat disimpan:</p>
                        <ul class="mt-1 list-inside list-disc space-y-0.5 text-xs">
                            @foreach ($movementErrors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{-- Jenis Pergerakan & Tanggal --}}
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="{{ $id }}-type" class="mb-1.5 block text-xs font-semibold text-[#1a2b23]">
                            Jenis Pergerakan <span class="text-red-600">*</span>
                        </label>
                        <select
                            id="{{ $id }}-type"
                            name="type"
                            required
                            class="w-full rounded-xl border border-[#dce1d8] bg-white px-3.5 py-2.5 text-sm text-[#1a2b23] transition focus:border-[#164b3b] focus:outline-none focus:ring-2 focus:ring-[#164b3b]/15"
                        >
                            <option value="in" @selected($selectedType === 'in')>Stok Masuk (in)</option>
                            <option value="out" @selected($selectedType === 'out')>Stok Keluar (out)</option>
                            <option value="opening" @selected($selectedType === 'opening')>Stok Awal (opening)</option>
                            <option value="adjustment" @selected($selectedType === 'adjustment')>Penyesuaian (adjustment)</option>
                        </select>
                    </div>

                    <div>
                        <label for="{{ $id }}-date" class="mb-1.5 block text-xs font-semibold text-[#1a2b23]">
                            Tanggal Transaksi <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="{{ $id }}-date"
                            type="date"
                            name="transaction_date"
                            value="{{ $transactionDate }}"
                            required
                            class="w-full rounded-xl border border-[#dce1d8] bg-white px-3.5 py-2.5 text-sm text-[#1a2b23] transition focus:border-[#164b3b] focus:outline-none focus:ring-2 focus:ring-[#164b3b]/15"
                        >
                    </div>
                </div>

                {{-- Partner & No Referensi --}}
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="{{ $id }}-partner" class="mb-1.5 block text-xs font-semibold text-[#1a2b23]">
                            Partner (Supplier / Penerima)
                        </label>
                        <select
                            id="{{ $id }}-partner"
                            name="partner_id"
                            class="w-full rounded-xl border border-[#dce1d8] bg-white px-3.5 py-2.5 text-sm text-[#1a2b23] transition focus:border-[#164b3b] focus:outline-none focus:ring-2 focus:ring-[#164b3b]/15"
                        >
                            <option value="">— Tanpa partner —</option>
                            @foreach ($partners as $partner)
                                @php
                                    $pType = $partner->type instanceof \BackedEnum ? $partner->type->value : $partner->type;
                                @endphp
                                <option
                                    value="{{ $partner->id }}"
                                    data-type="{{ $pType }}"
                                    @selected($selectedPartnerId === (string) $partner->id)
                                >
                                    {{ $partner->name }} ({{ $partner->code }} · {{ $partner->type->label() }})
                                </option>
                            @endforeach
                        </select>
                        <p data-partner-hint class="mt-1 text-[11px] text-[#5c6862]">
                            Menampilkan supplier dan both.
                        </p>
                    </div>

                    <div>
                        <label for="{{ $id }}-reference" class="mb-1.5 block text-xs font-semibold text-[#1a2b23]">
                            No. Referensi (PO / SO / SJ)
                        </label>
                        <input
                            id="{{ $id }}-reference"
                            type="text"
                            name="reference_no"
                            value="{{ old('reference_no') }}"
                            maxlength="100"
                            placeholder="Contoh: PO-2026-085"
                            class="w-full rounded-xl border border-[#dce1d8] bg-white px-3.5 py-2.5 text-sm text-[#1a2b23] placeholder:text-[#98a29d] transition focus:border-[#164b3b] focus:outline-none focus:ring-2 focus:ring-[#164b3b]/15"
                        >
                    </div>
                </div>

                {{-- Daftar Barang (Repeater) --}}
                <div>
                    <div class="mb-2 flex items-center justify-between gap-2">
                        <div>
                            <h3 class="text-xs font-semibold text-[#1a2b23]">
                                Daftar Barang <span class="text-red-600">*</span>
                            </h3>
                            <p data-cost-hint class="text-[11px] text-[#5c6862]">
                                Masukkan harga satuan per barang untuk menghitung rata-rata biaya.
                            </p>
                        </div>
                        <button
                            type="button"
                            data-add-row
                            class="inline-flex items-center gap-1 rounded-lg border border-[#164b3b]/25 bg-[#f2f6f4] px-3 py-1.5 text-xs font-semibold text-[#164b3b] transition hover:bg-[#e5eee9]"
                        >
                            <span>+ Tambah barang</span>
                        </button>
                    </div>

                    @if ($products->isEmpty())
                        <div class="mb-2 rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs text-amber-800">
                            Belum ada produk aktif. Tambahkan data produk terlebih dahulu agar dapat dipilih di sini.
                        </div>
                    @endif

                    <div data-items-container class="space-y-3">
                        @foreach ($initialItems as $index => $oldItem)
                            <div
                                data-item-row
                                class="rounded-xl border border-[#e3e7e0] bg-[#fafbf9] p-3.5"
                            >
                                <div class="grid gap-3 sm:grid-cols-12">
                                    {{-- Produk --}}
                                    <div class="sm:col-span-5">
                                        <label class="mb-1 block text-[11px] font-medium text-[#5c6862]">Produk</label>
                                        <select
                                            name="items[{{ $index }}][product_id]"
                                            data-field="product"
                                            required
                                            class="w-full rounded-lg border border-[#dce1d8] bg-white px-3 py-2 text-sm text-[#1a2b23] focus:border-[#164b3b] focus:outline-none focus:ring-2 focus:ring-[#164b3b]/15"
                                        >
                                            <option value="">— Pilih produk —</option>
                                            @foreach ($products as $product)
                                                <option
                                                    value="{{ $product->id }}"
                                                    data-stock="{{ (float) $product->stock }}"
                                                    data-avg-cost="{{ (float) $product->avg_unit_cost }}"
                                                    data-unit="{{ $product->unit }}"
                                                    @selected((string) ($oldItem['product_id'] ?? '') === (string) $product->id)
                                                >
                                                    {{ $product->name }} ({{ $product->sku }})
                                                </option>
                                            @endforeach
                                        </select>
                                        <p data-stock-hint class="mt-1 hidden text-[11px] text-[#5c6862]"></p>
                                    </div>

                                    {{-- Arah (hanya aktif saat adjustment) --}}
                                    <div data-direction-wrapper class="hidden sm:col-span-2">
                                        <label class="mb-1 block text-[11px] font-medium text-[#5c6862]">Arah</label>
                                        <select
                                            name="items[{{ $index }}][direction]"
                                            data-field="direction"
                                            class="w-full rounded-lg border border-[#dce1d8] bg-white px-2.5 py-2 text-sm text-[#1a2b23] focus:border-[#164b3b] focus:outline-none focus:ring-2 focus:ring-[#164b3b]/15"
                                        >
                                            <option value="in" @selected(($oldItem['direction'] ?? 'in') === 'in')>Masuk</option>
                                            <option value="out" @selected(($oldItem['direction'] ?? 'in') === 'out')>Keluar</option>
                                        </select>
                                    </div>

                                    {{-- Quantity --}}
                                    <div data-qty-wrapper class="sm:col-span-3">
                                        <label class="mb-1 block text-[11px] font-medium text-[#5c6862]">Jumlah</label>
                                        <input
                                            type="number"
                                            step="0.0001"
                                            min="0.0001"
                                            name="items[{{ $index }}][quantity]"
                                            data-field="quantity"
                                            value="{{ $oldItem['quantity'] ?? '' }}"
                                            required
                                            placeholder="0"
                                            class="w-full rounded-lg border border-[#dce1d8] bg-white px-3 py-2 text-sm text-[#1a2b23] focus:border-[#164b3b] focus:outline-none focus:ring-2 focus:ring-[#164b3b]/15"
                                        >
                                    </div>

                                    {{-- Unit Cost --}}
                                    <div data-cost-wrapper class="sm:col-span-3">
                                        <label class="mb-1 block text-[11px] font-medium text-[#5c6862]">Harga Satuan (Rp)</label>
                                        <input
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            name="items[{{ $index }}][unit_cost]"
                                            data-field="unit_cost"
                                            value="{{ $oldItem['unit_cost'] ?? '' }}"
                                            required
                                            placeholder="0"
                                            class="w-full rounded-lg border border-[#dce1d8] bg-white px-3 py-2 text-sm text-[#1a2b23] focus:border-[#164b3b] focus:outline-none focus:ring-2 focus:ring-[#164b3b]/15"
                                        >
                                    </div>

                                    {{-- Hapus Baris --}}
                                    <div class="flex items-end justify-end sm:col-span-1">
                                        <button
                                            type="button"
                                            data-remove-row
                                            title="Hapus baris"
                                            class="inline-flex h-[38px] w-9 items-center justify-center rounded-lg border border-transparent text-[#7b8781] transition hover:border-red-200 hover:bg-red-50 hover:text-red-600 disabled:cursor-not-allowed disabled:opacity-35"
                                        >
                                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                                stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M3 6h18" />
                                                <path d="M8 6V4h8v2" />
                                                <path d="M19 6l-1 14H6L5 6" />
                                            </svg>
                                        </button>
                                    </div>
                                </div>

                                <div class="mt-2.5 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                    <input
                                        type="text"
                                        name="items[{{ $index }}][notes]"
                                        value="{{ $oldItem['notes'] ?? '' }}"
                                        maxlength="500"
                                        placeholder="Catatan item (opsional)"
                                        class="w-full rounded-lg border border-[#e3e7e0] bg-white px-3 py-1.5 text-xs text-[#1a2b23] placeholder:text-[#98a29d] focus:border-[#164b3b] focus:outline-none sm:max-w-xs"
                                    >
                                    <div class="flex items-center gap-3 text-xs">
                                        <span data-stock-warning class="hidden font-medium text-red-600"></span>
                                        <span class="text-[#5c6862]">
                                            Subtotal:
                                            <strong data-row-subtotal class="font-semibold text-[#1a2b23]">Rp 0</strong>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Catatan & Lampiran --}}
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="{{ $id }}-notes" class="mb-1.5 block text-xs font-semibold text-[#1a2b23]">
                            Catatan Transaksi
                        </label>
                        <textarea
                            id="{{ $id }}-notes"
                            name="notes"
                            rows="2"
                            maxlength="1000"
                            placeholder="Contoh: Penerimaan batch Desember dalam kondisi segel utuh"
                            class="w-full rounded-xl border border-[#dce1d8] bg-white px-3.5 py-2 text-sm text-[#1a2b23] placeholder:text-[#98a29d] transition focus:border-[#164b3b] focus:outline-none focus:ring-2 focus:ring-[#164b3b]/15"
                        >{{ old('notes') }}</textarea>
                    </div>

                    <div>
                        <label for="{{ $id }}-attachment" class="mb-1.5 block text-xs font-semibold text-[#1a2b23]">
                            Lampiran Nota / Surat Jalan
                        </label>
                        <input
                            id="{{ $id }}-attachment"
                            type="file"
                            name="attachment"
                            accept=".jpg,.jpeg,.png,.pdf"
                            class="block w-full cursor-pointer rounded-xl border border-[#dce1d8] bg-white px-3 py-2 text-xs text-[#5c6862] file:mr-3 file:rounded-lg file:border-0 file:bg-[#eff1ec] file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-[#1a2b23] hover:file:bg-[#e2e6dd]"
                        >
                        <p class="mt-1 text-[11px] text-[#5c6862]">Format JPG, PNG, atau PDF. Maksimal 2 MB.</p>
                    </div>
                </div>

                {{-- Mode Simpan --}}
                <div class="grid gap-3 sm:grid-cols-2">
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-[#dce1d8] p-3 transition has-[:checked]:border-[#164b3b] has-[:checked]:bg-[#f2f6f4]">
                        <input
                            type="radio"
                            name="action_mode"
                            value="post"
                            @checked($selectedActionMode === 'post')
                            class="mt-0.5 size-4 accent-[#164b3b]"
                        >
                        <span>
                            <span class="block text-xs font-semibold text-[#1a2b23]">Langsung Post</span>
                            <span class="block text-[11px] text-[#5c6862]">Stok dan kartu dashboard langsung ter-update.</span>
                        </span>
                    </label>

                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-[#dce1d8] p-3 transition has-[:checked]:border-[#164b3b] has-[:checked]:bg-[#f2f6f4]">
                        <input
                            type="radio"
                            name="action_mode"
                            value="draft"
                            @checked($selectedActionMode === 'draft')
                            class="mt-0.5 size-4 accent-[#164b3b]"
                        >
                        <span>
                            <span class="block text-xs font-semibold text-[#1a2b23]">Simpan sebagai Draft</span>
                            <span class="block text-[11px] text-[#5c6862]">Bisa diperiksa dulu sebelum di-post.</span>
                        </span>
                    </label>
                </div>
            </div>

            {{-- Footer (Sticky) --}}
            <div class="flex flex-col gap-3 border-t border-[#eff1ec] bg-[#fafbf9] px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="text-xs text-[#5c6862]">
                    Estimasi Total Nilai:
                    <strong data-grand-total class="ml-1 text-base font-bold text-[#1a2b23]">Rp 0</strong>
                </div>

                <div class="flex items-center justify-end gap-2.5">
                    <button
                        type="button"
                        data-close-modal="{{ $id }}"
                        class="rounded-xl border border-[#dce1d8] bg-white px-4 py-2 text-sm font-semibold text-[#1a2b23] transition hover:bg-[#eff1ec]"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        data-submit-btn
                        class="inline-flex items-center justify-center rounded-xl bg-[#164b3b] px-5 py-2 text-sm font-semibold text-white shadow-xs transition hover:bg-[#10382c] disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        Simpan Pergerakan
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- Template baris baru untuk repeater --}}
<template id="{{ $id }}-row-template">
    <div data-item-row class="rounded-xl border border-[#e3e7e0] bg-[#fafbf9] p-3.5">
        <div class="grid gap-3 sm:grid-cols-12">
            <div class="sm:col-span-5">
                <label class="mb-1 block text-[11px] font-medium text-[#5c6862]">Produk</label>
                <select
                    name="items[__INDEX__][product_id]"
                    data-field="product"
                    required
                    class="w-full rounded-lg border border-[#dce1d8] bg-white px-3 py-2 text-sm text-[#1a2b23] focus:border-[#164b3b] focus:outline-none focus:ring-2 focus:ring-[#164b3b]/15"
                >
                    <option value="">— Pilih produk —</option>
                    @foreach ($products as $product)
                        <option
                            value="{{ $product->id }}"
                            data-stock="{{ (float) $product->stock }}"
                            data-avg-cost="{{ (float) $product->avg_unit_cost }}"
                            data-unit="{{ $product->unit }}"
                        >
                            {{ $product->name }} ({{ $product->sku }})
                        </option>
                    @endforeach
                </select>
                <p data-stock-hint class="mt-1 hidden text-[11px] text-[#5c6862]"></p>
            </div>

            <div data-direction-wrapper class="hidden sm:col-span-2">
                <label class="mb-1 block text-[11px] font-medium text-[#5c6862]">Arah</label>
                <select
                    name="items[__INDEX__][direction]"
                    data-field="direction"
                    class="w-full rounded-lg border border-[#dce1d8] bg-white px-2.5 py-2 text-sm text-[#1a2b23] focus:border-[#164b3b] focus:outline-none focus:ring-2 focus:ring-[#164b3b]/15"
                >
                    <option value="in">Masuk</option>
                    <option value="out">Keluar</option>
                </select>
            </div>

            <div data-qty-wrapper class="sm:col-span-3">
                <label class="mb-1 block text-[11px] font-medium text-[#5c6862]">Jumlah</label>
                <input
                    type="number"
                    step="0.0001"
                    min="0.0001"
                    name="items[__INDEX__][quantity]"
                    data-field="quantity"
                    required
                    placeholder="0"
                    class="w-full rounded-lg border border-[#dce1d8] bg-white px-3 py-2 text-sm text-[#1a2b23] focus:border-[#164b3b] focus:outline-none focus:ring-2 focus:ring-[#164b3b]/15"
                >
            </div>

            <div data-cost-wrapper class="sm:col-span-3">
                <label class="mb-1 block text-[11px] font-medium text-[#5c6862]">Harga Satuan (Rp)</label>
                <input
                    type="number"
                    step="0.01"
                    min="0"
                    name="items[__INDEX__][unit_cost]"
                    data-field="unit_cost"
                    required
                    placeholder="0"
                    class="w-full rounded-lg border border-[#dce1d8] bg-white px-3 py-2 text-sm text-[#1a2b23] focus:border-[#164b3b] focus:outline-none focus:ring-2 focus:ring-[#164b3b]/15"
                >
            </div>

            <div class="flex items-end justify-end sm:col-span-1">
                <button
                    type="button"
                    data-remove-row
                    title="Hapus baris"
                    class="inline-flex h-[38px] w-9 items-center justify-center rounded-lg border border-transparent text-[#7b8781] transition hover:border-red-200 hover:bg-red-50 hover:text-red-600 disabled:cursor-not-allowed disabled:opacity-35"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 6h18" />
                        <path d="M8 6V4h8v2" />
                        <path d="M19 6l-1 14H6L5 6" />
                    </svg>
                </button>
            </div>
        </div>

        <div class="mt-2.5 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <input
                type="text"
                name="items[__INDEX__][notes]"
                maxlength="500"
                placeholder="Catatan item (opsional)"
                class="w-full rounded-lg border border-[#e3e7e0] bg-white px-3 py-1.5 text-xs text-[#1a2b23] placeholder:text-[#98a29d] focus:border-[#164b3b] focus:outline-none sm:max-w-xs"
            >
            <div class="flex items-center gap-3 text-xs">
                <span data-stock-warning class="hidden font-medium text-red-600"></span>
                <span class="text-[#5c6862]">
                    Subtotal:
                    <strong data-row-subtotal class="font-semibold text-[#1a2b23]">Rp 0</strong>
                </span>
            </div>
        </div>
    </div>
</template>

<script>
(() => {
    const modalId = @json($id);
    const modal = document.getElementById(modalId);
    if (!modal || modal.dataset.initialized === 'true') return;
    modal.dataset.initialized = 'true';

    const form = document.getElementById(`${modalId}-form`);
    const typeSelect = document.getElementById(`${modalId}-type`);
    const partnerSelect = document.getElementById(`${modalId}-partner`);
    const partnerHint = modal.querySelector('[data-partner-hint]');
    const costHint = modal.querySelector('[data-cost-hint]');
    const itemsContainer = modal.querySelector('[data-items-container]');
    const rowTemplate = document.getElementById(`${modalId}-row-template`);
    const addRowBtn = modal.querySelector('[data-add-row]');
    const grandTotalEl = modal.querySelector('[data-grand-total]');
    const submitBtn = modal.querySelector('[data-submit-btn]');
    const backdrop = modal.querySelector('[data-modal-backdrop]');

    let nextIndex = {{ count($initialItems) }};
    const rupiah = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });
    const qtyFmt = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 4 });

    const openModal = () => {
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.classList.add('overflow-hidden');
        syncAll();
        setTimeout(() => typeSelect?.focus(), 40);
    };

    const closeModal = () => {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.body.classList.remove('overflow-hidden');
    };

    // Semua tombol dengan data-open-modal atau link #catat-pergerakan membuka modal ini
    document.addEventListener('click', (e) => {
        const trigger = e.target.closest(`[data-open-modal="${modalId}"], a[href="#catat-pergerakan"]`);
        if (trigger) {
            e.preventDefault();
            openModal();
            return;
        }

        const closeTrigger = e.target.closest(`[data-close-modal="${modalId}"]`);
        if (closeTrigger) {
            closeModal();
        }
    });

    backdrop?.addEventListener('click', closeModal);

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
            closeModal();
        }
    });

    const getEffectiveDirection = (row) => {
        const type = typeSelect.value;
        if (type === 'in' || type === 'opening') return 'in';
        if (type === 'out') return 'out';
        return row.querySelector('[data-field="direction"]')?.value || 'in';
    };

    const syncPartnerOptions = () => {
        const type = typeSelect.value;
        Array.from(partnerSelect.options).forEach((opt) => {
            if (!opt.value) return;
            const pType = opt.dataset.type;
            let allowed = true;
            if (type === 'in') allowed = pType === 'supplier' || pType === 'both';
            if (type === 'out') allowed = pType === 'recipient' || pType === 'both';
            opt.hidden = !allowed;
            opt.disabled = !allowed;
        });

        const selectedOpt = partnerSelect.selectedOptions[0];
        if (selectedOpt && selectedOpt.value && selectedOpt.disabled) {
            partnerSelect.value = '';
        }

        if (partnerHint) {
            partnerHint.textContent =
                type === 'in'
                    ? 'Menampilkan supplier dan both.'
                    : type === 'out'
                        ? 'Menampilkan recipient dan both.'
                        : 'Opsional untuk stok awal atau penyesuaian.';
        }
    };

    const syncRowLayoutAndValues = (row, productChanged = false) => {
        const type = typeSelect.value;
        const isAdjustment = type === 'adjustment';
        const isOut = type === 'out';

        const productWrap = row.querySelector('[data-field="product"]')?.closest('div');
        const dirWrap = row.querySelector('[data-direction-wrapper]');
        const dirSelect = row.querySelector('[data-field="direction"]');
        const qtyWrap = row.querySelector('[data-qty-wrapper]');
        const costWrap = row.querySelector('[data-cost-wrapper]');
        const costInput = row.querySelector('[data-field="unit_cost"]');
        const productSelect = row.querySelector('[data-field="product"]');
        const stockHint = row.querySelector('[data-stock-hint]');

        if (isAdjustment) {
            productWrap?.classList.replace('sm:col-span-5', 'sm:col-span-4');
            dirWrap?.classList.remove('hidden');
            qtyWrap?.classList.replace('sm:col-span-3', 'sm:col-span-2');
            if (dirSelect) dirSelect.disabled = false;
        } else {
            productWrap?.classList.replace('sm:col-span-4', 'sm:col-span-5');
            dirWrap?.classList.add('hidden');
            qtyWrap?.classList.replace('sm:col-span-2', 'sm:col-span-3');
            if (dirSelect) {
                dirSelect.disabled = true;
                dirSelect.value = type === 'out' ? 'out' : 'in';
            }
        }
        costWrap?.classList.add('sm:col-span-3');

        const selectedOpt = productSelect?.selectedOptions[0];
        const hasProduct = selectedOpt && selectedOpt.value !== '';
        const availableStock = hasProduct ? parseFloat(selectedOpt.dataset.stock || '0') : 0;
        const avgCost = hasProduct ? parseFloat(selectedOpt.dataset.avgCost || '0') : 0;
        const unit = hasProduct ? (selectedOpt.dataset.unit || 'unit') : '';

        if (stockHint) {
            if (hasProduct) {
                stockHint.textContent = `Stok saat ini: ${qtyFmt.format(availableStock)} ${unit} · Rata-rata: Rp ${rupiah.format(avgCost)}`;
                stockHint.classList.remove('hidden');
            } else {
                stockHint.textContent = '';
                stockHint.classList.add('hidden');
            }
        }

        if (costInput) {
            if (isOut) {
                costInput.readOnly = true;
                costInput.classList.add('bg-[#f2f4ef]', 'text-[#5c6862]');
                if (hasProduct) {
                    costInput.value = avgCost;
                } else {
                    costInput.value = '';
                }
            } else {
                costInput.readOnly = false;
                costInput.classList.remove('bg-[#f2f4ef]', 'text-[#5c6862]');
                if (productChanged && hasProduct && !costInput.value) {
                    costInput.value = avgCost > 0 ? avgCost : '';
                }
            }
        }
    };

    const recalcTotals = () => {
        const rows = Array.from(itemsContainer.querySelectorAll('[data-item-row]'));
        let grandTotal = 0;

        rows.forEach((row) => {
            const productSelect = row.querySelector('[data-field="product"]');
            const qtyInput = row.querySelector('[data-field="quantity"]');
            const costInput = row.querySelector('[data-field="unit_cost"]');
            const subtotalEl = row.querySelector('[data-row-subtotal]');
            const warningEl = row.querySelector('[data-stock-warning]');
            const removeBtn = row.querySelector('[data-remove-row]');

            const qty = parseFloat(qtyInput?.value || '0') || 0;
            const cost = parseFloat(costInput?.value || '0') || 0;
            const subtotal = qty * cost;
            grandTotal += subtotal;

            if (subtotalEl) {
                subtotalEl.textContent = `Rp ${rupiah.format(subtotal)}`;
            }

            if (warningEl && productSelect) {
                const selectedOpt = productSelect.selectedOptions[0];
                const hasProduct = selectedOpt && selectedOpt.value !== '';
                const availableStock = hasProduct ? parseFloat(selectedOpt.dataset.stock || '0') : 0;
                const unit = hasProduct ? (selectedOpt.dataset.unit || 'unit') : '';
                const effectiveDir = getEffectiveDirection(row);

                if (hasProduct && effectiveDir === 'out' && qty > availableStock) {
                    warningEl.textContent = `Stok kurang (tersedia ${qtyFmt.format(availableStock)} ${unit})`;
                    warningEl.classList.remove('hidden');
                } else {
                    warningEl.textContent = '';
                    warningEl.classList.add('hidden');
                }
            }

            if (removeBtn) {
                removeBtn.disabled = rows.length <= 1;
            }
        });

        if (grandTotalEl) {
            grandTotalEl.textContent = `Rp ${rupiah.format(grandTotal)}`;
        }
    };

    const syncAll = () => {
        syncPartnerOptions();
        if (costHint) {
            costHint.textContent =
                typeSelect.value === 'out'
                    ? 'Harga satuan otomatis mengikuti rata-rata berjalan (avg_unit_cost) saat di-post.'
                    : 'Masukkan harga satuan per barang untuk menghitung rata-rata biaya.';
        }

        itemsContainer.querySelectorAll('[data-item-row]').forEach((row) => syncRowLayoutAndValues(row));
        recalcTotals();
    };

    typeSelect.addEventListener('change', syncAll);

    itemsContainer.addEventListener('change', (e) => {
        const row = e.target.closest('[data-item-row]');
        if (!row) return;
        if (e.target.matches('[data-field="product"]')) {
            syncRowLayoutAndValues(row, true);
        }
        recalcTotals();
    });

    itemsContainer.addEventListener('input', (e) => {
        if (e.target.matches('[data-field="quantity"], [data-field="unit_cost"]')) {
            recalcTotals();
        }
    });

    itemsContainer.addEventListener('click', (e) => {
        const removeBtn = e.target.closest('[data-remove-row]');
        if (!removeBtn || removeBtn.disabled) return;
        const row = removeBtn.closest('[data-item-row]');
        if (row && itemsContainer.querySelectorAll('[data-item-row]').length > 1) {
            row.remove();
            recalcTotals();
        }
    });

    addRowBtn?.addEventListener('click', () => {
        const html = rowTemplate.innerHTML.replaceAll('__INDEX__', String(nextIndex++));
        const wrapper = document.createElement('div');
        wrapper.innerHTML = html.trim();
        const newRow = wrapper.firstElementChild;
        itemsContainer.appendChild(newRow);
        syncRowLayoutAndValues(newRow);
        recalcTotals();
        newRow.querySelector('[data-field="product"]')?.focus();
    });

    form?.addEventListener('submit', () => {
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Menyimpan...';
        }
    });

    window.addEventListener('pageshow', () => {
        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Simpan Pergerakan';
        }
    });

    syncAll();

    if (@json($shouldAutoOpen)) {
        document.body.classList.add('overflow-hidden');
    }
})();
</script>
