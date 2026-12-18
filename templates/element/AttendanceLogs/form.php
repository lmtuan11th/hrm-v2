<div class="row" data-manual-log>
    <?php foreach ([
        'employee_id' => ['Nhân viên', 'employee', null, true],
        'log_type' => ['Loại', 'enum', ['In' => 'Vào', 'Out' => 'Ra'], true],
        'date' => ['Ngày chấm công', 'date', null, true],
        'time' => ['Giờ chấm công', 'time', null, true],
        'description' => ['Lý do bổ sung', 'textarea', 100],
    ] as $field => $definition): ?>
        <?= $this->element('AttendanceConfiguration/field', compact('field', 'definition') + ['prefix' => 'Log']) ?>
    <?php endforeach; ?>
</div>
<dl class="row mb-0" data-log-detail hidden></dl>
