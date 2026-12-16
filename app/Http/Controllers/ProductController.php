<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Yajra\DataTables\Facades\DataTables;

class ProductController extends Controller
{
    // 1. Daftar produk (HTML & JSON DataTables)
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $products = Product::with('category')
                ->select('products.*')
                ->when($request->filled('category_id'), fn ($q) => $q->where('products.category_id', $request->category_id))
                ->when(! $request->has('order'), fn ($q) => $q->latest('products.id'));

            return DataTables::of($products)
                ->addIndexColumn()
                ->addColumn('image_url', fn ($row) => $row->image ? asset('storage/' . $row->image) : null)
                ->make(true);
        }

        return view('products.index', [
            'categories' => Category::orderBy('name')->get(),
            'nextCode'   => Product::generateCode(), // pratinjau kode di form tambah
        ]);
    }

    // 2. Menyimpan produk baru
    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_id'  => 'required|exists:categories,id',
            'product_name' => 'required|string|max:255',
            'price'        => 'required|numeric|min:0',
            'stock'        => 'required|integer|min:0',
            'description'  => 'nullable|string',
            'image'        => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ], [
            'category_id.required'  => 'Kategori wajib dipilih.',
            'product_name.required' => 'Nama produk wajib diisi.',
            'price.required'        => 'Harga produk wajib diisi.',
            'price.min'             => 'Harga tidak boleh negatif.',
            'stock.required'        => 'Stok produk wajib diisi.',
            'stock.min'             => 'Stok tidak boleh negatif.',
            'image.image'           => 'File harus berupa gambar.',
            'image.mimes'           => 'Format gambar harus jpeg, png, jpg, atau webp.',
            'image.max'             => 'Ukuran gambar maksimal 2MB.',
        ]);

        // Kode selalu dibuat di server saat menyimpan agar tidak bentrok
        $validated['product_code'] = Product::generateCode();

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('products', 'public');
        }

        Product::create($validated);

        return redirect()->route('products.index')
            ->with('success', 'Produk berhasil ditambahkan dengan kode ' . $validated['product_code'] . '!');
    }

    // 3. Memperbarui produk (kode produk tidak bisa diubah)
    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'category_id'  => 'required|exists:categories,id',
            'product_name' => 'required|string|max:255',
            'price'        => 'required|numeric|min:0',
            'stock'        => 'required|integer|min:0',
            'description'  => 'nullable|string',
            'image'        => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ], [
            'category_id.required'  => 'Kategori wajib dipilih.',
            'product_name.required' => 'Nama produk wajib diisi.',
            'price.required'        => 'Harga produk wajib diisi.',
            'price.min'             => 'Harga tidak boleh negatif.',
            'stock.required'        => 'Stok produk wajib diisi.',
            'stock.min'             => 'Stok tidak boleh negatif.',
            'image.image'           => 'File harus berupa gambar.',
            'image.mimes'           => 'Format gambar harus jpeg, png, jpg, atau webp.',
            'image.max'             => 'Ukuran gambar maksimal 2MB.',
        ]);

        if ($request->hasFile('image')) {
            // Hapus file gambar lama supaya storage tidak menumpuk
            if ($product->image && Storage::disk('public')->exists($product->image)) {
                Storage::disk('public')->delete($product->image);
            }
            $validated['image'] = $request->file('image')->store('products', 'public');
        }

        $product->update($validated);

        return redirect()->route('products.index')
            ->with('success', 'Produk berhasil diperbarui!');
    }

    // 4. Menghapus produk beserta file gambarnya
    public function destroy(Product $product)
    {
        if (method_exists($product, 'transactionDetails') && $product->transactionDetails()->exists()) {
            return redirect()->route('products.index')
                ->with('error', 'Produk tidak bisa dihapus karena sudah tercatat dalam transaksi!');
        }

        if ($product->image && Storage::disk('public')->exists($product->image)) {
            Storage::disk('public')->delete($product->image);
        }

        $product->delete();

        return redirect()->route('products.index')
            ->with('success', 'Produk berhasil dihapus!');
    }
}