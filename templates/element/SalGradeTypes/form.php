<?php
declare(strict_types=1);

$definitions = [
    'code' => ['Mã', 'text', 32, true],
    'sal_grade_type_name' => ['Tên phương thức tính lương', 'text', 50, true],
    'description' => ['Mô tả', 'textarea', 100],
];
?>
<div class="row">
    <?php foreach ($definitions as $field => $definition) : ?>
        <?= $this->element('AttendanceConfiguration/field', [
            'prefix' => 'SalGradeTypes', 'field' => $field, 'definition' => $definition,
        ]) ?>
    <?php endforeach; ?>
</div>
