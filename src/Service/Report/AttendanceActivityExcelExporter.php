<?php
declare(strict_types=1);

namespace App\Service\Report;

use App\Exception\ApiProblemException;
use DateTimeImmutable;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Throwable;

/** Format the already filtered projection, including dynamic columns, without querying data. */
final class AttendanceActivityExcelExporter
{
    /** All strings stay literal, including leading zeroes and formula-like employee names. */
    public function create(string $title, array $data): Spreadsheet
    {
        $cells = 0;
        foreach ($data['sheets'] as $sheet) {
            $cells += ($sheet['total'] + 6) * count($sheet['columns']);
        }
        $limit = ini_parse_quantity((string)ini_get('memory_limit'));
        if ($cells > 180000 || ($limit > 0 && memory_get_usage(true) + $cells * 3200 + 16777216 > $limit)) {
            throw new ApiProblemException('Tệp quá lớn. Hãy giảm số ngày hoặc số bộ phận.', 422);
        }
        $book = new Spreadsheet();
        try {
            $book->setValueBinder((new StringValueBinder())->setNumericConversion(false)->setNullConversion(false));
            $book->getDefaultStyle()->getFont()->setName('Arial')->setSize(10);
            foreach (array_values($data['sheets']) as $index => $sheet) {
                $page = $index ? $book->createSheet() : $book->getActiveSheet();
                $this->write($page, $sheet, $title, $data);
            }
            $book->setActiveSheetIndex(0);

            return $book;
        } catch (Throwable $error) {
            $book->disconnectWorksheets();
            throw $error;
        }
    }

    /** Keep dates numeric in the workbook while codes always remain text. */
    private function write(Worksheet $page, array $sheet, string $title, array $data): void
    {
        $page->setTitle($sheet['title']);
        $columns = $sheet['columns'];
        $last = Coordinate::stringFromColumnIndex(count($columns));
        $span = Coordinate::stringFromColumnIndex(min(count($columns), 8));
        $end = $sheet['total'] + 5;
        $total = $end + 1;
        $headers = [
            mb_strtoupper($title) . ' · ' . $sheet['title'],
            'Từ ' . $data['from'] . ' đến ' . $data['to'] . ' · Xuất lúc ' . $data['as_of'],
            'Bộ lọc · ' . $data['selection'],
            'Ô trống là chưa xác định hoặc không áp dụng. Tổng chỉ cộng số đã biết. ' . implode(' ', $data['warnings']),
        ];
        foreach ($headers as $index => $text) {
            $n = $index + 1;
            $page->mergeCells("A$n:$span$n")->setCellValue("A$n", $text);
            $page->getRowDimension($n)->setRowHeight($n > 2 ? 42 : 23);
        }
        $page->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $page->getStyle('A3:A4')->getAlignment()->setWrapText(true);
        $page->fromArray(array_values($columns), null, 'A5', true);
        $page->getRowDimension(5)->setRowHeight(38);
        $totals = $sheet['totals'];
        $totals[array_key_first($columns)] = 'Tổng cộng';
        $letters = [];
        foreach (array_keys($columns) as $i => $key) {
            $letter = Coordinate::stringFromColumnIndex($i + 1);
            $letters[$key] = $letter;
            $width = match ($key) {
                'number' => 8,
                'employee_name', 'department', 'name', 'type', 'policy', 'state', 'payment' => 30,
                'reason', 'note', 'sources' => 48,
                'start', 'end', 'calculated_at' => 23,
                default => 17,
            };
            $page->getColumnDimension($letter)->setWidth($width);
            $style = $page->getStyle("{$letter}6:$letter$total");
            $format = match ($key) {
                'date', 'source_date' => 'dd/mm/yyyy',
                'start', 'end', 'calculated_at' => 'dd/mm/yyyy hh:mm',
                'number', 'count', 'employees', 'orders', 'rests', 'turns', 'verified', 'unpaid' => '0',
                default => '0.00##',
            };
            $style->getNumberFormat()->setFormatCode($format);
            if (in_array($key, ['reason', 'note', 'sources', 'department'], true)) {
                $style->getAlignment()->setWrapText(true);
            }
        }
        $line = 6;
        foreach ($sheet['rows'] as $row) {
            $values = [];
            foreach ($letters as $key => $letter) {
                $value = $row[$key] ?? null;
                if ($value && in_array($key, ['date', 'source_date', 'start', 'end', 'calculated_at'], true)) {
                    $value = Date::PHPToExcel(new DateTimeImmutable($value));
                }
                if ($value && in_array($key, ['state', 'status', 'verification'], true)) {
                    $ok = in_array($value, ['Đã duyệt', 'Đã tính công', 'Đã xác nhận'], true);
                    $page->getStyle($letter . $line)->getFill()->setFillType(Fill::FILL_SOLID)
                        ->getStartColor()->setRGB($ok ? 'DDF6E7' : 'FFE6C6');
                }
                $values[] = $value;
            }
            $page->fromArray($values, null, 'A' . $line++, true);
        }
        $values = array_map(static fn($key) => $totals[$key] ?? null, array_keys($columns));
        $page->fromArray($values, null, "A$total", true);
        $page->getStyle("A5:$last$total")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        foreach ([5, $total] as $n) {
            $style = $page->getStyle("A$n:$last$n");
            $style->getAlignment()->setWrapText(true);
            $style->getFont()->setBold(true);
            $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('D9E8F6');
        }
        $page->setAutoFilter("A5:$last$end")->freezePane('D6');
    }
}
