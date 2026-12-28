<?php
declare(strict_types=1);

$fields = [
    'code' => ['Mã', 'text', 32, true],
    'org_structure_id' => ['Đơn vị thực hiện', 'reference', 'org_structure_id', true],
    'product_id' => ['Sản phẩm', 'reference', 'product_id', true],
    'revision_no' => ['Phiên bản', 'integer', null, true],
    'date_effective' => ['Ngày hiệu lực', 'date', null, true],
    'quantity' => ['Mốc sản lượng', 'decimal', null],
    'total_unit_price' => ['Đơn giá', 'decimal', null, true],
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
<p>Đơn giá theo một đơn vị sản lượng. Định mức thưởng là giá trị tham khảo, không tự nhân tỷ lệ.</p>
