# Phase 12 — Leave & Overtime Management Review

Ngày 04/12/2026, múi giờ Asia/Bangkok. Baseline `5ac22da` sạch. Người dùng xác nhận Phase 11.9 đã hoàn thành. [Review Phase 11.9](phase-11-09-org-roster-ui-refinement.md)

## Hai module

| Module | Bảng và URL | UI, nghiệp vụ | Kết quả |
| --- | --- | --- | --- |
| LeaveDays | `leave_days`, `/leave-days` | Grid và Modal riêng. Employee Lookup và LeaveTypes, hai mốc DATETIME, loại thời lượng, trạng thái và hai người duyệt. Lọc theo ngày của `date_start`. | Tương thích 23 cột DDL; mã quyền 36–39 trong snapshot; `READY_FOR_MANUAL_ACCEPTANCE`. |
| Overtimes | `overtimes`, `/overtimes` | Grid và Modal riêng. Ca chọn thủ công, bốn cặp giờ/loại, ngày công và thời điểm vào/ra. Lọc theo ngày của `work_date` và bất kỳ ID loại nào trong bốn ô. | Tương thích 31 cột DDL; mã quyền 40–43 trong snapshot; `READY_FOR_MANUAL_ACCEPTANCE`. |

Cả hai dùng bảng `hrm` hiện tại, audit server, PK có dấu, index thường và xóa mềm. Audit LeaveDays là INT. Audit Overtimes là chuỗi, giữ actor lịch sử. PUT/PATCH giữ trường vắng. Metadata nullable trong DDL và các trường bắt buộc của V1 được liệt kê riêng. Thử nghiệm ghi dùng SQLite trong bộ nhớ. Schema, dữ liệu và catalog live ở `NOT_TESTED`. [Mapping đầy đủ](leave-overtime-field-mapping.md)

## Quy tắc đã xác minh

- LeaveDays lưu hai mốc và loại thời lượng. Số giờ nghỉ do consumer dùng giờ ca, nửa ca hoặc giao thời gian giữa ca trừ break. Trạng thái Approved, danh mục hưởng lương và xử lý ngày lễ tác động khi chạy runner. Danh sách CRUD dùng mốc bắt đầu; runner dùng khoảng giao. [Nghỉ phép](../business/leave-management.md)
- Overtimes giữ `work_date`, `in_time`, `out_time` tới giây. Chấp nhận cặp NULL, hai mốc bằng nhau và qua ngày khi mốc cuối có ngày tiếp theo. Số giờ không âm với precision DECIMAL(10,2). Bốn nhóm là bốn cặp độc lập chứa ID `overtime_types` và số giờ. `ShiftID` trỏ `shifts`, ca đã lưu hoặc giá trị cũ được giữ khi không đổi. [Tăng ca](../business/overtime-management.md) · [Mapping OvertimeTypeID1234](leave-overtime-field-mapping.md#overtimetypeid1234-và-shiftid)
- Hai quan hệ duyệt đều đến Employees. V1 có quản trị trạng thái và giờ duyệt qua quyền CRUD, với trường audit tách riêng và không có action approve. Cờ email và phản hồi lưu metadata. [Source LeaveDays](../../../hrm/src/Controller/LeaveDaysController.php) · [Source Overtimes](../../../hrm/src/Controller/OvertimesController.php)
- Workday đọc phép Approved và tính giờ OT theo log, ca, ngày lễ và lịch theo thời điểm. Attendance đọc đơn OT Approved và khớp `Workday.work_date` toàn bộ DATETIME. Bốn ô phân bổ theo giờ duyệt còn lại. Roster chọn ca từ lịch cá nhân hoặc đúng đơn vị của WorkHistory. [Mapping consumer](../business/leave-overtime-attendance-dependencies.md)

## Common, Options và quyền

Hai màn hình dùng GridCommon, GridLayout, CrudUI, CrudCommon, FormCommon, FormSearch, Date/DateTime JqxCommon, Employee Lookup và Modal Common. Shared AttendanceConfiguration field phân biệt DATE của bộ lọc với DATETIME của form. Form giờ thập phân gửi chuỗi để giữ precision. Hai màn hình dùng bộ lọc V1, không có trường tổ chức. Fixture OrgStructureTree chọn nhiều và fixture cây Modal Phase 11.9 đều nằm trong hồi quy Chrome. [Form dùng chung](../../templates/element/AttendanceConfiguration/field.php) · [Cây Modal](../../tests/browser/tree-dropdown-modal.html)

`OptionService::getReferenceList()` thêm cấu hình `overtime_types` và hỗ trợ lọc cờ đúng 0 hoặc đưa nhãn lưu trữ vào bộ lọc theo consumer. `OptionService::searchEmployees()` dùng hai context mới, kiểm quyền view trước khi trả ID/mã/tên. Lookup lưu trữ đi cùng chi tiết đã được phép đọc. OvertimeTypes có Table tham chiếu và không có màn hình ghi danh mục. [OptionService](../../src/Service/OptionService.php) · [Quyền](permission-mapping.md)

Snapshot có đủ tám mã, thiếu **0** theo DDL. Quyền và grant chỉ được xác nhận trên fixture/snapshot. Chưa phát hiện mã thiếu để lập SQL patch. Việc ghi hoặc cấp quyền ngoài môi trường test là `NEEDS_APPROVAL`. Hai Policy dùng quyền module như V1. [Catalog tham chiếu](../../data/reference/hrm.sql#L2521)

## Kiểm thử

| Phạm vi | Kết quả |
| --- | --- |
| Baseline Phase 11.9 | 197 test và 2.302 assertion. |
| Toàn bộ PHPUnit ngoại tuyến | **PASS**, 201 test và 2.454 assertion. |
| IntegrationTestTrait của Phase 12 | **PASS**, 4 test và 152 assertion. Kiểm quyền, lọc, DATETIME, qua ngày, DECIMAL, NULL/0, lưu từng field, giả mạo actor và xóa mềm. |
| Chrome render từ CakePHP, API mô phỏng | **PASS** ở hai viewport 1.348 và 504 px cho mỗi màn hình, 20 kiểm tra/lượt. Kiểm cột ghim đầu, lọc/reset, Employee Lookup, giá trị lưu trữ, ghi lỗi giữ Modal, lưu đạt làm mới grid, Add và View. |
| Chrome Common Tree | **PASS** fixture single/multi và Modal Phase 11.9. |
| Kiểm cú pháp và diff | **PASS** PHP, JavaScript và `git diff --check`. |
| MySQL/MariaDB, Apache đăng nhập, test ghi trên datasource riêng, runtime permissions, kiểm khóa cạnh tranh | **NOT_TESTED**. |
| Đồng bộ, Workday, tính công, Payroll, kỳ chốt | **NOT_TESTED**, thuộc phạm vi sau hoặc cần phê duyệt riêng. |

Chạy kiểm thử từ root repo bằng `php vendor/bin/phpunit --do-not-cache-result`. Fixture Phase 12 không dùng hồ sơ thật. [Test tích hợp](../../tests/TestCase/Controller/LeaveOvertimeManagementTest.php)

## Nghiệm thu và bàn giao

1. Mở **Chấm công → Nghỉ phép** và **Tăng ca** với quyền xem. Kiểm hai Modal, quyền nút, các lựa chọn và bố cục hẹp.
2. Trên datasource test đã xác minh, tạo đơn tổng hợp có ngày bắt đầu trước ngày lọc nhưng kết thúc trong khoảng. So với ca tăng ca có chính xác timestamp ngày công, giờ qua nửa đêm và bốn nhóm bằng tên loại.
3. Sửa ghi chú của một bản ghi có người duyệt và ca/loại lưu trữ. Mở lại để đối chiếu ID, giây, NULL và 0. Thử ngày sai, lỗi quyền, xóa mềm và lần tải lại lưới.

`NEEDS_BUSINESS_CONFIRMATION` cho quy tắc kỳ khóa, sửa sau duyệt, xử lý phép hoặc OT chồng nhau, dữ liệu ca lưu trữ và các khung giờ thuật toán. Thay đổi đơn quá khứ có thể ảnh hưởng kết quả nếu chạy tính lại kỳ đó. Phase 13 giữ `NOT_STARTED`. [Backlog](technical-backlog.md) · [Điều kiện Phase 13](phase-13-readiness-review.md)

## Tệp tạo mới (22)

- [`docs/business/leave-overtime-attendance-dependencies.md`](../../docs/business/leave-overtime-attendance-dependencies.md)
- [`docs/migration/leave-overtime-field-mapping.md`](../../docs/migration/leave-overtime-field-mapping.md)
- [`docs/migration/phase-12-leave-overtime-review.md`](../../docs/migration/phase-12-leave-overtime-review.md)
- [`docs/migration/phase-13-readiness-review.md`](../../docs/migration/phase-13-readiness-review.md)
- [`src/Controller/LeaveDaysController.php`](../../src/Controller/LeaveDaysController.php)
- [`src/Controller/OvertimesController.php`](../../src/Controller/OvertimesController.php)
- [`src/Model/Entity/LeaveDay.php`](../../src/Model/Entity/LeaveDay.php)
- [`src/Model/Entity/Overtime.php`](../../src/Model/Entity/Overtime.php)
- [`src/Model/Table/LeaveDaysTable.php`](../../src/Model/Table/LeaveDaysTable.php)
- [`src/Model/Table/OvertimeTypesTable.php`](../../src/Model/Table/OvertimeTypesTable.php)
- [`src/Model/Table/OvertimesTable.php`](../../src/Model/Table/OvertimesTable.php)
- [`src/Policy/LeaveDaysTablePolicy.php`](../../src/Policy/LeaveDaysTablePolicy.php)
- [`src/Policy/OvertimesTablePolicy.php`](../../src/Policy/OvertimesTablePolicy.php)
- [`templates/LeaveDays/index.php`](../../templates/LeaveDays/index.php)
- [`templates/Overtimes/index.php`](../../templates/Overtimes/index.php)
- [`templates/element/LeaveDays/filters.php`](../../templates/element/LeaveDays/filters.php)
- [`templates/element/LeaveDays/form.php`](../../templates/element/LeaveDays/form.php)
- [`templates/element/Overtimes/filters.php`](../../templates/element/Overtimes/filters.php)
- [`templates/element/Overtimes/form.php`](../../templates/element/Overtimes/form.php)
- [`tests/TestCase/Controller/LeaveOvertimeManagementTest.php`](../../tests/TestCase/Controller/LeaveOvertimeManagementTest.php)
- [`webroot/js/modules/leave-days.js`](../../webroot/js/modules/leave-days.js)
- [`webroot/js/modules/overtimes.js`](../../webroot/js/modules/overtimes.js)

## Tệp chỉnh sửa (21)

- [`config/api.php`](../../config/api.php)
- [`config/menu.php`](../../config/menu.php)
- [`docs/business/leave-management.md`](../../docs/business/leave-management.md)
- [`docs/business/overtime-management.md`](../../docs/business/overtime-management.md)
- [`docs/migration/attendance-dependencies.md`](../../docs/migration/attendance-dependencies.md)
- [`docs/migration/attendance-module-inventory.md`](../../docs/migration/attendance-module-inventory.md)
- [`docs/migration/migration-progress.md`](../../docs/migration/migration-progress.md)
- [`docs/migration/module-dependencies.md`](../../docs/migration/module-dependencies.md)
- [`docs/migration/module-inventory.md`](../../docs/migration/module-inventory.md)
- [`docs/migration/permission-mapping.md`](../../docs/migration/permission-mapping.md)
- [`docs/migration/screen-inventory.md`](../../docs/migration/screen-inventory.md)
- [`docs/migration/screen-mapping.md`](../../docs/migration/screen-mapping.md)
- [`docs/migration/technical-backlog.md`](../../docs/migration/technical-backlog.md)
- [`docs/requirements/leave-days.md`](../../docs/requirements/leave-days.md)
- [`docs/requirements/overtimes.md`](../../docs/requirements/overtimes.md)
- [`docs/testing/attendance-regression-plan.md`](../../docs/testing/attendance-regression-plan.md)
- [`src/Controller/EmployeesController.php`](../../src/Controller/EmployeesController.php)
- [`src/Service/AttendanceConfigurationRules.php`](../../src/Service/AttendanceConfigurationRules.php)
- [`src/Service/OptionService.php`](../../src/Service/OptionService.php)
- [`templates/element/AttendanceConfiguration/field.php`](../../templates/element/AttendanceConfiguration/field.php)
- [`webroot/js/modules/attendance-configuration-fields.js`](../../webroot/js/modules/attendance-configuration-fields.js)
