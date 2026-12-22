<?php

namespace App\Exports;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class TransactionsExport implements Export, WithMultipleSheets
{
    public function __construct(
        private Collection $transactions,
        private ?string $startDate = null,
        private ?string $endDate = null
    ) {}

    public function sheets(): array
    {
        $grouped = $this->transactions
            ->groupBy(fn ($trx) => $trx->transaction_date->format('Y-m-d'))
            ->sortKeys(); // Ganti ke sortKeysDesc() jika ingin tanggal terbaru di tab paling kiri

        // Jika tidak ada transaksi sama sekali, tetap buat 1 sheet agar file tidak error
        if ($grouped->isEmpty()) {
            return [
                new TransactionsPerDateSheet(
                    'Riwayat Transaksi',
                    $this->formatEmptySubtitle(),
                    collect()
                ),
            ];
        }

        $sheets = [];

        foreach ($grouped as $dateKey => $dayTransactions) {
            $dateCarbon = Carbon::parse($dateKey)->locale('id');

            $sheets[] = new TransactionsPerDateSheet(
                $dateCarbon->translatedFormat('d M Y'),      // Nama tab (misal: 22 Des 2026)
                $dateCarbon->translatedFormat('l, d F Y'),   // Subjudul (misal: Selasa, 22 Desember 2026)
                $dayTransactions->values()
            );
        }

        return $sheets;
    }

    private function formatEmptySubtitle(): string
    {
        if ($this->startDate && $this->endDate) {
            return 'Periode: '
                .Carbon::parse($this->startDate)->locale('id')->translatedFormat('d F Y')
                .' - '
                .Carbon::parse($this->endDate)->locale('id')->translatedFormat('d F Y');
        }

        return Carbon::now()->locale('id')->translatedFormat('l, d F Y');
    }
}
