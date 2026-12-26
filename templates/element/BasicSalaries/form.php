<?php
declare(strict_types=1);

$definitions = [
    'employee_id' => ['Nhân viên', 'employee', null, true],
    'date_effective' => ['Ngày hiệu lực', 'date', null, true],
    'basic_salary' => ['Lương cơ bản', 'decimal', null, true],
    'salary_currency_id' => ['Tiền tệ', 'reference', 'salary_currency_id'],
    'personal_rate' => ['Hệ số cá nhân', 'decimal', null],
    'description' => ['Ghi chú', 'textarea', 100],
];
?>
<div class="row">
    <?php foreach ($definitions as $field => $definition) : ?>
        <?= $this->element('AttendanceConfiguration/field', [
            'prefix' => 'BasicSalaries', 'field' => $field, 'definition' => $definition,
        ]) ?>
    <?php endforeach; ?>
</div>
<details class="border-top pt-3 mt-2">
    <summary class="fw-bold mb-3">Phụ cấp bổ sung theo mức lương</summary>
    <?php foreach (range(1, 9) as $slot) : ?>
        <?php
        $allowance = [
            'allowance_value' . $slot => ['Phụ cấp ' . $slot, 'decimal', null],
            'allowance_currency_id' . $slot => ['Tiền tệ', 'reference', 'allowance_currency_id' . $slot],
        ];
        ?>
        <div class="row align-items-end">
            <?php foreach ($allowance as $field => $definition) : ?>
                <?= $this->element('AttendanceConfiguration/field', [
                    'prefix' => 'BasicSalaries', 'field' => $field, 'definition' => $definition,
                ]) ?>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
</details>
