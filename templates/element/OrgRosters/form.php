<fieldset>
    <legend class="h6 mb-3">Thông tin lịch đơn vị</legend>
    <div class="row">
        <?= $this->element('OrgRosters/organization', ['prefix' => 'OrgRoster', 'filter' => false]) ?>
        <?php foreach ([
            'code' => ['Mã lịch', 'text', 32],
            'date_effective' => ['Ngày giờ hiệu lực', 'datetime', null, true],
            'status' => ['Trạng thái', 'text', 32],
            'description' => ['Ghi chú', 'textarea', 100],
        ] as $field => $definition): ?>
            <?= $this->element('AttendanceConfiguration/field', [
                'prefix' => 'OrgRoster', 'field' => $field, 'definition' => $definition,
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
<?php foreach ([1 => 'Tuần lẻ (1)', 2 => 'Tuần chẵn (2)'] as $week => $legend): ?>
    <fieldset class="border-top pt-2 mt-2">
        <legend class="h6 mb-3 float-none w-auto pe-2"><?= h($legend) ?></legend>
        <div class="row">
            <?php foreach ($days as $day => $label): ?>
                <?= $this->element('AttendanceConfiguration/field', [
                    'prefix' => 'OrgRoster',
                    'field' => $day . '_shift_id' . $week,
                    'definition' => [$label, 'reference', 'shifts'],
                ]) ?>
            <?php endforeach; ?>
        </div>
    </fieldset>
<?php endforeach; ?>
