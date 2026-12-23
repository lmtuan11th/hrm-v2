<?php
declare(strict_types=1);

$definitions = [
    'code' => ['Mã', 'text', 32, true],
    'unusual_allowance_name' => ['Tên phụ cấp không thường xuyên', 'text', 100, true],
    'allowance_type' => ['Loại phụ cấp', 'text', 32],
    'is_add_to_hourly_rate' => ['Cộng vào đơn giá giờ', 'boolean', [], false, 'placeholder' => 'Chưa cấu hình'],
    'is_charge_pit' => ['Cờ PIT', 'boolean', [], false, 'placeholder' => 'Chưa cấu hình'],
    'formula_pit' => ['Công thức PIT', 'textarea', 100],
    'formula' => ['Công thức', 'textarea', 1000],
    'description' => ['Mô tả', 'textarea', 100],
];
?>
<div class="row">
    <?php foreach ($definitions as $field => $definition) : ?>
        <?= $this->element('AttendanceConfiguration/field', [
            'prefix' => 'UnusualAllowances', 'field' => $field, 'definition' => $definition,
        ]) ?>
    <?php endforeach; ?>
</div>
