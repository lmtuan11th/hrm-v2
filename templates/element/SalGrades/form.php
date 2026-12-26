<?php
declare(strict_types=1);

$definitions = [
    'employee_id' => ['Nhân viên', 'employee', null, true],
    'date_effective' => ['Ngày hiệu lực', 'date', null, true],
    'sal_grade_type_id' => ['Phương thức lương', 'reference', 'sal_grade_type_id', true],
    'description' => ['Ghi chú', 'textarea', 100],
];
?>
<div class="row">
    <?php foreach ($definitions as $field => $definition) : ?>
        <?= $this->element('AttendanceConfiguration/field', [
            'prefix' => 'SalGrades', 'field' => $field, 'definition' => $definition,
        ]) ?>
    <?php endforeach; ?>
</div>
