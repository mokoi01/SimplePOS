<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\Facades\DataTables;

class TransactionController extends Controller
{
    // 1. Halaman daftar riwayat transaksi (HTML & AJAX Yajra DataTables)
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $validator = Validator::make($request->all(), [
                'start_date' => 'nullable|date',
                'end_date'   => 'nullable|date|after_or_equal:start_date',
            ], [
                'start_date.date'         => 'Format tanggal awal tidak valid.',
                'end_date.date'           => 'Format tanggal akhir tidak valid.',
                'end_date.after_or_equal' => 'Tanggal akhir tidak boleh lebih kecil dari tanggal awal.',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => $validator->errors()->first(),
                    'errors'  => $validator->errors(),
                ], 422);
            }

            $query = Transaction::with('user')->select('transactions.*');

            // Filter tanggal awal & akhir (pakai startOfDay/endOfDay agar jam pada end_date ikut terhitung)
            if ($request->filled('start_date')) {
                $query->where('transaction_date', '>=', Carbon::parse($request->start_date)->startOfDay());
            }

            if ($request->filled('end_date')) {
                $query->where('transaction_date', '<=', Carbon::parse($request->end_date)->endOfDay());
            }

            // Filter kode transaksi khusus jika frontend memakai input search sendiri (di luar search bawaan DataTables)
            if ($request->filled('transaction_code')) {
                $query->where('transaction_code', 'like', '%' . $request->transaction_code . '%');
            }

            // Default urut terbaru hanya jika user belum mengklik sorting header tabel DataTables
            if (!$request->has('order')) {
                $query->latest('transaction_date');
            }

            return DataTables::of($query)
                ->addIndexColumn()
                ->editColumn('transaction_date', function ($row) {
                    return $row->transaction_date->format('d/m/Y H:i');
                })
                ->addColumn('cashier', function ($row) {
                    return $row->user?->name ?? '-';
                })
                ->editColumn('total_amount', function ($row) {
                    return 'Rp ' . number_format($row->total_amount, 0, ',', '.');
                })
                ->editColumn('paid_amount', function ($row) {
                    return 'Rp ' . number_format($row->paid_amount, 0, ',', '.');
                })
                ->editColumn('change_amount', function ($row) {
                    return 'Rp ' . number_format($row->change_amount, 0, ',', '.');
                })
                ->addColumn('action', function ($row) {
                    $detailUrl = route('transactions.show', $row->id);
                    return '<a href="' . $detailUrl . '" class="btn btn-sm btn-info text-white btn-detail" data-id="' . $row->id . '" data-url="' . $detailUrl . '">Detail</a>';
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        return view('transactions.index');
    }

    // 2. Detail satu transaksi (mendukung JSON untuk modal maupun View untuk halaman terpisah)
    public function show(Request $request, Transaction $transaction)
    {
        $transaction->load(['user', 'details.product']);

        if ($request->ajax() || $request->expectsJson()) {
            $items = $transaction->details->map(function ($detail) {
                return [
                    'product_id'   => $detail->product_id,
                    'product_code' => $detail->product?->product_code ?? '-',
                    'product_name' => $detail->product?->product_name ?? 'Produk tidak tersedia',
                    'quantity'     => (int) $detail->quantity,
                    'price'        => (float) $detail->price,
                    'subtotal'     => (float) $detail->subtotal,
                ];
            });

            return response()->json([
                'data' => [
                    'id'               => $transaction->id,
                    'transaction_code' => $transaction->transaction_code,
                    'transaction_date' => $transaction->transaction_date->format('d/m/Y H:i'),
                    'cashier'          => $transaction->user?->name ?? '-',
                    'total_amount'     => (float) $transaction->total_amount,
                    'paid_amount'      => (float) $transaction->paid_amount,
                    'change_amount'    => (float) $transaction->change_amount,
                    'items'            => $items,
                ],
            ]);
        }

        return view('transactions.show', compact('transaction'));
    }

    // Export riwayat transaksi ke file CSV (native PHP, tanpa package tambahan)
    public function export(Request $request)
    {
        $validated = $request->validate([
            'start_date'       => 'nullable|date',
            'end_date'         => 'nullable|date|after_or_equal:start_date',
            'transaction_code' => 'nullable|string|max:100',
        ], [
            'start_date.date'         => 'Format tanggal awal tidak valid.',
            'end_date.date'           => 'Format tanggal akhir tidak valid.',
            'end_date.after_or_equal' => 'Tanggal akhir tidak boleh lebih kecil dari tanggal awal.',
        ]);

        $query = Transaction::with('user')
            ->withSum('details as total_items', 'quantity');

        if (!empty($validated['start_date'])) {
            $query->where('transaction_date', '>=', Carbon::parse($validated['start_date'])->startOfDay());
        }

        if (!empty($validated['end_date'])) {
            $query->where('transaction_date', '<=', Carbon::parse($validated['end_date'])->endOfDay());
        }

        if (!empty($validated['transaction_code'])) {
            $query->where('transaction_code', 'like', '%' . $validated['transaction_code'] . '%');
        }

        $fileName = 'riwayat-transaksi-' . now()->format('Ymd-His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ];

        return response()->streamDownload(function () use ($query) {
            $handle = fopen('php://output', 'w');

            // Tambahkan UTF-8 BOM agar Excel membaca karakter dengan benar
            fwrite($handle, "\xEF\xBB\xBF");

            // Header kolom (pakai delimiter ';' agar langsung terpisah rapi di Excel regional Indonesia)
            fputcsv($handle, [
                'No',
                'Kode Transaksi',
                'Tanggal Transaksi',
                'Kasir',
                'Total Item',
                'Total Transaksi',
                'Nominal Bayar',
                'Kembalian',
            ], ';', '"', '');

            $rowNumber = 0;

            // Diproses per 500 baris agar tetap hemat memori
            $query->orderBy('transaction_date', 'desc')
                ->orderBy('id', 'desc')
                ->chunk(500, function ($transactions) use ($handle, &$rowNumber) {
                    foreach ($transactions as $transaction) {
                        fputcsv($handle, [
                            ++$rowNumber,
                            $transaction->transaction_code,
                            $transaction->transaction_date?->format('d/m/Y H:i') ?? '-',
                            $transaction->user?->name ?? '-',
                            (int) ($transaction->total_items ?? 0),
                            (float) $transaction->total_amount,
                            (float) $transaction->paid_amount,
                            (float) $transaction->change_amount,
                        ], ';', '"', '');
                    }
                });

            fclose($handle);
        }, $fileName, $headers);
    }
}