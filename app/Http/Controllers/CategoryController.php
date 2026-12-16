<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class CategoryController extends Controller
{
    // 1. Menampilkan daftar kategori
    public function index(Request $request)
    {
        // Jika request datang dari AJAX DataTables, kembalikan data JSON
        if ($request->ajax()) {
            $categories = Category::withCount('products')->latest();

            return DataTables::of($categories)
                ->addIndexColumn() // Membuat kolom nomor urut otomatis (DT_RowIndex)
                ->addColumn('products_count', function ($row) {
                    return '<span class="badge bg-info text-dark">' . $row->products_count . ' Produk</span>';
                })
                ->addColumn('action', function ($row) {
                    $editUrl = route('categories.edit', $row->id);
                    $deleteUrl = route('categories.destroy', $row->id);
                    $csrf = csrf_field();
                    $method = method_field('DELETE');

                    return '
                        <a href="' . $editUrl . '" class="btn btn-sm btn-warning">Edit</a>
                        <form action="' . $deleteUrl . '" method="POST" class="d-inline" onsubmit="return confirm(\'Yakin ingin menghapus kategori ini?\')">
                            ' . $csrf . '
                            ' . $method . '
                            <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                        </form>
                    ';
                })
                ->rawColumns(['products_count', 'action']) // Izinkan tag HTML dirender di kolom ini
                ->make(true);
        }

        // Jika dibuka biasa lewat browser, tampilkan kerangka halaman HTML
        return view('categories.index');
    }

    // 2. Menampilkan form tambah kategori
    public function create()
    {
        return view('categories.create');
    }

    // 3. Menyimpan kategori baru ke database
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:categories,name',
        ], [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.unique'   => 'Nama kategori sudah ada, gunakan nama lain.',
        ]);

        Category::create($validated);

        return redirect()->route('categories.index')
            ->with('success', 'Kategori berhasil ditambahkan!');
    }

    // 4. Menampilkan form edit kategori
    public function edit(Category $category)
    {
        return view('categories.edit', compact('category'));
    }

    // 5. Memperbarui data kategori di database
    public function update(Request $request, Category $category)
    {
        $validated = $request->validate([
            // Abaikan pengecekan unique untuk ID kategori yang sedang diedit
            'name' => 'required|string|max:255|unique:categories,name,' . $category->id,
        ], [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.unique'   => 'Nama kategori sudah digunakan kategori lain.',
        ]);

        $category->update($validated);

        return redirect()->route('categories.index')
            ->with('success', 'Kategori berhasil diperbarui!');
    }

    // 6. Menghapus kategori
    public function destroy(Category $category)
    {
        // Cegah penghapusan jika kategori masih punya produk agar relasi tidak error
        if ($category->products()->exists()) {
            return redirect()->route('categories.index')
                ->with('error', 'Kategori tidak bisa dihapus karena masih memiliki produk!');
        }

        $category->delete();

        return redirect()->route('categories.index')
            ->with('success', 'Kategori berhasil dihapus!');
    }
}