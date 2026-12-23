<?php
declare(strict_types=1);

$definitions = [
    'product_id' => ['Sản phẩm', 'reference', 'product_id'],
    'unit_price_currency_id' => ['Tiền tệ', 'reference', 'unit_price_currency_id'],
    'date_from' => ['Hiệu lực từ ngày', 'date', 0],
    'date_to' => ['Hiệu lực đến ngày', 'date', 0],
];
?>
<div class="row">
    <?php foreach ($definitions as $field => $definition) : ?>
        <?= $this->element('AttendanceConfiguration/field', [
            'prefix' => 'ProceduresFilter', 'field' => $field, 'definition' => $definition, 'filter' => true,
        ]) ?>
    <?php endforeach; ?>
</div>
