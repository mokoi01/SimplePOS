<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->foreignId('discount_id')->nullable()->after('user_id')->constrained('discounts')->restrictOnDelete();
            $table->string('discount_code')->nullable()->after('discount_id');
            $table->decimal('subtotal_amount', 15, 2)->default(0)->after('transaction_date');
            $table->decimal('discount_amount', 15, 2)->default(0)->after('subtotal_amount');
        });

        // Sinkronkan data transaksi lama agar subtotal_amount sama dengan total_amount
        DB::table('transactions')->update([
            'subtotal_amount' => DB::raw('total_amount'),
        ]);
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('discount_id');
            $table->dropColumn(['discount_code', 'subtotal_amount', 'discount_amount']);
        });
    }
};