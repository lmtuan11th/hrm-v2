# Báo cáo Phase 14 — Workday Analysis

Ngày 04/12/2026. **Workday READY_FOR_MANUAL_ACCEPTANCE. Đồng bộ SQL Server BLOCKED. Phase 15 chưa sẵn sàng.** Scope code trên HRM V2 từ baseline `5cf0283`, đối chiếu PHP V1 `a762abf` và schema snapshot. Cấu hình local hiệu lực báo MySQL, database `hrm`, port 3306, hostname không phải loopback và timezone UTC. Kiểm chỉ nạp cấu hình, không kết nối runtime. Các kiểm thử ghi chạy với SQLite :memory: riêng.

## A. Kiến trúc

V1 có `AttendancesController::analyseWorkdays` và `analyse_workdays` cùng gọi WorkdayAnalysisService. Workday đọc raw log và các cấu hình, phân tích theo người/ngày, có thể ghi trung gian Workdays. Bước AttendanceCalculationService đọc các dòng đã lưu, có nhánh fallback NoInOut và mới ghi Attendances/AttendanceItems, snapshot duty theo cờ. V2 có trang Workdays riêng, cùng service contract, tách phần loader, business analysis và transaction. Bốn helper roster, workday, formula, period giữ byte-for-byte theo V1. [Call graph](workday-analysis-call-graph.md) · [Method parity](workday-analysis-method-parity.md)

## B. Nguồn công và vận hành

`attendance_logs.id` là khóa MySQL cục bộ. Index employee/time, card/time và machine/time là index thường. Không khử raw log trùng timestamp máy khác nhau. V1 chưa thấy màn hình raw log, quyền ghi hoặc CLI đồng bộ trong repo. Runner giữ record active 0/NULL theo employee và cửa query. Cần mã hoặc script writer, metadata source SQL Server và export task đã bỏ bí mật để chốt key, thẻ/máy, late arrival, cursor, transaction/batch, duplicate, retry và concurrency. PHP có driver sqlsrv/pdo_sqlsrv, chưa mở kết nối SQL Server. Query Scheduler local trả CimException. Kế hoạch kiểm thử, cutover một writer và rollback đã ghi. [Schema/reader](../requirements/attendance-logs.md) · [Tích hợp](../business/attendance-data-integration.md) · [Scheduler](../setup/attendance-sync-scheduler.md)

## C. Resolve nghiệp vụ

Hồ sơ active gồm đã nghỉ việc nếu kỳ phân tích còn ngày hợp lệ. Ngày vào làm inclusive, ngày nghỉ việc exclusive. Lịch cá nhân Off → Switch → Daily ưu tiên trước OrgRoster. Thiếu lịch cá nhân mới lấy WorkHistory gần nhất tại 0h D và lịch tại đúng đơn vị lịch sử, không duyệt cha. Tuần ISO chẵn/lẻ khớp PHP V1. AttGrade chọn theo assignment/type hiệu lực, không fallback Employees. Picker tổ chức dùng hiện tại cho lựa chọn nhiệm vụ; scope của quyền tính công vẫn là global như V1. [Resolve](../business/workday-analysis-resolution-rules.md)

## D. Engine và kho trung gian

Tải log nửa khoảng từ đầu tháng đến đầu tháng sau + 1 ngày, giữ giây. Cửa ca hai biên inclusive. Một log theo midpoint/cờ Out, nhiều log lấy đầu/cuối sau sort; giữ mốc root trước WDeposit. Qua ngày lấy theo giờ thực của ca, break và night. Thứ tự phép Approved, holiday, thai kỳ/thai sản và công tác được giữ từ V1. Overtimes đăng ký thuộc giai đoạn tổng hợp, còn Workdays giữ giờ thô theo ca/log. Duty và nghỉ ra trực chỉ đóng góp summary khi bật cờ phân tích. [Field mapping](workday-analysis-field-mapping.md) · [Thời gian](../business/workday-analysis-time-handling.md) · [Xung đột](../business/workday-analysis-conflict-rules.md)

Preview mặc định chỉ đọc. Chạy ghi có gate mặc định false, khóa Employee và đọc lại Manual trong transaction, thay Machine active theo nhân viên và tháng. Lỗi ghi rollback một người; các người thành công giữ kết quả. Kết quả public giữ kiểu NULL/0, DATETIME đến giây và decimal. Hợp đồng lỗi tránh chi tiết SQL hoặc công thức nội bộ. Kịch bản khóa nhiều writer MySQL chưa được thử, cách ly bằng quyết định cutover một writer.

## E. Nghiệm thu giao diện

1. Dùng tài khoản có `attendances.calculate` trên môi trường đã xác nhận, mở **Chấm công → Phân tích ngày công** hoặc `/workdays`. Kiểm tài khoản chỉ có `attendances.view` không có menu và API trả 403. Không cấp quyền trực tiếp theo báo cáo này.
2. Chọn tháng đã có dữ liệu, thử tìm theo mã/tên nhân viên, tree nhiều nhánh, Check All, chọn nhánh cha và làm mới. Ngày bắt đầu/kết thúc lọc các dòng đã lưu trong tháng, validation chặn ngày đảo ngược.
3. Kiểm phân trang, cuộn ngang, các tên ca/nhân viên, nhãn trạng thái, 0 và ô trống. Dùng nút đầu grid để xem điểm vào/ra tới giây và các trường được phép xem.
4. Chọn nhân viên hoặc nhóm tối đa 100 nhân viên rồi bấm **Xem trước phân tích**. Kiểm tổng hợp và trạng thái bỏ qua từng người. Nút chạy ghi chỉ hiện khi cấu hình được duyệt; nghiệm thu ghi trên môi trường riêng, kiểm lại Manual, Machine, audit, rollback và chạy lặp.
5. Dùng desktop và màn hình hẹp để so kích thước filter, tree popup, dialog, loading/rỗng/lỗi. API gồm list, options, detail, analyse, lookup consumer. [Đặc tả URL/filters/quyền](../requirements/workday-analysis.md)

## F. Kết quả kiểm thử

| Kiểm thử | Kết quả |
| --- | --- |
| Toàn bộ PHPUnit ngoại tuyến | **214 tests, 2.690 assertions**, PASS. Có 7 test mới: 5 HTTP CakePHP trên fixture SQLite và 2 mức ORM/service/CLI. |
| Trình duyệt Chrome | **17 ca ở 1366 px và 17 ca ở 480 px**, PASS trên HTML Cake render từ fixture với API mô phỏng. Không lỗi JavaScript trong probe. Kiểm cây, reset ngày, trạng thái, escape, detail, pagination và click preview lặp. |
| Golden đối soát PHP V1/V2 | **25/25 khớp, 0 khác biệt** trên 27 log được chọn và 594 dòng Workday. 23 ca roster resolver V1 PASS. Không tính C# hoặc dữ liệu thực vào kết quả này. |
| CLI và cú pháp | `analyse_workdays --help` PASS; PHP lint và JS parse PASS. Bốn helper trùng hash V1. |
| Benchmark SQLite | 10×1, 100×7 và 500×31. Workload 500×31 có **163 câu SQL** gồm metadata lạnh, **2.410,18 ms**, **23.011.984 byte peak**, **104.019 byte JSON**, skipped 0. |
| Chưa chạy | MySQL test/lock concurrent; SQL Server/ingress, lịch Scheduler, HTTP end-to-end với datasource vận hành, dữ liệu ẩn danh thực và đối soát C#/RedExpress. |

[Đối soát chi tiết](../testing/workday-analysis-parity-report.md) · [Benchmark, SQL plan và giới hạn đo](../testing/workday-analysis-performance-report.md) · [Checkpoints](phase-14-checkpoints.md)

## G. Files, quyền và readiness

### Tệp mới

- Nghiệp vụ/API: `src/Service/WorkdayAnalysisService.php`, `src/Service/AttendanceLegacyRoster.php`, `src/Service/AttendanceLegacyWorkday.php`, `src/Service/AttendanceLegacyFormula.php`, `src/Service/AttendanceLegacyPeriod.php`, `src/Command/AnalyseWorkdaysCommand.php`, `src/Controller/WorkdaysController.php`, `src/Policy/WorkdaysTablePolicy.php`.
- ORM: `src/Model/Table/AttendanceLogsTable.php`, `src/Model/Table/WorkdaysTable.php`, `src/Model/Entity/AttendanceLog.php`, `src/Model/Entity/Workday.php`.
- UI: `templates/Workdays/index.php`, `templates/element/Workdays/filters.php`, `webroot/js/modules/workdays.js`.
- Tests: `tests/Support/WorkdayFixture.php`, `tests/TestCase/Controller/WorkdaysTest.php`, `tests/smoke/workday-v1-parity.php`, `tests/smoke/workday-performance.php`.
- Tài liệu: `docs/requirements/workday-analysis.md`, `docs/business/attendance-data-integration.md`, `docs/business/workday-analysis-resolution-rules.md`, `docs/business/workday-analysis-time-handling.md`, `docs/business/workday-analysis-conflict-rules.md`, `docs/migration/workday-analysis-call-graph.md`, `docs/migration/workday-analysis-field-mapping.md`, `docs/migration/workday-analysis-method-parity.md`, `docs/migration/phase-14-checkpoints.md`, `docs/migration/phase-14-workday-analysis-review.md`, `docs/migration/phase-15-readiness-review.md`, `docs/testing/workday-analysis-test-cases.md`, `docs/testing/workday-analysis-parity-report.md`, `docs/testing/workday-analysis-performance-report.md`, `docs/setup/attendance-sync-scheduler.md`.

### Tệp cập nhật

- `config/api.php`, `config/menu.php`, `config/routes.php`, `src/Controller/EmployeesController.php` để đăng ký menu, route, envelope lỗi, scope lookup.
- `docs/requirements/attendance-logs.md`, `docs/requirements/workdays.md`, `docs/business/workday-analysis.md`, `docs/development/business-configuration.md`, `docs/testing/attendance-regression-plan.md`.
- `docs/migration/module-inventory.md`, `docs/migration/module-dependencies.md`, `docs/migration/attendance-module-inventory.md`, `docs/migration/attendance-dependencies.md`, `docs/migration/attendance-database-mapping.md`, `docs/migration/screen-inventory.md`, `docs/migration/screen-mapping.md`, `docs/migration/permission-mapping.md`, `docs/migration/migration-progress.md`, `docs/migration/phase-14-readiness-review.md`, `docs/migration/technical-backlog.md`.

Không có mã quyền thiếu trong snapshot cho scope này và không cần SQL patch. Grant runtime chưa được kiểm. **NEEDS_APPROVAL** cho DB test MySQL an toàn, mapping ACL theo đơn vị nếu cần, quyền ghi và một writer tại cutover. **NEEDS_BUSINESS_CONFIRMATION** cho tie cùng timestamp, tuần C#, parser RedExpress, cấu hình runtime giờ và khoá kỳ/Manual. **BLOCKED** cho importer SQL Server và xác nhận metadata Task Scheduler. Dữ liệu riêng của Phase 15 được bàn giao mà chưa mở triển khai. [Permission](permission-mapping.md) · [Backlog](technical-backlog.md) · [Readiness 15](phase-15-readiness-review.md)
