<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_dashboard_uses_saved_transactions_for_metrics_chart_and_recent_activity(): void
    {
        $this->travelTo('2026-12-14 12:00:00');

        $user = User::factory()->create();
        $today = now();
        $transactionRecords = [
            ['TRX-20261214-001', $today->copy(), 12000],
            ['TRX-20261214-002', $today->copy()->subDay(), 1000],
            ['TRX-20261214-003', $today->copy()->subDays(2), 7000],
            ['TRX-20261214-004', $today->copy()->subDays(3), 2000],
            ['TRX-20261214-005', $today->copy()->subDays(4), 3000],
            ['TRX-20261214-006', $today->copy()->subDays(5), 4000],
            ['TRX-20261214-007', $today->copy()->subDays(8), 3000],
        ];

        foreach ($transactionRecords as [$transactionCode, $transactionDate, $totalAmount]) {
            DB::table('transactions')->insert([
                'transaction_code' => $transactionCode,
                'user_id' => $user->id,
                'transaction_date' => $transactionDate,
                'total_amount' => $totalAmount,
                'paid_amount' => $totalAmount,
                'change_amount' => 0,
                'created_at' => $transactionDate,
                'updated_at' => $transactionDate,
            ]);
        }

        $categoryId = DB::table('categories')->insertGetId([
            'name' => 'Kategori Tes',
            'created_at' => $today,
            'updated_at' => $today,
        ]);
        DB::table('products')->insert([
            [
                'product_code' => 'PRD-TEST-001',
                'category_id' => $categoryId,
                'product_name' => 'Produk Stok Rendah',
                'price' => 10000,
                'stock' => 5,
                'description' => null,
                'created_at' => $today,
                'updated_at' => $today,
            ],
            [
                'product_code' => 'PRD-TEST-002',
                'category_id' => $categoryId,
                'product_name' => 'Produk Stok Cukup',
                'price' => 10000,
                'stock' => 6,
                'description' => null,
                'created_at' => $today,
                'updated_at' => $today,
            ],
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk()
            ->assertViewHas('metrics', fn (array $metrics): bool => $metrics['totalProducts'] === 2
                && $metrics['totalTransactions'] === 7
                && $metrics['totalSales'] === 32000.0
                && $metrics['lowStock'] === 1)
            ->assertViewHas('hasTransactionData', true)
            ->assertViewHas('hasSalesOverview', true)
            ->assertViewHas('salesOverview', fn (array $chart): bool => count($chart['labels']) === 7
                && $chart['totals'][1] === 4000.0
                && $chart['totals'][4] === 7000.0
                && $chart['totals'][6] === 12000.0)
            ->assertViewHas('recentTransactions', fn ($transactions): bool => $transactions->pluck('transaction_code')->all() === [
                'TRX-20261214-001',
                'TRX-20261214-002',
                'TRX-20261214-003',
                'TRX-20261214-004',
                'TRX-20261214-005',
            ])
            ->assertSee('id="sales-overview"', false)
            ->assertSeeText('Rp 32.000')
            ->assertSeeText('TRX-20261214-001')
            ->assertDontSeeText('TRX-20261214-006');
    }

    public function test_dashboard_handles_missing_transaction_data_columns(): void
    {
        $this->travelTo('2026-12-14 12:00:00');

        Schema::dropIfExists('transaction_details');
        Schema::drop('transactions');
        Schema::create('transactions', function (Blueprint $table): void {
            $table->id();
            $table->timestamps();
        });

        $user = User::factory()->create();
        $timestamp = now();

        DB::table('transactions')->insert([
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk()
            ->assertViewHas('metrics', [
                'totalProducts' => 0,
                'totalTransactions' => 1,
                'totalSales' => null,
                'lowStock' => 0,
            ])
            ->assertViewHas('hasTransactionData', false)
            ->assertViewHas('hasSalesOverview', false)
            ->assertSeeText('Belum tersedia')
            ->assertSeeText('Data transaksi belum lengkap')
            ->assertSeeText('Grafik belum tersedia')
            ->assertSee('id="sales-overview-empty"', false);
    }

    public function test_dashboard_handles_a_missing_transactions_table(): void
    {
        Schema::dropIfExists('transaction_details');
        Schema::drop('transactions');

        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk()
            ->assertViewHas('metrics', [
                'totalProducts' => 0,
                'totalTransactions' => null,
                'totalSales' => null,
                'lowStock' => 0,
            ])
            ->assertViewHas('hasTransactionData', false)
            ->assertViewHas('hasSalesOverview', false)
            ->assertSeeText('Tabel transaksi belum tersedia')
            ->assertSeeText('Grafik belum tersedia');
    }

    public function test_dashboard_shows_zero_sales_when_no_transactions_exist(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk()
            ->assertViewHas('metrics', [
                'totalProducts' => 0,
                'totalTransactions' => 0,
                'totalSales' => 0.0,
                'lowStock' => 0,
            ])
            ->assertViewHas('hasTransactionData', true)
            ->assertViewHas('hasSalesOverview', false)
            ->assertViewHas('salesOverview', fn (array $chart): bool => count($chart['labels']) === 7
                && $chart['totals'] === array_fill(0, 7, 0.0))
            ->assertSeeText('Belum ada transaksi')
            ->assertSeeText('Grafik belum tersedia');
    }

    public function test_dashboard_filters_sales_transactions_chart_and_recent_activity_by_date_and_product(): void
    {
        $this->travelTo('2026-12-14 12:00:00');

        $user = User::factory()->create();
        $timestamp = now();
        $categoryId = DB::table('categories')->insertGetId([
            'name' => 'Kategori Filter',
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ]);
        $selectedProductId = DB::table('products')->insertGetId([
            'product_code' => 'PRD-FILTER-001',
            'category_id' => $categoryId,
            'product_name' => 'Produk Filter',
            'price' => 10000,
            'stock' => 10,
            'description' => null,
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ]);
        $otherProductId = DB::table('products')->insertGetId([
            'product_code' => 'PRD-FILTER-002',
            'category_id' => $categoryId,
            'product_name' => 'Produk Lain',
            'price' => 10000,
            'stock' => 10,
            'description' => null,
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ]);

        $transactionRecords = [
            ['TRX-FILTER-001', $timestamp, 12000, $selectedProductId, 3000],
            ['TRX-FILTER-001', $timestamp, 12000, $otherProductId, 9000],
            ['TRX-FILTER-002', $timestamp, 4000, $otherProductId, 4000],
            ['TRX-FILTER-003', $timestamp->copy()->subDay(), 5000, $selectedProductId, 5000],
        ];

        foreach ($transactionRecords as [$transactionCode, $transactionDate, $totalAmount, $productId, $subtotal]) {
            $transactionId = DB::table('transactions')->where('transaction_code', $transactionCode)->value('id');

            if ($transactionId === null) {
                $transactionId = DB::table('transactions')->insertGetId([
                    'transaction_code' => $transactionCode,
                    'user_id' => $user->id,
                    'transaction_date' => $transactionDate,
                    'total_amount' => $totalAmount,
                    'paid_amount' => $totalAmount,
                    'change_amount' => 0,
                    'created_at' => $transactionDate,
                    'updated_at' => $transactionDate,
                ]);
            }

            DB::table('transaction_details')->insert([
                'transaction_id' => $transactionId,
                'product_id' => $productId,
                'quantity' => 1,
                'price' => $subtotal,
                'subtotal' => $subtotal,
                'created_at' => $transactionDate,
                'updated_at' => $transactionDate,
            ]);
        }

        $response = $this->actingAs($user)->get(route('dashboard', [
            'date_from' => '2026-12-14',
            'date_to' => '2026-12-14',
            'product_id' => $selectedProductId,
        ]));

        $response->assertOk()
            ->assertViewHas('metrics', fn (array $metrics): bool => $metrics['totalTransactions'] === 1
                && $metrics['totalSales'] === 3000.0)
            ->assertViewHas('salesOverview', fn (array $chart): bool => count($chart['labels']) === 1
                && $chart['totals'] === [3000.0])
            ->assertViewHas('recentTransactions', fn ($transactions): bool => $transactions->pluck('transaction_code')->all() === [
                'TRX-FILTER-001',
            ] && (float) $transactions->first()->total_amount === 3000.0)
            ->assertSee('name="date_from"', false)
            ->assertSee('name="date_to"', false)
            ->assertSeeText('Dari Tanggal:')
            ->assertSeeText('Sampai Tanggal:')
            ->assertDontSee('id="date-filter-button"', false)
            ->assertSee('value="2026-12-14"', false)
            ->assertSee('value="'.$selectedProductId.'" selected', false)
            ->assertSeeText('Produk Filter')
            ->assertDontSeeText('TRX-FILTER-002')
            ->assertDontSeeText('TRX-FILTER-003');

        $this->actingAs($user)
            ->getJson(route('dashboard', [
                'date_from' => '2026-12-13',
                'date_to' => '2026-12-14',
                'product_id' => $selectedProductId,
            ]))
            ->assertOk()
            ->assertJsonPath('metrics.totalTransactions', 2)
            ->assertJsonPath('metrics.totalSales', 8000)
            ->assertJsonPath('selectedProductName', 'Produk Filter')
            ->assertJsonPath('filters.date_from', '2026-12-13')
            ->assertJsonPath('filters.date_to', '2026-12-14')
            ->assertJsonPath('salesOverview.totals', [5000, 3000])
            ->assertJsonPath('recentTransactions.0.transaction_code', 'TRX-FILTER-001')
            ->assertJsonPath('recentTransactions.0.total_amount', 3000);
    }

    public function test_dashboard_rejects_invalid_filter_values(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('dashboard'))
            ->get(route('dashboard', [
                'date_from' => 'not-a-date',
                'product_id' => 999,
            ]))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHasErrors(['date_from', 'product_id']);
    }

    public function test_dashboard_rejects_a_date_range_with_end_before_start(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('dashboard'))
            ->get(route('dashboard', [
                'date_from' => '2026-12-14',
                'date_to' => '2026-12-13',
            ]))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHasErrors('date_to');
    }

    public function test_guest_is_redirected_to_login_from_dashboard(): void
    {
        $this->get(route('dashboard'))
            ->assertRedirect(route('login'));

        $dashboardRoute = app('router')->getRoutes()->getByName('dashboard');

        $this->assertContains('auth', $dashboardRoute->gatherMiddleware());
    }

    public function test_dashboard_export_button_downloads_an_excel_file(): void
    {
        $this->travelTo('2026-12-23 12:00:00');
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('id="dashboard-export-excel"', false)
            ->assertSee('href="'.route('dashboard.export').'"', false);

        $this->actingAs($user)
            ->get(route('dashboard.export'))
            ->assertDownload('Laporan_Dashboard_20261223.xlsx');
    }
}
