<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#163a63">
    <title>@yield('title', 'SimplePOS')</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('icon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="min-h-screen bg-[#f3f6fa] font-sans text-[#20354a] antialiased">
    @php
        $navItems = [
            ['route' => 'dashboard',        'active' => 'dashboard',    'label' => 'Dashboard', 'icon' => 'house'],
            ['route' => 'categories.index', 'active' => 'categories.*', 'label' => 'Kategori',  'icon' => 'notebook-tabs'],
            ['route' => 'products.index',   'active' => 'products.*',   'label' => 'Produk',    'icon' => 'package'],
        ];
    @endphp

    <div id="app-shell" class="min-h-screen md:flex">
        <!-- Backdrop gelap saat sidebar terbuka di layar kecil -->
        <button
            id="sidebar-backdrop"
            type="button"
            aria-label="Tutup menu dengan latar"
            class="fixed inset-0 z-30 hidden bg-slate-900/40 md:hidden"
        ></button>

        <!-- Sidebar -->
        <aside
            id="app-sidebar"
            class="fixed inset-y-0 left-0 z-40 flex w-64 shrink-0 -translate-x-full flex-col bg-[#163a63] text-white transition-[width,transform] duration-200 ease-out motion-reduce:transition-none md:translate-x-0"
        >
            <!-- Brand -->
            <div class="sidebar-brand-row flex min-h-[68px] items-center justify-between border-b border-white/15 px-5">
                <a
                    href="{{ route('dashboard') }}"
                    aria-label="SimplePOS, dashboard"
                    class="inline-flex items-center focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-white"
                >
                    <span data-sidebar-label class="flex h-12 w-40 items-center justify-center overflow-hidden rounded-md bg-white p-1">
                        <img
                            src="{{ asset('logo.png') }}"
                            alt="SimplePOS"
                            width="2172"
                            height="724"
                            class="h-full w-full object-contain"
                        >
                    </span>
                    <img
                        src="{{ asset('icon.png') }}"
                        alt=""
                        aria-hidden="true"
                        width="1236"
                        height="1273"
                        class="sidebar-logo-icon hidden h-10 w-10 shrink-0 rounded-md object-contain"
                    >
                </a>

                <!-- Tombol tutup sidebar di mobile -->
                <button
                    id="sidebar-close-btn"
                    type="button"
                    aria-label="Tutup menu navigasi"
                    class="inline-flex h-11 w-11 items-center justify-center rounded-md text-[#d0deec] transition-colors hover:bg-white/10 hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white md:hidden"
                >
                    <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M18 6 6 18" />
                        <path d="m6 6 12 12" />
                    </svg>
                </button>
            </div>

            <p data-sidebar-label class="px-5 pb-2 pt-6 text-[11px] font-semibold text-[#d0deec]">Daftar menu</p>

            <!-- Daftar menu -->
            <nav aria-label="Navigasi utama" class="space-y-1 px-3 py-1">
                @foreach ($navItems as $item)
                    @php
                        $isActive = request()->routeIs($item['active']);
                    @endphp

                    <a
                        href="{{ route($item['route']) }}"
                        @if ($isActive) aria-current="page" @endif
                        aria-label="{{ $item['label'] }}"
                        title="{{ $item['label'] }}"
                        class="{{ \Illuminate\Support\Arr::toCssClasses([
                            'sidebar-nav-item flex min-h-11 items-center rounded-md border-l-2 px-3 text-[13px] transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white',
                            'border-white bg-white/12 font-semibold text-white' => $isActive,
                            'border-transparent text-[#d0deec] hover:bg-white/10 hover:text-white' => ! $isActive,
                        ]) }}"
                    >
                        <span class="flex items-center gap-3">
                            @if ($item['icon'] === 'house')
                                <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-house shrink-0">
                                    <path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8" />
                                    <path d="M3 10a2 2 0 0 1 .709-1.528l7-6a2 2 0 0 1 2.582 0l7 6A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" />
                                </svg>
                            @elseif ($item['icon'] === 'notebook-tabs')
                                <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-notebook-tabs shrink-0">
                                    <path d="M2 6h4" />
                                    <path d="M2 10h4" />
                                    <path d="M2 14h4" />
                                    <path d="M2 18h4" />
                                    <rect width="16" height="20" x="4" y="2" rx="2" />
                                    <path d="M15 2v20" />
                                    <path d="M15 7h5" />
                                    <path d="M15 12h5" />
                                    <path d="M15 17h5" />
                                </svg>
                            @elseif ($item['icon'] === 'package')
                                <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-package shrink-0">
                                    <path d="M11 21.73a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73z" />
                                    <path d="M12 22V12" />
                                    <polyline points="3.29 7 12 12 20.71 7" />
                                    <path d="m7.5 4.27 9 5.15" />
                                </svg>
                            @endif
                            <span data-sidebar-label>{{ $item['label'] }}</span>
                        </span>
                    </a>
                @endforeach

                <a
                    href="{{ route('cashier.index') }}"
                    @if (request()->routeIs('cashier.*')) aria-current="page" @endif
                    aria-label="Kasir"
                    title="Kasir"
                    class="{{ \Illuminate\Support\Arr::toCssClasses([
                        'sidebar-nav-item flex min-h-11 items-center rounded-md border-l-2 px-3 text-[13px] transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white',
                        'border-white bg-white/12 font-semibold text-white' => request()->routeIs('cashier.*'),
                        'border-transparent text-[#d0deec] hover:bg-white/10 hover:text-white' => ! request()->routeIs('cashier.*'),
                    ]) }}"
                >
                    <span class="flex items-center gap-3">
                        <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-users-round shrink-0">
                            <path d="M18 21a8 8 0 0 0-16 0" />
                            <circle cx="10" cy="8" r="5" />
                            <path d="M22 20c0-3.37-2-6.5-4-8a5 5 0 0 0-.45-8.3" />
                        </svg>
                        <span data-sidebar-label>Kasir</span>
                    </span>
                </a>

                <a
                    href="{{ route('transactions.index') }}"
                    @if (request()->routeIs('transactions.*')) aria-current="page" @endif
                    aria-label="Riwayat Transaksi"
                    title="Riwayat Transaksi"
                    class="{{ \Illuminate\Support\Arr::toCssClasses([
                        'sidebar-nav-item flex min-h-11 items-center rounded-md border-l-2 px-3 text-[13px] transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white',
                        'border-white bg-white/12 font-semibold text-white' => request()->routeIs('transactions.*'),
                        'border-transparent text-[#d0deec] hover:bg-white/10 hover:text-white' => ! request()->routeIs('transactions.*'),
                    ]) }}"
                >
                    <span class="flex items-center gap-3">
                        <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-rotate-ccw-clock shrink-0">
                            <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8" />
                            <path d="M3 3v5h5" />
                            <path d="M12 7v5l4 2" />
                        </svg>
                        <span data-sidebar-label>Riwayat Transaksi</span>
                    </span>
                </a>

                <a
                    href="{{ route('discounts.index') }}"
                    @if (request()->routeIs('discounts.*')) aria-current="page" @endif
                    aria-label="Discount"
                    title="Discount"
                    class="{{ \Illuminate\Support\Arr::toCssClasses([
                        'sidebar-nav-item flex min-h-11 items-center rounded-md border-l-2 px-3 text-[13px] transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white',
                        'border-white bg-white/12 font-semibold text-white' => request()->routeIs('discounts.*'),
                        'border-transparent text-[#d0deec] hover:bg-white/10 hover:text-white' => ! request()->routeIs('discounts.*'),
                    ]) }}"
                >
                    <span class="flex items-center gap-3">
                        <svg xmlns="http://www.w3.org/2000/svg" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-ticket-percent preview-icon"><path d="M2 9a3 3 0 1 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 1 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z"/><path d="M9 9h.01"/><path d="m15 9-6 6"/><path d="M15 15h.01"/></svg>
                            <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8" />
                            <path d="M3 3v5h5" />
                            <path d="M12 7v5l4 2" />
                        </svg>
                        <span data-sidebar-label>Discount</span>
                    </span>
                </a>


            </nav>

            <div class="flex-1"></div>

            <!-- Informasi tanggal (sejajar dengan daftar menu di atasnya) -->
            <div class="border-t border-white/15 px-3 py-3.5">
                <div class="sidebar-footer-content flex items-center gap-3 px-3">
                    <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-calendar shrink-0 text-[#b8d2ea]">
                        <path d="M8 2v4" />
                        <path d="M16 2v4" />
                        <rect width="18" height="18" x="3" y="4" rx="2" />
                        <path d="M3 10h18" />
                    </svg>
                    <div data-sidebar-label class="min-w-0">
                        <p class="text-[10px] leading-4 text-[#b8d2ea]">Hari ini</p>
                        <p class="truncate text-xs font-medium leading-4 text-white">
                            {{ now()->locale('id')->translatedFormat('d M Y') }}
                        </p>
                    </div>
                </div>
            </div>
        </aside>

        <!-- Konten utama + Topbar -->
        <div id="main-content" class="min-w-0 flex-1 transition-[margin] duration-200 ease-out motion-reduce:transition-none md:ml-64">
            <header class="sticky top-0 z-20 border-b border-[#dbe3ec] bg-white">
                <div class="mx-auto flex min-h-[68px] max-w-[1440px] items-center justify-between gap-4 px-5 sm:px-8 lg:px-10">
                    <!-- Hamburger + Heading halaman -->
                    <div class="flex items-center gap-3">
                        <button
                            id="sidebar-toggle-btn"
                            type="button"
                            aria-label="Ciutkan navigasi"
                            aria-controls="app-sidebar"
                            aria-expanded="true"
                            class="inline-flex h-11 w-11 items-center justify-center rounded-md border border-[#cbd7e3] text-[#263e56] transition-colors hover:border-[#8da9c3] hover:bg-[#f3f7fb] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]"
                        >
                            <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="4" x2="20" y1="12" y2="12" />
                                <line x1="4" x2="20" y1="6" y2="6" />
                                <line x1="4" x2="20" y1="18" y2="18" />
                            </svg>
                        </button>

                        <p class="text-lg font-semibold text-[#263e56]">
                            @yield('page-heading', 'Dashboard')
                        </p>
                    </div>

                    <!-- Profil user + Dropdown Keluar -->
                    <div class="relative">
                        <button
                            id="profile-menu-btn"
                            type="button"
                            aria-label="Menu profil"
                            aria-expanded="false"
                            aria-controls="profile-dropdown"
                            class="flex items-center gap-2.5 rounded-md px-2.5 py-1.5 text-left transition-colors hover:bg-[#f3f7fb] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]"
                        >
                            <div class="hidden min-w-0 text-right sm:block">
                                <p class="truncate text-[13px] font-semibold leading-5 text-[#20354a]">
                                    {{ auth()->user()->username }}
                                </p>
                                <p class="text-[11px] leading-4 text-[#53677d]">
                                    {{ auth()->user()->role === 'admin' ? 'Administrator' : 'Kasir' }}
                                </p>
                            </div>

                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#e9f1f9] text-[#163a63]">
                                <svg xmlns="http://www.w3.org/2000/svg" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-user preview-icon">
                                <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/>
                                <circle cx="12" cy="7" r="4"/>
                                </svg>
                            </span>

                            <svg
                                id="profile-chevron"
                                xmlns="http://www.w3.org/2000/svg"
                                width="15"
                                height="15"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                class="text-[#53677d] transition-transform duration-150"
                            >
                                <path d="m6 9 6 6 6-6" />
                            </svg>
                        </button>

                        <!-- Dropdown menu -->
                        <div
                            id="profile-dropdown"
                            aria-labelledby="profile-menu-btn"
                            class="absolute right-0 top-full z-50 mt-2 hidden w-48 rounded-lg border border-[#dbe3ec] bg-white py-1.5 shadow-sm"
                        >
                            <div class="border-b border-[#e7edf3] px-3.5 py-2 sm:hidden">
                                <p class="truncate text-xs font-semibold text-[#20354a]">{{ auth()->user()->username }}</p>
                                <p class="text-[11px] text-[#53677d]">
                                    {{ auth()->user()->role === 'admin' ? 'Administrator' : 'Kasir' }}
                                </p>
                            </div>

                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button
                                    type="submit"
                                    class="flex min-h-11 w-full items-center gap-2.5 px-3.5 py-2 text-left text-xs font-semibold text-[#b91c1c] transition-colors hover:bg-red-50 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-[#2b6da8]"
                                >
                                    <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                                        <polyline points="16 17 21 12 16 7" />
                                        <line x1="21" x2="9" y1="12" y2="12" />
                                    </svg>
                                    <span>Keluar</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <main class="mx-auto max-w-[1440px] px-5 py-7 sm:px-8 sm:py-9 lg:px-10">
                @if (session('success'))
                    <div role="status" class="mb-5 rounded-md border border-green-200 bg-green-50 px-4 py-3 text-xs font-medium text-green-800">
                        {{ session('success') }}
                    </div>
                @endif

                @if (session('error'))
                    <div role="alert" class="mb-5 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-xs font-medium text-red-800">
                        {{ session('error') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div role="alert" class="mb-5 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-xs text-red-800">
                        <ul class="list-inside list-disc space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                @yield('content')
            </main>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const appShell = document.getElementById('app-shell');
            const sidebar = document.getElementById('app-sidebar');
            const mainContent = document.getElementById('main-content');
            const backdrop = document.getElementById('sidebar-backdrop');
            const toggleBtn = document.getElementById('sidebar-toggle-btn');
            const closeBtn = document.getElementById('sidebar-close-btn');
            const profileBtn = document.getElementById('profile-menu-btn');
            const profileDropdown = document.getElementById('profile-dropdown');
            const profileChevron = document.getElementById('profile-chevron');
            const desktopBreakpoint = window.matchMedia('(min-width: 48rem)');
            let desktopCollapsed = false;
            let mobileOpen = false;

            function renderSidebar() {
                if (!appShell || !sidebar || !mainContent || !toggleBtn) {
                    return;
                }

                const isDesktop = desktopBreakpoint.matches;
                appShell.classList.toggle('sidebar-collapsed', isDesktop && desktopCollapsed);
                sidebar.classList.toggle('-translate-x-full', !isDesktop && !mobileOpen);
                backdrop?.classList.toggle('hidden', isDesktop || !mobileOpen);
                mainContent.inert = !isDesktop && mobileOpen;
                toggleBtn.setAttribute('aria-expanded', String(isDesktop ? !desktopCollapsed : mobileOpen));
                toggleBtn.setAttribute(
                    'aria-label',
                    isDesktop
                        ? (desktopCollapsed ? 'Perluas navigasi' : 'Ciutkan navigasi')
                        : (mobileOpen ? 'Tutup navigasi' : 'Buka navigasi'),
                );
            }

            toggleBtn?.addEventListener('click', () => {
                if (desktopBreakpoint.matches) {
                    desktopCollapsed = !desktopCollapsed;
                } else {
                    mobileOpen = !mobileOpen;
                }
                renderSidebar();

                if (mobileOpen && !desktopBreakpoint.matches) {
                    closeBtn?.focus();
                }
            });

            closeBtn?.addEventListener('click', () => {
                mobileOpen = false;
                renderSidebar();
                toggleBtn?.focus();
            });

            backdrop?.addEventListener('click', () => {
                mobileOpen = false;
                renderSidebar();
                toggleBtn?.focus();
            });

            desktopBreakpoint.addEventListener('change', () => {
                mobileOpen = false;
                renderSidebar();
            });
            renderSidebar();

            function closeDropdown() {
                profileDropdown?.classList.add('hidden');
                profileBtn?.setAttribute('aria-expanded', 'false');
                profileChevron?.classList.remove('rotate-180');
            }

            profileBtn?.addEventListener('click', () => {
                const isOpen = !profileDropdown?.classList.contains('hidden');
                if (!isOpen) {
                    profileDropdown?.classList.remove('hidden');
                    profileBtn.setAttribute('aria-expanded', 'true');
                    profileChevron?.classList.add('rotate-180');
                    profileDropdown?.querySelector('button[type="submit"]')?.focus();
                } else {
                    closeDropdown();
                }
            });

            document.addEventListener('click', (e) => {
                if (
                    profileDropdown &&
                    !profileDropdown.classList.contains('hidden') &&
                    e.target instanceof Node &&
                    !profileDropdown.contains(e.target) &&
                    !profileBtn?.contains(e.target)
                ) {
                    closeDropdown();
                }
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    if (profileDropdown && !profileDropdown.classList.contains('hidden')) {
                        closeDropdown();
                        profileBtn?.focus();
                    }

                    if (!desktopBreakpoint.matches && mobileOpen) {
                        mobileOpen = false;
                        renderSidebar();
                        toggleBtn?.focus();
                    }
                }
            });
        });
    </script>

    @stack('scripts')
</body>
</html>