<div class="row">
    <?php foreach ([
        'employee_id' => ['Nhân viên', 'employee', null],
        'leave_type_id' => ['Loại nghỉ phép', 'reference', 'leave_types'],
        'status' => ['Trạng thái', 'text', 32],
        'date_from' => ['Từ ngày', 'date', null],
        'date_to' => ['Đến ngày', 'date', null],
    ] as $field => $definition): ?>
        <?= $this->element('AttendanceConfiguration/field', [
            'prefix' => 'LeaveDayFilter',
            'field' => $field,
            'definition' => $definition,
            'filter' => true,
        ]) ?>
    <?php endforeach; ?>
</div>
