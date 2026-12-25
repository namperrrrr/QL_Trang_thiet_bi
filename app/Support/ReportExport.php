<?php

declare(strict_types=1);

namespace App\Support;

use DateTimeImmutable;
use Dompdf\Dompdf;
use Dompdf\Options;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;
use Throwable;

final class ReportExport
{
    public static function available(string $type): bool
    {
        $file = dirname(__DIR__, 2) . '/vendor/autoload.php';
        if (!is_file($file)) {
            return false;
        }
        try {
            require_once $file;
            return $type === 'xlsx'
                ? extension_loaded('zip') && extension_loaded('gd') && extension_loaded('mbstring') && class_exists(Spreadsheet::class)
                : extension_loaded('dom') && extension_loaded('mbstring') && class_exists(Dompdf::class);
        } catch (Throwable) {
            return false;
        }
    }

    public static function send(string $output, array $meta, array $report): void
    {
        $filename = 'bao-cao-' . $meta['type'] . '-' . substr($meta['time'], 0, 10);
        if ($output === 'xlsx') {
            self::excel($filename, $meta, $report);
            return;
        }
        $pdf = $output === 'pdf' && self::available('pdf');
        $landscape = max(array_map(static fn (array $table): int => count($table['columns']), $report['tables'])) > 6;
        if ($pdf) {
            try {
                $options = new Options(['isRemoteEnabled' => false, 'isPhpEnabled' => false, 'defaultFont' => 'DejaVu Sans']);
                $document = new Dompdf($options);
                $document->setPaper('A4', $landscape ? 'landscape' : 'portrait');
                $document->loadHtml(self::printHtml($meta, $report, $landscape, true), 'UTF-8');
                $document->render();
                $canvas = $document->getCanvas();
                $font = $document->getFontMetrics()->getFont('DejaVu Sans');
                $canvas->page_text($canvas->get_width() - 104, $canvas->get_height() - 22, 'Trang {PAGE_NUM}/{PAGE_COUNT}', $font, 8);
                $bytes = $document->output();
                self::headers('application/pdf', $filename . '.pdf');
                echo $bytes;
                return;
            } catch (Throwable $error) {
                error_log('Xuất PDF Tân Trào: ' . get_class($error));
            }
        }
        echo self::printHtml($meta, $report, $landscape, false);
    }

    private static function printHtml(array $meta, array $report, bool $landscape, bool $pdf): string
    {
        ob_start();
        try {
            require dirname(__DIR__) . '/Views/reports/print.php';
            return (string) ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }

    private static function excel(string $filename, array $meta, array $report): void
    {
        $file = tempnam(sys_get_temp_dir(), 'tantrao-xlsx-');
        if ($file === false) {
            throw new RuntimeException('Không mở được tệp xuất báo cáo.');
        }
        $book = new Spreadsheet();
        try {
            $book->getDefaultStyle()->getFont()->setName('Calibri');
            $sheet = $book->getActiveSheet()->setTitle('Tổng hợp');
            $line = 9;
            self::sheetHeading($sheet, $meta, ['Chỉ số', 'Giá trị']);
            foreach ($report['metrics'] as $label => $value) {
                $sheet->setCellValueExplicit('A' . $line, $label, DataType::TYPE_STRING);
                self::excelCell($sheet, 'B' . $line++, is_int($value) ? 'n' : 'money', $value, $meta['type']);
            }
            $sheet->getColumnDimension('A')->setWidth(48);
            $sheet->getColumnDimension('B')->setWidth(27);
            foreach ($report['tables'] as $id => $table) {
                $sheet = $book->createSheet()->setTitle($id);
                self::sheetHeading($sheet, $meta, array_values($table['columns']), $table['title']);
                $line = 9;
                foreach ($table['rows'] as $row) {
                    $column = 1;
                    foreach ($table['columns'] as $key => $label) {
                        self::excelCell($sheet, Coordinate::stringFromColumnIndex($column++) . $line, $key, $row[$key], $meta['type']);
                    }
                    $line++;
                }
                foreach (array_keys($table['columns']) as $index => $key) {
                    $letter = Coordinate::stringFromColumnIndex($index + 1);
                    $sheet->getColumnDimension($letter)->setWidth(in_array($key, ['damage', 'result'], true) ? 40 : 25);
                }
                if ($line > 9) {
                    $end = Coordinate::stringFromColumnIndex(count($table['columns'])) . ($line - 1);
                    $sheet->setAutoFilter('A8:' . $end);
                    $sheet->getStyle('A9:' . $end)->getAlignment()->setWrapText(true)->setVertical('top');
                }
            }
            $book->setActiveSheetIndex(0);
            (new Xlsx($book))->save($file);
            self::headers('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', $filename . '.xlsx');
            readfile($file);
        } finally {
            $book->disconnectWorksheets();
            unlink($file);
        }
    }

    private static function sheetHeading(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, array $meta, array $headers, ?string $subtitle = null): void
    {
        foreach ([
            'Trường THPT Tân Trào', $meta['title'] . ($subtitle === null ? '' : ' · ' . $subtitle),
            'Kỳ thống kê · ' . $meta['period'], 'Phạm vi · ' . $meta['scope'], 'Người xuất · ' . $meta['person'],
            'Thời gian xuất', $meta['note'],
        ] as $index => $text) {
            $sheet->setCellValueExplicit('A' . ($index + 1), $text, DataType::TYPE_STRING);
        }
        self::excelCell($sheet, 'B6', 'date', $meta['time'], 'metadata');
        foreach ($headers as $index => $text) {
            $sheet->setCellValueExplicit(Coordinate::stringFromColumnIndex($index + 1) . '8', $text, DataType::TYPE_STRING);
        }
        $last = Coordinate::stringFromColumnIndex(count($headers));
        $style = $sheet->getStyle('A8:' . $last . '8');
        $style->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF285DE0');
        $style->getAlignment()->setWrapText(true);
        $sheet->getRowDimension(8)->setRowHeight(31);
        $sheet->getStyle('A1:A2')->getFont()->setBold(true);
        $sheet->freezePane('A9');
    }

    private static function excelCell(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, string $cell, string $key, mixed $value, string $type): void
    {
        if ($value !== null && in_array($key, ReportFormat::DATES, true)) {
            $sheet->setCellValueExplicit($cell, Date::PHPToExcel(new DateTimeImmutable($value)), DataType::TYPE_NUMERIC);
            $sheet->getStyle($cell)->getNumberFormat()->setFormatCode($type === 'intakes' ? 'dd/mm/yyyy' : 'dd/mm/yyyy hh:mm');
        } elseif ($value !== null && ($key === 'money' || in_array($key, ReportFormat::COUNTS, true))) {
            $sheet->setCellValueExplicit($cell, $key === 'money' ? (float) $value : (int) $value, DataType::TYPE_NUMERIC);
            if ($key === 'money') {
                $sheet->getStyle($cell)->getNumberFormat()->setFormatCode('#,##0.00 "₫"');
            }
        } else {
            $sheet->setCellValueExplicit($cell, ReportFormat::cell($type, $key, $value), DataType::TYPE_STRING);
        }
    }

    private static function headers(string $mime, string $filename): void
    {
        header('Content-Type: ' . $mime);
        header('Content-Disposition: attachment; filename="' . $filename . '"');
    }
}
