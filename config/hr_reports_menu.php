<?php
declare(strict_types=1);

return [
    'title' => 'Nhân sự',
    'icon' => 'feather icon-users',
    'children' => [
        [
            'title' => 'Báo cáo thử việc',
            'icon' => 'feather icon-user-check',
            'url' => ['controller' => 'HrReports', 'action' => 'index', 'report' => 'probation'],
            'permission' => 'reports.probation.view',
        ],
        [
            'title' => 'Báo cáo sinh nhật',
            'icon' => 'feather icon-gift',
            'url' => ['controller' => 'HrReports', 'action' => 'index', 'report' => 'birthdays'],
            'permission' => 'reports.birthdays.view',
        ],
        [
            'title' => 'Báo cáo thâm niên',
            'icon' => 'feather icon-award',
            'url' => ['controller' => 'HrReports', 'action' => 'index', 'report' => 'seniority'],
            'permission' => 'reports.seniority.view',
        ],
        [
            'title' => 'Báo cáo nghỉ việc',
            'icon' => 'feather icon-user-minus',
            'url' => ['controller' => 'HrReports', 'action' => 'index', 'report' => 'resignations'],
            'permission' => 'reports.resignations.view',
        ],
        [
            'title' => 'Báo cáo hợp đồng hết hạn thử việc',
            'icon' => 'feather icon-clock',
            'url' => ['controller' => 'HrReports', 'action' => 'index', 'report' => 'probation-contract-expiry'],
            'permission' => 'reports.probation_contract_expiry.view',
        ],
        [
            'title' => 'Báo cáo hợp đồng hết hạn',
            'icon' => 'feather icon-file-text',
            'url' => ['controller' => 'HrReports', 'action' => 'index', 'report' => 'contract-expiry'],
            'permission' => 'reports.contract_expiry.view',
        ],
        [
            'title' => 'Báo cáo biến động nhân sự',
            'icon' => 'feather icon-repeat',
            'url' => ['controller' => 'HrReports', 'action' => 'index', 'report' => 'employee-movements'],
            'permission' => 'reports.employee_movements.view',
        ],
        [
            'title' => 'Báo cáo cơ cấu nhân sự',
            'icon' => 'feather icon-pie-chart',
            'url' => ['controller' => 'HrReports', 'action' => 'index', 'report' => 'workforce-structure'],
            'permission' => 'reports.workforce_structure.view',
        ],
        [
            'title' => 'Báo cáo quá trình công tác',
            'icon' => 'feather icon-briefcase',
            'url' => ['controller' => 'HrReports', 'action' => 'index', 'report' => 'work-histories'],
            'permission' => 'reports.work_histories.view',
        ],
    ],
];
