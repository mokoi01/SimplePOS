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
