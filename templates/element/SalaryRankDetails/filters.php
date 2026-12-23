<?php
declare(strict_types=1);

$definitions = [
    'salary_rank_id' => ['Ngạch lương', 'reference', 'salary_rank_id'],
    'rank_type' => ['Loại bậc', 'text', 50],
];
?>
<div class="row">
    <?php foreach ($definitions as $field => $definition) : ?>
        <?= $this->element('AttendanceConfiguration/field', [
            'prefix' => 'SalaryRankDetailsFilter', 'field' => $field, 'definition' => $definition, 'filter' => true,
        ]) ?>
    <?php endforeach; ?>
</div>
