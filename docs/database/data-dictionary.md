# Từ điển dữ liệu HRM V1 và đích V2

Mỗi mục mô tả ý nghĩa theo source và trỏ tới bảng chi tiết cột từ hrm.sql. Kiểu, signedness, precision/scale, NULL, default, auto-increment, PK, index và comment vật lý được ghi ở bằng chứng từng bảng. Đích reuse giữ Core V1 và toàn bộ dữ liệu tại chỗ. Link DDL Core Starter bên dưới dùng cho đối chiếu Fresh. [Quyết định](../migration/database-reuse-decision.md) [Kiểm kê](../migration/database-table-inventory.md) · [Bằng chứng từng cột](../migration/database-schema-evidence.md)

Ký hiệu common có thể áp dụng khi xuất hiện. id là khóa kỹ thuật theo ORM hoặc DDL, code là mã nghiệp vụ có phạm vi duy nhất riêng, created/modified là mốc hệ thống khi module dùng Timestamp hoặc Controller gán, created_by/modified_by là actor theo module chưa suy ra loại vật lý, is_deleted là cờ xóa mềm với 0/1/NULL theo finder nguồn. Không chuẩn hóa tên legacy như các field địa chỉ, thai kỳ hay Workday.

## users

id là định danh tài khoản. username/email phục vụ đăng nhập và có unique riêng. password lưu hash, full_name dùng hiển thị. is_active quyết định quyền đăng nhập, last_login ghi lần đăng nhập. Đích reuse giữ employee_id nullable unique và dữ liệu liên kết hiện có.

- **Khóa và audit** id. Trường audit/cờ lưu trữ created, modified.
- **Bằng chứng vật lý** 10 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#users) · [hrm.sql:2233](../../data/reference/hrm.sql#L2233) · [DDL Core Starter](../../data/starter_system.sql).
- **Nguồn** [src/Model/Table/UsersTable.php](../../../hrm/src/Model/Table/UsersTable.php) · [src/Model/Entity/User.php](../../../hrm/src/Model/Entity/User.php) · [Users](../requirements/users.md). [src/Command/CreateAdminCommand.php](../../../hrm/src/Command/CreateAdminCommand.php), [Helper V2](../../bin/create-starter-admin.php).

## roles

code định danh nghiệp vụ (ADMIN dùng kiểm quyền), name/description hiển thị, is_active quyết định quyền từ vai trò.

- **Khóa và audit** id. Trường audit/cờ lưu trữ created, modified.
- **Bằng chứng vật lý** 7 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#roles) · [hrm.sql:2056](../../data/reference/hrm.sql#L2056) · [DDL Core Starter](../../data/starter_system.sql).
- **Nguồn** [src/Model/Table/RolesTable.php](../../../hrm/src/Model/Table/RolesTable.php) · [src/Model/Entity/Role.php](../../../hrm/src/Model/Entity/Role.php) · [Roles](../requirements/roles.md). [src/Command/CreateAdminCommand.php](../../../hrm/src/Command/CreateAdminCommand.php), [Helper V2](../../bin/create-starter-admin.php).

## permissions

code định danh quyền của Policy/Controller, module dùng nhóm quyền, name/description diễn giải quyền.

- **Khóa và audit** id. Trường audit/cờ lưu trữ created, modified.
- **Bằng chứng vật lý** 7 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#permissions) · [hrm.sql:1797](../../data/reference/hrm.sql#L1797) · [DDL Core Starter](../../data/starter_system.sql).
- **Nguồn** [src/Model/Table/PermissionsTable.php](../../../hrm/src/Model/Table/PermissionsTable.php) · [src/Model/Entity/Permission.php](../../../hrm/src/Model/Entity/Permission.php) · [Permissions](../requirements/permissions.md).

## user_roles

user_id và role_id tạo cặp gán; created là timestamp liên kết.

- **Khóa và audit** user_id, role_id. Trường audit/cờ lưu trữ created.
- **Bằng chứng vật lý** 3 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#user_roles) · [hrm.sql:2219](../../data/reference/hrm.sql#L2219) · [DDL Core Starter](../../data/starter_system.sql).
- **Nguồn** [src/Model/Table/UserRolesTable.php](../../../hrm/src/Model/Table/UserRolesTable.php) · [src/Model/Entity/UserRole.php](../../../hrm/src/Model/Entity/UserRole.php) · [UserRoles](../requirements/user-roles.md). [src/Command/CreateAdminCommand.php](../../../hrm/src/Command/CreateAdminCommand.php), [Helper V2](../../bin/create-starter-admin.php).

## role_permissions

role_id và permission_id tạo cặp quyền thừa kế; created là mốc thời gian gán.

- **Khóa và audit** role_id, permission_id. Trường audit/cờ lưu trữ created.
- **Bằng chứng vật lý** 3 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#role_permissions) · [hrm.sql:2042](../../data/reference/hrm.sql#L2042) · [DDL Core Starter](../../data/starter_system.sql).
- **Nguồn** [src/Model/Table/RolePermissionsTable.php](../../../hrm/src/Model/Table/RolePermissionsTable.php) · [src/Model/Entity/RolePermission.php](../../../hrm/src/Model/Entity/RolePermission.php) · [RolePermissions](../requirements/role-permissions.md).

## user_permissions

user_id và permission_id tạo cặp ghi đè; is_allowed 0 Deny, 1 Allow; vắng dòng kế thừa role. V1 có INT signed ở cả hai ID, is_allowed DEFAULT 1, created NOT NULL DEFAULT CURRENT_TIMESTAMP, vắng modified và FK. Reuse giữ cấu trúc V1. Kiểu BIGINT UNSIGNED, timestamp nullable và hai FK chỉ thuộc Starter Fresh.

- **Khóa và audit** user_id, permission_id. Trường audit/cờ lưu trữ created.
- **Bằng chứng vật lý** 4 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#user_permissions) · [hrm.sql:2206](../../data/reference/hrm.sql#L2206) · [DDL Core Starter](../../data/starter_system.sql).
- **Nguồn** [src/Model/Table/UserPermissionsTable.php](../../../hrm/src/Model/Table/UserPermissionsTable.php) · [src/Model/Entity/UserPermission.php](../../../hrm/src/Model/Entity/UserPermission.php) · [UserPermissions](../requirements/user-permissions.md).

## sessions

id lưu khóa phiên, data chứa payload phiên, created/modified/expires phục vụ vòng đời phiên. App hiện lưu session theo cấu hình Cake file.

- **Khóa và audit** id. Trường audit/cờ lưu trữ created, modified.
- **Bằng chứng vật lý** [DDL mẫu](../../config/schema/sessions.sql). 
- **Nguồn** [DDL mẫu](../../config/schema/sessions.sql).

## i18n

locale, model, foreign_key và field tạo định danh bản dịch, content là nội dung. Đây là schema mẫu CakePHP.

- **Khóa và audit** id. Chưa ghi nhận field audit theo nguồn.
- **Bằng chứng vật lý** [DDL mẫu](../../config/schema/i18n.sql). 
- **Nguồn** [DDL mẫu](../../config/schema/i18n.sql).

## banks

Dữ liệu của Banks. Các field và vai trò lookup/validation đọc theo đặc tả module. Giữ ID liên kết phía consumer.

- **Ý nghĩa field** `bank_name` nhãn ngân hàng trong lựa chọn tài khoản · `code` mã danh mục. [Nguồn V1](../../../hrm/src/Model/Table/BanksTable.php)
- **Khóa và audit** id. Trường audit/cờ lưu trữ created_by, modified_by, created, modified, is_deleted.
- **Bằng chứng vật lý** 10 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#banks) · [hrm.sql:328](../../data/reference/hrm.sql#L328) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/BanksTable.php](../../../hrm/src/Model/Table/BanksTable.php) · [src/Model/Entity/Bank.php](../../../hrm/src/Model/Entity/Bank.php) · [Banks](../requirements/banks.md).

## countries

Danh mục quốc gia cấp gốc của cascade địa chỉ, giữ ID ở cả thường trú/tạm trú.

- **Khóa và audit** id. Trường audit/cờ lưu trữ created_by, modified_by, created, modified, is_deleted.
- **Bằng chứng vật lý** 14 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#countries) · [hrm.sql:655](../../data/reference/hrm.sql#L655) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/CountriesTable.php](../../../hrm/src/Model/Table/CountriesTable.php) · [src/Model/Entity/Country.php](../../../hrm/src/Model/Entity/Country.php) · [Countries](../requirements/countries.md).

## provinces

country_id là cha khi nạp tỉnh; province_name là nhãn V1. Tỉnh cũng dùng cho nơi sinh/nơi cấp.

- **Khóa và audit** id. Trường audit/cờ lưu trữ created_by, modified_by, created, modified, is_deleted.
- **Bằng chứng vật lý** 15 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#provinces) · [hrm.sql:1904](../../data/reference/hrm.sql#L1904) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/ProvincesTable.php](../../../hrm/src/Model/Table/ProvincesTable.php) · [src/Model/Entity/Province.php](../../../hrm/src/Model/Entity/Province.php) · [Provinces](../requirements/provinces.md).

## districts

province_id là cha khi nạp quận/huyện; district_name là nhãn lookup. Cấp này còn được validator địa chỉ đọc.

- **Khóa và audit** id. Trường audit/cờ lưu trữ created_by, modified_by, created, modified, is_deleted.
- **Bằng chứng vật lý** 13 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#districts) · [hrm.sql:736](../../data/reference/hrm.sql#L736) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/DistrictsTable.php](../../../hrm/src/Model/Table/DistrictsTable.php) · [src/Model/Entity/District.php](../../../hrm/src/Model/Entity/District.php) · [Districts](../requirements/districts.md).

## wards

district_id là cha khi nạp phường/xã; ward_name là nhãn. Giữ tham chiếu địa chỉ lịch sử.

- **Khóa và audit** id. Trường audit/cờ lưu trữ created_by, modified_by, created, modified, is_deleted.
- **Bằng chứng vật lý** 14 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#wards) · [hrm.sql:2255](../../data/reference/hrm.sql#L2255) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/WardsTable.php](../../../hrm/src/Model/Table/WardsTable.php) · [src/Model/Entity/Ward.php](../../../hrm/src/Model/Entity/Ward.php) · [Wards](../requirements/wards.md).

## nationalities

Dữ liệu của Nationalities. Các field và vai trò lookup/validation đọc theo đặc tả module. Giữ ID liên kết phía consumer.

- **Ý nghĩa field** `nationality_name` tên quốc tịch · `code` mã quốc tịch. [Nguồn V1](../../../hrm/src/Model/Table/NationalitiesTable.php)
- **Khóa và audit** id. Trường audit/cờ lưu trữ created_by, modified_by, created, modified, is_deleted.
- **Bằng chứng vật lý** 10 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#nationalities) · [hrm.sql:1579](../../data/reference/hrm.sql#L1579) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/NationalitiesTable.php](../../../hrm/src/Model/Table/NationalitiesTable.php) · [src/Model/Entity/Nationality.php](../../../hrm/src/Model/Entity/Nationality.php) · [Nationalities](../requirements/nationalities.md).

## ethnics

Dữ liệu dân tộc. Các field và vai trò lookup/validation đọc theo đặc tả module. Giữ ID liên kết phía consumer.

- **Ý nghĩa field** `code` mã dân tộc · `name` tên dân tộc · `order_no` thứ tự hiển thị · `description` mô tả. [Nguồn V1](../../../hrm/src/Model/Table/EthnicsTable.php)
- **Khóa và audit** id. Trường audit/cờ lưu trữ created_by, modified_by, created, modified, is_deleted.
- **Bằng chứng vật lý** 10 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#ethnics) · [hrm.sql:1286](../../data/reference/hrm.sql#L1286) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/EthnicsTable.php](../../../hrm/src/Model/Table/EthnicsTable.php) · [src/Model/Entity/Ethnic.php](../../../hrm/src/Model/Entity/Ethnic.php) · [Ethnics](../requirements/ethnics.md).

## religions

Dữ liệu tôn giáo. Các field và vai trò lookup/validation đọc theo đặc tả module. Giữ ID liên kết phía consumer.

- **Ý nghĩa field** `code` Mã · `order_number` Thứ tự · `religion_name` Tên tôn giáo · `description` Ghi chú. [Nguồn V1](../../../hrm/src/Service/EmployeeMasterCatalogConfig.php)
- **Khóa và audit** id. Chưa ghi nhận field audit theo nguồn.
- **Bằng chứng vật lý** 10 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#religions) · [hrm.sql:1970](../../data/reference/hrm.sql#L1970) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/ReligionsTable.php](../../../hrm/src/Model/Table/ReligionsTable.php) · [src/Model/Entity/Religion.php](../../../hrm/src/Model/Entity/Religion.php) · [Religions](../requirements/religions.md).

## graduations

graduation_name là nhãn trình độ tốt nghiệp và cha cho Educations. Hồ sơ chuyên môn cũng tra ID này.

- **Ý nghĩa field** `code` Mã · `order_number` Thứ tự · `graduation_name` Tên trình độ tốt nghiệp · `description` Ghi chú. [Nguồn V1](../../../hrm/src/Service/EmployeeMasterCatalogConfig.php)
- **Khóa và audit** id. Chưa ghi nhận field audit theo nguồn.
- **Bằng chứng vật lý** 10 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#graduations) · [hrm.sql:1325](../../data/reference/hrm.sql#L1325) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/GraduationsTable.php](../../../hrm/src/Model/Table/GraduationsTable.php) · [src/Model/Entity/Graduation.php](../../../hrm/src/Model/Entity/Graduation.php) · [Graduations](../requirements/graduations.md).

## educations

graduation_id lọc theo cấp tốt nghiệp; education_name là tên trình độ học vấn.

- **Ý nghĩa field** `code` Mã · `order_no` Thứ tự · `education_name` Tên trình độ học vấn · `graduation_id` Trình độ tốt nghiệp · `description` Ghi chú. [Nguồn V1](../../../hrm/src/Service/EmployeeMasterCatalogConfig.php)
- **Khóa và audit** id. Chưa ghi nhận field audit theo nguồn.
- **Bằng chứng vật lý** 11 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#educations) · [hrm.sql:933](../../data/reference/hrm.sql#L933) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/EducationsTable.php](../../../hrm/src/Model/Table/EducationsTable.php) · [src/Model/Entity/Education.php](../../../hrm/src/Model/Entity/Education.php) · [Educations](../requirements/educations.md).

## labor_types

Dữ liệu loại lao động. Các field và vai trò lookup/validation đọc theo đặc tả module. Giữ ID liên kết phía consumer.

- **Ý nghĩa field** `code` Mã · `labor_type_name` Tên loại lao động · `description` Ghi chú. [Nguồn V1](../../../hrm/src/Service/EmployeeMasterCatalogConfig.php)
- **Khóa và audit** id. Chưa ghi nhận field audit theo nguồn.
- **Bằng chứng vật lý** 9 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#labor_types) · [hrm.sql:1440](../../data/reference/hrm.sql#L1440) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/LaborTypesTable.php](../../../hrm/src/Model/Table/LaborTypesTable.php) · [src/Model/Entity/LaborType.php](../../../hrm/src/Model/Entity/LaborType.php) · [LaborTypes](../requirements/labor-types.md).

## labor_forms

Dữ liệu hình thức lao động. Các field và vai trò lookup/validation đọc theo đặc tả module. Giữ ID liên kết phía consumer.

- **Ý nghĩa field** `code` Mã · `labor_form_name` Tên hình thức lao động · `job_title_id` Chức danh công việc · `bonus_rate` Tỷ lệ thưởng · `description` Ghi chú. [Nguồn V1](../../../hrm/src/Service/EmployeeMasterCatalogConfig.php)
- **Khóa và audit** id. Chưa ghi nhận field audit theo nguồn.
- **Bằng chứng vật lý** 11 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#labor_forms) · [hrm.sql:1418](../../data/reference/hrm.sql#L1418) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/LaborFormsTable.php](../../../hrm/src/Model/Table/LaborFormsTable.php) · [src/Model/Entity/LaborForm.php](../../../hrm/src/Model/Entity/LaborForm.php) · [LaborForms](../requirements/labor-forms.md).

## reason_resigns

Dữ liệu lý do nghỉ việc. Các field và vai trò lookup/validation đọc theo đặc tả module. Giữ ID liên kết phía consumer.

- **Ý nghĩa field** `code` Mã · `reason_resign_name` Tên lý do nghỉ việc · `description` Ghi chú. [Nguồn V1](../../../hrm/src/Service/EmployeeMasterCatalogConfig.php)
- **Khóa và audit** id. Chưa ghi nhận field audit theo nguồn.
- **Bằng chứng vật lý** 9 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#reason_resigns) · [hrm.sql:1930](../../data/reference/hrm.sql#L1930) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/ReasonResignsTable.php](../../../hrm/src/Model/Table/ReasonResignsTable.php) · [src/Model/Entity/ReasonResign.php](../../../hrm/src/Model/Entity/ReasonResign.php) · [ReasonResigns](../requirements/reason-resigns.md).

## employee_levels

Dữ liệu cấp bậc nhân viên. Các field và vai trò lookup/validation đọc theo đặc tả module. Giữ ID liên kết phía consumer.

- **Ý nghĩa field** `code` Mã · `employee_level_name` Tên cấp bậc nhân viên · `description` Ghi chú · `salary_range_from` Mức lương từ · `salary_range_to` Mức lương đến · `bonus_rate` Tỷ lệ thưởng. [Nguồn V1](../../../hrm/src/Service/EmployeeMasterCatalogConfig.php)
- **Khóa và audit** id. Chưa ghi nhận field audit theo nguồn.
- **Bằng chứng vật lý** 12 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#employee_levels) · [hrm.sql:1094](../../data/reference/hrm.sql#L1094) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/EmployeeLevelsTable.php](../../../hrm/src/Model/Table/EmployeeLevelsTable.php) · [src/Model/Entity/EmployeeLevel.php](../../../hrm/src/Model/Entity/EmployeeLevel.php) · [EmployeeLevels](../requirements/employee-levels.md).

## employee_groups

Dữ liệu nhóm nhân viên. Các field và vai trò lookup/validation đọc theo đặc tả module. Giữ ID liên kết phía consumer.

- **Ý nghĩa field** `code` Mã · `employee_group_name` Tên nhóm nhân viên · `description` Ghi chú. [Nguồn V1](../../../hrm/src/Service/EmployeeMasterCatalogConfig.php)
- **Khóa và audit** id. Chưa ghi nhận field audit theo nguồn.
- **Bằng chứng vật lý** 9 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#employee_groups) · [hrm.sql:1075](../../data/reference/hrm.sql#L1075) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/EmployeeGroupsTable.php](../../../hrm/src/Model/Table/EmployeeGroupsTable.php) · [src/Model/Entity/EmployeeGroup.php](../../../hrm/src/Model/Entity/EmployeeGroup.php) · [EmployeeGroups](../requirements/employee-groups.md).

## employee_types

Dữ liệu loại nhân viên. Các field và vai trò lookup/validation đọc theo đặc tả module. Giữ ID liên kết phía consumer.

- **Ý nghĩa field** `code` Mã · `employee_type_name` Tên loại nhân viên · `bonus_rate` Tỷ lệ thưởng · `description` Ghi chú. [Nguồn V1](../../../hrm/src/Service/EmployeeMasterCatalogConfig.php)
- **Khóa và audit** id. Chưa ghi nhận field audit theo nguồn.
- **Bằng chứng vật lý** 10 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#employee_types) · [hrm.sql:1142](../../data/reference/hrm.sql#L1142) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/EmployeeTypesTable.php](../../../hrm/src/Model/Table/EmployeeTypesTable.php) · [src/Model/Entity/EmployeeType.php](../../../hrm/src/Model/Entity/EmployeeType.php) · [EmployeeTypes](../requirements/employee-types.md).

## regions

Dữ liệu vùng. Các field và vai trò lookup/validation đọc theo đặc tả module. Giữ ID liên kết phía consumer.

- **Ý nghĩa field** `code` Mã vùng · `region_name` Tên vùng · `order_number` Thứ tự · `description` Mô tả, ghi chú. [Nguồn V1](../../../hrm/src/Service/EmployeeMasterCatalogConfig.php)
- **Khóa và audit** id. Chưa ghi nhận field audit theo nguồn.
- **Bằng chứng vật lý** 10 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#regions) · [hrm.sql:1949](../../data/reference/hrm.sql#L1949) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/RegionsTable.php](../../../hrm/src/Model/Table/RegionsTable.php) · [src/Model/Entity/Region.php](../../../hrm/src/Model/Entity/Region.php) · [Regions](../requirements/regions.md).

## reward_types

Dữ liệu loại khen thưởng. Các field và vai trò lookup/validation đọc theo đặc tả module. Giữ ID liên kết phía consumer.

- **Ý nghĩa field** `code` mã loại khen thưởng · `reward_type_name` tên loại khen thưởng. [Nguồn V1](../../../hrm/src/Model/Table/RewardTypesTable.php)
- **Khóa và audit** id. Trường audit/cờ lưu trữ created_by, modified_by, created, modified, is_deleted.
- **Bằng chứng vật lý** 9 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#reward_types) · [hrm.sql:1991](../../data/reference/hrm.sql#L1991) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/RewardTypesTable.php](../../../hrm/src/Model/Table/RewardTypesTable.php) · [src/Model/Entity/RewardType.php](../../../hrm/src/Model/Entity/RewardType.php) · [RewardTypes](../requirements/reward-types.md).

## discipline_types

Dữ liệu loại kỷ luật. Các field và vai trò lookup/validation đọc theo đặc tả module. Giữ ID liên kết phía consumer.

- **Ý nghĩa field** `code` mã loại kỷ luật · `discipline_type_name` tên loại kỷ luật. [Nguồn V1](../../../hrm/src/Model/Table/DisciplineTypesTable.php)
- **Khóa và audit** id. Trường audit/cờ lưu trữ created_by, modified_by, created, modified, is_deleted.
- **Bằng chứng vật lý** 9 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#discipline_types) · [hrm.sql:679](../../data/reference/hrm.sql#L679) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/DisciplineTypesTable.php](../../../hrm/src/Model/Table/DisciplineTypesTable.php) · [src/Model/Entity/DisciplineType.php](../../../hrm/src/Model/Entity/DisciplineType.php) · [DisciplineTypes](../requirements/discipline-types.md).

## fault_types

Dữ liệu loại vi phạm. Các field và vai trò lookup/validation đọc theo đặc tả module. Giữ ID liên kết phía consumer.

- **Ý nghĩa field** `code` mã loại vi phạm · `fault_type_name` tên loại vi phạm. [Nguồn V1](../../../hrm/src/Model/Table/FaultTypesTable.php)
- **Khóa và audit** id. Trường audit/cờ lưu trữ created_by, modified_by, created, modified, is_deleted.
- **Bằng chứng vật lý** 9 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#fault_types) · [hrm.sql:1306](../../data/reference/hrm.sql#L1306) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/FaultTypesTable.php](../../../hrm/src/Model/Table/FaultTypesTable.php) · [src/Model/Entity/FaultType.php](../../../hrm/src/Model/Entity/FaultType.php) · [FaultTypes](../requirements/fault-types.md).

## demo_categories

code và name là mã/tên, order_no là thứ tự, is_active là trạng thái, is_deleted dùng finder, created_by/modified_by lấy actor server. id là định danh của mẫu CRUD, độc lập với catalog nghiệp vụ.

- **Khóa và audit** id. Trường audit/cờ lưu trữ created_by, modified_by, created, modified, is_deleted.
- **Bằng chứng vật lý** [Demo DDL](../../data/demo_categories.sql). 
- **Nguồn** [DemoCategoriesTable](../../src/Model/Table/DemoCategoriesTable.php) · [DDL](../../data/demo_categories.sql).

## org_structures

parent_id tạo cây, org_structure_name đặt tên đơn vị, manager_id/senior_manager_id trỏ hồ sơ quản lý. province_id/district_id/ward_id là địa chỉ, company_id/location_id là lookup cấu hình. date_start/date_end là hai mốc hiệu lực được form và service kiểm. Root, cấp/thứ tự và metadata cây chỉ lấy theo DDL thật.

- **Ý nghĩa field** `code` Mã · `org_structure_name` Tên đơn vị tổ chức · `org_structure_name_en` Tên tiếng Anh · `parent_id` Đơn vị cấp trên · `org_structure_level` Cấp tổ chức · `order_number` Thứ tự hiển thị · `description` Ghi chú · `manager_id` Quản lý đơn vị · `senior_manager_id` Quản lý cấp cao · `region_id` Vùng hoạt động · `province_id` Tỉnh thành · `district_id` Quận huyện · `ward_id` Phường xã · `address` Địa chỉ · `location_id` Địa điểm làm việc · `company_id` Công ty · `headcount_plan` Biên chế dự kiến · `date_start` Ngày bắt đầu · `date_end` Ngày kết thúc. [Nguồn V1](../../../hrm/src/Service/AttendanceCatalogConfig.php)
- **Khóa và audit** id. Chưa ghi nhận field audit theo nguồn.
- **Bằng chứng vật lý** 25 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#org_structures) · [hrm.sql:1637](../../data/reference/hrm.sql#L1637) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/OrgStructuresTable.php](../../../hrm/src/Model/Table/OrgStructuresTable.php) · [src/Model/Entity/OrgStructure.php](../../../hrm/src/Model/Entity/OrgStructure.php) · [OrgStructures](../requirements/org-structures.md).

## cost_centers

Dữ liệu của CostCenters. Các field và vai trò lookup/validation đọc theo đặc tả module. Giữ ID liên kết phía consumer.

- **Ý nghĩa field** `cost_center_name` nhãn trung tâm chi phí · `code` mã trung tâm. [Nguồn V1](../../../hrm/src/Model/Table/CostCentersTable.php)
- **Khóa và audit** id. Trường audit/cờ lưu trữ created_by, modified_by, created, modified, is_deleted.
- **Bằng chứng vật lý** 10 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#cost_centers) · [hrm.sql:634](../../data/reference/hrm.sql#L634) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/CostCentersTable.php](../../../hrm/src/Model/Table/CostCentersTable.php) · [src/Model/Entity/CostCenter.php](../../../hrm/src/Model/Entity/CostCenter.php) · [CostCenters](../requirements/cost-centers.md).

## locations

Dữ liệu của Locations. Các field và vai trò lookup/validation đọc theo đặc tả module. Giữ ID liên kết phía consumer.

- **Ý nghĩa field** `location_name` nhãn địa điểm làm việc · `code` mã địa điểm. [Nguồn V1](../../../hrm/src/Model/Table/LocationsTable.php)
- **Khóa và audit** id. Trường audit/cờ lưu trữ created_by, modified_by, created, modified, is_deleted.
- **Bằng chứng vật lý** 15 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#locations) · [hrm.sql:1527](../../data/reference/hrm.sql#L1527) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/LocationsTable.php](../../../hrm/src/Model/Table/LocationsTable.php) · [src/Model/Entity/Location.php](../../../hrm/src/Model/Entity/Location.php) · [Locations](../requirements/locations.md).

## positions

position_name là nhãn vị trí. Giữ quan hệ ngạch/bậc, kiểu phương thức công và tham chiếu chức danh.

- **Ý nghĩa field** `code` Mã · `position_name` Tên vị trí công việc · `position_name_en` Tên vị trí tiếng Anh · `position_name_ins` Tên vị trí BHXH · `description` Ghi chú · `annual_leave_days` Số ngày phép năm · `is_sign_nda` Yêu cầu ký bảo mật (NDA) · `att_grade_type_id` Phương thức tính công · `payroll_group_id` Nhóm tính lương · `salary_rank_id` Ngạch lương · `salary_rank_detail_id` Bậc lương. [Nguồn V1](../../../hrm/src/Service/EmployeeMasterCatalogConfig.php)
- **Khóa và audit** id. Chưa ghi nhận field audit theo nguồn.
- **Bằng chứng vật lý** 17 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#positions) · [hrm.sql:1814](../../data/reference/hrm.sql#L1814) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/PositionsTable.php](../../../hrm/src/Model/Table/PositionsTable.php) · [src/Model/Entity/Position.php](../../../hrm/src/Model/Entity/Position.php) · [Positions](../requirements/positions.md).

## job_titles

position_id xác định vị trí cha, job_title_name là tên dùng dropdown. Nhân viên và cấu hình lao động dùng ID.

- **Ý nghĩa field** `code` Mã · `job_title_name` Tên chức danh công việc · `job_title_name_en` Tên chức danh tiếng Anh · `job_title_name_ins` Tên chức danh BHXH · `position_id` Vị trí công việc · `employee_type_id` Loại nhân viên · `employee_group_id` Nhóm nhân viên · `employee_level_id` Cấp bậc nhân viên · `labor_form_id` Hình thức lao động · `labor_type_id` Loại lao động · `payroll_table_id` Bảng lương · `payroll_group_id` Nhóm tính lương · `cost_center_id` Trung tâm chi phí · `att_grade_type_id` Phương thức tính công · `annual_leave_days` Số ngày phép năm · `bonus_rate` Tỷ lệ thưởng · `max_ins_accident` Mức bảo hiểm tai nạn tối đa · `color_type` Kiểu màu · `style` Kiểu hiển thị · `is_assign_uniform` Cấp đồng phục · `probation_days` Số ngày thử việc · `headcount` Biên chế dự kiến · `description` Ghi chú. [Nguồn V1](../../../hrm/src/Service/EmployeeMasterCatalogConfig.php)
- **Khóa và audit** id. Chưa ghi nhận field audit theo nguồn.
- **Bằng chứng vật lý** 29 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#job_titles) · [hrm.sql:1369](../../data/reference/hrm.sql#L1369) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/JobTitlesTable.php](../../../hrm/src/Model/Table/JobTitlesTable.php) · [src/Model/Entity/JobTitle.php](../../../hrm/src/Model/Entity/JobTitle.php) · [JobTitles](../requirements/job-titles.md).

## work_histories

employee_id và org_structure_id mô tả tổ chức của nhân viên theo date_effective. date_expiry có nhánh lọc khi kiểm phạm vi Duty. att_grade_type_id, vị trí/chức danh, nhóm lương, cấp/loại là các giá trị lịch sử. Attendance header gắn work_history_id theo mốc kỳ. Chưa thấy writer V1.

- **Khóa và audit** id. Trường audit/cờ lưu trữ created_by, modified_by, created, modified, is_deleted.
- **Bằng chứng vật lý** 31 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#work_histories) · [hrm.sql:2279](../../data/reference/hrm.sql#L2279) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/WorkHistoriesTable.php](../../../hrm/src/Model/Table/WorkHistoriesTable.php) · [src/Model/Entity/WorkHistory.php](../../../hrm/src/Model/Entity/WorkHistory.php) · [WorkHistories](../requirements/work-histories.md). [src/Command/AnalyseWorkdaysCommand.php:39](../../../hrm/src/Command/AnalyseWorkdaysCommand.php#L39), [src/Command/CalculateAttendancesCommand.php:38](../../../hrm/src/Command/CalculateAttendancesCommand.php#L38).

## departments

OptionService dùng alias Departments/name. Vắng trong dump. Chưa xác minh bảng vật lý và module tiêu thụ.

- **Khóa và audit** —. Chưa ghi nhận field audit theo nguồn.
- **Bằng chứng vật lý** NEEDS_REVIEW, chờ xác minh tên/schema. 
- **Nguồn** [src/Service/OptionService.php](../../../hrm/src/Service/OptionService.php).

## companies

OptionService dùng Companies/company_name và ORM OrgStructures.company_id. Bảng vật lý companies có 21 cột, PK INT UNSIGNED. Cần xác nhận nguồn danh mục và quan hệ insurance_unit_id trước port lookup.

- **Khóa và audit** —. Chưa ghi nhận field audit theo nguồn.
- **Bằng chứng vật lý** 21 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#companies) · [hrm.sql:517](../../data/reference/hrm.sql#L517) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Service/OptionService.php](../../../hrm/src/Service/OptionService.php).

## employees

id định danh hồ sơ, đơn vị và vị trí qua org_structure_id, location_id, position_id và job_title_id. code dùng lưu/tra cứu và kiểm mã trên dòng hiện hành. employee_name là tên hồ sơ. card_code dùng dữ liệu thẻ công. temporary_* và permanent_* là hai chuỗi country/province/district/ward độc lập. date_effective, date_employment và date_quit có nghĩa riêng. Các mốc date_create/date_update là audit của Employees, khác với mốc nhân sự. Các trường CMND/hộ chiếu, thuế, bảo hiểm, sức khỏe và liên hệ có scope dữ liệu nhạy cảm. password legacy bị chặn ghi qua EmployeeInputService. Tài khoản đăng nhập nằm trong Users.

- **Khóa và audit** id. Trường audit/cờ lưu trữ user_create, user_update, date_create, date_update, is_deleted.
- **Bằng chứng vật lý** 116 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#employees) · [hrm.sql:1162](../../data/reference/hrm.sql#L1162) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/EmployeesTable.php](../../../hrm/src/Model/Table/EmployeesTable.php) · [src/Model/Entity/Employee.php](../../../hrm/src/Model/Entity/Employee.php) · [Employees](../requirements/employees.md). [src/Command/AnalyseWorkdaysCommand.php:39](../../../hrm/src/Command/AnalyseWorkdaysCommand.php#L39), [src/Command/CalculateAttendancesCommand.php:38](../../../hrm/src/Command/CalculateAttendancesCommand.php#L38).

## candidates

Nguồn ứng viên có quan hệ danh mục và được Employees.candidate_id dùng; quy trình tuyển dụng/writer cần xác nhận.

- **Khóa và audit** id. Trường audit/cờ lưu trữ modified_by, created_by, created, modified, is_deleted.
- **Bằng chứng vật lý** 58 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#candidates) · [hrm.sql:443](../../data/reference/hrm.sql#L443) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/CandidatesTable.php](../../../hrm/src/Model/Table/CandidatesTable.php) · [src/Model/Entity/Candidate.php](../../../hrm/src/Model/Entity/Candidate.php) · [Candidates](../requirements/candidates.md).

## document_requests

Danh mục loại yêu cầu được EmployeeDocumentRequests tham chiếu, khác vai trò với hồ sơ bản ghi của từng nhân viên.

- **Khóa và audit** id. Trường audit/cờ lưu trữ created_by, modified_by, created, modified, is_deleted.
- **Bằng chứng vật lý** 10 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#document_requests) · [hrm.sql:759](../../data/reference/hrm.sql#L759) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/DocumentRequestsTable.php](../../../hrm/src/Model/Table/DocumentRequestsTable.php) · [src/Model/Entity/DocumentRequest.php](../../../hrm/src/Model/Entity/DocumentRequest.php) · [DocumentRequests](../requirements/document-requests.md).

## documents

Cây danh mục documents có parent_id. Quan hệ với từng yêu cầu giấy tờ cần xác nhận trước gộp hoặc thay schema.

- **Khóa và audit** id. Trường audit/cờ lưu trữ created_by, modified_by, created, modified, is_deleted.
- **Bằng chứng vật lý** 12 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#documents) · [hrm.sql:780](../../data/reference/hrm.sql#L780) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/DocumentsTable.php](../../../hrm/src/Model/Table/DocumentsTable.php) · [src/Model/Entity/Document.php](../../../hrm/src/Model/Entity/Document.php) · [Documents](../requirements/documents.md).

## employee_document_requests

employee_id và document_request_id nối hồ sơ với loại yêu cầu; dữ liệu chi tiết theo Service hồ sơ. Thẩm quyền và đính kèm giữ theo source.

- **Khóa và audit** id. Trường audit/cờ lưu trữ is_deleted, created, modified, created_by, modified_by.
- **Bằng chứng vật lý** 11 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#employee_document_requests) · [hrm.sql:1023](../../data/reference/hrm.sql#L1023) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/EmployeeDocumentRequestsTable.php](../../../hrm/src/Model/Table/EmployeeDocumentRequestsTable.php) · [src/Model/Entity/EmployeeDocumentRequest.php](../../../hrm/src/Model/Entity/EmployeeDocumentRequest.php) · [EmployeeDocumentRequests](../requirements/employee-document-requests.md).

## contracts

contract_no là số được kiểm trùng trên bản ghi còn hiệu lực, code là mã hồ sơ. employee_id và employee_signed_id là đối tượng và người ký. date_signed/date_start/date_end có nghĩa khác nhau. contract_type_id và work_history_id phụ thuộc theo nhân viên. salary_rank_id/salary_rank_detail_id là ngạch/bậc. basic_salary, insurance_salary và allowance_value1…9 lưu dạng VARCHAR(100). personal_rate là DECIMAL(12,4). Giữ nguyên kiểu nguồn. Các currency ID là loại tiền tương ứng, chưa có DDL currency.

- **Khóa và audit** id. Trường audit/cờ lưu trữ created_by, modified_by, created, modified, is_deleted.
- **Bằng chứng vật lý** 43 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#contracts) · [hrm.sql:577](../../data/reference/hrm.sql#L577) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/ContractsTable.php](../../../hrm/src/Model/Table/ContractsTable.php) · [src/Model/Entity/Contract.php](../../../hrm/src/Model/Entity/Contract.php) · [Contracts](../requirements/contracts.md).

## appendix_contracts

contract_id định danh hợp đồng cha. employee_id lấy từ cha. appendix_contract_type_id là loại. date_effect và date_end là mốc hiệu lực/kết thúc, date_signed là ngày ký. salary_rank_detail_id phải thuộc salary_rank_id. Các nhóm tiền/phụ cấp vẫn dùng VARCHAR(100) và personal_rate DECIMAL(12,4), độc lập với số hợp đồng cha. Xóa cha bị chặn khi còn phụ lục hiện hành.

- **Khóa và audit** id. Trường audit/cờ lưu trữ created_by, modified_by, created, modified, is_deleted.
- **Bằng chứng vật lý** 42 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#appendix_contracts) · [hrm.sql:43](../../data/reference/hrm.sql#L43) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/AppendixContractsTable.php](../../../hrm/src/Model/Table/AppendixContractsTable.php) · [src/Model/Entity/AppendixContract.php](../../../hrm/src/Model/Entity/AppendixContract.php) · [AppendixContracts](../requirements/appendix-contracts.md).

## contract_types

Dữ liệu của ContractTypes. Các field và vai trò lookup/validation đọc theo đặc tả module. Giữ ID liên kết phía consumer.

- **Ý nghĩa field** `contract_type_name` nhãn loại hợp đồng · `code` mã loại hợp đồng. [Nguồn V1](../../../hrm/src/Model/Table/ContractTypesTable.php)
- **Khóa và audit** id. Trường audit/cờ lưu trữ created_by, modified_by, created, modified, is_deleted.
- **Bằng chứng vật lý** 17 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#contract_types) · [hrm.sql:550](../../data/reference/hrm.sql#L550) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/ContractTypesTable.php](../../../hrm/src/Model/Table/ContractTypesTable.php) · [src/Model/Entity/ContractType.php](../../../hrm/src/Model/Entity/ContractType.php) · [ContractTypes](../requirements/contract-types.md).

## app_contract_types

Dữ liệu của AppContractTypes. Các field và vai trò lookup/validation đọc theo đặc tả module. Giữ ID liên kết phía consumer.

- **Ý nghĩa field** `app_contract_type_name` nhãn loại phụ lục · `code` mã loại phụ lục. [Nguồn V1](../../../hrm/src/Model/Table/AppContractTypesTable.php)
- **Khóa và audit** id. Trường audit/cờ lưu trữ created_by, modified_by, created, modified, is_deleted.
- **Bằng chứng vật lý** 10 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#app_contract_types) · [hrm.sql:24](../../data/reference/hrm.sql#L24) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/AppContractTypesTable.php](../../../hrm/src/Model/Table/AppContractTypesTable.php) · [src/Model/Entity/AppContractType.php](../../../hrm/src/Model/Entity/AppContractType.php) · [AppContractTypes](../requirements/app-contract-types.md).

## currencies

Contracts/AppendixContracts có các field tiền tệ, OptionService dùng alias Currencies/currency_name. Vắng trong dump. Cần xác minh catalog tiền tệ và dữ liệu mã trước khi chuyển lookup.

- **Khóa và audit** —. Chưa ghi nhận field audit theo nguồn.
- **Bằng chứng vật lý** NEEDS_REVIEW, chờ xác minh tên/schema. 
- **Nguồn** [src/Service/OptionService.php](../../../hrm/src/Service/OptionService.php).

## employee_bank_accounts

employee_id là chủ hồ sơ. bank_id_1/bank_id_2 liên kết hai ngân hàng; các nhóm tài khoản, chi nhánh, tên, IBAN/SWIFT/sort code và ngày hết hạn giữ đúng field. is_transfer/is_cash là hai cờ trả tiền.

- **Khóa và audit** id. Trường audit/cờ lưu trữ is_deleted, created_by, modified_by, created, modified.
- **Bằng chứng vật lý** 27 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#employee_bank_accounts) · [hrm.sql:955](../../data/reference/hrm.sql#L955) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/EmployeeBankAccountsTable.php](../../../hrm/src/Model/Table/EmployeeBankAccountsTable.php) · [src/Model/Entity/EmployeeBankAccount.php](../../../hrm/src/Model/Entity/EmployeeBankAccount.php) · [EmployeeBankAccounts](../requirements/employee-bank-accounts.md).

## employee_certificates

employee_id và mã chứng chỉ, speciality, nơi cấp, date_issue/date_expired và is_practicing mô tả chứng chỉ.

- **Khóa và audit** id. Trường audit/cờ lưu trữ is_deleted, created_by, modified_by, created, modified.
- **Bằng chứng vật lý** 14 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#employee_certificates) · [hrm.sql:997](../../data/reference/hrm.sql#L997) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/EmployeeCertificatesTable.php](../../../hrm/src/Model/Table/EmployeeCertificatesTable.php) · [src/Model/Entity/EmployeeCertificate.php](../../../hrm/src/Model/Entity/EmployeeCertificate.php) · [EmployeeCertificates](../requirements/employee-certificates.md).

## employee_qualifications

employee_id và graduation_id chỉ hồ sơ nhân viên và mức tốt nghiệp. Các field bằng cấp/đơn vị/hiệu lực giữ theo tên nguồn.

- **Khóa và audit** id. Trường audit/cờ lưu trữ is_deleted, created_by, modified_by, created, modified.
- **Bằng chứng vật lý** 14 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#employee_qualifications) · [hrm.sql:1116](../../data/reference/hrm.sql#L1116) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/EmployeeQualificationsTable.php](../../../hrm/src/Model/Table/EmployeeQualificationsTable.php) · [src/Model/Entity/EmployeeQualification.php](../../../hrm/src/Model/Entity/EmployeeQualification.php) · [EmployeeQualifications](../requirements/employee-qualifications.md).

## rewards

employee_id, reward_type_id và người ký liên kết quyết định. Mã/số quyết định, mốc ký/hiệu lực và tệp có xử lý riêng trong Controller.

- **Khóa và audit** id. Trường audit/cờ lưu trữ created_by, modified_by, created, modified, is_deleted.
- **Bằng chứng vật lý** 19 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#rewards) · [hrm.sql:2010](../../data/reference/hrm.sql#L2010) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/RewardsTable.php](../../../hrm/src/Model/Table/RewardsTable.php) · [src/Model/Entity/Reward.php](../../../hrm/src/Model/Entity/Reward.php) · [Rewards](../requirements/rewards.md).

## disciplines

employee_id và danh mục loại kỷ luật/vi phạm giữ ý nghĩa quyết định; người ký, thời gian, số quyết định và tệp có nhánh riêng.

- **Khóa và audit** id. Trường audit/cờ lưu trữ created_by, modified_by, created, modified, is_deleted.
- **Bằng chứng vật lý** 23 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#disciplines) · [hrm.sql:698](../../data/reference/hrm.sql#L698) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/DisciplinesTable.php](../../../hrm/src/Model/Table/DisciplinesTable.php) · [src/Model/Entity/Discipline.php](../../../hrm/src/Model/Entity/Discipline.php) · [Disciplines](../requirements/disciplines.md).

## business_trips

employee_id và date_start_actual/date_end_actual liên kết giai đoạn công tác thực tế. Engine chỉ lấy Approved, phạm vi theo nhân viên. Các bảng đi cùng/chi phí là quan hệ ORM cần giữ.

- **Khóa và audit** id. Trường audit/cờ lưu trữ created_by, modified_by, created, modified, is_deleted.
- **Bằng chứng vật lý** 33 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#business_trips) · [hrm.sql:398](../../data/reference/hrm.sql#L398) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/BusinessTripsTable.php](../../../hrm/src/Model/Table/BusinessTripsTable.php) · [src/Model/Entity/BusinessTrip.php](../../../hrm/src/Model/Entity/BusinessTrip.php) · [BusinessTrips](../requirements/business-trips.md). [src/Command/AnalyseWorkdaysCommand.php:39](../../../hrm/src/Command/AnalyseWorkdaysCommand.php#L39), [src/Command/CalculateAttendancesCommand.php:38](../../../hrm/src/Command/CalculateAttendancesCommand.php#L38).

## business_trip_employees

Bảng thành phần nhân viên đi công tác theo association. Xác định đúng parent, số lượng và phạm vi trước nhập, vì engine hiện đọc BusinessTrips.employee_id.

- **Khóa và audit** id. Trường audit/cờ lưu trữ created_by, modified_by, created, modified, is_deleted.
- **Bằng chứng vật lý** 15 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#business_trip_employees) · [hrm.sql:372](../../data/reference/hrm.sql#L372) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/BusinessTripEmployeesTable.php](../../../hrm/src/Model/Table/BusinessTripEmployeesTable.php) · [src/Model/Entity/BusinessTripEmployee.php](../../../hrm/src/Model/Entity/BusinessTripEmployee.php) · [BusinessTripEmployees](../requirements/business-trip-employees.md).

## business_trip_costs

Bảng thành phần chi phí theo lần công tác. Giữ kiểu tiền và quan hệ cha từ nguồn, chờ xác minh writer và precision.

- **Khóa và audit** id. Trường audit/cờ lưu trữ created_by, modified_by, created, modified, is_deleted.
- **Bằng chứng vật lý** 14 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#business_trip_costs) · [hrm.sql:348](../../data/reference/hrm.sql#L348) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/BusinessTripCostsTable.php](../../../hrm/src/Model/Table/BusinessTripCostsTable.php) · [src/Model/Entity/BusinessTripCost.php](../../../hrm/src/Model/Entity/BusinessTripCost.php) · [BusinessTripCosts](../requirements/business-trip-costs.md).

## shifts

time_start/time_end định vị ca, break_time_* và night_shift_* là khung nghỉ/đêm. before_hours/after_hours giới hạn cửa quẹt; work_hours/paid_hours là giờ ca và giờ trả. Các cờ thai kỳ/nửa ca có consumer trong Workday.

- **Ý nghĩa field** `code` Mã · `statistic_code` Mã thống kê ca làm việc · `shift_name` Tên ca · `work_hours` Giờ làm · `paid_hours` Giờ được tính công · `description` Ghi chú · `time_start` Bắt đầu ca · `time_end` Kết thúc ca · `before_hours` Giờ nhận log trước ca · `after_hours` Giờ nhận log sau ca · `break_time_start` Bắt đầu nghỉ giữa ca · `break_time_end` Kết thúc nghỉ giữa ca · `is_night_shift` Đánh dấu ca đêm: 1 có, 0 không · `night_shift_start` Bắt đầu khung đêm · `night_shift_end` Kết thúc khung đêm · `first_half_as_full` Cờ quy đổi nửa ca đầu thành công đủ, cần xác nhận nghiệp vụ · `color_shift` Mã màu hiển thị của ca · `pregnancy_type` Mã loại áp dụng cho thai sản, cần xác nhận danh mục · `pregnancy_priority` Cờ ưu tiên thai sản. [Nguồn V1](../../../hrm/src/Service/AttendanceCatalogConfig.php)
- **Khóa và audit** id. Chưa ghi nhận field audit theo nguồn.
- **Bằng chứng vật lý** 25 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#shifts) · [hrm.sql:2170](../../data/reference/hrm.sql#L2170) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/ShiftsTable.php](../../../hrm/src/Model/Table/ShiftsTable.php) · [src/Model/Entity/Shift.php](../../../hrm/src/Model/Entity/Shift.php) · [Shifts](../requirements/shifts.md). [src/Command/AnalyseWorkdaysCommand.php:39](../../../hrm/src/Command/AnalyseWorkdaysCommand.php#L39), [src/Command/CalculateAttendancesCommand.php:38](../../../hrm/src/Command/CalculateAttendancesCommand.php#L38).

## att_grade_types

w_from/w_end, l_from/l_end, ot_from/ot_end đặt ba kỳ. tracking_method_type và method_count_type chọn nhánh. std_work_day và các formula phục vụ công chuẩn/làm tròn. miss_in_out_leave_id/business_leave_id/holiday_leave_id/pregnant_leave_id trỏ loại phép tự động.

- **Ý nghĩa field** `code` Mã · `att_grade_name` Tên phương thức · `description` Ghi chú · `std_work_day` Biểu thức số công chuẩn · `w_from` Ngày bắt đầu kỳ công · `w_end` Ngày kết thúc kỳ công · `ot_from` Ngày bắt đầu kỳ tăng ca · `ot_end` Ngày kết thúc kỳ tăng ca · `l_from` Ngày bắt đầu kỳ phép · `l_end` Ngày kết thúc kỳ phép · `w_closed` Ngày chốt công · `w_deposit` Ngày tạm tính công · `method_count_type` Cách tính công · `min_work_day` Số công tối thiểu theo cấu hình · `tracking_method_type` Phương thức ghi nhận công · `is_overtime` Cờ cho phép hoặc áp dụng tăng ca · `annual_leave_on_year` Số ngày phép năm theo cấu hình · `annual_seniority_year` Mốc thâm niên tính phép năm theo cấu hình · `annual_seniority_type` Mã quy tắc hoặc loại thâm niên tính phép · `annual_leave_formula` Công thức phép năm · `is_annual_probation` Cờ áp dụng phép năm trong thử việc · `annual_is_advance` Cờ cho phép ứng trước phép năm · `annual_advance_no` Số ngày phép được ứng trước theo cấu hình · `shift_monday_id` Ca Thứ Hai · `shift_tuesday_id` Ca Thứ Ba · `shift_wednesday_id` Ca Thứ Tư · `shift_thursday_id` Ca Thứ Năm · `shift_friday_id` Ca Thứ Sáu · `shift_saturday_id` Ca Thứ Bảy · `shift_sunday_id` Ca Chủ nhật · `late_min_formular` Công thức đi trễ · `early_min_formular` Công thức về sớm · `night_shift_formular` Công thức ca đêm · `miss_in_out_leave_id` Phép khi thiếu IN/OUT · `pregnant_leave_id` Loại nghỉ thai sản · `business_leave_id` Loại nghỉ công tác · `holiday_leave_id` Loại nghỉ ngày lễ. [Nguồn V1](../../../hrm/src/Service/AttendanceCatalogConfig.php)
- **Khóa và audit** id. Chưa ghi nhận field audit theo nguồn.
- **Bằng chứng vật lý** 43 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#att_grade_types) · [hrm.sql:97](../../data/reference/hrm.sql#L97) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/AttGradeTypesTable.php](../../../hrm/src/Model/Table/AttGradeTypesTable.php) · [src/Model/Entity/AttGradeType.php](../../../hrm/src/Model/Entity/AttGradeType.php) · [AttGradeTypes](../requirements/att-grade-types.md). [src/Command/AnalyseWorkdaysCommand.php:39](../../../hrm/src/Command/AnalyseWorkdaysCommand.php#L39), [src/Command/CalculateAttendancesCommand.php:38](../../../hrm/src/Command/CalculateAttendancesCommand.php#L38).

## att_grades

employee_id và att_grade_type_id gắn phương thức tại date_effective; rule trùng xét cặp nhân viên/ngày ở service. Cách chọn theo ngày và kỳ không đồng nhất.

- **Ý nghĩa field** `code` Mã · `employee_id` Nhân viên · `att_grade_type_id` Phương thức tính công · `date_effective` Ngày có hiệu lực · `description` Ghi chú. [Nguồn V1](../../../hrm/src/Service/AttendanceCatalogConfig.php)
- **Khóa và audit** id. Chưa ghi nhận field audit theo nguồn.
- **Bằng chứng vật lý** 11 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#att_grades) · [hrm.sql:150](../../data/reference/hrm.sql#L150) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/AttGradesTable.php](../../../hrm/src/Model/Table/AttGradesTable.php) · [src/Model/Entity/AttGrade.php](../../../hrm/src/Model/Entity/AttGrade.php) · [AttGrades](../requirements/att-grades.md). [src/Command/AnalyseWorkdaysCommand.php:39](../../../hrm/src/Command/AnalyseWorkdaysCommand.php#L39), [src/Command/CalculateAttendancesCommand.php:38](../../../hrm/src/Command/CalculateAttendancesCommand.php#L38).

## holidays

holiday_date tạo lịch ngày lễ. Workday dùng mốc nửa đêm, công thức công chuẩn có nhánh đếm dòng ngày lễ, vì vậy cần giữ timestamp và số dòng nguồn.

- **Khóa và audit** id. Trường audit/cờ lưu trữ created_by, modified_by, created, modified, is_deleted.
- **Bằng chứng vật lý** 12 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#holidays) · [hrm.sql:1346](../../data/reference/hrm.sql#L1346) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/HolidaysTable.php](../../../hrm/src/Model/Table/HolidaysTable.php) · [src/Model/Entity/Holiday.php](../../../hrm/src/Model/Entity/Holiday.php) · [Holidays](../requirements/holidays.md). [src/Command/AnalyseWorkdaysCommand.php:39](../../../hrm/src/Command/AnalyseWorkdaysCommand.php#L39), [src/Command/CalculateAttendancesCommand.php:38](../../../hrm/src/Command/CalculateAttendancesCommand.php#L38).

## shift_overtimes

Dữ liệu của ShiftOvertimes. Các field và vai trò lookup/validation đọc theo đặc tả module. Giữ ID liên kết phía consumer.

- **Khóa và audit** id. Trường audit/cờ lưu trữ created_by, modified_by, created, modified, is_deleted.
- **Bằng chứng vật lý** 10 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#shift_overtimes) · [hrm.sql:2149](../../data/reference/hrm.sql#L2149) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/ShiftOvertimesTable.php](../../../hrm/src/Model/Table/ShiftOvertimesTable.php) · [src/Model/Entity/ShiftOvertime.php](../../../hrm/src/Model/Entity/ShiftOvertime.php) · [ShiftOvertimes](../requirements/shift-overtimes.md).

## rosters

employee_id, date_start/date_end chọn lịch theo hiệu lực. roster_type Off/Switch/Daily và bảy ô ca theo thứ là input chọn ca.

- **Ý nghĩa field** `code` Mã · `employee_id` Nhân viên · `roster_type` Loại lịch cá nhân · `status` Mã trạng thái lịch làm việc, cần xác nhận giá trị · `date_start` Ngày bắt đầu · `date_end` Ngày kết thúc · `description` Ghi chú · `mon_shift_id` Ca Thứ Hai · `tue_shift_id` Ca Thứ Ba · `wed_shift_id` Ca Thứ Tư · `thu_shift_id` Ca Thứ Năm · `fri_shift_id` Ca Thứ Sáu · `sat_shift_id` Ca Thứ Bảy · `sun_shift_id` Ca Chủ nhật. [Nguồn V1](../../../hrm/src/Service/AttendanceCatalogConfig.php)
- **Khóa và audit** id. Chưa ghi nhận field audit theo nguồn.
- **Bằng chứng vật lý** 20 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#rosters) · [hrm.sql:2072](../../data/reference/hrm.sql#L2072) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/RostersTable.php](../../../hrm/src/Model/Table/RostersTable.php) · [src/Model/Entity/Roster.php](../../../hrm/src/Model/Entity/Roster.php) · [Rosters](../requirements/rosters.md). [src/Command/AnalyseWorkdaysCommand.php:39](../../../hrm/src/Command/AnalyseWorkdaysCommand.php#L39), [src/Command/CalculateAttendancesCommand.php:38](../../../hrm/src/Command/CalculateAttendancesCommand.php#L38).

## org_rosters

org_structure_id và date_effective định vị phiên lịch. Mười bốn ô ca theo thứ và tuần lẻ/chẵn, fallback theo WorkHistory trong engine.

- **Ý nghĩa field** `code` Mã · `org_structure_id` Đơn vị tổ chức · `date_effective` Ngày có hiệu lực · `status` Mã trạng thái lịch tổ chức, cần xác nhận giá trị · `description` Ghi chú · `mon_shift_id1` Ca Thứ Hai (tuần A) · `tue_shift_id1` Ca Thứ Ba (tuần A) · `wed_shift_id1` Ca Thứ Tư (tuần A) · `thu_shift_id1` Ca Thứ Năm (tuần A) · `fri_shift_id1` Ca Thứ Sáu (tuần A) · `sat_shift_id1` Ca Thứ Bảy (tuần A) · `sun_shift_id1` Ca Chủ nhật (tuần A) · `mon_shift_id2` Ca Thứ Hai (tuần B) · `tue_shift_id2` Ca Thứ Ba (tuần B) · `wed_shift_id2` Ca Thứ Tư (tuần B) · `thu_shift_id2` Ca Thứ Năm (tuần B) · `fri_shift_id2` Ca Thứ Sáu (tuần B) · `sat_shift_id2` Ca Thứ Bảy (tuần B) · `sun_shift_id2` Ca Chủ nhật (tuần B). [Nguồn V1](../../../hrm/src/Service/AttendanceCatalogConfig.php)
- **Khóa và audit** id. Chưa ghi nhận field audit theo nguồn.
- **Bằng chứng vật lý** 25 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#org_rosters) · [hrm.sql:1601](../../data/reference/hrm.sql#L1601) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/OrgRostersTable.php](../../../hrm/src/Model/Table/OrgRostersTable.php) · [src/Model/Entity/OrgRoster.php](../../../hrm/src/Model/Entity/OrgRoster.php) · [OrgRosters](../requirements/org-rosters.md). [src/Command/AnalyseWorkdaysCommand.php:39](../../../hrm/src/Command/AnalyseWorkdaysCommand.php#L39), [src/Command/CalculateAttendancesCommand.php:38](../../../hrm/src/Command/CalculateAttendancesCommand.php#L38).

## leave_days

employee_id và leave_type_id xác định người/loại nghỉ, date_start/date_end là khoảng, duration_type phân loại Full/nửa/giữa ca. current_approve_by và next_approve_by là ID Employees. status Approved được engine dùng; các field phản hồi và hồ sơ giữ cùng đơn.

- **Khóa và audit** id. Trường audit/cờ lưu trữ created_by, modified_by, created, modified, is_deleted.
- **Bằng chứng vật lý** 23 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#leave_days) · [hrm.sql:1459](../../data/reference/hrm.sql#L1459) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/LeaveDaysTable.php](../../../hrm/src/Model/Table/LeaveDaysTable.php) · [src/Model/Entity/LeaveDay.php](../../../hrm/src/Model/Entity/LeaveDay.php) · [LeaveDays](../requirements/leave-days.md). [src/Command/AnalyseWorkdaysCommand.php:39](../../../hrm/src/Command/AnalyseWorkdaysCommand.php#L39), [src/Command/CalculateAttendancesCommand.php:38](../../../hrm/src/Command/CalculateAttendancesCommand.php#L38).

## leave_types

company_rate điều khiển nhóm phép có lương; remove_holiday ảnh hưởng quy tắc ghi đè ngày lễ. name/code nhận diện loại phép. Giữ read semantics theo từng bước công.

- **Khóa và audit** id. Trường audit/cờ lưu trữ created_by, modified_by, created, modified, is_deleted.
- **Bằng chứng vật lý** 17 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#leave_types) · [hrm.sql:1499](../../data/reference/hrm.sql#L1499) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/LeaveTypesTable.php](../../../hrm/src/Model/Table/LeaveTypesTable.php) · [src/Model/Entity/LeaveType.php](../../../hrm/src/Model/Entity/LeaveType.php) · [LeaveTypes](../requirements/leave-types.md). [src/Command/AnalyseWorkdaysCommand.php:39](../../../hrm/src/Command/AnalyseWorkdaysCommand.php#L39), [src/Command/CalculateAttendancesCommand.php:38](../../../hrm/src/Command/CalculateAttendancesCommand.php#L38).

## overtimes

employee_id, shift_id, work_date và mốc vào/ra định vị đơn. Bốn cặp overtime_type_id1…4/register_hours1…4 có thứ tự. approved_hours giới hạn giờ được tính, status Approved và timestamp đầy đủ dùng đối chiếu. Người duyệt là ID Employees.

- **Khóa và audit** id. Trường audit/cờ lưu trữ created_by, modified_by, created, modified, is_deleted.
- **Bằng chứng vật lý** 31 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#overtimes) · [hrm.sql:1707](../../data/reference/hrm.sql#L1707) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/OvertimesTable.php](../../../hrm/src/Model/Table/OvertimesTable.php) · [src/Model/Entity/Overtime.php](../../../hrm/src/Model/Entity/Overtime.php) · [Overtimes](../requirements/overtimes.md). [src/Command/CalculateAttendancesCommand.php:38](../../../hrm/src/Command/CalculateAttendancesCommand.php#L38).

## overtime_types

Loại tăng ca dùng ở bốn ô đơn và các bucket tính, giữ ID và tham chiếu trong lịch/đơn trước kiểm trùng.

- **Khóa và audit** id. Trường audit/cờ lưu trữ created_by, modified_by, created, modified, is_deleted.
- **Bằng chứng vật lý** 15 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#overtime_types) · [hrm.sql:1681](../../data/reference/hrm.sql#L1681) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/OvertimeTypesTable.php](../../../hrm/src/Model/Table/OvertimeTypesTable.php) · [src/Model/Entity/OvertimeType.php](../../../hrm/src/Model/Entity/OvertimeType.php) · [OvertimeTypes](../requirements/overtime-types.md).

## pregnancies

employee_id và khoảng ngày để Workday áp chế độ thai kỳ. early_type và cấu hình ca xác định nhánh Late/Early/ShiftLateEarly.

- **Khóa và audit** id. Trường audit/cờ lưu trữ created_by, modified_by, created, modified, is_deleted.
- **Bằng chứng vật lý** 17 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#pregnancies) · [hrm.sql:1845](../../data/reference/hrm.sql#L1845) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/PregnanciesTable.php](../../../hrm/src/Model/Table/PregnanciesTable.php) · [src/Model/Entity/Pregnancy.php](../../../hrm/src/Model/Entity/Pregnancy.php) · [Pregnancies](../requirements/pregnancies.md). [src/Command/AnalyseWorkdaysCommand.php:39](../../../hrm/src/Command/AnalyseWorkdaysCommand.php#L39).

## maternities

employee_id, date_start/date_end/date_end_real dùng khi xét nghỉ thai sản. Giữ các mốc thực tế khi đối chiếu công.

- **Khóa và audit** id. Trường audit/cờ lưu trữ created_by, modified_by, created, modified, is_deleted.
- **Bằng chứng vật lý** 13 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#maternities) · [hrm.sql:1556](../../data/reference/hrm.sql#L1556) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/MaternitiesTable.php](../../../hrm/src/Model/Table/MaternitiesTable.php) · [src/Model/Entity/Maternity.php](../../../hrm/src/Model/Entity/Maternity.php) · [Maternities](../requirements/maternities.md). [src/Command/AnalyseWorkdaysCommand.php:39](../../../hrm/src/Command/AnalyseWorkdaysCommand.php#L39), [src/Command/CalculateAttendancesCommand.php:38](../../../hrm/src/Command/CalculateAttendancesCommand.php#L38).

## duty_types

legacy_value ánh xạ period_mask bit sáng/chiều/đêm; is_active kiểm loại đang dùng. Các ID đã phân công cần bảo toàn.

- **Ý nghĩa field** `code` Mã loại trực · `duty_type_name` Tên loại trực · `legacy_value` Giá trị hệ thống cũ · `is_active` Đang sử dụng · `description` Mô tả. [Nguồn V1](../../../hrm/src/Service/DutyCatalogConfig.php)
- **Khóa và audit** id. Trường audit/cờ lưu trữ created_by, modified_by, created, modified, is_deleted.
- **Bằng chứng vật lý** 12 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#duty_types) · [hrm.sql:910](../../data/reference/hrm.sql#L910) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/DutyTypesTable.php](../../../hrm/src/Model/Table/DutyTypesTable.php) · [src/Model/Entity/DutyType.php](../../../hrm/src/Model/Entity/DutyType.php) · [DutyTypes](../requirements/duty-types.md). [src/Command/AnalyseWorkdaysCommand.php:39](../../../hrm/src/Command/AnalyseWorkdaysCommand.php#L39), [src/Command/CalculateAttendancesCommand.php:38](../../../hrm/src/Command/CalculateAttendancesCommand.php#L38).

## duty_policies

date_effective và org_structure_id/att_grade_type_id quy định hiệu lực/phạm vi. Các mốc morning/afternoon/night, cờ đêm qua ngày và default_rest_type/auto_suggest_rest điều khiển lịch trực và ra trực.

- **Ý nghĩa field** `code` Mã chính sách · `policy_name` Tên chính sách · `org_structure_id` Đơn vị áp dụng (trống = chung) · `att_grade_type_id` Phương thức công (trống = chung) · `date_effective` Ngày bắt đầu áp dụng · `is_active` Đang sử dụng · `morning_start` Sáng: bắt đầu · `morning_end` Sáng: kết thúc · `afternoon_start` Chiều: bắt đầu · `afternoon_end` Chiều: kết thúc · `night_start` Đêm: bắt đầu · `night_end` Đêm: kết thúc · `night_end_next_day` Đêm kết thúc ngày hôm sau · `auto_suggest_rest` Gợi ý ra trực khi duyệt trực đêm · `default_rest_type` Kiểu RT mặc định · `overtime_handling` Xử lý tăng ca · `description` Ghi chú. [Nguồn V1](../../../hrm/src/Service/DutyCatalogConfig.php)
- **Khóa và audit** id. Trường audit/cờ lưu trữ created_by, modified_by, created, modified, is_deleted.
- **Bằng chứng vật lý** 23 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#duty_policies) · [hrm.sql:851](../../data/reference/hrm.sql#L851) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/DutyPoliciesTable.php](../../../hrm/src/Model/Table/DutyPoliciesTable.php) · [src/Model/Entity/DutyPolicy.php](../../../hrm/src/Model/Entity/DutyPolicy.php) · [DutyPolicies](../requirements/duty-policies.md). [src/Command/CalculateAttendancesCommand.php:38](../../../hrm/src/Command/CalculateAttendancesCommand.php#L38).

## duty_credit_rules

duty_policy_id, rest_type và worked_mask xác định tổ hợp; target_paid_days là ngày công mục tiêu. Engine yêu cầu đúng một rule hợp lệ. overtime_handling thuộc cấu hình trực.

- **Ý nghĩa field** `duty_policy_id` Chính sách trực · `rest_type` Kiểu ra trực · `worked_mask` Sáng / chiều thực làm · `target_paid_days` Tổng công mục tiêu · `description` Diễn giải. [Nguồn V1](../../../hrm/src/Service/DutyCatalogConfig.php)
- **Khóa và audit** id. Trường audit/cờ lưu trữ created_by, modified_by, created, modified, is_deleted.
- **Bằng chứng vật lý** 11 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#duty_credit_rules) · [hrm.sql:803](../../data/reference/hrm.sql#L803) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/DutyCreditRulesTable.php](../../../hrm/src/Model/Table/DutyCreditRulesTable.php) · [src/Model/Entity/DutyCreditRule.php](../../../hrm/src/Model/Entity/DutyCreditRule.php) · [DutyCreditRules](../requirements/duty-credit-rules.md). [src/Command/CalculateAttendancesCommand.php:38](../../../hrm/src/Command/CalculateAttendancesCommand.php#L38).

## employee_duties

employee_id, duty_type_id, duty_policy_id và duty_date định vị lịch, night_shift_id dùng khi có phần đêm. status, approved_by/at là audit phê duyệt. Luồng khóa dòng Employees trước thay đổi.

- **Ý nghĩa field** `code` Mã phân công · `employee_id` Nhân viên · `duty_date` Ngày bắt đầu trực · `duty_type_id` Loại trực · `duty_policy_id` Chính sách trực · `night_shift_id` Ca trực đêm (nếu có) · `description` Ghi chú. [Nguồn V1](../../../hrm/src/Service/DutyCatalogConfig.php)
- **Khóa và audit** id. Trường audit/cờ lưu trữ created_by, modified_by, created, modified, is_deleted.
- **Bằng chứng vật lý** 16 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#employee_duties) · [hrm.sql:1048](../../data/reference/hrm.sql#L1048) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/EmployeeDutiesTable.php](../../../hrm/src/Model/Table/EmployeeDutiesTable.php) · [src/Model/Entity/EmployeeDuty.php](../../../hrm/src/Model/Entity/EmployeeDuty.php) · [EmployeeDuties](../requirements/employee-duties.md). [src/Command/AnalyseWorkdaysCommand.php:39](../../../hrm/src/Command/AnalyseWorkdaysCommand.php#L39), [src/Command/CalculateAttendancesCommand.php:38](../../../hrm/src/Command/CalculateAttendancesCommand.php#L38).

## duty_rests

employee_duty_id trỏ lịch trực nguồn, employee_id lấy từ lịch; rest_date tính ngày kế tiếp, rest_type là loại nghỉ, is_suggested theo sinh từ chính sách, status và approval actor/time là dữ liệu workflow.

- **Ý nghĩa field** `employee_duty_id` Lịch trực đêm đã duyệt · `rest_type` Kiểu ra trực · `description` Ghi chú. [Nguồn V1](../../../hrm/src/Service/DutyCatalogConfig.php)
- **Khóa và audit** id. Trường audit/cờ lưu trữ created_by, modified_by, created, modified, is_deleted.
- **Bằng chứng vật lý** 15 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#duty_rests) · [hrm.sql:885](../../data/reference/hrm.sql#L885) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/DutyRestsTable.php](../../../hrm/src/Model/Table/DutyRestsTable.php) · [src/Model/Entity/DutyRest.php](../../../hrm/src/Model/Entity/DutyRest.php) · [DutyRests](../requirements/duty-rests.md). [src/Command/AnalyseWorkdaysCommand.php:39](../../../hrm/src/Command/AnalyseWorkdaysCommand.php#L39), [src/Command/CalculateAttendancesCommand.php:38](../../../hrm/src/Command/CalculateAttendancesCommand.php#L38).

## duty_daily_adjustments

duty_rest_id, employee_id, work_date và attendance_id nối phiếu, ngày và kỳ. worked_mask cùng base_paid_days/target_paid_days/adjustment_paid_days giữ chênh công, calculated_at là mốc xử lý. Snapshot dùng khi tính lại có khóa.

- **Khóa và audit** id. Trường audit/cờ lưu trữ created_by, modified_by, created, modified, is_deleted.
- **Bằng chứng vật lý** 16 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#duty_daily_adjustments) · [hrm.sql:824](../../data/reference/hrm.sql#L824) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/DutyDailyAdjustmentsTable.php](../../../hrm/src/Model/Table/DutyDailyAdjustmentsTable.php) · [src/Model/Entity/DutyDailyAdjustment.php](../../../hrm/src/Model/Entity/DutyDailyAdjustment.php) · [DutyDailyAdjustments](../requirements/duty-daily-adjustments.md). [src/Command/CalculateAttendancesCommand.php:38](../../../hrm/src/Command/CalculateAttendancesCommand.php#L38).

## workdays

employee_id/work_date/shift_id định vị dòng theo ngày và ca. status Machine/Manual quyết định bảo toàn khi chạy lại. workday_type và data_type phân loại ca/lễ/nghỉ và thiếu quẹt. in_time/out_time cùng bản root giữ thời điểm đã phân tích và trước điều chỉnh. late_min/early_min và *_round là phút. Giờ làm, giờ lễ/cuối tuần, giờ thai kỳ và leave_type_id là đầu ra dịch vụ.

- **Khóa và audit** id. Trường audit/cờ lưu trữ created_by, modified_by, created, modified, is_deleted.
- **Bằng chứng vật lý** 29 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#workdays) · [hrm.sql:2322](../../data/reference/hrm.sql#L2322) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/WorkdaysTable.php](../../../hrm/src/Model/Table/WorkdaysTable.php) · [src/Model/Entity/Workday.php](../../../hrm/src/Model/Entity/Workday.php) · [Workdays](../requirements/workdays.md). [src/Command/AnalyseWorkdaysCommand.php:39](../../../hrm/src/Command/AnalyseWorkdaysCommand.php#L39), [src/Command/CalculateAttendancesCommand.php:38](../../../hrm/src/Command/CalculateAttendancesCommand.php#L38).

## attendances

attendance_month là tháng công trên header, employee_id và work_history_id là đối tượng/lịch sử. std_work_day, real_work_day, paid_work_day là công chuẩn, thực và hưởng lương. Sáu nhóm phép và tám nhóm OT theo cặp ID/giờ, cùng tổng giờ và số lần trễ/sớm. Snapshot trực theo header có thể điều chỉnh paid_work_day khi bật cờ.

- **Khóa và audit** id. Trường audit/cờ lưu trữ created_by, modified_by, created, modified, is_deleted.
- **Bằng chứng vật lý** 58 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#attendances) · [hrm.sql:258](../../data/reference/hrm.sql#L258) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/AttendancesTable.php](../../../hrm/src/Model/Table/AttendancesTable.php) · [src/Model/Entity/Attendance.php](../../../hrm/src/Model/Entity/Attendance.php) · [Attendances](../requirements/attendances.md). [src/Command/CalculateAttendancesCommand.php:38](../../../hrm/src/Command/CalculateAttendancesCommand.php#L38).

## attendance_items

attendance_id gắn header, attendance_date định vị Workday đã tổng hợp. first_time_in/last_time_out và break_time lấy từ Workday/ca. work_hours/work_paid_hours, các bucket lễ/đêm/cuối tuần, ba cặp phép, bốn cặp OT và phút trễ/sớm giữ kết quả chi tiết.

- **Khóa và audit** id. Trường audit/cờ lưu trữ created_by, modified_by, created, modified, is_deleted.
- **Bằng chứng vật lý** 46 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#attendance_items) · [hrm.sql:172](../../data/reference/hrm.sql#L172) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/AttendanceItemsTable.php](../../../hrm/src/Model/Table/AttendanceItemsTable.php) · [src/Model/Entity/AttendanceItem.php](../../../hrm/src/Model/Entity/AttendanceItem.php) · [AttendanceItems](../requirements/attendance-items.md). [src/Command/CalculateAttendancesCommand.php:38](../../../hrm/src/Command/CalculateAttendancesCommand.php#L38).

## attendance_logs

employee_id gắn hồ sơ, time_log là timestamp đọc theo khoảng, machine_no và card_code là dấu vết máy/thẻ, log_type và status_type là dữ liệu phân loại tại nguồn. miss_scan_reason_id xuất hiện trong Entity/Table, bảng đích và tên khóa chưa xác minh. Metadata cho SQL Server và watermark chưa tìm thấy.

- **Khóa và audit** id. Trường audit/cờ lưu trữ created_by, modified_by, created, modified, is_deleted.
- **Bằng chứng vật lý** 16 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#attendance_logs) · [hrm.sql:229](../../data/reference/hrm.sql#L229) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/AttendanceLogsTable.php](../../../hrm/src/Model/Table/AttendanceLogsTable.php) · [src/Model/Entity/AttendanceLog.php](../../../hrm/src/Model/Entity/AttendanceLog.php) · [AttendanceLogs](../requirements/attendance-logs.md). [src/Command/AnalyseWorkdaysCommand.php:39](../../../hrm/src/Command/AnalyseWorkdaysCommand.php#L39).

## salary_ranks

Ngạch lương. salary_rank_name là tên hiển thị do OptionService dùng. Contract, phụ lục và Position dùng ID đã lưu.

- **Khóa và audit** id. Trường audit/cờ lưu trữ user_create, user_update, date_create, date_update, is_deleted.
- **Bằng chứng vật lý** 10 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#salary_ranks) · [hrm.sql:2129](../../data/reference/hrm.sql#L2129) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/SalaryRanksTable.php](../../../hrm/src/Model/Table/SalaryRanksTable.php) · [src/Model/Entity/SalaryRank.php](../../../hrm/src/Model/Entity/SalaryRank.php) · [SalaryRanks](../requirements/salary-ranks.md).

## salary_rank_details

Bậc thuộc salary_rank_id, tên hiển thị salary_rank_detail_name. Hợp đồng kiểm bậc đúng ngạch. Giữ các trường lương và ràng buộc theo export.

- **Khóa và audit** id. Trường audit/cờ lưu trữ user_create, user_update, date_create, date_update, is_deleted.
- **Bằng chứng vật lý** 16 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#salary_rank_details) · [hrm.sql:2103](../../data/reference/hrm.sql#L2103) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/SalaryRankDetailsTable.php](../../../hrm/src/Model/Table/SalaryRankDetailsTable.php) · [src/Model/Entity/SalaryRankDetail.php](../../../hrm/src/Model/Entity/SalaryRankDetail.php) · [SalaryRankDetails](../requirements/salary-rank-details.md).

## payroll_groups

payroll_group_name là nhãn nhóm bảng lương do Employees lookup. Giữ ID liên kết, chưa có công thức đích.

- **Khóa và audit** id. Trường audit/cờ lưu trữ created_by, modified_by, created, modified, is_deleted.
- **Bằng chứng vật lý** 9 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#payroll_groups) · [hrm.sql:1757](../../data/reference/hrm.sql#L1757) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/PayrollGroupsTable.php](../../../hrm/src/Model/Table/PayrollGroupsTable.php) · [src/Model/Entity/PayrollGroup.php](../../../hrm/src/Model/Entity/PayrollGroup.php) · [PayrollGroups](../requirements/payroll-groups.md).

## payroll_tables

payroll_table_name là nhãn theo Employees lookup. Giữ các thiết lập đã dùng ở V1 và chờ đặc tả tiền lương.

- **Khóa và audit** id. Trường audit/cờ lưu trữ created_by, modified_by, created, modified, is_deleted.
- **Bằng chứng vật lý** 10 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#payroll_tables) · [hrm.sql:1776](../../data/reference/hrm.sql#L1776) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/PayrollTablesTable.php](../../../hrm/src/Model/Table/PayrollTablesTable.php) · [src/Model/Entity/PayrollTable.php](../../../hrm/src/Model/Entity/PayrollTable.php) · [PayrollTables](../requirements/payroll-tables.md).

## processes

user_id quy chiếu tài khoản. Có field mô tả/tiến độ/thời gian/kết quả tiến trình. Kết quả service công đang trả process_id null; use case writer, retention và thuật toán phụ thuộc chưa xác minh.

- **Khóa và audit** id. Trường audit/cờ lưu trữ created, modified, created_by, modified_by, is_deleted.
- **Bằng chứng vật lý** 19 cột. [Cột, default, collation, PK và indexes](../migration/database-schema-evidence.md#processes) · [hrm.sql:1874](../../data/reference/hrm.sql#L1874) · [DDL nghiệp vụ](../../data/hrm_v1_business_schema.sql).
- **Nguồn** [src/Model/Table/ProcessesTable.php](../../../hrm/src/Model/Table/ProcessesTable.php) · [src/Model/Entity/Process.php](../../../hrm/src/Model/Entity/Process.php) · [Processes](../requirements/processes.md).


## Bảng physical và các schema mẫu

DDL chứa định nghĩa đầy đủ từng column, độ dài/precision, NULL/default, PK, auto-increment và index. Các bảng có định nghĩa V1/Starter được đối chiếu tại [DDL trong nguồn](../migration/database-schema-evidence.md#ddl-vật-lý-trong-repository). Cấu hình mặc định của V2 dùng session file, schema sessions/i18n chỉ xem xét khi cấu hình tương ứng được duyệt.
