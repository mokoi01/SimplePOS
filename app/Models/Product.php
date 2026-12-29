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
        'category_id',
        'product_code',
        'product_name',
        'price',
        'promo_type',
        'promo_name',
        'promo_value',
        'promo_start',
        'promo_end',
        'stock',
        'description',
        'image',
    ];

    protected $casts = [
        'price' => 'float',
        'promo_value' => 'float',
        'promo_start' => 'datetime',
        'promo_end' => 'datetime',
        'stock' => 'integer',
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

    // Status promo: none | scheduled | active | expired
    public function getPromoStatusAttribute(): string
    {
        if (
            !$this->promo_type
            || $this->promo_value === null
            || (float) $this->promo_value <= 0
            || !$this->promo_start
            || !$this->promo_end
        ) {
            return 'none';
        }

        // Bandingkan dalam format Y-m-d H:i:s WIB agar aman meski timezone config masih UTC
        $now = now('Asia/Jakarta')->format('Y-m-d H:i:s');
        $start = $this->promo_start->format('Y-m-d H:i:s');
        $end = $this->promo_end->format('Y-m-d H:i:s');

        if ($now < $start) {
            return 'scheduled';
        }

        if ($now > $end) {
            return 'expired';
        }

        return 'active';
    }

    public function isPromoActive(): bool
    {
        return $this->promo_status === 'active';
    }

    // Nominal potongan per 1 unit produk (0 jika promo tidak sedang aktif)
    public function getPromoDiscountAmountAttribute(): float
    {
        if (!$this->isPromoActive()) {
            return 0.0;
        }

        $price = (float) $this->price;

        $discount = $this->promo_type === 'percentage'
            ? round($price * ((float) $this->promo_value / 100), 2)
            : (float) $this->promo_value;

        // Potongan tidak boleh melebihi harga utama agar harga tidak negatif
        return min($discount, $price);
    }

    // Harga efektif yang dibayar pelanggan (harga promo jika aktif, selain itu harga utama)
    public function getFinalPriceAttribute(): float
    {
        return max(0.0, (float) $this->price - $this->promo_discount_amount);
    }

    // Label singkat untuk badge UI (contoh: "25%" atau "Rp 2.000")
    public function getPromoLabelAttribute(): ?string
    {
        if ($this->promo_status === 'none') {
            return null;
        }

        if ($this->promo_type === 'percentage') {
            $formatted = rtrim(rtrim(number_format((float) $this->promo_value, 2, ',', '.'), '0'), ',');
            return $formatted . '%';
        }

        return 'Rp ' . number_format((float) $this->promo_value, 0, ',', '.');
    }
}
