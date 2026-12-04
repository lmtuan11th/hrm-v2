<fieldset>
    <legend class="h6 mb-3">Quy tắc quy đổi công</legend>
    <div class="row">
        <?php foreach ([
            'duty_policy_id' => ['Chính sách', 'reference', 'duty_policies', true],
            'rest_type' => ['Kiểu ra trực', 'enum', \App\Service\DutyFields::LABELS['rest'], true],
            'worked_mask' => ['Buổi thực làm', 'enum', \App\Service\DutyFields::LABELS['worked'], true],
            'target_paid_days' => ['Tổng công mục tiêu', 'decimal', 6, true],
            'description' => ['Diễn giải', 'textarea', 255],
        ] as $field => $definition): ?>
            <?= $this->element('AttendanceConfiguration/field', [
                'prefix' => 'DutyCreditRule', 'field' => $field, 'definition' => $definition,
            ]) ?>
        <?php endforeach; ?>
    </div>
</fieldset>
