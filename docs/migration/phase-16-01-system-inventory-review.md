# Phase 16.1 — Full Module Inventory Review & System Readiness

**READY_FOR_PHASE_16_2** cho backend regression ngoại tuyến khi được chỉ định. Ghi runtime **BLOCKED**, nghiệm thu MySQL/SQL Server **BLOCKED** do thiếu đích được duyệt và upstream, Payroll **NEEDS_BUSINESS_CONFIRMATION**. Các checkpoint 16.2–16.9 giữ NOT_TESTED trong phiên này.

## A. System inventory

Baseline ngày 2026-12-05. V2 b8b8d43, V1 a762abf, Starter v1.0.0 92db10f. Git status/diff/unchecked files rỗng ở V2 lúc bắt đầu. HRM V1 và Starter được dùng làm nguồn đọc. Schema reference là data/reference/hrm.sql. Probe nạp config không mở database, thấy default MySQL hrm non-loopback cổng 3306, timezone UTC. Alias test MySQL loopback có tên khác hrm_v2_test. Đích MySQL test chưa được xác nhận.

| Chỉ số | V1 | V2 | Phạm vi |
| --- | --- | --- | --- |
| Module có Controller | 44 | 49 | Loại App/Error/Pages, Options nội bộ và DemoCategories mẫu. Có Dashboard, quản trị, workflow và phụ lục con. |
| Controller class | 48 | 51 | File *Controller.php, có scaffold. |
| Action public | 340 | 343 | Cặp Controller–action gồm HTML, có trait V1, bỏ lifecycle và AppController. |
| API actions | 276 | 285 | V1 ứng viên JSON theo action và helper. V2 gồm 265 action opt-in và 20 JSON Core ngoài config/api.php. Tách alias, tải tệp và route chỉ HTML. |
| Template cấp màn hình | 114 | 54 | Có form độc lập, profile tái sử dụng và Pages/home stub, bỏ layout/error. Không tính modal/element thành màn hình. |
| Menu controller/action | 47 | 49 | Mục khai báo, gồm menu có điều kiện và mục dùng lại route. |
| Table ORM | 77 | 60 | File *Table.php. |
| Bảng hrm.sql khớp ORM | 77 | 59 | Tên vật lý. Bảng dùng query trực tiếp được phân loại riêng. |
| Service files | 27 | 20 | App-owned PHP. |
| Command files | 3 | 3 | Ba cặp class tương ứng. |

Nguồn [Controller/feature inventory](module-inventory.md), [screen inventory](screen-inventory.md), [schema](database-table-inventory.md), [menu/quyền](permission-mapping.md). V2 54 template cấp màn hình gồm Pages/home stub và DemoCategories; modal/form fragments và route dùng lại template ở bảng riêng.

## B. Feature parity

| Implementation | Kết quả chính và khoảng trống |
| --- | --- |
| IMPLEMENTED | Core, catalog và profile CRUD, hợp đồng/phụ lục, attendance configuration, leave/OT, trực, Workdays, Attendance và CLI đã có trong source. Xem trạng thái từng action. |
| PARTIALLY_IMPLEMENTED | DutyDailyAdjustments chỉ đọc; một số trạng thái catalog trait V1 chưa có contract V2. Profile không có writer ảnh và luồng lịch sử đã duyệt. Attendance default safety bị trôi tại baseline. |
| LOOKUP_ONLY | WorkHistories, SalaryRanks/SalaryRankDetails, tham chiếu khu vực/địa chỉ, quốc tịch, ngân hàng và các nguồn ngày lễ/thai kỳ/công tác theo consumer. Không có màn quản lý riêng đã xác nhận. |
| REPLACED_BY_COMMON | Options phân quyền theo consumer, OrgStructureTree, modal danh mục và request/response Common. |
| NOT_APPLICABLE | Dashboard CRUD legacy thay bằng landing. DemoCategories giữ làm mẫu Starter. Không coi HTML stub là active journey. |
| NOT_IMPLEMENTED hoặc chưa có nguồn | Chưa xác định importer/scheduler trong repo; cần source owner để xác minh. Luồng nguồn thiết bị nằm ngoài writer V2 đã kiểm kê. |
| DEFERRED | Payroll engine/export, workflow bổ sung cần đặc tả riêng. |
| NEEDS_BUSINESS_CONFIRMATION | WorkHistories writer, ưu tiên cùng effective_date, công thức RedExpress/C#, policy Manual/closed-period và ID replace, slot OT âm, scope dữ liệu và tiền tệ. |

Ma trận 379 dòng action mapping và 22 dòng nhóm nghiệp vụ, liên kết code và bước kiểm tiếp. [Feature parity](system-feature-parity-matrix.md) · [Dependencies](module-dependencies.md) · [Screen mapping](screen-mapping.md)

## C. Verification

| Verification | Bằng chứng và giới hạn |
| --- | --- |
| VERIFIED lịch sử | Phase 15.11: 227 PHPUnit / 2.810 assertions, Workday actual PHP 25/25, Attendance actual PHP 25/25 sau chuẩn ISO và resolver 23/23 trên synthetic. F01 hai test fail rồi pass. |
| PARTIALLY_VERIFIED | Controller/integration trên SQLite, config, source parity, validation và rollback fixture. 40 checks Chrome Phase 15 dùng HTML/API mock. |
| FAILED | P16-01. Commit b8b8d43 đổi fallback attendanceWriteEnabled từ false sang true. Profile config hiện tại thiếu key, giá trị hiệu lực true. Policy fail-closed của audit không còn đúng. |
| NOT_TESTED | PHPUnit hiện tại, browser role thật/UI toàn hệ thống, live DB compatibility và role grants, tải/concurrency MySQL, scheduler, dữ liệu đã ẩn danh. |
| BLOCKED | Ingress SQL Server, kiểm ghi/multiwriter MySQL, closed period và manual acceptance trước khi mở runtime. |

[Coverage matrix](../testing/system-test-coverage-matrix.md) · [Audit Phase 15.11](phase-15-11-deep-algorithm-review.md)

## D. System risks

- Tổng hợp 20 mục, 6 P1, 11 P2, 3 P3. Không quan sát P0 trong phạm vi rà tĩnh. P16-18/F01 có evidence xử lý ngoại tuyến.
- P16-01 phát hiện ở commit sau audit. POST calculate với preview=false, CLI chạy không preview và Manual CRUD đều phụ thuộc attendanceWriteEnabled. P16-01 mở khả năng ghi khi đủ quyền và input. attendanceReplaceEnabled vẫn false khi thiếu key; nó bảo vệ nhánh thay thế khi tính lại. workdayWriteEnabled, dutyAnalysisEnabled và dutyCreditEnabled cũng giữ fallback false. Phase 16.1 chỉ kiểm config, không chạy các action ghi. [Gate source](../../src/Service/AttendanceCalculationService.php#L66) · [Controller](../../src/Controller/AttendancesController.php) · [CLI](../../src/Command/CalculateAttendancesCommand.php)
- P16-02–P16-05: nguồn SQL Server/scheduler, provenance/replace, input consistency và transaction/one writer, môi trường MySQL cô lập. P16-06: role runtime, PII và scope.
- P16-07–P16-20: OT legacy âm có fixture, TIME/DECIMAL, tie hiệu lực và biểu thức, performance, công tác lịch sử, currency mapping, scope tài liệu, trạng thái workflow, quyền/tham chiếu và UI/Common, API, Payroll và Core. [Backlog](technical-backlog.md)

## E. Regression planning

| Checkpoint | Phạm vi | Trạng thái thực thi |
| --- | --- | --- |
| 16.2 | Backend regression | NOT_TESTED |
| 16.3 | UI/UX + browser | NOT_TESTED |
| 16.4 | DB compatibility & integrity | NOT_TESTED |
| 16.5 | Permission & security | NOT_TESTED |
| 16.6 | Attendance acceptance | NOT_TESTED |
| 16.7 | Performance & concurrency | NOT_TESTED |
| 16.8 | UAT | NOT_TESTED |
| 16.9 | Release Candidate | NOT_TESTED |

[Master plan A–J với 30 ca](../testing/master-regression-test-plan.md) · [Release gates](../testing/system-acceptance-criteria.md) · [Browser checklist](../testing/ui-regression-checklist.md)

## F. Bàn giao

### Tài liệu mới

- [docs/requirements/phase-16.md](../../docs/requirements/phase-16.md)
- [docs/migration/phase-16-checkpoints.md](../../docs/migration/phase-16-checkpoints.md)
- [docs/migration/phase-16-01-system-inventory-review.md](../../docs/migration/phase-16-01-system-inventory-review.md)
- [docs/migration/system-feature-parity-matrix.md](../../docs/migration/system-feature-parity-matrix.md)
- [docs/testing/master-regression-test-plan.md](../../docs/testing/master-regression-test-plan.md)
- [docs/testing/system-test-coverage-matrix.md](../../docs/testing/system-test-coverage-matrix.md)
- [docs/testing/ui-regression-checklist.md](../../docs/testing/ui-regression-checklist.md)
- [docs/testing/system-acceptance-criteria.md](../../docs/testing/system-acceptance-criteria.md)
- [docs/migration/phase-16-02-readiness-review.md](../../docs/migration/phase-16-02-readiness-review.md)

### Tài liệu cập nhật

- [docs/migration/module-inventory.md](../../docs/migration/module-inventory.md)
- [docs/migration/module-dependencies.md](../../docs/migration/module-dependencies.md)
- [docs/migration/screen-inventory.md](../../docs/migration/screen-inventory.md)
- [docs/migration/screen-mapping.md](../../docs/migration/screen-mapping.md)
- [docs/migration/permission-mapping.md](../../docs/migration/permission-mapping.md)
- [docs/migration/technical-backlog.md](../../docs/migration/technical-backlog.md)
- [docs/migration/migration-progress.md](../../docs/migration/migration-progress.md)
- [docs/business/payroll-source-data.md](../../docs/business/payroll-source-data.md)
- [docs/migration/database-table-inventory.md](../../docs/migration/database-table-inventory.md)
- [docs/migration/phase-16-readiness-review.md](../../docs/migration/phase-16-readiness-review.md)

### Điều kiện còn mở

- Owner nghiệp vụ xác nhận default gate fail-closed, chính sách bảo toàn Manual và kỳ đã chốt, tham chiếu Attendance ID sau replace, slot OT âm, tie lịch sử, điều khoản hợp đồng, tiền tệ và nguồn Payroll.
- Đội vận hành xác nhận datasource test MySQL/SQL Server tách biệt, task/ingress đã bỏ bí mật, role/scopes đã duyệt, writer ownership và backup/rollback. Cần metadata và approval trước khi áp dụng SQL patch nếu thiếu quyền/schema.
- Giao diện nghiệm thu tại 16.3 theo role, route và viewport trong checklist. Bắt đầu 16.2 bằng suite offline với default datasource runtime tách khỏi bootstrap và test F-04/H-01 trong [readiness 16.2](phase-16-02-readiness-review.md).
- Phase 16.1 chỉ thay đổi Markdown. Không chạy backend regression, browser, Scheduler, SQL Server sync, role grant, sửa schema hoặc ghi hrm. Không mở checkpoint tiếp theo. [Payroll readiness](../business/payroll-source-data.md)
