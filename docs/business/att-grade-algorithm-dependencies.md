# Phụ thuộc thuật toán của AttGrades và AttGradeTypes

## Phân công theo thời điểm

| Field AttGrades | Consumer và method | Đơn vị/NULL | Điều kiện và ảnh hưởng |
| --- | --- | --- | --- |
| `employee_id` | WorkdayAnalysisService::analyse/mine; AttendanceLegacyGrade::available; DutyCatalogService::checkPolicyScope | ID Employee. NULL không match Employee. | Workday nạp theo nhân viên và ngày hiệu lực. Attendance chọn cấu hình của mỗi nhân viên. Duty tra loại hiện hành theo thời điểm chính sách. |
| `att_grade_type_id` | WorkdayAnalysisService::gradeOnDay; AttendanceLegacyGrade::available; DutyCatalogService::checkPolicyScope | ID type. NULL hoặc thiếu type loại ứng viên tương ứng. | Chọn loại có dữ liệu hợp lệ; thiếu toàn bộ grade và thiếu type ở một ngày là hai trường hợp khác nhau. |
| `date_effective` | WorkdayAnalysisService::gradeOnDay; AttendanceLegacyGrade::available; DutyCatalogService::checkPolicyScope | DATETIME tới giây. NULL không thỏa lựa chọn có hiệu lực. | Workday chọn đến 00:00, Attendance xét cuối kỳ riêng của type, Duty đọc theo mốc ngày quyết định. UI chặn trùng chính xác cùng Employee và DATETIME. |
| `id`, `code`, `description`, audit | ORM, tra cứu và ghi nhận bản ghi | ID, text, audit | Chưa thấy dùng làm phép tính hoặc khóa phụ khi hai lần hiệu lực bằng nhau. |
| `is_deleted` | WorkdayAnalysisService::load; AttendanceCalculationService::load/active | 0/NULL active, cờ 1 bị loại | Bảo toàn tham chiếu lịch sử khi chỉ đổi trường khác, ngăn chọn mới target đã xóa. |

[Workday và grade](../../../hrm/src/Service/WorkdayAnalysisService.php#L324) · [AttendanceLegacyGrade](../../../hrm/src/Service/AttendanceLegacyGrade.php#L14) · [Duty scope](../../../hrm/src/Service/DutyCatalogService.php#L299) · [Phase 9 dependencies](../migration/attendance-dependencies.md)

## Thông số trên loại và ca

| Nhóm | Field | Consumer thật và mặc định đã thấy |
| --- | --- | --- |
| Kỳ công / phép / OT | `w_from/w_end`, `l_from/l_end`, `ot_from/ot_end` | AttendanceLegacyPeriod::build dựng kỳ công, thiếu dùng tháng lịch, kỳ phép/OT thiếu một mốc dùng kỳ công. Các giá trị nhập là ngày trong tháng. |
| Tạm tính khi thiếu log | `w_deposit/w_end` | AttendanceLegacyWorkday::analyseScheduledDay xét cửa tạm tính khi thiếu IN/OUT và đủ các mốc; giá trị rỗng làm nhánh không chạy. |
| Tracking/method | `tracking_method_type`, `method_count_type` | Workday xử lý `InOut/NoInOut`; AttendanceCalculationService dựng tạm Workdays chỉ khi thiếu toàn bộ và `NoInOut`. Engine và DutyCreditEngine đọc `Addition/Subtraction`. Mã rỗng/sai cần kiểm theo nhánh V1, giữ NULL đã lưu. |
| Công chuẩn/trễ/sớm/đêm | `std_work_day`, `late_min_formular`, `early_min_formular`, `night_shift_formular` | Engine/Duty đọc biểu thức công, Workday đọc làm tròn phút trễ/sớm, Engine đọc công thức ca đêm. Các biểu thức vắng đi theo nhánh thiếu công thức. UI lưu chuỗi, chạy công thức thuộc giai đoạn xử lý công. |
| Ngoại lệ phép | `miss_in_out_leave_id`, `pregnant_leave_id`, `business_leave_id`, `holiday_leave_id` | Engine/Workday kiểm loại tương ứng và điều kiện Approved, Full leave, holiday hoặc thai sản. NULL nghĩa không có ID mặc định cho nhánh đó. |
| Các setting chưa thấy thực thi trực tiếp | `w_closed`, `min_work_day`, `annual_*`, `is_overtime`, bảy `shift_*_id` | Source lưu config và reference. Roster giải ca từ lịch cá nhân/đơn vị. Không suy công thức từ các cột này. |
| Giờ ca và phút phát sinh | Shifts `work_hours/paid_hours/before_hours/after_hours`, các mốc giờ và cờ ca | Số giờ là DECIMAL; resolver dùng giờ và DAY anchor, cửa log đổi giờ sang giây, trễ/sớm ghi phút. Chi tiết ở tài liệu giờ ca. |

[Kỳ công](../../../hrm/src/Service/AttendanceLegacyPeriod.php#L13) · [Nhánh Workday](../../../hrm/src/Service/AttendanceLegacyWorkday.php#L97) · [AttendanceEngine](../../../hrm/src/Service/AttendanceLegacyEngine.php#L36) · [DutyCreditEngine](../../../hrm/src/Service/DutyCreditEngine.php#L38) · [Giờ ca](shift-time-handling.md) · [Mapping đầy đủ](../migration/attendance-configuration-field-mapping.md)
