<?php
declare(strict_types=1);

$definitions = [
    'product_type' => ['Loại sản phẩm', 'text', 100],
    'currency_id' => ['Tiền tệ', 'reference', 'currency_id'],
];
?>
<div class="row">
    <?php foreach ($definitions as $field => $definition) : ?>
        <?= $this->element('AttendanceConfiguration/field', [
            'prefix' => 'ProductsFilter', 'field' => $field, 'definition' => $definition, 'filter' => true,
        ]) ?>
    <?php endforeach; ?>
</div>
