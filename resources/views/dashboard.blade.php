@extends('layouts.app')

@section('title', 'Dashboard | SimplePOS')
@section('page-heading', 'Dashboard')

@section('content')

    <div class="space-y-6">
        <section class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-semibold text-[#53677d]">Ringkasan usaha</p>
                <h1 class="mt-1.5 text-[26px] font-semibold tracking-[-0.035em] text-[#173653] sm:text-[30px]">Dashboard</h1>
                <p class="mt-1 text-sm text-[#53677d]">Pantau penjualan, transaksi, dan persediaan toko.</p>
            </div>

            <div class="w-full sm:w-auto">
                <div class="mb-2 flex items-center gap-2 sm:justify-end">
                    <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-list-filter text-[#53677d]">
                        <path d="M3 6h18" />
                        <path d="M7 12h10" />
                        <path d="M10 18h4" />
                    </svg>
                    <p class="text-xs font-semibold text-[#53677d]">Filter per:</p>
                </div>

                <div class="flex gap-2">
                    <div id="date-filter-container" class="relative">
                        <button
                            id="date-filter-button"
                            type="button"
                            aria-label="Filter tanggal"
                            aria-controls="date-filter-panel"
                            aria-describedby="dashboard-filter-note"
                            aria-expanded="false"
                            class="inline-flex min-h-11 items-center justify-between gap-3 rounded-md border border-[#cbd7e3] bg-white px-3 text-xs font-medium text-[#53677d] transition-colors hover:bg-[#f3f7fb] active:bg-[#e9f1f9] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]"
                        >
                            <span class="inline-flex items-center gap-2">
                                <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-calendar-days">
                                    <path d="M8 2v4" />
                                    <path d="M16 2v4" />
                                    <rect width="18" height="18" x="3" y="4" rx="2" />
                                    <path d="M3 10h18" />
                                    <path d="M8 14h.01" />
                                    <path d="M12 14h.01" />
                                    <path d="M16 14h.01" />
                                    <path d="M8 18h.01" />
                                    <path d="M12 18h.01" />
                                    <path d="M16 18h.01" />
                                </svg>
                                <span id="date-filter-label">Tanggal</span>
                            </span>
                            <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-down">
                                <path d="m6 9 6 6 6-6" />
                            </svg>
                        </button>
                        <div id="date-filter-panel" hidden role="group" aria-labelledby="date-filter-button" class="absolute left-0 top-full z-30 mt-2 w-64 rounded-md border border-[#dbe3ec] bg-white p-3 shadow-sm sm:left-auto sm:right-0">
                            <label for="date-filter-input" class="mb-2 block text-xs font-medium text-[#344d65]">Pilih tanggal</label>
                            <input id="date-filter-input" type="date" class="h-11 w-full rounded-md border border-[#cbd7e3] bg-white px-3 text-sm text-[#20354a] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]">
                        </div>
                    </div>

                    <div id="product-filter-container" class="relative">
                        <button
                            id="product-filter-button"
                            type="button"
                            aria-label="Filter produk"
                            aria-controls="product-filter-panel"
                            aria-describedby="dashboard-filter-note"
                            aria-expanded="false"
                            class="inline-flex min-h-11 items-center justify-between gap-3 rounded-md border border-[#cbd7e3] bg-white px-3 text-xs font-medium text-[#53677d] transition-colors hover:bg-[#f3f7fb] active:bg-[#e9f1f9] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]"
                        >
                            <span class="inline-flex items-center gap-2">
                                <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-package">
                                    <path d="M11 21.73a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73z" />
                                    <path d="M12 22V12" />
                                    <polyline points="3.29 7 12 12 20.71 7" />
                                    <path d="m7.5 4.27 9 5.15" />
                                </svg>
                                Produk
                            </span>
                            <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-down">
                                <path d="m6 9 6 6 6-6" />
                            </svg>
                        </button>
                        <div id="product-filter-panel" hidden role="group" aria-labelledby="product-filter-button" class="absolute right-0 top-full z-30 mt-2 w-56 rounded-md border border-[#dbe3ec] bg-white p-4 shadow-sm">
                            <p class="text-xs font-medium text-[#344d65]">Belum ada produk tersedia.</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="grid gap-4 lg:grid-cols-[minmax(280px,1.15fr)_minmax(0,1.85fr)]" aria-label="Metrik toko">
            <article class="flex min-h-44 flex-col justify-between rounded-lg bg-[#163a63] p-5 text-white sm:p-6">
                <p class="text-sm font-medium text-[#d0deec]">Total Sales</p>
                @if ($metrics['totalSales'] !== null)
                    <p class="mt-5 text-[34px] font-semibold leading-none tracking-[-0.04em] sm:text-[40px]">
                        Rp {{ number_format((float) $metrics['totalSales'], 0, ',', '.') }}
                    </p>
                @else
                    <p class="mt-5 text-xl font-semibold text-[#d0deec]">Belum tersedia</p>
                @endif
                <p class="mt-3 text-xs text-[#d0deec]">Akumulasi dari transaksi tersimpan</p>
            </article>

            <div class="grid gap-3 sm:grid-cols-3">
                <article class="rounded-lg border border-[#dbe3ec] bg-white p-5">
                    <p class="text-xs font-medium text-[#53677d]">Total Products</p>
                    <p class="mt-4 text-[28px] font-semibold leading-none tracking-[-0.04em] text-[#203e5b]">
                        {{ $metrics['totalProducts'] !== null ? number_format($metrics['totalProducts'], 0, ',', '.') : 'Belum tersedia' }}
                    </p>
                    <p class="mt-2 text-xs text-[#53677d]">Produk terdaftar</p>
                </article>

                <article class="rounded-lg border border-[#dbe3ec] bg-white p-5">
                    <p class="text-xs font-medium text-[#53677d]">Total Transactions</p>
                    <p class="mt-4 text-[28px] font-semibold leading-none tracking-[-0.04em] text-[#203e5b]">
                        {{ $metrics['totalTransactions'] !== null ? number_format($metrics['totalTransactions'], 0, ',', '.') : 'Belum tersedia' }}
                    </p>
                    <p class="mt-2 text-xs text-[#53677d]">Transaksi tersimpan</p>
                </article>

                <article class="rounded-lg border border-[#dbe3ec] bg-white p-5">
                    <p class="text-xs font-medium text-[#53677d]">Low Stock</p>
                    <p class="mt-4 text-[28px] font-semibold leading-none tracking-[-0.04em] text-[#203e5b]">
                        {{ $metrics['lowStock'] !== null ? number_format($metrics['lowStock'], 0, ',', '.') : 'Belum tersedia' }}
                    </p>
                    <p class="mt-2 text-xs text-[#53677d]">Stok 5 atau kurang</p>
                </article>
            </div>
        </section>

        <section class="grid min-w-0 items-start gap-5 xl:grid-cols-[minmax(0,1.6fr)_minmax(320px,0.9fr)]">
            <article class="min-w-0 rounded-lg border border-[#dbe3ec] bg-white">
                <div class="flex flex-wrap items-end justify-between gap-3 border-b border-[#e7edf3] px-5 py-4 sm:px-6">
                    <div>
                        <h2 class="text-[15px] font-semibold text-[#263e56]">Sales Overview</h2>
                        <p class="mt-1 text-xs text-[#53677d]">Penjualan selama 7 hari terakhir</p>
                    </div>
                    <span class="text-xs text-[#53677d]">Rupiah</span>
                </div>

                <div class="p-5 sm:p-6">
                    @if ($hasSalesOverview)
                        <div class="relative h-64 sm:h-72">
                            <canvas
                                id="sales-overview"
                                data-chart="{{ json_encode($salesOverview, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"
                                role="img"
                                aria-label="Grafik penjualan tujuh hari terakhir"
                            ></canvas>
                        </div>
                    @else
                        <div class="flex min-h-64 flex-col justify-center rounded-md bg-[#f7f9fc] px-5 py-8">
                            <p class="text-sm font-semibold text-[#344d65]">Grafik belum tersedia</p>
                            <p class="mt-1.5 max-w-lg text-xs leading-5 text-[#53677d]">
                                belum ada transaksi
                            </p>
                        </div>
                    @endif
                </div>
            </article>

            <article class="min-w-0 rounded-lg border border-[#dbe3ec] bg-white">
                <div class="border-b border-[#e7edf3] px-5 py-4 sm:px-6">
                    <h2 class="text-[15px] font-semibold text-[#263e56]">Recent Transactions</h2>
                    <p class="mt-1 text-xs text-[#53677d]">Lima transaksi terakhir</p>
                </div>

                @if ($recentTransactions->isNotEmpty())
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[360px] text-left">
                            <caption class="sr-only">Lima transaksi terbaru</caption>
                            <thead class="bg-[#f7f9fc] text-[11px] font-semibold text-[#53677d]">
                                <tr>
                                    <th scope="col" class="px-5 py-3 sm:px-6">Transaksi</th>
                                    <th scope="col" class="px-5 py-3">Tanggal</th>
                                    <th scope="col" class="px-5 py-3 text-right sm:px-6">Total</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#e7edf3] text-xs">
                                @foreach ($recentTransactions as $transaction)
                                    <tr>
                                        <td class="whitespace-nowrap px-5 py-3.5 font-medium text-[#344d65] sm:px-6">{{ $transaction->transaction_code ?? '#'.$transaction->id }}</td>
                                        <td class="whitespace-nowrap px-5 py-3.5 text-[#53677d]">
                                            {{ \Illuminate\Support\Carbon::parse($transaction->transaction_date)->format('d/m/Y') }}
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-3.5 text-right text-[#315675] sm:px-6">
                                            {{ 'Rp '.number_format((float) $transaction->total_amount, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="px-5 py-10 text-center sm:px-6">
                        <p class="text-sm font-semibold text-[#344d65]">
                            {{ $metrics['totalTransactions'] === null
                                ? 'Tabel transaksi belum tersedia'
                                : ($hasTransactionData ? 'Belum ada transaksi' : 'Data transaksi belum lengkap') }}
                        </p>
                        <p class="mt-1.5 text-xs leading-5 text-[#53677d]">Transaksi yang tersimpan akan muncul di sini.</p>
                    </div>
                @endif
            </article>
        </section>
    </div>
@endsection