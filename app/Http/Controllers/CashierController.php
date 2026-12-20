<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CashierController extends Controller
{
    public function index()
    {
        $categories = Category::orderBy('name')->get();
        $products = Product::with('category')->orderBy('product_name')->get();

        return view('cashier.index', compact('categories', 'products'));
    }

    public function products(Request $request)
    {
        $query = Product::with('category')->orderBy('product_name');

        // Filter berdasarkan nama atau kode produk
        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('product_name', 'like', "%{$search}%")
                  ->orWhere('product_code', 'like', "%{$search}%");
            });
        }

        // Filter berdasarkan kategori
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        $products = $query->get()->map(function ($product) {
            return [
                'id'           => $product->id,
                'product_code' => $product->product_code,
                'product_name' => $product->product_name,
                'category_id'  => $product->category_id,
                'category'     => $product->category?->name ?? '-',
                'price'        => (float) $product->price,
                'stock'        => (int) $product->stock,
                'is_available' => $product->stock > 0,
                'image_url'    => $product->image ? asset('storage/' . $product->image) : null,
            ];
        });

        return response()->json([
            'data' => $products,
        ]);
    }

    // Membaca isi keranjang dari session
    public function getCart()
    {
        $cart = $this->syncCartWithDatabase(session('cart', []));
        session(['cart' => $cart]);

        return response()->json($this->formatCartResponse($cart));
    }

    // Helper: jaga agar data harga & stok di keranjang selalu sinkron dengan database
    private function syncCartWithDatabase(array $cart): array
    {
        if (empty($cart)) {
            return [];
        }

        $products = Product::whereIn('id', array_keys($cart))->get()->keyBy('id');

        foreach ($cart as $productId => $item) {
            if (!$products->has($productId)) {
                unset($cart[$productId]);
                continue;
            }

            $product = $products->get($productId);

            if ($product->stock <= 0) {
                unset($cart[$productId]);
                continue;
            }

            $cart[$productId]['product_name'] = $product->product_name;
            $cart[$productId]['price']        = (float) $product->price;
            $cart[$productId]['stock']        = (int) $product->stock;
            $cart[$productId]['image_url']    = $product->image ? asset('storage/' . $product->image) : null;
            $cart[$productId]['quantity']     = min($item['quantity'], $product->stock);
        }

        return $cart;
    }

    // Menambah produk ke keranjang
    public function addToCart(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity'   => 'nullable|integer|min:1',
        ], [
            'product_id.required' => 'Produk wajib dipilih.',
            'product_id.exists'   => 'Produk tidak ditemukan.',
            'quantity.min'        => 'Kuantitas minimal 1.',
        ]);

        $product  = Product::findOrFail($validated['product_id']);
        $qtyToAdd = (int) ($validated['quantity'] ?? 1);

        if ($product->stock <= 0) {
            return response()->json([
                'message' => 'Stok produk "' . $product->product_name . '" sedang habis.',
            ], 422);
        }

        $cart       = session('cart', []);
        $currentQty = $cart[$product->id]['quantity'] ?? 0;
        $newQty     = $currentQty + $qtyToAdd;

        if ($newQty > $product->stock) {
            return response()->json([
                'message' => 'Jumlah melebihi stok tersedia (' . $product->stock . ').',
            ], 422);
        }

        $cart[$product->id] = [
            'product_id'   => $product->id,
            'product_code' => $product->product_code,
            'product_name' => $product->product_name,
            'price'        => (float) $product->price,
            'stock'        => (int) $product->stock,
            'image_url'    => $product->image ? asset('storage/' . $product->image) : null,
            'quantity'     => $newQty,
        ];

        session(['cart' => $cart]);

        return response()->json([
            'message' => 'Produk berhasil ditambahkan ke keranjang.',
            ...$this->formatCartResponse($cart),
        ]);
    }

    // Menghapus satu produk dari keranjang
    public function removeFromCart($productId)
    {
        $cart = session('cart', []);

        if (!isset($cart[$productId])) {
            return response()->json([
                'message' => 'Produk tidak ada di dalam keranjang.',
            ], 404);
        }

        unset($cart[$productId]);
        session(['cart' => $cart]);

        return response()->json([
            'message' => 'Produk berhasil dihapus dari keranjang.',
            ...$this->formatCartResponse($cart),
        ]);
    }

    // Mengosongkan seluruh keranjang
    public function clearCart()
    {
        session()->forget('cart');

        return response()->json([
            'message' => 'Keranjang berhasil dikosongkan.',
            ...$this->formatCartResponse([]),
        ]);
    }

    // Mengubah kuantitas produk yang sudah ada di keranjang
    public function updateCart(Request $request, $productId)
    {
        $validated = $request->validate([
            'quantity' => 'required|integer|min:1',
        ], [
            'quantity.required' => 'Kuantitas wajib diisi.',
            'quantity.min'      => 'Kuantitas minimal 1.',
        ]);

        $cart = session('cart', []);

        if (!isset($cart[$productId])) {
            return response()->json([
                'message' => 'Produk tidak ada di dalam keranjang.',
            ], 404);
        }

        $product = Product::find($productId);

        if (!$product) {
            unset($cart[$productId]);
            session(['cart' => $cart]);

            return response()->json([
                'message' => 'Produk sudah dihapus dari sistem.',
            ], 404);
        }

        if ($validated['quantity'] > $product->stock) {
            return response()->json([
                'message' => 'Stok tidak mencukupi. Maksimal tersedia: ' . $product->stock,
            ], 422);
        }

        $cart[$productId]['price']    = (float) $product->price;
        $cart[$productId]['stock']    = (int) $product->stock;
        $cart[$productId]['quantity'] = (int) $validated['quantity'];

        session(['cart' => $cart]);

        return response()->json([
            'message' => 'Kuantitas berhasil diperbarui.',
            ...$this->formatCartResponse($cart),
        ]);
    }

    // Helper: hitung subtotal tiap item, total qty, dan total pembayaran
    private function formatCartResponse(array $cart): array
    {
        $items = array_map(function ($item) {
            $item['subtotal'] = (float) $item['price'] * (int) $item['quantity'];
            return $item;
        }, array_values($cart));

        $totalItems = array_sum(array_column($items, 'quantity'));
        $totalPrice = array_sum(array_column($items, 'subtotal'));

        return [
            'items'       => $items,
            'total_items' => (int) $totalItems,
            'total_price' => (float) $totalPrice,
        ];
    }

    // Hitung ulang total belanja, validasi uang bayar, dan hitung kembalian (belum simpan ke DB)
    public function calculatePayment(Request $request)
    {
        $cart = $this->syncCartWithDatabase(session('cart', []));
        session(['cart' => $cart]);

        if (empty($cart)) {
            return response()->json([
                'message' => 'Keranjang masih kosong. Tambahkan produk terlebih dahulu.',
            ], 422);
        }

        $validated = $request->validate([
            'paid_amount' => 'required|numeric|min:0',
        ], [
            'paid_amount.required' => 'Nominal pembayaran wajib diisi.',
            'paid_amount.numeric'  => 'Nominal pembayaran harus berupa angka.',
            'paid_amount.min'      => 'Nominal pembayaran tidak boleh negatif.',
        ]);

        $summary    = $this->formatCartResponse($cart);
        $totalPrice = (float) $summary['total_price'];
        $paidAmount = (float) $validated['paid_amount'];

        // Validasi sesuai aturan modul: uang bayar >= total transaksi
        if ($paidAmount < $totalPrice) {
            $shortage = $totalPrice - $paidAmount;

            return response()->json([
                'message'      => 'Nominal pembayaran kurang sebesar Rp ' . number_format($shortage, 0, ',', '.'),
                'total_amount' => $totalPrice,
                'paid_amount'  => $paidAmount,
                'shortage'     => $shortage,
            ], 422);
        }

        return response()->json([
            'message'          => 'Pembayaran valid dan siap diproses.',
            'transaction_code' => Transaction::generateCode(), // Sekadar preview sebelum checkout final
            'total_amount'     => $totalPrice,
            'paid_amount'      => $paidAmount,
            'change_amount'    => $paidAmount - $totalPrice,
            'total_items'      => $summary['total_items'],
            'items'            => $summary['items'],
        ]);
    }

    // Menyimpan transaksi, detail transaksi, dan mengurangi stok dalam satu DB Transaction
    public function checkout(Request $request)
    {
        $validated = $request->validate([
            'paid_amount' => 'required|numeric|min:0',
        ], [
            'paid_amount.required' => 'Nominal pembayaran wajib diisi.',
            'paid_amount.numeric'  => 'Nominal pembayaran harus berupa angka.',
            'paid_amount.min'      => 'Nominal pembayaran tidak boleh negatif.',
        ]);

        $cart = session('cart', []);

        if (empty($cart)) {
            return response()->json([
                'message' => 'Keranjang masih kosong. Tambahkan produk terlebih dahulu.',
            ], 422);
        }

        $paidAmount = (float) $validated['paid_amount'];

        DB::beginTransaction();

        try {
            // Kunci baris produk selama transaksi berlangsung agar stok aman dari bentrok
            $products = Product::whereIn('id', array_keys($cart))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $preparedItems = [];
            $totalAmount   = 0;

            foreach ($cart as $productId => $item) {
                $product = $products->get($productId);

                if (!$product) {
                    DB::rollBack();
                    return response()->json([
                        'message' => 'Produk "' . $item['product_name'] . '" sudah tidak tersedia di sistem.',
                    ], 422);
                }

                $qty = (int) $item['quantity'];

                if ($qty <= 0) {
                    DB::rollBack();
                    return response()->json([
                        'message' => 'Kuantitas produk "' . $product->product_name . '" tidak valid.',
                    ], 422);
                }

                if ($product->stock <= 0 || $qty > $product->stock) {
                    DB::rollBack();
                    return response()->json([
                        'message' => 'Stok "' . $product->product_name . '" tidak mencukupi. Tersisa: ' . $product->stock,
                    ], 422);
                }

                $price       = (float) $product->price;
                $subtotal    = $price * $qty;
                $totalAmount += $subtotal;

                $preparedItems[] = [
                    'product'      => $product,
                    'product_id'   => $product->id,
                    'product_code' => $product->product_code,
                    'product_name' => $product->product_name,
                    'quantity'     => $qty,
                    'price'        => $price,
                    'subtotal'     => $subtotal,
                ];
            }

            // Validasi ulang nominal pembayaran menggunakan total harga terbaru dari database
            if ($paidAmount < $totalAmount) {
                DB::rollBack();
                $shortage = $totalAmount - $paidAmount;

                return response()->json([
                    'message'      => 'Nominal pembayaran kurang sebesar Rp ' . number_format($shortage, 0, ',', '.'),
                    'total_amount' => $totalAmount,
                    'paid_amount'  => $paidAmount,
                    'shortage'     => $shortage,
                ], 422);
            }

            $changeAmount = $paidAmount - $totalAmount;

            // 1. Simpan data induk transaksi
            $transaction = Transaction::create([
                'transaction_code' => Transaction::generateCode(),
                'user_id'          => Auth::id(),
                'transaction_date' => now(),
                'total_amount'     => $totalAmount,
                'paid_amount'      => $paidAmount,
                'change_amount'    => $changeAmount,
            ]);

            // 2. Simpan setiap rincian produk dan kurangi stok
            $responseItems = [];

            foreach ($preparedItems as $item) {
                TransactionDetail::create([
                    'transaction_id' => $transaction->id,
                    'product_id'     => $item['product_id'],
                    'quantity'       => $item['quantity'],
                    'price'          => $item['price'],
                    'subtotal'       => $item['subtotal'],
                ]);

                $item['product']->decrement('stock', $item['quantity']);

                $responseItems[] = [
                    'product_id'   => $item['product_id'],
                    'product_code' => $item['product_code'],
                    'product_name' => $item['product_name'],
                    'quantity'     => $item['quantity'],
                    'price'        => $item['price'],
                    'subtotal'     => $item['subtotal'],
                ];
            }

            // Semua query sukses -> simpan permanen ke database
            DB::commit();

            // Bersihkan session keranjang SETELAH commit berhasil
            session()->forget('cart');

            return response()->json([
                'message' => 'Transaksi berhasil disimpan!',
                'data'    => [
                    'id'               => $transaction->id,
                    'transaction_code' => $transaction->transaction_code,
                    'transaction_date' => $transaction->transaction_date->format('Y-m-d H:i:s'),
                    'cashier'          => Auth::user()->name,
                    'total_amount'     => (float) $transaction->total_amount,
                    'paid_amount'      => (float) $transaction->paid_amount,
                    'change_amount'    => (float) $transaction->change_amount,
                    'items'            => $responseItems,
                ],
            ], 201);
        } catch (\Throwable $e) {
            // Jika ada satu error pun di tengah proses, batalkan semua perubahan
            DB::rollBack();
            report($e);

            return response()->json([
                'message' => 'Terjadi kesalahan saat memproses transaksi. Silakan coba lagi.',
            ], 500);
        }
    }
}