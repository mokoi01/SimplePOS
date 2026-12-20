<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('transaction_code')->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->dateTime('transaction_date');
            $table->decimal('total_amount', 15, 2);
            $table->decimal('paid_amount', 15, 2);
            $table->decimal('change_amount', 15, 2);
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropUnique(['transaction_code']);
            $table->dropColumn([
                'transaction_code',
                'user_id',
                'transaction_date',
                'total_amount',
                'paid_amount',
                'change_amount',
            ]);
        });
    }
};
