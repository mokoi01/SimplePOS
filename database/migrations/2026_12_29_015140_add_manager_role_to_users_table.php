<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'manager', 'cashier'])
                ->default('cashier')
                ->change();
        });
    }

    public function down(): void
    {
        // Ubah dulu akun manager ke admin agar enum bisa diperkecil tanpa error
        DB::table('users')
            ->where('role', 'manager')
            ->update(['role' => 'admin']);

        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'cashier'])
                ->default('cashier')
                ->change();
        });
    }
};