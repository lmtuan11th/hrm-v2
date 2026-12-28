<?php
declare(strict_types=1);

$fields = [
    'org_structure_id' => ['Đơn vị thực hiện', 'reference', 'org_structure_id', true],
    'product_id' => ['Sản phẩm', 'reference', 'product_id', true],
    'revision_no' => ['Phiên bản', 'integer', null, true],
    'date_from' => ['Từ ngày', 'date', null],
    'date_to' => ['Đến ngày', 'date', null],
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
