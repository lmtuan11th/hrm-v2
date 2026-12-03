<div class="row">
    <?php foreach ([
        'leave_type' => ['Mã nhóm nghỉ', 'text', 32],
        'remove_holiday' => ['Loại ngày lễ', 'boolean', null],
    ] as $field => $definition): ?>
        <?= $this->element('AttendanceConfiguration/field', [
            'prefix' => 'LeaveTypeFilter', 'field' => $field, 'definition' => $definition, 'filter' => true,
        ]) ?>
    <?php endforeach; ?>
</div>
