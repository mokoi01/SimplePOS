<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\Facades\DataTables;

class TransactionController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $request->merge([
                'date_from' => $request->input('date_from', $request->input('start_date')),
                'date_to'   => $request->input('date_to', $request->input('end_date')),
            ]);

            $validator = Validator::make($request->all(), [
                'date_from' => 'nullable|date',
                'date_to'   => 'nullable|date|after_or_equal:date_from',
            ], [
                'date_from.date'         => 'Format tanggal awal tidak valid.',
                'date_to.date'           => 'Format tanggal akhir tidak valid.',
                'date_to.after_or_equal' => 'Tanggal akhir tidak boleh lebih kecil dari tanggal awal.',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => $validator->errors()->first(),
                    'errors'  => $validator->errors(),
                ], 422);
            }

            $customSearch = $request->input('custom_search', $request->input('transaction_code'));

            $filteredQuery = Transaction::query()
                ->when($request->filled('date_from'), fn ($q) =>
                    $q->where('transactions.transaction_date', '>=', Carbon::parse($request->date_from)->startOfDay()))
                ->when($request->filled('date_to'), fn ($q) =>
                    $q->where('transactions.transaction_date', '<=', Carbon::parse($request->date_to)->endOfDay()))
                ->when(!empty($customSearch), function ($q) use ($customSearch) {
                    $q->where(function ($sub) use ($customSearch) {
                        $sub->where('transactions.transaction_code', 'like', "%{$customSearch}%")
                            ->orWhere('transactions.discount_code', 'like', "%{$customSearch}%")
                            ->orWhereHas('user', fn ($u) => $u->where('username', 'like', "%{$customSearch}%"));
                    });
                });

            if ($request->boolean('export')) {
                $rows = (clone $filteredQuery)
                    ->with('user')
                    ->withSum('details as total_items', 'quantity')
                    ->orderByDesc('transactions.transaction_date')
                    ->orderByDesc('transactions.id')
                    ->get()
                    ->map(fn ($row) => [
                        'transaction_code' => $row->transaction_code,
                        'transaction_date' => $row->transaction_date?->format('d M Y H:i') ?? '-',
                        'cashier_name'     => $row->user?->username ?? '-',
                        'total_items'      => (int) ($row->total_items ?? 0),
                        'discount_status'  => !empty($row->discount_code) || (float) $row->discount_amount > 0 ? 'Ya' : 'Tidak',
                        'discount_code'    => $row->discount_code ?: '-',
                        'discount_amount'  => (float) ($row->discount_amount ?? 0),
                        'total_amount'     => (float) $row->total_amount,
                        'paid_amount'      => (float) $row->paid_amount,
                        'change_amount'    => (float) $row->change_amount,
                    ])
                    ->values();

                return response()->json(['rows' => $rows]);
            }

            $totalRevenue     = (float) (clone $filteredQuery)->sum('transactions.total_amount');
            $transactionCount = (int) (clone $filteredQuery)->count('transactions.id');
            $totalItems       = (int) DB::table('transaction_details')
                ->whereIn('transaction_id', (clone $filteredQuery)->select('transactions.id'))
                ->sum('quantity');

            $summary = [
                'total_revenue'     => $totalRevenue,
                'transaction_count' => $transactionCount,
                'average_order'     => $transactionCount > 0 ? $totalRevenue / $transactionCount : 0,
                'total_items'       => $totalItems,
            ];

            $dailyRows = (clone $filteredQuery)
                ->selectRaw('DATE(transactions.transaction_date) as trx_date, SUM(transactions.total_amount) as revenue')
                ->groupByRaw('DATE(transactions.transaction_date)')
                ->orderBy('trx_date')
                ->get();

            $chart = [
                'labels' => $dailyRows->pluck('trx_date')->values(),
                'totals' => $dailyRows->pluck('revenue')->map(fn ($v) => (float) $v)->values(),
            ];

            $tableQuery = (clone $filteredQuery)
                ->select('transactions.*')
                ->with('user')
                ->withSum('details as total_items', 'quantity');

            if (!$request->has('order')) {
                $tableQuery->latest('transactions.transaction_date');
            }

            return DataTables::of($tableQuery)
                ->addColumn('cashier_name', fn ($row) => $row->user?->username ?? '-')
                ->addColumn('discount_status', fn ($row) => !empty($row->discount_code) || (float) $row->discount_amount > 0 ? 'Ya' : 'Tidak')
                ->orderColumn('cashier_name', function ($query, $order) {
                    $query->leftJoin('users', 'users.id', '=', 'transactions.user_id')
                          ->orderBy('users.username', $order);
                })
                ->orderColumn('discount_code', 'transactions.discount_code $1')
                ->editColumn('transaction_date', fn ($row) => $row->transaction_date?->format('d M Y H:i') ?? '-')
                ->filterColumn('cashier_name', function ($query, $keyword) {
                    $query->whereHas('user', fn ($u) => $u->where('username', 'like', "%{$keyword}%"));
                })
                ->with([
                    'summary' => $summary,
                    'chart'   => $chart,
                ])
                ->make(true);
        }

        return view('transactions.index');
    }

    // 2. Detail satu transaksi (mendukung JSON untuk modal maupun View untuk halaman terpisah)
    public function show(Request $request, Transaction $transaction)
    {
        $transaction->load(['user', 'details.product']);

        if ($request->ajax() || $request->expectsJson()) {
            $items = $transaction->details->map(fn ($d) => [
                'product_id'   => $d->product_id,
                'product_code' => $d->product?->product_code ?? '-',
                'product_name' => $d->product?->product_name ?? 'Produk dihapus',
                'quantity'     => (int) $d->quantity,
                'price'        => (float) $d->price,
                'subtotal'     => (float) $d->subtotal,
            ])->values();

            return response()->json([
                'data' => [
                    'id'               => $transaction->id,
                    'transaction_code' => $transaction->transaction_code,
                    'transaction_date' => $transaction->transaction_date?->format('d M Y H:i') ?? '-',
                    'cashier_name'     => $transaction->user?->username ?? '-',
                    'total_items'      => (int) $transaction->details->sum('quantity'),
                    'total_amount'     => (float) $transaction->total_amount,
                    'paid_amount'      => (float) $transaction->paid_amount,
                    'change_amount'    => (float) $transaction->change_amount,
                    'items'            => $items,
                    'discount_code'    => $transaction->discount_code,
                    'subtotal_amount'  => (float) $transaction->subtotal_amount,
                    'discount_amount'  => (float) $transaction->discount_amount,
                ],
            ]);
        }

        return view('transactions.show', compact('transaction'));
    }

    public function export(Request $request)
    {
        $request->merge([
            'date_from' => $request->input('date_from', $request->input('start_date')),
            'date_to'   => $request->input('date_to', $request->input('end_date')),
        ]);

        $validated = $request->validate([
            'date_from'        => 'nullable|date',
            'date_to'          => 'nullable|date|after_or_equal:date_from',
            'transaction_code' => 'nullable|string|max:100',
        ], [
            'date_from.date'         => 'Format tanggal awal tidak valid.',
            'date_to.date'           => 'Format tanggal akhir tidak valid.',
            'date_to.after_or_equal' => 'Tanggal akhir tidak boleh lebih kecil dari tanggal awal.',
        ]);

        $query = Transaction::with('user')
            ->withSum('details as total_items', 'quantity');

        if (!empty($validated['date_from'])) {
            $query->where('transaction_date', '>=', Carbon::parse($validated['date_from'])->startOfDay());
        }

        if (!empty($validated['date_to'])) {
            $query->where('transaction_date', '<=', Carbon::parse($validated['date_to'])->endOfDay());
        }

        if (!empty($validated['transaction_code'])) {
            $query->where('transaction_code', 'like', '%' . $validated['transaction_code'] . '%');
        }

        $fileName = 'riwayat-transaksi-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'No', 'Kode Transaksi', 'Tanggal Transaksi', 'Kasir',
                'Total Item', 'Pakai Diskon', 'Kupon', 'Potongan Diskon',
                'Total Transaksi', 'Nominal Bayar', 'Kembalian',
            ], ';', '"', '');

            $rowNumber = 0;

            $query->orderBy('transaction_date', 'desc')
                ->orderBy('id', 'desc')
                ->chunk(500, function ($transactions) use ($handle, &$rowNumber) {
                    foreach ($transactions as $transaction) {
                        $usesDiscount = !empty($transaction->discount_code) || (float) $transaction->discount_amount > 0;
                        fputcsv($handle, [
                            ++$rowNumber,
                            $transaction->transaction_code,
                            $transaction->transaction_date?->format('d/m/Y H:i') ?? '-',
                            $transaction->user?->username ?? '-',
                            (int) ($transaction->total_items ?? 0),
                            $usesDiscount ? 'Ya' : 'Tidak',
                            $transaction->discount_code ?: '-',
                            (float) ($transaction->discount_amount ?? 0),
                            (float) $transaction->total_amount,
                            (float) $transaction->paid_amount,
                            (float) $transaction->change_amount,
                        ], ';', '"', '');
                    }
                });

            fclose($handle);
        }, $fileName, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}