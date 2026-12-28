<?php
declare(strict_types=1);

$fields = [
    'code' => ['Mã đơn giá', 'text', 32, true],
    'org_structure_id' => ['Đơn vị thực hiện', 'reference', 'org_structure_id', true],
    'product_id' => ['Công việc', 'reference', 'product_id', true],
    'revision_no' => ['Phiên bản đơn giá', 'integer', null, true],
    'date_effective' => ['Ngày hiệu lực', 'date', null, true],
    'quantity' => ['Mốc khối lượng', 'decimal', null],
    'total_unit_price' => ['Đơn giá / đơn vị', 'decimal', null, true],
    'bonus_plan' => ['Định mức thưởng', 'decimal', null],
    'description' => ['Ghi chú', 'textarea', 100],
];
?>
<div class="row g-3" data-product-record>

    <?php foreach ($fields as $field => $definition) : ?>
        <?= $this->element('AttendanceConfiguration/field', [
            'prefix' => 'ProductBonusRates', 'field' => $field, 'definition' => $definition,
            'filter' => false,
        ]) ?>
    <?php endforeach; ?>
</div>
<p>Đơn giá áp dụng cho một đơn vị công việc, ví dụ một lượt khám hoặc một dịch vụ hoàn thành.
    Mốc khối lượng và định mức thưởng là giá trị tham khảo. Hệ số thưởng do công thức lương quy định.</p>
