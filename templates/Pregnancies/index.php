<?php
declare(strict_types=1);

use App\Enum\PregnancyEarlyType;
use App\Model\Table\PregnanciesTable;

echo $this->element('AttendanceInputs/page', [
    'module' => 'Pregnancies',
    'slug' => 'pregnancies',
    'label' => 'thai kỳ',
    'description' => 'Chế độ áp dụng cả ngày đầu và ngày cuối. '
        . 'Thiết lập ưu tiên của ca có thể thay thế lựa chọn cá nhân.',
    'labels' => ['early_type' => PregnancyEarlyType::options()],
    'people' => PregnanciesTable::PEOPLE,
]);
