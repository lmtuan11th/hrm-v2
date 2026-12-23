<?php
declare(strict_types=1);

$definitions = [
    'code' => ['Mã', 'text', 32, true],
    'product_name' => ['Tên sản phẩm', 'text', 100, true],
    'product_type' => ['Loại sản phẩm', 'text', 100],
    'product_style' => ['Kiểu sản phẩm', 'text', 100],
    'design_style' => ['Kiểu thiết kế', 'text', 100],
    'ranges' => ['Phạm vi (ranges)', 'text', 100],
    'unit_price' => ['Đơn giá/cấu hình giá', 'textarea', 1000],
    'currency_id' => ['Tiền tệ', 'reference', 'currency_id'],
    'description' => ['Mô tả', 'textarea', 100],
];
?>
<div class="row">
    <?php foreach ($definitions as $field => $definition) : ?>
        <?= $this->element('AttendanceConfiguration/field', [
            'prefix' => 'Products', 'field' => $field, 'definition' => $definition,
        ]) ?>
    <?php endforeach; ?>
</div>
