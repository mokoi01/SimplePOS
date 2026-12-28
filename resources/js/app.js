import Chart from 'chart.js/auto';
import DataTable from 'datatables.net-bs5';
import 'datatables.net-bs5/css/dataTables.bootstrap5.css';

const salesOverviewCanvas = document.querySelector('#sales-overview');
const salesOverviewChartContainer = document.querySelector('#sales-overview-chart-container');
const salesOverviewEmpty = document.querySelector('#sales-overview-empty');
const salesOverviewEmptyMessage = document.querySelector('#sales-overview-empty-message');
let dashboardSalesChart = null;

function formatDashboardRupiah(value) {
    return `Rp ${Number(value || 0).toLocaleString('id-ID')}`;
}

function formatDashboardTransactionAmount(value) {
    return `Rp ${Math.round(Number(value || 0)).toLocaleString('id-ID')}`;
}

function renderDashboardSalesOverview(salesOverview, hasSalesOverview) {
    if (
        !(salesOverviewCanvas instanceof HTMLCanvasElement)
        || !(salesOverviewChartContainer instanceof HTMLDivElement)
        || !(salesOverviewEmpty instanceof HTMLDivElement)
        || !(salesOverviewEmptyMessage instanceof HTMLParagraphElement)
    ) {
        return;
    }

    salesOverviewChartContainer.classList.toggle('hidden', !hasSalesOverview);
    salesOverviewEmpty.classList.toggle('hidden', hasSalesOverview);

    if (!hasSalesOverview) {
        salesOverviewEmptyMessage.textContent = document.querySelector('#dashboard-filter-reset')?.classList.contains('hidden')
            ? 'belum ada transaksi'
            : 'tidak ada transaksi yang sesuai filter';
        return;
    }

    const chartData = {
        labels: salesOverview.labels || [],
        totals: salesOverview.totals || [],
    };

    if (dashboardSalesChart) {
        dashboardSalesChart.data.labels = chartData.labels;
        dashboardSalesChart.data.datasets[0].data = chartData.totals;
        dashboardSalesChart.update();
        return;
    }

    dashboardSalesChart = new Chart(salesOverviewCanvas, {
        type: 'line',
        data: {
            labels: chartData.labels,
            datasets: [{
                label: 'Penjualan',
                data: chartData.totals,
                borderColor: '#2b6da8',
                backgroundColor: 'rgba(43, 109, 168, 0.12)',
                borderWidth: 2,
                fill: true,
                tension: 0.25,
                pointRadius: 3,
                pointHoverRadius: 5,
            }],
        },
        options: {
            animation: false,
            maintainAspectRatio: false,
            interaction: {
                intersect: false,
                mode: 'index',
            },
            plugins: {
                legend: {
                    display: false,
                },
                tooltip: {
                    callbacks: {
                        label: (context) => formatDashboardRupiah(context.parsed.y),
                    },
                },
            },
            scales: {
                x: {
                    grid: {
                        display: false,
                    },
                    border: {
                        display: false,
                    },
                },
                y: {
                    beginAtZero: true,
                    grid: {
                        color: '#e7edf3',
                    },
                    ticks: {
                        callback: (value) => formatDashboardRupiah(value),
                        maxTicksLimit: 5,
                    },
                    border: {
                        display: false,
                    },
                },
            },
        },
    });
}

if (salesOverviewCanvas instanceof HTMLCanvasElement) {
    renderDashboardSalesOverview(
        JSON.parse(salesOverviewCanvas.dataset.chart),
        !salesOverviewChartContainer?.classList.contains('hidden'),
    );
}

const dashboardFilterReset = document.querySelector('#dashboard-filter-reset');
const dashboardFilterError = document.querySelector('#dashboard-filter-error');
const salesOverviewPeriod = document.querySelector('#sales-overview-period');
const recentTransactionsTableContainer = document.querySelector('#recent-transactions-table-container');
const recentTransactionsBody = document.querySelector('#recent-transactions-body');
const recentTransactionsEmpty = document.querySelector('#recent-transactions-empty');
const recentTransactionsEmptyTitle = document.querySelector('#recent-transactions-empty-title');

const dashboardTableLanguage = {
    search: 'Cari:',
    lengthMenu: 'Tampilkan _MENU_ data',
    info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data',
    infoEmpty: 'Tidak ada data',
    zeroRecords: 'Data tidak ditemukan',
    emptyTable: 'Belum ada data',
    paginate: { first: 'Awal', last: 'Akhir', next: 'Berikutnya', previous: 'Sebelumnya' },
};

const recapTableElement = document.querySelector('#daily-recap-table');
const recentTableElement = document.querySelector('#recent-transactions-table');
if (recapTableElement) {
    window.dashboardRecapTable = new DataTable(recapTableElement, {
        pageLength: 10,
        lengthMenu: [5, 10, 25, 50],
        order: [[0, 'desc']],
        language: dashboardTableLanguage,
    });
}
if (recentTableElement) {
    window.dashboardRecentTable = new DataTable(recentTableElement, {
        paging: false,
        searching: false,
        info: false,
        ordering: false,
        language: dashboardTableLanguage,
    });
}

function renderDashboardTransactions(transactions, hasTransactionData, hasActiveFilters) {
    if (
        !(recentTransactionsTableContainer instanceof HTMLDivElement)
        || !(recentTransactionsBody instanceof HTMLTableSectionElement)
        || !(recentTransactionsEmpty instanceof HTMLDivElement)
        || !(recentTransactionsEmptyTitle instanceof HTMLParagraphElement)
    ) {
        return;
    }

    const recentTable = window.dashboardRecentTable;
    if (recentTable) {
        recentTable.clear();
    } else {
        recentTransactionsBody.replaceChildren();
    }

    const rows = transactions.map((transaction) => {
        if (recentTable) {
            return [
                transaction.transaction_code || `#${transaction.id}`,
                transaction.transaction_date,
                formatDashboardTransactionAmount(transaction.total_amount),
            ];
        }
        const row = document.createElement('tr');
        const code = document.createElement('td');
        const date = document.createElement('td');
        const total = document.createElement('td');

        code.className = 'whitespace-nowrap px-5 py-3.5 font-medium text-[#344d65] sm:px-6';
        code.textContent = transaction.transaction_code || `#${transaction.id}`;
        date.className = 'whitespace-nowrap px-5 py-3.5 text-[#53677d]';
        date.textContent = transaction.transaction_date;
        total.className = 'whitespace-nowrap px-5 py-3.5 text-right text-[#315675] sm:px-6';
        total.textContent = formatDashboardRupiah(transaction.total_amount);

        row.append(code, date, total);
        recentTransactionsBody.append(row);
        return null;
    });

    if (recentTable) {
        recentTable.rows.add(rows).draw();
    }

    const hasTransactions = transactions.length > 0;
    recentTransactionsTableContainer.classList.toggle('hidden', !hasTransactions);
    recentTransactionsEmpty.classList.toggle('hidden', hasTransactions);
    recentTransactionsEmptyTitle.textContent = !hasTransactionData
        ? 'Data transaksi belum lengkap'
        : (hasActiveFilters ? 'Tidak ada transaksi yang sesuai filter' : 'Belum ada transaksi');
}

function renderDashboardRecap(rows) {
    const recapTable = window.dashboardRecapTable;
    if (!recapTable) return;

    recapTable.clear();
    recapTable.rows.add((rows || []).map((row) => [
        row.date ? new Date(`${row.date}T00:00:00`).toLocaleDateString('id-ID') : '-',
        Number(row.transactions_count || 0).toLocaleString('id-ID'),
        Number(row.products_sold || 0).toLocaleString('id-ID'),
        formatDashboardRupiah(Math.round(Number(row.avg_transaction || 0))),
        formatDashboardRupiah(row.total_sales),
    ])).draw();
}

function updateDashboard(data) {
    const totalSales = document.querySelector('#dashboard-total-sales');
    const totalTransactions = document.querySelector('#dashboard-total-transactions');
    const productsSold = document.querySelector('#dashboard-products-sold');
    const averageTransaction = document.querySelector('#dashboard-average-transaction');
    const productName = document.querySelector('#product-filter-label');
    if (totalSales instanceof HTMLElement) {
        totalSales.textContent = data.metrics.totalSales === null
            ? 'Belum tersedia'
            : formatDashboardRupiah(data.metrics.totalSales);
    }

    if (totalTransactions instanceof HTMLElement) {
        totalTransactions.textContent = data.metrics.totalTransactions === null
            ? 'Belum tersedia'
            : Number(data.metrics.totalTransactions).toLocaleString('id-ID');
    }

    if (productsSold instanceof HTMLElement) {
        productsSold.textContent = data.metrics.productsSold === null
            ? 'Belum tersedia'
            : Number(data.metrics.productsSold).toLocaleString('id-ID');
    }

    if (averageTransaction instanceof HTMLElement) {
        averageTransaction.textContent = data.metrics.averageTransaction === null
            ? 'Belum tersedia'
            : `Rp ${Math.round(Number(data.metrics.averageTransaction)).toLocaleString('id-ID')}`;
    }

    const topProductsBody = document.querySelector('#top-products-body');
    const topProductsTableContainer = document.querySelector('#top-products-table-container');
    const topProductsEmpty = document.querySelector('#top-products-empty');
    if (topProductsBody instanceof HTMLTableSectionElement) {
        topProductsBody.replaceChildren();
        (data.topProducts || []).forEach((item, index) => {
            const row = document.createElement('tr');
            const values = [
                String(index + 1),
                item.product_name || '-',
                Number(item.qty_sold || 0).toLocaleString('id-ID'),
                formatDashboardRupiah(item.revenue),
            ];
            const classes = [
                'whitespace-nowrap px-5 py-3.5 font-semibold text-[#53677d]',
                'px-3 py-3.5 font-medium text-[#344d65]',
                'whitespace-nowrap px-3 py-3.5 text-right text-[#53677d]',
                'whitespace-nowrap px-5 py-3.5 text-right font-medium text-[#315675]',
            ];
            values.forEach((value, cellIndex) => {
                const cell = document.createElement('td');
                cell.className = classes[cellIndex];
                cell.textContent = value;
                row.append(cell);
            });
            topProductsBody.append(row);
        });

        const hasTopProducts = (data.topProducts || []).length > 0;
        topProductsTableContainer?.classList.toggle('hidden', !hasTopProducts);
        topProductsEmpty?.classList.toggle('hidden', hasTopProducts);
    }

    const topProductsToggle = document.querySelector('#top-products-total-toggle');
    if (topProductsToggle instanceof HTMLAnchorElement) {
        topProductsToggle.setAttribute('aria-pressed', data.topProductsTotal ? 'true' : 'false');
        topProductsToggle.textContent = data.topProductsTotal ? 'Total' : (data.hasActiveFilters ? 'Filter' : 'Hari ini');
    }

    if (productName instanceof HTMLElement) {
        productName.textContent = data.selectedProductName || 'Produk';
    }

    if (dashboardFilterReset instanceof HTMLButtonElement) {
        dashboardFilterReset.classList.toggle('hidden', !data.hasActiveFilters);
    }

    if (salesOverviewPeriod instanceof HTMLElement) {
        salesOverviewPeriod.textContent = data.filters.date_from || data.filters.date_to
            ? 'Penjualan sesuai rentang tanggal'
            : 'Penjualan selama 7 hari terakhir';
    }

    renderDashboardSalesOverview(data.salesOverview, data.hasSalesOverview);
    renderDashboardRecap(data.dailyRecap);
    renderDashboardTransactions(data.recentTransactions, data.hasTransactionData, data.hasActiveFilters);
}

const dateFromInput = document.querySelector('#date-filter-from');
const dateToInput = document.querySelector('#date-filter-to');
const productFilterContainer = document.querySelector('#product-filter-container');
const productFilterButton = document.querySelector('#product-filter-button');
const productFilterPanel = document.querySelector('#product-filter-panel');
const productFilterInput = document.querySelector('#product-filter-input');
const dashboardFilters = document.querySelector('#dashboard-filters');

if (
    dateFromInput instanceof HTMLInputElement
    && dateToInput instanceof HTMLInputElement
    && productFilterContainer instanceof HTMLDivElement
    && productFilterButton instanceof HTMLButtonElement
    && productFilterPanel instanceof HTMLDivElement
    && dashboardFilters instanceof HTMLFormElement
    && dashboardFilterError instanceof HTMLParagraphElement
) {
    let activeRequest = null;

    function closeFilterPanels(returnFocusTo = null) {
        productFilterPanel.hidden = true;
        productFilterButton.setAttribute('aria-expanded', 'false');
        returnFocusTo?.focus();
    }

    async function refreshDashboard({ replaceHistory = false } = {}) {
        activeRequest?.abort();
        const requestController = new AbortController();
        activeRequest = requestController;
        dashboardFilterError.hidden = true;
        dashboardFilters.setAttribute('aria-busy', 'true');

        const params = new URLSearchParams(new FormData(dashboardFilters));
        const url = new URL(dashboardFilters.action, window.location.origin);
        url.search = params.toString();

        try {
            const response = await fetch(url, {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                signal: requestController.signal,
            });
            const data = await response.json();

            if (!response.ok) {
                throw new Error(data.message || Object.values(data.errors || {}).flat()[0] || 'Gagal memuat data dashboard.');
            }

            updateDashboard(data);
            window.history[replaceHistory ? 'replaceState' : 'pushState']({}, '', url);
        } catch (error) {
            if (error.name !== 'AbortError') {
                dashboardFilterError.textContent = error.message || 'Gagal memuat data dashboard.';
                dashboardFilterError.hidden = false;
            }
        } finally {
            if (activeRequest === requestController) {
                dashboardFilters.setAttribute('aria-busy', 'false');
            }
        }
    }

    dateFromInput.addEventListener('change', () => refreshDashboard());
    dateToInput.addEventListener('change', () => refreshDashboard());

    productFilterButton.addEventListener('click', () => {
        const isOpen = !productFilterPanel.hidden;
        closeFilterPanels();

        if (!isOpen) {
            productFilterPanel.hidden = false;
            productFilterButton.setAttribute('aria-expanded', 'true');
        }
    });

    if (productFilterInput instanceof HTMLSelectElement) {
        productFilterInput.addEventListener('change', () => refreshDashboard());
    }

    dashboardFilters.addEventListener('submit', (event) => {
        event.preventDefault();
        refreshDashboard();
    });

    dashboardFilterReset?.addEventListener('click', () => {
        dateFromInput.value = '';
        dateToInput.value = '';

        if (productFilterInput instanceof HTMLSelectElement) {
            productFilterInput.value = '';
        }

        refreshDashboard();
    });

    window.addEventListener('popstate', () => {
        const params = new URLSearchParams(window.location.search);
        dateFromInput.value = params.get('date_from') || '';
        dateToInput.value = params.get('date_to') || '';

        if (productFilterInput instanceof HTMLSelectElement) {
            productFilterInput.value = params.get('product_id') || '';
        }

        refreshDashboard({ replaceHistory: true });
    });

    document.addEventListener('click', (event) => {
        const target = event.target;

        if (
            target instanceof Node
            && !productFilterContainer.contains(target)
        ) {
            closeFilterPanels();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') {
            return;
        }

        if (!productFilterPanel.hidden) {
            closeFilterPanels(productFilterButton);
        }
    });
}
