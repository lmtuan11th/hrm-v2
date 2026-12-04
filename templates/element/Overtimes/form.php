<fieldset>
    <legend class="h6 mb-3">Thông tin đơn tăng ca</legend>
    <div class="row">
        <?php foreach ([
            'code' => ['Mã đơn', 'text', 32],
            'employee_id' => ['Nhân viên', 'employee', null, true],
            'shift_id' => ['Ca làm việc', 'reference', 'shifts'],
            'work_date' => ['Ngày giờ ghi nhận tăng ca', 'datetime', null, true],
            'in_time' => ['Bắt đầu tăng ca', 'datetime', null],
            'out_time' => ['Kết thúc tăng ca', 'datetime', null],
            'duration_type' => ['Hình thức', 'text', 32],
            'reason_ot' => ['Lý do tăng ca', 'textarea', 200],
            'description' => ['Ghi chú', 'textarea', 100],
        ] as $field => $definition): ?>
            <?= $this->element('AttendanceConfiguration/field', [
                'prefix' => 'Overtime',
                'field' => $field,
                'definition' => $definition,
                'suggestions' => match ($field) {
                    'status' => ['Approved' => 'Đã duyệt'],
                    default => [],
                },
            ]) ?>
        <?php endforeach; ?>
    </div>
</fieldset>

<fieldset class="border-top pt-2 mt-2">
    <legend class="h6 mb-3 float-none w-auto pe-2">Giờ đăng ký theo loại tăng ca</legend>
    <?php foreach (\App\Model\Table\OvertimesTable::SLOTS as $slot): ?>
        <div class="row">
            <?= $this->element('AttendanceConfiguration/field', [
                'prefix' => 'Overtime',
                'field' => 'register_hours' . $slot,
                'definition' => ['Số giờ nhóm ' . $slot, 'decimal', null],
            ]) ?>
            <?= $this->element('AttendanceConfiguration/field', [
                'prefix' => 'Overtime',
                'field' => 'overtime_type_id' . $slot,
                'definition' => ['Loại tăng ca nhóm ' . $slot, 'reference', 'overtime_types'],
            ]) ?>
        </div>
    <?php endforeach; ?>
</fieldset>

<fieldset class="border-top pt-2 mt-2">
    <legend class="h6 mb-3 float-none w-auto pe-2">Duyệt và phản hồi</legend>
    <div class="row">
        <?php foreach ([
            'status' => ['Trạng thái', 'text', 32],
            'approved_hours' => ['Số giờ đã duyệt', 'decimal', null],
            'current_approve_by' => ['Người đang duyệt', 'employee', null],
            'next_approve_by' => ['Người duyệt tiếp', 'employee', null],
            'is_feedback' => ['Đã phản hồi', 'boolean', null],
            'is_send_mail' => ['Đã gửi email', 'boolean', null],
            'feedback_comment' => ['Nội dung phản hồi', 'textarea', 1000],
            'reject_comment' => ['Lý do từ chối', 'textarea', 1000],
        ] as $field => $definition): ?>
            <?= $this->element('AttendanceConfiguration/field', [
                'prefix' => 'Overtime',
                'field' => $field,
                'definition' => $definition,
                'suggestions' => match ($field) {
                    'status' => ['Approved' => 'Đã duyệt'],
                    default => [],
                },
            ]) ?>
        <?php endforeach; ?>
    </div>
</fieldset>
