<?php
declare(strict_types=1);

$definitions = [
    'employee_id' => ['Nhân viên', 'employee', null, true],
    'usual_allowance_id' => ['Loại phụ cấp', 'reference', 'usual_allowance_id', true],
    'amount' => ['Số tiền', 'decimal', null, true],
    'amount_currency_id' => ['Tiền tệ', 'reference', 'amount_currency_id', true],
    'date_start' => ['Ngày bắt đầu', 'date', null, true],
    'date_end' => ['Ngày kết thúc', 'date', null],
    'description' => ['Ghi chú', 'textarea', 100],
];
?>
<div class="row">
    <?php foreach ($definitions as $field => $definition) : ?>
        <?= $this->element('AttendanceConfiguration/field', [
            'prefix' => 'EmployeeUsualAllowances', 'field' => $field, 'definition' => $definition,
        ]) ?>
    <?php endforeach; ?>
</div>
