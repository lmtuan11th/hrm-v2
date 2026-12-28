<?php
declare(strict_types=1);

$fields = [
    'code' => ['Mã', 'text', 32, true],
    'employee_id' => ['Nhân viên', 'employee', null, true],
    'work_date' => ['Ngày làm việc', 'date', null, true],
    'org_structure_id' => ['Đơn vị thực hiện', 'reference', 'org_structure_id', true],
    'product_id' => ['Sản phẩm', 'reference', 'product_id', true],
    'revision_no' => ['Phiên bản', 'integer', null, true],
    'quantity' => ['Sản lượng', 'decimal', null, true],
    'description' => ['Ghi chú', 'textarea', 100],
];
?>
<div class="row g-3" data-product-record>

    <?php foreach ($fields as $field => $definition) : ?>
        <?= $this->element('AttendanceConfiguration/field', [
            'prefix' => 'ProductPersonals', 'field' => $field, 'definition' => $definition,
            'filter' => false,
        ]) ?>
    <?php endforeach; ?>
</div>
<p>Mỗi giao dịch có mã riêng. Lịch sử công tác lấy theo ngày làm việc. Chỉ nhập sản phẩm không yêu cầu công đoạn.</p>
