<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage; // <-- Wajib ditambahkan
use Yajra\DataTables\Facades\DataTables;

class ProductController extends Controller
{
    // 1. Tampilkan thumbnail gambar di Yajra DataTables
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $products = Product::with('category')->select('products.*')->latest();

            return DataTables::of($products)
                ->addIndexColumn()
                ->addColumn('image', function ($row) {
                    if ($row->image) {
                        $url = asset('storage/' . $row->image);
                        return '<img src="' . $url . '" alt="' . e($row->product_name) . '" width="50" height="50" class="rounded object-fit-cover">';
                    }
                    return '<span class="badge bg-secondary">No Image</span>';
                })
                ->editColumn('price', function ($row) {
                    return 'Rp ' . number_format($row->price, 0, ',', '.');
                })
                ->editColumn('stock', function ($row) {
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
                ->rawColumns(['image', 'stock', 'action']) // <-- Tambahkan 'image'
                ->make(true);
        }

        return view('products.index');
    }

    public function create()
    {
        $categories = Category::orderBy('name')->get();
        return view('products.create', compact('categories'));
    }

    // 2. Validasi dan simpan file gambar saat tambah produk
    public function store(Request $request)
    {
        $validated = $request->validate([
            'product_code' => 'required|string|max:50|unique:products,product_code',
            'category_id'  => 'required|exists:categories,id',
            'product_name' => 'required|string|max:255',
            'price'        => 'required|numeric|min:0',
            'stock'        => 'required|integer|min:0',
            'description'  => 'nullable|string',
            'image'        => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048', // Maksimal 2MB
        ], [
            'product_code.required' => 'Kode produk wajib diisi.',
            'product_code.unique'   => 'Kode produk sudah digunakan, pakai kode lain.',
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

        // Simpan file ke storage/app/public/products jika ada yang di-upload
        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('products', 'public');
        }

        Product::create($validated);

        return redirect()->route('products.index')
            ->with('success', 'Produk berhasil ditambahkan!');
    }

    public function edit(Product $product)
    {
        $categories = Category::orderBy('name')->get();
        return view('products.edit', compact('product', 'categories'));
    }

    // 3. Ganti gambar lama dengan yang baru saat update produk
    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'product_code' => 'required|string|max:50|unique:products,product_code,' . $product->id,
            'category_id'  => 'required|exists:categories,id',
            'product_name' => 'required|string|max:255',
            'price'        => 'required|numeric|min:0',
            'stock'        => 'required|integer|min:0',
            'description'  => 'nullable|string',
            'image'        => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ], [
            'product_code.required' => 'Kode produk wajib diisi.',
            'product_code.unique'   => 'Kode produk sudah digunakan produk lain.',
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
            // Hapus file gambar lama dari folder storage supaya tidak menumpuk
            if ($product->image && Storage::disk('public')->exists($product->image)) {
                Storage::disk('public')->delete($product->image);
            }
            $validated['image'] = $request->file('image')->store('products', 'public');
        }

        $product->update($validated);

        return redirect()->route('products.index')
            ->with('success', 'Produk berhasil diperbarui!');
    }

    // 4. Hapus file gambar saat produk dihapus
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