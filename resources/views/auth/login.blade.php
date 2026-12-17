<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk · eGudang</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-[#f8f8f4] text-[#1a2b23] antialiased"
    style="font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;">
    <div class="grid min-h-screen lg:grid-cols-12">

        {{-- Panel Kiri: Branding & Ringkasan Workspace --}}
        <aside
            class="relative hidden flex-col justify-between overflow-hidden bg-[#123f31] px-10 py-10 text-white lg:col-span-6 lg:flex xl:px-16">
            {{-- Aksen cahaya halus di latar --}}
            <div class="pointer-events-none absolute -right-24 -top-24 size-80 rounded-full bg-[#1e5f4b]/40 blur-3xl">
            </div>
            <div class="pointer-events-none absolute -bottom-28 -left-20 size-80 rounded-full bg-[#0b2a20]/70 blur-3xl">
            </div>

            {{-- Brand Header --}}
            <div class="relative z-10 flex items-center gap-3">
                <div class="flex size-10 items-center justify-center rounded-xl bg-white/10 ring-1 ring-white/20">
                    <svg class="size-5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path
                            d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z" />
                        <path d="m3.3 7 8.7 5 8.7-5" />
                        <path d="M12 22V12" />
                    </svg>
                </div>
                <div>
                    <p class="text-lg font-bold leading-tight tracking-tight">eGudang</p>
                    <p class="text-[10px] font-semibold uppercase tracking-[0.2em] text-emerald-100/70">
                        Inventory Management
                    </p>
                </div>
            </div>

            {{-- Headline & Kartu Alur Kerja --}}
            <div class="relative z-10 my-auto py-12">
                <h1 class="text-4xl font-bold leading-[1.15] tracking-tight text-white xl:text-5xl">
                    Satu tempat.<br>
                    Semua stok<br>
                    terkendali.
                </h1>
                <p class="mt-5 max-w-md text-sm leading-relaxed text-emerald-50/75 xl:text-base">
                    Dari barang masuk hingga laporan inventaris.<br>
                    Kelola operasional dengan lebih tenang.
                </p>

                <div class="mt-10 max-w-md rounded-2xl border border-white/15 bg-white/5 p-6 backdrop-blur-xs">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-emerald-200/80">
                        Workspace Anda, lebih teratur
                    </p>
                    <p class="mt-2 text-lg font-semibold text-white">
                        Inventaris siap dipantau
                    </p>

                    <ol class="mt-5 space-y-3 text-sm text-emerald-50/90">
                        <li class="flex items-center gap-3">
                            <span
                                class="inline-flex size-7 shrink-0 items-center justify-center rounded-lg bg-white/10 text-xs font-bold text-emerald-200">01</span>
                            <span>Catat barang dan kategori</span>
                        </li>
                        <li class="flex items-center gap-3">
                            <span
                                class="inline-flex size-7 shrink-0 items-center justify-center rounded-lg bg-white/10 text-xs font-bold text-emerald-200">02</span>
                            <span>Pantau pergerakan stok</span>
                        </li>
                        <li class="flex items-center gap-3">
                            <span
                                class="inline-flex size-7 shrink-0 items-center justify-center rounded-lg bg-white/10 text-xs font-bold text-emerald-200">03</span>
                            <span>Ambil keputusan dari laporan</span>
                        </li>
                    </ol>

                    <p class="mt-5 border-t border-white/10 pt-4 text-xs text-emerald-100/65">
                        Akurat dalam data. Lancar dalam operasional.
                    </p>
                </div>
            </div>

            {{-- Footer --}}
            <footer class="relative z-10 flex flex-wrap items-center gap-x-5 gap-y-2 text-xs text-emerald-100/60">
                <span>&copy;2026 eGudang</span>
                <button type="button" data-open-modal="infoModal" data-modal-title="Kebijakan Privasi"
                    data-modal-body="Data inventaris, transaksi, dan akun hanya digunakan untuk keperluan operasional internal gudang."
                    class="transition hover:text-white">
                    Kebijakan Privasi
                </button>
                <button type="button" data-open-modal="infoModal" data-modal-title="Bantuan"
                    data-modal-body="Jika mengalami kendala saat masuk ke workspace, hubungi administrator gudang Anda."
                    class="transition hover:text-white">
                    Bantuan
                </button>
            </footer>
        </aside>

        {{-- Panel Kanan: Form Masuk --}}
        <main class="flex flex-col justify-center px-6 py-12 sm:px-10 lg:col-span-6 lg:px-16 xl:px-24">
            <div class="mx-auto w-full max-w-md">

                {{-- Brand ringkas khusus layar mobile/tablet --}}
                <div class="mb-8 flex items-center gap-3 lg:hidden">
                    <div class="flex size-10 items-center justify-center rounded-xl bg-[#164b3b] text-white">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path
                                d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z" />
                            <path d="m3.3 7 8.7 5 8.7-5" />
                            <path d="M12 22V12" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-lg font-bold leading-tight text-[#1a2b23]">eGudang</p>
                        <p class="text-[10px] font-semibold uppercase tracking-[0.2em] text-[#5c6862]">
                            Inventory Management
                        </p>
                    </div>
                </div>

                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[#164b3b]">
                    Selamat datang kembali
                </p>
                <h2 class="mt-2 text-3xl font-bold tracking-tight text-[#1a2b23] sm:text-4xl">
                    Masuk ke workspace
                </h2>
                <p class="mt-2 text-sm text-[#5c6862] sm:text-base">
                    Lanjutkan pengelolaan gudang Anda hari ini.
                </p>

                {{-- Pesan sukses (mis. setelah logout) --}}
                @if (session('status'))
                    <div
                        class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
                        {{ session('status') }}
                    </div>
                @endif

                {{-- Pesan error validasi / gagal login --}}
                @if ($errors->any())
                    <div class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"
                        role="alert">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('login.store') }}" class="mt-8 space-y-5">
                    @csrf

                    {{-- Input Email --}}
                    <div>
                        <label for="email" class="block text-sm font-medium text-[#1a2b23]">
                            Email
                        </label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}"
                            placeholder="nama@perusahaan.com" autocomplete="email" autofocus required
                            class="mt-2 block w-full rounded-xl border border-[#e0e3dd] bg-white px-4 py-3 text-sm text-[#1a2b23] placeholder:text-[#8b948e] transition focus:border-[#164b3b] focus:ring-2 focus:ring-[#164b3b]/15 focus:outline-none @error('email') border-red-400 focus:border-red-500 focus:ring-red-200 @enderror">
                    </div>

                    {{-- Input Kata Sandi + Toggle Tampilkan --}}
                    <div>
                        <label for="password" class="block text-sm font-medium text-[#1a2b23]">
                            Kata sandi
                        </label>
                        <div class="relative mt-2">
                            <input id="password" name="password" type="password" placeholder="Masukkan kata sandi"
                                autocomplete="current-password" required
                                class="block w-full rounded-xl border border-[#e0e3dd] bg-white py-3 pl-4 pr-28 text-sm text-[#1a2b23] placeholder:text-[#8b948e] transition focus:border-[#164b3b] focus:ring-2 focus:ring-[#164b3b]/15 focus:outline-none @error('password') border-red-400 focus:border-red-500 focus:ring-red-200 @enderror">
                            <button id="togglePassword" type="button" aria-controls="password" aria-pressed="false"
                                class="absolute inset-y-0 right-0 flex items-center px-4 text-xs font-medium text-[#5c6862] transition hover:text-[#164b3b] focus:outline-none">
                                Tampilkan
                            </button>
                        </div>
                    </div>

                    {{-- Ingat Saya & Lupa Kata Sandi --}}
                    <div class="flex items-center justify-between gap-4 pt-1">
                        <label for="remember"
                            class="inline-flex cursor-pointer items-center gap-2.5 text-sm text-[#5c6862] select-none">
                            <input id="remember" name="remember" type="checkbox" value="1"
                                @checked(old('remember'))
                                class="size-4 rounded border-[#cfd5ce] text-[#164b3b] focus:ring-[#164b3b]/25">
                            <span>Ingat saya</span>
                        </label>

                        <button type="button" data-open-modal="infoModal" data-modal-title="Lupa kata sandi?"
                            data-modal-body="Untuk keamanan gudang, reset kata sandi dilakukan langsung oleh Admin. Silakan hubungi Admin eGudang untuk dibuatkan kata sandi baru."
                            class="text-sm font-semibold text-[#164b3b] transition hover:text-[#10382c] hover:underline focus:outline-none">
                            Lupa kata sandi?
                        </button>
                    </div>

                    {{-- Tombol Masuk --}}
                    <button type="submit"
                        class="mt-2 flex w-full cursor-pointer items-center justify-center rounded-xl bg-[#164b3b] px-4 py-3.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#10382c] focus:ring-2 focus:ring-[#164b3b]/30 focus:ring-offset-2 focus:ring-offset-[#f8f8f4] focus:outline-none active:scale-[0.99]">
                        Masuk
                    </button>
                </form>

                {{-- Prompt Buat Akun --}}
                <p class="mt-6 text-center text-sm text-[#5c6862]">
                    Belum punya akun?
                    <a href="{{ route('register') }}"
                        class="font-semibold text-[#164b3b] transition hover:text-[#10382c] hover:underline focus:outline-none">
                        Buat akun
                    </a>
                </p>

                <p class="mt-10 text-center text-xs text-[#8b948e] lg:hidden">
                    &copy;2026 eGudang
                </p>
            </div>
        </main>
    </div>

    {{-- Modal Informasi Sederhana --}}
    <div id="infoModal"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-[#10261f]/45 p-4 backdrop-blur-[2px]"
        role="dialog" aria-modal="true" aria-labelledby="infoModalTitle">
        <div class="w-full max-w-sm rounded-2xl border border-[#e0e3dd] bg-white p-6 shadow-xl">
            <h3 id="infoModalTitle" class="text-lg font-bold text-[#1a2b23]">Informasi</h3>
            <p id="infoModalBody" class="mt-2 text-sm leading-relaxed text-[#5c6862]"></p>
            <div class="mt-6 flex justify-end">
                <button id="closeModal" type="button"
                    class="rounded-xl bg-[#164b3b] px-4 py-2 text-sm font-semibold text-white transition hover:bg-[#10382c]">
                    Mengerti
                </button>
            </div>
        </div>
    </div>

    <script>
        // Toggle tampilkan / sembunyikan kata sandi
        const passwordInput = document.getElementById('password');
        const toggleButton = document.getElementById('togglePassword');

        toggleButton.addEventListener('click', () => {
            const isHidden = passwordInput.type === 'password';
            passwordInput.type = isHidden ? 'text' : 'password';
            toggleButton.textContent = isHidden ? 'Sembunyikan' : 'Tampilkan';
            toggleButton.setAttribute('aria-pressed', String(isHidden));
        });

        // Modal informasi untuk tautan bantuan / lupa kata sandi
        const modal = document.getElementById('infoModal');
        const modalTitle = document.getElementById('infoModalTitle');
        const modalBody = document.getElementById('infoModalBody');
        const closeModalBtn = document.getElementById('closeModal');

        function closeModal() {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        document.querySelectorAll('[data-open-modal="infoModal"]').forEach((trigger) => {
            trigger.addEventListener('click', () => {
                modalTitle.textContent = trigger.dataset.modalTitle;
                modalBody.textContent = trigger.dataset.modalBody;
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            });
        });

        closeModalBtn.addEventListener('click', closeModal);
        modal.addEventListener('click', (event) => {
            if (event.target === modal) closeModal();
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !modal.classList.contains('hidden')) closeModal();
        });
    </script>
</body>

</html>
