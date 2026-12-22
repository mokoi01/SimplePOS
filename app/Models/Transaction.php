<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'transaction_code',
        'user_id',
        'discount_id',
        'discount_code',
        'transaction_date',
        'subtotal_amount',
        'discount_amount',
        'total_amount',
        'paid_amount',
        'change_amount',
    ];

    protected $casts = [
        'transaction_date' => 'datetime',
        'subtotal_amount'  => 'float',
        'discount_amount'  => 'float',
        'total_amount'     => 'float',
        'paid_amount'      => 'float',
        'change_amount'    => 'float',
    ];
    // Relasi: Transaksi dibuat oleh satu kasir (user)
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Relasi: Satu transaksi memiliki banyak detail produk
    public function details(): HasMany
    {
        return $this->hasMany(TransactionDetail::class);
    }

    // Relasi: Transaksi (opsional) menggunakan satu diskon
    public function discount(): BelongsTo
    {
        return $this->belongsTo(Discount::class);
    }

    // Generator kode transaksi otomatis: TRX-YYYYMMDD-001
    public static function generateCode(): string
    {
        $prefix = 'TRX-' . now()->format('Ymd') . '-';

        $lastTransaction = self::where('transaction_code', 'like', $prefix . '%')
            ->orderBy('id', 'desc')
            ->first();

        if (!$lastTransaction) {
            $nextNumber = 1;
        } else {
            $lastNumber = (int) substr($lastTransaction->transaction_code, strlen($prefix));
            $nextNumber = $lastNumber + 1;
        }

        return $prefix . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
    }
}