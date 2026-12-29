<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->enum('promo_type', ['percentage', 'fixed'])->nullable()->after('price');
            $table->decimal('promo_value', 15, 2)->nullable()->after('promo_type');
            $table->dateTime('promo_start')->nullable()->after('promo_value');
            $table->dateTime('promo_end')->nullable()->after('promo_start');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['promo_type', 'promo_value', 'promo_start', 'promo_end']);
        });
    }
};