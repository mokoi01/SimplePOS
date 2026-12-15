@extends('layouts.app')

@section('title', 'Dashboard | SimplePOS')
@section('page-heading', 'Dashboard')

@section('content')
    <div class="space-y-6">
        <section>
            <p class="text-xs font-semibold text-[#53677d]">Ringkasan usaha</p>
            <h1 class="mt-1.5 text-[26px] font-semibold tracking-[-0.035em] text-[#173653] sm:text-[30px]">Dashboard</h1>
            <p class="mt-1 text-sm text-[#53677d]">Pantau penjualan, transaksi, dan persediaan toko.</p>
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
                                        <td class="whitespace-nowrap px-5 py-3.5 font-medium text-[#344d65] sm:px-6">#{{ $transaction->id }}</td>
                                        <td class="whitespace-nowrap px-5 py-3.5 text-[#53677d]">
                                            {{ isset($transaction->created_at) ? \Illuminate\Support\Carbon::parse($transaction->created_at)->format('d/m/Y') : 'Belum tersedia' }}
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-3.5 text-right text-[#315675] sm:px-6">
                                            {{ isset($transaction->total) ? 'Rp '.number_format((float) $transaction->total, 0, ',', '.') : 'Belum tersedia' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="px-5 py-10 text-center sm:px-6">
                        <p class="text-sm font-semibold text-[#344d65]">
                            {{ $metrics['totalTransactions'] === null ? 'Tabel transaksi belum tersedia' : 'Belum ada transaksi' }}
                        </p>
                        <p class="mt-1.5 text-xs leading-5 text-[#53677d]">Transaksi yang tersimpan akan muncul di sini.</p>
                    </div>
                @endif
            </article>
        </section>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const canvas = document.getElementById('sales-overview');
            if (!canvas || !canvas.dataset.chart) return;

            const chartData = JSON.parse(canvas.dataset.chart);

            new Chart(canvas, {
                type: 'bar',
                data: {
                    labels: chartData.labels ?? [],
                    datasets: [{
                        label: 'Penjualan (Rp)',
                        data: chartData.totals ?? [],
                        backgroundColor: '#2b6da8',
                        borderRadius: 6,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: (value) => 'Rp ' + Number(value).toLocaleString('id-ID'),
                            },
                        },
                    },
                },
            });
        });
    </script>
@endpush