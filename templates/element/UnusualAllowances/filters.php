<?php
declare(strict_types=1);

$definitions = [
    'allowance_type' => ['Loại phụ cấp', 'text', 32],
    'is_add_to_hourly_rate' => [
        'Cộng vào đơn giá giờ', 'enum', [0 => 'Không', 1 => 'Có', 'null' => 'Chưa cấu hình'],
    ],
    'is_charge_pit' => ['Cờ PIT', 'enum', [0 => 'Không', 1 => 'Có', 'null' => 'Chưa cấu hình']],
];
?>
<div class="row">
    <?php foreach ($definitions as $field => $definition) : ?>
        <?= $this->element('AttendanceConfiguration/field', [
            'prefix' => 'UnusualAllowancesFilter', 'field' => $field, 'definition' => $definition, 'filter' => true,
        ]) ?>
    <?php endforeach; ?>
</div>
