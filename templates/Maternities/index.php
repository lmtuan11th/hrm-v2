<?php
declare(strict_types=1);

use App\Model\Table\MaternitiesTable;

echo $this->element('AttendanceInputs/page', [
    'module' => 'Maternities',
    'slug' => 'maternities',
    'label' => 'thai sản',
    'description' => 'Vào ngày có ca, hệ thống tính đến ngày kết thúc muộn hơn. '
        . 'Nhập ngày thực tế sớm hơn sẽ không tự rút ngắn kỳ nghỉ.',
    'people' => MaternitiesTable::PEOPLE,
]);
