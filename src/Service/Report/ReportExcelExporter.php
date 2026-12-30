<?php
declare(strict_types=1);

namespace App\Service\Report;

use App\Exception\ApiProblemException;
use DateTimeImmutable;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use Throwable;

/** The workbook consumes the same filtered rows and totals as the report, without a separate calculation. */
final class ReportExcelExporter
{
    public function create(string $sheet, string $title, string $period, array $data): Spreadsheet
    {
        $columns = $data['columns'];
        $summary = $data['summary'] ?? [];
        $kpis = $data['kpis'] ?? [];
        $cells = (count($data['rows']) + count($data['totals']) + 4) * count($columns)
            + (count($kpis) + array_sum(array_map('count', $summary))) * 3;
        $limit = ini_parse_quantity((string)ini_get('memory_limit'));
        if ($cells > 180000 || ($limit > 0 && memory_get_usage(true) + $cells * 3200 + 16777216 > $limit)) {
            throw new ApiProblemException('Tệp quá lớn. Vui lòng thu hẹp kỳ hoặc đơn vị.', 422);
        }
        $book = new Spreadsheet();
        try {
            $page = $book->getActiveSheet();
            $page->setTitle($sheet);
            $book->getDefaultStyle()->getFont()->setName('Arial')->setSize(10);
            $last = Coordinate::stringFromColumnIndex(count($columns));
            $span = Coordinate::stringFromColumnIndex(min(count($columns), 8));
            $headers = [
                mb_strtoupper($title),
                $period,
                'Ô trống là dữ liệu chưa xác định hoặc không áp dụng. ' . implode(' ', $data['warnings']),
            ];
            foreach ($headers as $index => $text) {
                $line = $index + 1;
                $page->mergeCells("A$line:$span$line")->setCellValueExplicit("A$line", $text, DataType::TYPE_STRING);
                $page->getRowDimension($line)->setRowHeight($line === 3 ? 38 : 23);
            }
            $page->getStyle('A1')->getFont()->setSize(14)->setBold(true);
            $page->getStyle('A3')->getAlignment()->setWrapText(true);
            $letters = [];
            foreach ($columns as $key => $meta) {
                $letter = Coordinate::stringFromColumnIndex(count($letters) + 1);
                $letters[$key] = $letter;
                $page->setCellValueExplicit($letter . '4', $meta['label'], DataType::TYPE_STRING);
                $page->getColumnDimension($letter)->setWidth($key === 'number' ? 14 : 24);
            }
            $page->getRowDimension(4)->setRowHeight(38);
            $page->getStyle("A4:{$last}4")->getAlignment()->setWrapText(true);
            $page->getStyle("A4:{$last}4")->getFont()->setBold(true);
            $page->freezePane('B5');
            $end = 4 + count($data['rows']);
            $page->setAutoFilter("A4:$last$end");
            $line = 5;
            foreach ([$data['rows'], $data['totals']] as $index => $rows) {
                foreach ($rows as $row) {
                    if ($index === 1) {
                        $row['number'] = 'Tổng cộng';
                        $page->getStyle("A$line:$last$line")->getFont()->setBold(true);
                    }
                    foreach ($letters as $field => $letter) {
                        $value = $row[$field] ?? null;
                        if ($value === null) {
                            continue;
                        }
                        $cell = $letter . $line;
                        $type = $columns[$field]['type'];
                        if ($type === 'Date' || in_array($field, ['month', 'tax_month'], true)) {
                            $date = strlen($value) === 7 ? $value . '-01' : $value;
                            $day = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
                            if ($day && $day->format('Y-m-d') === $date) {
                                $page->setCellValueExplicit($cell, Date::PHPToExcel($day), DataType::TYPE_NUMERIC);
                                $page->getStyle($cell)->getNumberFormat()->setFormatCode(
                                    strlen($value) === 7 ? 'mm/yyyy' : 'dd/mm/yyyy',
                                );
                                continue;
                            }
                        }
                        if ($type === 'Number' && preg_match('/\A-?\d+(?:\.\d{1,6})?\z/', (string)$value)
                            && strlen(str_replace(['-', '.'], '', (string)$value)) <= 15) {
                            $page->setCellValueExplicit($cell, (string)$value, DataType::TYPE_NUMERIC);
                            $page->getStyle($cell)->getNumberFormat()->setFormatCode('#,##0.######');
                        } else {
                            // Excel cannot preserve more than 15 digits in a numeric cell.
                            $page->setCellValueExplicit($cell, (string)$value, DataType::TYPE_STRING);
                        }
                    }
                    $line++;
                }
            }
            $lastLine = $line - 1;
            $page->getStyle("A4:$last$lastLine")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

            if ($kpis || $summary) {
                $overview = $book->createSheet()->setTitle('Tổng hợp');
                $overview->mergeCells('A1:C1')->setCellValueExplicit('A1', $title, DataType::TYPE_STRING);
                $overview->mergeCells('A2:C2')->setCellValueExplicit('A2', $period, DataType::TYPE_STRING);
                $overview->fromArray(['Tiêu chí', 'Nhóm', 'Số lượng'], null, 'A3');
                $overview->getStyle('A1:C3')->getFont()->setBold(true);
                $overview->freezePane('A4');
                $overview->getColumnDimension('A')->setWidth(28);
                $overview->getColumnDimension('B')->setWidth(38);
                $overview->getColumnDimension('C')->setWidth(15);
                $line = 4;
                foreach (['Chỉ tiêu' => $kpis, ...$summary] as $group => $values) {
                    foreach ($values as $label => $count) {
                        $overview->setCellValueExplicit('A' . $line, $group, DataType::TYPE_STRING);
                        $overview->setCellValueExplicit('B' . $line, (string)$label, DataType::TYPE_STRING);
                        $overview->setCellValueExplicit('C' . $line, $count, DataType::TYPE_NUMERIC);
                        $line++;
                    }
                }
            }

            $book->setActiveSheetIndex(0);

            return $book;
        } catch (Throwable $error) {
            $book->disconnectWorksheets();
            throw $error;
        }
    }
}
