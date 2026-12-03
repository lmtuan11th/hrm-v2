<fieldset>
    <legend class="h6 mb-3">Thông tin loại phép</legend>
    <div class="row">
        <?php foreach ([
            'code' => ['Mã loại phép', 'text', 32, true],
            'name' => ['Tên loại phép', 'text', 100, true],
            'leave_type' => ['Mã nhóm nghỉ', 'text', 32],
            'ins_doc_type' => ['Mã chứng từ bảo hiểm', 'text', 32],
            'description' => ['Ghi chú', 'textarea', 100],
        ] as $field => $definition): ?>
            <?= $this->element('AttendanceConfiguration/field', [
                'prefix' => 'LeaveType', 'field' => $field, 'definition' => $definition,
            ]) ?>
        <?php endforeach; ?>
    </div>
</fieldset>
<fieldset class="border-top pt-3 mt-2">
    <legend class="h6 mb-3">Hạn mức và áp dụng</legend>
    <div class="row">
        <?php foreach ([
            'max_per_time' => ['Hạn mức mỗi lần', 'decimal', 10],
            'max_per_year' => ['Hạn mức mỗi năm', 'decimal', 10],
            'company_rate' => ['Tỷ lệ công ty', 'decimal', 5],
            'insurance_rate' => ['Tỷ lệ bảo hiểm', 'decimal', 5],
            'remove_holiday' => ['Loại ngày lễ khi áp dụng phép', 'boolean', null, true],
            'is_not_show_portal' => ['Ẩn trên cổng thông tin', 'boolean', null, true],
        ] as $field => $definition): ?>
            <?= $this->element('AttendanceConfiguration/field', [
                'prefix' => 'LeaveType', 'field' => $field, 'definition' => $definition,
            ]) ?>
        <?php endforeach; ?>
    </div>
</fieldset>
