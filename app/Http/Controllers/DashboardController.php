<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $productsTableExists = Schema::hasTable('products');
        $stockColumnExists = $productsTableExists && Schema::hasColumn('products', 'stock');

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

        $totalTransactions = $transactionsTableExists
            ? DB::table('transactions')->count()
            : null;

        $totalSales = $totalAmountColumnExists
            ? (float) DB::table('transactions')->sum('total_amount')
            : null;

        $hasTransactionData = $totalAmountColumnExists && $transactionDateColumnExists;
        $recentTransactionColumns = ['id', 'transaction_date', 'total_amount'];

        if ($transactionCodeColumnExists) {
            $recentTransactionColumns[] = 'transaction_code';
        }

        $recentTransactions = $hasTransactionData
            ? DB::table('transactions')
                ->select($recentTransactionColumns)
                ->orderByDesc('transaction_date')
                ->orderByDesc('id')
                ->limit(5)
                ->get()
            : collect();

        $today = today();
        $periodStart = $today->copy()->subDays(6)->startOfDay();
        $periodEnd = $today->copy()->endOfDay();

        $salesOverview = [
            'labels' => [],
            'totals' => [],
        ];
        $hasSalesOverview = false;

        if ($hasTransactionData) {
            $dailyTotals = DB::table('transactions')
                ->whereBetween('transaction_date', [$periodStart, $periodEnd])
                ->selectRaw('DATE(transaction_date) as sale_date, SUM(total_amount) as total')
                ->groupByRaw('DATE(transaction_date)')
                ->pluck('total', 'sale_date');

            for ($dayOffset = 0; $dayOffset < 7; $dayOffset++) {
                $date = $periodStart->copy()->addDays($dayOffset);

                $salesOverview['labels'][] = $date->locale('id')->translatedFormat('D, d M');
                $salesOverview['totals'][] = (float) ($dailyTotals->get($date->toDateString()) ?? 0);
            }

            $hasSalesOverview = $dailyTotals->isNotEmpty();
        }

        return view('dashboard', [
            'metrics' => [
                'totalProducts' => $totalProducts,
                'totalTransactions' => $totalTransactions,
                'totalSales' => $totalSales,
                'lowStock' => $lowStock,
            ],
            'recentTransactions' => $recentTransactions,
            'hasTransactionData' => $hasTransactionData,
            'hasSalesOverview' => $hasSalesOverview,
            'salesOverview' => $salesOverview,
        ]);
    }
}
