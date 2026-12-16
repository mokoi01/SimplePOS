<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class ProductController extends Controller
{
    // 1. Menampilkan daftar produk (HTML & JSON DataTables)
    public function index(Request $request)
    {
        if ($request->ajax()) {
            // Eager loading 'category' agar query ringan & kolom kategori bisa dicari di DataTables
            $products = Product::with('category')->select('products.*')->latest();

            return DataTables::of($products)
                ->addIndexColumn()
                ->editColumn('price', function ($row) {
                    return 'Rp ' . number_format($row->price, 0, ',', '.');
                })
                ->editColumn('stock', function ($row) {
                    // Tandai merah jika stok habis atau menipis (<= 5)
                    if ($row->stock <= 5) {
                        return '<span class="badge bg-danger">' . $row->stock . '</span>';
                    }
                    return '<span class="badge bg-success">' . $row->stock . '</span>';
                })
                ->addColumn('action', function ($row) {
                    $editUrl = route('products.edit', $row->id);
                    $deleteUrl = route('products.destroy', $row->id);
                    $csrf = csrf_field();
                    $method = method_field('DELETE');

                    return '
                        <a href="' . $editUrl . '" class="btn btn-sm btn-warning">Edit</a>
                        <form action="' . $deleteUrl . '" method="POST" class="d-inline" onsubmit="return confirm(\'Yakin ingin menghapus produk ini?\')">
                            ' . $csrf . '
                            ' . $method . '
                            <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                        </form>
                    ';
                })
                ->rawColumns(['stock', 'action'])
                ->make(true);
        }

        return view('products.index');
    }

    // 2. Menampilkan form tambah produk beserta pilihan kategori
    public function create()
    {
        $categories = Category::orderBy('name')->get();
        return view('products.create', compact('categories'));
    }

    // 3. Menyimpan produk baru
    public function store(Request $request)
    {
        $validated = $request->validate([
            'product_code' => 'required|string|max:50|unique:products,product_code',
            'category_id'  => 'required|exists:categories,id',
            'product_name' => 'required|string|max:255',
            'price'        => 'required|numeric|min:0',
            'stock'        => 'required|integer|min:0',
            'description'  => 'nullable|string',
        ], [
            'product_code.required' => 'Kode produk wajib diisi.',
            'product_code.unique'   => 'Kode produk sudah digunakan, pakai kode lain.',
            'category_id.required'  => 'Kategori wajib dipilih.',
            'product_name.required' => 'Nama produk wajib diisi.',
            'price.required'        => 'Harga produk wajib diisi.',
            'price.min'             => 'Harga tidak boleh negatif.',
            'stock.required'        => 'Stok produk wajib diisi.',
            'stock.min'             => 'Stok tidak boleh negatif.',
        ]);

        Product::create($validated);

        return redirect()->route('products.index')
            ->with('success', 'Produk berhasil ditambahkan!');
    }

    // 4. Menampilkan form edit produk
    public function edit(Product $product)
    {
        $categories = Category::orderBy('name')->get();
        return view('products.edit', compact('product', 'categories'));
    }

    // 5. Memperbarui data produk
    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'product_code' => 'required|string|max:50|unique:products,product_code,' . $product->id,
            'category_id'  => 'required|exists:categories,id',
            'product_name' => 'required|string|max:255',
            'price'        => 'required|numeric|min:0',
            'stock'        => 'required|integer|min:0',
            'description'  => 'nullable|string',
        ], [
            'product_code.required' => 'Kode produk wajib diisi.',
            'product_code.unique'   => 'Kode produk sudah digunakan produk lain.',
            'category_id.required'  => 'Kategori wajib dipilih.',
            'product_name.required' => 'Nama produk wajib diisi.',
            'price.required'        => 'Harga produk wajib diisi.',
            'price.min'             => 'Harga tidak boleh negatif.',
            'stock.required'        => 'Stok produk wajib diisi.',
            'stock.min'             => 'Stok tidak boleh negatif.',
        ]);

        $product->update($validated);

        return redirect()->route('products.index')
            ->with('success', 'Produk berhasil diperbarui!');
    }

    // 6. Menghapus produk
    public function destroy(Product $product)
    {
        // Proteksi sesuai aturan modul: produk yang sudah masuk transaksi tidak boleh dihapus
        // (Otomatis aktif setelah relasi transactionDetails dibuat di Day 6)
        if (method_exists($product, 'transactionDetails') && $product->transactionDetails()->exists()) {
            return redirect()->route('products.index')
                ->with('error', 'Produk tidak bisa dihapus karena sudah tercatat dalam transaksi!');
        }

        $product->delete();

        return redirect()->route('products.index')
            ->with('success', 'Produk berhasil dihapus!');
    }
}