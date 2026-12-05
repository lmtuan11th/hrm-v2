# Phase 16.2 — Findings và bằng chứng

## Lỗi đã sửa

| ID | Loại / mức | Root cause và tác động | Bằng chứng trước sửa | Sửa và xác minh | Phần còn mở |
| --- | --- | --- | --- | --- | --- |
| P16-01 | DATA_INTEGRITY_RISK · P1 | Commit b8b8d43 đổi giá trị mặc định trong AttendanceCalculationService::writesEnabled thành true. Thiếu key cho phép lưu bảng công mới, sửa/xóa Manual và chạy CLI nếu đủ điều kiện. | 5/5 ca mới FAIL trên SQLite. HTTP calculate, manual add/edit/delete trả 200 thay cho 403. CLI trả 0 thay cho 1. Test cũ luôn đặt false trong setup. | Khôi phục fallback false. 5/5 ca PASS, preview vẫn chạy. Kiểm header/items/snapshot không thêm hoặc đổi khi thiếu cờ. Explicit true và false tiếp tục qua suite hiện có. | Xác minh flag hiệu lực sau triển khai theo môi trường được duyệt. P16-02–06 và bảo vệ kỳ công vẫn mở. |
| P16-21 | BACKEND_BUG · P2 | Roles::getRoles và Permissions::getRoles dùng empty() nên bỏ lọc code/name/keyword bằng chuỗi "0". Bảng quyền hiển thị thêm các role ngoài bộ lọc. | 3/3 dataset FAIL. Role match là id 1, thực tế có id 1 và 2. Ca quyền HTTP direct đã PASS trước sửa. | Dùng AppController::getStringQueryFilters và so với chuỗi rỗng. 3/3 dataset PASS. Đầu vào mảng trả 400. Status 0, quyền allow/deny và contract JSON hợp lệ vẫn pass. | Browser đối chiếu bộ lọc trên màn Roles và Permissions ở 16.3. |
| P16-22 | TEST_COVERAGE_GAP · P3 | Mười hai ca biên dịch SQL/rule cần pdo_mysql khi khởi tạo Cake Mysql. Profile SQLite-only tắt driver nên constructor dừng trước assertion. | 12 MissingExtensionException đã ghi trong baseline. | Đọc call sites, nạp driver chỉ biên dịch và chạy lại. Không đổi expected, source hoặc schema do lỗi môi trường. | Giữ phân biệt query compilation và tích hợp MySQL. |

Nguồn [guard](../../src/Service/AttendanceCalculationService.php#L66) · [Attendance tests](../../tests/TestCase/Controller/AttendancesTest.php) · [Roles](../../src/Controller/RolesController.php#L42) · [Permissions](../../src/Controller/PermissionsController.php#L33) · [Role tests](../../tests/TestCase/Controller/AdministrativeRolesTest.php) · [Baseline](backend-regression-baseline.md)

## Findings giữ mở

- **P0**. Không quan sát ở phạm vi test offline. Kết quả không bao hàm production.
- **P1**. P16-02 ingress/cursor/scheduler thiếu source đã xác minh. P16-03 Manual, closed period và tham chiếu Attendance ID sau replace cần quyết định. P16-04 one writer, nguồn đầu vào thay đổi và khóa InnoDB chưa kiểm. P16-05 MySQL/MariaDB test target chưa xác nhận. P16-06 ACL theo record, vai trò runtime, bank/tài liệu và PII cần role matrix, môi trường và mẫu dữ liệu đã duyệt.
- **P2**. P16-07 slot OT Approved âm tiếp tục được tái hiện như V1. P16-08–15 gồm scale MySQL, tie/RedExpress/ca biên tháng, tải writer, WorkHistories writer, địa chỉ hai cấp, currency GUID/điều khoản kỳ, storage và workflow xác nhận nghiệp vụ. F01/P16-18 vẫn PASS ở SQLite.
- **P3**. P16-16 UI và P16-17 API Core ngoài manifest chờ kiểm sâu ở 16.3/16.5. P16-20 kiểm cookie/cache/log và dữ liệu mô phỏng đi qua HTTP, chưa xác minh profile thật.
- **NEEDS_APPROVAL** cho datasource riêng, run metadata/schema/grants, source SQL Server và Scheduler, storage/role test và mở ghi theo môi trường. **NEEDS_BUSINESS_CONFIRMATION** cho WorkHistories writer, lịch sử trùng hiệu lực, khóa kỳ/Manual, reference ID, C#/RedExpress, OT âm, current/as-of scope và Payroll.

Chi tiết từng issue và mốc xử lý ở [Technical backlog](../migration/technical-backlog.md).
