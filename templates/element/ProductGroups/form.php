<?php
declare(strict_types=1);

$fields = [
    'code' => ['Mã nhóm', 'text', 32, true],
    'org_structure_id' => ['Đơn vị', 'reference', 'org_structure_id', true],
    'product_group_type_id' => ['Loại nhóm phân bổ', 'reference', 'product_group_type_id', true],
    'currency_id' => ['Tiền tệ', 'reference', 'currency_id', true],
    'month_year' => ['Ngày đầu tháng lương', 'date', null, true],
    'date_from' => ['Từ ngày', 'date', null, true],
    'date_to' => ['Đến ngày', 'date', null, true],
    'month_transfer' => ['Ngày đầu tháng nhận quỹ', 'date', null],
    'salary_budget' => ['Quỹ lương thưởng 1', 'decimal', null, true],
    'salary_budget2' => ['Quỹ lương thưởng 2', 'decimal', null],
    'salary_productivity' => ['Giá trị năng suất', 'decimal', null],
    'salary_productivity_other' => ['Giá trị năng suất khác', 'decimal', null],
    'description' => ['Ghi chú', 'textarea', 100],
];
?>
<div class="row g-3" data-product-record>

    <?php foreach ($fields as $field => $definition) : ?>
        <?= $this->element('AttendanceConfiguration/field', [
            'prefix' => 'ProductGroups', 'field' => $field, 'definition' => $definition,
            'filter' => false,
        ]) ?>
    <?php endforeach; ?>
</div>
<p>Loại nhóm xác định cách quy đổi công và phân bổ từng quỹ. Chỉ nhập quỹ 2 khi có công thức tương ứng.
    Nếu chuyển quỹ, chọn ngày đầu tháng nhận sau tháng lương.</p>
