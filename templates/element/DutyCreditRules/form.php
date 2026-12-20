<fieldset>
    <legend class="h6 mb-3">Quy tắc quy đổi công</legend>
    <div class="row">
        <?php foreach (
            [
                'duty_policy_id' => ['Chính sách', 'reference', 'duty_policies', true],
                'credit_kind' => ['Nhóm quy tắc', 'enum', \App\Service\DutyFields::LABELS['credit_kind'], true],
                'day_type' => ['Loại ngày', 'enum', \App\Service\DutyFields::LABELS['day_type'], true],
                'duty_mask' => ['Buổi trực', 'enum', \App\Service\DutyFields::LABELS['period'], true],
                'date_effective' => ['Hiệu lực từ', 'date', null, true],
                'rest_type' => ['Kiểu ra trực', 'enum', \App\Service\DutyFields::LABELS['rest'], true],
                'worked_mask' => ['Buổi thực làm', 'enum', \App\Service\DutyFields::LABELS['worked'], true],
                'target_paid_days' => ['Tổng công mục tiêu', 'decimal', 6, true],
                'description' => ['Diễn giải', 'textarea', 255],
            ] as $field => $definition
        ): ?>
            <?php if (!$directEnabled && in_array($field, ['credit_kind', 'day_type', 'duty_mask', 'date_effective'], true)) {
                continue;
            } ?>
            <?= $this->element('AttendanceConfiguration/field', [
                'prefix' => 'DutyCreditRule',
                'field' => $field,
                'definition' => $definition,
            ]) ?>
        <?php endforeach; ?>
    </div>
</fieldset>
