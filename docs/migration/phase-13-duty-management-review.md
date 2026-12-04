# Phase 13 — Duty Management Review

Ngày 04/12/2026, múi giờ Asia/Bangkok. Baseline `d1df80f` sạch. Phase 12 đã được người dùng xác nhận hoàn thành. Tất cả màn hình Phase 13 ở `READY_FOR_MANUAL_ACCEPTANCE`. [Báo cáo Phase 12](phase-12-leave-overtime-review.md)

## Bàn giao

| Module | Bảng, URL và số cột | Phân loại | Giao diện và nghiệp vụ | ID quyền snapshot |
| --- | --- | --- | --- | --- |
| DutyTypes | `duty_types`, `/duty-types`, 12 cột | Danh mục CRUD | Modal, ánh xạ 7 mã legacy sang mask và khóa loại đã dùng. | 105–108 |
| DutyPolicies | `duty_policies`, `/duty-policies`, 23 cột | Cấu hình nghiệp vụ | Modal theo nhóm, cây đơn vị chọn đơn, grade, ngày hiệu lực, cặp TIME và phiên bản. | 109–112 |
| DutyCreditRules | `duty_credit_rules`, `/duty-credit-rules`, 11 cột | Cấu hình nghiệp vụ | Modal. Khóa tổ hợp policy/rest/worked và DECIMAL đến hai chữ số. | 129–132 |
| EmployeeDuties | `employee_duties`, `/employee-duties`, 16 cột | Nghiệp vụ trực | Grid/Modal và lịch tháng đọc tại /employee-duties/calendar. Scope lịch sử, trạng thái, ca trực đêm và gợi ý. | 113–120 |
| DutyRests | `duty_rests`, `/duty-rests`, 15 cột | Nghiệp vụ ra trực | Grid/Modal riêng, nguồn trực đêm Approved, D+1, enum ra trực và workflow. | 121–128 |
| DutyDailyAdjustments | `duty_daily_adjustments`, `/duty-daily-adjustments`, 16 cột | Snapshot nguồn | Grid và chi tiết chỉ đọc, lọc nhân viên/ngày. Writer thuộc Attendance. | 133 |

Sáu bảng dùng nguyên DDL tham chiếu, gồm DATE, TIME, DATETIME, decimal, khóa và audit chuỗi. Cờ xóa đọc 0 và NULL theo helper V1. V2 giữ field vắng trong PUT/PATCH, giữ ID đã lưu để hiển thị và bảo vệ các bản ghi đang sử dụng. Kiểm MySQL live, quyền thực tế và dữ liệu đích chưa nghiệm thu. [Mapping đầy đủ](duty-field-mapping.md)

V1 có lịch tháng dạng tra cứu, hai bảng cho trực/ra trực và một bảng snapshot. Phạm vi này giữ lịch tháng, CRUD, workflow và đọc snapshot. Xếp lịch tự động, writer snapshot và phụ cấp thuộc workflow khác hoặc chưa có căn cứ. [Phân tích nguồn](../business/duty-management.md)

## Quy tắc đã đối chiếu

- Lịch trực dùng DATE theo nhân viên/ngày. Giờ sáng, chiều và đêm nằm trên policy theo cặp TIME, gồm 00:00:00 và precision tới giây. Cờ đêm qua ngày quyết định validation mốc đêm. Lựa chọn Shift chỉ có ý nghĩa với loại có phần đêm. [Giờ trực](../business/duty-time-handling.md)
- Policy áp dụng theo phiên bản hiệu lực. Kiểm ID chính xác của WorkHistory và AttGrades đến trước 23:59:59 ngày trực. WorkHistory xét ngày hết hạn. Lịch thường của Workday vẫn dùng Roster riêng và ảnh chụp đầu ngày. Không đổi Employees hoặc WorkHistories từ module trực. [Scope V1](../../../hrm/src/Service/DutyCatalogService.php#L304)
- EmployeeDuties/DutyRests chỉ sửa hoặc xóa từ Nháp/Từ chối. Gửi duyệt, duyệt, từ chối và hủy có quyền riêng và chuyển trạng thái như V1. Khi duyệt trực đêm có bật gợi ý, `DutyWorkflowService::transition()` ghi trạng thái và đề xuất Draft trong cùng giao dịch. Ra trực lấy nhân viên và D+1 từ nguồn, kể cả sang tháng hoặc năm mới. Chặn trùng nguồn và nhân viên/ngày. [Workflow V1](../../../hrm/src/Controller/Concern/DutyCatalogCrudTrait.php#L371) · [Luồng ra trực](../requirements/post-duty-management.md)
- V1 ghi `approved_by` bằng ID tài khoản phiên đăng nhập. Tiếp tục lưu đúng ID. Chú thích DDL và dữ liệu lịch sử cần đối chiếu trước khi dùng tên người duyệt theo hệ thống. Các trường trạng thái, actor, thời điểm duyệt và thông tin tự gợi ý do server ghi.
- Workday lấy thống kê Approved khi cờ phân tích bật. Attendance đọc Approved theo ngày ra trực, xét log, Workdays, grade và quy tắc hợp lệ. Engine phát hiện trùng phép, OT đã duyệt có giờ dương, lễ, công ngày nghỉ và Manual trước khi xử lý bù. Chỉ cộng chênh lệch công mục tiêu và công gốc vào header. Snapshot duy nhất theo nguồn giúp tránh cộng lặp. Quan hệ Payroll là gián tiếp qua `paid_work_day`. [Chi tiết consumer](../business/duty-attendance-dependencies.md) · [Payroll](../business/payroll-source-data.md)

Cả hai cờ Duty tiếp tục độc lập và chỉ phát sinh nhu cầu cấu hình dòng chạy khi port runner. Ghi đơn ở Phase 13 không phát sinh LeaveDays, Overtimes, log, Workdays, bảng công hay bảng lương.

## Common, Options và quyền

Dùng CrudUI, GridCommon, GridLayout, CrudCommon, JqxCommon, FormCommon, FormSearch, Employee Lookup và Modal đã có. Policy dùng TreeDropdownSingle trong filter và Modal. Filter chọn một ID tổ chức như V1. Kiểm server quyền consumer cho options và lookup. `OptionService::getReferenceList()` thêm nguồn DutyTypes/DutyPolicies với lựa chọn đang hoạt động. Lịch trực đêm Approved dùng projection chuyên biệt của DutyRests từ nguồn phân công. Calendar dùng projection tên từ truy vấn đã authorize. [OptionService](../../src/Service/OptionService.php) · [Quy chuẩn cây](../development/organization-tree-standard.md)

Snapshot chứa đủ 29 mã V1 nên thiếu **0** theo schema tham chiếu. Catalog runtime và grants chưa kiểm. Chưa có SQL patch cần thực thi. Nếu phát sinh mã thiếu hoặc mở ghi runtime, quy trình sao lưu và phê duyệt môi trường giữ `NEEDS_APPROVAL`. [Mapping quyền](permission-mapping.md)

## Kiểm thử

| Tập kiểm thử | Kết quả |
| --- | --- |
| PHPUnit ngoại tuyến toàn bộ | **PASS**, 207 test và 2.591 assertion. |
| IntegrationTestTrait Phase 13, SQLite trong bộ nhớ | **PASS**, 6 test và 137 assertion. Có scope lịch sử, TIME 00:00, decimal, quyền, giả mạo audit, rollback duyệt/gợi ý, đề xuất qua tháng, ra trực thủ công, xóa có liên kết và đối soát chỉ đọc. |
| Chrome trang CakePHP và API mô phỏng | **PASS**, bảy lượt desktop cho sáu màn hình và lịch tháng, ba lượt hẹp cho chính sách/phân công/ra trực. Kiểm giữ chính xác giờ, modal tree, đóng popup khi cuộn, workflow, lỗi lưu, refresh, link lịch và reset. |
| Chrome Common Tree | **PASS**, fixture single/multi và fixture Modal Phase 11.9. |
| Cú pháp và diff | **PASS**, php -l, cú pháp JavaScript và git diff --check. |
| Runtime Apache/MySQL, role thật, khóa cạnh tranh và dữ liệu lịch sử thật | **NOT_TESTED**. |
| Workday, Attendance, Scheduler, đồng bộ, snapshot writer và Payroll | **NOT_TESTED** trong phase này. |

[Test tích hợp](../../tests/TestCase/Controller/DutyManagementTest.php) · [Fixture cây Modal](../../tests/browser/tree-dropdown-modal.html)

## Nghiệm thu

1. Mở nhóm **Chấm công → Trực và ra trực** bằng tài khoản chỉ xem rồi tài khoản có quyền qua từng workflow. Kiểm grid/Modal, cây policy ở desktop và hẹp, tùy chọn 0 và lịch tháng.
2. Trên datasource test được phép, thử phân công đêm ngày cuối tháng, gửi duyệt và duyệt. Kiểm một đề xuất Nháp D+1. Thử nguồn không có phần đêm, policy không khớp lịch sử, bản ghi trùng và không có quyền duyệt.
3. Thử ra trực thủ công với policy tắt gợi ý. Kiểm trường hệ thống, thời điểm, khóa bản ghi đã duyệt và chỉ đọc snapshot. Kiểm dữ liệu thời gian và race trên MySQL/MariaDB độc lập.

`NEEDS_BUSINESS_CONFIRMATION` gồm quy chiếu approved_by lịch sử, tie WorkHistory/AttGrade cùng mốc, dữ liệu trực cũ, kỳ công đã chốt và xung đột ra trực. Chỉnh cấu hình trước tính lại kỳ cũ có thể đổi kết quả; quyền mở tính lại và cách đối soát cần chốt riêng. Phase 14 ở `NOT_STARTED`. [Backlog](technical-backlog.md) · [Readiness Phase 14](phase-14-readiness-review.md)

## Tệp tạo mới (61)

- [`docs/business/duty-attendance-dependencies.md`](../../docs/business/duty-attendance-dependencies.md)
- [`docs/business/duty-time-handling.md`](../../docs/business/duty-time-handling.md)
- [`docs/migration/duty-field-mapping.md`](../../docs/migration/duty-field-mapping.md)
- [`docs/migration/phase-13-duty-management-review.md`](../../docs/migration/phase-13-duty-management-review.md)
- [`docs/migration/phase-14-readiness-review.md`](../../docs/migration/phase-14-readiness-review.md)
- [`docs/requirements/duty-management.md`](../../docs/requirements/duty-management.md)
- [`docs/requirements/post-duty-management.md`](../../docs/requirements/post-duty-management.md)
- [`src/Controller/DutyCreditRulesController.php`](../../src/Controller/DutyCreditRulesController.php)
- [`src/Controller/DutyDailyAdjustmentsController.php`](../../src/Controller/DutyDailyAdjustmentsController.php)
- [`src/Controller/DutyPoliciesController.php`](../../src/Controller/DutyPoliciesController.php)
- [`src/Controller/DutyRestsController.php`](../../src/Controller/DutyRestsController.php)
- [`src/Controller/DutyTypesController.php`](../../src/Controller/DutyTypesController.php)
- [`src/Controller/EmployeeDutiesController.php`](../../src/Controller/EmployeeDutiesController.php)
- [`src/Model/Entity/DutyCreditRule.php`](../../src/Model/Entity/DutyCreditRule.php)
- [`src/Model/Entity/DutyDailyAdjustment.php`](../../src/Model/Entity/DutyDailyAdjustment.php)
- [`src/Model/Entity/DutyPolicy.php`](../../src/Model/Entity/DutyPolicy.php)
- [`src/Model/Entity/DutyRest.php`](../../src/Model/Entity/DutyRest.php)
- [`src/Model/Entity/DutyType.php`](../../src/Model/Entity/DutyType.php)
- [`src/Model/Entity/EmployeeDuty.php`](../../src/Model/Entity/EmployeeDuty.php)
- [`src/Model/Table/DutyCreditRulesTable.php`](../../src/Model/Table/DutyCreditRulesTable.php)
- [`src/Model/Table/DutyDailyAdjustmentsTable.php`](../../src/Model/Table/DutyDailyAdjustmentsTable.php)
- [`src/Model/Table/DutyPoliciesTable.php`](../../src/Model/Table/DutyPoliciesTable.php)
- [`src/Model/Table/DutyRestsTable.php`](../../src/Model/Table/DutyRestsTable.php)
- [`src/Model/Table/DutyTypesTable.php`](../../src/Model/Table/DutyTypesTable.php)
- [`src/Model/Table/EmployeeDutiesTable.php`](../../src/Model/Table/EmployeeDutiesTable.php)
- [`src/Policy/DutyCreditRulesTablePolicy.php`](../../src/Policy/DutyCreditRulesTablePolicy.php)
- [`src/Policy/DutyDailyAdjustmentsTablePolicy.php`](../../src/Policy/DutyDailyAdjustmentsTablePolicy.php)
- [`src/Policy/DutyPoliciesTablePolicy.php`](../../src/Policy/DutyPoliciesTablePolicy.php)
- [`src/Policy/DutyRestsTablePolicy.php`](../../src/Policy/DutyRestsTablePolicy.php)
- [`src/Policy/DutyTypesTablePolicy.php`](../../src/Policy/DutyTypesTablePolicy.php)
- [`src/Policy/EmployeeDutiesTablePolicy.php`](../../src/Policy/EmployeeDutiesTablePolicy.php)
- [`src/Service/DutyFields.php`](../../src/Service/DutyFields.php)
- [`src/Service/DutyWorkflowService.php`](../../src/Service/DutyWorkflowService.php)
- [`templates/DutyCreditRules/index.php`](../../templates/DutyCreditRules/index.php)
- [`templates/DutyDailyAdjustments/index.php`](../../templates/DutyDailyAdjustments/index.php)
- [`templates/DutyPolicies/index.php`](../../templates/DutyPolicies/index.php)
- [`templates/DutyRests/index.php`](../../templates/DutyRests/index.php)
- [`templates/DutyTypes/index.php`](../../templates/DutyTypes/index.php)
- [`templates/EmployeeDuties/calendar.php`](../../templates/EmployeeDuties/calendar.php)
- [`templates/EmployeeDuties/index.php`](../../templates/EmployeeDuties/index.php)
- [`templates/element/Duties/workflow.php`](../../templates/element/Duties/workflow.php)
- [`templates/element/DutyCreditRules/filters.php`](../../templates/element/DutyCreditRules/filters.php)
- [`templates/element/DutyCreditRules/form.php`](../../templates/element/DutyCreditRules/form.php)
- [`templates/element/DutyDailyAdjustments/filters.php`](../../templates/element/DutyDailyAdjustments/filters.php)
- [`templates/element/DutyDailyAdjustments/form.php`](../../templates/element/DutyDailyAdjustments/form.php)
- [`templates/element/DutyPolicies/filters.php`](../../templates/element/DutyPolicies/filters.php)
- [`templates/element/DutyPolicies/form.php`](../../templates/element/DutyPolicies/form.php)
- [`templates/element/DutyPolicies/unit.php`](../../templates/element/DutyPolicies/unit.php)
- [`templates/element/DutyRests/filters.php`](../../templates/element/DutyRests/filters.php)
- [`templates/element/DutyRests/form.php`](../../templates/element/DutyRests/form.php)
- [`templates/element/DutyTypes/form.php`](../../templates/element/DutyTypes/form.php)
- [`templates/element/EmployeeDuties/filters.php`](../../templates/element/EmployeeDuties/filters.php)
- [`templates/element/EmployeeDuties/form.php`](../../templates/element/EmployeeDuties/form.php)
- [`tests/TestCase/Controller/DutyManagementTest.php`](../../tests/TestCase/Controller/DutyManagementTest.php)
- [`webroot/js/modules/duty-calendar.js`](../../webroot/js/modules/duty-calendar.js)
- [`webroot/js/modules/duty-credit-rules.js`](../../webroot/js/modules/duty-credit-rules.js)
- [`webroot/js/modules/duty-daily-adjustments.js`](../../webroot/js/modules/duty-daily-adjustments.js)
- [`webroot/js/modules/duty-policies.js`](../../webroot/js/modules/duty-policies.js)
- [`webroot/js/modules/duty-rests.js`](../../webroot/js/modules/duty-rests.js)
- [`webroot/js/modules/duty-types.js`](../../webroot/js/modules/duty-types.js)
- [`webroot/js/modules/employee-duties.js`](../../webroot/js/modules/employee-duties.js)

## Tệp chỉnh sửa (18)

- [`config/api.php`](../../config/api.php)
- [`config/menu.php`](../../config/menu.php)
- [`docs/business/duty-management.md`](../../docs/business/duty-management.md)
- [`docs/business/payroll-source-data.md`](../../docs/business/payroll-source-data.md)
- [`docs/migration/attendance-dependencies.md`](../../docs/migration/attendance-dependencies.md)
- [`docs/migration/attendance-module-inventory.md`](../../docs/migration/attendance-module-inventory.md)
- [`docs/migration/migration-progress.md`](../../docs/migration/migration-progress.md)
- [`docs/migration/module-dependencies.md`](../../docs/migration/module-dependencies.md)
- [`docs/migration/module-inventory.md`](../../docs/migration/module-inventory.md)
- [`docs/migration/permission-mapping.md`](../../docs/migration/permission-mapping.md)
- [`docs/migration/screen-inventory.md`](../../docs/migration/screen-inventory.md)
- [`docs/migration/screen-mapping.md`](../../docs/migration/screen-mapping.md)
- [`docs/migration/technical-backlog.md`](../../docs/migration/technical-backlog.md)
- [`docs/testing/attendance-regression-plan.md`](../../docs/testing/attendance-regression-plan.md)
- [`src/Controller/EmployeesController.php`](../../src/Controller/EmployeesController.php)
- [`src/Service/AttendanceConfigurationRules.php`](../../src/Service/AttendanceConfigurationRules.php)
- [`src/Service/OptionService.php`](../../src/Service/OptionService.php)
- [`webroot/js/modules/attendance-configuration-fields.js`](../../webroot/js/modules/attendance-configuration-fields.js)
