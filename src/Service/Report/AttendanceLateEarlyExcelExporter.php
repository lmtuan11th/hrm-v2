<?php
declare(strict_types=1);

namespace App\Service\Report;

use App\Exception\ApiProblemException;
use App\Service\Report\AttendanceLateEarlyReportService as Report;
use Cake\Core\Configure;
use DateTimeImmutable;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Throwable;

final class AttendanceLateEarlyExcelExporter
{
    private const GROUPS = [
        'employee_code' => 'Mã NV',
        'employee_name' => 'Tên nhân viên',
        'org_structure_name' => 'Bộ phận',
        'days' => 'Ngày vi phạm',
        'late_count' => 'Lượt đi trễ',
        'early_count' => 'Lượt về sớm',
        'late_minutes' => 'Phút đi trễ',
        'early_minutes' => 'Phút về sớm',
        'total_minutes' => 'Tổng phút',
        'review' => 'Dòng đối soát',
    ];

    /** Budget both sheets before allocating cells. Keep every PHP string literal. */
    public function create(array $report): Spreadsheet
    {
        $cells = (count($report['rows']) + 6) * count(Report::COLUMNS)
            + (count($report['groups']) + 6) * count(self::GROUPS);
        $limit = ini_parse_quantity((string)ini_get('memory_limit'));
        if ($cells > 180000 || ($limit > 0 && memory_get_usage(true) + $cells * 3200 + 16777216 > $limit)) {
            throw new ApiProblemException('Tệp Excel quá lớn. Hãy thu hẹp khoảng ngày hoặc bộ phận.', 422);
        }
        $book = new Spreadsheet();
        try {
            $book->setValueBinder((new StringValueBinder())->setNumericConversion(false)->setNullConversion(false));
            $book->getDefaultStyle()->getFont()->setName('Arial')->setSize(10);
            $detail = $book->getActiveSheet()->setTitle('Chi tiết trễ sớm');
            $summary = $book->createSheet()->setTitle('Tổng hợp nhân viên');
            $this->detail($detail, $report);
            $this->summary($summary, $report);
            $book->setActiveSheetIndex(0);

            return $book;
        } catch (Throwable $error) {
            $book->disconnectWorksheets();
            throw $error;
        }
    }

    /** Numeric datetimes preserve the actual calendar date, including overnight punches. */
    private function detail(Worksheet $sheet, array $report): void
    {
        $end = count($report['rows']) + 5;
        $this->layout($sheet, $report, Report::COLUMNS, $end, [
            7, 16, 28, 25, 20, 22, 22, 22, 22, 16, 18, 15, 14, 14, 14, 14, 16, 16, 16, 16, 14, 23, 28,
        ]);
        $sheet->getStyle("J6:J$end")->getNumberFormat()->setFormatCode('dd/mm/yyyy');
        $sheet->getStyle("M6:P$end")->getNumberFormat()->setFormatCode('hh:mm');
        $sheet->getStyle('Q6:U' . ($end + 1))->getNumberFormat()->setFormatCode('0.00');
        $times = ['M' => 'in_time', 'N' => 'out_time', 'O' => 'in_time_root', 'P' => 'out_time_root'];
        foreach ($report['rows'] as $index => $row) {
            $line = 6 + $index;
            $date = new DateTimeImmutable($row['work_date']);
            $row['work_date'] = Date::PHPToExcel($date);
            foreach ($times as $col => $key) {
                if (!$row[$key]) {
                    continue;
                }
                $time = new DateTimeImmutable($row[$key]);
                $row[$key] = Date::PHPToExcel($time);
                $diff = $date->diff($time->setTime(0, 0));
                if ($diff->days) {
                    $format = 'hh:mm" (' . $diff->format('%R%a') . ')"';
                    $sheet->getStyle($col . $line)->getNumberFormat()->setFormatCode($format);
                }
            }
            $this->write($sheet, $line, Report::COLUMNS, $row);
        }
        $sum = $report['summary'];
        $col = $report['filters']['minute_basis'] === 'original' ? 'Q' : 'S';
        $sheet->fromArray([$sum['late_minutes'], $sum['early_minutes']], null, $col . ($end + 1), true);
        $sheet->setCellValue('U' . ($end + 1), $sum['total_minutes']);
    }

    /** Employee transfers have separate rows per historical department. */
    private function summary(Worksheet $sheet, array $report): void
    {
        $end = count($report['groups']) + 5;
        $this->layout($sheet, $report, self::GROUPS, $end, [16, 30, 30, 16, 16, 16, 16, 16, 16, 16]);
        $sheet->getStyle('G6:I' . ($end + 1))->getNumberFormat()->setFormatCode('0.00');
        foreach ($report['groups'] as $index => $group) {
            $this->write($sheet, 6 + $index, self::GROUPS, $group);
        }
        $this->write($sheet, $end + 1, self::GROUPS, $report['summary']);
    }

    /** Strict comparison keeps numeric zero distinct from empty cells. */
    private function write(Worksheet $sheet, int $line, array $columns, array $row): void
    {
        $values = array_map(static fn(string $key) => $row[$key] ?? null, array_keys($columns));
        $sheet->fromArray($values, null, "A$line", true);
    }

    /** Use one caption, period, basis and totals convention for the entire workbook. */
    private function layout(Worksheet $sheet, array $report, array $columns, int $end, array $widths): void
    {
        $filters = $report['filters'];
        $last = Coordinate::stringFromColumnIndex(count($columns));
        $total = $end + 1;
        $titles = [
            (string)Configure::read('App.companyName', Configure::read('App.name', 'HRM')),
            'BÁO CÁO ĐI TRỄ, VỀ SỚM · ' . (new DateTimeImmutable($filters['date_from']))->format('d/m/Y')
                . ' – ' . (new DateTimeImmutable($filters['date_to']))->format('d/m/Y'),
            $report['basis_label'] . ' · ' . Report::VIOLATIONS[$filters['violation_type']]
                . ' · ' . $report['summary']['employees'] . ' nhân viên có vi phạm',
            'Tổng chỉ cộng phút đã xác định. (+1) là ngày kế tiếp. Tách dòng tổng hợp khi đổi bộ phận. '
                . implode(' ', $report['warnings']),
        ];
        foreach ($titles as $index => $title) {
            $n = $index + 1;
            $sheet->mergeCells("A$n:J$n")->setCellValue("A$n", $title);
            $sheet->getRowDimension($n)->setRowHeight($n === 4 ? 34 : 22);
        }
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A4')->getAlignment()->setWrapText(true);
        $sheet->fromArray(array_values($columns), null, 'A5', true);
        foreach ($widths as $index => $width) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($index + 1))->setWidth($width);
        }
        $sheet->mergeCells("A$total:C$total")->setCellValue("A$total", 'Tổng cộng');
        $sheet->getStyle("A5:$last$total")->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('CCD7E2');
        foreach ([5, $total] as $n) {
            $style = $sheet->getStyle("A$n:$last$n");
            $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('DFECF7');
            $style->getFont()->setBold(true);
            $style->getAlignment()->setVertical('center')->setWrapText(true);
        }
        $sheet->getRowDimension(5)->setRowHeight(38);
        $sheet->setAutoFilter("A5:$last$end")->freezePane('D6');
    }
}
