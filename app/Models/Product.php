<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_code',
        'category_id',
        'product_name',
        'price',
        'stock',
        'description',
        'image',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    // Fungsi generate kode produk otomatis (PRD-001, PRD-002, dst.)
    public static function generateCode(): string
    {
        // Ambil produk terakhir yang format kodenya berawalan 'PRD-'
        $lastProduct = self::where('product_code', 'like', 'PRD-%')
            ->orderBy('id', 'desc')
            ->first();

        // Jika belum ada produk sama sekali, mulai dari 1
        if (!$lastProduct) {
            $nextNumber = 1;
        } else {
            // Ambil angka setelah 'PRD-' (4 karakter pertama), lalu ubah ke integer dan tambah 1
            $lastNumber = (int) substr($lastProduct->product_code, 4);
            $nextNumber = $lastNumber + 1;
        }

        // Gabungkan 'PRD-' dengan angka yang dipaksa minimal 3 digit (contoh: 1 -> 001)
        return 'PRD-' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
    }

    public function transactionDetails(): HasMany
    {
        return $this->hasMany(TransactionDetail::class);
    }
}