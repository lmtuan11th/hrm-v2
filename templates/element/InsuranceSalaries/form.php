<?php
declare(strict_types=1);

$definitions = [
    'employee_id' => ['Nhân viên', 'employee', null, true],
    'date_effective' => ['Ngày hiệu lực', 'date', null, true],
    'insurance_salary' => ['Lương bảo hiểm', 'decimal', null, true],
    'insurance_rate' => ['Hệ số/tỷ lệ', 'decimal', null],
    'ins_sal_currency_id' => ['Tiền tệ', 'reference', 'ins_sal_currency_id'],
    'description' => ['Ghi chú', 'textarea', 100],
];
?>
<div class="row">
    <?php foreach ($definitions as $field => $definition) : ?>
        <?= $this->element('AttendanceConfiguration/field', [
            'prefix' => 'InsuranceSalaries', 'field' => $field, 'definition' => $definition,
        ]) ?>
    <?php endforeach; ?>
</div>
