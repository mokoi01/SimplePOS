<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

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
        $productFilterAvailable = $productColumnsExist
            && $transactionsTableExists
            && $transactionDateColumnExists
            && $transactionDetailsTableExists
            && Schema::hasColumn('transaction_details', 'transaction_id')
            && Schema::hasColumn('transaction_details', 'product_id')
            && Schema::hasColumn('transaction_details', 'subtotal');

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
                    ->when($rangeStart !== null, function ($query) use ($rangeStart): void {
                        $query->where('transactions.transaction_date', '>=', $rangeStart);
                    })
                    ->when($rangeEnd !== null, function ($query) use ($rangeEnd): void {
                        $query->where('transactions.transaction_date', '<=', $rangeEnd);
                    })
                    ->where('transaction_details.product_id', $productId)
                    ->sum('transaction_details.subtotal');
        } else {
            $totalSales = null;
        }

        $recentTransactionColumns = ['transactions.id', 'transactions.transaction_date'];

        if ($transactionCodeColumnExists) {
            $recentTransactionColumns[] = 'transactions.transaction_code';
        }

        $recentTransactionQuery = (clone $transactionsQuery)
            ->select($recentTransactionColumns);

        if ($productId !== null && $productFilterAvailable) {
            $productTransactionTotal = DB::table('transaction_details')
                ->selectRaw('SUM(subtotal)')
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

        $today = today();
        $periodStart = $rangeStart ?? $today->copy()->subDays(6)->startOfDay();
        $periodEnd = $rangeEnd ?? ($rangeStart !== null
            ? $rangeStart->copy()->endOfDay()
            : $today->copy()->endOfDay());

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

                if ($dateFrom !== null || $dateTo !== null) {
                    if ($rangeStart !== null) {
                        $dailyTotalsQuery->where('transaction_date', '>=', $rangeStart);
                    }

                    if ($rangeEnd !== null) {
                        $dailyTotalsQuery->where('transaction_date', '<=', $rangeEnd);
                    }
                } else {
                    $dailyTotalsQuery->whereBetween('transaction_date', [$periodStart, $periodEnd]);
                }

                $dailyTotals = $dailyTotalsQuery->pluck('total', 'sale_date');
            } else {
                $dailyTotalsQuery = DB::table('transaction_details')
                    ->join('transactions', 'transactions.id', '=', 'transaction_details.transaction_id')
                    ->where('transaction_details.product_id', $productId)
                    ->selectRaw('DATE(transactions.transaction_date) as sale_date, SUM(transaction_details.subtotal) as total')
                    ->groupByRaw('DATE(transactions.transaction_date)')
                    ->orderBy('sale_date');

                if ($dateFrom !== null || $dateTo !== null) {
                    if ($rangeStart !== null) {
                        $dailyTotalsQuery->where('transactions.transaction_date', '>=', $rangeStart);
                    }

                    if ($rangeEnd !== null) {
                        $dailyTotalsQuery->where('transactions.transaction_date', '<=', $rangeEnd);
                    }
                } else {
                    $dailyTotalsQuery->whereBetween('transactions.transaction_date', [$periodStart, $periodEnd]);
                }

                $dailyTotals = $dailyTotalsQuery->pluck('total', 'sale_date');
            }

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

        $viewData = [
            'metrics' => [
                'totalProducts' => $totalProducts,
                'totalTransactions' => $totalTransactions,
                'totalSales' => $totalSales,
                'lowStock' => $lowStock,
            ],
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
}
