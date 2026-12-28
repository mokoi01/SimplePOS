<?php

namespace App\Exports\Sheets;

use App\Exports\Concerns\SimplePosSheetStyle;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class DashboardSummarySheet implements FromArray, WithCustomStartCell, WithEvents, WithHeadings, WithStrictNullComparison, WithTitle
{
    use SimplePosSheetStyle;

    public function __construct(
        private string $subtitle,
        private string $todayLabel,
        private array $filteredMetrics,
        private array $todayMetrics,
        private array $metaInfo
    ) {}

    public function title(): string
    {
        return 'Ringkasan';
    }

    public function startCell(): string
    {
        return 'A4';
    }

    private function headerRow(): array
    {
        return [
            'Indikator',
            'Sesuai Filter',
            "Hari Ini ({$this->todayLabel})",
            'Keterangan',
        ];
    }

    public function headings(): array
    {
        return $this->headerRow();
    }

    public function array(): array
    {
        return [
            [
                'Total Penjualan',
                (float) $this->filteredMetrics['total_sales'],
                (float) $this->todayMetrics['total_sales'],
                'Total pendapatan bersih transaksi',
            ],
            [
                'Total Transaksi',
                (int) $this->filteredMetrics['total_transactions'],
                (int) $this->todayMetrics['total_transactions'],
                'Jumlah transaksi tersimpan',
            ],
            [
                'Produk terjual',
                (int) $this->filteredMetrics['products_sold'],
                (int) $this->todayMetrics['products_sold'],
                'Total kuantitas produk terjual',
            ],
            [
                'Rata-rata Transaksi',
                (float) $this->filteredMetrics['average_transaction'],
                (float) $this->todayMetrics['average_transaction'],
                'Rata-rata nilai per transaksi',
            ],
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
        $headers = $this->headerRow();
        $colWidths = $this->applyBannerAndHeader($sheet, 'LAPORAN DASHBOARD', $this->subtitle, $headers);

        $this->applyDataStyle($sheet, 'D', 8);

        // Baris KPI: label rata kiri & tebal, angka rata kanan
        $sheet->getStyle('A5:A8')->getFont()->setBold(true);
        $sheet->getStyle('A5:A8')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $sheet->getStyle('B5:C8')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle('D5:D8')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

        // Format Rupiah untuk Total Sales (baris 5) & Average Transaction (baris 8)
        $sheet->getStyle('B5:C5')->getNumberFormat()->setFormatCode('"Rp "#,##0');
        $sheet->getStyle('B6:C7')->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle('B8:C8')->getNumberFormat()->setFormatCode('"Rp "#,##0');

        // Aksen lembut untuk menandai kolom laporan hari ini
        $sheet->getStyle('B5:C5')->getFont()->setBold(true);
        $this->applyHighlightBadge($sheet, 'C5');

        for ($r = 5; $r <= 8; $r++) {
            $sheet->getRowDimension($r)->setRowHeight(22);
        }

        // Hitung lebar kolom dari baris tabel KPI (tanpa menghitung merge cell banner/info)
        foreach ($this->array() as $rowValues) {
            $this->trackWidth($colWidths, 'A', (string) $rowValues[0]);
            $this->trackWidth($colWidths, 'D', (string) $rowValues[3]);
        }
        $this->trackWidth($colWidths, 'B', $this->formatRupiahText((float) $this->filteredMetrics['total_sales']));
        $this->trackWidth($colWidths, 'B', $this->formatRupiahText((float) $this->filteredMetrics['average_transaction']));
        $this->trackWidth($colWidths, 'C', $this->formatRupiahText((float) $this->todayMetrics['total_sales']));
        $this->trackWidth($colWidths, 'C', $this->formatRupiahText((float) $this->todayMetrics['average_transaction']));

        // Jarak 1 baris kosong + blok Informasi Laporan
        $sheet->getRowDimension(9)->setRowHeight(12);

        $sheet->mergeCells('A10:D10');
        $sheet->setCellValue('A10', 'INFORMASI LAPORAN');
        $sheet->getStyle('A10:D10')->applyFromArray([
            'font' => [
                'name' => 'Calibri',
                'size' => 10,
                'bold' => true,
                'color' => ['argb' => 'FF163A63'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['argb' => 'FFDCE6F1'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_LEFT,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['argb' => 'FF8FA8C2'],
                ],
                'bottom' => [
                    'borderStyle' => Border::BORDER_MEDIUM,
                    'color' => ['argb' => 'FF163A63'],
                ],
            ],
        ]);
        $sheet->getRowDimension(10)->setRowHeight(24);

        $infoRows = [
            11 => ['Periode Filter', $this->metaInfo['period']],
            12 => ['Filter Produk', $this->metaInfo['product']],
            13 => ['Tanggal Export', $this->metaInfo['exported_at']],
            14 => ['Diekspor Oleh', $this->metaInfo['exported_by']],
        ];

        foreach ($infoRows as $row => [$label, $value]) {
            $sheet->mergeCells("B{$row}:D{$row}");
            $sheet->setCellValue("A{$row}", $label);
            $sheet->setCellValue("B{$row}", $value);
            $sheet->getRowDimension($row)->setRowHeight(20);
        }

        $sheet->getStyle('A11:D14')->applyFromArray([
            'font' => [
                'name' => 'Calibri',
                'size' => 11,
                'color' => ['argb' => 'FF1E293B'],
            ],
            'alignment' => [
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['argb' => 'FFB6C4D4'],
                ],
            ],
        ]);
        $sheet->getStyle('A11:A14')->getFont()->setBold(true);

        // Lebar minimum agar judul di tengah banner tidak bertabrakan dengan logo di kanan
        $appliedWidths = $this->applyColumnWidths($sheet, $colWidths, [
            'A' => 28,
            'B' => 24,
            'C' => 26,
            'D' => 36,
        ]);
        $this->addLogo($sheet, $appliedWidths);
    }
}
