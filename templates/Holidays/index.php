<?php
declare(strict_types=1);

use App\Model\Table\HolidaysTable;

echo $this->element('AttendanceInputs/page', [
    'module' => 'Holidays',
    'slug' => 'holidays',
    'label' => 'ngày lễ, ngày nghỉ',
    'description' => 'Lịch dùng chung cho mọi nhân viên. '
        . 'Phân tích ngày công chỉ nhận mốc 00:00:00. Quốc gia dùng để tra cứu.',
    'people' => HolidaysTable::PEOPLE,
]);
