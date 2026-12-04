<fieldset>
    <legend class="h6 mb-3">Thông tin đơn nghỉ phép</legend>
    <div class="row">
        <?php foreach ([
            'code' => ['Mã đơn', 'text', 32],
            'employee_id' => ['Nhân viên', 'employee', null, true],
            'leave_type_id' => ['Loại nghỉ phép', 'reference', 'leave_types', true],
            'date_start' => ['Bắt đầu nghỉ', 'datetime', null, true],
            'date_end' => ['Kết thúc nghỉ', 'datetime', null, true],
            'duration_type' => ['Thời lượng nghỉ', 'text', 32],
            'description' => ['Ghi chú', 'textarea', 100],
        ] as $field => $definition): ?>
            <?= $this->element('AttendanceConfiguration/field', [
                'prefix' => 'LeaveDay',
                'field' => $field,
                'definition' => $definition,
                'suggestions' => match ($field) {
                    'status' => ['Approved' => 'Đã duyệt'],
                    'duration_type' => [
                        'Full' => 'Nguyên ca',
                        'FirstHalfShift' => 'Nửa đầu ca',
                        'LastHalfShift' => 'Nửa cuối ca',
                        'MiddleShift' => 'Giữa ca',
                    ],
                    default => [],
                },
            ]) ?>
        <?php endforeach; ?>
    </div>
</fieldset>

<fieldset class="border-top pt-2 mt-2">
    <legend class="h6 mb-3 float-none w-auto pe-2">Duyệt và phản hồi</legend>
    <div class="row">
        <?php foreach ([
            'status' => ['Trạng thái', 'text', 32],
            'date_inform' => ['Ngày giờ thông báo', 'datetime', null],
            'current_approve_by' => ['Người đang duyệt', 'employee', null],
            'next_approve_by' => ['Người duyệt tiếp', 'employee', null],
            'is_feedback' => ['Đã phản hồi', 'boolean', null],
            'is_send_mail' => ['Đã gửi email', 'boolean', null],
            'is_document_ins' => ['Có chứng từ bảo hiểm', 'boolean', null],
            'is_pregnant' => ['Liên quan thai sản', 'boolean', null],
            'feedback_comment' => ['Nội dung phản hồi', 'textarea', 1000],
            'reject_comment' => ['Lý do từ chối', 'textarea', 1000],
        ] as $field => $definition): ?>
            <?= $this->element('AttendanceConfiguration/field', [
                'prefix' => 'LeaveDay',
                'field' => $field,
                'definition' => $definition,
                'suggestions' => match ($field) {
                    'status' => ['Approved' => 'Đã duyệt'],
                    'duration_type' => [
                        'Full' => 'Nguyên ca',
                        'FirstHalfShift' => 'Nửa đầu ca',
                        'LastHalfShift' => 'Nửa cuối ca',
                        'MiddleShift' => 'Giữa ca',
                    ],
                    default => [],
                },
            ]) ?>
        <?php endforeach; ?>
    </div>
</fieldset>
