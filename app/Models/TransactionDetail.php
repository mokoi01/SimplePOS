<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransactionDetail extends Model
{
    use HasFactory;

    protected $fillable = [
        'transaction_id',
        'product_id',
        'quantity',
        'original_price',
        'promo_discount',
        'promo_name',
        'price',
        'subtotal',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'original_price' => 'float',
        'promo_discount' => 'float',
        'price' => 'float',
        'subtotal' => 'float',
    ];

    // Relasi: Detail dimiliki oleh satu transaksi
    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    // Relasi: Detail merujuk ke satu produk
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
