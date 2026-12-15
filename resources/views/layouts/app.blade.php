
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#163a63">
    <title>@yield('title', 'SimplePOS')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#f3f6fa] font-sans text-[#20354a] antialiased">
    <div class="min-h-screen md:flex">
        <aside class="flex w-full shrink-0 flex-col bg-[#163a63] text-white md:fixed md:inset-y-0 md:w-64">
            <div class="flex min-h-[68px] items-center border-b border-white/15 px-5">
                <a href="{{ route('dashboard') }}" aria-label="SimplePOS, dashboard" class="text-xl font-semibold tracking-[-0.04em] focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-white">
                    Simple<span class="font-normal text-[#b8d2ea]">POS</span>
                </a>
            </div>

            <p class="hidden px-5 pb-2 pt-6 text-[11px] font-semibold text-[#d0deec] md:block">Menu utama</p>

            <nav aria-label="Navigasi utama" class="flex max-w-full gap-1 overflow-x-auto px-3 py-3 md:block md:space-y-1 md:overflow-visible md:py-1">
                <a href="{{ route('dashboard') }}" aria-current="page" class="flex min-h-10 shrink-0 items-center rounded-md border-l-2 border-white bg-white/12 px-3 text-[13px] font-semibold text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                    Dashboard
                </a>

                <span aria-disabled="true" class="flex min-h-10 shrink-0 items-center justify-between gap-5 rounded-md border-l-2 border-transparent px-3 text-[13px] text-[#d0deec]">
                    Kategori
                </span>

                <span aria-disabled="true" class="flex min-h-10 shrink-0 items-center justify-between gap-5 rounded-md border-l-2 border-transparent px-3 text-[13px] text-[#d0deec]">
                    Produk
                </span>

                <span aria-disabled="true" class="flex min-h-10 shrink-0 items-center justify-between gap-5 rounded-md border-l-2 border-transparent px-3 text-[13px] text-[#d0deec]">
                    Kasir
                </span>

                <span aria-disabled="true" class="flex min-h-10 shrink-0 items-center justify-between gap-5 rounded-md border-l-2 border-transparent px-3 text-[13px] text-[#d0deec]">
                    Riwayat Transaksi
                </span>

                <span aria-disabled="true" class="flex min-h-10 shrink-0 items-center justify-between gap-5 rounded-md border-l-2 border-transparent px-3 text-[13px] text-[#d0deec]">
                    Laporan Penjualan
                </span>
            </nav>

            <div class="hidden flex-1 md:block"></div>

           
            <!-- Informasi pengguna dan tanggal -->
            <div class="hidden border-t border-white/15 px-4 py-4 md:block">
                <div class="flex items-center justify-between gap-3">

                    <!-- Username dan role di kiri -->
                    <div class="min-w-0">
                        <p class="truncate text-[13px] font-semibold leading-5 text-white">
                            {{ auth()->user()->username }}
                        </p>
                        <p class="text-[11px] leading-4 text-[#b8d2ea]">
                            {{ auth()->user()->role === 'admin' ? 'Administrator' : 'Kasir' }}
                        </p>
                    </div>

                    <!-- Tanggal di kanan -->
                    <div class="min-w-0 text-right">
                        <p class="text-[10px] text-[#b8d2ea]">
                            Hari ini
                        </p>
                        <p class="text-xs font-medium leading-5 text-white">
                            {{ now()->locale('id')->translatedFormat('d M Y') }}
                        </p>
                    </div>

                </div>
            </div>

        </aside>

        <div class="min-w-0 flex-1 md:ml-64">
            <header class="border-b border-[#dbe3ec] bg-white">
                <div class="mx-auto flex min-h-[68px] max-w-[1440px] items-center justify-between gap-4 px-5 sm:px-8 lg:px-10">

                    <div>
                        <p class="text-lg font-semibold text-[#263e56]">
                            @yield('page-heading', 'Dashboard')
                        </p>
                    </div>

                    <!-- Tombol keluar -->
                    <div class="flex items-center">
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="rounded-md border border-[#cbd7e3] px-3 py-2 text-xs font-semibold text-[#315675] transition-colors motion-reduce:transition-none hover:border-[#8da9c3] hover:bg-[#f3f7fb] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]">
                                Keluar
                            </button>
                        </form>
                    </div>

                </div>
            </header>

            <main class="mx-auto max-w-[1440px] px-5 py-7 sm:px-8 sm:py-9 lg:px-10">
                @yield('content')
            </main>
        </div>
    </div>

    @stack('scripts')
</body>
</html>