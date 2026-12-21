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
            ->assertDontSee('id="sales-overview"', false);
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

    public function test_guest_is_redirected_to_login_from_dashboard(): void
    {
        $this->get(route('dashboard'))
            ->assertRedirect(route('login'));

        $dashboardRoute = app('router')->getRoutes()->getByName('dashboard');

        $this->assertContains('auth', $dashboardRoute->gatherMiddleware());
    }
}
