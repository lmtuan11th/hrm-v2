<?php
declare(strict_types=1);

$fields = [
    'org_structure_id' => ['Đơn vị thực hiện', 'reference', 'org_structure_id', true],
    'product_id' => ['Công việc', 'reference', 'product_id', true],
    'revision_no' => ['Phiên bản đơn giá', 'integer', null, true],
    'date_from' => ['Hiệu lực từ ngày', 'date', null],
    'date_to' => ['Hiệu lực đến ngày', 'date', null],
];
?>
<div class="row g-3" data-product-record>

    <?php foreach ($fields as $field => $definition) : ?>
        <?= $this->element('AttendanceConfiguration/field', [
            'prefix' => 'ProductBonusRatesFilter', 'field' => $field, 'definition' => $definition,
            'filter' => true,
        ]) ?>
    <?php endforeach; ?>
</div>
