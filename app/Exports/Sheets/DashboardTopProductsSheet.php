<?php

namespace App\Exports\Sheets;

use App\Exports\Concerns\SimplePosSheetStyle;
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

class DashboardTopProductsSheet implements FromCollection, WithCustomStartCell, WithEvents, WithHeadings, WithMapping, WithStrictNullComparison, WithTitle
{
    use SimplePosSheetStyle;

    private const HEADERS = [
        'Peringkat',
        'Kode Produk',
        'Nama Produk',
        'Kategori',
        'Qty Terjual',
        'Total Penjualan',
    ];

    private int $rank = 0;

    public function __construct(
        private string $subtitle,
        private Collection $topProducts
    ) {}

    public function title(): string
    {
        return 'Top 5 Produk';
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
        return $this->topProducts;
    }

    public function map($row): array
    {
        return [
            ++$this->rank,
            (string) $row->product_code,
            (string) $row->product_name,
            (string) ($row->category_name ?? '-'),
            (int) $row->total_qty,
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
        $colWidths = $this->applyBannerAndHeader($sheet, 'TOP 5 SELLING PRODUCTS', $this->subtitle, self::HEADERS);

        if ($this->topProducts->isEmpty()) {
            $this->applyEmptyRow($sheet, 'F', 'Belum ada data penjualan produk pada periode yang dipilih.');
        } else {
            $lastDataRow = 4 + $this->topProducts->count();
            $this->applyDataStyle($sheet, 'F', $lastDataRow);

            $sheet->getStyle("A5:B{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("E5:E{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("E5:E{$lastDataRow}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle("F5:F{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("F5:F{$lastDataRow}")->getNumberFormat()->setFormatCode('"Rp "#,##0');

            // Sorot produk peringkat 1
            $this->applyHighlightBadge($sheet, 'A5');

            foreach ($this->topProducts as $index => $item) {
                $row = 5 + $index;
                $sheet->getRowDimension($row)->setRowHeight(20);

                $this->trackWidth($colWidths, 'A', (string) ($index + 1));
                $this->trackWidth($colWidths, 'B', (string) $item->product_code);
                $this->trackWidth($colWidths, 'C', (string) $item->product_name);
                $this->trackWidth($colWidths, 'D', (string) ($item->category_name ?? '-'));
                $this->trackWidth($colWidths, 'E', number_format((int) $item->total_qty, 0, ',', '.'));
                $this->trackWidth($colWidths, 'F', $this->formatRupiahText((float) $item->total_sales));
            }
        }

        $appliedWidths = $this->applyColumnWidths($sheet, $colWidths, ['A' => 11]);
        $this->addLogo($sheet, $appliedWidths);
    }
}
