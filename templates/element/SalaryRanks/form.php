<?php
declare(strict_types=1);

$definitions = [
    'code' => ['Mã ngạch', 'text', 32, true],
    'salary_rank_name' => ['Tên ngạch lương', 'text', 100, true],
    'increase_year' => ['Chu kỳ tăng lương (năm)', 'decimal', 0],
    'description' => ['Mô tả', 'textarea', 100],
];
?>
<div class="row">
    <?php foreach ($definitions as $field => $definition) : ?>
        <?= $this->element('AttendanceConfiguration/field', [
            'prefix' => 'SalaryRanks', 'field' => $field, 'definition' => $definition,
        ]) ?>
    <?php endforeach; ?>
</div>
