<?php
declare(strict_types=1);

$filters = [
    'payroll_group_id' => ['Nhóm lương', 'reference', 'payroll_group_id'],
    'policy_kind' => ['Loại', 'enum', ['SI' => 'BHXH', 'HI' => 'BHYT', 'UI' => 'BHTN', 'Tax' => 'TNCN']],
    'status' => ['Trạng thái', 'enum', ['Draft' => 'Nháp', 'Approved' => 'Đã xác nhận', 'Retired' => 'Ngừng áp dụng']],
    'date_from' => ['Từ ngày', 'date', null],
    'date_to' => ['Đến ngày', 'date', null],
];
?>
<div class="row gx-3">
    <?php foreach ($filters as $field => $definition) : ?>
        <?= $this->element('AttendanceConfiguration/field', [
            'prefix' => $prefix, 'field' => $field, 'definition' => $definition, 'filter' => true,
        ]) ?>
    <?php endforeach; ?>
</div>
