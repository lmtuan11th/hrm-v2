<?= $this->element('Duties/workflow') ?>
<fieldset>
    <legend class="h6 mb-3">Thông tin phân công</legend>
    <div class="row">
        <?php foreach ([
            'code' => ['Mã phân công', 'text', 32],
            'employee_id' => ['Nhân viên', 'employee', null, true],
            'duty_date' => ['Ngày bắt đầu trực', 'date', null, true],
            'duty_type_id' => ['Loại trực', 'reference', 'duty_types', true],
            'duty_policy_id' => ['Chính sách', 'reference', 'duty_policies', true],
            'night_shift_id' => ['Ca trực đêm (nếu có)', 'reference', 'shifts'],
            'description' => ['Ghi chú', 'textarea', 500],
        ] as $field => $definition): ?>
            <?= $this->element('AttendanceConfiguration/field', [
                'prefix' => 'EmployeeDuty', 'field' => $field, 'definition' => $definition,
            ]) ?>
        <?php endforeach; ?>
    </div>
</fieldset>
