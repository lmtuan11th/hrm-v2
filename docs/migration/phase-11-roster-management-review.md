# Phase 11 — Roster Management Review

Ngày 03/12/2026, múi giờ Asia/Bangkok. Baseline HRM V2 `66c24d0` sạch. Người dùng xác nhận đã hoàn thành Phase 10. Bằng chứng runtime Phase 10 được theo dõi riêng. [Review Phase 10](phase-10-attendance-configuration-review.md)

## Kết quả theo module

| Module | Bảng, URL | UI | Quy tắc chính | Tương thích schema, quyền | Trạng thái |
| --- | --- | --- | --- | --- | --- |
| Rosters | `rosters`, `/rosters` | Grid độc lập, bộ lọc ngang và Modal 7 slot ca | Nhân viên, Daily/Switch/Off, khoảng DATETIME, chặn mã và tổ hợp trùng, cho phép lịch chồng khác tổ hợp | Đủ 20 cột trong mapping, giữ kiểu thời điểm, audit và cờ hiện có. Bốn mã `rosters.*` đã có trong snapshot. | `READY_FOR_MANUAL_ACCEPTANCE`, API SQLite và Chrome giả lập PASS |
| OrgRosters | `org_rosters`, `/org-rosters` | Grid độc lập, cây một lựa chọn và Modal 14 slot chia hai tuần | Lọc đúng đơn vị, kiểm một lịch theo đơn vị và thời điểm, hai bộ ca độc lập | Đủ 25 cột trong mapping. Bốn mã `org_rosters.*` đã có trong snapshot. | `READY_FOR_MANUAL_ACCEPTANCE`, API SQLite và Chrome giả lập PASS |

Cả hai module dùng Modal vì mỗi biểu mẫu lưu một hàng và các ô ca cố định. Dữ liệu nguồn dùng DATETIME tới giây, audit chuỗi, mã có index thường, cờ xóa mềm 0/NULL là đang dùng. V2 kiểm mã trùng tại tầng ứng dụng và giữ field vắng trong PUT. Quy tắc xóa của V1 cho hai bảng lịch là xóa mềm bản ghi. Việc chặn xóa Shifts hoặc OrgStructures khi đang được lịch tham chiếu thuộc các module nguồn và tiếp tục được áp dụng. [Mapping](roster-field-mapping.md) · [Nghiệp vụ](../business/roster-management.md)

UI tái sử dụng CrudUI, FormSearch, FormCommon, GridCommon/GridLayout, CrudCommon, JqxCommon và control Phase 10. Employee Lookup thêm context `rosters`. OrgStructureHierarchyService cấp danh sách cây, TreeDropdownSingle dùng cùng component của HRM V2 cho form và filter. V1 dùng một ID đơn vị và không có roster master để chọn trên OrgRosters. Bộ lọc đa chọn, kế thừa và thao tác Check All không thuộc nghiệp vụ hai màn hình này. [Rosters](../requirements/rosters.md) · [OrgRosters](../requirements/org-rosters.md)

`OptionService::getStoredReferenceOptions()` đọc tên/mã ca đã lưu theo lô, kể cả ca xóa, trong phạm vi bản ghi đã authorize. `getReferenceList('shifts')` giữ danh sách ca hợp lệ đang hoạt động. Nếu một ID lịch sử đã mất bản ghi đích, form hiển thị giá trị đã lưu. Employee/OrgStructure giữ ID đã lưu khi chỉnh trường khác. [OptionService](../../src/Service/OptionService.php)

## Đối chiếu luồng V1

- `AttendanceCatalogConfig::get()` xác định trường, cột, filter và required. `AttendanceCatalogCrudTrait::getList()`, `getOptions()`, `saveCatalog()`, `delete()` xác định lookup, ghi và xóa. `AttendanceCatalogService::validate()`, `canSoftDelete()` kiểm thời điểm, trùng và liên kết. [Metadata V1](../../../hrm/src/Service/AttendanceCatalogConfig.php) · [Trait V1](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php) · [Validation V1](../../../hrm/src/Service/AttendanceCatalogService.php)
- Lịch cá nhân có hiệu lực tại đầu ngày ưu tiên Off, rồi Switch có ca, rồi Daily có ca. Khi vắng lịch cá nhân, lấy đúng đơn vị trong WorkHistory tại đầu ngày, mốc OrgRoster gần nhất và slot theo tuần ISO lẻ/chẵn. Kết quả tối đa một ca. Ngày nghỉ việc, phương thức tính công và ghi công thuộc consumer sau bước chọn ca. [Resolution](../business/roster-resolution-rules.md) · [Hiệu lực](../business/roster-effective-dates.md)
- Nguồn runner là `WorkdayAnalysisService::analyse()` và `AttendanceCalculationService::calculate()`, được gọi từ `AnalyseWorkdaysCommand::execute()` và `CalculateAttendancesCommand::execute()`. Phạm vi Phase 11 là cấu hình lịch, options và fixture chọn ca. [Workday](../../../hrm/src/Service/WorkdayAnalysisService.php) · [Attendance](../../../hrm/src/Service/AttendanceCalculationService.php) · [Lệnh Workday](../../../hrm/src/Command/AnalyseWorkdaysCommand.php) · [Lệnh Attendance](../../../hrm/src/Command/CalculateAttendancesCommand.php)

## Quyền và cơ sở dữ liệu

- Quyền thiếu theo snapshot: 0. Đã xác nhận ID 69–76 trong DDL tham chiếu. Quyền và role được cấp trên runtime, loại schema đích, phiên bản/collation MySQL và kết nối hiệu lực giữ `NOT_TESTED`. [Mapping quyền](permission-mapping.md)
- Patch dự phòng chỉ thêm mã thiếu qua `NOT EXISTS` và giữ grant, ID, nội dung đã có. Chỉ áp dụng khi đã xác minh thiếu mã và được phê duyệt ghi runtime. `NEEDS_APPROVAL` nếu phát sinh việc chạy patch hoặc ghi nghiệm thu vào `hrm`. Chưa chạy SQL. [Patch Phase 11](../../data/phase_11_permissions.sql)
- Ứng dụng dùng khóa ghi cùng nhóm cấu hình chấm công cho kiểm trùng và phối hợp với xóa Shift. Ghi lịch đơn vị dùng cùng connection và khóa đơn vị khi gửi ID để tương thích luồng xóa OrgStructure của V2. Kiểm cạnh tranh nhiều kết nối MySQL và với writer V1 còn `NOT_TESTED`. Cạnh tranh liên ứng dụng cần phê duyệt một quy trình ghi chung trước khi triển khai.
- DDL, dữ liệu runtime, hồ sơ Employees và WorkHistories không có thay đổi từ Phase 11.

## Kết quả thử nghiệm

| Phạm vi | Kết quả |
| --- | --- |
| Baseline ngoại tuyến trước thay đổi | PASS, 192 test và 2.150 assertion |
| PHPUnit ngoại tuyến đầy đủ | PASS, 197 test và 2.302 assertion. Bao gồm Core, master data, OrgStructures, Employees, WorkHistories, Contracts, Currencies và cấu hình Phase 10. |
| Tích hợp riêng hai module trên SQLite `:memory:` | PASS, 5 test và 152 assertion. Gồm HTTP method, quyền, lọc, CRUD/validation, ca lưu trữ, audit, xóa mềm, chặn xóa Shift được tham chiếu và bảo toàn bản ghi khi validation lỗi. |
| Fixture chọn ca chạy trực tiếp trên PHP V1 | PASS, 23 ca. Bao phủ ưu tiên, thời điểm, nhân viên không có WorkHistory, điều chuyển, fallback chính xác, tuần ISO giao năm và ca qua tháng. |
| Chrome headless, HTML render từ app test và API mô phỏng | PASS, 4 lượt ở viewport đo được 1.348 và 504 px. Rosters 19 kiểm tra/lượt, OrgRosters 20 kiểm tra/lượt. Grid ghim thao tác, tên escape, bộ lọc/reset, cây chọn đơn, Modal xem/thêm/sửa, giữ giây/giá trị 0/ca cũ, partial PUT, thông báo lỗi, tải lại và padding. |
| Chrome Common Tree | PASS, fixture hiện có cho chọn đơn, đa chọn, Check All, cascade, tìm/thu gọn. |
| Cú pháp và diff | PASS, `php -l`, cú pháp JavaScript và `git diff --check`. |
| Browser đăng nhập với Apache/cổng 8081, role/menu thật, test ghi MySQL/MariaDB, cạnh tranh và collation | NOT_TESTED, cần môi trường độc lập đã được xác minh. |
| Worker, đồng bộ, tính công, tính lại kỳ đã chốt | NOT_TESTED, thuộc phạm vi sau. |

Lệnh kiểm thử chính từ root repo:

```powershell
& C:/xampp8_2/php/php.exe vendor/bin/phpunit --do-not-cache-result
& C:/xampp8_2/php/php.exe tests/smoke/roster-v1-parity.php ../hrm
```

## Nghiệm thu trong môi trường riêng

1. Với tài khoản có quyền xem, mở **Chấm công → Lịch làm việc** và **Lịch làm việc đơn vị**. Kiểm cột Thao tác, tên hiển thị, quyền nút và bố cục hẹp. Tài khoản chỉ xem không được thêm, sửa hoặc xóa.
2. Trên trang cá nhân, lọc theo nhân viên/loại, thử reset, tạo bản ghi giả có giờ và giây, chọn ca riêng cho các thứ, thử ca đã xóa và ngày kết thúc trước ngày bắt đầu. Sửa ghi chú rồi mở lại để đối chiếu ca và giờ đã lưu.
3. Trên trang đơn vị, chọn node cha rồi node con và đối chiếu kết quả mỗi lần chỉ có đúng đơn vị. Lưu bản ghi giả với tuần lẻ và chẵn khác nhau. Thử trùng đơn vị/thời điểm, xóa mềm và xác nhận dữ liệu của đơn vị kia.
4. Thử mở các liên kết lịch sử trên bản sao đã duyệt, kể cả ca lưu trữ và 0/NULL. Kiểm rollback cạnh tranh khi một kết nối lưu lịch còn kết nối kia xóa ca hoặc đơn vị. Chỉ thực hiện các ca ghi khi datasource test đã được xác minh.

`NEEDS_BUSINESS_CONFIRMATION` trước khi chạy lại kỳ quá khứ: writer WorkHistories, thứ tự khi dữ liệu lịch sử trùng thời điểm, bộ tuần của extension C#, ý nghĩa mã `status`, quy tắc sửa hồi tố và chốt kỳ. Việc đổi lịch/ca có thể đổi kết quả nếu kế toán chạy tính lại kỳ đã qua. Việc nghiệm thu API/HTML ngoại tuyến không bị chặn bởi các điểm này. [Backlog](technical-backlog.md) · [Readiness Phase 12](phase-12-readiness-review.md)

## Tệp tạo mới (25)

- [`data/phase_11_permissions.sql`](../../data/phase_11_permissions.sql)
- [`docs/business/roster-effective-dates.md`](../../docs/business/roster-effective-dates.md)
- [`docs/business/roster-resolution-rules.md`](../../docs/business/roster-resolution-rules.md)
- [`docs/migration/phase-11-roster-management-review.md`](../../docs/migration/phase-11-roster-management-review.md)
- [`docs/migration/phase-12-readiness-review.md`](../../docs/migration/phase-12-readiness-review.md)
- [`docs/migration/roster-field-mapping.md`](../../docs/migration/roster-field-mapping.md)
- [`src/Controller/OrgRostersController.php`](../../src/Controller/OrgRostersController.php)
- [`src/Controller/RostersController.php`](../../src/Controller/RostersController.php)
- [`src/Model/Entity/OrgRoster.php`](../../src/Model/Entity/OrgRoster.php)
- [`src/Model/Entity/Roster.php`](../../src/Model/Entity/Roster.php)
- [`src/Model/Table/OrgRostersTable.php`](../../src/Model/Table/OrgRostersTable.php)
- [`src/Model/Table/RostersTable.php`](../../src/Model/Table/RostersTable.php)
- [`src/Policy/OrgRostersTablePolicy.php`](../../src/Policy/OrgRostersTablePolicy.php)
- [`src/Policy/RostersTablePolicy.php`](../../src/Policy/RostersTablePolicy.php)
- [`templates/OrgRosters/index.php`](../../templates/OrgRosters/index.php)
- [`templates/Rosters/index.php`](../../templates/Rosters/index.php)
- [`templates/element/OrgRosters/filters.php`](../../templates/element/OrgRosters/filters.php)
- [`templates/element/OrgRosters/form.php`](../../templates/element/OrgRosters/form.php)
- [`templates/element/OrgRosters/organization.php`](../../templates/element/OrgRosters/organization.php)
- [`templates/element/Rosters/filters.php`](../../templates/element/Rosters/filters.php)
- [`templates/element/Rosters/form.php`](../../templates/element/Rosters/form.php)
- [`tests/TestCase/Controller/RosterManagementTest.php`](../../tests/TestCase/Controller/RosterManagementTest.php)
- [`tests/smoke/roster-v1-parity.php`](../../tests/smoke/roster-v1-parity.php)
- [`webroot/js/modules/org-rosters.js`](../../webroot/js/modules/org-rosters.js)
- [`webroot/js/modules/rosters.js`](../../webroot/js/modules/rosters.js)

## Tệp chỉnh sửa (17)

- [`config/api.php`](../../config/api.php)
- [`config/menu.php`](../../config/menu.php)
- [`docs/business/roster-management.md`](../../docs/business/roster-management.md)
- [`docs/migration/attendance-dependencies.md`](../../docs/migration/attendance-dependencies.md)
- [`docs/migration/attendance-module-inventory.md`](../../docs/migration/attendance-module-inventory.md)
- [`docs/migration/migration-progress.md`](../../docs/migration/migration-progress.md)
- [`docs/migration/module-dependencies.md`](../../docs/migration/module-dependencies.md)
- [`docs/migration/module-inventory.md`](../../docs/migration/module-inventory.md)
- [`docs/migration/permission-mapping.md`](../../docs/migration/permission-mapping.md)
- [`docs/migration/technical-backlog.md`](../../docs/migration/technical-backlog.md)
- [`docs/requirements/org-rosters.md`](../../docs/requirements/org-rosters.md)
- [`docs/requirements/rosters.md`](../../docs/requirements/rosters.md)
- [`docs/testing/attendance-regression-plan.md`](../../docs/testing/attendance-regression-plan.md)
- [`src/Controller/EmployeesController.php`](../../src/Controller/EmployeesController.php)
- [`src/Model/Table/ShiftsTable.php`](../../src/Model/Table/ShiftsTable.php)
- [`src/Service/AttendanceConfigurationRules.php`](../../src/Service/AttendanceConfigurationRules.php)
- [`src/Service/OptionService.php`](../../src/Service/OptionService.php)
