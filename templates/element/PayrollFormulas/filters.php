<?php
declare(strict_types=1);

use App\Service\Payroll\PayrollFormulaEngine;

$types = array_combine(PayrollFormulaEngine::TYPES, PayrollFormulaEngine::TYPES);
$definitions = [
    'payroll_group_id' => ['Nhóm lương', 'reference', 'payroll_group_id'],
    'code' => ['Mã công thức', 'text', 32],
    'formula_name' => ['Tên công thức', 'text', 500],
    'formula_type' => ['Kiểu kết quả', 'enum', $types],
    'is_all_payroll_group' => ['Dùng chung', 'boolean', null],
    'is_save_payroll' => ['Lưu kết quả', 'boolean', null],
    'is_bonus' => ['Thành phần thưởng', 'boolean', null],
];
?>
<div class="row">
    <?php foreach ($definitions as $field => $definition) : ?>
        <?= $this->element('AttendanceConfiguration/field', [
            'prefix' => 'PayrollFormulasFilter', 'field' => $field, 'definition' => $definition, 'filter' => true,
        ]) ?>
    <?php endforeach; ?>
</div>
