<?php

namespace App\Http\Controllers;

use App\Models\Discount;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class DiscountController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $discounts = Discount::withCount('transactions')->select('discounts.*');

            if ($request->filled('type')) {
                $discounts->where('type', $request->string('type'));
            }

            if ($request->filled('status')) {
                $discounts->where('status', $request->string('status'));
            }

            if (!$request->has('order')) {
                $discounts->latest();
            }

            return DataTables::of($discounts)
                ->editColumn('value', function (Discount $row) {
                    if ($row->type === 'percentage') {
                        $formatted = rtrim(rtrim(number_format($row->value, 2, ',', '.'), '0'), ',');
                        return $formatted . '%';
                    }

                    return 'Rp ' . number_format($row->value, 0, ',', '.');
                })
                ->addColumn('raw_value', fn (Discount $row) => $row->value)
                ->orderColumn('value', 'discounts.value $1')
                ->addColumn('action', fn (Discount $row) => '')
                ->rawColumns(['action'])
                ->make(true);
        }

        return view('discounts.index');
    }

    public function create()
    {
        return view('discounts.create');
    }

    public function store(Request $request)
    {
        $request->merge([
            'code' => strtoupper(trim((string) $request->code)),
        ]);

        $validated = $request->validate($this->validationRules(), $this->validationMessages());
        $discount = Discount::create($validated);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'message' => 'Diskon berhasil ditambahkan!',
                'data'    => $discount,
            ], 201);
        }

        return redirect()->route('discounts.index')
            ->with('success', 'Diskon berhasil ditambahkan!');
    }

    public function edit(Discount $discount)
    {
        return view('discounts.edit', compact('discount'));
    }

    public function update(Request $request, Discount $discount)
    {
        $request->merge([
            'code' => strtoupper(trim((string) $request->code)),
        ]);

        $validated = $request->validate(
            $this->validationRules($discount->id),
            $this->validationMessages()
        );

        $discount->update($validated);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'message' => 'Diskon berhasil diperbarui!',
                'data'    => $discount->fresh(),
            ]);
        }

        return redirect()->route('discounts.index')
            ->with('success', 'Diskon berhasil diperbarui!');
    }

    public function destroy(Request $request, Discount $discount)
    {
        if ($discount->transactions()->exists()) {
            $message = 'Diskon tidak bisa dihapus karena sudah digunakan dalam transaksi! Ubah statusnya menjadi Nonaktif.';

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['message' => $message], 422);
            }

            return redirect()->route('discounts.index')->with('error', $message);
        }

        $discount->delete();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['message' => 'Diskon berhasil dihapus!']);
        }

        return redirect()->route('discounts.index')
            ->with('success', 'Diskon berhasil dihapus!');
    }

    private function validationRules(?int $ignoreId = null): array
    {
        $uniqueCode = 'unique:discounts,code';
        if ($ignoreId !== null) {
            $uniqueCode .= ',' . $ignoreId;
        }

        return [
            'name'   => 'required|string|max:255',
            'code'   => ['required', 'string', 'max:50', 'alpha_dash', $uniqueCode],
            'type'   => 'required|in:percentage,fixed',
            'value'  => request('type') === 'percentage'
                ? 'required|numeric|gt:0|max:100'
                : 'required|numeric|gt:0',
            'quota'  => 'required|integer|min:0',
            'status' => 'required|in:active,inactive',
        ];
    }

    private function validationMessages(): array
    {
        return [
            'name.required'   => 'Nama diskon wajib diisi.',
            'code.required'   => 'Kode diskon wajib diisi.',
            'code.alpha_dash' => 'Kode diskon hanya boleh berisi huruf, angka, tanda hubung (-), atau garis bawah (_).',
            'code.unique'     => 'Kode diskon sudah digunakan.',
            'type.required'   => 'Tipe diskon wajib dipilih.',
            'type.in'         => 'Tipe diskon harus percentage atau fixed.',
            'value.required'  => 'Jumlah diskon wajib diisi.',
            'value.numeric'   => 'Jumlah diskon harus berupa angka.',
            'value.gt'        => 'Jumlah diskon harus lebih besar dari 0.',
            'value.max'       => 'Persentase diskon maksimal 100%.',
            'quota.required'  => 'Kuota wajib diisi.',
            'quota.integer'   => 'Kuota harus berupa bilangan bulat.',
            'quota.min'       => 'Kuota tidak boleh negatif.',
            'status.required' => 'Status diskon wajib dipilih.',
            'status.in'       => 'Status harus active atau inactive.',
        ];
    }
}