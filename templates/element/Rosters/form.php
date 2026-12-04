<fieldset>
    <legend class="h6 mb-3">Thông tin lịch cá nhân</legend>
    <div class="row">
        <?php foreach ([
            'code' => ['Mã lịch', 'text', 32],
            'employee_id' => ['Nhân viên', 'employee', null, true],
            'roster_type' => ['Loại lịch cá nhân', 'enum', \App\Model\Table\RostersTable::TYPES, true],
            'date_start' => ['Ngày giờ bắt đầu', 'datetime', null, true],
            'date_end' => ['Ngày giờ kết thúc', 'datetime', null, true],
            'status' => ['Trạng thái', 'text', 32],
            'description' => ['Ghi chú', 'textarea', 100],
        ] as $field => $definition): ?>
            <?= $this->element('AttendanceConfiguration/field', [
                'prefix' => 'Roster', 'field' => $field, 'definition' => $definition,
            ]) ?>
        <?php endforeach; ?>
    </div>
</fieldset>
<?php
$days = [
    'mon' => 'Thứ Hai',
    'tue' => 'Thứ Ba',
    'wed' => 'Thứ Tư',
    'thu' => 'Thứ Năm',
    'fri' => 'Thứ Sáu',
    'sat' => 'Thứ Bảy',
    'sun' => 'Chủ nhật',
];
?>
<?php foreach (['' => 'Ca theo từng thứ'] as $week => $legend): ?>
    <fieldset class="border-top pt-2 mt-2">
        <legend class="h6 mb-3 float-none w-auto pe-2"><?= h($legend) ?></legend>
        <div class="row">
            <?php foreach ($days as $day => $label): ?>
                <?= $this->element('AttendanceConfiguration/field', [
                    'prefix' => 'Roster',
                    'field' => $day . '_shift_id' . $week,
                    'definition' => [$label, 'reference', 'shifts'],
                ]) ?>
            <?php endforeach; ?>
        </div>
    </fieldset>
<?php endforeach; ?>
