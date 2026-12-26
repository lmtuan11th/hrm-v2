<?php
declare(strict_types=1);

$definitions = [
    'code' => ['Mã nhóm lương', 'text', 32, true],
    'payroll_group_name' => ['Tên nhóm lương', 'text', 100, true],
    'description' => ['Ghi chú', 'textarea', 100],
];
?>
<div class="row">
    <?php foreach ($definitions as $field => $definition) : ?>
        <?= $this->element('AttendanceConfiguration/field', [
            'prefix' => 'PayrollGroups', 'field' => $field, 'definition' => $definition,
        ]) ?>
    <?php endforeach; ?>
</div>
