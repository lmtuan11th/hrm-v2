<?php
declare(strict_types=1);

namespace App\Service\Report;

use App\Enum\AttendanceMissingLogStatus as Status;
use App\Exception\ApiProblemException;
use App\Service\Report\AttendanceMissingLogsReportService as Report;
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

final class AttendanceMissingLogsExcelExporter
{
    private const GROUPS = [
        'number' => 'STT',
        'employee_code' => 'Mã NV',
        'employee_name' => 'Họ và tên',
        'org_structure_name' => 'Bộ phận',
        'days' => 'Ngày thiếu',
        'missing_in' => 'Ca thiếu vào',
        'missing_out' => 'Ca thiếu ra',
        'missing_both' => 'Ca thiếu cả hai',
        'missing_count' => 'Tổng lượt thiếu',
        'review' => 'Ca đối soát',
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
            $detail = $book->getActiveSheet()->setTitle('Chi tiết thiếu chấm công');
            $summary = $book->createSheet()->setTitle('Tổng hợp theo nhân viên');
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
            7, 16, 30, 26, 22, 22, 22, 16, 18, 15, 15, 15, 15, 15, 15, 16, 34, 12, 64,
        ]);
        $sheet->getStyle("H6:H$end")->getNumberFormat()->setFormatCode('dd/mm/yyyy');
        $sheet->getStyle("J6:O$end")->getNumberFormat()->setFormatCode('hh:mm');
        $sheet->getStyle("S6:S$end")->getAlignment()->setWrapText(true);
        $times = [
            'J' => 'shift_start', 'K' => 'shift_end', 'L' => 'in_time',
            'M' => 'out_time', 'N' => 'in_time_root', 'O' => 'out_time_root',
        ];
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
            $color = match ($row['status']) {
                'MissingBoth' => 'FFDADA',
                'MissingIn', 'MissingOut', 'NeedsReview', 'InvalidTime' => 'FFE6BD',
                'Valid', 'NotRequired' => 'E1F3E9',
                default => 'E9EDF2',
            };
            $sheet->getStyle("Q$line")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($color);
        }
        $sheet->setCellValue('R' . ($end + 1), $report['summary']['missing_count']);
    }

    /** Employee transfers have separate rows per historical department. */
    private function summary(Worksheet $sheet, array $report): void
    {
        $end = count($report['groups']) + 5;
        $this->layout($sheet, $report, self::GROUPS, $end, [7, 16, 30, 30, 16, 16, 16, 17, 17, 16]);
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

    /** Record submitted IDs rather than substituting the employee's current department. */
    private function selection(array $filters): string
    {
        $parts = [match ($filters['status']) {
            '' => 'Thiếu và bất thường',
            'all' => 'Tất cả trạng thái',
            default => Status::from($filters['status'])->label(),
        }];
        $labels = [
            'org_structure_ids' => 'Bộ phận', 'employee_id' => 'Nhân viên', 'shift_id' => 'Ca',
            'position_id' => 'Chức vụ', 'job_title_id' => 'Chức danh', 'location_id' => 'Nơi làm việc',
            'employee_type_id' => 'Loại NV', 'employee_group_id' => 'Nhóm NV',
        ];
        foreach ($labels as $key => $label) {
            if ($filters[$key]) {
                $parts[] = $label . ' #' . implode(', ', (array)$filters[$key]);
            }
        }
        if ($filters['review'] !== '') {
            $parts[] = $filters['review'] ? 'Cần đối soát' : 'Không cần đối soát';
        }
        if ($filters['adjustment']) {
            $parts[] = $filters['adjustment'] === 'Manual' ? 'Thủ công' : 'Máy';
        }
        if ($filters['status'] === '') {
            if ($filters['include_not_analyzed']) {
                $parts[] = 'Chưa phân tích';
            }
            if ($filters['include_pending']) {
                $parts[] = 'Chưa hết ca';
            }
            if ($filters['include_not_required']) {
                $parts[] = 'Miễn chấm công';
            }
        }

        return implode(' · ', $parts);
    }

    /** The export instant is also the cutoff used for pending shifts. */
    private function layout(Worksheet $sheet, array $report, array $columns, int $end, array $widths): void
    {
        $filters = $report['filters'];
        $last = Coordinate::stringFromColumnIndex(count($columns));
        $total = $end + 1;
        $titles = [
            (string)Configure::read('App.companyName', Configure::read('App.name', 'HRM')),
            'BÁO CÁO THIẾU CHẤM CÔNG · ' . (new DateTimeImmutable($filters['date_from']))->format('d/m/Y')
                . ' – ' . (new DateTimeImmutable($filters['date_to']))->format('d/m/Y'),
            'Xuất lúc ' . (new DateTimeImmutable($report['as_of']))->format('d/m/Y H:i:s')
                . ' · (+1) là ngày kế tiếp. Giờ ca theo danh mục hiện có. ' . implode(' ', $report['warnings']),
            $this->selection($filters),
        ];
        foreach ($titles as $index => $title) {
            $n = $index + 1;
            $sheet->mergeCells("A$n:J$n")->setCellValue("A$n", $title);
            $sheet->getRowDimension($n)->setRowHeight($n >= 3 ? 36 : 22);
        }
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A3:A4')->getAlignment()->setWrapText(true);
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
