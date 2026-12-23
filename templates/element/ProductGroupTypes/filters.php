<?php
declare(strict_types=1);

$definitions = [
    'product_group_type' => ['Phân loại', 'text', 32],
];
?>
<div class="row">
    <?php foreach ($definitions as $field => $definition) : ?>
        <?= $this->element('AttendanceConfiguration/field', [
            'prefix' => 'ProductGroupTypesFilter', 'field' => $field, 'definition' => $definition, 'filter' => true,
        ]) ?>
    <?php endforeach; ?>
</div>
