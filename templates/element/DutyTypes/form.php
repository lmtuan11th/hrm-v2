<fieldset>
    <legend class="h6 mb-3">Thông tin loại trực</legend>
    <p class="form-text">Mã loại trực được sử dụng làm ký hiệu trực trên báo cáo bảng chấm công.</p>
    <div class="row">
        <?php foreach ([
            'code' => ['Mã loại trực', 'text', 32, true],
            'duty_type_name' => ['Tên loại trực', 'text', 100, true],
            'legacy_value' => ['Tổ hợp buổi trực', 'enum', \App\Service\DutyFields::LABELS['legacy'], true],
            'is_active' => ['Đang sử dụng', 'boolean', null],
            'description' => ['Mô tả', 'textarea', 255],
        ] as $field => $definition): ?>
            <?= $this->element('AttendanceConfiguration/field', [
                'prefix' => 'DutyType', 'field' => $field, 'definition' => $definition,
            ]) ?>
        <?php endforeach; ?>
    </div>
</fieldset>
