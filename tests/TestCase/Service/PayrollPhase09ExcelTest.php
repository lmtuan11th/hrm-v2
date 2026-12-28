<?php
declare(strict_types=1);

namespace App\Test\TestCase\Service;

use App\Exception\ApiProblemException;
use App\Service\Report\PayrollExcelExporter;
use PHPUnit\Framework\TestCase;

final class PayrollPhase09ExcelTest extends TestCase
{
    private const FILTER = ['from' => '2026-12', 'to' => '2026-12', 'status' => 'Approved'];

    public function testLargeWorkbookAndTextSafety(): void
    {
        $columns = [
            'number' => ['label' => 'STT', 'type' => 'Number'],
            'employee_code' => ['label' => 'Mã nhân viên', 'type' => 'Text'],
            'payment_date' => ['label' => 'Ngày chi trả', 'type' => 'Date'],
            'value' => ['label' => 'Số tiền', 'type' => 'Number'],
        ];
        $rows = [];
        foreach (range(1, 1200) as $number) {
            $rows[] = [
                'number' => $number, 'employee_code' => ['+1', '-2', '@X', '=1+1'][$number % 4],
                'payment_date' => '2027-01-05', 'value' => $number === 1 ? null : '0',
            ];
        }
        $data = compact('columns', 'rows') + ['totals' => [], 'warnings' => []];
        $book = (new PayrollExcelExporter())->create('Báo cáo thuế TNCN', self::FILTER, $data);
        try {
            $sheet = $book->getActiveSheet();
            self::assertSame(1204, $sheet->getHighestRow());
            self::assertStringContainsString('Chỉ dùng để đối soát', $sheet->getCell('A2')->getValue());
            foreach (range(5, 8) as $line) {
                self::assertSame('s', $sheet->getCell('B' . $line)->getDataType());
                self::assertSame($rows[$line - 5]['employee_code'], $sheet->getCell('B' . $line)->getValue());
            }
            self::assertSame('05/01/2027', $sheet->getCell('C5')->getFormattedValue());
            self::assertNull($sheet->getCell('D5')->getValue());
            self::assertSame('n', $sheet->getCell('D1204')->getDataType());
        } finally {
            $book->disconnectWorksheets();
        }
    }

    public function testRefusesExcessiveCellCountBeforeCreatingWorkbook(): void
    {
        $this->expectException(ApiProblemException::class);
        (new PayrollExcelExporter())->create('Báo cáo chi tiết lương', self::FILTER, [
            'columns' => array_fill(0, 30, ['label' => 'Tiền', 'type' => 'Number']),
            'rows' => array_fill(0, 6000, []), 'totals' => [], 'warnings' => [],
        ]);
    }
}
