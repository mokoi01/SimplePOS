<?php

namespace App\Exports;

use App\Exports\Sheets\DashboardDailySalesSheet;
use App\Exports\Sheets\DashboardSummarySheet;
use App\Exports\Sheets\DashboardTopProductsSheet;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class DashboardExport implements Export, WithMultipleSheets
{
    public function __construct(
        private string $subtitle,
        private string $todayDate,
        private string $todayLabel,
        private array $filteredMetrics,
        private array $todayMetrics,
        private Collection $topProducts,
        private Collection $dailySales,
        private array $metaInfo
    ) {}

    public function sheets(): array
    {
        return [
            new DashboardSummarySheet(
                $this->subtitle,
                $this->todayLabel,
                $this->filteredMetrics,
                $this->todayMetrics,
                $this->metaInfo
            ),
            new DashboardTopProductsSheet(
                $this->subtitle,
                $this->topProducts
            ),
            new DashboardDailySalesSheet(
                $this->subtitle,
                $this->dailySales,
                $this->todayDate
            ),
        ];
    }
}
