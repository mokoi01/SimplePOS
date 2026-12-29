@extends('layouts.app')

@section('title', 'Riwayat Transaksi | SimplePOS')
@section('page-heading', 'Riwayat Transaksi')

@push('styles')
    @include('partials.datatable-styles')
@endpush

@section('content')
    <div class="space-y-6">
        {{-- Header --}}
        <section class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-semibold text-[#53677d]">Laporan penjualan</p>
                <h1 class="mt-1.5 text-[26px] font-semibold tracking-[-0.035em] text-[#173653] sm:text-[30px]">
                    Riwayat Transaksi
                </h1>
                <p class="mt-1 text-sm text-[#53677d]">
                    Pantau transaksi kasir, ringkasan omzet, tren grafik, dan ekspor data ke Excel.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button
                    type="button"
                    id="btn-export-excel"
                    class="inline-flex min-h-11 items-center justify-center gap-2 rounded-md bg-[#163a63] px-4 text-xs font-semibold text-white transition-colors hover:bg-[#1e4a7d] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]"
                >
                    <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                        <polyline points="7 10 12 15 17 10" />
                        <line x1="12" x2="12" y1="15" y2="3" />
                    </svg>
                    <span>Export Excel</span>
                </button>
            </div>
        </section>

        {{-- Ringkasan Penjualan --}}
        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Ringkasan penjualan">
            <div class="rounded-lg border border-[#dbe3ec] bg-white p-5">
                <p class="text-xs font-semibold text-[#53677d]">Total Penjualan</p>
                <p id="summary-revenue" class="mt-2 text-2xl font-semibold tracking-tight text-[#173653]">Rp 0</p>
                <p id="summary-period-label" class="mt-1 text-[11px] text-[#7c90a5]">Semua periode</p>
            </div>

            <div class="rounded-lg border border-[#dbe3ec] bg-white p-5">
                <p class="text-xs font-semibold text-[#53677d]">Jumlah Transaksi</p>
                <p id="summary-count" class="mt-2 text-2xl font-semibold tracking-tight text-[#20354a]">0</p>
                <p class="mt-1 text-[11px] text-[#7c90a5]">Transaksi terfilter</p>
            </div>

            <div class="rounded-lg border border-[#dbe3ec] bg-white p-5">
                <p class="text-xs font-semibold text-[#53677d]">Total Item Terjual</p>
                <p id="summary-items" class="mt-2 text-2xl font-semibold tracking-tight text-[#20354a]">0</p>
                <p class="mt-1 text-[11px] text-[#7c90a5]">Akumulasi kuantitas</p>
            </div>

            <div class="rounded-lg border border-[#dbe3ec] bg-white p-5">
                <p class="text-xs font-semibold text-[#53677d]">Rata-rata / Transaksi</p>
                <p id="summary-avg" class="mt-2 text-2xl font-semibold tracking-tight text-[#20354a]">Rp 0</p>
                <p class="mt-1 text-[11px] text-[#7c90a5]">Nilai keranjang rata-rata</p>
            </div>
        </section>

        {{-- Grafik Penjualan Sederhana --}}
        <section class="rounded-lg border border-[#dbe3ec] bg-white p-5 sm:p-6">
            <div class="mb-4 flex flex-col gap-1 border-b border-[#e7edf3] pb-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-[15px] font-semibold text-[#263e56]">Grafik Penjualan</h2>
                    <p class="text-xs text-[#53677d]">Tren omzet harian sesuai filter tanggal &amp; pencarian aktif.</p>
                </div>
                <span id="chart-status" class="text-[11px] font-medium text-[#53677d]">Memuat grafik...</span>
            </div>
            <div class="relative h-64 w-full">
                <canvas id="sales-chart"></canvas>
            </div>
        </section>

        {{-- Filter & DataTable --}}
        <section class="simplepos-dt-wrap rounded-lg border border-[#dbe3ec] bg-white p-5 sm:p-6">
            <div class="mb-4 flex flex-col gap-3 border-b border-[#e7edf3] pb-4 lg:flex-row lg:items-end lg:justify-between">
                <h2 class="text-[15px] font-semibold text-[#263e56]">Daftar Transaksi</h2>

                <div class="grid gap-3 sm:grid-cols-2 lg:flex lg:flex-wrap lg:items-end">
                    <div>
                        <label for="filter-search" class="mb-1 block text-xs font-semibold text-[#344d65]">
                            Pencarian:
                        </label>
                        <input
                            type="search"
                            id="filter-search"
                            placeholder="Kode TRX, kupon, atau kasir..."
                            class="h-11 w-full rounded-md border border-[#cbd7e3] bg-white px-3 text-sm text-[#20354a] placeholder:text-[#7c90a5] lg:w-56 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]"
                        >
                    </div>

                    <div>
                        <label for="filter-date-from" class="mb-1 block text-xs font-semibold text-[#344d65]">
                            Dari Tanggal:
                        </label>
                        <input
                            type="date"
                            id="filter-date-from"
                            class="h-11 w-full rounded-md border border-[#cbd7e3] bg-white px-3 text-sm text-[#20354a] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]"
                        >
                    </div>

                    <div>
                        <label for="filter-date-to" class="mb-1 block text-xs font-semibold text-[#344d65]">
                            Sampai Tanggal:
                        </label>
                        <input
                            type="date"
                            id="filter-date-to"
                            class="h-11 w-full rounded-md border border-[#cbd7e3] bg-white px-3 text-sm text-[#20354a] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]"
                        >
                    </div>

                    <div>
                        <label for="filter-product-promo" class="mb-1 block text-xs font-semibold text-[#344d65]">Tampilkan promo</label>
                        <button id="filter-product-promo" type="button" role="switch" aria-checked="false" class="inline-flex h-11 w-full items-center justify-between gap-3 rounded-md border border-[#cbd7e3] bg-white px-3 text-xs font-semibold text-[#344d65] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8] lg:w-48">
                            <span id="filter-product-promo-label">Semua transaksi</span>
                            <span aria-hidden="true" class="relative h-5 w-9 rounded-full bg-slate-300 transition-colors"><span id="filter-product-promo-knob" class="absolute left-0.5 top-0.5 h-4 w-4 rounded-full bg-white shadow transition-transform"></span></span>
                        </button>
                    </div>

                    <button
                        type="button"
                        id="btn-reset-filter"
                        class="inline-flex h-11 items-center justify-center rounded-md border border-[#cbd7e3] bg-white px-4 text-xs font-semibold text-[#53677d] transition-colors hover:bg-[#f3f7fb] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b6da8]"
                    >
                        Reset
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table id="transactions-table" class="w-full">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Tanggal</th>
                            <th>Kasir</th>
                            <th class="text-center">Item</th>
                            <th class="text-end">Diskon</th>
                            <th class="text-end">Total</th>
                            <th class="text-end">Bayar</th>
                            <th class="text-end">Kembali</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </section>
    </div>

    {{-- Modal Detail Transaksi --}}
    <div id="transaction-detail-modal" class="fixed inset-0 z-50 hidden items-center justify-center overflow-y-auto p-3 sm:p-4" role="dialog" aria-modal="true" aria-labelledby="detail-modal-title">
        <div class="fixed inset-0 bg-slate-900/45" data-close-modal="transaction-detail-modal"></div>

        <div class="relative z-10 my-auto max-h-[calc(100dvh-1.5rem)] w-full max-w-2xl overflow-y-auto rounded-lg border border-[#dbe3ec] bg-white shadow-xl">
            <div class="sticky top-0 z-10 flex items-center justify-between gap-4 border-b border-[#e7edf3] bg-white px-5 py-4 sm:px-6">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 id="detail-modal-title" class="text-base font-semibold text-[#263e56]">Detail Transaksi</h2>
                        <span id="detail-promo-badge" class="hidden inline-flex items-center rounded border border-[#c7d7e7] bg-[#eef4fa] px-2 py-0.5 text-[10px] font-semibold text-[#163a63]"></span>
                    </div>
                    <p id="detail-code" class="mt-0.5 font-mono text-xs text-[#53677d]">-</p>
                </div>
                <button
                    type="button"
                    data-close-modal="transaction-detail-modal"
                    aria-label="Tutup detail transaksi"
                    class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-md text-lg text-[#53677d] transition-colors hover:bg-[#f3f7fb]"
                >
                    &times;
                </button>
            </div>

            <div class="space-y-5 p-5 sm:p-6">
                {{-- Metadata --}}
                <div class="grid overflow-hidden rounded-lg border border-[#dbe3ec] bg-[#f7f9fc] text-xs sm:grid-cols-3 sm:divide-x sm:divide-[#dbe3ec]">
                    <div class="flex flex-col border-b border-[#dbe3ec] sm:border-b-0">
                        <span class="px-4 py-2 font-semibold text-[#53677d]">Tanggal &amp; Waktu</span>
                        <span id="detail-date" class="flex-1 bg-white px-4 py-3 text-sm font-semibold text-[#20354a]">-</span>
                    </div>
                    <div class="flex flex-col border-b border-[#dbe3ec] sm:border-b-0">
                        <span class="px-4 py-2 font-semibold text-[#53677d]">Kasir</span>
                        <span id="detail-cashier" class="flex-1 bg-white px-4 py-3 text-sm font-semibold text-[#20354a]">-</span>
                    </div>
                    <div class="flex flex-col">
                        <span class="px-4 py-2 font-semibold text-[#53677d]">Jumlah Item</span>
                        <span id="detail-items-count" class="flex-1 bg-white px-4 py-3 text-sm font-semibold text-[#20354a]">0</span>
                    </div>
                </div>

                {{-- Daftar Item --}}
                <div class="overflow-x-auto rounded-lg border border-[#dbe3ec]">
                    <table class="w-full text-left text-xs">
                        <thead class="border-b border-[#dbe3ec] bg-[#f7f9fc] text-[#344d65]">
                            <tr>
                                <th class="px-4 py-2.5 font-semibold">Produk</th>
                                <th class="px-4 py-2.5 text-center font-semibold">Qty</th>
                                <th class="px-4 py-2.5 text-end font-semibold">Harga</th>
                                <th class="px-4 py-2.5 text-end font-semibold">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody id="detail-items-body" class="divide-y divide-[#e7edf3] bg-white text-[#20354a]"></tbody>
                    </table>
                </div>

                {{-- Ringkasan Pembayaran --}}
                <div class="overflow-hidden rounded-lg border border-[#dbe3ec] bg-white">
                    <div class="border-b border-[#e7edf3] bg-[#f7f9fc] px-4 py-2.5">
                        <h3 class="text-xs font-semibold uppercase tracking-wide text-[#53677d]">
                            Informasi Pembayaran
                        </h3>
                    </div>

                    <dl class="divide-y divide-[#e7edf3] text-sm">
                        <div id="detail-normal-subtotal-row" class="hidden items-center justify-between gap-4 px-4 py-2.5">
                            <dt class="text-xs font-medium text-[#53677d]">Subtotal Normal</dt>
                            <dd id="detail-normal-subtotal" class="font-medium tabular-nums text-[#53677d]">Rp 0</dd>
                        </div>

                            <div id="detail-promo-savings-row" class="hidden items-center justify-between gap-4 px-4 py-2.5">
                                <dt class="text-xs font-medium text-[#53677d]">Potongan Promo Produk</dt>
                                <dd id="detail-promo-savings" class="font-semibold tabular-nums text-emerald-700">-Rp 0</dd>
                            </div>
                            
                        <div class="flex items-center justify-between gap-4 px-4 py-2.5">
                            <dt class="text-xs font-medium text-[#53677d]">Subtotal Setelah Promo</dt>
                            <dd id="detail-subtotal" class="font-semibold tabular-nums text-[#20354a]">Rp 0</dd>
                        </div>

                        <div class="flex items-center justify-between gap-4 px-4 py-2.5">
                            <dt class="text-xs font-medium text-[#53677d]">Diskon / Kupon</dt>
                            <dd id="detail-discount" class="text-end font-medium tabular-nums text-[#7c90a5]">Tidak pakai diskon</dd>
                        </div>

                        <div class="flex items-center justify-between gap-4 bg-[#f7f9fc] px-4 py-3">
                            <dt class="text-xs font-semibold text-[#173653]">Total Transaksi</dt>
                            <dd id="detail-total" class="text-base font-bold tabular-nums text-[#173653]">Rp 0</dd>
                        </div>

                        <div class="grid divide-y divide-[#e7edf3] sm:grid-cols-2 sm:divide-x sm:divide-y-0">
                            <div class="flex items-center justify-between gap-4 px-4 py-2.5">
                                <dt class="text-xs font-medium text-[#53677d]">Dibayar</dt>
                                <dd id="detail-paid" class="font-semibold tabular-nums text-[#20354a]">Rp 0</dd>
                            </div>
                            <div class="flex items-center justify-between gap-4 px-4 py-2.5">
                                <dt class="text-xs font-medium text-[#53677d]">Kembalian</dt>
                                <dd id="detail-change" class="font-bold tabular-nums text-[#173653]">Rp 0</dd>
                            </div>
                        </div>
                    </dl>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/2.1.8/js/dataTables.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.6/dist/chart.umd.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const indexUrl = @json(route('transactions.index'));
            const exportUrl = @json(route('transactions.export'));
            const detailUrlTpl = @json(route('transactions.show', ':id'));

            const searchInput = document.getElementById('filter-search');
            const dateFromInput = document.getElementById('filter-date-from');
            const dateToInput = document.getElementById('filter-date-to');
            const productPromoInput = document.getElementById('filter-product-promo');
            let promoOnly = false;
            const resetBtn = document.getElementById('btn-reset-filter');
            const exportBtn = document.getElementById('btn-export-excel');

            const detailModal = document.getElementById('transaction-detail-modal');
            let salesChart = null;
            let searchTimer = null;

            function formatRupiah(value) {
                return 'Rp ' + Math.round(Number(value || 0)).toLocaleString('id-ID');
            }

            function esc(value) {
                return String(value ?? '').replace(/[&<>"']/g, (c) => ({
                    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
                }[c]));
            }

            function numberValue(...values) {
                for (const value of values) {
                    if (value !== null && value !== undefined && value !== '' && Number.isFinite(Number(value))) {
                        return Number(value);
                    }
                }
                return 0;
            }

            function getPromoItems(transaction = {}) {
                return Array.isArray(transaction.items)
                    ? transaction.items.filter((item) => item && isPromoItem(item))
                    : [];
            }

            function isPromoItem(item = {}) {
                const normalPrice = numberValue(item.original_price, item.normal_price, item.regular_price);
                const salePrice = numberValue(item.price, item.sale_price);
                return item.has_promo === true
                    || item.is_promo === true
                    || Boolean(item.promo_label || item.promo_name || item.promo_code)
                    || normalPrice > salePrice;
            }

            function promoSavingsForItem(item = {}) {
                const explicit = numberValue(item.promo_savings, item.product_promo_savings, item.promo_discount_amount);
                if (explicit > 0) return explicit;

                const quantity = numberValue(item.quantity) || 1;
                const normalPrice = numberValue(item.original_price, item.normal_price, item.regular_price);
                const salePrice = numberValue(item.price, item.sale_price);
                return normalPrice > salePrice ? (normalPrice - salePrice) * quantity : 0;
            }

            function promoSavings(transaction = {}) {
                const explicit = numberValue(
                    transaction.product_promo_savings,
                    transaction.promo_savings,
                    transaction.promo_discount_amount,
                    transaction.product_discount_amount,
                );
                return explicit > 0 ? explicit : getPromoItems(transaction).reduce((sum, item) => sum + promoSavingsForItem(item), 0);
            }

            function promoCount(transaction = {}) {
                const explicit = numberValue(transaction.promo_item_count, transaction.product_promo_item_count, transaction.promo_items_count);
                return explicit > 0 ? explicit : getPromoItems(transaction).reduce((sum, item) => sum + (numberValue(item.quantity) || 1), 0);
            }

            function promoBadge(transaction = {}) {
                const count = promoCount(transaction);
                return count > 0
                    ? `<span class="inline-flex w-fit whitespace-nowrap items-center rounded border border-[#c7d7e7] bg-[#eef4fa] px-2 py-0.5 text-[10px] font-semibold text-[#163a63]">${count} item promo</span>`
                    : '';
            }

            function totalCell(transaction = {}) {
                const savings = promoSavings(transaction);
                return `<div class="text-end">
                    <div class="font-semibold tabular-nums text-[#173653]">${formatRupiah(transaction.total_amount)}</div>
                    ${savings > 0 ? `<div class="mt-0.5 text-[10px] font-semibold tabular-nums text-emerald-700">-${formatRupiah(savings)}</div>` : ''}
                </div>`;
            }

            function getFilters() {
                return {
                    custom_search: searchInput.value.trim(),
                    date_from: dateFromInput.value,
                    date_to: dateToInput.value,
                    promo_filter: promoOnly,
                };
            }

            function updateSummary(summary = {}) {
                document.getElementById('summary-revenue').textContent = formatRupiah(summary.total_revenue);
                document.getElementById('summary-count').textContent = Number(summary.transaction_count || 0).toLocaleString('id-ID');
                document.getElementById('summary-avg').textContent = formatRupiah(summary.average_order);
                document.getElementById('summary-items').textContent = Number(summary.total_items || 0).toLocaleString('id-ID');

                const from = dateFromInput.value;
                const to = dateToInput.value;
                const periodLabel = from || to
                    ? `${from || 'Awal'} s/d ${to || 'Sekarang'}`
                    : 'Semua periode';
                document.getElementById('summary-period-label').textContent = periodLabel;
            }

            function renderChart(chartData = {}) {
                const canvas = document.getElementById('sales-chart');
                const statusEl = document.getElementById('chart-status');
                const labels = chartData.labels || [];
                const totals = chartData.totals || [];

                statusEl.textContent = labels.length ? `${labels.length} hari tercatat` : 'Tidak ada data';

                if (salesChart) {
                    salesChart.destroy();
                }

                salesChart = new Chart(canvas, {
                    type: 'line',
                    data: {
                        labels,
                        datasets: [{
                            label: 'Omzet (Rp)',
                            data: totals,
                            borderColor: '#163a63',
                            backgroundColor: 'rgba(22, 58, 99, 0.1)',
                            borderWidth: 2,
                            fill: true,
                            tension: 0.3,
                            pointBackgroundColor: '#163a63',
                            pointBorderColor: '#ffffff',
                            pointBorderWidth: 1.5,
                            pointRadius: 4,
                            pointHoverRadius: 6,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: {
                            mode: 'index',
                            intersect: false,
                        },
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    label: (ctx) => formatRupiah(ctx.parsed.y),
                                },
                            },
                        },
                        scales: {
                            x: {
                                grid: { display: false },
                                ticks: { color: '#53677d', font: { size: 11 } },
                            },
                            y: {
                                beginAtZero: true,
                                grid: { color: '#e7edf3' },
                                ticks: {
                                    color: '#53677d',
                                    font: { size: 11 },
                                    callback: (val) => 'Rp ' + Number(val).toLocaleString('id-ID'),
                                },
                            },
                        },
                    },
                });
            }

            const table = new DataTable('#transactions-table', {
                processing: true,
                serverSide: true,
                ajax: {
                    url: indexUrl,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    data: (d) => {
                        const f = getFilters();
                        d.custom_search = f.custom_search;
                        d.date_from = f.date_from;
                        d.date_to = f.date_to;
                        d.promo_filter = f.promo_filter ? '1' : '0';
                    },
                    dataSrc: (json) => {
                        updateSummary(json.summary);
                        renderChart(json.chart);
                        const rows = json.data || [];
                        return promoOnly ? rows.filter((row) => Number(row.promo_item_count || 0) > 0 || Number(row.promo_savings || 0) > 0) : rows;
                    },
                },
                order: [[1, 'desc']],
                layout: {
                    topStart: 'pageLength',
                    topEnd: 'search',
                    bottomStart: 'info',
                    bottomEnd: 'paging',
                },
                columns: [
                    {
                        data: 'transaction_code',
                        name: 'transaction_code',
                        render: (data, type, row) => `
                            <div class="flex flex-col items-start gap-1">
                                <span class="whitespace-nowrap font-mono text-[11px] font-semibold text-[#163a63]">${esc(data)}</span>
                                ${promoBadge(row)}
                            </div>`,
                    },  
                    {
                        data: 'created_at',
                        name: 'created_at',
                        render: (data) => `<span class="px-2 py-0.5 text-[11px] font-medium text-[#163a63]">${esc(data)}</span>`,
                    },
                    {
                        data: 'cashier_name',
                        name: 'user.username',
                        defaultContent: '-',
                        render: (data) => `<span class="px-2 py-0.5 text-[11px] font-medium text-[#163a63]">${esc(data)}</span>`,
                    },
                    {
                        data: 'total_items',
                        name: 'total_items',
                        searchable: false,
                        className: 'text-center font-medium',
                    },
                    {
                        data: 'discount_code',
                        name: 'discount_code',
                        defaultContent: '',
                        className: 'text-end',
                        render: (data, type, row) => {
                            const amount = Number(row.discount_amount || 0);
                            if (!data && amount <= 0) {
                                return '<span class="inline-block whitespace-nowrap rounded bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-[#7c90a5]">Tanpa diskon</span>';
                            }
                            if (amount > 0) {
                                return `<span class="inline-flex whitespace-nowrap items-center rounded bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold tabular-nums text-emerald-700">-${formatRupiah(amount)}</span>`;
                            }
                            return '<span class="inline-block whitespace-nowrap rounded bg-emerald-50 px-2 py-0.5 text-[11px] font-medium text-emerald-700">Diskon</span>';
                        },
                    },
                    {
                        data: 'total_amount',
                        name: 'total_amount',
                        className: 'text-end',
                        render: (data, type, row) => totalCell({ ...row, total_amount: data }),
                    },
                    {
                        data: 'paid_amount',
                        name: 'paid_amount',
                        className: 'text-end',
                        render: (data) => formatRupiah(data),
                    },
                    {
                        data: 'change_amount',
                        name: 'change_amount',
                        className: 'text-end',
                        render: (data) => formatRupiah(data),
                    },
                    {
                        data: null,
                        orderable: false,
                        searchable: false,
                        className: 'text-end',
                        render: (data, type, row) => `
                            <button
                                type="button"
                                class="btn-detail-trx rounded-md border border-[#cbd7e3] px-3 py-1 text-xs font-semibold text-[#163a63] hover:bg-[#f3f7fb]"
                                data-id="${esc(row.id)}"
                            >Detail</button>
                        `,
                    },
                ],
                language: {
                    search: 'Cari:',
                    lengthMenu: 'Tampilkan _MENU_ data',
                    info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ transaksi',
                    infoEmpty: 'Tidak ada transaksi',
                    infoFiltered: '(disaring dari _MAX_ transaksi)',
                    zeroRecords: 'Transaksi tidak ditemukan',
                    emptyTable: 'Belum ada riwayat transaksi',
                    processing: 'Memuat...',
                    paginate: { first: 'Awal', last: 'Akhir', next: 'Berikutnya', previous: 'Sebelumnya' },
                },
            });

            function reloadTransactions() {
                table.ajax.reload();
            }

            searchInput.addEventListener('input', () => {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(reloadTransactions, 300);
            });
            dateFromInput.addEventListener('change', reloadTransactions);
            dateToInput.addEventListener('change', reloadTransactions);
            productPromoInput.addEventListener('click', () => {
                promoOnly = !promoOnly;
                productPromoInput.setAttribute('aria-checked', promoOnly ? 'true' : 'false');
                document.getElementById('filter-product-promo-label').textContent = promoOnly ? 'Promo saja' : 'Semua transaksi';
                document.getElementById('filter-product-promo-knob').classList.toggle('translate-x-4', promoOnly);
                productPromoInput.querySelector('[aria-hidden="true"]').classList.toggle('bg-emerald-600', promoOnly);
                productPromoInput.querySelector('[aria-hidden="true"]').classList.toggle('bg-slate-300', !promoOnly);
                reloadTransactions();
            });

            resetBtn.addEventListener('click', () => {
                searchInput.value = '';
                dateFromInput.value = '';
                dateToInput.value = '';
                promoOnly = false;
                productPromoInput.setAttribute('aria-checked', 'false');
                document.getElementById('filter-product-promo-label').textContent = 'Semua transaksi';
                document.getElementById('filter-product-promo-knob').classList.remove('translate-x-4');
                productPromoInput.querySelector('[aria-hidden="true"]').classList.remove('bg-emerald-600');
                productPromoInput.querySelector('[aria-hidden="true"]').classList.add('bg-slate-300');
                table.search('').draw();
                reloadTransactions();
            });

            // Modal Detail
            function openModal(modal) {
                modal?.classList.remove('hidden');
                modal?.classList.add('flex');
            }
            function closeModal(modal) {
                modal?.classList.add('hidden');
                modal?.classList.remove('flex');
            }

            function resetPromoDetail() {
                const badge = document.getElementById('detail-promo-badge');
                const normalSubtotalRow = document.getElementById('detail-normal-subtotal-row');
                const promoSavingsRow = document.getElementById('detail-promo-savings-row');

                badge.textContent = '';
                badge.classList.add('hidden');
                normalSubtotalRow.classList.add('hidden');
                normalSubtotalRow.classList.remove('flex');
                promoSavingsRow.classList.add('hidden');
                promoSavingsRow.classList.remove('flex');
                document.getElementById('detail-normal-subtotal').textContent = 'Rp 0';
                document.getElementById('detail-promo-savings').textContent = '-Rp 0';
                document.getElementById('detail-subtotal').textContent = 'Rp 0';
            }

            function promoUnitLabel(item, unitSavings) {
                const explicitLabel = String(item.promo_name || item.promo_label || '').trim();
                if (explicitLabel) return explicitLabel;

                const percent = numberValue(item.promo_discount_percent, item.discount_percent);
                if (percent > 0) return `-${percent}%`;
                return unitSavings > 0 ? `Promo · -${formatRupiah(unitSavings)}` : 'Promo';
            }

            function renderDetailItem(item = {}) {
                const quantity = numberValue(item.quantity) || 1;
                const salePrice = numberValue(item.price, item.sale_price);
                const normalPrice = numberValue(item.original_price, item.normal_price, item.regular_price, salePrice);
                const unitSavings = Math.max(0, normalPrice - salePrice);
                const promo = isPromoItem(item);

                const normalPriceHtml = promo && normalPrice > salePrice
                    ? `<span class="block text-[10px] text-[#7c90a5] line-through">${formatRupiah(normalPrice)}</span>`
                    : '';

                const promoMetaHtml = promo
                    ? `<div class="mt-1 flex flex-wrap items-center justify-end gap-1.5">
                        <span class="inline-flex rounded border border-[#c7d7e7] bg-[#eef4fa] px-2 py-0.5 text-[10px] font-semibold text-[#163a63]">${esc(promoUnitLabel(item, unitSavings))}</span>
                        ${unitSavings > 0 ? `<span class="text-[10px] font-semibold text-emerald-700">-${formatRupiah(unitSavings)}</span>` : ''}
                    </div>`
                    : '';

                return `
                    <tr>
                        <td class="px-4 py-3 align-top">
                            <p class="font-medium text-[#20354a]">${esc(item.product_name)}</p>
                            <p class="font-mono text-[11px] text-[#7c90a5]">${esc(item.product_code)}</p>
                        </td>
                        <td class="px-4 py-3 align-top text-center tabular-nums">${esc(quantity)}</td>
                        <td class="px-4 py-3 align-top text-end tabular-nums">
                            ${normalPriceHtml}<span class="${promo ? 'font-semibold text-[#173653]' : ''}">${formatRupiah(salePrice)}</span>${promoMetaHtml}
                        </td>
                        <td class="px-4 py-3 align-top text-end font-semibold tabular-nums text-[#20354a]">${formatRupiah(item.subtotal)}</td>
                    </tr>
                `;
            }

            document.querySelectorAll('[data-close-modal]').forEach((el) => {
                el.addEventListener('click', () => closeModal(document.getElementById(el.dataset.closeModal)));
            });

            document.querySelector('#transactions-table tbody')?.addEventListener('click', async (e) => {
                const btn = e.target.closest('.btn-detail-trx');
                if (!btn) return;

                const id = btn.dataset.id;
                const res = await fetch(detailUrlTpl.replace(':id', id), {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                });
                if (!res.ok) return;

                const { data } = await res.json();
                resetPromoDetail();
                const discountCode = data.discount_code || null;
                const discountAmount = Number(data.discount_amount || 0);
                const subtotal = Number(data.subtotal_amount || data.total_amount || 0);
                const productPromoSavings = promoSavings(data);
                const normalSubtotal = numberValue(data.normal_subtotal, data.subtotal_before_promo, subtotal + productPromoSavings);
                const hasDifferentNormalSubtotal = productPromoSavings > 0 && normalSubtotal > subtotal;
                const productPromoCount = promoCount(data);

                document.getElementById('detail-code').textContent = data.transaction_code;
                document.getElementById('detail-date').textContent = data.transaction_date;
                document.getElementById('detail-cashier').textContent = data.cashier_name || '-';
                document.getElementById('detail-items-count').textContent = `${data.total_items} item`;
                document.getElementById('detail-subtotal').textContent = formatRupiah(subtotal);

                if (productPromoCount > 0) {
                    const badge = document.getElementById('detail-promo-badge');
                    badge.textContent = `${productPromoCount} item promo`;
                    badge.classList.remove('hidden');
                }

                if (hasDifferentNormalSubtotal) {
                    const row = document.getElementById('detail-normal-subtotal-row');
                    document.getElementById('detail-normal-subtotal').textContent = formatRupiah(normalSubtotal);
                    row.classList.remove('hidden');
                    row.classList.add('flex');
                }

                if (productPromoSavings > 0) {
                    const row = document.getElementById('detail-promo-savings-row');
                    document.getElementById('detail-promo-savings').textContent = `-${formatRupiah(productPromoSavings)}`;
                    row.classList.remove('hidden');
                    row.classList.add('flex');
                }

                const discountEl = document.getElementById('detail-discount');
                if (discountCode || discountAmount > 0) {
                    const labelCode = discountCode ? `${discountCode}` : 'Diskon';
                    discountEl.textContent = discountAmount > 0
                        ? `${labelCode} (-${formatRupiah(discountAmount)})`
                        : labelCode;
                    discountEl.className = 'text-end font-semibold tabular-nums text-emerald-700';
                } else {
                    discountEl.textContent = 'Tidak pakai diskon';
                    discountEl.className = 'text-end font-medium text-[#7c90a5]';
                }

                document.getElementById('detail-total').textContent = formatRupiah(data.total_amount);
                document.getElementById('detail-paid').textContent = formatRupiah(data.paid_amount);
                document.getElementById('detail-change').textContent = formatRupiah(data.change_amount);

                const tbody = document.getElementById('detail-items-body');
                tbody.innerHTML = (data.items || []).map(renderDetailItem).join('');

                openModal(detailModal);
            });

            // Export Excel (.xlsx) menggunakan export server agar format dan filter sama.
            exportBtn.addEventListener('click', async () => {
                const params = new URLSearchParams(getFilters());
                exportBtn.disabled = true;

                try {
                    const res = await fetch(`${exportUrl}?${params.toString()}`, {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    });

                    if (!res.ok) {
                        const payload = await res.json().catch(() => ({}));
                        alert(payload.message || 'Gagal mengekspor data transaksi.');
                        return;
                    }

                    const blob = await res.blob();
                    const downloadUrl = URL.createObjectURL(blob);
                    const link = document.createElement('a');
                    const disposition = res.headers.get('Content-Disposition') || '';
                    const fileNameMatch = disposition.match(/filename\*=UTF-8''([^;]+)|filename="?([^";]+)"?/i);
                    const fileName = decodeURIComponent(fileNameMatch?.[1] || fileNameMatch?.[2] || 'Riwayat_Transaksi.xlsx');

                    link.href = downloadUrl;
                    link.download = fileName;
                    document.body.appendChild(link);
                    link.click();
                    link.remove();
                    URL.revokeObjectURL(downloadUrl);
                } catch (error) {
                    console.error(error);
                    alert('Gagal mengunduh file Excel.');
                } finally {
                    exportBtn.disabled = false;
                }
            });
        });
    </script>
@endpush