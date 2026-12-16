<?php
declare(strict_types=1);

use App\Enum\PregnancyEarlyType;

echo $this->element('AttendanceInputs/groups', [
    'groups' => [
        'Thời gian áp dụng' => [
            'employee_id' => ['Nhân viên', 'employee', null, true],
            'code' => ['Mã hồ sơ', 'text', 32],
            'date_start' => ['Bắt đầu', 'datetime', null, true],
            'date_end' => ['Kết thúc', 'datetime', null, true],
            'early_type' => ['Hình thức áp dụng', 'enum', PregnancyEarlyType::options()],
            'pregnancy_type' => ['Mã loại chế độ', 'text', 32],
            'is_pregnant' => ['Đang mang thai', 'boolean', null],
        ],
        'Thông tin liên quan' => [
            'relative_id' => ['ID thân nhân đã lưu', 'stored', null],
            'children_name' => ['Họ tên con', 'text', 100],
            'children_birthday' => ['Ngày giờ sinh của con', 'datetime', null],
            'description' => ['Ghi chú', 'textarea', 100],
        ],
    ],
]);
