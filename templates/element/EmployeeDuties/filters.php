<div class="row">
    <?php foreach ([
        'employee_id' => ['Nhân viên', 'employee', null],
        'status' => ['Trạng thái', 'enum', \App\Service\DutyFields::LABELS['status']],
        'date_from' => ['Từ ngày', 'date', null],
        'date_to' => ['Đến ngày', 'date', null],
    ] as $field => $definition): ?>
        <?= $this->element('AttendanceConfiguration/field', [
            'prefix' => 'EmployeeDutyFilter', 'field' => $field, 'definition' => $definition, 'filter' => true,
        ]) ?>
    <?php endforeach; ?>
</div>
