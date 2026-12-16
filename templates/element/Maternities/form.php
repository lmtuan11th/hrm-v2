<?php
declare(strict_types=1);

echo $this->element('AttendanceInputs/groups', [
    'groups' => [
        'Thời gian nghỉ' => [
            'employee_id' => ['Nhân viên', 'employee', null, true],
            'code' => ['Mã hồ sơ', 'text', 32],
            'date_start' => ['Bắt đầu nghỉ', 'datetime', null, true],
            'date_end' => ['Kết thúc dự kiến', 'datetime', null, true],
            'date_end_real' => ['Kết thúc thực tế', 'datetime', null],
            'is_pregnant' => ['Đang mang thai', 'boolean', null],
            'description' => ['Ghi chú', 'textarea', 100],
        ],
    ],
]);
