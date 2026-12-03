# Phase 10 — Attendance Configuration

Ngày 03/12/2026 · **READY_FOR_MANUAL_ACCEPTANCE**. Baseline sạch ở `dfdcc81`. Phạm vi hoàn thành là code, tài liệu và kiểm ngoại tuyến. Quyền, metadata và ghi MySQL/MariaDB runtime còn chờ nghiệm thu.

## Bàn giao theo module

| Module, bảng và URL | Mẫu giao diện | Nghiệp vụ, schema và quyền |
| --- | --- | --- |
| **AttGradeTypes** · `att_grade_types` · `/att-grade-types` | Danh sách độc lập và một Modal cho thêm/sửa/xem, các nhóm thông tin, chu kỳ, phép năm, ca theo thứ và ngoại lệ. | Mã và tên bắt buộc. Mốc kỳ nhập 1–31 nếu có, giữ enum và công thức V1. Cờ 0/NULL còn hiệu lực, audit chuỗi. Chặn xóa nếu còn AttGrades hiệu lực. Bốn quyền có trong snapshot. **READY_FOR_MANUAL_ACCEPTANCE**. |
| **Shifts** · `shifts` · `/shifts` | Modal phù hợp các nhóm thông tin, giờ ca/cửa log và ca đêm/thai kỳ. | Mã, tên, hai mốc chính bắt buộc. Hai cặp giờ optional, ca qua ngày hoặc cùng giờ được giữ. Giờ nhập giữ giây và ngày lịch sử. Kiểm xóa đúng nguồn type/roster/org roster/workday. Bốn quyền có trong snapshot. **READY_FOR_MANUAL_ACCEPTANCE**. |
| **AttGrades** · `att_grades` · `/att-grades` | Danh sách và Modal. Bộ lọc nhân viên/loại phương thức. | Employee, loại và DATETIME hiệu lực bắt buộc. Cấm trùng cùng Employee và thời điểm tới giây, áp cùng rule code active của V1. Code tùy chọn. Giữ nhãn lịch sử và audit chuỗi. Bốn quyền có trong snapshot. **READY_FOR_MANUAL_ACCEPTANCE**. |
| **LeaveTypes** · `leave_types` · `/leave-types` | Danh sách độc lập và Modal theo phạm vi yêu cầu cho V2. | V1 có ORM/DDL/consumer. Mã và tên bắt buộc. Mã nhóm và chứng từ dạng text, DECIMAL theo schema, cờ 0 và audit INT UNSIGNED. Source chưa có unique code. Chặn xóa khi còn tham chiếu loại phép hiệu lực. Bốn quyền mới trong patch. **READY_FOR_MANUAL_ACCEPTANCE**. |
| **Holidays** · `holidays` | Nguồn đọc cho engine V1. | Table và DDL có thật. Chưa thấy màn hình/Policy quản trị nguồn, reader dùng ngày lễ đúng nửa đêm. **NOT_APPLICABLE** cho CRUD Phase 10. |

Bốn màn hình đã qua các ca HTTP danh sách, quyền, ghi, sửa và xóa bằng SQLite in-memory, cùng kiểm giao diện theo fixture. V1 có index thường, V2 giữ DDL, primary key, tên cột, kiểu/scale và audit. Các tham chiếu active của AttGradeTypes/Shifts/AttGrades dùng 0/NULL. LeaveTypes có cờ xóa không nullable và audit số. Cạnh tranh ghi V2 dùng transaction và khóa chung theo schema cho nhóm cấu hình. [Field mapping 108 cột](attendance-configuration-field-mapping.md) · [Quy tắc nghiệp vụ](../business/attendance-configuration.md) · [Tests](../../tests/TestCase/Controller/AttendanceConfigurationTest.php)

## API, lookup và phụ thuộc

- Với bốn URL trên, JSON dùng GET `/get-list`, GET `/view/{id}`, POST `/add`, PUT `/edit/{id}`, DELETE `/delete/{id}`. Route DashedRoute hiện hữu. `getOptions` ở AttGradeTypes trả ca và loại phép, ở AttGrades trả loại phương thức. API kiểm quyền view của consumer trước khi trả option. [Route](../../config/routes.php) · [API config](../../config/api.php)
- `OptionService::getReferenceList` dùng cho `shifts`, `att_grade_types`, `leave_types`. `findReferenceOption` phục vụ nhãn của chính ID lịch sử đã lưu trên AttGradeType được authorize. Với AttGrades, view giữ nhãn nhân viên và loại đã lưu, kể cả bản ghi đã xóa. Employee Lookup dùng context `att-grades`. Profile Employees đã có options loại phương thức. WorkHistories giữ tham chiếu loại và phạm vi tra cứu hiện tại. Hai bảng không có cột tham chiếu tới ID của AttGrades. [OptionService](../../src/Service/OptionService.php) · [Employee Lookup](../../src/Controller/EmployeesController.php)
- Common dùng lại gồm AppController JSON/audit, CrudTablePolicy, Bootstrap Modal, CrudUI, CrudCommon, GridCommon, GridLayout, FormSearch/FormCommon, JqxCommon và EmployeeLookup. Shifts dùng native time `step=1` qua FormCommon. AttGrades dùng JqxCommon DATETIME. Không cần thay Common Time của dự án. [Giờ ca](../business/shift-time-handling.md)
- Cấu hình phase sau được phân loại. ShiftOvertimes có ORM, chưa thấy consumer thuật toán. OvertimeTypes theo Phase 12. Loại ngày/enum Workday nằm trong source xử lý. Rosters/OrgRosters sẽ dùng ca theo ID ở Phase 11. [Các cấu hình bổ sung](../business/attendance-configuration.md#cấu-hình-bổ-sung) · [Readiness Phase 11](phase-11-readiness-review.md)

## Ca qua ngày và dữ liệu lịch sử

Snapshot Shifts dùng ngày đệm `2000-01-01`. V2 dùng ngày này khi thêm giờ mới, khi sửa một thời điểm có ngày đã lưu thì ghép phần giờ vào chính ngày đó. `00:00` hợp lệ, chuỗi `0` bị từ chối. V1 resolver ghép giờ theo ngày công và dời kết thúc sang hôm sau khi kết thúc <= bắt đầu, kể cả hai mốc bằng nhau. Thời lượng giờ làm/hưởng giữ giá trị nhập riêng. [Mốc snapshot](../../data/reference/hrm.sql#L3389) · [Resolver V1](../../../hrm/src/Service/AttendanceLegacyRoster.php#L73)

AttGrades lưu lịch sử phân công theo ngày giờ hiệu lực. V1 đọc type, ca và loại phép theo dữ liệu danh mục lúc chạy. Chỉnh cấu hình có thể làm lần tính lại kỳ cũ cho ra kết quả khác. Quy tắc khóa kỳ/cho sửa/chứng minh lại dữ liệu thuộc `NEEDS_BUSINESS_CONFIRMATION`. Bảo vệ thêm các quan hệ lịch sử ngoài `canSoftDelete` của AttGradeTypes hoặc Shifts là đề xuất `NEEDS_APPROVAL`. [Mapping consumer](../business/att-grade-algorithm-dependencies.md) · [Backlog](technical-backlog.md)

## Quyền và SQL

Snapshot có 12 mã V1 của AttGradeTypes, AttGrades và Shifts. Bốn mã LeaveTypes là `leave_types.view/create/edit/delete` được đề xuất cho màn hình mới. Patch tổng hợp 16 code, chỉ bổ sung mã thiếu và giữ nguyên grant/ID. Trạng thái quyền thực tế trên `hrm` chưa được kiểm. SQL Phase 10 mới ở dạng file, quyền Role/User được cấp theo quy trình của môi trường. [Patch Phase 10](../../data/phase_10_permissions.sql) · [Ma trận quyền](permission-mapping.md)

## Kiểm thử

| Hạng mục | Kết quả |
| --- | --- |
| Full PHPUnit ngoại tuyến | **PASS 192 test, 2.150 assertion**. Bao phủ System Core, Master Data, OrgStructures, Employees, WorkHistories/Contracts, Appendix, Currencies, OptionService và cấu hình mới. |
| API Phase 10 | **PASS 5 test, 141 assertion** dùng SQLite in-memory, synthetic fixtures. Bao phủ routes, quyền, active 0/NULL, lọc 0, audit, precision, trùng số/timestamp, tham chiếu và giờ ca nullable/qua ngày/cùng giờ/giây. |
| Chrome với API mô phỏng | **PASS sáu ca**. AttGradeTypes và Shifts ở desktop/hẹp, AttGrades và LeaveTypes desktop. Cột thao tác ghim đầu, bộ lọc ngang, popup, padding, nhãn lịch sử, ngày/giờ nguồn, lỗi 422 giữ popup, PUT một phần, xem và tải lại sau lưu/xóa. Tree Dropdown fixture cũng đạt. |
| PHP lint, parse JavaScript, diff check | **PASS**. |
| MySQL/MariaDB, metadata/quyền thật, named lock, collation và concurrency giữa các consumer | **NOT_TESTED**. Chỉ dùng datasource ghi độc lập đã duyệt khi nghiệm thu. |
| Ghi cấu hình thật, dữ liệu ngày lễ thật, phép/OT, Workday và Attendance | **NOT_TESTED** trong Phase 10. |

## Nghiệm thu thủ công

1. Xác minh host, port, driver, database và 16 mã quyền trên môi trường local/test đã duyệt. Kiểm bốn mã LeaveTypes. Áp dụng patch chỉ khi thiếu quyền; việc cấp role riêng theo quy trình.
2. Mở **Chấm công → Cấu hình**, thử danh sách và quyền chỉ xem ở bốn màn hình. Kiểm cột thao tác, filter ngang trên desktop, xuống hàng khi hẹp và reset giá trị Có/Không.
3. Trên datasource thử, thêm Shifts ca ngày, ca 22:00–06:00, giờ bằng nhau và nghỉ qua nửa đêm. Kiểm giá trị giây sau mở lại, clear hai mốc optional, thử nhập một mốc của cặp và thử trùng mã. Kiểm xóa ca đang được lịch hoặc type tham chiếu.
4. Thêm AttGradeType, chọn ca/loại phép, thử ranh giới mốc kỳ và lỗi enum. Gán type qua AttGrades cho một nhân viên, thử hai phân công cùng giây, rồi thử hai giờ khác nhau cùng ngày. Kiểm nhãn lịch sử khi loại hoặc Employee cũ không còn trong option.
5. Thêm và sửa LeaveType, kiểm cờ 0, số DECIMAL và khả năng chặn xóa bằng đơn phép hoặc bảng công fixture. Dùng hai phiên MySQL test để kiểm chống trùng và tạo/xóa tham chiếu đồng thời.
6. Điều kiện Phase 11 gồm dữ liệu Shifts lookup, Employees/OrgStructures và fixture WorkHistory/OrgRoster, các mã CRUD đã so trong snapshot và kế hoạch nghiệm thu tuần chẵn/lẻ. [Readiness Phase 11](phase-11-readiness-review.md)

## File thay đổi

| Nhóm | Tạo mới |
| --- | --- |
| Backend | [Controller/AttGradeTypesController.php](../../src/Controller/AttGradeTypesController.php) · [Controller/AttGradesController.php](../../src/Controller/AttGradesController.php) · [Controller/LeaveTypesController.php](../../src/Controller/LeaveTypesController.php) · [Controller/ShiftsController.php](../../src/Controller/ShiftsController.php) · [Model/Entity/AttGrade.php](../../src/Model/Entity/AttGrade.php) · [Model/Entity/AttGradeType.php](../../src/Model/Entity/AttGradeType.php) · [Model/Entity/LeaveType.php](../../src/Model/Entity/LeaveType.php) · [Model/Entity/Shift.php](../../src/Model/Entity/Shift.php) · [Model/Table/AttGradeTypesTable.php](../../src/Model/Table/AttGradeTypesTable.php) · [Model/Table/AttGradesTable.php](../../src/Model/Table/AttGradesTable.php) · [Model/Table/LeaveTypesTable.php](../../src/Model/Table/LeaveTypesTable.php) · [Model/Table/ShiftsTable.php](../../src/Model/Table/ShiftsTable.php) · [Policy/AttGradeTypesTablePolicy.php](../../src/Policy/AttGradeTypesTablePolicy.php) · [Policy/AttGradesTablePolicy.php](../../src/Policy/AttGradesTablePolicy.php) · [Policy/LeaveTypesTablePolicy.php](../../src/Policy/LeaveTypesTablePolicy.php) · [Policy/ShiftsTablePolicy.php](../../src/Policy/ShiftsTablePolicy.php) · [Service/AttendanceConfigurationRules.php](../../src/Service/AttendanceConfigurationRules.php) |
| Giao diện | [AttGradeTypes/index.php](../../templates/AttGradeTypes/index.php) · [AttGrades/index.php](../../templates/AttGrades/index.php) · [LeaveTypes/index.php](../../templates/LeaveTypes/index.php) · [Shifts/index.php](../../templates/Shifts/index.php) · [element/AttGradeTypes/filters.php](../../templates/element/AttGradeTypes/filters.php) · [element/AttGradeTypes/form.php](../../templates/element/AttGradeTypes/form.php) · [element/AttGrades/filters.php](../../templates/element/AttGrades/filters.php) · [element/AttGrades/form.php](../../templates/element/AttGrades/form.php) · [element/AttendanceConfiguration/field.php](../../templates/element/AttendanceConfiguration/field.php) · [element/LeaveTypes/filters.php](../../templates/element/LeaveTypes/filters.php) · [element/LeaveTypes/form.php](../../templates/element/LeaveTypes/form.php) · [element/Shifts/filters.php](../../templates/element/Shifts/filters.php) · [element/Shifts/form.php](../../templates/element/Shifts/form.php) · [js/modules/att-grade-types.js](../../webroot/js/modules/att-grade-types.js) · [js/modules/att-grades.js](../../webroot/js/modules/att-grades.js) · [js/modules/attendance-configuration-fields.js](../../webroot/js/modules/attendance-configuration-fields.js) · [js/modules/leave-types.js](../../webroot/js/modules/leave-types.js) · [js/modules/shifts.js](../../webroot/js/modules/shifts.js) |
| SQL và kiểm thử | [phase_10_permissions.sql](../../data/phase_10_permissions.sql) · [TestCase/Controller/AttendanceConfigurationTest.php](../../tests/TestCase/Controller/AttendanceConfigurationTest.php) |
| Tài liệu | [business/att-grade-algorithm-dependencies.md](../../docs/business/att-grade-algorithm-dependencies.md) · [business/attendance-configuration.md](../../docs/business/attendance-configuration.md) · [business/shift-time-handling.md](../../docs/business/shift-time-handling.md) · [migration/attendance-configuration-field-mapping.md](../../docs/migration/attendance-configuration-field-mapping.md) · [migration/phase-10-attendance-configuration-review.md](../../docs/migration/phase-10-attendance-configuration-review.md) · [migration/phase-11-readiness-review.md](../../docs/migration/phase-11-readiness-review.md) |

| Nhóm | Chỉnh sửa |
| --- | --- |
| Cấu hình và tích hợp | [api.php](../../config/api.php) · [menu.php](../../config/menu.php) · [Controller/EmployeesController.php](../../src/Controller/EmployeesController.php) · [Service/OptionService.php](../../src/Service/OptionService.php) |
| Tài liệu | [migration/attendance-dependencies.md](../../docs/migration/attendance-dependencies.md) · [migration/attendance-module-inventory.md](../../docs/migration/attendance-module-inventory.md) · [migration/migration-progress.md](../../docs/migration/migration-progress.md) · [migration/module-dependencies.md](../../docs/migration/module-dependencies.md) · [migration/module-inventory.md](../../docs/migration/module-inventory.md) · [migration/permission-mapping.md](../../docs/migration/permission-mapping.md) · [migration/phase-10-readiness-review.md](../../docs/migration/phase-10-readiness-review.md) · [migration/technical-backlog.md](../../docs/migration/technical-backlog.md) · [requirements/att-grade-types.md](../../docs/requirements/att-grade-types.md) · [requirements/att-grades.md](../../docs/requirements/att-grades.md) · [requirements/holidays.md](../../docs/requirements/holidays.md) · [requirements/leave-types.md](../../docs/requirements/leave-types.md) · [requirements/shifts.md](../../docs/requirements/shifts.md) |

Phase 11 vẫn `NOT_STARTED`.
