# AttendanceLogs — dữ liệu máy chấm công

**Reader VERIFIED trên SQLite cô lập. Ingress BLOCKED.** V1 có Table/Entity và consumer Workday; chưa thấy màn hình/Controller, permission, export hoặc CRUD raw log. V2 thêm Table và Entity nội bộ để đọc bằng ORM; giữ giao diện Workday riêng. [Tích hợp nguồn log](../business/attendance-data-integration.md)

| Dữ liệu lưu | Kiểu |
| --- | --- |
| `id` | INT UNSIGNED AUTO_INCREMENT và PK duy nhất |
| `code`, `machine_no`, `log_type`, `status_type` | VARCHAR(32) NULL |
| `employee_id`, `miss_scan_reason_id` | INT UNSIGNED NULL |
| `card_code`, `location` | VARCHAR(50) NULL |
| `time_log` | DATETIME NULL đến giây |
| `description` | VARCHAR(100) NULL |
| `created_by`, `modified_by` | VARCHAR(32) NULL |
| `created`, `modified`, `is_deleted` | DATETIME NULL và TINYINT(1) NULL default 0 |

Các index thường theo employee/time, card/time, máy/time, lý do và cờ xóa. FK ORM Employees theo employee_id; DDL chưa có constraint FK hoặc khóa nguồn. Màn hình và sync đang theo dõi riêng. [DDL](../../data/reference/hrm.sql#L283)

`findForAnalysis` chọn `employee_id,time_log,log_type` cho tập Employee đã xác định và nửa khoảng `start ≤ time_log < stop`. Cờ xóa 0/NULL hợp lệ. Bảo toàn số dòng cùng timestamp. Không lấy raw log chưa map employee theo điều kiện này. Quyền nằm ở tác vụ Workdays; không có truy cập log ngoài engine. [Reader V2](../../src/Model/Table/AttendanceLogsTable.php) · [Cửa giờ và chuẩn hóa](../business/workday-analysis-time-handling.md) · [Đối soát](../testing/workday-analysis-parity-report.md)
