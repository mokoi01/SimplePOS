<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;

class CashierController extends Controller
{
    public function index()
    {
        $categories = Category::orderBy('name')->get();
        return view('cashier.index', compact('categories'));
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
}
