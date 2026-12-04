# Lưu bảng công và kết quả từng nhân viên

**Khóa nghiệp vụ** là cặp employee_id và tháng lịch chứa attendance_month. `attendances.id` là PK độc lập. `idx_attendances_1` chỉ là index thường theo employee_id, attendance_month. AttendanceItems phụ thuộc attendance_id, có thể có nhiều item cùng ngày/ca; không upsert theo ngày. Với snapshot Duty, duty_rest_id có unique và giữ ID snapshot khi cập nhật. [DDL](../migration/attendance-result-field-mapping.md)

V1 khóa hàng Employee trong transaction, tìm các header theo nhân viên/tháng, archive header và items theo ID rồi insert mới. Lỗi nguồn Duty hoặc lỗi lưu rollback toàn bộ thay đổi của đúng người, các transaction thành công trước không rollback. V1 không phân biệt Manual/Calculated ở header và có thể đổi ID, làm mờ dấu hiệu chỉnh tay, tham chiếu hoặc số dư cũ. Bản ghi Workday Manual vẫn chỉ là input. [Writer V1](../../../hrm/src/Service/AttendanceCalculationService.php#L295) · [Manual V1](../../../hrm/src/Controller/AttendancesController.php#L405)

Bảng ghi của runner là Attendances, AttendanceItems và snapshot theo cờ. Actor audit lấy từ User web hoặc đối số operator CLI, được lưu chuỗi. V2 preview dùng dữ liệu engine thực trong bộ nhớ và không sinh record, timestamp hoặc lock ghi. Gate ghi mặc định tắt. Xem [tính lại](attendance-recalculation.md) và [concurrency](attendance-concurrency.md) trước khi sử dụng kết quả đã lưu.
