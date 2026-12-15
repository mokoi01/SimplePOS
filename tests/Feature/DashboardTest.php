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

    public function test_dashboard_calculates_sales_low_stock_and_the_weekly_chart(): void
    {
        $this->travelTo('2026-12-14 12:00:00');

        Schema::table('transactions', function (Blueprint $table): void {
            $table->decimal('total', 12, 2)->nullable();
        });
        Schema::table('products', function (Blueprint $table): void {
            $table->unsignedInteger('stock')->default(0);
        });

        $user = User::factory()->create();
        $today = now();
        $twoDaysAgo = $today->copy()->subDays(2);

        DB::table('transactions')->insert([
            ['total' => 12000, 'created_at' => $today, 'updated_at' => $today],
            ['total' => 7000, 'created_at' => $twoDaysAgo, 'updated_at' => $twoDaysAgo],
        ]);
        DB::table('products')->insert([
            ['stock' => 5, 'created_at' => $today, 'updated_at' => $today],
            ['stock' => 6, 'created_at' => $today, 'updated_at' => $today],
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk()
            ->assertViewHas('metrics', fn (array $metrics): bool => $metrics['totalProducts'] === 2
                && $metrics['totalTransactions'] === 2
                && (float) $metrics['totalSales'] === 19000.0
                && $metrics['lowStock'] === 1)
            ->assertViewHas('hasSalesOverview', true)
            ->assertViewHas('salesOverview', fn (array $chart): bool => count($chart['labels']) === 7
                && $chart['totals'][4] === 7000.0
                && $chart['totals'][6] === 12000.0)
            ->assertSee('id="sales-overview"', false)
            ->assertSeeText('Rp 19.000')
            ->assertSeeText('#2');
    }

    public function test_dashboard_handles_missing_metric_columns(): void
    {
        $this->travelTo('2026-12-14 12:00:00');

        $user = User::factory()->create();
        $timestamp = now();

        DB::table('transactions')->insert([
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ]);
        DB::table('products')->insert([
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk()
            ->assertViewHas('metrics', [
                'totalProducts' => 1,
                'totalTransactions' => 1,
                'totalSales' => null,
                'lowStock' => null,
            ])
            ->assertViewHas('hasSalesOverview', false)
            ->assertSeeText('Belum tersedia')
            ->assertSeeText('Grafik belum tersedia')
            ->assertDontSee('id="sales-overview"', false);
    }

    public function test_dashboard_handles_a_missing_transactions_table(): void
    {
        Schema::drop('transactions');

        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk()
            ->assertViewHas('metrics', [
                'totalProducts' => 0,
                'totalTransactions' => null,
                'totalSales' => null,
                'lowStock' => null,
            ])
            ->assertViewHas('hasSalesOverview', false)
            ->assertSeeText('Tabel transaksi belum tersedia')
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
