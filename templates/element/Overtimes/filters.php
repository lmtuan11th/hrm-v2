<div class="row">
    <?php foreach ([
        'employee_id' => ['Nhân viên', 'employee', null],
        'shift_id' => ['Ca làm việc', 'reference', 'filter_shifts'],
        'overtime_type_id' => ['Loại tăng ca', 'reference', 'filter_overtime_types'],
        'status' => ['Trạng thái', 'text', 32],
        'date_from' => ['Từ ngày', 'date', null],
        'date_to' => ['Đến ngày', 'date', null],
    ] as $field => $definition): ?>
        <?= $this->element('AttendanceConfiguration/field', [
            'prefix' => 'OvertimeFilter',
            'field' => $field,
            'definition' => $definition,
            'filter' => true,
        ]) ?>
    <?php endforeach; ?>
</div>
