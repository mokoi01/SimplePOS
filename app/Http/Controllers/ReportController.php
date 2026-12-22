<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\TransactionDetail;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    // 1. Render halaman laporan penjualan dengan default rentang bulan ini sampai hari ini
    public function index()
    {
        $startDate = now()->startOfMonth()->format('Y-m-d');
        $endDate   = now()->format('Y-m-d');

        return view('reports.index', compact('startDate', 'endDate'));
    }

    // 2. Endpoint JSON laporan penjualan (ringkasan, per tanggal, produk terjual, & data grafik)
    public function sales(Request $request)
    {
        $validated = $request->validate([
            'start_date' => 'nullable|date',
            'end_date'   => 'nullable|date|after_or_equal:start_date',
        ], [
            'start_date.date'         => 'Format tanggal awal tidak valid.',
            'end_date.date'           => 'Format tanggal akhir tidak valid.',
            'end_date.after_or_equal' => 'Tanggal akhir tidak boleh lebih kecil dari tanggal awal.',
        ]);

        $startDate = $validated['start_date'] ?? now()->startOfMonth()->format('Y-m-d');
        $endDate   = $validated['end_date'] ?? now()->format('Y-m-d');

        $start = Carbon::parse($startDate)->startOfDay();
        $end   = Carbon::parse($endDate)->endOfDay();

        // A. Ringkasan total penjualan & jumlah transaksi
        $transactionQuery  = Transaction::whereBetween('transaction_date', [$start, $end]);
        $totalTransactions = (clone $transactionQuery)->count();
        $totalSales        = (float) (clone $transactionQuery)->sum('total_amount');

        // B. Laporan penjualan harian (dikelompokkan per tanggal)
        $dailySales = Transaction::whereBetween('transaction_date', [$start, $end])
            ->selectRaw('DATE(transaction_date) as date, COUNT(*) as total_transactions, SUM(total_amount) as total_sales')
            ->groupByRaw('DATE(transaction_date)')
            ->orderBy('date', 'asc')
            ->get()
            ->map(function ($row) {
                return [
                    'date'               => $row->date,
                    'label'              => Carbon::parse($row->date)->format('d/m/Y'),
                    'total_transactions' => (int) $row->total_transactions,
                    'total_sales'        => (float) $row->total_sales,
                ];
            });

        // C. Ringkasan produk terjual (pakai GROUP BY sesuai strict mode MySQL)
        $productsSold = TransactionDetail::join('transactions', 'transaction_details.transaction_id', '=', 'transactions.id')
            ->join('products', 'transaction_details.product_id', '=', 'products.id')
            ->whereBetween('transactions.transaction_date', [$start, $end])
            ->selectRaw('
                products.id as product_id,
                products.product_code,
                products.product_name,
                SUM(transaction_details.quantity) as total_quantity,
                SUM(transaction_details.subtotal) as total_sales
            ')
            ->groupBy('products.id', 'products.product_code', 'products.product_name')
            ->orderByDesc('total_quantity')
            ->get()
            ->map(function ($row) {
                return [
                    'product_id'     => (int) $row->product_id,
                    'product_code'   => $row->product_code,
                    'product_name'   => $row->product_name,
                    'total_quantity' => (int) $row->total_quantity,
                    'total_sales'    => (float) $row->total_sales,
                ];
            });

        return response()->json([
            'filter' => [
                'start_date' => $startDate,
                'end_date'   => $endDate,
            ],
            'summary' => [
                'total_sales'        => $totalSales,
                'total_transactions' => (int) $totalTransactions,
                'total_items_sold'   => (int) $productsSold->sum('total_quantity'),
            ],
            'daily_sales'   => $dailySales,
            'products_sold' => $productsSold,
            // Format array terpisah agar langsung masuk ke Chart.js
            'chart' => [
                'labels'       => $dailySales->pluck('label')->values(),
                'sales'        => $dailySales->pluck('total_sales')->values(),
                'transactions' => $dailySales->pluck('total_transactions')->values(),
            ],
        ]);
    }
}