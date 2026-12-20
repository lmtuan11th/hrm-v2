<?php
declare(strict_types=1);

namespace App\Service\Report;

use App\Exception\ApiProblemException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Throwable;

final class AttendanceTimesheetExcelExporter
{
    /** Keep one workbook in memory. Large filters must be narrowed, never silently truncated. */
    public function create(array $report): Spreadsheet
    {
        $rows = $report['metadata']['total'] + count($report['groups']);
        $memory = ini_parse_quantity((string)ini_get('memory_limit'));
        $estimate = $rows * (count($report['dates']) + count($report['columns']) + 15) * 3200 + 16777216;
        if ($report['metadata']['total'] > 1000 || ($memory > 0 && memory_get_usage(true) + $estimate > $memory)) {
            throw new ApiProblemException('Báo cáo vượt giới hạn xuất. Hãy lọc theo đơn vị hoặc nhóm nhân viên.', 422);
        }
        $book = new Spreadsheet();
        try {
            // Every PHP string remains text, including leading zeroes, dates, and =,+,-,@ prefixes.
            $book->setValueBinder((new StringValueBinder())->setNumericConversion(false)->setNullConversion(false));
            $book->getDefaultStyle()->getFont()->setName('Arial')->setSize(10);
            $this->timesheet($book->getActiveSheet()->setTitle('Bảng chấm công'), $report);
            $this->legend($book->createSheet()->setTitle('Ký hiệu công'), $report['legend']);
            if ($report['metadata']['warned']) {
                $this->warnings($book->createSheet()->setTitle('Đối soát'), $report['groups']);
            }
            $this->dutySummary($book, $report);
            $book->setActiveSheetIndex(0);

            return $book;
        } catch (Throwable $error) {
            $book->disconnectWorksheets();
            throw $error;
        }
    }

    /** The first four columns and both header rows remain visible when scrolling. */
    private function timesheet(Worksheet $sheet, array $report): void
    {
        $dates = $report['dates'];
        $symbols = array_column($report['legend'], null, 'id');
        $period = $report['period'];
        $start = 5 + count($dates);
        $summary = Coordinate::stringFromColumnIndex($start);
        $indexes = array_flip(array_keys($report['columns']));
        $ot = Coordinate::stringFromColumnIndex($start + $indexes['total_overtime_hours']);
        $total = Coordinate::stringFromColumnIndex($start + $indexes['total_work_days']);
        $lastIndex = $start + count($report['columns']);
        $last = Coordinate::stringFromColumnIndex($lastIndex);
        $filters = [];
        foreach ($report['filters'] as $name => $value) {
            if (!in_array($name, ['attendance_month', 'period'], true)) {
                $filters[] = $name . '=' . (is_array($value) ? implode(',', $value) : $value);
            }
        }
        $heading = [
            $report['organization'],
            'BẢNG CHẤM CÔNG · ' . $period['month'],
            $period['date_from'] . ' – ' . $period['date_to']
                . '   |   Truy xuất ' . $report['metadata']['retrieved_at'],
            'Lọc · ' . ($filters ? implode(' · ', $filters) : 'Tất cả')
                . '    |    Tổng chỉ gồm số đã biết. Ô trống chưa xác định.',
        ];
        foreach ($heading as $i => $label) {
            $row = $i + 1;
            $sheet->mergeCells("A$row:$last$row")->setCellValue("A$row", $label);
            $sheet->getRowDimension($row)->setRowHeight($row === 2 ? 26 : 19);
        }
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(15);
        $sheet->getStyle("A1:{$last}4")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        foreach (['STT', 'MSNV', 'Họ và tên', 'Tình trạng hợp đồng cuối kỳ'] as $i => $label) {
            $col = Coordinate::stringFromColumnIndex($i + 1);
            $sheet->mergeCells("{$col}5:{$col}6")->setCellValue("{$col}5", $label);
            $sheet->getColumnDimension($col)->setWidth([6, 15, 28, 22][$i]);
        }
        $sheet->fromArray([array_column($dates, 'day'), array_column($dates, 'weekday')], null, 'E5', true);
        $endWork = Coordinate::stringFromColumnIndex($start + $indexes['leave_previous'] - 1);
        $leave = Coordinate::stringFromColumnIndex($start + $indexes['leave_previous']);
        $endLeave = Coordinate::stringFromColumnIndex($start + $indexes['total_overtime_hours'] - 1);
        $sheet->mergeCells("{$summary}5:{$endWork}5")->setCellValue("{$summary}5", 'Số ngày công');
        $sheet->mergeCells("{$leave}5:{$endLeave}5")->setCellValue("{$leave}5", 'Phép');
        $labels = array_slice(array_values($report['columns']), 0, $indexes['total_overtime_hours']);
        $sheet->fromArray($labels, null, "{$summary}6", true);
        $firstDuty = Coordinate::stringFromColumnIndex($start + $indexes['duty_days']);
        $lastDuty = Coordinate::stringFromColumnIndex($start + $indexes['duty_adjustment']);
        $sheet->mergeCells("{$firstDuty}5:{$lastDuty}5")->setCellValue("{$firstDuty}5", 'Trực và ra trực');
        $sheet->fromArray(array_slice(array_values($report['columns']), $indexes['duty_days']), null, "{$firstDuty}6", true);
        $merged = [
            $ot => $report['columns']['total_overtime_hours'],
            $total => $report['columns']['total_work_days'],
            $last => 'Ký nhận',
        ];
        foreach ($merged as $col => $label) {
            $sheet->mergeCells("{$col}5:{$col}6")->setCellValue("{$col}5", $label);
        }
        for ($i = 5; $i <= $lastIndex; $i++) {
            $col = Coordinate::stringFromColumnIndex($i);
            $sheet->getColumnDimension($col)->setWidth($i < $start ? 7 : ($col === $endWork || $col === $ot ? 18 : 12));
        }
        $sheet->getRowDimension(5)->setRowHeight(22);
        $sheet->getRowDimension(6)->setRowHeight(54);
        $sheet->freezePane('E7');
        $sheet->getStyle("A5:{$last}6")->getAlignment()->setWrapText(true);
        $this->band($sheet, "A5:{$last}6", 'DDEBF7');

        $line = 7;
        $bands = [];
        $tints = [];
        foreach ($report['groups'] as $group) {
            $bands[$line] = $group['org_structure_name'] . ' · ' . $group['count'] . ' NV';
            $sheet->fromArray(array_values($group['summary']), null, $summary . $line, true);
            $line++;
            foreach (array_chunk($group['rows'], 100) as $batch) {
                $values = [];
                foreach ($batch as $row) {
                    $values[] = $this->employee($row, $dates, $symbols, $line + count($values), $tints);
                }
                $sheet->fromArray($values, null, 'A' . $line, true);
                $line += count($values);
            }
        }
        $bands[$line] = 'TỔNG CỘNG';
        $sheet->fromArray(array_values($report['grand_total']), null, $summary . $line, true);
        $this->grid($sheet, "A5:$last$line");
        $sheet->getStyle("C7:D$line")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setWrapText(true);
        $sheet->getStyle("B7:B$line")->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        $sheet->getStyle("{$summary}7:$total$line")->getNumberFormat()->setFormatCode('0.00####');
        $sheet->getStyle("{$lastDuty}7:$lastDuty$line")->getNumberFormat()->setFormatCode('0.00####');
        $sheet->getStyle("E7:{$endWork}$line")->getAlignment()->setWrapText(true);
        $sheet->getStyle("{$ot}7:$ot$line")->getNumberFormat()->setFormatCode('0.00');
        $sheet->getDefaultRowDimension()->setRowHeight(30);
        foreach ($bands as $row => $name) {
            $sheet->mergeCells("A$row:D$row")->setCellValue('A' . $row, $name);
            $sheet->getStyle('A' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $this->band($sheet, "A$row:$last$row", $row === $line ? 'BCE4D6' : 'DCEAF6');
        }
        foreach ($tints as $color => $columns) {
            foreach ($columns as $column => $ranges) {
                foreach ($ranges as [$first, $end]) {
                    $sheet->getStyle("$column$first:$column$end")->getFill()
                        ->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($color);
                }
            }
        }
        $this->printSetup($sheet, $last, $line, 6);
    }

    /** Coalesce adjacent off/holiday cells in a column before applying fills. */
    private function employee(array $row, array $dates, array $symbols, int $line, array &$tints): array
    {
        $values = [
            $row['number'], (string)$row['employee_code'], (string)$row['employee_name'], $row['contract_status_label'],
        ];
        foreach ($dates as $i => $day) {
            $cell = $row['days'][$day['date']];
            $values[] = $cell['symbol'];
            $symbol = $symbols[$cell['symbol_version_id'] ?? 0] ?? null;
            $duty = in_array($cell['source'] ?? '', ['duty', 'duty_daily_adjustments'], true);
            if (
                $duty || $cell['resolution_status'] === 'off'
                || !empty($symbol['holiday_days']) || !empty($symbol['holiday_work_days'])
            ) {
                $color = $duty ? 'E6EFFF' : ($symbol ? 'E0F3E9' : 'F0F2F5');
                $col = Coordinate::stringFromColumnIndex(5 + $i);
                $runs = &$tints[$color][$col];
                $runs ??= [];
                $last = count($runs) - 1;
                if ($last >= 0 && $runs[$last][1] === $line - 1) {
                    $runs[$last][1] = $line;
                } else {
                    $runs[] = [$line, $line];
                }
                unset($runs);
            }
        }

        return [...$values, ...array_values($row['summary'])];
    }

    /** The report also supplies display-only leave codes with blank conversion values. */
    private function legend(Worksheet $sheet, array $versions): void
    {
        $rows = [['STT', 'Diễn giải', 'Ký hiệu', 'Công', 'Phép', 'Nghỉ lễ', 'Làm lễ', 'Hiệu lực từ', 'Đến hết', 'Nhóm']];
        foreach ($versions as $item) {
            $rows[] = [
                count($rows), $item['label'], $item['code'], $item['work_days'],
                $item['leave_days'], $item['holiday_days'], $item['holiday_work_days'],
                $item['date_effective'], $item['date_expiry'], $item['category'],
            ];
        }
        $sheet->fromArray($rows, null, 'A1', true);
        $end = count($rows);
        $this->grid($sheet, "A1:J$end");
        $this->band($sheet, 'A1:J1', 'DDEBF7');
        if ($end > 1) {
            $sheet->getStyle("D2:G$end")->getNumberFormat()->setFormatCode('0.00####');
        }
        $sheet->getStyle("B2:B$end")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $sheet->getColumnDimension('C')->setWidth(30);
        $sheet->getStyle("B2:C$end")->getAlignment()->setWrapText(true);
        $sheet->getColumnDimension('B')->setWidth(46);
        $sheet->getDefaultColumnDimension()->setWidth(14);
        $sheet->getDefaultRowDimension()->setRowHeight(20);
        $sheet->freezePane('A2');
        $end++;
        $sheet->mergeCells("A$end:J$end")->setCellValue(
            'A' . $end,
            'OFF · Nghỉ theo lịch. Loại nghỉ chỉ hiển thị mã, không tự quy đổi công hoặc phép.',
        );
        $this->printSetup($sheet, 'J', $end, 1);
    }

    /** Keep informational duty measures separate from the official payroll totals. */
    private function dutySummary(Spreadsheet $book, array $report): void
    {
        $rows = [];
        foreach ($report['groups'] as $group) {
            foreach ($group['rows'] as $row) {
                if (!array_filter($row['duty_summary'] ?? [], static fn($v) => $v !== null)) {
                    continue;
                }
                $rows[] = [
                    (string)$row['employee_code'],
                    $row['employee_name'],
                    $group['org_structure_name'],
                    ...array_values($row['duty_summary']),
                ];
            }
        }
        if (!$rows) {
            return;
        }
        $sheet = $book->createSheet()->setTitle('Tổng hợp trực');
        $labels = ['MSNV', 'Họ và tên', 'Đơn vị', ...array_values($report['duty_columns'])];
        $last = Coordinate::stringFromColumnIndex(count($labels));
        $end = count($rows) + 1;
        $sheet->fromArray($labels);
        $sheet->fromArray($rows, null, 'A2', true);
        $this->grid($sheet, "A1:$last$end");
        $this->band($sheet, "A1:{$last}1", 'DDEBF7');
        $sheet->getDefaultColumnDimension()->setWidth(22);
        $sheet->getColumnDimension('B')->setWidth(32);
        $sheet->getColumnDimension('C')->setWidth(38);
        $sheet->getDefaultRowDimension()->setRowHeight(23);
        $sheet->freezePane('D2');
        $this->printSetup($sheet, $last, $end, 1);
    }

    /** Only emit an issues sheet when there are actual warnings. */
    private function warnings(Worksheet $sheet, array $groups): void
    {
        $sheet->fromArray(['MSNV', 'Họ và tên', 'Cảnh báo / đối soát', 'Nguồn', 'Đối chiếu', 'Chênh lệch']);
        $line = 2;
        foreach ($groups as $group) {
            foreach ($group['rows'] as $row) {
                if (!$row['warnings']) {
                    continue;
                }
                $person = [(string)$row['employee_code'], $row['employee_name']];
                foreach ($row['warnings'] as $warning) {
                    $sheet->fromArray([...$person, $warning], null, 'A' . $line++, true);
                }
                foreach ($row['differences'] as $difference) {
                    $sheet->fromArray([...$person, ...array_values($difference)], null, 'A' . $line++, true);
                }
            }
        }
        $this->grid($sheet, 'A1:F' . ($line - 1));
        $this->band($sheet, 'A1:F1', 'DDEBF7');
        $sheet->getDefaultColumnDimension()->setWidth(18);
        $sheet->getColumnDimension('B')->setWidth(30);
        $sheet->getColumnDimension('C')->setWidth(90);
        $sheet->getStyle('C2:C' . ($line - 1))->getAlignment()->setWrapText(true);
        $sheet->getDefaultRowDimension()->setRowHeight(38);
        $sheet->freezePane('C2');
        $this->printSetup($sheet, 'F', $line - 1, 1);
    }

    /** Shared styling is applied to entire ranges. */
    private function grid(Worksheet $sheet, string $range): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'B7C7D4']]],
        ]);
    }

    /** Highlight group headers without dark backgrounds in print. */
    private function band(Worksheet $sheet, string $range, string $color): void
    {
        $sheet->getStyle($range)->getFont()->setBold(true);
        $sheet->getStyle($range)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($color);
    }

    /** Fit only the width, allowing vertical page breaks. */
    private function printSetup(Worksheet $sheet, string $last, int $end, int $header): void
    {
        $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(PageSetup::PAPERSIZE_A3)->setFitToWidth(1)->setFitToHeight(0)
            ->setRowsToRepeatAtTopByStartAndEnd(1, $header)->setPrintArea("A1:$last$end");
        $sheet->getPageMargins()->setTop(0.45)->setBottom(0.45)->setLeft(0.3)->setRight(0.3);
    }
}
