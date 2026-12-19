# Quản lý tăng ca

V2 đã mở [danh mục loại tăng ca](../requirements/overtime-types.md). Xem [luồng tính, đối soát giờ và truy vấn MySQL](../architecture/overtime-calculation-guide.md). Khi nhiều dòng Workday có cùng mốc thời gian, mỗi đơn chỉ phân bổ một lần cho dòng khớp đầu tiên theo thứ tự ngày và ID. Kết quả lịch sử giữ nguyên.

- `OvertimesController::getOvertimes()` lọc theo ngày trên `work_date`, theo employee/shift và khớp loại ở bất kỳ một trong bốn cột. Ca do người nhập chọn và cho phép bỏ trống. Đồng hồ và cả ngày của `work_date` được giữ tới giây. [Controller V1](../../../hrm/src/Controller/OvertimesController.php)
- `saveOvertime()` giữ bốn cặp `register_hoursN` và `overtime_type_idN`. Hour/type phải cùng có hoặc cùng trống, số 0 là giờ đã nhập. Số giờ đăng ký và duyệt là DECIMAL(10,2), dùng chuỗi thập phân không âm qua form. Hai mốc vào/ra là DATETIME, có thể cùng trống hoặc bằng nhau. Tăng ca qua ngày nhập ngày kết thúc lớn hơn. 00:00 là thời điểm hợp lệ. [Validation V1](../../../hrm/webroot/js/modules/overtimes.js) · [Mapping loại và ca](../migration/leave-overtime-field-mapping.md)
- `OvertimeTypeID1…4` là bốn ID cùng danh mục `overtime_types`. `ShiftID` trỏ `shifts`. V2 giữ ca, loại lưu trữ và dữ liệu lịch sử nếu PUT bỏ qua. Tên được lấy từ bản ghi đích. Dropdown form chỉ mở lựa chọn đang dùng, bộ lọc nhận cả bản ghi lưu trữ như V1. [Options V2](../../src/Controller/OvertimesController.php)
- Trạng thái và giờ duyệt là dữ liệu của form CRUD V1. Hai người duyệt là Employees, khác với audit actor dạng chuỗi. Attendance lấy Approved, khớp timestamp Workday, giới hạn giờ theo số duyệt và phân bổ lần lượt theo ID từng nhóm. Công thức ngày làm/lễ/đêm dựa trên runner và dữ liệu ca. [Consumer](leave-overtime-attendance-dependencies.md)

Chi tiết kỳ khóa, dữ liệu trùng thời điểm và xử lý lại kỳ lịch sử cần xác nhận trước khi dùng trong tính công runtime. [Đặc tả](../requirements/overtimes.md)
