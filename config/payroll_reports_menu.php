<?php
declare(strict_types=1);

return [
    'title' => 'Báo cáo lương',
    'icon' => 'feather icon-bar-chart-2',
    'children' => [
        [
            'title' => 'Báo cáo tổng hợp lương',
            'url' => ['controller' => 'PayrollReports', 'action' => 'summary'],
            'permission' => 'payroll_reports.summary_view',
        ],
        [
            'title' => 'Báo cáo chi tiết lương',
            'url' => ['controller' => 'PayrollReports', 'action' => 'detail'],
            'permission' => 'payroll_reports.detail_view',
        ],
        [
            'title' => 'Báo cáo bảo hiểm',
            'url' => ['controller' => 'PayrollReports', 'action' => 'insurance'],
            'permission' => 'payroll_reports.insurance_view',
        ],
        [
            'title' => 'Báo cáo thuế TNCN',
            'url' => ['controller' => 'PayrollReports', 'action' => 'tax'],
            'permission' => 'payroll_reports.tax_view',
        ],
        [
            'title' => 'Báo cáo lương thưởng theo kết quả',
            'url' => ['controller' => 'PayrollReports', 'action' => 'performance'],
            'permission' => 'payroll_reports.performance_view',
        ],
        [
            'title' => 'Phiếu lương nhân viên',
            'url' => ['controller' => 'PayrollReports', 'action' => 'payslips'],
            'permission' => 'payslips.view',
        ],
    ],
];
