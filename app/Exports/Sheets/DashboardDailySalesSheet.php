<?php

namespace App\Exports\Sheets;

use App\Exports\Concerns\SimplePosSheetStyle;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class DashboardDailySalesSheet implements FromCollection, WithCustomStartCell, WithEvents, WithHeadings, WithMapping, WithStrictNullComparison, WithTitle
{
    use SimplePosSheetStyle;

    private const HEADERS = [
        'No',
        'Tanggal',
        'Hari',
        'Total Transaksi',
        'Produk Terjual',
        'Rata-rata Transaksi',
        'Total Penjualan',
    ];

    private int $rowNumber = 0;

    public function __construct(
        private string $subtitle,
        private Collection $dailySales,
        private string $todayDate
    ) {}

    public function title(): string
    {
        return 'Rekap Harian';
    }

    public function startCell(): string
    {
        return 'A4';
    }

    public function headings(): array
    {
        return self::HEADERS;
    }

    public function collection(): Collection
    {
        return $this->dailySales;
    }

    public function map($row): array
    {
        $dateCarbon = Carbon::parse($row->date)->locale('id');

        return [
            ++$this->rowNumber,
            $dateCarbon->format('d-m-Y'),
            $dateCarbon->translatedFormat('l'),
            (int) $row->total_transactions,
            (int) $row->total_items,
            (float) $row->average_transaction,
            (float) $row->total_sales,
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $this->styleSheet($event->sheet->getDelegate());
            },
        ];
    }

    private function styleSheet(Worksheet $sheet): void
    {
        $colWidths = $this->applyBannerAndHeader($sheet, 'REKAP PENJUALAN HARIAN', $this->subtitle, self::HEADERS);

        if ($this->dailySales->isEmpty()) {
            $this->applyEmptyRow($sheet, 'G', 'Belum ada data rekap penjualan harian pada periode yang dipilih.');
        } else {
            $lastDataRow = 4 + $this->dailySales->count();
            $this->applyDataStyle($sheet, 'G', $lastDataRow);

            $sheet->getStyle("A5:B{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("C5:C{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("D5:E{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("D5:E{$lastDataRow}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle("F5:G{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("F5:G{$lastDataRow}")->getNumberFormat()->setFormatCode('"Rp "#,##0');

            foreach ($this->dailySales as $index => $item) {
                $row = 5 + $index;
                $dateCarbon = Carbon::parse($item->date)->locale('id');
                $dateText = $dateCarbon->format('d-m-Y');
                $dayText = $dateCarbon->translatedFormat('l');

                if ($item->date === $this->todayDate) {
                    $this->applyHighlightBadge($sheet, "C{$row}");
                }

                $sheet->getRowDimension($row)->setRowHeight(20);

                $this->trackWidth($colWidths, 'A', (string) ($index + 1));
                $this->trackWidth($colWidths, 'B', $dateText);
                $this->trackWidth($colWidths, 'C', $dayText);
                $this->trackWidth($colWidths, 'D', number_format((int) $item->total_transactions, 0, ',', '.'));
                $this->trackWidth($colWidths, 'E', number_format((int) $item->total_items, 0, ',', '.'));
                $this->trackWidth($colWidths, 'F', $this->formatRupiahText((float) $item->average_transaction));
                $this->trackWidth($colWidths, 'G', $this->formatRupiahText((float) $item->total_sales));
            }
        }

        $appliedWidths = $this->applyColumnWidths($sheet, $colWidths);
        $this->addLogo($sheet, $appliedWidths);
    }
}
