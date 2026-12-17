<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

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
}