<?php
declare(strict_types=1);

$definitions = [
    'code' => ['Mã', 'text', 32, true],
    'usual_allowance_name' => ['Tên phụ cấp thường xuyên', 'text', 100, true],
    'allowance_type' => ['Loại phụ cấp', 'text', 32],
    'method_payroll_type' => ['Phương pháp tính lương', 'text', 32],
    'formula_pit' => ['Công thức PIT', 'textarea', 1000],
    'formula' => ['Công thức', 'textarea', 1000],
    'description' => ['Mô tả', 'textarea', 100],
];
?>
<div class="row">
    <?php foreach ($definitions as $field => $definition) : ?>
        <?= $this->element('AttendanceConfiguration/field', [
            'prefix' => 'UsualAllowances', 'field' => $field, 'definition' => $definition,
        ]) ?>
    <?php endforeach; ?>
</div>
