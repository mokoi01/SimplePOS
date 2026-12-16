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
        $products = Product::with('category')
            ->select('products.*')
            ->when($request->filled('category_id'), fn ($q) => $q->where('products.category_id', $request->category_id))
            ->when(! $request->has('order'), fn ($q) => $q->latest('products.id'));

        return DataTables::of($products)
            ->addIndexColumn()
            ->make(true);
    }

    return view('products.index', [
        'categories' => Category::orderBy('name')->get(),
    ]);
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