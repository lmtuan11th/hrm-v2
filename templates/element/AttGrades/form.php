<fieldset>
    <legend class="h6 mb-3">Thông tin phân công</legend>
    <div class="row">
        <?php foreach ([
            'employee_id' => ['Nhân viên', 'employee', null, true],
            'att_grade_type_id' => ['Phương thức tính công', 'reference', 'att_grade_types', true],
            'date_effective' => ['Ngày giờ hiệu lực', 'datetime', null, true],
            'code' => ['Mã phân công', 'text', 32],
            'description' => ['Ghi chú', 'textarea', 100],
        ] as $field => $definition): ?>
            <?= $this->element('AttendanceConfiguration/field', [
                'prefix' => 'AttGrade', 'field' => $field, 'definition' => $definition,
            ]) ?>
        <?php endforeach; ?>
    </div>
</fieldset>
