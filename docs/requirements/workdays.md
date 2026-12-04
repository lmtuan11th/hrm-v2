# Workdays — bảng trung gian ngày công

Workdays là kết quả trung gian giữa AttendanceLogs và Attendance Calculation. V1 gọi phân tích trong trang Attendances hoặc command `analyse_workdays`. Phase 14 chuyển sang [màn hình Phân tích ngày công](workday-analysis.md), giữ summary preview và writer thay Machine theo tháng/nhân viên. [Điểm vào V1](../../../hrm/src/Controller/AttendancesController.php#L344) · [CLI V1](../../../hrm/src/Command/AnalyseWorkdaysCommand.php)

Bảng `workdays` dùng PK ID INT UNSIGNED auto increment. DATETIME giữ đến giây và giờ/phút DECIMAL(10,2) nullable. Khóa tra cứu theo employee/work_date, work_date/status/is_deleted và shift. Giữ giá trị ID lịch sử và audit chuỗi. Dữ liệu Machine mới có cờ active 0, còn bản ghi cũ active có thể là NULL. [DDL](../../data/reference/hrm.sql#L3539) · [Mapping](../migration/workday-analysis-field-mapping.md)

Ghi trong transaction từng Employee. Dòng lỗi rollback người tương ứng; Manual đang active được giữ. Quyền `attendances.calculate` và gate ghi mặc định false. Preview chỉ đọc; ngày có Manual đã lưu không sinh Machine mới. Writer Manual chưa được xác minh trong V1. [Nghiệp vụ](../business/workday-analysis.md) · [Nghiệm thu](../migration/phase-14-workday-analysis-review.md)
