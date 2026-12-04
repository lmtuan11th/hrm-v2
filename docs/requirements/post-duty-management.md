# Đăng ký ra trực — DutyRests

Trang /duty-rests, dưới Chấm công, có Modal đơn và grid lọc theo nhân viên, trạng thái, khoảng ngày ra trực. Người dùng chọn phân công trực đêm đã duyệt và kiểu 0 Đi làm, 1 Ra trực sáng, 2 Ra trực chiều hoặc 3 Ra trực cả ngày. Server lấy Employee ID từ bản ghi nguồn và ngày ra trực bằng D+1. Mỗi nguồn chỉ có một đăng ký hoạt động. Cùng một nhân viên chỉ có một bản ghi ra trực hoạt động mỗi ngày. [V1 DutyCatalogService](../../../hrm/src/Service/DutyCatalogService.php#L333)

Duyệt phân công trực đêm có thể tạo đề xuất Draft nếu policy đang bật và chưa có đơn cùng ngày hoặc nguồn. Gợi ý và trạng thái trực được ghi trong cùng transaction. Tạo thủ công dùng cờ false. Sửa và xóa cần trạng thái Draft/Rejected. Bản ghi đã có snapshot được bảo vệ khi xóa. [Workflow V1](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L371) · [Các cột](../migration/duty-field-mapping.md)

Thao tác POST submit/approve/reject/cancel dùng bốn quyền `duty_rests.*` riêng. Khi duyệt, nguồn được đối chiếu lại. Ngày ra trực có thể sang tháng sau dù lịch trực bắt đầu ở tháng trước. DutyRests là nguồn riêng của Attendance và việc lưu không phát sinh đơn nghỉ phép. [Dependencies](../business/duty-attendance-dependencies.md)
