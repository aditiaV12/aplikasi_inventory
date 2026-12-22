@props([
    'id' => 'partner-modal',
])

@php
    $storeUrl = route('partners.store');
    $partnerErrors = $errors->getBag('partner');
    $hasErrors = $partnerErrors->any();

    $formMode = $hasErrors ? old('form_mode', 'create') : 'create';
    $isEdit = $formMode === 'edit';
    $editAction = $hasErrors ? old('edit_action', $storeUrl) : '';
    $formAction = $isEdit ? $editAction : $storeUrl;
    $isActiveChecked = $hasErrors ? old('is_active', '1') == '1' : true;
    $selectedType = $hasErrors ? old('type', 'supplier') : 'supplier';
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
    <div data-partner-backdrop class="fixed inset-0 bg-[#1a2b23]/55 backdrop-blur-[2px]"></div>

    {{-- Panel Modal (Compact: max-w-md / 448px) --}}
    <div class="relative z-10 flex max-h-[90vh] w-full max-w-md flex-col overflow-hidden rounded-xl border border-[#e3e7e0] bg-white shadow-2xl">
        {{-- Header --}}
        <div class="flex items-start justify-between gap-3 border-b border-[#eff1ec] px-5 py-3.5">
            <div>
                <h2 id="{{ $id }}-title" data-modal-title class="text-base font-bold tracking-tight text-[#1a2b23]">
                    {{ $isEdit ? 'Edit Mitra' : 'Tambah Mitra Baru' }}
                </h2>
                <p data-modal-subtitle class="mt-0.5 text-xs text-[#5c6862]">
                    {{ $isEdit
                        ? 'Perbarui identitas, kontak, atau status aktif mitra.'
                        : 'Daftarkan supplier atau pelanggan untuk transaksi stok.' }}
                </p>
            </div>
            <button
                type="button"
                data-close-partner-modal="{{ $id }}"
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

            <div class="min-h-0 flex-1 space-y-3.5 overflow-y-auto px-5 py-4">
                @if ($hasErrors)
                    <div data-error-banner class="rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs text-red-800">
                        <p class="font-semibold">Data mitra belum dapat disimpan:</p>
                        <ul class="mt-1 list-inside list-disc space-y-0.5">
                            @foreach ($partnerErrors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="grid gap-3.5 sm:grid-cols-2">
                    <div>
                        <label for="{{ $id }}-code" class="mb-1 block text-xs font-semibold text-[#1a2b23]">
                            Kode Mitra <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="{{ $id }}-code"
                            name="code"
                            data-field="code"
                            value="{{ $hasErrors ? old('code') : '' }}"
                            required
                            type="text"
                            maxlength="30"
                            placeholder="Contoh: SUP-001"
                            class="w-full rounded-lg border border-[#dce1d8] bg-white px-3 py-1.5 text-sm text-[#1a2b23] placeholder:text-[#98a29d] focus:border-[#164b3b] focus:outline-none focus:ring-2 focus:ring-[#164b3b]/15"
                        >
                    </div>

                    <div>
                        <label for="{{ $id }}-type" class="mb-1 block text-xs font-semibold text-[#1a2b23]">
                            Jenis Mitra <span class="text-red-600">*</span>
                        </label>
                        <select
                            id="{{ $id }}-type"
                            name="type"
                            data-field="type"
                            required
                            class="w-full rounded-lg border border-[#dce1d8] bg-white px-3 py-1.5 text-sm text-[#1a2b23] placeholder:text-[#98a29d] focus:border-[#164b3b] focus:outline-none focus:ring-2 focus:ring-[#164b3b]/15"
                        >
                            @foreach (\App\Enums\PartnerType::cases() as $type)
                                <option value="{{ $type->value }}" @selected($selectedType === $type->value)>{{ $type->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label for="{{ $id }}-name" class="mb-1 block text-xs font-semibold text-[#1a2b23]">
                        Nama Mitra <span class="text-red-600">*</span>
                    </label>
                    <input
                        id="{{ $id }}-name"
                        name="name"
                        data-field="name"
                        value="{{ $hasErrors ? old('name') : '' }}"
                        required
                        type="text"
                        maxlength="150"
                        placeholder="Contoh: PT Sumber Makmur"
                        class="w-full rounded-lg border border-[#dce1d8] bg-white px-3 py-1.5 text-sm text-[#1a2b23] placeholder:text-[#98a29d] focus:border-[#164b3b] focus:outline-none focus:ring-2 focus:ring-[#164b3b]/15"
                    >
                </div>

                <div>
                    <label for="{{ $id }}-phone" class="mb-1 block text-xs font-semibold text-[#1a2b23]">
                        Telepon <span class="font-normal text-[#7b8781]">(opsional)</span>
                    </label>
                    <input
                        id="{{ $id }}-phone"
                        name="phone"
                        data-field="phone"
                        value="{{ $hasErrors ? old('phone') : '' }}"
                        type="tel"
                        maxlength="30"
                        placeholder="Contoh: 0812-3456-7890"
                        class="w-full rounded-lg border border-[#dce1d8] bg-white px-3 py-1.5 text-sm text-[#1a2b23] placeholder:text-[#98a29d] focus:border-[#164b3b] focus:outline-none focus:ring-2 focus:ring-[#164b3b]/15"
                    >
                </div>

                <div>
                    <label for="{{ $id }}-address" class="mb-1 block text-xs font-semibold text-[#1a2b23]">
                        Alamat <span class="font-normal text-[#7b8781]">(opsional)</span>
                    </label>
                    <textarea
                        id="{{ $id }}-address"
                        name="address"
                        data-field="address"
                        rows="3"
                        maxlength="500"
                        placeholder="Alamat lengkap mitra"
                        class="w-full rounded-lg border border-[#dce1d8] bg-white px-3 py-1.5 text-sm text-[#1a2b23] placeholder:text-[#98a29d] focus:border-[#164b3b] focus:outline-none focus:ring-2 focus:ring-[#164b3b]/15"
                    >{{ $hasErrors ? old('address') : '' }}</textarea>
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
                    <span class="font-medium">Mitra aktif (tampil pada pilihan transaksi stok)</span>
                </label>
            </div>

            {{-- Footer --}}
            <div class="flex items-center justify-end gap-2 border-t border-[#eff1ec] bg-[#fafbf9] px-5 py-3">
                <button
                    type="button"
                    data-close-partner-modal="{{ $id }}"
                    class="cursor-pointer rounded-lg border border-[#dce1d8] bg-white px-3.5 py-1.5 text-sm font-semibold text-[#1a2b23] transition hover:bg-[#eff1ec]"
                >
                    Batal
                </button>
                <button
                    type="submit"
                    data-submit-label
                    class="cursor-pointer rounded-lg bg-[#164b3b] px-4 py-1.5 text-sm font-semibold text-white shadow-xs transition hover:bg-[#10382c] disabled:cursor-not-allowed disabled:opacity-60"
                >
                    {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Mitra' }}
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
    const backdrop = modal.querySelector('[data-partner-backdrop]');

    const field = (name) => modal.querySelector(`[data-field="${name}"]`);

    const showModal = () => {
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.classList.add('overflow-hidden');
        setTimeout(() => field('code')?.focus(), 40);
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
        field('code').value = '';
        field('name').value = '';
        field('type').value = 'supplier';
        field('phone').value = '';
        field('address').value = '';
        field('is_active').checked = true;

        titleEl.textContent = 'Tambah Mitra Baru';
        subtitleEl.textContent = 'Daftarkan supplier atau pelanggan untuk transaksi stok.';
        submitBtn.textContent = 'Simpan Mitra';

        showModal();
    };

    const openEdit = (btn) => {
        modal.querySelector('[data-error-banner]')?.remove();
        const data = btn.dataset;

        form.action = data.action;
        methodInput.disabled = false;

        field('form_mode').value = 'edit';
        field('edit_action').value = data.action;
        field('code').value = data.code || '';
        field('name').value = data.name || '';
        field('type').value = data.type || 'supplier';
        field('phone').value = data.phone || '';
        field('address').value = data.address || '';
        field('is_active').checked = data.isActive === '1';

        titleEl.textContent = 'Edit Mitra';
        subtitleEl.textContent = 'Perbarui identitas, kontak, atau status aktif mitra.';
        submitBtn.textContent = 'Simpan Perubahan';

        showModal();
    };

    document.addEventListener('click', (e) => {
        if (e.target.closest('[data-open-partner-create]')) {
            e.preventDefault();
            openCreate();
            return;
        }

        const editBtn = e.target.closest('[data-open-partner-edit]');
        if (editBtn) {
            e.preventDefault();
            openEdit(editBtn);
            return;
        }

        if (e.target.closest(`[data-close-partner-modal="${modalId}"]`)) {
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
