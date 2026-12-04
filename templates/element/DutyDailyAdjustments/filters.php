<div class="row">
    <?php foreach ([
        'employee_id' => ['Nhân viên', 'employee', null],
        'date_from' => ['Từ ngày', 'date', null],
        'date_to' => ['Đến ngày', 'date', null],
    ] as $field => $definition): ?>
        <?= $this->element('AttendanceConfiguration/field', [
            'prefix' => 'DutyDailyAdjustmentFilter', 'field' => $field, 'definition' => $definition, 'filter' => true,
        ]) ?>
    <?php endforeach; ?>
</div>
