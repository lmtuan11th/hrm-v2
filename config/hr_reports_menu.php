<?php
declare(strict_types=1);

return [
    'title' => 'Nhân sự',
    'icon' => 'feather icon-users',
    'children' => [
        [
            'title' => 'BC thử việc',
            'icon' => 'feather icon-user-check',
            'url' => ['controller' => 'HrReports', 'action' => 'index', 'report' => 'probation'],
            'permission' => 'reports.probation.view',
        ],
        [
            'title' => 'BC sinh nhật',
            'icon' => 'feather icon-gift',
            'url' => ['controller' => 'HrReports', 'action' => 'index', 'report' => 'birthdays'],
            'permission' => 'reports.birthdays.view',
        ],
        [
            'title' => 'BC thâm niên',
            'icon' => 'feather icon-award',
            'url' => ['controller' => 'HrReports', 'action' => 'index', 'report' => 'seniority'],
            'permission' => 'reports.seniority.view',
        ],
        [
            'title' => 'BC nghỉ việc',
            'icon' => 'feather icon-user-minus',
            'url' => ['controller' => 'HrReports', 'action' => 'index', 'report' => 'resignations'],
            'permission' => 'reports.resignations.view',
        ],
        [
            'title' => 'BC hợp đồng hết hạn thử việc',
            'icon' => 'feather icon-clock',
            'url' => ['controller' => 'HrReports', 'action' => 'index', 'report' => 'probation-contract-expiry'],
            'permission' => 'reports.probation_contract_expiry.view',
        ],
        [
            'title' => 'BC hợp đồng hết hạn',
            'icon' => 'feather icon-file-text',
            'url' => ['controller' => 'HrReports', 'action' => 'index', 'report' => 'contract-expiry'],
            'permission' => 'reports.contract_expiry.view',
        ],
        [
            'title' => 'BC biến động nhân sự',
            'icon' => 'feather icon-repeat',
            'url' => ['controller' => 'HrReports', 'action' => 'index', 'report' => 'employee-movements'],
            'permission' => 'reports.employee_movements.view',
        ],
        [
            'title' => 'BC cơ cấu nhân sự',
            'icon' => 'feather icon-pie-chart',
            'url' => ['controller' => 'HrReports', 'action' => 'index', 'report' => 'workforce-structure'],
            'permission' => 'reports.workforce_structure.view',
        ],
        [
            'title' => 'BC quá trình công tác',
            'icon' => 'feather icon-briefcase',
            'url' => ['controller' => 'HrReports', 'action' => 'index', 'report' => 'work-histories'],
            'permission' => 'reports.work_histories.view',
        ],
    ],
];
