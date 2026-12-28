<?php
declare(strict_types=1);

$fields = [
    'code' => ['Mã ghi nhận', 'text', 32, true],
    'employee_id' => ['Nhân viên', 'employee', null, true],
    'work_date' => ['Ngày làm việc', 'date', null, true],
    'org_structure_id' => ['Đơn vị thực hiện', 'reference', 'org_structure_id', true],
    'product_id' => ['Công việc', 'reference', 'product_id', true],
    'revision_no' => ['Phiên bản đơn giá', 'integer', null, true],
    'quantity' => ['Khối lượng công việc', 'decimal', null, true],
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
<p>Mỗi lần ghi nhận cần một mã riêng. Hệ thống xác định lịch sử công tác theo ngày làm việc.
    Chỉ chọn công việc không yêu cầu khai báo công đoạn.</p>
