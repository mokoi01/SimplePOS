@extends('layouts.app')

@section('title', 'Dashboard | SimplePOS')
@section('page-heading', 'Dashboard')

@push('styles')
    @include('partials.datatable-styles')
    <style>
        .simplepos-dt-wrap .dt-layout-row {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
        }
        .simplepos-dt-wrap .dt-layout-row:first-child { margin-bottom: 1rem; }
        .simplepos-dt-wrap .dt-layout-row:last-child { margin-top: 1rem; }
        .simplepos-dt-wrap table.dataTable tbody tr:hover { background-color: #f7f9fc; }
        .simplepos-dt-wrap .dt-paging .dt-paging-button.current {
            background: #163a63 !important;
            color: #fff !important;
            border-color: #163a63 !important;
            border-radius: 0.375rem;
        }
    </style>
@endpush

@section('content')
    @php
        $today = $todayMetrics ?? [
            'totalSales' => null,
            'totalTransactions' => null,
            'productsSold' => null,
            'averageTransaction' => null,
        ];
        $topProducts = $topProducts ?? collect();
        $dailyRecap = $dailyRecap ?? collect();
        $exportParams = array_filter([
            'date_from' => $filters['date_from'] ?? null,
            'date_to' => $filters['date_to'] ?? null,
            'product_id' => $filters['product_id'] ?? null,
        ]);
        $exportUrl = route('dashboard.export', $exportParams);
    @endphp

    <div class="space-y-6">
        {{-- Header + Filter + Tombol Export Excel --}}
        <section class="flex flex-col gap-5 xl:flex-row xl:items-end xl:justify-between">
            <div>
                <p class="text-xs font-semibold text-[#53677d]">Ringkasan usaha</p>
                <h1 class="mt-1.5 text-[26px] font-semibold tracking-[-0.035em] text-[#173653] sm:text-[30px]">Dashboard</h1>
                <p class="mt-1 text-sm text-[#53677d]">Pantau penjualan, transaksi, dan persediaan toko.</p>
            </div>

            <div class="flex flex-col gap-2 sm:items-end">
                <form id="dashboard-filters" method="GET" action="{{ route('dashboard') }}" class="w-full sm:w-auto">
                    <div class="mb-2 flex items-center gap-2 sm:justify-end">
                        <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-list-filter text-[#53677d]">
                            <path d="M3 6h18" />
                            <path d="M7 12h10" />
                            <path d="M10 18h4" />
                        </svg>
                        <p id="dashboard-filter-note" class="text-xs font-semibold text-[#53677d]">Filter berdasarkan:</p>
                    </div>

                    <div class="flex flex-wrap items-end gap-2">
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label for="date-filter-from" class="mb-1 block text-xs font-semibold text-[#344d65]">Dari Tanggal:</label>
                                <input id="date-filter-from" name="date_from" type="date" value="{{ old('date_from', $filters['date_from']) }}" @disabled(! $dateFilterAvailable) aria-describedby="dashboard-filter-note" class="h-11 w-full rounded-md border border-[#cbd7e3] bg-white px-3 text-sm text-[#20354a] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8] sm:w-44">
                            </div>
                            <div>
                                <label for="date-filter-to" class="mb-1 block text-xs font-semibold text-[#344d65]">Sampai Tanggal:</label>
                                <input id="date-filter-to" name="date_to" type="date" value="{{ old('date_to', $filters['date_to']) }}" @disabled(! $dateFilterAvailable) aria-describedby="dashboard-filter-note" class="h-11 w-full rounded-md border border-[#cbd7e3] bg-white px-3 text-sm text-[#20354a] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8] sm:w-44">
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
                                    <span id="product-filter-label">{{ $selectedProduct->product_name ?? 'Produk' }}</span>
                                </span>
                                <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-down">
                                    <path d="m6 9 6 6 6-6" />
                                </svg>
                            </button>
                            <div id="product-filter-panel" hidden role="group" aria-labelledby="product-filter-button" class="absolute right-0 top-full z-30 mt-2 w-64 rounded-md border border-[#dbe3ec] bg-white p-4 shadow-sm">
                                @if ($productFilterAvailable)
                                    <label for="product-filter-input" class="mb-2 block text-xs font-medium text-[#344d65]">Pilih produk</label>
                                    <select id="product-filter-input" name="product_id" class="h-11 w-full rounded-md border border-[#cbd7e3] bg-white px-3 text-sm text-[#20354a] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]">
                                        <option value="">Semua produk</option>
                                        @foreach ($products as $product)
                                            <option value="{{ $product->id }}" @selected((string) old('product_id', $filters['product_id']) === (string) $product->id)>
                                                {{ $product->product_code ?? '' }}{{ $product->product_code ? ' - ' : '' }}{{ $product->product_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                @else
                                    <p class="text-xs font-medium text-[#344d65]">Filter produk belum tersedia.</p>
                                @endif
                            </div>
                        </div>

                        <button id="dashboard-filter-reset" type="button" @class([
                            'inline-flex min-h-11 items-center rounded-md border border-[#cbd7e3] bg-white px-3 text-xs font-medium text-[#53677d] transition-colors hover:bg-[#f3f7fb] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]',
                            'hidden' => ! $hasActiveFilters,
                        ])>Reset</button>

                        {{-- Tombol Export Excel --}}
                        <a
                            id="dashboard-export-excel"
                            href="{{ $exportUrl }}"
                            class="inline-flex min-h-11 items-center gap-2 rounded-md bg-[#163a63] px-4 text-xs font-semibold text-white transition-colors hover:bg-[#1f4d80] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]"
                        >
                            <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                                <polyline points="7 10 12 15 17 10" />
                                <line x1="12" x2="12" y1="15" y2="3" />
                            </svg>
                            <span>Ekspor Excel</span>
                        </a>
                    </div>

                    <p id="dashboard-filter-error" role="alert" hidden class="mt-2 text-xs text-red-700"></p>
                    @error('date_from') <p role="alert" class="mt-2 text-xs text-red-700">{{ $message }}</p> @enderror
                    @error('date_to') <p role="alert" class="mt-2 text-xs text-red-700">{{ $message }}</p> @enderror
                    @error('product_id') <p role="alert" class="mt-2 text-xs text-red-700">{{ $message }}</p> @enderror
                </form>
            </div>
        </section>

        {{-- 4 Card Metrik --}}
        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Ringkasan metrik">
            <article class="flex min-h-36 flex-col justify-between rounded-lg bg-[#163a63] p-5 text-white">
                <p class="text-xs font-medium text-[#d0deec]">
                    {{ $selectedProduct ? 'Penjualan Produk' : 'Total Penjualan' }}
                </p>
                <div class="mt-4">
                    <p id="dashboard-total-sales" class="text-[28px] font-semibold leading-none tracking-[-0.04em] sm:text-[32px]">
                        {{ $metrics['totalSales'] !== null ? 'Rp '.number_format((float) $metrics['totalSales'], 0, ',', '.') : 'Belum tersedia' }}
                    </p>
                    <p class="mt-2 text-[11px] font-normal text-[#b3c8de]">
                        Laporan hari ini:
                        {{ isset($today['totalSales']) && $today['totalSales'] !== null ? 'Rp '.number_format((float) $today['totalSales'], 0, ',', '.') : 'Belum tersedia' }}
                    </p>
                </div>
            </article>

            <article class="flex min-h-36 flex-col justify-between rounded-lg border border-[#dbe3ec] bg-white p-5">
                <p class="text-xs font-medium text-[#53677d]">Total Transaksi</p>
                <div class="mt-4">
                    <p id="dashboard-total-transactions" class="text-[28px] font-semibold leading-none tracking-[-0.04em] text-[#203e5b]">
                        {{ $metrics['totalTransactions'] !== null ? number_format((int) $metrics['totalTransactions'], 0, ',', '.') : 'Belum tersedia' }}
                    </p>
                    <p id="dashboard-average-transaction-today" class="mt-2 text-[11px] font-normal text-[#8295aa]">
                        Laporan hari ini:
                        {{ isset($today['totalTransactions']) && $today['totalTransactions'] !== null ? number_format((int) $today['totalTransactions'], 0, ',', '.') : 'Belum tersedia' }}
                    </p>
                </div>
            </article>

            <article class="flex min-h-36 flex-col justify-between rounded-lg border border-[#dbe3ec] bg-white p-5">
                <p class="text-xs font-medium text-[#53677d]">Produk Terjual</p>
                <div class="mt-4">
                    <p id="dashboard-products-sold" data-period-metric="productsSold" class="text-[28px] font-semibold leading-none tracking-[-0.04em] text-[#203e5b]">
                        {{ isset($metrics['productsSold']) && $metrics['productsSold'] !== null ? number_format((int) $metrics['productsSold'], 0, ',', '.') : 'Belum tersedia' }}
                    </p>
                    <p class="mt-2 text-[11px] font-normal text-[#8295aa]">
                        Laporan hari ini:
                        {{ isset($today['productsSold']) && $today['productsSold'] !== null ? number_format((int) $today['productsSold'], 0, ',', '.') : 'Belum tersedia' }}
                    </p>
                </div>
            </article>

            <article class="flex min-h-36 flex-col justify-between rounded-lg border border-[#dbe3ec] bg-white p-5">
                <p class="text-xs font-medium text-[#53677d]">Rata-rata Transaksi</p>
                <div class="mt-4">
                    <p id="dashboard-average-transaction" data-period-metric="averageTransaction" class="text-[28px] font-semibold leading-none tracking-[-0.04em] text-[#203e5b]">
                        {{ isset($metrics['averageTransaction']) && $metrics['averageTransaction'] !== null ? 'Rp '.number_format((float) $metrics['averageTransaction'], 0, ',', '.') : 'Belum tersedia' }}
                    </p>
                    <p class="mt-2 text-[11px] font-normal text-[#8295aa]">
                        Laporan hari ini:
                        {{ isset($today['averageTransaction']) && $today['averageTransaction'] !== null ? 'Rp '.number_format((float) $today['averageTransaction'], 0, ',', '.') : 'Belum tersedia' }}
                    </p>
                </div>
            </article>
        </section>

        {{-- Grafik Penjualan Harian + Top 5 Selling Products --}}
        <section class="grid min-w-0 items-start gap-5 xl:grid-cols-[minmax(0,1.55fr)_minmax(320px,1fr)]">
            <article class="min-w-0 rounded-lg border border-[#dbe3ec] bg-white">
                <div class="flex flex-wrap items-end justify-between gap-3 border-b border-[#e7edf3] px-5 py-4 sm:px-6">
                    <div>
                        <h2 class="text-[15px] font-semibold text-[#263e56]">Grafik Penjualan Harian</h2>
                        <p id="sales-overview-period" class="mt-1 text-xs text-[#53677d]">{{ $hasActiveFilters && ($filters['date_from'] || $filters['date_to']) ? 'Penjualan harian sesuai rentang tanggal' : 'Penjualan harian selama 7 hari terakhir' }}</p>
                    </div>
                </div>

                <div class="p-5 sm:p-6">
                    <div id="sales-overview-chart-container" @class(['relative h-64 sm:h-72', 'hidden' => ! $hasSalesOverview])>
                        <canvas
                            id="sales-overview"
                            data-chart="{{ json_encode($salesOverview, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"
                            role="img"
                            aria-label="Grafik penjualan harian"
                        ></canvas>
                    </div>
                    <div id="sales-overview-empty" @class([
                        'flex min-h-64 flex-col justify-center rounded-md bg-[#f7f9fc] px-5 py-8',
                        'hidden' => $hasSalesOverview,
                    ])>
                        <p class="text-sm font-semibold text-[#344d65]">Grafik belum tersedia</p>
                        <p id="sales-overview-empty-message" class="mt-1.5 max-w-lg text-xs leading-5 text-[#53677d]">
                            {{ $hasActiveFilters ? 'tidak ada transaksi yang sesuai filter' : 'belum ada transaksi' }}
                        </p>
                    </div>
                </div>
            </article>

            <article class="min-w-0 rounded-lg border border-[#dbe3ec] bg-white">
                <div class="flex items-center justify-between gap-3 border-b border-[#e7edf3] px-5 py-4 sm:px-6">
                    <div>
                        <h2 class="text-[15px] font-semibold text-[#263e56]">5 Produk Terlaris</h2>
                        <p class="mt-1 text-xs text-[#53677d]">Berdasarkan jumlah unit terjual</p>
                    </div>
                    <a id="top-products-total-toggle" href="{{ route('dashboard', array_merge($exportParams, ['top_total' => !($topProductsTotal ?? false) ? 1 : null])) }}" aria-pressed="{{ ($topProductsTotal ?? false) ? 'true' : 'false' }}" class="inline-flex min-h-9 items-center rounded-md border border-[#cbd7e3] px-3 text-xs font-semibold text-[#315675] hover:bg-[#f3f7fb]">
                        {{ ($topProductsTotal ?? false) ? 'Total' : ($hasActiveFilters ? 'Filter' : 'Hari ini') }}
                    </a>
                </div>

                <div id="top-products-table-container" @class(['overflow-x-auto', 'hidden' => $topProducts->isEmpty()])>
                    <table class="w-full min-w-[320px] text-left">
                        <thead class="bg-[#f7f9fc] text-[11px] font-semibold text-[#53677d]">
                            <tr>
                                <th scope="col" class="px-5 py-3">#</th>
                                <th scope="col" class="px-3 py-3">Produk</th>
                                <th scope="col" class="px-3 py-3 text-right">Terjual</th>
                                <th scope="col" class="px-5 py-3 text-right">Omzet</th>
                            </tr>
                        </thead>
                        <tbody id="top-products-body" class="divide-y divide-[#e7edf3] text-xs">
                            @foreach ($topProducts->take(5) as $index => $item)
                                <tr>
                                    <td class="whitespace-nowrap px-5 py-3.5 font-semibold text-[#53677d]">{{ $index + 1 }}</td>
                                    <td class="px-3 py-3.5 font-medium text-[#344d65]">
                                        {{ data_get($item, 'product_name', '-') }}
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3.5 text-right text-[#53677d]">
                                        {{ number_format((int) data_get($item, 'qty_sold', 0), 0, ',', '.') }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3.5 text-right font-medium text-[#315675]">
                                        Rp {{ number_format((float) data_get($item, 'revenue', 0), 0, ',', '.') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div id="top-products-empty" @class(['px-5 py-10 text-center sm:px-6', 'hidden' => $topProducts->isNotEmpty()])>
                    <p class="text-sm font-semibold text-[#344d65]">Belum ada data produk terlaris</p>
                    <p class="mt-1.5 text-xs text-[#53677d]">Lima produk terlaris akan muncul setelah transaksi tercatat.</p>
                </div>
            </article>
        </section>

        {{-- 1. Tabel Rekap Penjualan Harian (DataTables) --}}
        <section id="daily-recap-wrap" class="simplepos-dt-wrap overflow-hidden rounded-lg border border-[#dbe3ec] bg-white shadow-[0_4px_18px_rgba(22,58,99,0.04)]">
            <div class="flex flex-wrap items-end justify-between gap-3 border-b border-[#e7edf3] px-5 py-4 sm:px-6">
                <div>
                    <h2 class="text-[15px] font-semibold text-[#263e56]">Rekap Penjualan Harian</h2>
                    <p class="mt-1 text-xs text-[#53677d]">Ringkasan transaksi, unit terjual, dan rata-rata per hari</p>
                </div>
            </div>

            @if ($dailyRecap->isNotEmpty())
                <div class="overflow-x-auto px-5 pb-5 pt-4 sm:px-6 sm:pb-6">
                    <table id="daily-recap-table" class="w-full min-w-[680px] border-collapse text-left align-middle">
                        <thead class="bg-[#f7f9fc] text-[11px] font-semibold uppercase tracking-wide text-[#53677d]">
                            <tr>
                                <th scope="col" class="px-4 py-3">Tanggal</th>
                                <th scope="col" class="px-4 py-3 text-end">Transaksi</th>
                                <th scope="col" class="px-4 py-3 text-end">Produk Terjual</th>
                                <th scope="col" class="px-4 py-3 text-end">Rata-rata / Transaksi</th>
                                <th scope="col" class="px-4 py-3 text-end">Total Penjualan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#e7edf3] text-xs">
                            @foreach ($dailyRecap as $row)
                                <tr>
                                    <td class="whitespace-nowrap px-4 py-3.5 font-medium text-[#20354a]">
                                        <span class="inline-block rounded border border-[#e7edf3] bg-[#f7f9fc] px-2 py-0.5 font-mono text-[11px] text-[#344d65]">
                                            {{ \Illuminate\Support\Carbon::parse(data_get($row, 'date'))->format('d/m/Y') }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3.5 text-end text-[#53677d] tabular-nums">
                                        {{ number_format((int) data_get($row, 'transactions_count', 0), 0, ',', '.') }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3.5 text-end text-[#53677d] tabular-nums">
                                        {{ number_format((int) data_get($row, 'products_sold', 0), 0, ',', '.') }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3.5 text-end text-[#53677d] tabular-nums">
                                        Rp {{ number_format((float) data_get($row, 'avg_transaction', 0), 0, ',', '.') }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3.5 text-end font-semibold text-[#163a63] tabular-nums">
                                        Rp {{ number_format((float) data_get($row, 'total_sales', 0), 0, ',', '.') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="rounded-md bg-[#f7f9fc] px-5 py-10 text-center sm:px-6">
                    <p class="text-sm font-semibold text-[#344d65]">Belum ada rekap penjualan harian</p>
                    <p class="mt-1.5 text-xs text-[#53677d]">Rekap akan tampil sesuai periode atau filter yang dipilih.</p>
                </div>
            @endif
        </section>

        {{-- 2. Tabel Transaksi Terbaru (DataTables) --}}
        <article id="recent-transactions-wrap" class="simplepos-dt-wrap min-w-0 overflow-hidden rounded-lg border border-[#dbe3ec] bg-white shadow-[0_4px_18px_rgba(22,58,99,0.04)]">
            <div class="border-b border-[#e7edf3] px-5 py-4 sm:px-6">
                <h2 class="text-[15px] font-semibold text-[#263e56]">Transaksi Terbaru</h2>
                <p class="mt-1 text-xs text-[#53677d]">Lima transaksi terakhir yang tercatat</p>
            </div>

            <div id="recent-transactions-table-container" @class(['overflow-x-auto px-5 pb-5 pt-4 sm:px-6 sm:pb-6', 'hidden' => $recentTransactions->isEmpty()])>
                <table id="recent-transactions-table" class="w-full min-w-[460px] border-collapse text-left align-middle">
                    <caption class="sr-only">Lima transaksi terbaru</caption>
                    <thead class="bg-[#f7f9fc] text-[11px] font-semibold uppercase tracking-wide text-[#53677d]">
                        <tr>
                            <th scope="col" class="px-4 py-3">Transaksi</th>
                            <th scope="col" class="px-4 py-3">Tanggal</th>
                            <th scope="col" class="px-4 py-3 text-end">Total</th>
                        </tr>
                    </thead>
                    <tbody id="recent-transactions-body" class="divide-y divide-[#e7edf3] text-xs">
                        @foreach ($recentTransactions as $transaction)
                            <tr>
                                <td class="whitespace-nowrap px-4 py-3.5 font-medium text-[#20354a]">
                                    <span class="inline-block rounded bg-[#eef4fa] px-2 py-0.5 font-mono text-[11px] font-semibold text-[#163a63]">
                                        {{ $transaction->transaction_code ?? '#'.$transaction->id }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-[#53677d]">
                                    {{ \Illuminate\Support\Carbon::parse($transaction->transaction_date)->format('d/m/Y') }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-end font-semibold text-[#163a63] tabular-nums">
                                    {{ 'Rp '.number_format((float) $transaction->total_amount, 0, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div id="recent-transactions-empty" @class([
                'rounded-md bg-[#f7f9fc] px-5 py-10 text-center sm:px-6',
                'hidden' => $recentTransactions->isNotEmpty(),
            ])>
                <p id="recent-transactions-empty-title" class="text-sm font-semibold text-[#344d65]">
                    {{ $metrics['totalTransactions'] === null
                        ? 'Tabel transaksi belum tersedia'
                        : ($hasTransactionData ? ($hasActiveFilters ? 'Tidak ada transaksi yang sesuai filter' : 'Belum ada transaksi') : 'Data transaksi belum lengkap') }}
                </p>
                <p class="mt-1.5 text-xs leading-5 text-[#53677d]">Transaksi yang tersimpan akan muncul di sini.</p>
            </div>
        </article>
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            const form = document.querySelector('#dashboard-filters');
            const toggle = document.querySelector('#top-products-total-toggle');
            const exportLink = document.querySelector('#dashboard-export-excel');
            const error = document.querySelector('#dashboard-filter-error');

            function syncExportLink() {
                if (!(form instanceof HTMLFormElement) || !(exportLink instanceof HTMLAnchorElement)) return;
                const exportUrl = new URL(exportLink.href, location.origin);
                exportUrl.search = new URLSearchParams(new FormData(form)).toString();
                exportLink.href = exportUrl.href;
            }

            async function loadDashboard(url, pushHistory = true) {
                try {
                    const response = await fetch(url, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                    const data = await response.json();
                    if (!response.ok) throw new Error(data.message || 'Gagal memuat dashboard.');
                    syncExportLink();
                    const sold = document.querySelector('#dashboard-products-sold');
                    const average = document.querySelector('#dashboard-average-transaction');
                    if (sold) sold.textContent = data.metrics.productsSold == null ? 'Belum tersedia' : Number(data.metrics.productsSold).toLocaleString('id-ID');
                    if (average) average.textContent = data.metrics.averageTransaction == null ? 'Belum tersedia' : `Rp ${Math.round(Number(data.metrics.averageTransaction)).toLocaleString('id-ID')}`;
                    const body = document.querySelector('#top-products-body');
                    const tableContainer = document.querySelector('#top-products-table-container');
                    const emptyState = document.querySelector('#top-products-empty');
                    if (body) {
                        body.replaceChildren();
                        const topProducts = data.topProducts || [];
                        topProducts.forEach((item, index) => {
                            const row = document.createElement('tr');
                            const values = [String(index + 1), item.product_name, Number(item.qty_sold).toLocaleString('id-ID'), `Rp ${Number(item.revenue).toLocaleString('id-ID')}`];
                            const classes = ['whitespace-nowrap px-5 py-3.5 font-semibold text-[#53677d]', 'px-3 py-3.5 font-medium text-[#344d65]', 'whitespace-nowrap px-3 py-3.5 text-right text-[#53677d]', 'whitespace-nowrap px-5 py-3.5 text-right font-medium text-[#315675]'];
                            values.forEach((value, cellIndex) => { const cell = document.createElement('td'); cell.className = classes[cellIndex]; cell.textContent = value; row.append(cell); });
                            body.append(row);
                        });
                        const hasTopProducts = topProducts.length > 0;
                        tableContainer?.classList.toggle('hidden', !hasTopProducts);
                        emptyState?.classList.toggle('hidden', hasTopProducts);
                    }
                    if (toggle) {
                        toggle.setAttribute('aria-pressed', data.topProductsTotal ? 'true' : 'false');
                        toggle.textContent = data.topProductsTotal ? 'Total' : (data.hasActiveFilters ? 'Filter' : 'Hari ini');
                    }
                    if (pushHistory) history.pushState({}, '', url);
                    if (error) error.hidden = true;
                } catch (exception) {
                    if (error) { error.textContent = exception.message; error.hidden = false; }
                }
            }

            exportLink?.addEventListener('click', syncExportLink);
            toggle?.addEventListener('click', (event) => {
                if (!(form instanceof HTMLFormElement)) return;
                event.preventDefault();
                const url = new URL(form.action, location.origin);
                url.search = new URLSearchParams(new FormData(form)).toString();
                if (toggle.getAttribute('aria-pressed') !== 'true') url.searchParams.set('top_total', '1');
                loadDashboard(url);
            });

            // Inisialisasi DataTables utama ditangani oleh resources/js/app.js.
            // Hentikan skrip legacy ini agar kontrol tabel tidak dibuat dua kali.
            return;

            const dtLanguage = {
                search: 'Cari:',
                lengthMenu: 'Tampilkan _MENU_ data',
                info: 'Menampilkan _START_–_END_ dari _TOTAL_ data',
                infoEmpty: 'Tidak ada data',
                infoFiltered: '(disaring dari _MAX_ data)',
                zeroRecords: 'Data tidak ditemukan',
                emptyTable: 'Belum ada data',
                processing: 'Memuat...',
                paginate: { first: 'Awal', last: 'Akhir', next: 'Berikutnya', previous: 'Sebelumnya' }
            };

            const styleDtControls = (wrapperSelector) => {
                const wrapper = document.querySelector(wrapperSelector);
                if (!wrapper) return;
                wrapper.querySelectorAll('.dt-search input').forEach((input) => {
                    input.classList.add('h-10', 'w-full', 'rounded-md', 'border', 'border-[#cbd7e3]', 'bg-white', 'px-3', 'text-sm', 'text-[#20354a]', 'shadow-sm', 'outline-none');
                });
                wrapper.querySelectorAll('.dt-length select').forEach((select) => {
                    select.classList.add('h-10', 'rounded-md', 'border', 'border-[#cbd7e3]', 'bg-white', 'px-2.5', 'text-sm', 'text-[#20354a]', 'shadow-sm', 'outline-none');
                });
                wrapper.querySelectorAll('.dt-layout-row').forEach((row) => row.classList.add('items-center', 'gap-3', 'px-1', 'py-1'));
                wrapper.querySelectorAll('.dt-info').forEach((info) => info.classList.add('text-xs', 'text-[#53677d]'));
                wrapper.querySelectorAll('.dt-paging').forEach((paging) => paging.classList.add('text-xs'));
            };

            const recapEl = document.querySelector('#daily-recap-table');
            if (recapEl && recapEl.querySelector('tbody tr')) {
                new DataTable('#daily-recap-table', {
                    autoWidth: false,
                    pageLength: 10,
                    order: [],
                    layout: {
                        topStart: { pageLength: { menu: [5, 10, 25, 50] } },
                        topEnd: { search: { placeholder: 'Tanggal atau angka...' } },
                        bottomStart: 'info',
                        bottomEnd: 'paging'
                    },
                    language: dtLanguage,
                    columnDefs: [
                        { targets: [1, 2, 3, 4], className: 'text-end tabular-nums' },
                        { targets: 0, className: 'whitespace-nowrap' }
                    ],
                    drawCallback() { styleDtControls('#daily-recap-wrap'); }
                });
            }

            const recentEl = document.querySelector('#recent-transactions-table');
            if (recentEl && recentEl.querySelector('tbody tr')) {
                new DataTable('#recent-transactions-table', {
                    autoWidth: false,
                    pageLength: 5,
                    order: [],
                    layout: {
                        topStart: null,
                        topEnd: { search: { placeholder: 'Kode atau tanggal...' } },
                        bottomStart: 'info',
                        bottomEnd: 'paging'
                    },
                    language: dtLanguage,
                    columnDefs: [
                        { targets: 2, className: 'text-end tabular-nums' },
                        { targets: [0, 1], className: 'whitespace-nowrap' }
                    ],
                    drawCallback() { styleDtControls('#recent-transactions-wrap'); }
                });
            }
        })();
    </script>
@endpush
