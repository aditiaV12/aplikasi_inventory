@props([
    'categories' => collect(),
    'id' => 'product-modal',
])

@php
    $settings = app(\App\Services\InventorySettings::class);
    $defaultUnit = $settings->get('default_unit');
    $defaultMinStock = $settings->get('default_min_stock');

    $storeUrl = route('products.store');
    $productErrors = $errors->getBag('product');
    $hasErrors = $productErrors->any();

    $formMode = $hasErrors ? old('form_mode', 'create') : 'create';
    $isEdit = $formMode === 'edit';
    $editAction = $hasErrors ? old('edit_action', $storeUrl) : '';
    $formAction = $isEdit ? $editAction : $storeUrl;
    $isActiveChecked = $hasErrors ? old('is_active', '1') == '1' : true;

    $editCurrentStock = $hasErrors ? old('edit_current_stock', '0') : '0';
    $editCurrentAvgCost = $hasErrors ? old('edit_current_avg_cost', '0') : '0';
    $editCurrentUnit = $hasErrors ? old('edit_current_unit', 'unit') : 'unit';
@endphp

<div
    id="{{ $id }}"
    role="dialog"
    aria-modal="true"
    aria-labelledby="{{ $id }}-title"
    data-store-url="{{ $storeUrl }}"
    class="fixed inset-0 z-50 {{ $hasErrors ? 'flex' : 'hidden' }} items-center justify-center p-4"
>
    {{-- Backdrop --}}
    <div data-product-backdrop class="fixed inset-0 bg-[#1a2b23]/55 backdrop-blur-[2px]"></div>

    {{-- Panel Modal (Compact: max-w-xl / 576px) --}}
    <div class="relative z-10 flex max-h-[90vh] w-full max-w-xl flex-col overflow-hidden rounded-xl border border-[#e3e7e0] bg-white shadow-2xl">
        {{-- Header --}}
        <div class="flex items-start justify-between gap-3 border-b border-[#eff1ec] px-5 py-3.5">
            <div>
                <h2 id="{{ $id }}-title" data-modal-title class="text-base font-bold tracking-tight text-[#1a2b23]">
                    {{ $isEdit ? 'Edit Barang' : 'Tambah Barang Baru' }}
                </h2>
                <p data-modal-subtitle class="mt-0.5 text-xs text-[#5c6862]">
                    {{ $isEdit
                        ? 'Perbarui identitas dan batas stok. Perubahan jumlah stok dilakukan lewat Catat pergerakan.'
                        : 'Daftarkan item ke Master Data. Stok awal bersifat opsional.' }}
                </p>
            </div>
            <button
                type="button"
                data-close-product-modal="{{ $id }}"
                class="inline-flex size-7 shrink-0 cursor-pointer items-center justify-center rounded-lg text-[#5c6862] transition hover:bg-[#eff1ec] hover:text-[#1a2b23]"
                aria-label="Tutup modal"
            >
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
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
            class="flex min-h-0 flex-1 flex-col"
        >
            @csrf
            <input type="hidden" name="_method" value="PUT" data-method-input @disabled(! $isEdit)>
            <input type="hidden" name="form_mode" value="{{ $formMode }}" data-field="form_mode">
            <input type="hidden" name="edit_action" value="{{ $editAction }}" data-field="edit_action">
            <input type="hidden" name="edit_current_stock" value="{{ $editCurrentStock }}" data-field="edit_current_stock">
            <input type="hidden" name="edit_current_avg_cost" value="{{ $editCurrentAvgCost }}" data-field="edit_current_avg_cost">
            <input type="hidden" name="edit_current_unit" value="{{ $editCurrentUnit }}" data-field="edit_current_unit">

            <div class="min-h-0 flex-1 space-y-3 overflow-y-auto px-5 py-4">
                @if ($hasErrors)
                    <div data-error-banner class="rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs text-red-800">
                        <p class="font-semibold">Data barang belum dapat disimpan:</p>
                        <ul class="mt-1 list-inside list-disc space-y-0.5">
                            @foreach ($productErrors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{-- Info Stok Saat Ini (Mode Edit saja) --}}
                <div
                    data-edit-stock-info
                    class="{{ $isEdit ? 'flex' : 'hidden' }} flex-wrap items-center justify-between gap-2 rounded-lg border border-[#dce6e0] bg-[#f4f7f5] px-3.5 py-2.5 text-xs"
                >
                    <div>
                        <span class="block text-[#5c6862]">Stok Tercatat Saat Ini</span>
                        <strong data-display-stock class="text-sm font-bold text-[#1a2b23]">
                            {{ $editCurrentStock }} {{ $editCurrentUnit }}
                        </strong>
                    </div>
                    <div class="sm:text-right">
                        <span class="block text-[#5c6862]">Harga Rata-rata (avg_unit_cost)</span>
                        <strong data-display-avg-cost class="text-sm font-bold text-[#1a2b23]">
                            {{ $settings->formatPrice($editCurrentAvgCost) }}
                        </strong>
                    </div>
                </div>

                {{-- Identitas Barang --}}
                <div class="grid gap-3 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="{{ $id }}-name" class="mb-1 block text-xs font-semibold text-[#1a2b23]">
                            Nama Barang <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="{{ $id }}-name"
                            type="text"
                            name="name"
                            data-field="name"
                            value="{{ $hasErrors ? old('name') : '' }}"
                            maxlength="150"
                            required
                            placeholder="Contoh: Wireless Mouse"
                            class="w-full rounded-lg border border-[#dce1d8] bg-white px-3 py-1.5 text-sm text-[#1a2b23] placeholder:text-[#98a29d] focus:border-[#164b3b] focus:outline-none focus:ring-2 focus:ring-[#164b3b]/15"
                        >
                    </div>

                    <div>
                        <label for="{{ $id }}-sku" class="mb-1 block text-xs font-semibold text-[#1a2b23]">
                            SKU <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="{{ $id }}-sku"
                            type="text"
                            name="sku"
                            data-field="sku"
                            value="{{ $hasErrors ? old('sku') : '' }}"
                            maxlength="50"
                            required
                            placeholder="Contoh: ELK-WM-001"
                            class="w-full rounded-lg border border-[#dce1d8] bg-white px-3 py-1.5 text-sm uppercase text-[#1a2b23] placeholder:normal-case placeholder:text-[#98a29d] focus:border-[#164b3b] focus:outline-none focus:ring-2 focus:ring-[#164b3b]/15"
                        >
                    </div>

                    <div>
                        <label for="{{ $id }}-category" class="mb-1 block text-xs font-semibold text-[#1a2b23]">
                            Kategori <span class="text-red-600">*</span>
                        </label>
                        <select
                            id="{{ $id }}-category"
                            name="category_id"
                            data-field="category_id"
                            required
                            class="w-full rounded-lg border border-[#dce1d8] bg-white px-3 py-1.5 text-sm text-[#1a2b23] focus:border-[#164b3b] focus:outline-none focus:ring-2 focus:ring-[#164b3b]/15"
                        >
                            <option value="">— Pilih kategori —</option>
                            @foreach ($categories as $category)
                                <option
                                    value="{{ $category->id }}"
                                    @selected($hasErrors && (string) old('category_id') === (string) $category->id)
                                >
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                        @if ($categories->isEmpty())
                            <p class="mt-1 text-[11px] leading-tight text-amber-700">
                                Belum ada kategori aktif. Tambah dulu di tab Kategori.
                            </p>
                        @endif
                    </div>

                    <div>
                        <label for="{{ $id }}-unit" class="mb-1 block text-xs font-semibold text-[#1a2b23]">
                            Satuan <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="{{ $id }}-unit"
                            type="text"
                            name="unit"
                            list="{{ $id }}-unit-options"
                            data-field="unit"
                            value="{{ $hasErrors ? old('unit', $defaultUnit) : $defaultUnit }}"
                            maxlength="30"
                            required
                            placeholder="unit, pcs, box, rim..."
                            class="w-full rounded-lg border border-[#dce1d8] bg-white px-3 py-1.5 text-sm text-[#1a2b23] placeholder:text-[#98a29d] focus:border-[#164b3b] focus:outline-none focus:ring-2 focus:ring-[#164b3b]/15"
                        >
                        <datalist id="{{ $id }}-unit-options">
                            <option value="unit">
                            <option value="pcs">
                            <option value="box">
                            <option value="pack">
                            <option value="rim">
                            <option value="botol">
                            <option value="kg">
                            <option value="liter">
                        </datalist>
                    </div>

                    <div>
                        <label for="{{ $id }}-barcode" class="mb-1 block text-xs font-semibold text-[#1a2b23]">
                            Barcode <span class="font-normal text-[#7b8781]">(opsional)</span>
                        </label>
                        <input
                            id="{{ $id }}-barcode"
                            type="text"
                            name="barcode"
                            data-field="barcode"
                            value="{{ $hasErrors ? old('barcode') : '' }}"
                            maxlength="100"
                            placeholder="Contoh: 8991234567890"
                            class="w-full rounded-lg border border-[#dce1d8] bg-white px-3 py-1.5 text-sm text-[#1a2b23] placeholder:text-[#98a29d] focus:border-[#164b3b] focus:outline-none focus:ring-2 focus:ring-[#164b3b]/15"
                        >
                    </div>
                </div>

                {{-- Lokasi Rak & Ambang Batas Stok (3 kolom sejajar) --}}
                <div class="grid gap-3 sm:grid-cols-3">
                    <div>
                        <label for="{{ $id }}-rack" class="mb-1 block text-xs font-semibold text-[#1a2b23]">
                            Lokasi Rak
                        </label>
                        <input
                            id="{{ $id }}-rack"
                            type="text"
                            name="rack_location"
                            data-field="rack_location"
                            value="{{ $hasErrors ? old('rack_location') : '' }}"
                            maxlength="50"
                            placeholder="Contoh: A-01"
                            class="w-full rounded-lg border border-[#dce1d8] bg-white px-3 py-1.5 text-sm text-[#1a2b23] placeholder:text-[#98a29d] focus:border-[#164b3b] focus:outline-none focus:ring-2 focus:ring-[#164b3b]/15"
                        >
                    </div>

                    <div>
                        <label for="{{ $id }}-min-stock" class="mb-1 block text-xs font-semibold text-[#1a2b23]">
                            Stok Minimum <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="{{ $id }}-min-stock"
                            type="number"
                            step="0.0001"
                            min="0"
                            name="min_stock"
                            data-field="min_stock"
                            value="{{ $hasErrors ? old('min_stock', $defaultMinStock) : $defaultMinStock }}"
                            required
                            class="w-full rounded-lg border border-[#dce1d8] bg-white px-3 py-1.5 text-sm text-[#1a2b23] focus:border-[#164b3b] focus:outline-none focus:ring-2 focus:ring-[#164b3b]/15"
                        >
                        <p class="mt-0.5 text-[11px] text-[#5c6862]">Pemicu <em>low stock</em>.</p>
                    </div>

                    <div>
                        <label for="{{ $id }}-target-stock" class="mb-1 block text-xs font-semibold text-[#1a2b23]">
                            Target Stok
                        </label>
                        <input
                            id="{{ $id }}-target-stock"
                            type="number"
                            step="0.0001"
                            min="0"
                            name="target_stock"
                            data-field="target_stock"
                            value="{{ $hasErrors ? old('target_stock') : '' }}"
                            placeholder="Opsional"
                            class="w-full rounded-lg border border-[#dce1d8] bg-white px-3 py-1.5 text-sm text-[#1a2b23] placeholder:text-[#98a29d] focus:border-[#164b3b] focus:outline-none focus:ring-2 focus:ring-[#164b3b]/15"
                        >
                    </div>
                </div>

                {{-- Bagian Stok Awal (Mode Tambah saja) --}}
                <div
                    data-opening-section
                    class="{{ $isEdit ? 'hidden' : 'block' }} rounded-lg border border-dashed border-[#c7d3cc] bg-[#f8faf8] p-3"
                >
                    <div class="mb-2 flex flex-wrap items-baseline justify-between gap-1">
                        <h3 class="text-xs font-semibold text-[#1a2b23]">Stok Awal (Opsional)</h3>
                        <span class="text-[11px] text-[#5c6862]">Otomatis tercatat sebagai transaksi <code>opening</code></span>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="{{ $id }}-opening-stock" class="mb-1 block text-[11px] font-medium text-[#37463f]">
                                Jumlah Stok Awal
                            </label>
                            <input
                                id="{{ $id }}-opening-stock"
                                type="number"
                                step="0.0001"
                                min="0"
                                name="opening_stock"
                                data-field="opening_stock"
                                value="{{ $hasErrors ? old('opening_stock') : '' }}"
                                placeholder="0"
                                class="w-full rounded-lg border border-[#dce1d8] bg-white px-3 py-1.5 text-sm text-[#1a2b23] placeholder:text-[#98a29d] focus:border-[#164b3b] focus:outline-none focus:ring-2 focus:ring-[#164b3b]/15"
                            >
                        </div>

                        <div>
                            <label for="{{ $id }}-opening-cost" class="mb-1 block text-[11px] font-medium text-[#37463f]">
                                Harga Satuan Awal (Rp)
                            </label>
                            <input
                                id="{{ $id }}-opening-cost"
                                type="number"
                                step="0.01"
                                min="0"
                                name="opening_unit_cost"
                                data-field="opening_unit_cost"
                                value="{{ $hasErrors ? old('opening_unit_cost') : '' }}"
                                placeholder="Contoh: 125000"
                                class="w-full rounded-lg border border-[#dce1d8] bg-white px-3 py-1.5 text-sm text-[#1a2b23] placeholder:text-[#98a29d] focus:border-[#164b3b] focus:outline-none focus:ring-2 focus:ring-[#164b3b]/15"
                            >
                        </div>
                    </div>
                </div>

                {{-- Deskripsi & Status Aktif --}}
                <div>
                    <label for="{{ $id }}-description" class="mb-1 block text-xs font-semibold text-[#1a2b23]">
                        Deskripsi <span class="font-normal text-[#7b8781]">(opsional)</span>
                    </label>
                    <textarea
                        id="{{ $id }}-description"
                        name="description"
                        data-field="description"
                        rows="2"
                        maxlength="1000"
                        placeholder="Catatan spesifikasi atau keterangan tambahan"
                        class="w-full rounded-lg border border-[#dce1d8] bg-white px-3 py-1.5 text-sm text-[#1a2b23] placeholder:text-[#98a29d] focus:border-[#164b3b] focus:outline-none focus:ring-2 focus:ring-[#164b3b]/15"
                    >{{ $hasErrors ? old('description') : '' }}</textarea>
                </div>

                <label class="inline-flex cursor-pointer items-center gap-2 text-xs text-[#1a2b23]">
                    <input type="hidden" name="is_active" value="0">
                    <input
                        type="checkbox"
                        name="is_active"
                        value="1"
                        data-field="is_active"
                        @checked($isActiveChecked)
                        class="size-3.5 rounded accent-[#164b3b]"
                    >
                    <span class="font-medium">Barang aktif (tampil pada pilihan transaksi stok)</span>
                </label>
            </div>

            {{-- Footer --}}
            <div class="flex items-center justify-end gap-2 border-t border-[#eff1ec] bg-[#fafbf9] px-5 py-3">
                <button
                    type="button"
                    data-close-product-modal="{{ $id }}"
                    class="cursor-pointer rounded-lg border border-[#dce1d8] bg-white px-3.5 py-1.5 text-sm font-semibold text-[#1a2b23] transition hover:bg-[#eff1ec]"
                >
                    Batal
                </button>
                <button
                    type="submit"
                    data-submit-label
                    class="cursor-pointer rounded-lg bg-[#164b3b] px-4 py-1.5 text-sm font-semibold text-white shadow-xs transition hover:bg-[#10382c] disabled:cursor-not-allowed disabled:opacity-60"
                >
                    {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Barang' }}
                </button>
            </div>
        </form>
    </div>
</div>

<script>
(() => {
    const modalId = @json($id);
    const modal = document.getElementById(modalId);
    if (!modal || modal.dataset.initialized === 'true') return;
    modal.dataset.initialized = 'true';

    const storeUrl = modal.dataset.storeUrl;
    const form = document.getElementById(`${modalId}-form`);
    const methodInput = modal.querySelector('[data-method-input]');
    const titleEl = modal.querySelector('[data-modal-title]');
    const subtitleEl = modal.querySelector('[data-modal-subtitle]');
    const submitBtn = modal.querySelector('[data-submit-label]');
    const openingSection = modal.querySelector('[data-opening-section]');
    const editStockInfo = modal.querySelector('[data-edit-stock-info]');
    const displayStock = modal.querySelector('[data-display-stock]');
    const displayAvgCost = modal.querySelector('[data-display-avg-cost]');
    const backdrop = modal.querySelector('[data-product-backdrop]');
    const rupiah = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });
    const qtyFmt = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 4 });

    const field = (name) => modal.querySelector(`[data-field="${name}"]`);

    const showModal = () => {
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.classList.add('overflow-hidden');
        setTimeout(() => field('name')?.focus(), 40);
    };

    const hideModal = () => {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.body.classList.remove('overflow-hidden');
    };

    const openCreate = () => {
        modal.querySelector('[data-error-banner]')?.remove();
        form.action = storeUrl;
        methodInput.disabled = true;

        field('form_mode').value = 'create';
        field('edit_action').value = '';
        field('name').value = '';
        field('sku').value = '';
        field('category_id').value = '';
        field('unit').value = @json($defaultUnit);
        field('barcode').value = '';
        field('rack_location').value = '';
        field('min_stock').value = @json((string) $defaultMinStock);
        field('target_stock').value = '';
        field('opening_stock').value = '';
        field('opening_unit_cost').value = '';
        field('description').value = '';
        field('is_active').checked = true;

        titleEl.textContent = 'Tambah Barang Baru';
        subtitleEl.textContent = 'Daftarkan item ke Master Data. Stok awal bersifat opsional.';
        submitBtn.textContent = 'Simpan Barang';

        openingSection.classList.remove('hidden');
        editStockInfo.classList.add('hidden');
        editStockInfo.classList.remove('flex');

        showModal();
    };

    const openEdit = (btn) => {
        modal.querySelector('[data-error-banner]')?.remove();
        const data = btn.dataset;

        form.action = data.action;
        methodInput.disabled = false;

        field('form_mode').value = 'edit';
        field('edit_action').value = data.action;
        field('edit_current_stock').value = data.stock || '0';
        field('edit_current_avg_cost').value = data.avgCost || '0';
        field('edit_current_unit').value = data.unit || 'unit';

        field('name').value = data.name || '';
        field('sku').value = data.sku || '';
        field('category_id').value = data.categoryId || '';
        field('unit').value = data.unit || 'unit';
        field('barcode').value = data.barcode || '';
        field('rack_location').value = data.rackLocation || '';
        field('min_stock').value = data.minStock ?? '0';
        field('target_stock').value = data.targetStock ?? '';
        field('opening_stock').value = '';
        field('opening_unit_cost').value = '';
        field('description').value = data.description || '';
        field('is_active').checked = data.isActive === '1';

        displayStock.textContent = `${qtyFmt.format(parseFloat(data.stock || '0'))} ${data.unit || 'unit'}`;
        displayAvgCost.textContent = `Rp ${rupiah.format(parseFloat(data.avgCost || '0'))}`;

        titleEl.textContent = 'Edit Barang';
        subtitleEl.textContent = 'Perbarui identitas dan batas stok. Perubahan jumlah stok dilakukan lewat Catat pergerakan.';
        submitBtn.textContent = 'Simpan Perubahan';

        openingSection.classList.add('hidden');
        editStockInfo.classList.remove('hidden');
        editStockInfo.classList.add('flex');

        showModal();
    };

    document.addEventListener('click', (e) => {
        if (e.target.closest('[data-open-product-create]')) {
            e.preventDefault();
            openCreate();
            return;
        }

        const editBtn = e.target.closest('[data-open-product-edit]');
        if (editBtn) {
            e.preventDefault();
            openEdit(editBtn);
            return;
        }

        if (e.target.closest(`[data-close-product-modal="${modalId}"]`)) {
            hideModal();
        }
    });

    backdrop?.addEventListener('click', hideModal);

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
            hideModal();
        }
    });

    form?.addEventListener('submit', () => {
        submitBtn.disabled = true;
        submitBtn.textContent = 'Menyimpan...';
    });

    if (@json($hasErrors)) {
        document.body.classList.add('overflow-hidden');
    }
})();
</script>
