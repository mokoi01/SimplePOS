<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('transaction_details', function (Blueprint $table) {
            $table->decimal('original_price', 15, 2)->default(0)->after('quantity');
            $table->decimal('promo_discount', 15, 2)->default(0)->after('original_price');
        });

        // Sinkronkan data lama agar original_price sama dengan price transaksi sebelumnya
        DB::table('transaction_details')->update([
            'original_price' => DB::raw('price'),
        ]);
    }

    public function down(): void
    {
        Schema::table('transaction_details', function (Blueprint $table) {
            $table->dropColumn(['original_price', 'promo_discount']);
        });
    }
};