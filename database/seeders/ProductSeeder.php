<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            [
                'category_id' => 1,
                'product_code' => 'PRD-001',
                'product_name' => 'Indomie Goreng',
                'price' => 3500,
                'stock' => 50,
                'description' => 'Mi instan goreng original 85g',
            ],
            [
                'category_id' => 2,
                'product_code' => 'PRD-002',
                'product_name' => 'Teh Botol',
                'price' => 5000,
                'stock' => 30,
                'description' => 'Minuman teh melati kemasan botol 450ml',
            ],
            [
                'category_id' => 2,
                'product_code' => 'PRD-003',
                'product_name' => 'Air Mineral 600ml',
                'price' => 4000,
                'stock' => 45,
                'description' => 'Air mineral botol ukuran sedang',
            ],
            [
                'category_id' => 3,
                'product_code' => 'PRD-004',
                'product_name' => 'Minyak Goreng 1L',
                'price' => 18000,
                'stock' => 12,
                'description' => 'Minyak goreng kelapa sawit kemasan pouch 1 liter',
            ],
            [
                'category_id' => 3,
                'product_code' => 'PRD-005',
                'product_name' => 'Gula Pasir 1kg',
                'price' => 17500,
                'stock' => 3, // Stok sedikit untuk simulasi indikator Low Stock
                'description' => 'Gula pasir putih kemasan 1 kilogram',
            ],
        ];

        foreach ($products as $product) {
            Product::create($product);
        }
    }
}