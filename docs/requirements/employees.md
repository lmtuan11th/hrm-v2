# Employees — Danh sách nhân viên

## Phạm vi

**VERIFIED_FROM_SOURCE**. Template V1 `add`, `edit`, `index`. Bảo toàn tám tab, tìm theo ID danh mục, chọn nhiều nhánh tổ chức, hai chuỗi địa chỉ, whitelist, ID trống thành null, audit legacy và xóa mềm. Ảnh cục bộ chỉ preview. Kiểm quyền theo trường và scope.

Trang riêng, form Full-page theo quy chuẩn Starter. [Nghiệp vụ](../business/employee-profile.md) [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Action, URL và permission V1

| Action | URL qua route V1 | HTTP | Authorization | Nguồn |
| --- | --- | --- | --- | --- |
| `index` | `/employees` | GET theo caller nếu là màn hình/lookup, action chưa khóa method | index | [src/Controller/EmployeesController.php:21](../../../hrm/src/Controller/EmployeesController.php#L21) |
| `getList` | `/employees/get-list` | GET | getList | [src/Controller/EmployeesController.php:43](../../../hrm/src/Controller/EmployeesController.php#L43) |
| `view` | `/employees/view/{id}` | GET | view | [src/Controller/EmployeesController.php:254](../../../hrm/src/Controller/EmployeesController.php#L254) |
| `add` | `/employees/add` | GET, POST | add | [src/Controller/EmployeesController.php:275](../../../hrm/src/Controller/EmployeesController.php#L275) |
| `edit` | `/employees/edit/{id}` | GET, PUT, PATCH, POST | edit | [src/Controller/EmployeesController.php:303](../../../hrm/src/Controller/EmployeesController.php#L303) |
| `delete` | `/employees/delete/{id}` | DELETE | delete | [src/Controller/EmployeesController.php:334](../../../hrm/src/Controller/EmployeesController.php#L334) |
| `getOptions` | `/employees/get-options` | GET | index | [src/Controller/EmployeesController.php:368](../../../hrm/src/Controller/EmployeesController.php#L368) |

Mã quyền trong Policy hoặc Controller `employees.view`, `employees.create`, `employees.edit`, `employees.delete`. [Mapping quyền](../migration/permission-mapping.md)

## Danh sách và thao tác

- **Tìm kiếm** `code`, `employee_name`, `mobile_phone`, `status`, `employee_id`, `location_id`, `position_id`, `job_title_id`, `employee_type_id`, `org_structure_ids`, `org_structure_id`, `date_from`, `date_to`, `date_effective_from`, `date_effective_to`.
- **Cột grid** `actions`, `stt`, `code`, `employee_name`, `org_structure_name`, `location_name`, `position_name`, `job_title_name`, `mobile_phone`, `date_employment`, `status`.
- **Nút** Tìm/reset, thêm/sửa/xóa, hồ sơ và chọn cây tổ chức.
- **Trang con** `add`, `edit`. Thêm/sửa V1 Full-page, dự kiến V2 Full-page.

Trường, loại control, validation, mặc định và tùy chọn của [tám tab](../business/employee-profile.md#tám-tab-hồ-sơ).

## Dữ liệu, validation và associations

- **Bảng** [employees](../migration/database-schema-evidence.md#employees). NEEDS_DATABASE_SCHEMA cho kiểu vật lý, default, nullable, indexes và FK.
- **Audit và cờ lưu trữ** `user_create`, `user_update`, `date_create`, `date_update`, `is_deleted`. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** belongsTo `Ethnics` foreignKey `ethnic_id` L48<br>belongsTo `OrgStructures` foreignKey `org_structure_id`, joinType `LEFT` L52<br>belongsTo `Positions` foreignKey `position_id`, joinType `LEFT` L57<br>belongsTo `JobTitles` foreignKey `job_title_id`, joinType `LEFT` L62<br>belongsTo `LaborForms` foreignKey `labor_form_id`, joinType `LEFT` L67<br>belongsTo `LaborTypes` foreignKey `labor_type_id`, joinType `LEFT` L72<br>belongsTo `Educations` foreignKey `education_id`, joinType `LEFT` L77<br>belongsTo `AttGradeTypes` foreignKey `att_grade_type_id`, joinType `LEFT` L82<br>belongsTo `DirectSupervisors` className `Employees`, foreignKey `direct_supervisor_id`, joinType `LEFT` L87<br>belongsTo `SeniorManagers` className `Employees`, foreignKey `senior_manager_id`, joinType `LEFT` L93<br>belongsTo `TemporaryCountries` className `Countries`, foreignKey `temporary_country_id`, joinType `LEFT` L99<br>belongsTo `TemporaryProvinces` className `Provinces`, foreignKey `temporary_province_id`, joinType `LEFT` L104<br>belongsTo `TemporaryDistricts` className `Districts`, foreignKey `temporary_district_id`, joinType `LEFT` L109<br>belongsTo `TemporaryWards` className `Wards`, foreignKey `temporary_ward_id`, joinType `LEFT` L114<br>belongsTo `PermanentCountries` className `Countries`, foreignKey `permanent_country_id`, joinType `LEFT` L119<br>belongsTo `PermanentProvinces` className `Provinces`, foreignKey `permanent_province_id`, joinType `LEFT` L124<br>belongsTo `PermanentDistricts` className `Districts`, foreignKey `permanent_district_id`, joinType `LEFT` L129<br>belongsTo `PermanentWards` className `Wards`, foreignKey `permanent_ward_id`, joinType `LEFT` L134<br>hasMany `Contracts` foreignKey `employee_id` L140<br>hasMany `AppendixContracts` foreignKey `employee_id` L144<br>hasMany `SignedContracts` className `Contracts`, foreignKey `employee_signed_id` L148<br>hasOne `Users` foreignKey `employee_id` L153.

RulesChecker hoặc rules khai báo tại [src/Model/Table/EmployeesTable.php:692](../../../hrm/src/Model/Table/EmployeesTable.php#L692).

## Quy tắc ghi, transaction và lỗi

Bảo toàn tám tab, tìm theo ID danh mục, chọn nhiều nhánh tổ chức, hai chuỗi địa chỉ, whitelist, ID trống thành null, audit legacy và xóa mềm. Ảnh cục bộ chỉ preview. Kiểm quyền theo trường và scope.

Điểm kiểm dữ liệu `saveEmployee` [src/Controller/EmployeesController.php:429](../../../hrm/src/Controller/EmployeesController.php#L429).

Các điểm gọi transaction/khóa `saveEmployee` [src/Controller/EmployeesController.php:542](../../../hrm/src/Controller/EmployeesController.php#L542) · `saveEmployee` [src/Controller/EmployeesController.php:554](../../../hrm/src/Controller/EmployeesController.php#L554) · `saveEmployee` [src/Controller/EmployeesController.php:565](../../../hrm/src/Controller/EmployeesController.php#L565) · `saveEmployee` [src/Controller/EmployeesController.php:567](../../../hrm/src/Controller/EmployeesController.php#L567).

Status ghi tại nguồn 422 [src/Controller/EmployeesController.php:350](../../../hrm/src/Controller/EmployeesController.php#L350) · 422 [src/Controller/EmployeesController.php:473](../../../hrm/src/Controller/EmployeesController.php#L473) · 422 [src/Controller/EmployeesController.php:499](../../../hrm/src/Controller/EmployeesController.php#L499) · 422 [src/Controller/EmployeesController.php:524](../../../hrm/src/Controller/EmployeesController.php#L524) · 422 [src/Controller/EmployeesController.php:536](../../../hrm/src/Controller/EmployeesController.php#L536) · 422 [src/Controller/EmployeesController.php:560](../../../hrm/src/Controller/EmployeesController.php#L560).

Service liên quan [src/Service/EmployeeAddressValidator.php](../../../hrm/src/Service/EmployeeAddressValidator.php) · [src/Service/EmployeeInputService.php](../../../hrm/src/Service/EmployeeInputService.php) · [src/Service/OptionService.php](../../../hrm/src/Service/OptionService.php) · [src/Service/OrgStructureHierarchyService.php](../../../hrm/src/Service/OrgStructureHierarchyService.php).

## Ca kiểm thử và nghiệm thu

1. Kiểm đa nhánh, nhánh trùng cùng con, danh mục lọc theo ID, status 0 và org_structure_id cũ.
2. Kiểm địa chỉ sai cha, bỏ chọn thành null, field hệ thống bị chặn, checkbox 3 trạng thái và dữ liệu cũ chưa sửa.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Nghiệm thu theo action, dữ liệu và quyền trong tài liệu này, cùng checklist Starter. Có [tests/TestCase/Model/Table/EmployeesTableTest.php](../../../hrm/tests/TestCase/Model/Table/EmployeesTableTest.php) để rà độ phủ, kiểm nội dung trước khi dùng làm bằng chứng. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Controller/EmployeesController.php](../../../hrm/src/Controller/EmployeesController.php) · [src/Policy/EmployeesTablePolicy.php](../../../hrm/src/Policy/EmployeesTablePolicy.php) · [templates/Employees/add.php](../../../hrm/templates/Employees/add.php) · [templates/Employees/edit.php](../../../hrm/templates/Employees/edit.php) · [templates/Employees/index.php](../../../hrm/templates/Employees/index.php) · [templates/element/Employees/form.php](../../../hrm/templates/element/Employees/form.php) · [templates/element/Employees/form_page.php](../../../hrm/templates/element/Employees/form_page.php) · [templates/element/Employees/search.php](../../../hrm/templates/element/Employees/search.php) · [webroot/js/modules/employees-profile.js](../../../hrm/webroot/js/modules/employees-profile.js) · [webroot/js/modules/employees.js](../../../hrm/webroot/js/modules/employees.js) · [src/Model/Table/EmployeesTable.php](../../../hrm/src/Model/Table/EmployeesTable.php) · [src/Model/Entity/Employee.php](../../../hrm/src/Model/Entity/Employee.php) · [tests/Fixture/EmployeesFixture.php](../../../hrm/tests/Fixture/EmployeesFixture.php)
