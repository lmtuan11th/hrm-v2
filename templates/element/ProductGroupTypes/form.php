<?php
declare(strict_types=1);

$definitions = [
    'code' => ['Mã', 'text', 32, true],
    'product_group_type_name' => ['Tên loại nhóm sản phẩm', 'text', 50, true],
    'product_group_type' => ['Phân loại', 'text', 32],
    'formula_work_day' => ['Công thức công', 'textarea', 2000],
    'formula_amount' => ['Công thức tiền 1', 'textarea', 1000],
    'formula_amount2' => ['Công thức tiền 2', 'textarea', 1000],
    'description' => ['Mô tả', 'textarea', 100],
];
?>
<div class="row">
    <?php foreach ($definitions as $field => $definition) : ?>
        <?= $this->element('AttendanceConfiguration/field', [
            'prefix' => 'ProductGroupTypes', 'field' => $field, 'definition' => $definition,
        ]) ?>
    <?php endforeach; ?>
</div>
