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

    public function products()
    {
        $products = Product::with('category')
            ->orderBy('product_name')
            ->get()
            ->map(function ($product) {
                return [
                    'id'           => $product->id,
                    'product_code' => $product->product_code,
                    'product_name' => $product->product_name,
                    'category_id'  => $product->category_id,
                    'category'     => $product->category?->name ?? '-',
                    'price'        => (float) $product->price,
                    'stock'        => (int) $product->stock,
                    'is_available' => $product->stock > 0,
                    'image'    => $product->image ? asset('storage/' . $product->image) : null,
                ];
            });

        return response()->json([
            'data' => $products,
        ]);
    }
}
