<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $productsByCategory = [
            'Makanan' => [
                [
                    'product_name' => 'Mi Instan Goreng Original',
                    'price'        => 3500,
                    'stock'        => 50,
                    'description'  => 'Mi instan goreng rasa original kemasan 85g.',
                ],
                [
                    'product_name' => 'Mi Instan Kuah Soto',
                    'price'        => 3500,
                    'stock'        => 45,
                    'description'  => 'Mi instan kuah rasa soto gurih kemasan 75g.',
                ],
                [
                    'product_name' => 'Roti Tawar Lembut 10 Lembar',
                    'price'        => 15000,
                    'stock'        => 15,
                    'description'  => 'Roti tawar lembut isi 10 lembar.',
                ],
                [
                    'product_name' => 'Beras Putih Pulen 5kg',
                    'price'        => 72000,
                    'stock'        => 4,
                    'description'  => 'Beras putih pulen kualitas pilihan kemasan 5 kg.',
                ],
                [
                    'product_name' => 'Ikan Sarden Kaleng Saus Tomat',
                    'price'        => 12500,
                    'stock'        => 25,
                    'description'  => 'Ikan sarden kaleng dengan saus tomat kemasan 155g.',
                ],
            ],
            'Minuman' => [
                [
                    'product_name' => 'Air Mineral Botol 600ml',
                    'price'        => 4000,
                    'stock'        => 80,
                    'description'  => 'Air mineral kemasan botol sedang 600 ml.',
                ],
                [
                    'product_name' => 'Teh Melati Botol 450ml',
                    'price'        => 5500,
                    'stock'        => 40,
                    'description'  => 'Minuman teh melati siap minum kemasan botol.',
                ],
                [
                    'product_name' => 'Kopi Susu Dingin 250ml',
                    'price'        => 8500,
                    'stock'        => 30,
                    'description'  => 'Kopi susu siap minum dalam kemasan botol.',
                ],
                [
                    'product_name' => 'Susu UHT Cokelat 250ml',
                    'price'        => 6500,
                    'stock'        => 35,
                    'description'  => 'Susu UHT rasa cokelat kemasan kotak 250 ml.',
                ],
                [
                    'product_name' => 'Minuman Isotonik 500ml',
                    'price'        => 7500,
                    'stock'        => 28,
                    'description'  => 'Minuman pengganti ion tubuh rasa sitrus.',
                ],
            ],
            'Snack & Cemilan' => [
                [
                    'product_name' => 'Keripik Kentang Rasa BBQ 68g',
                    'price'        => 11000,
                    'stock'        => 30,
                    'description'  => 'Keripik kentang renyah dengan bumbu barbeku.',
                ],
                [
                    'product_name' => 'Biskuit Cokelat Sandwich 133g',
                    'price'        => 9500,
                    'stock'        => 25,
                    'description'  => 'Biskuit renyah dengan isian krim cokelat.',
                ],
                [
                    'product_name' => 'Kacang Atom Original 100g',
                    'price'        => 7000,
                    'stock'        => 32,
                    'description'  => 'Kacang tanah berlapis tepung renyah dan gurih.',
                ],
                [
                    'product_name' => 'Wafer Krim Vanila 145g',
                    'price'        => 10000,
                    'stock'        => 22,
                    'description'  => 'Wafer berlapis krim rasa vanila lembut.',
                ],
                [
                    'product_name' => 'Cokelat Susu Batang 62g',
                    'price'        => 14500,
                    'stock'        => 20,
                    'description'  => 'Cokelat susu manis ukuran reguler.',
                ],
            ],
            'Kebutuhan Rumah Tangga' => [
                [
                    'product_name' => 'Deterjen Bubuk 800g',
                    'price'        => 22000,
                    'stock'        => 18,
                    'description'  => 'Deterjen pencuci pakaian aroma segar kemasan 800g.',
                ],
                [
                    'product_name' => 'Sabun Cuci Piring 755ml',
                    'price'        => 16500,
                    'stock'        => 20,
                    'description'  => 'Sabun cair pembersih lemak aroma jeruk nipis.',
                ],
                [
                    'product_name' => 'Tisu Wajah 250 Lembar',
                    'price'        => 13000,
                    'stock'        => 24,
                    'description'  => 'Tisu wajah halus dua lapis isi 250 lembar.',
                ],
                [
                    'product_name' => 'Pembersih Lantai Lavender 780ml',
                    'price'        => 15000,
                    'stock'        => 16,
                    'description'  => 'Cairan pembersih lantai aroma lavender.',
                ],
                [
                    'product_name' => 'Kantong Sampah Roll Isi 15',
                    'price'        => 12000,
                    'stock'        => 20,
                    'description'  => 'Plastik sampah gulung ukuran sedang isi 15 lembar.',
                ],
            ],
            'Sembako' => [
                [
                    'product_name' => 'Minyak Goreng Sawit 1L',
                    'price'        => 17500,
                    'stock'        => 20,
                    'description'  => 'Minyak goreng sawit kemasan pouch 1 liter.',
                ],
                [
                    'product_name' => 'Gula Pasir Putih 1kg',
                    'price'        => 17000,
                    'stock'        => 22,
                    'description'  => 'Gula pasir putih kristal kemasan 1 kg.',
                ],
                [
                    'product_name' => 'Telur Ayam Ras 1kg',
                    'price'        => 28000,
                    'stock'        => 5,
                    'description'  => 'Telur ayam ras segar isi kurang lebih 16 butir per kg.',
                ],
                [
                    'product_name' => 'Tepung Terigu Serbaguna 1kg',
                    'price'        => 13000,
                    'stock'        => 18,
                    'description'  => 'Tepung terigu serbaguna kemasan 1 kg.',
                ],
                [
                    'product_name' => 'Garam Dapur Beryodium 250g',
                    'price'        => 4500,
                    'stock'        => 30,
                    'description'  => 'Garam dapur halus beryodium kemasan 250g.',
                ],
            ],
        ];

        $counter = 1;

        foreach ($productsByCategory as $categoryName => $products) {
            // Pastikan kategori tersedia meskipun ProductSeeder dijalankan terpisah
            $category = Category::firstOrCreate(['name' => $categoryName]);

            foreach ($products as $item) {
                $productCode = 'PRD-' . str_pad((string) $counter, 3, '0', STR_PAD_LEFT);

                Product::firstOrCreate(
                    ['product_code' => $productCode],
                    [
                        'category_id'  => $category->id,
                        'product_name' => $item['product_name'],
                        'price'        => $item['price'],
                        'stock'        => $item['stock'],
                        'description'  => $item['description'],
                        'image'        => null,
                    ]
                );

                $counter++;
            }
        }
    }
}