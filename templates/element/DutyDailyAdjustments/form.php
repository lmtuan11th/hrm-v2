<fieldset>
    <legend class="h6 mb-3">Dữ liệu đối soát</legend>
    <div class="row">
        <?php foreach ([
            'employee_name' => ['Nhân viên', 'text', 100],
            'work_date' => ['Ngày điều chỉnh', 'text', 10],
            'policy_name' => ['Chính sách', 'text', 100],
            'base_paid_days' => ['Công gốc', 'decimal', null],
            'target_paid_days' => ['Công mục tiêu', 'decimal', null],
            'adjustment_paid_days' => ['Chênh lệch', 'decimal', null],
            'worked_mask' => ['Buổi thực làm', 'enum', \App\Service\DutyFields::LABELS['worked']],
            'calculated_at' => ['Thời điểm tính', 'text', 19],
            'duty_rest_id' => ['Mã đăng ký ra trực', 'text', 32],
            'attendance_id' => ['Mã bảng công', 'text', 32],
        ] as $field => $definition): ?>
            <?= $this->element('AttendanceConfiguration/field', [
                'prefix' => 'DutyDailyAdjustment', 'field' => $field, 'definition' => $definition,
            ]) ?>
        <?php endforeach; ?>
    </div>
</fieldset>
