<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class TransactionsPerDateSheet implements
    FromCollection,
    WithHeadings,
    WithMapping,
    WithCustomStartCell,
    WithTitle,
    WithStrictNullComparison,
    WithEvents
{
    private const HEADERS = [
        'No',
        'Kode Transaksi',
        'Tanggal & Waktu',
        'Kasir',
        'Total Item',
        'Kode Diskon',
        'Subtotal',
        'Diskon',
        'Total Transaksi',
        'Nominal Bayar',
        'Kembalian',
    ];

    private int $rowNumber = 0;

    public function __construct(
        private string $sheetTitle,
        private string $subtitle,
        private Collection $transactions
    ) {}

    public function title(): string
    {
        return $this->sheetTitle;
    }

    // Header kolom dimulai di baris 4; baris 1-3 dipakai banner judul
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
        return $this->transactions;
    }

    public function map($trx): array
    {
        return [
            ++$this->rowNumber,
            (string) $trx->transaction_code,
            $trx->transaction_date?->format('d-m-Y H:i:s') ?? '-',
            (string) ($trx->user?->username ?? '-'),
            (int) ($trx->total_items ?? 0),
            $trx->discount_code ?: '-',
            (float) $trx->subtotal_amount,
            (float) $trx->discount_amount,
            (float) $trx->total_amount,
            (float) $trx->paid_amount,
            (float) $trx->change_amount,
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
        $sheet->getParent()?->getDefaultStyle()->getFont()->setName('Calibri')->setSize(11);
        $sheet->setShowGridlines(true);

        $lastCol = Coordinate::stringFromColumnIndex(count(self::HEADERS)); // 'K'

        // 1. Banner judul besar (warna navy persis sidebar & kartu Total Sales dashboard)
        $sheet->mergeCells("A1:{$lastCol}3");
        $sheet->setCellValue('A1', "RIWAYAT TRANSAKSI\n{$this->subtitle}");
        $sheet->getStyle("A1:{$lastCol}3")->applyFromArray([
            'font' => [
                'name'  => 'Calibri',
                'size'  => 14,
                'bold'  => true,
                'color' => ['argb' => 'FFFFFFFF'],
            ],
            'fill' => [
                'fillType'   => Fill::FILL_SOLID,
                'startColor' => ['argb' => 'FF163A63'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
                'wrapText'   => true,
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(18);
        $sheet->getRowDimension(2)->setRowHeight(18);
        $sheet->getRowDimension(3)->setRowHeight(18);

        // 2. Header kolom (biru lembut senada dashboard, teks navy)
        $sheet->getStyle("A4:{$lastCol}4")->applyFromArray([
            'font' => [
                'name'  => 'Calibri',
                'size'  => 10,
                'bold'  => true,
                'color' => ['argb' => 'FF163A63'],
            ],
            'fill' => [
                'fillType'   => Fill::FILL_SOLID,
                'startColor' => ['argb' => 'FFDCE6F1'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color'       => ['argb' => 'FF8FA8C2'],
                ],
                'bottom' => [
                    'borderStyle' => Border::BORDER_MEDIUM,
                    'color'       => ['argb' => 'FF163A63'],
                ],
            ],
        ]);
        $sheet->getRowDimension(4)->setRowHeight(26);

        // Catat lebar awal dari teks header
        $colWidths = [];
        foreach (self::HEADERS as $index => $label) {
            $col = Coordinate::stringFromColumnIndex($index + 1);
            $colWidths[$col] = mb_strlen($label);
        }

        // Jika data kosong pada periode yang dipilih
        if ($this->transactions->isEmpty()) {
            $sheet->mergeCells("A5:{$lastCol}5");
            $sheet->setCellValue('A5', 'Tidak ada data transaksi pada periode yang dipilih.');
            $sheet->getStyle("A5:{$lastCol}5")->applyFromArray([
                'font' => [
                    'color' => ['argb' => 'FF1E293B'],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical'   => Alignment::VERTICAL_CENTER,
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color'       => ['argb' => 'FFB6C4D4'],
                    ],
                ],
            ]);
            $sheet->getRowDimension(5)->setRowHeight(24);
            $this->applyColumnWidths($sheet, $colWidths);
            return;
        }

        $lastDataRow = 4 + $this->transactions->count();

        // 3. Gaya umum baris data (A5:K...) tanpa baris TOTAL
        $sheet->getStyle("A5:{$lastCol}{$lastDataRow}")->applyFromArray([
            'font' => [
                'name'  => 'Calibri',
                'size'  => 11,
                'color' => ['argb' => 'FF1E293B'],
            ],
            'alignment' => [
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color'       => ['argb' => 'FFB6C4D4'],
                ],
            ],
        ]);

        $sheet->getStyle("A5:A{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("E5:F{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("E5:E{$lastDataRow}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle("G5:K{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("G5:K{$lastDataRow}")->getNumberFormat()->setFormatCode('"Rp "#,##0');

        // Aksen badge diskon aktif & hitung lebar teks terpanjang tiap kolom
        foreach ($this->transactions as $index => $trx) {
            $row          = 5 + $index;
            $discountCode = $trx->discount_code ?: '-';
            $totalItems   = (int) ($trx->total_items ?? 0);

            if ($trx->discount_code) {
                $sheet->getStyle("F{$row}")->applyFromArray([
                    'font' => [
                        'bold'  => true,
                        'color' => ['argb' => 'FF137333'],
                    ],
                    'fill' => [
                        'fillType'   => Fill::FILL_SOLID,
                        'startColor' => ['argb' => 'FFE6F4EA'],
                    ],
                ]);
            }

            $sheet->getRowDimension($row)->setRowHeight(20);

            $this->trackWidth($colWidths, 'A', (string) ($index + 1));
            $this->trackWidth($colWidths, 'B', (string) $trx->transaction_code);
            $this->trackWidth($colWidths, 'C', $trx->transaction_date?->format('d-m-Y H:i:s') ?? '-');
            $this->trackWidth($colWidths, 'D', (string) ($trx->user?->username ?? '-'));
            $this->trackWidth($colWidths, 'E', number_format($totalItems, 0, ',', '.'));
            $this->trackWidth($colWidths, 'F', $discountCode);
            $this->trackWidth($colWidths, 'G', $this->formatRupiahText((float) $trx->subtotal_amount));
            $this->trackWidth($colWidths, 'H', $this->formatRupiahText((float) $trx->discount_amount));
            $this->trackWidth($colWidths, 'I', $this->formatRupiahText((float) $trx->total_amount));
            $this->trackWidth($colWidths, 'J', $this->formatRupiahText((float) $trx->paid_amount));
            $this->trackWidth($colWidths, 'K', $this->formatRupiahText((float) $trx->change_amount));
        }

        $this->applyColumnWidths($sheet, $colWidths);
    }

    private function trackWidth(array &$widths, string $col, string $text): void
    {
        $length = mb_strlen($text);
        if (!isset($widths[$col]) || $length > $widths[$col]) {
            $widths[$col] = $length;
        }
    }

    private function applyColumnWidths(Worksheet $sheet, array $colWidths): void
    {
        foreach ($colWidths as $col => $maxLen) {
            $minWidth = $col === 'A' ? 6 : 12;
            $sheet->getColumnDimension($col)->setWidth(max($minWidth, ($maxLen * 1.15) + 4));
        }
    }

    private function formatRupiahText(float $value): string
    {
        return 'Rp ' . number_format($value, 0, ',', '.');
    }
}