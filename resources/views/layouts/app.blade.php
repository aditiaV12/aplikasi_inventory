<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · eGudang</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-[#f8f8f4] text-[#1a2b23] antialiased"
    style="font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;">

    @php
        $user = auth()->user();
        $userName = $user?->name ?? 'Pengguna';
        $userRole = $user?->role?->value ?? 'petugas';
        $roleLabel = $userRole === 'admin' ? 'Administrator' : 'Petugas Gudang';
        $userInitial = mb_strtoupper(mb_substr($userName, 0, 1));
        $isMasterActive = request()->routeIs('products.*', 'categories.*', 'partners.*');
        $todayLabel = $inventorySettings->now()->locale('id')->translatedFormat('d F Y');
    @endphp

    {{-- Backdrop mobile --}}
    <div id="sidebarBackdrop" class="fixed inset-0 z-30 hidden bg-[#0b2a20]/50 backdrop-blur-[1px] lg:hidden"></div>

    {{-- Sidebar Kiri --}}
    <aside id="sidebar"
        class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col bg-[#123f31] text-white transition-transform duration-200 ease-out lg:translate-x-0">

        {{-- Brand Header --}}
        <div class="flex h-16 shrink-0 items-center justify-between border-b border-white/10 px-5">
            <a href="{{ Route::has('dashboard') ? route('dashboard') : url('/dashboard') }}"
                class="flex items-center gap-3">
                <div class="flex size-9 items-center justify-center rounded-xl bg-white/10 ring-1 ring-white/20">
                    <svg class="size-5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path
                            d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z" />
                        <path d="m3.3 7 8.7 5 8.7-5" />
                        <path d="M12 22V12" />
                    </svg>
                </div>
                <div>
                    <p class="text-base font-bold leading-tight tracking-tight">eGudang</p>
                    <p class="text-[9px] font-semibold uppercase tracking-[0.2em] text-emerald-100/70">
                        Inventory Management
                    </p>
                </div>
            </a>

            <button id="closeSidebar" type="button" aria-label="Tutup navigasi"
                class="rounded-lg p-1.5 text-emerald-100/75 transition hover:bg-white/10 hover:text-white lg:hidden">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                    stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 6 6 18" />
                    <path d="m6 6 12 12" />
                </svg>
            </button>
        </div>

        {{-- Menu Navigasi --}}
        <nav class="flex-1 space-y-6 overflow-y-auto px-3.5 py-5 text-sm">

            {{-- Grup: WORKSPACE --}}
            <div>
                <p class="mb-2 px-3 text-[10px] font-semibold uppercase tracking-[0.18em] text-emerald-200/60">
                    Workspace
                </p>

                <div class="space-y-1">
                    {{-- Dashboard --}}
                    <a href="{{ Route::has('dashboard') ? route('dashboard') : url('/dashboard') }}"
                        class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-medium transition {{ request()->routeIs('dashboard') ? 'bg-white/15 text-white shadow-sm ring-1 ring-white/10' : 'text-emerald-50/75 hover:bg-white/10 hover:text-white' }}">
                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <rect width="7" height="9" x="3" y="3" rx="1" />
                            <rect width="7" height="5" x="14" y="3" rx="1" />
                            <rect width="7" height="9" x="14" y="12" rx="1" />
                            <rect width="7" height="5" x="3" y="16" rx="1" />
                        </svg>
                        <span>Dashboard</span>
                    </a>

                    {{-- Master Data (Dropdown) --}}
                    <div>
                        <button id="toggleMasterData" type="button" aria-expanded="{{ $isMasterActive ? 'true' : 'false' }}"
                            aria-controls="masterDataMenu"
                            class="flex w-full cursor-pointer items-center justify-between gap-3 rounded-xl px-3 py-2.5 font-medium transition {{ $isMasterActive ? 'bg-white/10 text-white' : 'text-emerald-50/75 hover:bg-white/10 hover:text-white' }}">
                            <span class="flex items-center gap-3">
                                <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z" />
                                    <path d="m3.3 7 8.7 5 8.7-5" />
                                    <path d="M12 22V12" />
                                </svg>
                                <span>Master Data</span>
                            </span>
                            <svg id="masterDataChevron"
                                class="size-4 shrink-0 text-emerald-100/70 transition-transform duration-200 {{ $isMasterActive ? 'rotate-180' : '' }}"
                                viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                stroke-linecap="round" stroke-linejoin="round">
                                <path d="m6 9 6 6 6-6" />
                            </svg>
                        </button>

                        <div id="masterDataMenu"
                            class="mt-1 space-y-0.5 border-l border-white/15 pl-4 ml-5 {{ $isMasterActive ? '' : 'hidden' }}">
                            <a href="{{ Route::has('products.index') ? route('products.index') : '#' }}"
                                class="block rounded-lg px-3 py-2 text-[13px] font-medium transition {{ request()->routeIs('products.*') ? 'bg-white/10 text-white' : 'text-emerald-50/70 hover:bg-white/10 hover:text-white' }}">
                                Barang
                            </a>
                            <a href="{{ Route::has('categories.index') ? route('categories.index') : '#' }}"
                                class="block rounded-lg px-3 py-2 text-[13px] font-medium transition {{ request()->routeIs('categories.*') ? 'bg-white/10 text-white' : 'text-emerald-50/70 hover:bg-white/10 hover:text-white' }}">
                                Kategori
                            </a>
                            <a href="{{ Route::has('partners.index') ? route('partners.index') : '#' }}"
                                class="block rounded-lg px-3 py-2 text-[13px] font-medium transition {{ request()->routeIs('partners.*') ? 'bg-white/10 text-white' : 'text-emerald-50/70 hover:bg-white/10 hover:text-white' }}">
                                Mitra / Supplier
                            </a>
                        </div>
                    </div>

                    {{-- Stock Movement --}}
                    <a href="{{ Route::has('transactions.index') ? route('transactions.index') : '#' }}"
                        class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-medium transition {{ request()->routeIs('transactions.*') ? 'bg-white/15 text-white shadow-sm ring-1 ring-white/10' : 'text-emerald-50/75 hover:bg-white/10 hover:text-white' }}">
                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m16 3 4 4-4 4" />
                            <path d="M20 7H4" />
                            <path d="m8 21-4-4 4-4" />
                            <path d="M4 17h16" />
                        </svg>
                        <span>Stock Movement</span>
                    </a>

                    {{-- Reports --}}
                    <a href="{{ Route::has('reports.index') ? route('reports.index') : '#' }}"
                        class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-medium transition {{ request()->routeIs('reports.*') ? 'bg-white/15 text-white shadow-sm ring-1 ring-white/10' : 'text-emerald-50/75 hover:bg-white/10 hover:text-white' }}">
                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 3v18h18" />
                            <path d="M18 17V9" />
                            <path d="M13 17V5" />
                            <path d="M8 17v-3" />
                        </svg>
                        <span>Reports</span>
                    </a>
                </div>
            </div>

            {{-- Grup: PREFERENCES --}}
            <div>
                <p class="mb-2 px-3 text-[10px] font-semibold uppercase tracking-[0.18em] text-emerald-200/60">
                    Preferences
                </p>

                <div class="space-y-1">
                    @can('manage-settings')
                    <a href="{{ route('settings.index') }}"
                        class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-medium transition {{ request()->routeIs('settings.*') ? 'bg-white/15 text-white shadow-sm ring-1 ring-white/10' : 'text-emerald-50/75 hover:bg-white/10 hover:text-white' }}">
                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z" />
                            <circle cx="12" cy="12" r="3" />
                        </svg>
                        <span>Settings</span>
                    </a>
                    @endcan

                    <a href="{{ route('notifications.index') }}"
                        class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-medium transition {{ request()->routeIs('notifications.*') ? 'bg-white/15 text-white shadow-sm ring-1 ring-white/10' : 'text-emerald-50/75 hover:bg-white/10 hover:text-white' }}">
                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9" />
                            <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0" />
                        </svg>
                        <span>Notifikasi</span>
                    </a>

                    @if ($userRole === 'admin')
                        <a href="{{ Route::has('users.index') ? route('users.index') : '#' }}"
                            class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-medium transition {{ request()->routeIs('users.*') ? 'bg-white/15 text-white shadow-sm ring-1 ring-white/10' : 'text-emerald-50/75 hover:bg-white/10 hover:text-white' }}">
                            <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                                <circle cx="9" cy="7" r="4" />
                                <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                                <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                            </svg>
                            <span>Kelola Pengguna</span>
                        </a>
                    @endif
                </div>
            </div>

            {{-- Kartu Bantuan --}}
            <div class="rounded-2xl border border-white/10 bg-white/5 p-4">
                <p class="text-sm font-semibold text-white">Butuh bantuan?</p>
                <p class="mt-1 text-xs leading-relaxed text-emerald-100/70">
                    Tim kami siap membantu.
                </p>
                <button id="openHelpModal" type="button"
                    class="mt-3 inline-flex cursor-pointer items-center gap-1.5 text-xs font-semibold text-emerald-200 transition hover:text-white">
                    <span>Buka pusat bantuan</span>
                    <span aria-hidden="true">&rarr;</span>
                </button>
            </div>
        </nav>

        {{-- Profil & Log out --}}
        <div class="shrink-0 space-y-2 border-t border-white/10 p-3.5">
            <div class="flex items-center gap-3 rounded-xl bg-white/5 px-3 py-2.5">
                <div
                    class="flex size-9 shrink-0 items-center justify-center rounded-full bg-emerald-200/20 text-sm font-bold text-emerald-100 ring-1 ring-white/15">
                    {{ $userInitial }}
                </div>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold text-white">{{ $userName }}</p>
                    <p class="truncate text-[11px] text-emerald-200/75">{{ $roleLabel }}</p>
                </div>
            </div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                    class="flex w-full cursor-pointer items-center gap-2.5 rounded-xl px-3 py-2 text-sm font-medium text-emerald-100/80 transition hover:bg-white/10 hover:text-white">
                    <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                        <polyline points="16 17 21 12 16 7" />
                        <line x1="21" x2="9" y1="12" y2="12" />
                    </svg>
                    <span>Log out</span>
                </button>
            </form>
        </div>
    </aside>

    {{-- Area Utama --}}
    <div class="flex min-h-screen flex-col lg:pl-64">

        {{-- Topbar --}}
        <header
            class="sticky top-0 z-20 flex h-16 shrink-0 items-center justify-between gap-4 border-b border-[#e0e3dd] bg-[#f8f8f4]/90 px-4 backdrop-blur-sm sm:px-6 lg:px-8">
            <div class="flex min-w-0 items-center gap-3">
                <button id="openSidebar" type="button" aria-label="Buka navigasi"
                    class="rounded-xl border border-[#e0e3dd] bg-white p-2 text-[#1a2b23] transition hover:bg-[#eff1ec] lg:hidden">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round">
                        <line x1="4" x2="20" y1="6" y2="6" />
                        <line x1="4" x2="20" y1="12" y2="12" />
                        <line x1="4" x2="20" y1="18" y2="18" />
                    </svg>
                </button>

                <nav aria-label="Breadcrumb" class="flex min-w-0 items-center gap-2 text-sm">
                    <span class="hidden text-[#8b948e] sm:inline">Workspace</span>
                    <span class="hidden text-[#cfd5ce] sm:inline">/</span>
                    <span class="truncate font-semibold text-[#1a2b23]">
                        @hasSection('breadcrumb')
                            @yield('breadcrumb')
                        @else
                            @yield('page_title', 'Dashboard')
                        @endif
                    </span>
                </nav>
            </div>

            <div class="flex shrink-0 items-center gap-3">
                <span
                    class="hidden items-center gap-1.5 rounded-xl border border-[#e0e3dd] bg-white px-3 py-1.5 text-xs font-medium text-[#5c6862] md:inline-flex">
                    <svg class="size-3.5 text-[#8b948e]" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <rect width="18" height="18" x="3" y="4" rx="2" ry="2" />
                        <line x1="16" x2="16" y1="2" y2="6" />
                        <line x1="8" x2="8" y1="2" y2="6" />
                        <line x1="3" x2="21" y1="10" y2="10" />
                    </svg>
                    <span>@yield('header_date', $todayLabel)</span>
                </span>

                <x-notifications.bell :notifications="$topbarNotifications" :timezone="$inventorySettings->timezone()" />

                @yield('header_actions')
            </div>
        </header>

        {{-- Konten Utama --}}
        <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="mb-5 flex items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900"
                    role="status">
                    <span>{{ session('success') }}</span>
                    <button type="button" onclick="this.parentElement.remove()"
                        class="text-xs font-semibold text-emerald-700 hover:underline">Tutup</button>
                </div>
            @endif

            @if (session('error'))
                <div class="mb-5 flex items-center justify-between gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"
                    role="alert">
                    <span>{{ session('error') }}</span>
                    <button type="button" onclick="this.parentElement.remove()"
                        class="text-xs font-semibold text-red-700 hover:underline">Tutup</button>
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"
                    role="alert">
                    <p class="font-semibold">Periksa kembali input Anda:</p>
                    <ul class="mt-1 list-disc space-y-0.5 pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>

        {{-- Footer --}}
        <footer
            class="flex flex-wrap items-center justify-between gap-2 border-t border-[#e0e3dd] px-4 py-4 text-xs text-[#8b948e] sm:px-6 lg:px-8">
            <span>&copy;2026 eGudang Inventory Management</span>
            <span>{{ $inventorySettings->get('warehouse_name') }}</span>
        </footer>
    </div>

    {{-- Modal Pusat Bantuan --}}
    <div id="helpModal"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-[#10261f]/45 p-4 backdrop-blur-[2px]"
        role="dialog" aria-modal="true" aria-labelledby="helpModalTitle">
        <div class="w-full max-w-sm rounded-2xl border border-[#e0e3dd] bg-white p-6 shadow-xl">
            <h3 id="helpModalTitle" class="text-lg font-bold text-[#1a2b23]">Pusat Bantuan eGudang</h3>
            <p class="mt-2 text-sm leading-relaxed text-[#5c6862]">
                Untuk kendala akses akun, koreksi transaksi, atau penambahan hak akses Admin, silakan hubungi pengelola
                gudang Anda.
            </p>
            <div class="mt-6 flex justify-end">
                <button id="closeHelpModal" type="button"
                    class="rounded-xl bg-[#164b3b] px-4 py-2 text-sm font-semibold text-white transition hover:bg-[#10382c]">
                    Mengerti
                </button>
            </div>
        </div>
    </div>

    <script>
        const sidebar = document.getElementById('sidebar');
        const backdrop = document.getElementById('sidebarBackdrop');
        const openBtn = document.getElementById('openSidebar');
        const closeBtn = document.getElementById('closeSidebar');

        function setSidebar(open) {
            sidebar.classList.toggle('-translate-x-full', !open);
            backdrop.classList.toggle('hidden', !open);
        }

        openBtn?.addEventListener('click', () => setSidebar(true));
        closeBtn?.addEventListener('click', () => setSidebar(false));
        backdrop?.addEventListener('click', () => setSidebar(false));

        // Dropdown Master Data
        const masterToggle = document.getElementById('toggleMasterData');
        const masterMenu = document.getElementById('masterDataMenu');
        const masterChevron = document.getElementById('masterDataChevron');

        masterToggle?.addEventListener('click', () => {
            const willOpen = masterMenu.classList.contains('hidden');
            masterMenu.classList.toggle('hidden', !willOpen);
            masterChevron.classList.toggle('rotate-180', willOpen);
            masterToggle.setAttribute('aria-expanded', String(willOpen));
        });

        // Panel notifikasi
        const notificationMenu = document.getElementById('notificationMenu');
        const notificationToggle = document.getElementById('toggleNotifications');
        const notificationPanel = document.getElementById('notificationPanel');
        const notificationTabs = notificationPanel.querySelectorAll('[data-notification-tab]');

        function setNotificationPanel(open) {
            notificationPanel.classList.toggle('hidden', !open);
            notificationToggle.setAttribute('aria-expanded', String(open));
        }

        notificationToggle.addEventListener('click', () => {
            setNotificationPanel(notificationPanel.classList.contains('hidden'));
        });

        document.addEventListener('click', (event) => {
            if (!notificationMenu.contains(event.target)) setNotificationPanel(false);
        });

        notificationTabs.forEach((tab) => {
            tab.addEventListener('click', () => {
                const unreadOnly = tab.dataset.notificationTab === 'unread';
                let visible = 0;

                notificationPanel.querySelectorAll('[data-notification-read]').forEach((item) => {
                    const show = !unreadOnly || item.dataset.notificationRead === '0';
                    item.classList.toggle('hidden', !show);
                    if (show) visible++;
                });

                notificationPanel.querySelector('[data-notification-empty]').classList.toggle('hidden', visible > 0);

                notificationTabs.forEach((other) => {
                    const active = other === tab;
                    other.setAttribute('aria-pressed', String(active));
                    other.classList.toggle('border-[#164b3b]', active);
                    other.classList.toggle('text-[#164b3b]', active);
                    other.classList.toggle('font-semibold', active);
                    other.classList.toggle('border-transparent', !active);
                    other.classList.toggle('text-[#5c6862]', !active);
                    other.classList.toggle('font-medium', !active);
                });
            });
        });

        // Modal Pusat Bantuan
        const helpModal = document.getElementById('helpModal');
        const openHelpBtn = document.getElementById('openHelpModal');
        const closeHelpBtn = document.getElementById('closeHelpModal');

        function setHelpModal(open) {
            helpModal.classList.toggle('hidden', !open);
            helpModal.classList.toggle('flex', open);
        }

        openHelpBtn?.addEventListener('click', () => setHelpModal(true));
        closeHelpBtn?.addEventListener('click', () => setHelpModal(false));
        helpModal?.addEventListener('click', (event) => {
            if (event.target === helpModal) setHelpModal(false);
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                setSidebar(false);
                setHelpModal(false);
                setNotificationPanel(false);
            }
        });
    </script>

    @stack('scripts')
</body>

</html>
