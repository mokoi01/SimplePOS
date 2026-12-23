<?php

namespace App\Http\Controllers;

use App\Exports\DashboardExport;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View|JsonResponse
    {
        $productsTableExists = Schema::hasTable('products');
        $stockColumnExists = $productsTableExists && Schema::hasColumn('products', 'stock');
        $productColumnsExist = $productsTableExists
            && Schema::hasColumn('products', 'id')
            && Schema::hasColumn('products', 'product_name');

        $totalProducts = $productsTableExists
            ? DB::table('products')->count()
            : 0;

        $lowStock = $stockColumnExists
            ? DB::table('products')->where('stock', '<=', 5)->count()
            : 0;

        $transactionsTableExists = Schema::hasTable('transactions');
        $totalAmountColumnExists = $transactionsTableExists && Schema::hasColumn('transactions', 'total_amount');
        $transactionDateColumnExists = $transactionsTableExists && Schema::hasColumn('transactions', 'transaction_date');
        $transactionCodeColumnExists = $transactionsTableExists && Schema::hasColumn('transactions', 'transaction_code');

        $transactionDetailsTableExists = Schema::hasTable('transaction_details');
        $detailsQtyColumnExists = $transactionDetailsTableExists && Schema::hasColumn('transaction_details', 'quantity');
        $detailsSubtotalColumnExists = $transactionDetailsTableExists && Schema::hasColumn('transaction_details', 'subtotal');

        $productFilterAvailable = $productColumnsExist
            && $transactionsTableExists
            && $transactionDateColumnExists
            && $transactionDetailsTableExists
            && Schema::hasColumn('transaction_details', 'transaction_id')
            && Schema::hasColumn('transaction_details', 'product_id')
            && $detailsSubtotalColumnExists;

        $hasTransactionData = $totalAmountColumnExists && $transactionDateColumnExists;

        $validationRules = [
            'date_from' => $transactionDateColumnExists
                ? ['nullable', 'date_format:Y-m-d']
                : ['prohibited'],
            'date_to' => $transactionDateColumnExists
                ? ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from']
                : ['prohibited'],
            'product_id' => $productFilterAvailable
                ? ['nullable', 'integer', Rule::exists('products', 'id')]
                : ['prohibited'],
        ];

        $filters = $request->validate($validationRules);
        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;
        $productId = isset($filters['product_id']) ? (int) $filters['product_id'] : null;
        $topProductsTotal = $request->boolean('top_total');

        $products = $productColumnsExist && $productFilterAvailable
            ? DB::table('products')
                ->select(array_filter([
                    'id',
                    'product_name',
                    Schema::hasColumn('products', 'product_code') ? 'product_code' : null,
                ]))
                ->orderBy('product_name')
                ->get()
            : collect();

        $selectedProduct = $productId === null
            ? null
            : $products->firstWhere('id', $productId);

        $rangeStart = $dateFrom !== null
            ? Carbon::createFromFormat('Y-m-d', $dateFrom)->startOfDay()
            : null;
        $rangeEnd = $dateTo !== null
            ? Carbon::createFromFormat('Y-m-d', $dateTo)->endOfDay()
            : null;

        // 1. Laporan Hari Ini (selalu mengacu ke tanggal hari ini)
        $today = today();
        $todayStart = $today->copy()->startOfDay();
        $todayEnd = $today->copy()->endOfDay();

        $todayMetrics = [
            'totalSales' => null,
            'totalTransactions' => null,
            'productsSold' => null,
            'averageTransaction' => null,
        ];

        if ($hasTransactionData) {
            $todayTxQuery = DB::table('transactions')
                ->whereBetween('transaction_date', [$todayStart, $todayEnd]);

            $todayTxCount = (int) (clone $todayTxQuery)->count();
            $todaySales = (float) (clone $todayTxQuery)->sum('total_amount');

            $todayProductsSold = ($transactionDetailsTableExists && $detailsQtyColumnExists)
                ? (int) DB::table('transaction_details')
                    ->join('transactions', 'transactions.id', '=', 'transaction_details.transaction_id')
                    ->whereBetween('transactions.transaction_date', [$todayStart, $todayEnd])
                    ->sum('transaction_details.quantity')
                : null;

            $todayMetrics = [
                'totalSales' => $todaySales,
                'totalTransactions' => $todayTxCount,
                'productsSold' => $todayProductsSold,
                'averageTransaction' => $todayTxCount > 0 ? $todaySales / $todayTxCount : 0,
            ];
        }

        // Query transaksi terfilter (untuk metrik akumulasi, recent, grafik, rekap)
        $transactionsQuery = DB::table('transactions');

        if ($rangeStart !== null) {
            $transactionsQuery->where('transaction_date', '>=', $rangeStart);
        }
        if ($rangeEnd !== null) {
            $transactionsQuery->where('transaction_date', '<=', $rangeEnd);
        }
        if ($productId !== null && $productFilterAvailable) {
            $transactionsQuery->whereExists(function ($query) use ($productId): void {
                $query->selectRaw('1')
                    ->from('transaction_details')
                    ->whereColumn('transaction_details.transaction_id', 'transactions.id')
                    ->where('transaction_details.product_id', $productId);
            });
        }

        $totalTransactions = $transactionsTableExists
            ? (clone $transactionsQuery)->count()
            : null;

        if ($totalAmountColumnExists) {
            $totalSales = $productId === null
                ? (float) (clone $transactionsQuery)->sum('total_amount')
                : (float) DB::table('transaction_details')
                    ->join('transactions', 'transactions.id', '=', 'transaction_details.transaction_id')
                    ->when($rangeStart !== null, fn ($q) => $q->where('transactions.transaction_date', '>=', $rangeStart))
                    ->when($rangeEnd !== null, fn ($q) => $q->where('transactions.transaction_date', '<=', $rangeEnd))
                    ->where('transaction_details.product_id', $productId)
                    ->sum('transaction_details.subtotal');
        } else {
            $totalSales = null;
        }

        // 2. Recent Transactions
        $recentTransactionColumns = ['transactions.id', 'transactions.transaction_date'];
        if ($transactionCodeColumnExists) {
            $recentTransactionColumns[] = 'transactions.transaction_code';
        }

        $recentTransactionQuery = (clone $transactionsQuery)->select($recentTransactionColumns);

        if ($productId !== null && $productFilterAvailable) {
            $productTransactionTotal = DB::table('transaction_details')
                ->selectRaw('COALESCE(SUM(subtotal), 0)')
                ->whereColumn('transaction_details.transaction_id', 'transactions.id')
                ->where('transaction_details.product_id', $productId);

            $recentTransactionQuery->selectSub($productTransactionTotal, 'total_amount');
        } elseif ($totalAmountColumnExists) {
            $recentTransactionQuery->addSelect('transactions.total_amount');
        }

        $recentTransactions = $hasTransactionData
            ? $recentTransactionQuery
                ->orderByDesc('transaction_date')
                ->orderByDesc('id')
                ->limit(5)
                ->get()
            : collect();

        // Rentang periode grafik & rekap harian
        $periodStart = $rangeStart ?? $today->copy()->subDays(6)->startOfDay();
        $periodEnd = $rangeEnd ?? ($rangeStart !== null
            ? $rangeStart->copy()->endOfDay()
            : $today->copy()->endOfDay());

        // 3. Grafik Penjualan Harian
        $salesOverview = [
            'labels' => [],
            'totals' => [],
        ];
        $hasSalesOverview = false;

        if ($hasTransactionData) {
            if ($productId === null) {
                $dailyTotalsQuery = DB::table('transactions')
                    ->selectRaw('DATE(transaction_date) as sale_date, SUM(total_amount) as total')
                    ->groupByRaw('DATE(transaction_date)')
                    ->orderBy('sale_date');
            } else {
                $dailyTotalsQuery = DB::table('transaction_details')
                    ->join('transactions', 'transactions.id', '=', 'transaction_details.transaction_id')
                    ->where('transaction_details.product_id', $productId)
                    ->selectRaw('DATE(transactions.transaction_date) as sale_date, SUM(transaction_details.subtotal) as total')
                    ->groupByRaw('DATE(transactions.transaction_date)')
                    ->orderBy('sale_date');
            }

            $dateCol = $productId === null ? 'transaction_date' : 'transactions.transaction_date';

            if ($dateFrom !== null || $dateTo !== null) {
                if ($rangeStart !== null) {
                    $dailyTotalsQuery->where($dateCol, '>=', $rangeStart);
                }
                if ($rangeEnd !== null) {
                    $dailyTotalsQuery->where($dateCol, '<=', $rangeEnd);
                }
            } else {
                $dailyTotalsQuery->whereBetween($dateCol, [$periodStart, $periodEnd]);
            }

            $dailyTotals = $dailyTotalsQuery->pluck('total', 'sale_date');

            if ($dateFrom !== null || $dateTo !== null) {
                foreach ($dailyTotals as $date => $total) {
                    $salesOverview['labels'][] = Carbon::parse($date)->locale('id')->translatedFormat('D, d M Y');
                    $salesOverview['totals'][] = (float) $total;
                }
            } else {
                for ($dayOffset = 0; $dayOffset < 7; $dayOffset++) {
                    $date = $periodStart->copy()->addDays($dayOffset);
                    $salesOverview['labels'][] = $date->locale('id')->translatedFormat('D, d M');
                    $salesOverview['totals'][] = (float) ($dailyTotals->get($date->toDateString()) ?? 0);
                }
            }

            $hasSalesOverview = $dailyTotals->isNotEmpty();
        }

        // 4. Top 5 Selling Products
        $topProducts = collect();
        if ($productFilterAvailable && $detailsQtyColumnExists) {
            $topProductsQuery = DB::table('transaction_details')
                ->join('transactions', 'transactions.id', '=', 'transaction_details.transaction_id')
                ->join('products', 'products.id', '=', 'transaction_details.product_id')
                ->selectRaw('
                    products.id,
                    products.product_name,
                    COALESCE(SUM(transaction_details.quantity), 0) as qty_sold,
                    COALESCE(SUM(transaction_details.subtotal), 0) as revenue
                ')
                ->groupBy('products.id', 'products.product_name')
                ->orderByDesc('qty_sold')
                ->limit(5);

            if (! $topProductsTotal && $dateFrom === null && $dateTo === null) {
                $topProductsQuery->whereBetween('transactions.transaction_date', [$today->copy()->startOfDay(), $today->copy()->endOfDay()]);
            } elseif (! $topProductsTotal && ($rangeStart !== null || $rangeEnd !== null)) {
                if ($rangeStart !== null) {
                    $topProductsQuery->where('transactions.transaction_date', '>=', $rangeStart);
                }
                if ($rangeEnd !== null) {
                    $topProductsQuery->where('transactions.transaction_date', '<=', $rangeEnd);
                }
            }
            if (! $topProductsTotal && $productId !== null) {
                $topProductsQuery->where('transaction_details.product_id', $productId);
            }

            $topProducts = $topProductsQuery->get();
        }

        // 5. Tabel Rekap Penjualan Harian
        $dailyRecap = collect();
        if ($hasTransactionData) {
            $dailyProductsSold = collect();

            if ($transactionDetailsTableExists && $detailsQtyColumnExists) {
                $qtyQuery = DB::table('transaction_details')
                    ->join('transactions', 'transactions.id', '=', 'transaction_details.transaction_id')
                    ->selectRaw('DATE(transactions.transaction_date) as sale_date, COALESCE(SUM(transaction_details.quantity), 0) as qty_sold')
                    ->groupByRaw('DATE(transactions.transaction_date)');

                if ($productId !== null) {
                    $qtyQuery->where('transaction_details.product_id', $productId);
                }

                if ($dateFrom !== null || $dateTo !== null) {
                    if ($rangeStart !== null) {
                        $qtyQuery->where('transactions.transaction_date', '>=', $rangeStart);
                    }
                    if ($rangeEnd !== null) {
                        $qtyQuery->where('transactions.transaction_date', '<=', $rangeEnd);
                    }
                } else {
                    $qtyQuery->whereBetween('transactions.transaction_date', [$periodStart, $periodEnd]);
                }

                $dailyProductsSold = $qtyQuery->pluck('qty_sold', 'sale_date');
            }

            $recapQuery = DB::table('transactions')
                ->selectRaw('
                    DATE(transactions.transaction_date) as date,
                    COUNT(DISTINCT transactions.id) as transactions_count,
                    '.($productId !== null && $productFilterAvailable
                        ? 'COALESCE(SUM(transaction_details.subtotal), 0)'
                        : 'COALESCE(SUM(transactions.total_amount), 0)').' as total_sales
                ');

            if ($productId !== null && $productFilterAvailable) {
                $recapQuery->join('transaction_details', function ($join) use ($productId): void {
                    $join->on('transactions.id', '=', 'transaction_details.transaction_id')
                        ->where('transaction_details.product_id', '=', $productId);
                });
            }

            if ($dateFrom !== null || $dateTo !== null) {
                if ($rangeStart !== null) {
                    $recapQuery->where('transactions.transaction_date', '>=', $rangeStart);
                }
                if ($rangeEnd !== null) {
                    $recapQuery->where('transactions.transaction_date', '<=', $rangeEnd);
                }
            } else {
                $recapQuery->whereBetween('transactions.transaction_date', [$periodStart, $periodEnd]);
            }

            $dailyRecap = $recapQuery
                ->groupByRaw('DATE(transactions.transaction_date)')
                ->orderByDesc('date')
                ->get()
                ->map(function ($row) use ($dailyProductsSold) {
                    $txCount = (int) $row->transactions_count;
                    $total = (float) $row->total_sales;
                    $dateKey = (string) $row->date;

                    $row->products_sold = (int) ($dailyProductsSold->get($dateKey) ?? 0);
                    $row->avg_transaction = $txCount > 0 ? $total / $txCount : 0;

                    return $row;
                });

        }

        $metricStart = $rangeStart ?? $today->copy()->subDays(6)->startOfDay();
        $metricEnd = $rangeEnd ?? $todayEnd;
        $metricTransactions = DB::table('transactions')->whereBetween('transaction_date', [$metricStart, $metricEnd]);
        if ($productId !== null && $productFilterAvailable) {
            $metricTransactions->whereExists(function ($query) use ($productId): void {
                $query->selectRaw('1')->from('transaction_details')
                    ->whereColumn('transaction_details.transaction_id', 'transactions.id')
                    ->where('transaction_details.product_id', $productId);
            });
        }
        $metricTransactionCount = (int) (clone $metricTransactions)->count();
        $metricSales = $totalAmountColumnExists ? (float) (clone $metricTransactions)->sum('total_amount') : null;
        if ($productId !== null && $productFilterAvailable && $detailsSubtotalColumnExists) {
            $metricSales = (float) DB::table('transaction_details')->join('transactions', 'transactions.id', '=', 'transaction_details.transaction_id')
                ->whereBetween('transactions.transaction_date', [$metricStart, $metricEnd])
                ->where('transaction_details.product_id', $productId)->sum('transaction_details.subtotal');
        }

        $totalProductsSold = ($transactionDetailsTableExists && $detailsQtyColumnExists)
            ? (int) DB::table('transaction_details')
                ->join('transactions', 'transactions.id', '=', 'transaction_details.transaction_id')
                ->whereBetween('transactions.transaction_date', [$metricStart, $metricEnd])
                ->when($productId !== null, fn ($q) => $q->where('transaction_details.product_id', $productId))
                ->sum('transaction_details.quantity')
            : null;

        $averageTransaction = ($metricSales !== null && $metricTransactionCount > 0)
            ? $metricSales / $metricTransactionCount
            : 0;
        $viewData = [
            'metrics' => [
                'totalProducts' => $totalProducts,
                'totalTransactions' => $totalTransactions,
                'totalSales' => $totalSales,
                'productsSold' => $totalProductsSold,
                'averageTransaction' => $averageTransaction,
                'lowStock' => $lowStock,
            ],
            'todayMetrics' => $todayMetrics,
            'topProducts' => $topProducts,
            'topProductsTotal' => $topProductsTotal,
            'dailyRecap' => $dailyRecap,
            'recentTransactions' => $recentTransactions,
            'products' => $products,
            'selectedProduct' => $selectedProduct,
            'filters' => [
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'product_id' => $productId,
            ],
            'productFilterAvailable' => $productFilterAvailable,
            'dateFilterAvailable' => $transactionDateColumnExists,
            'hasActiveFilters' => $dateFrom !== null || $dateTo !== null || $productId !== null,
            'hasTransactionData' => $hasTransactionData,
            'hasSalesOverview' => $hasSalesOverview,
            'salesOverview' => $salesOverview,
        ];

        if ($request->expectsJson()) {
            return response()->json([
                'metrics' => $viewData['metrics'],
                'todayMetrics' => $todayMetrics,
                'topProducts' => $topProducts,
                'topProductsTotal' => $topProductsTotal,
                'dailyRecap' => $dailyRecap,
                'recentTransactions' => $recentTransactions->map(fn ($transaction): array => [
                    'id' => $transaction->id,
                    'transaction_code' => $transaction->transaction_code ?? null,
                    'transaction_date' => Carbon::parse($transaction->transaction_date)->format('d/m/Y'),
                    'total_amount' => (float) $transaction->total_amount,
                ])->values(),
                'selectedProductName' => $selectedProduct->product_name ?? null,
                'filters' => $viewData['filters'],
                'hasActiveFilters' => $viewData['hasActiveFilters'],
                'hasTransactionData' => $hasTransactionData,
                'hasSalesOverview' => $hasSalesOverview,
                'salesOverview' => $salesOverview,
            ]);
        }

        return view('dashboard', $viewData);
    }

    public function export(Request $request)
    {
        // Terima nama parameter dari frontend (date_from/date_to atau start_date/end_date)
        $request->merge([
            'date_from' => $request->input('date_from', $request->input('start_date')),
            'date_to' => $request->input('date_to', $request->input('end_date')),
        ]);

        $validated = $request->validate([
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
            'product_id' => 'nullable|integer|exists:products,id',
        ], [
            'date_from.date' => 'Format tanggal awal tidak valid.',
            'date_to.date' => 'Format tanggal akhir tidak valid.',
            'date_to.after_or_equal' => 'Tanggal akhir tidak boleh lebih kecil dari tanggal awal.',
            'product_id.exists' => 'Produk yang dipilih tidak ditemukan.',
        ]);

        $dateFrom = $validated['date_from'] ?? null;
        $dateTo = $validated['date_to'] ?? null;
        $productId = isset($validated['product_id']) ? (int) $validated['product_id'] : null;

        $now = now('Asia/Jakarta')->locale('id');
        $todayDate = $now->format('Y-m-d');
        $todayLabel = $now->translatedFormat('d M Y');

        // 1. Metrik KPI: Sesuai Filter & Hari Ini
        $filteredMetrics = $this->calculateMetrics($dateFrom, $dateTo, $productId);
        $todayMetrics = $this->calculateMetrics($todayDate, $todayDate, $productId);

        // 2. Top 5 Selling Products (sesuai filter aktif)
        $topProducts = TransactionDetail::query()
            ->join('transactions', 'transaction_details.transaction_id', '=', 'transactions.id')
            ->join('products', 'transaction_details.product_id', '=', 'products.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->when($dateFrom, fn ($q) => $q->where('transactions.transaction_date', '>=', Carbon::parse($dateFrom)->startOfDay()))
            ->when($dateTo, fn ($q) => $q->where('transactions.transaction_date', '<=', Carbon::parse($dateTo)->endOfDay()))
            ->when($productId, fn ($q) => $q->where('transaction_details.product_id', $productId))
            ->selectRaw('
                products.id,
                products.product_code,
                products.product_name,
                categories.name as category_name,
                SUM(transaction_details.quantity) as total_qty,
                SUM(transaction_details.subtotal) as total_sales
            ')
            ->groupBy('products.id', 'products.product_code', 'products.product_name', 'categories.name')
            ->orderByDesc('total_qty')
            ->orderByDesc('total_sales')
            ->limit(5)
            ->get();

        // 3. Rekap Penjualan Harian (dipisah dari JOIN item saat tanpa filter produk agar nominal tidak dobel)
        if ($productId) {
            $dailySales = TransactionDetail::query()
                ->join('transactions', 'transaction_details.transaction_id', '=', 'transactions.id')
                ->when($dateFrom, fn ($q) => $q->where('transactions.transaction_date', '>=', Carbon::parse($dateFrom)->startOfDay()))
                ->when($dateTo, fn ($q) => $q->where('transactions.transaction_date', '<=', Carbon::parse($dateTo)->endOfDay()))
                ->where('transaction_details.product_id', $productId)
                ->selectRaw('
                    DATE(transactions.transaction_date) as trx_date,
                    COUNT(DISTINCT transactions.id) as total_transactions,
                    SUM(transaction_details.quantity) as total_items,
                    SUM(transaction_details.subtotal) as total_sales
                ')
                ->groupByRaw('DATE(transactions.transaction_date)')
                ->orderByDesc('trx_date')
                ->get()
                ->map(function ($row) {
                    $trxCount = (int) $row->total_transactions;
                    $sales = (float) $row->total_sales;

                    return (object) [
                        'date' => $row->trx_date,
                        'total_transactions' => $trxCount,
                        'total_items' => (int) $row->total_items,
                        'average_transaction' => $trxCount > 0 ? $sales / $trxCount : 0.0,
                        'total_sales' => $sales,
                    ];
                });
        } else {
            $dailyTransactions = Transaction::query()
                ->when($dateFrom, fn ($q) => $q->where('transaction_date', '>=', Carbon::parse($dateFrom)->startOfDay()))
                ->when($dateTo, fn ($q) => $q->where('transaction_date', '<=', Carbon::parse($dateTo)->endOfDay()))
                ->selectRaw('
                    DATE(transaction_date) as trx_date,
                    COUNT(*) as total_transactions,
                    SUM(total_amount) as total_sales
                ')
                ->groupByRaw('DATE(transaction_date)')
                ->orderByDesc('trx_date')
                ->get();

            $dailyItemsByDate = TransactionDetail::query()
                ->join('transactions', 'transaction_details.transaction_id', '=', 'transactions.id')
                ->when($dateFrom, fn ($q) => $q->where('transactions.transaction_date', '>=', Carbon::parse($dateFrom)->startOfDay()))
                ->when($dateTo, fn ($q) => $q->where('transactions.transaction_date', '<=', Carbon::parse($dateTo)->endOfDay()))
                ->selectRaw('DATE(transactions.transaction_date) as trx_date, SUM(transaction_details.quantity) as total_items')
                ->groupByRaw('DATE(transactions.transaction_date)')
                ->pluck('total_items', 'trx_date');

            $dailySales = $dailyTransactions->map(function ($row) use ($dailyItemsByDate) {
                $trxCount = (int) $row->total_transactions;
                $sales = (float) $row->total_sales;

                return (object) [
                    'date' => $row->trx_date,
                    'total_transactions' => $trxCount,
                    'total_items' => (int) ($dailyItemsByDate[$row->trx_date] ?? 0),
                    'average_transaction' => $trxCount > 0 ? $sales / $trxCount : 0.0,
                    'total_sales' => $sales,
                ];
            });
        }

        // Label periode & info export
        if ($dateFrom && $dateTo) {
            $periodLabel = Carbon::parse($dateFrom)->locale('id')->translatedFormat('d F Y')
                .' - '
                .Carbon::parse($dateTo)->locale('id')->translatedFormat('d F Y');
        } elseif ($dateFrom) {
            $periodLabel = 'Mulai '.Carbon::parse($dateFrom)->locale('id')->translatedFormat('d F Y');
        } elseif ($dateTo) {
            $periodLabel = 'Sampai '.Carbon::parse($dateTo)->locale('id')->translatedFormat('d F Y');
        } else {
            $periodLabel = 'Semua Periode';
        }

        $productLabel = 'Semua Produk';
        if ($productId) {
            $product = Product::find($productId);
            $productLabel = $product ? "{$product->product_code} - {$product->product_name}" : '-';
        }

        $subtitle = $periodLabel.' | Hari Ini: '.$now->translatedFormat('l, d F Y');

        $metaInfo = [
            'period' => $periodLabel,
            'product' => $productLabel,
            'exported_at' => $now->translatedFormat('l, d F Y H:i').' WIB',
            'exported_by' => Auth::user()?->username ?? '-',
        ];

        $fileName = 'Laporan_Dashboard_'.$now->format('Ymd').'.xlsx';

        return Excel::download(
            new DashboardExport(
                $subtitle,
                $todayDate,
                $todayLabel,
                $filteredMetrics,
                $todayMetrics,
                $topProducts,
                $dailySales,
                $metaInfo
            ),
            $fileName,
            ExcelWriter::XLSX
        );
    }

    private function calculateMetrics(?string $dateFrom, ?string $dateTo, ?int $productId): array
    {
        if ($productId) {
            $row = TransactionDetail::query()
                ->join('transactions', 'transaction_details.transaction_id', '=', 'transactions.id')
                ->when($dateFrom, fn ($q) => $q->where('transactions.transaction_date', '>=', Carbon::parse($dateFrom)->startOfDay()))
                ->when($dateTo, fn ($q) => $q->where('transactions.transaction_date', '<=', Carbon::parse($dateTo)->endOfDay()))
                ->where('transaction_details.product_id', $productId)
                ->selectRaw('
                    COALESCE(SUM(transaction_details.subtotal), 0) as total_sales,
                    COUNT(DISTINCT transactions.id) as total_transactions,
                    COALESCE(SUM(transaction_details.quantity), 0) as products_sold
                ')
                ->first();

            $totalSales = (float) ($row->total_sales ?? 0);
            $totalTransactions = (int) ($row->total_transactions ?? 0);
            $productsSold = (int) ($row->products_sold ?? 0);
        } else {
            $trxQuery = Transaction::query()
                ->when($dateFrom, fn ($q) => $q->where('transaction_date', '>=', Carbon::parse($dateFrom)->startOfDay()))
                ->when($dateTo, fn ($q) => $q->where('transaction_date', '<=', Carbon::parse($dateTo)->endOfDay()));

            $totalSales = (float) (clone $trxQuery)->sum('total_amount');
            $totalTransactions = (int) (clone $trxQuery)->count();
            $productsSold = (int) TransactionDetail::query()
                ->join('transactions', 'transaction_details.transaction_id', '=', 'transactions.id')
                ->when($dateFrom, fn ($q) => $q->where('transactions.transaction_date', '>=', Carbon::parse($dateFrom)->startOfDay()))
                ->when($dateTo, fn ($q) => $q->where('transactions.transaction_date', '<=', Carbon::parse($dateTo)->endOfDay()))
                ->sum('transaction_details.quantity');
        }

        return [
            'total_sales' => $totalSales,
            'total_transactions' => $totalTransactions,
            'products_sold' => $productsSold,
            'average_transaction' => $totalTransactions > 0 ? $totalSales / $totalTransactions : 0.0,
        ];
    }
}
