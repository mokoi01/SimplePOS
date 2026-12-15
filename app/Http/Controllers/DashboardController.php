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

        $transactionsTableExists = Schema::hasTable('transactions');
        $transactionIdColumnExists = $transactionsTableExists && Schema::hasColumn('transactions', 'id');
        $transactionDateColumnExists = $transactionsTableExists && Schema::hasColumn('transactions', 'created_at');
        $transactionTotalColumnExists = $transactionsTableExists && Schema::hasColumn('transactions', 'total');

        $totalProducts = $productsTableExists
            ? DB::table('products')->count()
            : null;
        $totalTransactions = $transactionsTableExists
            ? DB::table('transactions')->count()
            : null;
        $totalSales = $transactionTotalColumnExists
            ? DB::table('transactions')->sum('total')
            : null;
        $lowStock = $stockColumnExists
            ? DB::table('products')->where('stock', '<=', 5)->count()
            : null;

        $recentTransactions = collect();

        if ($transactionIdColumnExists) {
            $transactionColumns = ['id'];
            $transactionQuery = DB::table('transactions');

            if ($transactionDateColumnExists) {
                $transactionColumns[] = 'created_at';
                $transactionQuery->orderByDesc('created_at');
            }

            if ($transactionTotalColumnExists) {
                $transactionColumns[] = 'total';
            }

            $recentTransactions = $transactionQuery
                ->orderByDesc('id')
                ->limit(5)
                ->get($transactionColumns);
        }

        $hasSalesOverview = $transactionDateColumnExists && $transactionTotalColumnExists;
        $salesOverview = [
            'labels' => [],
            'totals' => [],
        ];

        if ($hasSalesOverview) {
            $today = today();
            $periodStart = $today->copy()->subDays(6)->startOfDay();
            $periodEnd = $today->copy()->endOfDay();

            $salesByDate = DB::table('transactions')
                ->selectRaw('DATE(created_at) as sales_date, SUM(total) as sales_total')
                ->whereBetween('created_at', [$periodStart, $periodEnd])
                ->groupByRaw('DATE(created_at)')
                ->pluck('sales_total', 'sales_date');

            for ($dayOffset = 0; $dayOffset < 7; $dayOffset++) {
                $date = $periodStart->copy()->addDays($dayOffset);

                $salesOverview['labels'][] = $date->locale('id')->translatedFormat('D, d M');
                $salesOverview['totals'][] = (float) $salesByDate->get($date->toDateString(), 0);
            }
        }

        return view('dashboard', [
            'metrics' => [
                'totalProducts' => $totalProducts,
                'totalTransactions' => $totalTransactions,
                'totalSales' => $totalSales,
                'lowStock' => $lowStock,
            ],
            'recentTransactions' => $recentTransactions,
            'hasSalesOverview' => $hasSalesOverview,
            'salesOverview' => $salesOverview,
        ]);
    }
}
