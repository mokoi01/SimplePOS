<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Yajra\DataTables\Facades\DataTables;

class ProductController extends Controller
{
    // 1. Daftar produk (HTML & JSON DataTables)
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $products = Product::with('category')
                ->select('products.*')
                ->when($request->filled('category_id'), fn($q) => $q->where('products.category_id', $request->category_id))
                ->when(!$request->has('order'), fn($q) => $q->latest('products.id'));

            return DataTables::of($products)
                ->addIndexColumn()
                ->addColumn('image_url', fn($row) => $row->image ? asset('storage/' . ltrim($row->image, '/')) : null)
                ->addColumn('promo_status', fn($row) => $row->promo_status)
                ->addColumn('is_promo_active', fn($row) => $row->isPromoActive())
                ->addColumn('promo_label', fn($row) => $row->promo_label)
                ->addColumn('promo_name', fn($row) => $row->promo_name)
                ->addColumn('final_price', fn($row) => (float) $row->final_price)
                ->addColumn('promo_start_input', fn($row) => $row->promo_start?->format('Y-m-d'))
                ->addColumn('promo_end_input', fn($row) => $row->promo_end?->format('Y-m-d'))
                ->escapeColumns([])
                ->make(true);
        }

        return view('products.index', [
            'categories' => Category::orderBy('name')->get(),
            'nextCode' => Product::generateCode(), // pratinjau kode di form tambah
        ]);
    }

    // 2. Menyimpan produk baru
    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'product_name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'description' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ], [
            'category_id.required' => 'Kategori wajib dipilih.',
            'product_name.required' => 'Nama produk wajib diisi.',
            'price.required' => 'Harga produk wajib diisi.',
            'price.min' => 'Harga tidak boleh negatif.',
            'stock.required' => 'Stok produk wajib diisi.',
            'stock.min' => 'Stok tidak boleh negatif.',
            'image.image' => 'File harus berupa gambar.',
            'image.mimes' => 'Format gambar harus jpeg, png, jpg, atau webp.',
            'image.max' => 'Ukuran gambar maksimal 2MB.',
        ]);

        // Kode selalu dibuat di server saat menyimpan agar tidak bentrok
        $validated['product_code'] = Product::generateCode();

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('products', 'public');
        }

        $promoData = $this->extractPromoData($request, (float) $validated['price']);
        $data = array_merge($validated, $promoData);

        Product::create($data);

        return redirect()->route('products.index')
            ->with('success', 'Produk berhasil ditambahkan dengan kode ' . $validated['product_code'] . '!');
    }

    // 3. Memperbarui produk (kode produk tidak bisa diubah)
    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'product_name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'description' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ], [
            'category_id.required' => 'Kategori wajib dipilih.',
            'product_name.required' => 'Nama produk wajib diisi.',
            'price.required' => 'Harga produk wajib diisi.',
            'price.min' => 'Harga tidak boleh negatif.',
            'stock.required' => 'Stok produk wajib diisi.',
            'stock.min' => 'Stok tidak boleh negatif.',
            'image.image' => 'File harus berupa gambar.',
            'image.mimes' => 'Format gambar harus jpeg, png, jpg, atau webp.',
            'image.max' => 'Ukuran gambar maksimal 2MB.',
        ]);

        if ($request->hasFile('image')) {
            // Hapus file gambar lama supaya storage tidak menumpuk
            if ($product->image && Storage::disk('public')->exists($product->image)) {
                Storage::disk('public')->delete($product->image);
            }
            $validated['image'] = $request->file('image')->store('products', 'public');
        }


        $promoData = $this->extractPromoData($request, (float) $validated['price']);
        $data = array_merge($validated, $promoData);

        $product->update($data);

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

    private function extractPromoData(Request $request, float $price): array
    {
        $hasToggle = $request->has('is_promo');
        $isPromo = $request->boolean('is_promo');

        // Jika checkbox/toggle dikirim nonaktif, hapus data promo
        if ($hasToggle && !$isPromo) {
            return $this->emptyPromoData();
        }

        // Jika tanpa toggle dan keempat field kosong, produk tidak memakai promo
        $anyFilled = $request->filled('promo_type')
            || $request->filled('promo_value')
            || $request->filled('promo_start')
            || $request->filled('promo_end');

        if (!$hasToggle && !$anyFilled) {
            return $this->emptyPromoData();
        }

        $promoValidated = $request->validate([
            'promo_name' => 'required|string|max:100',
            'promo_type' => 'required|in:percentage,fixed',
            'promo_value' => $request->promo_type === 'percentage'
                ? 'required|numeric|gt:0|max:100'
                : 'required|numeric|gt:0',
            'promo_start' => 'required|date',
            'promo_end' => 'required|date|after_or_equal:promo_start',
        ], [
            'promo_type.required' => 'Tipe promo wajib dipilih.',
            'promo_type.in' => 'Tipe promo harus percentage atau fixed.',
            'promo_value.required' => 'Jumlah potongan promo wajib diisi.',
            'promo_value.numeric' => 'Jumlah potongan promo harus berupa angka.',
            'promo_value.gt' => 'Jumlah potongan promo harus lebih besar dari 0.',
            'promo_value.max' => 'Persentase promo maksimal 100%.',
            'promo_start.required' => 'Tanggal mulai promo wajib diisi.',
            'promo_start.date' => 'Format tanggal mulai promo tidak valid.',
            'promo_end.required' => 'Tanggal berakhir promo wajib diisi.',
            'promo_end.date' => 'Format tanggal berakhir promo tidak valid.',
            'promo_end.after_or_equal' => 'Tanggal berakhir promo tidak boleh sebelum tanggal mulai.',
        ]);

        $promoValue = (float) $promoValidated['promo_value'];

        // Jika tipe fixed, cegah potongan sama dengan atau melebihi harga utama
        // (Ubah >= menjadi > jika promo gratis Rp 0 diperbolehkan)
        if ($promoValidated['promo_type'] === 'fixed' && $promoValue >= $price) {
            throw ValidationException::withMessages([
                'promo_value' => 'Potongan harga promo harus lebih kecil dari harga utama produk.',
            ]);
        }

        $rawStart = (string) $promoValidated['promo_start'];
        $rawEnd = (string) $promoValidated['promo_end'];

        // Jika hanya tanggal (tanpa jam), otomatis jadikan 00:00:00 s.d. 23:59:59
        $start = preg_match('/\d{2}:\d{2}/', $rawStart)
            ? Carbon::parse($rawStart)
            : Carbon::parse($rawStart)->startOfDay();

        $end = preg_match('/\d{2}:\d{2}/', $rawEnd)
            ? Carbon::parse($rawEnd)
            : Carbon::parse($rawEnd)->endOfDay();

        if ($end->lt($start)) {
            throw ValidationException::withMessages([
                'promo_end' => 'Waktu berakhir promo tidak boleh lebih awal dari waktu mulai.',
            ]);
        }

        return [
            'promo_name' => trim($promoValidated['promo_name']),
            'promo_type' => $promoValidated['promo_type'],
            'promo_value' => $promoValue,
            'promo_start' => $start->format('Y-m-d H:i:s'),
            'promo_end' => $end->format('Y-m-d H:i:s'),
        ];
    }

    private function emptyPromoData(): array
    {
        return [
            'promo_name' => null,
            'promo_type' => null,
            'promo_value' => null,
            'promo_start' => null,
            'promo_end' => null,
        ];
    }
}
