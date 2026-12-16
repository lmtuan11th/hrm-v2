<?php
declare(strict_types=1);
?>
<div class="row gx-3">
    <?php foreach ([
        'employee_id' => ['Nhân viên', 'employee'],
        'org_structure_id' => ['Đơn vị công tác', 'tree'],
        'location_id' => ['Địa điểm làm việc'],
        'position_id' => ['Vị trí công tác'],
        'att_grade_type_id' => ['Phương thức tính công'],
        'at' => ['Có hiệu lực ngày', 'date'],
        'status' => ['Trạng thái hiện nay', 'status'],
    ] as $field => $spec): ?>
        <?= $this->element('WorkHistories/field', [
            'field' => $field, 'spec' => $spec, 'filter' => true,
        ]) ?>
    <?php endforeach; ?>
</div>
