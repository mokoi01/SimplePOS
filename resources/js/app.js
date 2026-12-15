import Chart from 'chart.js/auto';

const salesOverviewCanvas = document.querySelector('#sales-overview');

if (salesOverviewCanvas instanceof HTMLCanvasElement) {
    const salesOverview = JSON.parse(salesOverviewCanvas.dataset.chart);
    const rupiah = new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    });

    new Chart(salesOverviewCanvas, {
        type: 'line',
        data: {
            labels: salesOverview.labels,
            datasets: [{
                label: 'Penjualan',
                data: salesOverview.totals,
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
                        label: (context) => rupiah.format(context.parsed.y),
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
                        callback: (value) => rupiah.format(Number(value)),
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

const dateFilterContainer = document.querySelector('#date-filter-container');
const dateFilterButton = document.querySelector('#date-filter-button');
const dateFilterPanel = document.querySelector('#date-filter-panel');
const dateFilterInput = document.querySelector('#date-filter-input');
const dateFilterLabel = document.querySelector('#date-filter-label');
const productFilterContainer = document.querySelector('#product-filter-container');
const productFilterButton = document.querySelector('#product-filter-button');
const productFilterPanel = document.querySelector('#product-filter-panel');

if (
    dateFilterContainer instanceof HTMLDivElement
    && dateFilterButton instanceof HTMLButtonElement
    && dateFilterPanel instanceof HTMLDivElement
    && dateFilterInput instanceof HTMLInputElement
    && dateFilterLabel instanceof HTMLSpanElement
    && productFilterContainer instanceof HTMLDivElement
    && productFilterButton instanceof HTMLButtonElement
    && productFilterPanel instanceof HTMLDivElement
) {
    function closeFilterPanels(returnFocusTo = null) {
        dateFilterPanel.hidden = true;
        productFilterPanel.hidden = true;
        dateFilterButton.setAttribute('aria-expanded', 'false');
        productFilterButton.setAttribute('aria-expanded', 'false');
        returnFocusTo?.focus();
    }

    // TODO: Apply selections when the dashboard has date and product transaction data.
    dateFilterButton.addEventListener('click', () => {
        const isOpen = !dateFilterPanel.hidden;
        closeFilterPanels();

        if (!isOpen) {
            dateFilterPanel.hidden = false;
            dateFilterButton.setAttribute('aria-expanded', 'true');
            dateFilterInput.focus();

            if (typeof dateFilterInput.showPicker === 'function') {
                dateFilterInput.showPicker();
            }
        }
    });

    dateFilterInput.addEventListener('change', () => {
        if (dateFilterInput.value) {
            const selectedDate = new Intl.DateTimeFormat('id-ID', {
                day: 'numeric',
                month: 'short',
                year: 'numeric',
            }).format(new Date(`${dateFilterInput.value}T00:00:00`));

            dateFilterLabel.textContent = selectedDate;
            dateFilterButton.setAttribute('aria-label', `Filter tanggal: ${selectedDate}`);
        } else {
            dateFilterLabel.textContent = 'Tanggal';
            dateFilterButton.setAttribute('aria-label', 'Filter tanggal');
        }

        closeFilterPanels(dateFilterButton);
    });

    productFilterButton.addEventListener('click', () => {
        const isOpen = !productFilterPanel.hidden;
        closeFilterPanels();

        if (!isOpen) {
            productFilterPanel.hidden = false;
            productFilterButton.setAttribute('aria-expanded', 'true');
        }
    });

    document.addEventListener('click', (event) => {
        const target = event.target;

        if (
            target instanceof Node
            && !dateFilterContainer.contains(target)
            && !productFilterContainer.contains(target)
        ) {
            closeFilterPanels();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') {
            return;
        }

        if (!dateFilterPanel.hidden) {
            closeFilterPanels(dateFilterButton);
        } else if (!productFilterPanel.hidden) {
            closeFilterPanels(productFilterButton);
        }
    });
}
