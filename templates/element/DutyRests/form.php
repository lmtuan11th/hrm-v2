<?= $this->element('Duties/workflow') ?>
<fieldset>
    <legend class="h6 mb-3">Đăng ký ra trực</legend>
    <div class="row">
        <?php foreach ([
            'employee_duty_id' => ['Lịch trực đêm đã duyệt', 'reference', 'approved_night_duties', true],
            'rest_type' => ['Kiểu ra trực', 'enum', \App\Service\DutyFields::LABELS['rest'], true],
            'description' => ['Ghi chú', 'textarea', 500],
        ] as $field => $definition): ?>
            <?= $this->element('AttendanceConfiguration/field', [
                'prefix' => 'DutyRest', 'field' => $field, 'definition' => $definition,
            ]) ?>
        <?php endforeach; ?>
    </div>
</fieldset>
