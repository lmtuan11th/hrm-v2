<?php
declare(strict_types=1);

echo $this->element('AttendanceInputs/groups', [
    'groups' => [
        'Thông tin chuyến đi' => [
            'employee_id' => ['Nhân viên', 'employee', null, true],
            'code' => ['Mã chuyến', 'text', 32],
            'business_trip_name' => ['Tên chuyến công tác', 'text', 100],
            'business_type' => ['Mã loại công tác', 'text', 32],
            'inviter' => ['Đơn vị hoặc người mời', 'text', 100],
            'description' => ['Ghi chú', 'textarea', 100],
        ],
        'Thời gian dự kiến và thực tế' => [
            'date_from_plan' => ['Bắt đầu dự kiến', 'datetime', null],
            'date_end_plan' => ['Kết thúc dự kiến', 'datetime', null],
            'date_start_actual' => ['Bắt đầu thực tế', 'datetime', null],
            'date_end_actual' => ['Kết thúc thực tế', 'datetime', null],
        ],
        'Địa điểm' => [
            'country_id' => ['Quốc gia', 'reference', 'countries'],
            'province_id' => ['Tỉnh, thành phố', 'reference', 'provinces'],
            'district_id' => ['Quận, huyện', 'reference', 'districts'],
            'ward_id' => ['Phường, xã', 'reference', 'wards'],
            'address' => ['Địa chỉ', 'text', 200],
        ],
        'Thị thực' => [
            'is_required_visa' => ['Yêu cầu thị thực', 'boolean', null],
            'date_issued' => ['Ngày cấp', 'datetime', null],
            'date_expiry' => ['Ngày hết hạn', 'datetime', null],
        ],
        'Chi phí' => [
            'total_business_cost' => ['Tổng chi phí', 'decimal', null],
            'currency_id' => ['Tiền tệ', 'reference', 'currencies'],
        ],
        'Đề xuất và phê duyệt' => [
            'proposed_by' => ['Người đề xuất', 'employee', null],
            'next_approve_by' => ['Người dự kiến duyệt tiếp', 'employee', null],
            'status' => ['Trạng thái', 'stored', null],
            'current_approver_name' => ['Người duyệt hiện tại', 'stored', null],
            'is_send_mail' => ['Đã gửi email', 'boolean', null],
            'feedback_comment' => ['Phản hồi', 'textarea', 500],
            'reject_comment' => ['Ghi chú từ chối', 'textarea', 500],
        ],
    ],
]);
