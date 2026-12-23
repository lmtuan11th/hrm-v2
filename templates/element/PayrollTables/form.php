<?php
declare(strict_types=1);

$definitions = [
    'code' => ['Mã', 'text', 32, true],
    'payroll_table_name' => ['Tên bảng lương', 'text', 50, true],
    'description' => ['Mô tả', 'textarea', 100],
];
?>
<div class="row">
    <?php foreach ($definitions as $field => $definition) : ?>
        <?= $this->element('AttendanceConfiguration/field', [
            'prefix' => 'PayrollTables', 'field' => $field, 'definition' => $definition,
        ]) ?>
    <?php endforeach; ?>
    <div class="col-12 crud-field">
        <label>ID cấu hình xuất</label>
        <div class="crud-input" data-payroll-legacy="export_id">Chưa cấu hình</div>
        <small class="text-muted">Chưa xác định danh mục D02_Export.</small>
    </div>
</div>
