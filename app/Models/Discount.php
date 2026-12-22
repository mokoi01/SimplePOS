<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Discount extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'type',
        'value',
        'quota',
        'status',
    ];

    protected $casts = [
        'value' => 'float',
        'quota' => 'integer',
    ];

    // Relasi: Satu diskon bisa dipakai oleh banyak transaksi
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    // Hitung nominal potongan berdasarkan subtotal belanja
    public function calculateAmount(float $subtotal): float
    {
        if ($subtotal <= 0) {
            return 0;
        }

        $discountAmount = $this->type === 'percentage'
            ? round($subtotal * ($this->value / 100), 2)
            : (float) $this->value;

        // Potongan tidak boleh melebihi subtotal agar total akhir tidak negatif
        return min($discountAmount, $subtotal);
    }
}