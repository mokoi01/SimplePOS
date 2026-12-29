<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('promo_name', 100)->nullable()->after('promo_type');
        });

        Schema::table('transaction_details', function (Blueprint $table) {
            $table->string('promo_name', 100)->nullable()->after('promo_discount');
        });
    }

    public function down(): void
    {
        Schema::table('transaction_details', function (Blueprint $table) {
            $table->dropColumn('promo_name');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('promo_name');
        });
    }
};
