<?php
declare(strict_types=1);

$fields = [
    'product_id' => ['Công việc', 'reference', 'product_id', true],
];
?>
<div class="row g-3" data-product-record>
    <?= $this->element('PayrollCatalogs/history_filters', [
        'prefix' => 'ProductPersonalsFilter', 'gradeFilter' => false, 'workDateFilter' => true,
    ]) ?>
    <?php foreach ($fields as $field => $definition) : ?>
        <?= $this->element('AttendanceConfiguration/field', [
            'prefix' => 'ProductPersonalsFilter', 'field' => $field, 'definition' => $definition,
            'filter' => true,
        ]) ?>
    <?php endforeach; ?>
</div>
