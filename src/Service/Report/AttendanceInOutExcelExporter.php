<?php
declare(strict_types=1);

namespace App\Service\Report;

use App\Exception\ApiProblemException;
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

final class AttendanceInOutExcelExporter
{
    private const PERSON = [
        'STT' => 7, 'Mã NV' => 16, 'Tên nhân viên' => 30, 'Bộ phận' => 27,
        'Chức vụ' => 22, 'Chức danh' => 25, 'Nơi làm việc' => 25,
    ];
    private const DETAIL = [
        'Giờ vào' => 15, 'Giờ ra' => 15, 'Số giờ' => 11, 'Trạng thái chấm công' => 28,
        'Loại ngày' => 20, 'Loại nghỉ' => 15, 'Mã ca' => 14, 'Giờ chuẩn ca' => 16,
    ];

    /** Reject oversized sheets before allocating worksheet cells. */
    public function create(array $report, string $layout): Spreadsheet
    {
        $horizontal = $layout === 'horizontal';
        $filters = $report['filters'];
        $from = new DateTimeImmutable($filters['date_from']);
        $to = new DateTimeImmutable($filters['date_to']);
        $dates = [];
        for ($day = $from; $day <= $to; $day = $day->modify('+1 day')) {
            $dates[$day->format('Y-m-d')] = $day;
        }
        $lines = $horizontal ? $this->groupByAssignment($report['rows']) : $report['rows'];
        $width = count(self::PERSON) + ($horizontal ? count($dates) * count(self::DETAIL) : count(self::DETAIL) + 1);
        // Borders also materialize the empty cells of a sparse horizontal report.
        $cells = (count($lines) + 6) * $width;
        $memory = ini_parse_quantity((string)ini_get('memory_limit'));
        if ($cells > 180000 || ($memory > 0 && memory_get_usage(true) + $cells * 3200 + 16777216 > $memory)) {
            throw new ApiProblemException('Tệp Excel vượt giới hạn bộ nhớ. Hãy thu hẹp kỳ hoặc bộ phận.', 422);
        }
        $book = new Spreadsheet();
        try {
            $book->setValueBinder((new StringValueBinder())->setNumericConversion(false)->setNullConversion(false));
            $book->getDefaultStyle()->getFont()->setName('Arial')->setSize(10);
            $sheet = $book->getActiveSheet()->setTitle('Giờ vào ra');
            $last = Coordinate::stringFromColumnIndex($width);
            $header = $horizontal ? 6 : 5;
            $bottom = $header + count($lines);
            $heading = [
                (string)Configure::read('App.companyName', Configure::read('App.name', 'HRM')),
                'BÁO CÁO GIỜ VÀO/RA · ' . $from->format('d/m/Y') . ' – ' . $to->format('d/m/Y'),
                'Đơn vị tính · giờ thập phân. (+1) là ngày kế tiếp. Ô trống chưa có dữ liệu. '
                    . implode(' ', $report['warnings']),
                $horizontal
                    ? 'Tách dòng khi thay đổi thông tin công tác hoặc có nhiều ca cùng ngày.'
                    : 'Mỗi dòng là một bản ghi ngày công đã lưu. Giờ chuẩn lấy từ danh mục ca.',
            ];
            foreach ($heading as $index => $text) {
                $n = $index + 1;
                $sheet->mergeCells("A$n:O$n")->setCellValue("A$n", $text);
                $sheet->getRowDimension($n)->setRowHeight($n === 2 ? 26 : 20);
            }
            $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(15);
            $sheet->getStyle('A3:O4')->getAlignment()->setWrapText(true);
            $sheet->getRowDimension(3)->setRowHeight(32);
            $this->headers($sheet, $horizontal, $dates, $bottom);
            $this->write($sheet, $lines, $horizontal, array_flip(array_keys($dates)), $header);
            $sheet->getStyle("A5:$last$bottom")->getBorders()->getAllBorders()
                ->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('CCD7E2');
            $sheet->getStyle("A5:$last$header")->getFill()
                ->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('DFECF7');
            $sheet->getStyle("A5:$last$header")->getFont()->setBold(true);
            $sheet->getStyle("A5:$last$header")->getAlignment()->setHorizontal('center')->setVertical('center');
            $sheet->freezePane($horizontal ? 'H7' : 'D6');
            if (!$horizontal) {
                $sheet->setAutoFilter("A5:$last$bottom");
            }

            return $book;
        } catch (Throwable $e) {
            $book->disconnectWorksheets();
            throw $e;
        }
    }

    /** One line per assignment and shift ordinal. Never combine times from different Workdays. */
    private function groupByAssignment(array $rows): array
    {
        $groups = [];
        foreach ($rows as $row) {
            $key = implode('/', [
                $row['employee_id'], $row['org_structure_id'], $row['position_id'], $row['job_title_id'],
                $row['location_id'], $row['history_issue'],
            ]);
            $groups[$key][$row['work_date']][] = $row;
        }
        $result = [];
        foreach ($groups as $days) {
            $lines = [];
            foreach ($days as $day => $shifts) {
                usort($shifts, static fn($a, $b) => [$a['in_time'], $a['id']] <=> [$b['in_time'], $b['id']]);
                foreach ($shifts as $index => $row) {
                    $lines[$index][$day] = $row;
                }
            }
            array_push($result, ...$lines);
        }

        return $result;
    }

    /** Use numeric Excel dates even for merged day headings. */
    private function headers(Worksheet $sheet, bool $horizontal, array $dates, int $bottom): void
    {
        $index = 1;
        foreach (self::PERSON as $label => $width) {
            $column = Coordinate::stringFromColumnIndex($index++);
            $sheet->getColumnDimension($column)->setWidth($width);
            $sheet->setCellValue($column . '5', $label);
            if ($horizontal) {
                $sheet->mergeCells("{$column}5:{$column}6");
            }
        }
        $header = $horizontal ? 6 : 5;
        $first = $header + 1;
        if (!$horizontal) {
            $sheet->setCellValue('H5', 'Ngày công')->getColumnDimension('H')->setWidth(16);
            $sheet->getStyle("H6:H$bottom")->getNumberFormat()->setFormatCode('dd/mm/yyyy');
            $index++;
        }
        foreach ($dates as $day) {
            if ($horizontal) {
                $start = Coordinate::stringFromColumnIndex($index);
                $end = Coordinate::stringFromColumnIndex($index + count(self::DETAIL) - 1);
                $sheet->mergeCells("{$start}5:{$end}5")->setCellValue($start . '5', Date::PHPToExcel($day));
                $sheet->getStyle($start . '5')->getNumberFormat()->setFormatCode('dd/mm/yyyy');
            }
            foreach (self::DETAIL as $label => $width) {
                $column = Coordinate::stringFromColumnIndex($index++);
                $sheet->getColumnDimension($column)->setWidth($width);
                $sheet->setCellValue($column . $header, $label);
                $format = match ($label) {
                    'Giờ vào', 'Giờ ra' => 'hh:mm',
                    'Số giờ', 'Giờ chuẩn ca' => '0.00',
                    default => null,
                };
                if ($format) {
                    $sheet->getStyle("$column$first:$column$bottom")->getNumberFormat()->setFormatCode($format);
                }
            }
            if (!$horizontal) {
                break;
            }
        }
    }

    /** Keep the calendar date in each timestamp for sorting across midnight. */
    private function write(Worksheet $sheet, array $lines, bool $horizontal, array $offsets, int $header): void
    {
        foreach ($lines as $index => $line) {
            $n = $header + $index + 1;
            $person = $horizontal ? reset($line) : $line;
            $sheet->fromArray([
                $index + 1, $person['employee_code'], $person['employee_name'], $person['org_structure_name'],
                $person['position_name'], $person['job_title_name'], $person['location_name'],
            ], null, "A$n", true);
            if (!$horizontal) {
                $sheet->setCellValue("H$n", Date::PHPToExcel(new DateTimeImmutable($person['work_date'])));
            }
            foreach ($horizontal ? $line : [$line] as $row) {
                $base = $horizontal ? 8 + $offsets[$row['work_date']] * count(self::DETAIL) : 9;
                foreach (['in_time', 'out_time'] as $i => $key) {
                    if (!$row[$key]) {
                        continue;
                    }
                    $time = new DateTimeImmutable($row[$key]);
                    $cell = Coordinate::stringFromColumnIndex($base + $i) . $n;
                    $sheet->setCellValue($cell, Date::PHPToExcel($time));
                    if ($time->format('Y-m-d') !== $row['work_date']) {
                        $offset = (new DateTimeImmutable($row['work_date']))
                            ->diff($time->setTime(0, 0))->format('%R%a');
                        $sheet->getStyle($cell)->getNumberFormat()->setFormatCode('hh:mm" (' . $offset . ')"');
                    }
                }
                $sheet->fromArray([
                    $row['work_hours'], $row['status_label'], $row['day_label'], $row['leave_code'],
                    $row['shift_code'], $row['shift_hours'],
                ], null, Coordinate::stringFromColumnIndex($base + 2) . $n, true);
            }
        }
    }
}
