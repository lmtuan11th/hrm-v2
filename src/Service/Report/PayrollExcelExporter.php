<?php
declare(strict_types=1);

namespace App\Service\Report;

use PhpOffice\PhpSpreadsheet\Spreadsheet;

final class PayrollExcelExporter
{
    public function create(string $title, array $filters, array $data): Spreadsheet
    {
        $state = PayrollReportService::STATUSES[$filters['status'] ?? 'Locked'];
        $period = substr($filters['from'], 0, 7) . ' – ' . substr($filters['to'], 0, 7) . ' · ' . $state
            . ($state !== 'Đã khóa' ? ' · Chỉ dùng để đối soát' : '');

        return (new ReportExcelExporter())->create('Báo cáo lương', $title, $period, $data);
    }
}
