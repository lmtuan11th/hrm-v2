# Báo cáo Phase 15 — Attendance Calculation

Ngày 04/12/2026. **READY_FOR_MANUAL_ACCEPTANCE** cho Attendance V2. **Chưa READY_FOR_PHASE_16.** Mốc source V2 `74b2940`, PHP V1 `a762abf`. Probe offline xác nhận datasource default là MySQL `hrm`, non-loopback, port 3306, timezone hiệu lực UTC. Alias test MySQL không khớp tên `hrm_v2_test`. Các ca ghi chỉ dùng SQLite in-memory. [Checkpoints](phase-15-checkpoints.md)

## Phiên bị gián đoạn và phiên resume

- Trước Usage Limit đã lập call graph, mapping và ma trận methods (15.1), port engine/runner và nguồn dữ liệu (15.2–15.5), bảo vệ persistence và port CLI (15.6–15.7). UI, tests tích hợp và bộ đối soát đã có source. PHP V1/V2 đã chạy 25 golden cases với fixture ISO và thử DATE/TIME locale. 
- Phiên resume tiếp tục 15.8–15.10. Sửa thứ tự join khi lọc đơn vị lịch sử, hoàn tất các nhánh Manual và snapshot, giữ cột ghi chú như V1. Chạy lại PHPUnit, Chrome, xác nhận kết quả đối soát và hoàn thành benchmark/tài liệu. Kết quả MySQL, vận hành và khả năng mở ghi giữ trạng thái riêng.

## Kiến trúc và kết quả tính

AttendanceCalculationService đọc Workdays đã lưu và các dữ liệu theo kỳ. Phase 14 cung cấp Roster, Workday, Period và Formula; chỉ khi kỳ không có Workday và phương thức NoInOut, service dùng helper dựng tạm cùng quy tắc. Engine/Grade/DutyCredit thuần PHP V1 giữ nguyên. Grade chọn theo kỳ; WorkHistory mới nhất đến cutoff cuối kỳ. Làm thêm theo Approved và DATETIME khớp, không tính từ raw logs. Ca qua đêm, trễ/sớm, nghỉ và lễ giữ điều kiện và thứ tự PHP V1. Scope tổ chức trên form chọn người theo đơn vị hiện tại, còn danh sách lấy đơn vị lịch sử từ work_history_id. [Call graph](attendance-calculation-call-graph.md) · [Quy tắc](../business/attendance-calculation-rules.md) · [Mapping](attendance-result-field-mapping.md)

## Persistence và Manual

Khóa nghiệp vụ là người/tháng. Khi được cấu hình cho phép, mỗi người có transaction trên cùng connection, khóa hàng Employee, đọc lại Workdays để phát hiện thay trong lúc tính, ghi header/items và snapshot ra trực khi bật cờ. Lỗi rollback người đó và trả skipped, giữ các người đã commit. Chạy lại đủ điều kiện thay ID header như V1 và lưu lịch sử bằng xóa mềm. 
   
Hai gate `attendanceWriteEnabled` và `attendanceReplaceEnabled` mặc định false. Bảng công có nhiều header active, thiếu chi tiết, có mã/ghi chú/số dư, audit khác hoặc có snapshot chưa thể xử lý sẽ bị chặn theo điều kiện tương ứng. Giữ nguyên snapshot của người hoặc kỳ khác. Chưa có trường chứng minh mọi chỉnh số công thủ công; đặc biệt sửa cùng actor trong cùng giây có thể không phân biệt được từ audit. Việc chọn các kỳ được phép thay thế cần quyết định nghiệp vụ trước khi bật. [Manual và tính lại](../business/attendance-recalculation.md) · [Concurrency](../testing/attendance-calculation-concurrency-report.md)

## Kiểm thử

| Hạng mục | Kết quả |
| --- | --- |
| PHPUnit | **222 tests, 2.790 assertions**, trong đó 8 tests và 100 assertions cho Attendances, gồm API/permission/CRUD, runner, rollback, idempotency, stale và CLI. |
| Đối soát PHP V1/V2 | **25/25 ca khớp khi DATE/TIME ISO**, gồm 18 header, 26 item, 2 snapshot sau lưu. Với format locale, V1 lệch 2 ca Duty do cast DATE/TIME. V2 chuẩn hóa ở adapter. |
| Workdays | Hồi quy 25 ca Phase 14 và 23 ca resolver. Ba hồ sơ synthetic Phase 15 chạy thật cả Workday → Attendance. Raw log muộn có hiệu lực sau khi tạo lại Workday. |
| Chrome | **40 kiểm tra** trên hai viewport (1348 và 504 CSS px), Cake render từ fixture và API mô phỏng. Phạm vi gồm grid/filter/tree/modal, pagination, escape, xác nhận, chặn click lặp, partial failure và refresh. |
| Benchmark SQLite | Sáu workloads. 500×31 preview **1,95 giây**, 201 câu SQL, 0 bản ghi viết. Ghi mới **11,79 giây**, 18.722 câu SQL, 500 header và 15.500 item, peak khoảng 48 MB. |
| Kiểm thêm | PHP lint, JavaScript parse, `git diff --check` và CLI help đạt. |

[Parity và tái hiện](../testing/attendance-calculation-parity-report.md) · [Benchmark và giới hạn phép đo](../testing/attendance-calculation-performance-report.md) · [CLI](../setup/attendance-calculation-command.md)

## Nghiệm thu thủ công

1. Mở **Chấm công → Bảng công nhân viên** tại `/attendances` với quyền `attendances.view`. Kiểm lọc tháng, mã, nhân viên, nhiều đơn vị theo lịch sử và số dòng/trang. Mở chi tiết từ cột Thao tác để kiểm ngày, giờ đến giây, ca và số công.
2. Với `attendances.calculate`, mở **Tính công**, chọn tháng và phạm vi cụ thể rồi bấm **Xem trước**. Kiểm tổng, lỗi thiếu Workdays/grade và người bị bỏ qua. Khi quyền ghi tắt, popup chỉ sử dụng preview. Kiểm quyền view riêng không mở được action calculate.
3. Chỉ trên môi trường test MySQL đã xác nhận và được phép ghi, kiểm lần đầu, sửa tay, nhiều lần tính lại và các ca lỗi. So Workdays, giữ kỳ khác và dữ liệu ngoài phạm vi. Kiểm cutoff theo grade, scale DECIMAL và riêng các snapshot ra trực.

Mã quyền V1 hiện đủ trong snapshot, SQL patch không cần. Runtime grant, MySQL driver/precision và multi-process concurrency chưa được nghiệm thu. Ingress SQL Server vẫn thiếu contract và Task Scheduler. **NEEDS_APPROVAL** cho môi trường test MySQL, backup, một writer và ghi/thay thế runtime. **NEEDS_BUSINESS_CONFIRMATION** cho các kỳ đã sửa/chốt, liên kết Payroll ngoài repo, dữ liệu lịch sử cùng mốc và cấu hình RedExpress ngoài parser PHP. Payroll và Phase 16 vẫn chờ. [Điều kiện Phase 16](phase-16-readiness-review.md) · [Backlog](technical-backlog.md)

## Tệp thay đổi

### Tạo mới (39)

- `docs/business/attendance-calculation-rules.md`
- `docs/business/attendance-concurrency.md`
- `docs/business/attendance-recalculation.md`
- `docs/business/attendance-result-persistence.md`
- `docs/business/attendance-rounding-rules.md`
- `docs/migration/attendance-calculation-call-graph.md`
- `docs/migration/attendance-calculation-method-parity.md`
- `docs/migration/attendance-result-field-mapping.md`
- `docs/migration/phase-15-attendance-calculation-review.md`
- `docs/migration/phase-15-checkpoints.md`
- `docs/migration/phase-16-readiness-review.md`
- `docs/requirements/attendance-calculation.md`
- `docs/setup/attendance-calculation-command.md`
- `docs/testing/attendance-calculation-concurrency-report.md`
- `docs/testing/attendance-calculation-parity-report.md`
- `docs/testing/attendance-calculation-performance-report.md`
- `docs/testing/attendance-calculation-test-cases.md`
- `src/Command/CalculateAttendancesCommand.php`
- `src/Controller/AttendancesController.php`
- `src/Model/Entity/Attendance.php`
- `src/Model/Entity/AttendanceItem.php`
- `src/Model/Table/AttendanceItemsTable.php`
- `src/Model/Table/AttendancesTable.php`
- `src/Policy/AttendancesTablePolicy.php`
- `src/Service/AttendanceCalculationService.php`
- `src/Service/AttendanceLegacyEngine.php`
- `src/Service/AttendanceLegacyGrade.php`
- `src/Service/DutyAdjustmentService.php`
- `src/Service/DutyCreditEngine.php`
- `templates/Attendances/index.php`
- `templates/element/Attendances/calculation.php`
- `templates/element/Attendances/detail.php`
- `templates/element/Attendances/filters.php`
- `templates/element/Attendances/form.php`
- `tests/Support/AttendanceFixture.php`
- `tests/TestCase/Controller/AttendancesTest.php`
- `tests/smoke/attendance-performance.php`
- `tests/smoke/attendance-v1-parity.php`
- `webroot/js/modules/attendances.js`

### Chỉnh sửa (20)

- `config/api.php`
- `config/menu.php`
- `config/routes.php`
- `docs/business/attendance-calculation.md`
- `docs/business/payroll-source-data.md`
- `docs/development/business-configuration.md`
- `docs/migration/attendance-database-mapping.md`
- `docs/migration/attendance-dependencies.md`
- `docs/migration/attendance-module-inventory.md`
- `docs/migration/migration-progress.md`
- `docs/migration/module-dependencies.md`
- `docs/migration/module-inventory.md`
- `docs/migration/permission-mapping.md`
- `docs/migration/phase-15-readiness-review.md`
- `docs/migration/screen-inventory.md`
- `docs/migration/screen-mapping.md`
- `docs/migration/technical-backlog.md`
- `docs/requirements/attendances.md`
- `docs/testing/attendance-regression-plan.md`
- `src/Controller/EmployeesController.php`
