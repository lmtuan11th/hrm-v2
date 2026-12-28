<?php
declare(strict_types=1);

$fields = [
    'org_structure_id' => ['Đơn vị', 'reference', 'org_structure_id'],
    'product_group_type_id' => ['Loại nhóm phân bổ', 'reference', 'product_group_type_id'],
    'date_from' => ['Từ ngày', 'date', null],
    'date_to' => ['Đến ngày', 'date', null],
];
?>
<div class="row g-3" data-product-record>

    <?php foreach ($fields as $field => $definition) : ?>
        <?= $this->element('AttendanceConfiguration/field', [
            'prefix' => 'ProductGroupsFilter', 'field' => $field, 'definition' => $definition,
            'filter' => true,
        ]) ?>
    <?php endforeach; ?>
</div>
