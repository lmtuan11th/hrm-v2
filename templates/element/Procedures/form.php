<?php
declare(strict_types=1);

$definitions = [
    'code' => ['Mã', 'text', 32, true],
    'product_id' => ['Sản phẩm', 'reference', 'product_id', true],
    'unit_price' => ['Đơn giá', 'decimal', 0],
    'unit_price_currency_id' => ['Tiền tệ', 'reference', 'unit_price_currency_id'],
    'bonus_plan' => ['Giá trị định mức thưởng', 'decimal', 0],
    'formula_price' => ['Công thức giá', 'textarea', 500],
    'formula_amount1' => ['Công thức tiền', 'textarea', 500],
    'date_effective' => ['Ngày hiệu lực', 'datetime', 0],
    'description' => ['Mô tả', 'textarea', 100],
];
?>
<div class="row">
    <?php foreach ($definitions as $field => $definition) : ?>
        <?= $this->element('AttendanceConfiguration/field', [
            'prefix' => 'Procedures', 'field' => $field, 'definition' => $definition,
        ]) ?>
    <?php endforeach; ?>
    <div class="col-12 crud-field">
        <label>ID công đoạn</label>
        <div class="crud-input" data-payroll-legacy="operation_id">Chưa cấu hình</div>
        <small class="text-muted">Chưa xác định danh mục C07_Operation.</small>
    </div>
</div>
<small class="text-muted">Nhập số có dấu chấm thập phân, tối đa 4 chữ số lẻ.</small>
