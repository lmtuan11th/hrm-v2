<?php
declare(strict_types=1);

$fields = [
    'efficiency_year' => ['Năm áp dụng', 'integer', null, true],
    'seniority_month' => ['Thâm niên (tháng)', 'integer', null, true],
    'date_from' => ['Hiệu lực từ ngày', 'date', null],
    'date_to' => ['Hiệu lực đến ngày', 'date', null],
];
?>
<div class="row g-3" data-product-record>

    <?php foreach ($fields as $field => $definition) : ?>
        <?= $this->element('AttendanceConfiguration/field', [
            'prefix' => 'EfficienciesFilter', 'field' => $field, 'definition' => $definition,
            'filter' => true,
        ]) ?>
    <?php endforeach; ?>
</div>
