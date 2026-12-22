<?php

namespace App\Http\Controllers;

use App\Models\Discount;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class DiscountController extends Controller
{
    // 1. Halaman daftar diskon & endpoint AJAX Yajra DataTables
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $discounts = Discount::withCount('transactions')->select('discounts.*');

            if (!$request->has('order')) {
                $discounts->latest();
            }

            return DataTables::of($discounts)
                ->addIndexColumn()
                ->editColumn('type', function ($row) {
                    return $row->type === 'percentage'
                        ? '<span class="badge bg-primary">Persentase</span>'
                        : '<span class="badge bg-info text-dark">Harga</span>';
                })
                ->editColumn('value', function ($row) {
                    if ($row->type === 'percentage') {
                        $formatted = rtrim(rtrim(number_format($row->value, 2, ',', '.'), '0'), ',');
                        return $formatted . '%';
                    }

                    return 'Rp ' . number_format($row->value, 0, ',', '.');
                })
                ->editColumn('quota', function ($row) {
                    if ($row->quota <= 0) {
                        return '<span class="badge bg-danger">Habis (0)</span>';
                    }

                    return '<span class="badge bg-success">' . $row->quota . '</span>';
                })
                ->editColumn('status', function ($row) {
                    return $row->status === 'active'
                        ? '<span class="badge bg-success">Aktif</span>'
                        : '<span class="badge bg-secondary">Nonaktif</span>';
                })
                ->addColumn('action', function ($row) {
                    $editUrl   = route('discounts.edit', $row->id);
                    $deleteUrl = route('discounts.destroy', $row->id);
                    $csrf      = csrf_field();
                    $method    = method_field('DELETE');

                    return '
                        <a href="' . $editUrl . '" class="btn btn-sm btn-warning">Edit</a>
                        <form action="' . $deleteUrl . '" method="POST" class="d-inline" onsubmit="return confirm(\'Yakin ingin menghapus diskon ini?\')">
                            ' . $csrf . '
                            ' . $method . '
                            <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                        </form>
                    ';
                })
                ->rawColumns(['type', 'quota', 'status', 'action'])
                ->make(true);
        }

        return view('discounts.index');
    }

    // 2. Menampilkan form tambah diskon
    public function create()
    {
        return view('discounts.create');
    }

    // 3. Menyimpan diskon baru
    public function store(Request $request)
    {
        $request->merge([
            'code' => strtoupper(trim((string) $request->code)),
        ]);

        $validated = $request->validate([
            'name'   => 'required|string|max:255',
            'code'   => 'required|string|max:50|alpha_dash|unique:discounts,code',
            'type'   => 'required|in:percentage,fixed',
            'value'  => $request->type === 'percentage'
                ? 'required|numeric|gt:0|max:100'
                : 'required|numeric|gt:0',
            'quota'  => 'required|integer|min:0',
            'status' => 'required|in:active,inactive',
        ], $this->validationMessages());

        Discount::create($validated);

        return redirect()->route('discounts.index')
            ->with('success', 'Diskon berhasil ditambahkan!');
    }

    // 4. Menampilkan form edit diskon
    public function edit(Discount $discount)
    {
        return view('discounts.edit', compact('discount'));
    }

    // 5. Memperbarui data diskon
    public function update(Request $request, Discount $discount)
    {
        $request->merge([
            'code' => strtoupper(trim((string) $request->code)),
        ]);

        $validated = $request->validate([
            'name'   => 'required|string|max:255',
            'code'   => 'required|string|max:50|alpha_dash|unique:discounts,code,' . $discount->id,
            'type'   => 'required|in:percentage,fixed',
            'value'  => $request->type === 'percentage'
                ? 'required|numeric|gt:0|max:100'
                : 'required|numeric|gt:0',
            'quota'  => 'required|integer|min:0',
            'status' => 'required|in:active,inactive',
        ], $this->validationMessages());

        $discount->update($validated);

        return redirect()->route('discounts.index')
            ->with('success', 'Diskon berhasil diperbarui!');
    }

    // 6. Menghapus diskon
    public function destroy(Discount $discount)
    {
        if ($discount->transactions()->exists()) {
            return redirect()->route('discounts.index')
                ->with('error', 'Diskon tidak bisa dihapus karena sudah digunakan dalam transaksi! Ubah statusnya menjadi Nonaktif.');
        }

        $discount->delete();

        return redirect()->route('discounts.index')
            ->with('success', 'Diskon berhasil dihapus!');
    }

    // Kumpulan pesan validasi reusable untuk store() dan update()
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