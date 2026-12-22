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
                <p class="text-xs font-semibold text-[#53677d]">Rata-rata / Transaksi</p>
                <p id="summary-avg" class="mt-2 text-2xl font-semibold tracking-tight text-[#20354a]">Rp 0</p>
                <p class="mt-1 text-[11px] text-[#7c90a5]">Nilai keranjang rata-rata</p>
            </div>

            <div class="rounded-lg border border-[#dbe3ec] bg-white p-5">
                <p class="text-xs font-semibold text-[#53677d]">Total Item Terjual</p>
                <p id="summary-items" class="mt-2 text-2xl font-semibold tracking-tight text-[#20354a]">0</p>
                <p class="mt-1 text-[11px] text-[#7c90a5]">Akumulasi kuantitas</p>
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
                            <th>Diskon</th>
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
            <div class="sticky top-0 z-10 flex items-center justify-between border-b border-[#e7edf3] bg-white px-5 py-4 sm:px-6">
                <div>
                    <h2 id="detail-modal-title" class="text-base font-semibold text-[#263e56]">Detail Transaksi</h2>
                    <p id="detail-code" class="font-mono text-xs text-[#53677d]">-</p>
                </div>
                <button
                    type="button"
                    data-close-modal="transaction-detail-modal"
                    aria-label="Tutup detail transaksi"
                    class="inline-flex h-11 w-11 items-center justify-center rounded-md text-lg text-[#53677d] transition-colors hover:bg-[#f3f7fb]"
                >
                    &times;
                </button>
            </div>

            <div class="space-y-5 p-5 sm:p-6">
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

                <div class="overflow-x-auto rounded-lg border border-[#dbe3ec]">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-[#f7f9fc] text-[#344d65]">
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

                <div class="overflow-hidden rounded-lg border border-[#dbe3ec] bg-[#f7f9fc]">
                    <p class="border-b border-[#dbe3ec] px-4 py-2 text-xs font-semibold uppercase tracking-wide text-[#53677d]">
                        Informasi Pembayaran
                    </p>
                    <dl class="grid text-sm sm:grid-cols-2 lg:grid-cols-5 lg:divide-x lg:divide-[#dbe3ec]">
                        <div class="flex flex-col border-b border-[#dbe3ec] lg:border-b-0">
                            <dt class="px-4 py-2 text-xs font-medium text-[#53677d]">Subtotal</dt>
                            <dd id="detail-subtotal" class="flex-1 bg-white px-4 py-3 text-sm font-semibold text-[#20354a]">Rp 0</dd>
                        </div>

                        <div class="flex flex-col border-b border-[#dbe3ec] lg:border-b-0">
                            <dt class="px-4 py-2 text-xs font-medium text-[#53677d]">Diskon / Kupon</dt>
                            <dd id="detail-discount" class="flex-1 bg-white px-4 py-3 text-sm font-semibold text-emerald-700">-</dd>
                        </div>

                        <div class="flex flex-col border-b border-[#dbe3ec] lg:border-b-0">
                            <dt class="px-4 py-2 text-xs font-medium text-[#53677d]">Total Transaksi</dt>
                            <dd id="detail-total" class="flex-1 bg-white px-4 py-3 text-base font-bold text-[#173653]">Rp 0</dd>
                        </div>

                        <div class="flex flex-col border-b border-[#dbe3ec] lg:border-b-0">
                            <dt class="px-4 py-2 text-xs font-medium text-[#53677d]">Dibayar</dt>
                            <dd id="detail-paid" class="flex-1 bg-white px-4 py-3 text-base font-semibold text-[#20354a]">Rp 0</dd>
                        </div>

                        <div class="flex flex-col">
                            <dt class="px-4 py-2 text-xs font-medium text-[#53677d]">Kembalian</dt>
                            <dd id="detail-change" class="flex-1 bg-white px-4 py-3 text-base font-bold text-[#20354a]">Rp 0</dd>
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
            const resetBtn = document.getElementById('btn-reset-filter');
            const exportBtn = document.getElementById('btn-export-excel');

            const detailModal = document.getElementById('transaction-detail-modal');
            let salesChart = null;
            let searchTimer = null;

            function formatRupiah(value) {
                return 'Rp ' + Number(value || 0).toLocaleString('id-ID');
            }

            function esc(value) {
                return String(value ?? '').replace(/[&<>"']/g, (c) => ({
                    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
                }[c]));
            }

            function getFilters() {
                return {
                    custom_search: searchInput.value.trim(),
                    date_from: dateFromInput.value,
                    date_to: dateToInput.value,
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
                    },
                    dataSrc: (json) => {
                        updateSummary(json.summary);
                        renderChart(json.chart);
                        return json.data || [];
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
                        render: (data) => `<span class="font-mono text-[11px] font-semibold text-[#163a63]">${esc(data)}</span>`,
                    },
                    {
                        data: 'transaction_date',
                        name: 'transaction_date',
                        render: (data) => `<span class="text-[#20354a]">${esc(data)}</span>`,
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
                        render: (data, type, row) => {
                            const amount = Number(row.discount_amount || 0);
                            if (!data && amount <= 0) {
                                return '<span class="inline-block rounded bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-[#7c90a5]">Tidak pakai</span>';
                            }
                            const codeHtml = data
                                ? `<span class="font-mono font-semibold">${esc(data)}</span>`
                                : '<span class="font-semibold">Diskon</span>';
                            const amtHtml = amount > 0
                                ? ` <span class="text-[10px] text-emerald-800">(-${formatRupiah(amount)})</span>`
                                : '';
                            return `<span class="inline-flex items-center gap-1 rounded bg-emerald-50 px-2 py-0.5 text-[11px] text-emerald-700">${codeHtml}${amtHtml}</span>`;
                        },
                    },
                    {
                        data: 'total_amount',
                        name: 'total_amount',
                        className: 'text-end font-semibold text-[#173653]',
                        render: (data) => formatRupiah(data),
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

            resetBtn.addEventListener('click', () => {
                searchInput.value = '';
                dateFromInput.value = '';
                dateToInput.value = '';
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
                const discountCode = data.discount_code || null;
                const discountAmount = Number(data.discount_amount || 0);
                const subtotal = Number(data.subtotal_amount || data.total_amount || 0);

                document.getElementById('detail-code').textContent = data.transaction_code;
                document.getElementById('detail-date').textContent = data.transaction_date;
                document.getElementById('detail-cashier').textContent = data.cashier_name || '-';
                document.getElementById('detail-items-count').textContent = `${data.total_items} item`;
                document.getElementById('detail-subtotal').textContent = formatRupiah(subtotal);

                const discountEl = document.getElementById('detail-discount');
                if (discountCode || discountAmount > 0) {
                    const labelCode = discountCode ? `${discountCode}` : 'Diskon';
                    discountEl.textContent = discountAmount > 0
                        ? `${labelCode} (-${formatRupiah(discountAmount)})`
                        : labelCode;
                    discountEl.className = 'flex-1 bg-white px-4 py-3 text-sm font-semibold text-emerald-700';
                } else {
                    discountEl.textContent = 'Tidak pakai diskon';
                    discountEl.className = 'flex-1 bg-white px-4 py-3 text-sm font-medium text-[#7c90a5]';
                }

                document.getElementById('detail-total').textContent = formatRupiah(data.total_amount);
                document.getElementById('detail-paid').textContent = formatRupiah(data.paid_amount);
                document.getElementById('detail-change').textContent = formatRupiah(data.change_amount);

                const tbody = document.getElementById('detail-items-body');
                tbody.innerHTML = (data.items || []).map((item) => `
                    <tr>
                        <td class="px-4 py-2.5">
                            <p class="font-medium text-[#20354a]">${esc(item.product_name)}</p>
                            <p class="font-mono text-[11px] text-[#7c90a5]">${esc(item.product_code)}</p>
                        </td>
                        <td class="px-4 py-2.5 text-center">${esc(item.quantity)}</td>
                        <td class="px-4 py-2.5 text-end">${formatRupiah(item.price)}</td>
                        <td class="px-4 py-2.5 text-end font-medium">${formatRupiah(item.subtotal)}</td>
                    </tr>
                `).join('');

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
            // Export Excel (.xlsx) mengikuti filter aktif
            exportBtn.addEventListener('click', async () => {
                const params = new URLSearchParams({
                    export: '1',
                    ...getFilters(),
                });

                const res = await fetch(`${indexUrl}?${params.toString()}`, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                });
                const payload = await res.json().catch(() => ({}));

                if (!res.ok) {
                    alert(payload.message || 'Gagal mengekspor data transaksi.');
                    return;
                }

                const sheetData = (payload.rows || []).map((r, idx) => ({
                    No: idx + 1,
                    'Kode Transaksi': r.transaction_code,
                    Tanggal: r.transaction_date,
                    Kasir: r.cashier_name,
                    'Total Item': r.total_items,
                    'Pakai Diskon': r.discount_status || 'Tidak',
                    Kupon: r.discount_code || '-',
                    'Potongan Diskon (Rp)': r.discount_amount ?? 0,
                    'Total (Rp)': r.total_amount,
                    'Bayar (Rp)': r.paid_amount,
                    'Kembali (Rp)': r.change_amount,
                }));

                const wb = XLSX.utils.book_new();
                const ws = XLSX.utils.json_to_sheet(sheetData);
                XLSX.utils.book_append_sheet(wb, ws, 'Riwayat Transaksi');

                const stamp = new Date().toISOString().slice(0, 10);
                XLSX.writeFile(wb, `riwayat-transaksi-${stamp}.xlsx`);
            });
        });
    </script>
@endpush