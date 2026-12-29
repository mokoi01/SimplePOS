<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Discount;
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
                'id' => $product->id,
                'product_code' => $product->product_code,
                'product_name' => $product->product_name,
                'category_id' => $product->category_id,
                'category' => $product->category?->name ?? '-',
                'price' => (float) $product->price,
                'stock' => (int) $product->stock,
                'is_available' => $product->stock > 0,
                'image_url' => $product->image ? asset('storage/' . ltrim($product->image, '/')) : null,
                'final_price' => (float) $product->final_price,
                'promo_price' => $product->isPromoActive() ? (float) $product->final_price : null,
                'promo_discount' => (float) $product->promo_discount_amount,
                'is_promo_active' => $product->isPromoActive(),
                'promo_type' => $product->promo_type,
                'promo_value' => $product->promo_value !== null ? (float) $product->promo_value : null,
                'promo_label' => $product->promo_label,
                'promo_name' => $product->promo_name,
                'promo_start' => $product->promo_start?->format('Y-m-d H:i:s'),
                'promo_end' => $product->promo_end?->format('Y-m-d H:i:s'),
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
            $cart[$productId]['original_price'] = (float) $product->price;
            $cart[$productId]['promo_price'] = $product->isPromoActive() ? (float) $product->final_price : null;
            $cart[$productId]['promo_discount'] = (float) $product->promo_discount_amount;
            $cart[$productId]['is_promo_active'] = $product->isPromoActive();
            $cart[$productId]['promo_label'] = $product->promo_label;
            $cart[$productId]['promo_name'] = $product->promo_name;
            $cart[$productId]['price'] = (float) $product->final_price;
            $cart[$productId]['stock'] = (int) $product->stock;
            $cart[$productId]['image_url'] = $product->image ? asset('storage/' . $product->image) : null;
            $cart[$productId]['quantity'] = min($item['quantity'], $product->stock);
        }


        return $cart;
    }

    // Menambah produk ke keranjang
    public function addToCart(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'nullable|integer|min:1',
        ], [
            'product_id.required' => 'Produk wajib dipilih.',
            'product_id.exists' => 'Produk tidak ditemukan.',
            'quantity.min' => 'Kuantitas minimal 1.',
        ]);

        $product = Product::findOrFail($validated['product_id']);
        $qtyToAdd = (int) ($validated['quantity'] ?? 1);

        if ($product->stock <= 0) {
            return response()->json([
                'message' => 'Stok produk "' . $product->product_name . '" sedang habis.',
            ], 422);
        }

        $cart = session('cart', []);
        $currentQty = $cart[$product->id]['quantity'] ?? 0;
        $newQty = $currentQty + $qtyToAdd;

        if ($newQty > $product->stock) {
            return response()->json([
                'message' => 'Jumlah melebihi stok tersedia (' . $product->stock . ').',
            ], 422);
        }

        $cart[$product->id] = [
            'product_id' => $product->id,
            'product_code' => $product->product_code,
            'product_name' => $product->product_name,
            'original_price' => (float) $product->price,
            'promo_price' => $product->isPromoActive() ? (float) $product->final_price : null,
            'promo_discount' => (float) $product->promo_discount_amount,
            'is_promo_active' => $product->isPromoActive(),
            'promo_label' => $product->promo_label,
            'promo_name' => $product->promo_name,
            'price' => (float) $product->final_price,
            'stock' => (int) $product->stock,
            'image_url' => $product->image ? asset('storage/' . $product->image) : null,
            'quantity' => $newQty,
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
            'quantity.min' => 'Kuantitas minimal 1.',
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

        $cart[$productId]['original_price'] = (float) $product->price;
        $cart[$productId]['promo_price'] = $product->isPromoActive() ? (float) $product->final_price : null;
        $cart[$productId]['promo_discount'] = (float) $product->promo_discount_amount;
        $cart[$productId]['is_promo_active'] = $product->isPromoActive();
        $cart[$productId]['promo_label'] = $product->promo_label;
        $cart[$productId]['promo_name'] = $product->promo_name;
        $cart[$productId]['price'] = (float) $product->final_price;
        $cart[$productId]['stock'] = (int) $product->stock;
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
            'items' => $items,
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
            'discount_code' => 'nullable|string|max:50',
        ], [
            'paid_amount.required' => 'Nominal pembayaran wajib diisi.',
            'paid_amount.numeric' => 'Nominal pembayaran harus berupa angka.',
            'paid_amount.min' => 'Nominal pembayaran tidak boleh negatif.',
        ]);

        $summary = $this->formatCartResponse($cart);
        $subtotalAmount = (float) $summary['total_price'];

        $discountResult = $this->resolveDiscount($validated['discount_code'] ?? null, $subtotalAmount);

        if ($discountResult['error']) {
            return response()->json([
                'message' => $discountResult['error'],
            ], 422);
        }

        $discount = $discountResult['discount'];
        $discountAmount = (float) $discountResult['amount'];
        $totalPrice = max(0, $subtotalAmount - $discountAmount);
        $paidAmount = (float) $validated['paid_amount'];

        if ($paidAmount < $totalPrice) {
            $shortage = $totalPrice - $paidAmount;

            return response()->json([
                'message' => 'Nominal pembayaran kurang sebesar Rp ' . number_format($shortage, 0, ',', '.'),
                'subtotal_amount' => $subtotalAmount,
                'discount_amount' => $discountAmount,
                'total_amount' => $totalPrice,
                'paid_amount' => $paidAmount,
                'shortage' => $shortage,
            ], 422);
        }

        return response()->json([
            'message' => 'Pembayaran valid dan siap diproses.',
            'transaction_code' => Transaction::generateCode(),
            'discount_code' => $discount?->code,
            'subtotal_amount' => $subtotalAmount,
            'discount_amount' => $discountAmount,
            'total_amount' => $totalPrice,
            'paid_amount' => $paidAmount,
            'change_amount' => $paidAmount - $totalPrice,
            'total_items' => $summary['total_items'],
            'items' => $summary['items'],
        ]);
    }

    // Menyimpan transaksi, detail transaksi, dan mengurangi stok dalam satu DB Transaction
    public function checkout(Request $request)
    {
        $validated = $request->validate([
            'paid_amount' => 'required|numeric|min:0',
            'discount_code' => 'nullable|string|max:50',
        ], [
            'paid_amount.required' => 'Nominal pembayaran wajib diisi.',
            'paid_amount.numeric' => 'Nominal pembayaran harus berupa angka.',
            'paid_amount.min' => 'Nominal pembayaran tidak boleh negatif.',
        ]);

        $cart = session('cart', []);

        if (empty($cart)) {
            return response()->json([
                'message' => 'Keranjang masih kosong. Tambahkan produk terlebih dahulu.',
            ], 422);
        }

        $paidAmount = (float) $validated['paid_amount'];
        $subtotalAmount = 0.0;
        $preparedItems = [];

        DB::beginTransaction();

        try {
            $products = Product::whereIn('id', array_keys($cart))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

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

                $originalPrice = (float) $product->price;
                $promoDiscount = (float) $product->promo_discount_amount;
                $finalPrice = (float) $product->final_price;
                $subtotal = $finalPrice * $qty;
                $subtotalAmount += $subtotal;

                $preparedItems[] = [
                    'product' => $product,
                    'product_id' => $product->id,
                    'product_code' => $product->product_code,
                    'product_name' => $product->product_name,
                    'quantity' => $qty,
                    'original_price' => $originalPrice,
                    'promo_discount' => $promoDiscount,
                    'promo_name' => $product->promo_name,
                    'is_promo_active' => $product->isPromoActive(),
                    'price' => $finalPrice,
                    'subtotal' => $subtotal,
                ];
            }

            // Validasi ulang diskon dengan lockForUpdate() agar kuota aman dari bentrok
            $discountResult = $this->resolveDiscount($validated['discount_code'] ?? null, $subtotalAmount, true);

            if ($discountResult['error']) {
                DB::rollBack();
                return response()->json([
                    'message' => $discountResult['error'],
                ], 422);
            }

            $discount = $discountResult['discount'];
            $discountAmount = (float) $discountResult['amount'];
            $totalAmount = max(0, $subtotalAmount - $discountAmount);

            if ($paidAmount < $totalAmount) {
                DB::rollBack();
                $shortage = $totalAmount - $paidAmount;

                return response()->json([
                    'message' => 'Nominal pembayaran kurang sebesar Rp ' . number_format($shortage, 0, ',', '.'),
                    'subtotal_amount' => $subtotalAmount,
                    'discount_amount' => $discountAmount,
                    'total_amount' => $totalAmount,
                    'paid_amount' => $paidAmount,
                    'shortage' => $shortage,
                ], 422);
            }

            $changeAmount = $paidAmount - $totalAmount;

            // 1. Simpan transaksi beserta info diskon
            $transaction = Transaction::create([
                'transaction_code' => Transaction::generateCode(),
                'user_id' => Auth::id(),
                'discount_id' => $discount?->id,
                'discount_code' => $discount?->code,
                'transaction_date' => now(),
                'subtotal_amount' => $subtotalAmount,
                'discount_amount' => $discountAmount,
                'total_amount' => $totalAmount,
                'paid_amount' => $paidAmount,
                'change_amount' => $changeAmount,
            ]);

            // 2. Simpan detail & kurangi stok produk
            $responseItems = [];

            foreach ($preparedItems as $item) {
                TransactionDetail::create([
                    'transaction_id' => $transaction->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'original_price' => $item['original_price'],
                    'promo_discount' => $item['promo_discount'],
                    'promo_name' => $item['promo_name'],
                    'price' => $item['price'],
                    'subtotal' => $item['subtotal'],
                ]);

                $item['product']->decrement('stock', $item['quantity']);

                $responseItems[] = [
                    'product_id' => $item['product_id'],
                    'product_code' => $item['product_code'],
                    'product_name' => $item['product_name'],
                    'quantity' => $item['quantity'],
                    'original_price' => $item['original_price'],
                    'promo_discount' => $item['promo_discount'],
                    'promo_name' => $item['promo_name'],
                    'is_promo_active' => $item['is_promo_active'],
                    'price' => $item['price'],
                    'subtotal' => $item['subtotal'],
                ];
            }

            // 3. Kurangi kuota diskon jika transaksi memakai diskon
            if ($discount) {
                $discount->decrement('quota', 1);
            }

            DB::commit();
            session()->forget('cart');

            return response()->json([
                'message' => 'Transaksi berhasil disimpan!',
                'data' => [
                    'id' => $transaction->id,
                    'transaction_code' => $transaction->transaction_code,
                    'transaction_date' => $transaction->transaction_date->format('Y-m-d H:i:s'),
                    'cashier' => Auth::user()->username,
                    'discount_code' => $transaction->discount_code,
                    'subtotal_amount' => (float) $transaction->subtotal_amount,
                    'discount_amount' => (float) $transaction->discount_amount,
                    'total_amount' => (float) $transaction->total_amount,
                    'paid_amount' => (float) $transaction->paid_amount,
                    'change_amount' => (float) $transaction->change_amount,
                    'items' => $responseItems,
                    'receipt_url' => route('transactions.receipt', $transaction->id),
                ],
            ], 201);
        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);

            return response()->json([
                'message' => 'Terjadi kesalahan saat memproses transaksi. Silakan coba lagi.',
            ], 500);
        }
    }

    // Helper: cari, validasi status & kuota, lalu hitung potongan diskon
    private function resolveDiscount(?string $rawCode, float $subtotal, bool $lock = false): array
    {
        $code = strtoupper(trim((string) $rawCode));

        if ($code === '') {
            return [
                'discount' => null,
                'amount' => 0.0,
                'error' => null,
            ];
        }

        $query = Discount::where('code', $code);

        if ($lock) {
            $query->lockForUpdate();
        }

        $discount = $query->first();

        if (!$discount) {
            return [
                'discount' => null,
                'amount' => 0.0,
                'error' => 'Kode diskon "' . $code . '" tidak ditemukan.',
            ];
        }

        if ($discount->status !== 'active') {
            return [
                'discount' => null,
                'amount' => 0.0,
                'error' => 'Kode diskon "' . $discount->code . '" sedang tidak aktif.',
            ];
        }

        if ($discount->quota <= 0) {
            return [
                'discount' => null,
                'amount' => 0.0,
                'error' => 'Kuota kode diskon "' . $discount->code . '" sudah habis.',
            ];
        }

        return [
            'discount' => $discount,
            'amount' => $discount->calculateAmount($subtotal),
            'error' => null,
        ];
    }

    // Cek validitas kode diskon dan kirim preview nominal potongan ke frontend
    public function checkDiscount(Request $request)
    {
        $validated = $request->validate([
            'discount_code' => 'required|string|max:50',
        ], [
            'discount_code.required' => 'Kode diskon wajib diisi.',
        ]);

        $cart = $this->syncCartWithDatabase(session('cart', []));
        session(['cart' => $cart]);

        if (empty($cart)) {
            return response()->json([
                'message' => 'Keranjang masih kosong. Tambahkan produk terlebih dahulu.',
            ], 422);
        }

        $summary = $this->formatCartResponse($cart);
        $subtotalAmount = (float) $summary['total_price'];

        $result = $this->resolveDiscount($validated['discount_code'], $subtotalAmount);

        if ($result['error']) {
            return response()->json([
                'message' => $result['error'],
            ], 422);
        }

        $discount = $result['discount'];
        $discountAmount = (float) $result['amount'];
        $totalAmount = max(0, $subtotalAmount - $discountAmount);

        return response()->json([
            'message' => 'Kode diskon berhasil diterapkan!',
            'data' => [
                'discount_id' => $discount->id,
                'discount_code' => $discount->code,
                'discount_name' => $discount->name,
                'type' => $discount->type,
                'value' => (float) $discount->value,
                'quota' => (int) $discount->quota,
                'subtotal_amount' => $subtotalAmount,
                'discount_amount' => $discountAmount,
                'total_amount' => $totalAmount,
            ],
        ]);
    }
}
