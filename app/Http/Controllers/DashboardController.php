<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        // 1. Data Product diambil langsung dari database (5 data dari ProductSeeder)
        $productsTableExists = Schema::hasTable('products');
        $stockColumnExists = $productsTableExists && Schema::hasColumn('products', 'stock');

        $totalProducts = $productsTableExists
            ? DB::table('products')->count()
            : 0;

        $lowStock = $stockColumnExists
            ? DB::table('products')->where('stock', '<=', 5)->count()
            : 0;

        // 2. Hardcode dummy untuk Total Transactions & Total Sales
        $totalTransactions = 12;
        $totalSales = 1850000;

        // 3. Hardcode dummy untuk Recent Transactions (5 transaksi terbaru)
        $recentTransactions = collect([
            (object) [
                'id' => 105,
                'created_at' => now()->subHours(2),
                'total' => 145000,
            ],
            (object) [
                'id' => 104,
                'created_at' => now()->subHours(5),
                'total' => 85000,
            ],
            (object) [
                'id' => 103,
                'created_at' => now()->subDay(),
                'total' => 230000,
            ],
            (object) [
                'id' => 102,
                'created_at' => now()->subDays(2),
                'total' => 60000,
            ],
            (object) [
                'id' => 101,
                'created_at' => now()->subDays(3),
                'total' => 195000,
            ],
        ]);

        // 4. Hardcode dummy untuk Sales Overview (7 hari terakhir)
        $today = today();
        $periodStart = $today->copy()->subDays(6)->startOfDay();
        $dummyDailyTotals = [120000, 250000, 180000, 310000, 220000, 410000, 360000];

        $salesOverview = [
            'labels' => [],
            'totals' => [],
        ];

        for ($dayOffset = 0; $dayOffset < 7; $dayOffset++) {
            $date = $periodStart->copy()->addDays($dayOffset);

            $salesOverview['labels'][] = $date->locale('id')->translatedFormat('D, d M');
            $salesOverview['totals'][] = (float) $dummyDailyTotals[$dayOffset];
        }

        return view('dashboard', [
            'metrics' => [
                'totalProducts' => $totalProducts,
                'totalTransactions' => $totalTransactions,
                'totalSales' => $totalSales,
                'lowStock' => $lowStock,
            ],
            'recentTransactions' => $recentTransactions,
            'hasSalesOverview' => true,
            'salesOverview' => $salesOverview,
        ]);
    }
}
