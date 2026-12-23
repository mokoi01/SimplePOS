<?php

namespace App\Exports\Concerns;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

trait SimplePosSheetStyle
{
    private function applyBannerAndHeader(
        Worksheet $sheet,
        string $title,
        string $subtitle,
        array $headers
    ): array {
        $sheet->getParent()?->getDefaultStyle()->getFont()->setName('Calibri')->setSize(11);
        $sheet->setShowGridlines(true);

        $lastCol = Coordinate::stringFromColumnIndex(count($headers));

        // 1. Banner judul besar (navy sama dengan dashboard)
        $sheet->mergeCells("A1:{$lastCol}3");
        $sheet->setCellValue('A1', "{$title}\n{$subtitle}");
        $sheet->getStyle("A1:{$lastCol}3")->applyFromArray([
            'font' => [
                'name' => 'Calibri',
                'size' => 14,
                'bold' => true,
                'color' => ['argb' => 'FFFFFFFF'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['argb' => 'FF163A63'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
        ]);
        // 3 baris × 20 pt = 60 pt (±80 px) agar logo 50 px pas di tengah vertikal
        $sheet->getRowDimension(1)->setRowHeight(20);
        $sheet->getRowDimension(2)->setRowHeight(20);
        $sheet->getRowDimension(3)->setRowHeight(20);

        // 2. Header kolom (biru lembut senada dashboard, teks navy)
        $sheet->getStyle("A4:{$lastCol}4")->applyFromArray([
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
                'horizontal' => Alignment::HORIZONTAL_CENTER,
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
        $sheet->getRowDimension(4)->setRowHeight(26);

        $colWidths = [];
        foreach ($headers as $index => $label) {
            $col = Coordinate::stringFromColumnIndex($index + 1);
            $colWidths[$col] = mb_strlen($label);
        }

        return $colWidths;
    }

    private function applyDataStyle(Worksheet $sheet, string $lastCol, int $lastDataRow): void
    {
        $sheet->getStyle("A5:{$lastCol}{$lastDataRow}")->applyFromArray([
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
    }

    private function applyEmptyRow(Worksheet $sheet, string $lastCol, string $message): void
    {
        $sheet->mergeCells("A5:{$lastCol}5");
        $sheet->setCellValue('A5', $message);
        $sheet->getStyle("A5:{$lastCol}5")->applyFromArray([
            'font' => [
                'name' => 'Calibri',
                'size' => 11,
                'color' => ['argb' => 'FF1E293B'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['argb' => 'FFB6C4D4'],
                ],
            ],
        ]);
        $sheet->getRowDimension(5)->setRowHeight(24);
    }

    private function applyHighlightBadge(Worksheet $sheet, string $cellCoordinate): void
    {
        $sheet->getStyle($cellCoordinate)->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['argb' => 'FF137333'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['argb' => 'FFE6F4EA'],
            ],
        ]);
    }

    private function trackWidth(array &$widths, string $col, string $text): void
    {
        $length = mb_strlen($text);
        if (! isset($widths[$col]) || $length > $widths[$col]) {
            $widths[$col] = $length;
        }
    }

    private function applyColumnWidths(Worksheet $sheet, array $colWidths, array $minOverrides = []): array
    {
        $applied = [];

        foreach ($colWidths as $col => $maxLen) {
            $defaultMin = $col === 'A' ? 6 : 12;
            $minWidth = $minOverrides[$col] ?? $defaultMin;
            $width = max($minWidth, ($maxLen * 1.15) + 4);
            $sheet->getColumnDimension($col)->setWidth($width);
            $applied[$col] = $width;
        }

        return $applied;
    }

    private function addLogo(Worksheet $sheet, array $appliedWidths): void
    {
        $logoPath = public_path('logo.jpg');

        if (! is_file($logoPath)) {
            return;
        }

        $imageSize = @getimagesize($logoPath);
        if (! $imageSize || $imageSize[0] <= 0 || $imageSize[1] <= 0) {
            return;
        }

        $bannerHeightPx = 80;
        $logoHeight = 50;
        $logoWidth = (int) round($logoHeight * ($imageSize[0] / $imageSize[1]));
        $paddingRight = 12;

        $cols = array_reverse(array_keys($appliedWidths));
        $accumulatedPx = 0;
        $anchorCol = $cols[count($cols) - 1] ?? 'A';
        $offsetX = 0;

        foreach ($cols as $col) {
            $cellPx = (int) round(($appliedWidths[$col] * 7) + 5);
            $accumulatedPx += $cellPx;

            if ($accumulatedPx >= ($logoWidth + $paddingRight)) {
                $anchorCol = $col;
                $offsetX = $accumulatedPx - $logoWidth - $paddingRight;
                break;
            }
        }

        $offsetY = max(0, (int) round(($bannerHeightPx - $logoHeight) / 2));

        $drawing = new Drawing;
        $drawing->setName('SimplePOS Logo');
        $drawing->setDescription('Logo SimplePOS');
        $drawing->setPath($logoPath);
        $drawing->setResizeProportional(true);
        $drawing->setHeight($logoHeight);
        $drawing->setCoordinates($anchorCol.'1');
        $drawing->setOffsetX($offsetX);
        $drawing->setOffsetY($offsetY);
        $drawing->setWorksheet($sheet);
    }

    private function formatRupiahText(float $value): string
    {
        return 'Rp '.number_format($value, 0, ',', '.');
    }
}
