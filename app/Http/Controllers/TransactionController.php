<?php

namespace App\Http\Controllers;

use App\Exports\TransactionsExport;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;
use Yajra\DataTables\Facades\DataTables;

class TransactionController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $request->merge([
                'date_from' => $request->input('date_from', $request->input('start_date')),
                'date_to' => $request->input('date_to', $request->input('end_date')),
            ]);

            $validator = Validator::make($request->all(), [
                'date_from' => 'nullable|date',
                'date_to' => 'nullable|date|after_or_equal:date_from',
            ], [
                'date_from.date' => 'Format tanggal awal tidak valid.',
                'date_to.date' => 'Format tanggal akhir tidak valid.',
                'date_to.after_or_equal' => 'Tanggal akhir tidak boleh lebih kecil dari tanggal awal.',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => $validator->errors()->first(),
                    'errors' => $validator->errors(),
                ], 422);
            }

            $customSearch = $request->input('custom_search', $request->input('transaction_code'));
            $promoOnly = $request->boolean('promo_filter');

            $filteredQuery = Transaction::query()
                ->when($request->filled('date_from'), fn($q) => $q->where('transactions.transaction_date', '>=', Carbon::parse($request->date_from)->startOfDay()))
                ->when($request->filled('date_to'), fn($q) => $q->where('transactions.transaction_date', '<=', Carbon::parse($request->date_to)->endOfDay()))
                ->when(!empty($customSearch), function ($q) use ($customSearch) {
                    $q->where(function ($sub) use ($customSearch) {
                        $sub->where('transactions.transaction_code', 'like', "%{$customSearch}%")
                            ->orWhereHas('user', fn($u) => $u->where('username', 'like', "%{$customSearch}%"));
                    });
                })
                ->when($promoOnly, fn ($q) => $q->whereHas('details', fn ($details) => $details->where('promo_discount', '>', 0)));

            $totalRevenue = (float) (clone $filteredQuery)->sum('transactions.total_amount');
            $transactionCount = (int) (clone $filteredQuery)->count('transactions.id');
            $totalItems = (int) DB::table('transaction_details')
                ->whereIn('transaction_id', (clone $filteredQuery)->select('transactions.id'))
                ->sum('quantity');

            $summary = [
                'total_revenue' => $totalRevenue,
                'transaction_count' => $transactionCount,
                'average_order' => $transactionCount > 0 ? $totalRevenue / $transactionCount : 0,
                'total_items' => $totalItems,
            ];

            $dailyRows = (clone $filteredQuery)
                ->selectRaw('DATE(transactions.transaction_date) as trx_date, SUM(transactions.total_amount) as revenue')
                ->groupByRaw('DATE(transactions.transaction_date)')
                ->orderBy('trx_date')
                ->get();

            $chart = [
                'labels' => $dailyRows->pluck('trx_date')->values(),
                'totals' => $dailyRows->pluck('revenue')->map(fn($v) => (float) $v)->values(),
            ];

            $tableQuery = (clone $filteredQuery)
                ->select('transactions.*')
                ->with('user')
                ->withSum('details as total_items', 'quantity')
                ->selectSub(
                    DB::table('transaction_details')
                        ->selectRaw('COALESCE(SUM(transaction_details.quantity), 0)')
                        ->whereColumn('transaction_details.transaction_id', 'transactions.id')
                        ->where('transaction_details.promo_discount', '>', 0),
                    'promo_item_count'
                )
                ->selectSub(
                    DB::table('transaction_details')
                        ->selectRaw('COALESCE(SUM(transaction_details.promo_discount * transaction_details.quantity), 0)')
                        ->whereColumn('transaction_details.transaction_id', 'transactions.id'),
                    'promo_savings'
                )
                ->selectSub(
                    DB::table('transaction_details')
                        ->selectRaw("GROUP_CONCAT(DISTINCT promo_name ORDER BY promo_name SEPARATOR ', ')")
                        ->whereColumn('transaction_details.transaction_id', 'transactions.id')
                        ->where('transaction_details.promo_discount', '>', 0),
                    'promo_names'
                );

            if (!$request->has('order')) {
                $tableQuery->latest('transactions.transaction_date');
            }

            return DataTables::of($tableQuery)
                ->addColumn('cashier_name', fn($row) => $row->user?->username ?? '-')
                ->orderColumn('cashier_name', function ($query, $order) {
                    $query->leftJoin('users', 'users.id', '=', 'transactions.user_id')
                        ->orderBy('users.username', $order);
                })
                ->editColumn('transaction_date', fn($row) => $row->transaction_date?->format('d M Y H:i') ?? '-')
                ->filterColumn('cashier_name', function ($query, $keyword) {
                    $query->whereHas('user', fn($u) => $u->where('username', 'like', "%{$keyword}%"));
                })
                ->with([
                    'summary' => $summary,
                    'chart' => $chart,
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
            $items = $transaction->details->map(fn($d) => [
                'product_id' => $d->product_id,
                'product_code' => $d->product?->product_code ?? '-',
                'product_name' => $d->product?->product_name ?? 'Produk dihapus',
                'quantity' => (int) $d->quantity,
                'price' => (float) $d->price,
                'subtotal' => (float) $d->subtotal,
                'original_price' => (float) $d->original_price,
                'promo_discount' => (float) $d->promo_discount,
                'promo_savings' => (float) $d->promo_discount * (int) $d->quantity,
                'promo_label' => (float) $d->promo_discount > 0
                    ? ($d->promo_name ?: 'Promo')
                    : null,
            ])->values();

            $productPromoSavings = (float) $transaction->details->sum(
                fn ($detail) => (float) $detail->promo_discount * (int) $detail->quantity
            );
            $normalSubtotal = (float) $transaction->details->sum(
                fn ($detail) => (float) $detail->original_price * (int) $detail->quantity
            );

            return response()->json([
                'data' => [
                    'id' => $transaction->id,
                    'transaction_code' => $transaction->transaction_code,
                    'transaction_date' => $transaction->transaction_date?->format('d M Y H:i') ?? '-',
                    'cashier_name' => $transaction->user?->username ?? '-',
                    'total_items' => (int) $transaction->details->sum('quantity'),
                    'promo_item_count' => (int) $transaction->details->where('promo_discount', '>', 0)->sum('quantity'),
                    'product_promo_savings' => $productPromoSavings,
                    'normal_subtotal' => $normalSubtotal,
                    'promo_names' => $transaction->details
                        ->where('promo_discount', '>', 0)
                        ->pluck('promo_name')
                        ->filter()
                        ->unique()
                        ->values(),
                    'total_amount' => (float) $transaction->total_amount,
                    'paid_amount' => (float) $transaction->paid_amount,
                    'change_amount' => (float) $transaction->change_amount,
                    'items' => $items,
                    'discount_code' => $transaction->discount_code,
                    'subtotal_amount' => (float) $transaction->subtotal_amount,
                    'discount_amount' => (float) $transaction->discount_amount,
                    'receipt_url' => route('transactions.receipt', $transaction->id),
                ],
            ]);
        }

        return view('transactions.show', compact('transaction'));
    }

    public function export(Request $request)
    {
        $request->merge([
            'date_from' => $request->input('date_from', $request->input('start_date')),
            'date_to' => $request->input('date_to', $request->input('end_date')),
            'custom_search' => $request->input('custom_search', $request->input('transaction_code')),
        ]);

        $validated = $request->validate([
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
            'custom_search' => 'nullable|string|max:100',
        ], [
            'date_from.date' => 'Format tanggal awal tidak valid.',
            'date_to.date' => 'Format tanggal akhir tidak valid.',
            'date_to.after_or_equal' => 'Tanggal akhir tidak boleh lebih kecil dari tanggal awal.',
        ]);

        $dateFrom = $validated['date_from'] ?? null;
        $dateTo = $validated['date_to'] ?? null;
        $customSearch = $validated['custom_search'] ?? null;

        $transactions = Transaction::with('user')
            ->withSum('details as total_items', 'quantity')
            ->when($dateFrom, fn($q) => $q->where('transactions.transaction_date', '>=', Carbon::parse($dateFrom)->startOfDay()))
            ->when($dateTo, fn($q) => $q->where('transactions.transaction_date', '<=', Carbon::parse($dateTo)->endOfDay()))
            ->when(!empty($customSearch), function ($q) use ($customSearch) {
                $q->where(function ($sub) use ($customSearch) {
                    $sub->where('transactions.transaction_code', 'like', "%{$customSearch}%")
                        ->orWhereHas('user', fn($u) => $u->where('username', 'like', "%{$customSearch}%"));
                });
            })
            ->orderByDesc('transactions.transaction_date')
            ->orderByDesc('transactions.id')
            ->get();

        $fileName = 'Riwayat_Transaksi_' . now('Asia/Jakarta')->format('Ymd') . '.xlsx';

        return Excel::download(
            new TransactionsExport($transactions, $dateFrom, $dateTo),
            $fileName,
            ExcelWriter::XLSX
        );
    }

    // Menampilkan halaman struk belanja ukuran 57mm siap cetak
    public function receipt(Request $request, Transaction $transaction)
    {
        $user = $request->user();

        if ($user && $user->isCashier() && (int) $transaction->user_id !== (int) $user->id) {
            abort(403, 'Anda tidak memiliki akses ke struk transaksi ini.');
        }

        $transaction->load(['user', 'details.product']);

        return view('transactions.receipt', compact('transaction'));
    }
}
