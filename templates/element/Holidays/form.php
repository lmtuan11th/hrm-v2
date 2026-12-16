<?php
declare(strict_types=1);

echo $this->element('AttendanceInputs/groups', [
    'groups' => [
        'Ngày áp dụng' => [
            'holiday_name' => ['Tên ngày lễ, ngày nghỉ', 'text', 100, true],
            'code' => ['Mã ngày lễ', 'text', 32],
            'holiday_date' => ['Ngày lễ', 'date', null, true],
            'holiday_type' => ['Mã loại ngày lễ', 'text', 32],
            'country_id' => ['Quốc gia (tham khảo)', 'reference', 'countries'],
            'description' => ['Ghi chú', 'textarea', 100],
        ],
    ],
]);
