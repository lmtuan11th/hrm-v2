<?php
declare(strict_types=1);

use App\Model\Table\BusinessTripsTable;

echo $this->element('AttendanceInputs/filters', [
    'employeeFilter' => true,
    'extra' => [
        'status' => ['Trạng thái', 'enum', [
            BusinessTripsTable::APPROVED => 'Đã duyệt',
            'unmarked' => 'Chưa duyệt (trống)',
        ]],
    ],
]);
