<?php
declare(strict_types=1);

$definitions = [
    'allowance_type' => ['Loại phụ cấp', 'text', 32],
    'method_payroll_type' => ['Phương pháp tính lương', 'text', 32],
];
?>
<div class="row">
    <?php foreach ($definitions as $field => $definition) : ?>
        <?= $this->element('AttendanceConfiguration/field', [
            'prefix' => 'UsualAllowancesFilter', 'field' => $field, 'definition' => $definition, 'filter' => true,
        ]) ?>
    <?php endforeach; ?>
</div>
