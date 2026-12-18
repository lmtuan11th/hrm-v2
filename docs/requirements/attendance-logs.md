# AttendanceLogs — dữ liệu máy chấm công

Ngày 18/12/2026 · Revision nền `1fc8a67`. Xem [quy tắc dữ liệu, API và hướng dẫn vận hành](../architecture/attendance-log-sync-guide.md).

## Phạm vi

Nhật ký là đầu vào phân tích ngày công. Người được cấp quyền được tra cứu, thêm và sửa nhật ký thủ công, xóa mềm theo quy tắc bảo vệ công, tải bổ sung sự kiện bằng POST. Không sửa sự kiện máy, không suy đoán vào/ra bằng mốc giờ, không ghi kết quả công. Không thêm scheduler, cột hoặc index trong đợt này.

## Schema và cách Workdays đọc nhật ký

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

Các index thường theo employee/time, card/time, máy/time, lý do và cờ xóa. FK ORM Employees theo employee_id; DDL chưa có constraint FK hoặc khóa nguồn. [DDL](../../data/reference/hrm.sql#L311)

`findForAnalysis` chọn `employee_id,time_log,log_type` cho tập Employee đã xác định và nửa khoảng `start ≤ time_log < stop`. Cờ xóa 0/NULL hợp lệ. Bảo toàn số dòng cùng timestamp. Không lấy raw log chưa map employee theo điều kiện này. Quyền phân tích thuộc Workdays. Truy cập nhật ký qua màn hình riêng cần quyền AttendanceLogs. [Reader V2](../../src/Model/Table/AttendanceLogsTable.php) · [Cửa giờ và chuẩn hóa](../business/workday-analysis-time-handling.md) · [Đối soát](../testing/workday-analysis-parity-report.md)

## Kiểm tra đã thực hiện

PHP 8.2.0 trên Windows. `php vendor/bin/phpunit --do-not-cache-result tests/TestCase/Controller/AttendanceLogsTest.php` dùng hai SQLite trong bộ nhớ, schema đích lấy từ reference. 10 test, 130 assertions. Toàn bộ suite có 322 test, 4.137 assertions.

| Trường hợp | Kết quả mong đợi đã xác nhận |
| --- | --- |
| Trang, menu, lookup và API | Quyền xem và tải độc lập, 403 khi thiếu quyền, GET không được đồng bộ, 422 cho thời gian, ID và phạm vi sai |
| Thủ công | Lấy mã thẻ từ nhân viên, bỏ qua thuộc tính nguồn người dùng gửi, sửa một phần, xóa mềm, chặn thay đổi khi đã tính công |
| Tra cứu | Lọc ngày, nhân viên, đơn vị, thẻ và nguồn, sắp xếp trên server, 100 dòng mỗi trang |
| Mapping | Phân biệt 0001 với 1, ngày nghỉ việc, địa điểm theo lịch sử, mã chung chưa xác định, máy lạ và loại lạ |
| Biên thời gian | Nhận đúng 00 giờ, phần giây cuối ngày, phân biệt thiết bị và phần giây, loại mốc 00 giờ ngày kế tiếp |
| Chạy lại | Bỏ qua khóa trùng, giữ log cũ và thủ công, không phục hồi log đã xóa, ưu tiên ID nguồn khi cấu hình |
| Lỗi đọc | Mô phỏng mất bảng nguồn, giữ dữ liệu đích, phản hồi không chứa SQL |
| Lỗi ghi | Lỗi dòng 502 giữ 500 dòng đã commit, rollback 2 dòng, chạy lại bổ sung 2. Có 6 truy vấn tra cứu nhân viên, lịch sử và sự kiện đích cho 2 lô |
| Hai tác vụ | Xen kẽ lần gọi service sau khi HTTP đã đọc cùng dữ liệu, trước khi ghi. Chỉ lần thứ nhất thêm dữ liệu |
| Ca đêm | Nhập log không tạo công. Chạy riêng WorkdayAnalysisService nhận đúng cặp 22 giờ và 6 giờ sáng hôm sau |

Chrome headless với tài khoản và dữ liệu giả lập đã kiểm tra mở danh sách, sửa log, reset về tháng hiện tại, tải một sự kiện, hiển thị thống kê và làm mới danh sách. Không có lỗi JS hoặc HTTP trong luồng này. Smoke `workday-v1-parity.php v2`, `attendance-v1-parity.php v2` và `attendance-timesheet.php 100` chạy thành công trên fixture. Không dùng kết quả này để suy ra tải tối đa của máy thật.

## Điều kiện nghiệm thu còn mở

- Trên SQL Server test đã được phép, xác minh TLS, schema, CHECKTYPE, đồng hồ từng máy, độ chính xác, ID và khả năng đọc theo index. Ngắt kết nối giữa hai lô và thử tải lại.
- Trên MySQL test riêng, đối chiếu khóa và writer cũ, chạy hai tiến trình cùng lúc, kiểm tra GET_LOCK, timeout, rollback và EXPLAIN trên dữ liệu đại diện. Xác nhận mã máy cũ có phải serial hay không trước khi tải chồng lịch sử.
- Duyệt phân quyền thực tế, quy tắc bảo vệ kỳ và hiệu lực thẻ với HR. Xác minh backup và phạm vi môi trường trước khi chạy seed. Giữ nguyên dữ liệu cũ khi đối soát.
