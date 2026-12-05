# Phase 1 — Mapping quyền V1 sang V2

Mã quyền đọc từ Policy nguồn hoặc kiểm quyền trực tiếp ở Controller. Prefix giữ underscore như source. Menu đọc theo quyền view đã xác minh, UI button và API kiểm theo hành động. Mapping dùng khi duyệt module, chưa áp dụng seed hoặc quyền role/user. [Menu V1](../../../hrm/config/menu.php) · [PermissionService V1](../../../hrm/src/Service/PermissionService.php) · [Chuẩn Controller V2](../development/controller-standard.md)

## Phase 3.5 — Đối chiếu quyền Core

| Phân loại | Kết quả |
| --- | --- |
| EXISTING_COMPATIBLE | Hai bộ source cùng tham chiếu `users.view/create/edit/change_status/reset_password`, `roles.view/create/update/delete`, `permissions.view/assign` và `ethnics.view/create/edit/delete` theo action tương ứng. Tồn tại trong database vẫn chờ đối soát. |
| MISSING_PERMISSION | Chưa có mã được xác nhận thiếu. Dump schema-only. Chỉ lập patch sau khi SELECT local xác nhận, đích thiếu mã bắt buộc, ngữ nghĩa duyệt và có kiểm trước/sau. |
| DIFFERENT_CODE | Chưa thấy đổi mã bắt buộc trong Core. Edit role dùng `roles.update`. DemoCategories dùng mã riêng để kích hoạt menu khi đủ điều kiện. |
| DIFFERENT_SEMANTICS | V2 giữ thứ tự user active → ADMIN active → override → role active. V2 có guard delegation, bảo vệ tài khoản/role ADMIN và bốn grant Core. Chỉ duyệt thay đổi nếu xác minh sai khác quyền hữu hiệu trong runtime. |
| LEGACY_PERMISSION | `users.delete` xuất hiện trong Policy, UsersController V2 chưa dùng action tương ứng. Giữ nguyên mã nếu tồn tại. |
| NEEDS_REVIEW | Kiểm catalog và bốn grant bảo vệ ADMIN, code khác cách viết trên collation, Demo/Ethnics và các mã V1 ngoài phạm vi màn hình hiện có. |

Menu Demo yêu cầu cả quyền hiệu lực, code `demo_categories.view` trong catalog và bảng vật lý. Các kiểm bảo mật action/API tiếp tục qua Policy. [Truy vấn đối chiếu quyền](database-reuse-checklist.md#quyền-thực-tế) · [Review Phase 3.5](phase-03-05-compatibility-review.md)

## Mapping theo module

| Module | Mã nguồn V1 | Bằng chứng | Đích đề xuất |
| --- | --- | --- | --- |
| [AppendixContracts](../requirements/appendix-contracts.md) | `appendix_contracts.view`, `appendix_contracts.create`, `appendix_contracts.edit`, `appendix_contracts.delete` | [src/Policy/AppendixContractsTablePolicy.php](../../../hrm/src/Policy/AppendixContractsTablePolicy.php) | `appendix_contracts.view`, `appendix_contracts.create`, `appendix_contracts.edit`, `appendix_contracts.delete` |
| [Attendances](../requirements/attendances.md) | `attendances.view`, `attendances.create`, `attendances.edit`, `attendances.delete`, `attendances.calculate` | [src/Policy/AttendancesTablePolicy.php](../../../hrm/src/Policy/AttendancesTablePolicy.php) | `attendances.view`, `attendances.create`, `attendances.edit`, `attendances.delete`, `attendances.calculate` |
| [AttGrades](../requirements/att-grades.md) | `att_grades.view`, `att_grades.create`, `att_grades.edit`, `att_grades.delete` | [src/Policy/AttGradesTablePolicy.php](../../../hrm/src/Policy/AttGradesTablePolicy.php) | `att_grades.view`, `att_grades.create`, `att_grades.edit`, `att_grades.delete` |
| [AttGradeTypes](../requirements/att-grade-types.md) | `att_grade_types.view`, `att_grade_types.create`, `att_grade_types.edit`, `att_grade_types.delete` | [src/Policy/AttGradeTypesTablePolicy.php](../../../hrm/src/Policy/AttGradeTypesTablePolicy.php) | `att_grade_types.view`, `att_grade_types.create`, `att_grade_types.edit`, `att_grade_types.delete` |
| [Contracts](../requirements/contracts.md) | `contracts.view`, `contracts.create`, `contracts.edit`, `contracts.delete` | [src/Policy/ContractsTablePolicy.php](../../../hrm/src/Policy/ContractsTablePolicy.php) | `contracts.view`, `contracts.create`, `contracts.edit`, `contracts.delete` |
| [Dashboard](../requirements/dashboard.md) | — | [src/Controller/DashboardController.php](../../../hrm/src/Controller/DashboardController.php) | Trang đích sau xác thực |
| [Disciplines](../requirements/disciplines.md) | `disciplines.view`, `disciplines.create`, `disciplines.edit`, `disciplines.delete` | [src/Controller/DisciplinesController.php](../../../hrm/src/Controller/DisciplinesController.php) | `disciplines.view`, `disciplines.create`, `disciplines.edit`, `disciplines.delete` |
| [DisciplineTypes](../requirements/discipline-types.md) | `discipline_types.view`, `discipline_types.create`, `discipline_types.edit`, `discipline_types.delete` | [src/Controller/DisciplineTypesController.php](../../../hrm/src/Controller/DisciplineTypesController.php) | `discipline_types.view`, `discipline_types.create`, `discipline_types.edit`, `discipline_types.delete` |
| [DutyCreditRules](../requirements/duty-credit-rules.md) | `duty_credit_rules.view`, `duty_credit_rules.create`, `duty_credit_rules.edit`, `duty_credit_rules.delete` | [src/Policy/DutyCreditRulesTablePolicy.php](../../../hrm/src/Policy/DutyCreditRulesTablePolicy.php) | `duty_credit_rules.view`, `duty_credit_rules.create`, `duty_credit_rules.edit`, `duty_credit_rules.delete` |
| [DutyDailyAdjustments](../requirements/duty-daily-adjustments.md) | `duty_daily_adjustments.view` | [src/Policy/DutyDailyAdjustmentsTablePolicy.php](../../../hrm/src/Policy/DutyDailyAdjustmentsTablePolicy.php) | `duty_daily_adjustments.view` |
| [DutyPolicies](../requirements/duty-policies.md) | `duty_policies.view`, `duty_policies.create`, `duty_policies.edit`, `duty_policies.delete` | [src/Policy/DutyPoliciesTablePolicy.php](../../../hrm/src/Policy/DutyPoliciesTablePolicy.php) | `duty_policies.view`, `duty_policies.create`, `duty_policies.edit`, `duty_policies.delete` |
| [DutyRests](../requirements/duty-rests.md) | `duty_rests.view`, `duty_rests.create`, `duty_rests.edit`, `duty_rests.delete`, `duty_rests.submit`, `duty_rests.approve`, `duty_rests.reject`, `duty_rests.cancel` | [src/Policy/DutyRestsTablePolicy.php](../../../hrm/src/Policy/DutyRestsTablePolicy.php) | `duty_rests.view`, `duty_rests.create`, `duty_rests.edit`, `duty_rests.delete`, `duty_rests.submit`, `duty_rests.approve`, `duty_rests.reject`, `duty_rests.cancel` |
| [DutyTypes](../requirements/duty-types.md) | `duty_types.view`, `duty_types.create`, `duty_types.edit`, `duty_types.delete` | [src/Policy/DutyTypesTablePolicy.php](../../../hrm/src/Policy/DutyTypesTablePolicy.php) | `duty_types.view`, `duty_types.create`, `duty_types.edit`, `duty_types.delete` |
| [Educations](../requirements/educations.md) | `educations.view`, `educations.create`, `educations.edit`, `educations.delete` | [src/Policy/EducationsTablePolicy.php](../../../hrm/src/Policy/EducationsTablePolicy.php) | `educations.view`, `educations.create`, `educations.edit`, `educations.delete` |
| [EmployeeBankAccounts](../requirements/employee-bank-accounts.md) | `employee_bank_accounts.view`, `employee_bank_accounts.create`, `employee_bank_accounts.edit`, `employee_bank_accounts.delete` | [src/Policy/EmployeeBankAccountsTablePolicy.php](../../../hrm/src/Policy/EmployeeBankAccountsTablePolicy.php) | `employee_bank_accounts.view`, `employee_bank_accounts.create`, `employee_bank_accounts.edit`, `employee_bank_accounts.delete` |
| [EmployeeCertificates](../requirements/employee-certificates.md) | `employee_certificates.view`, `employee_certificates.create`, `employee_certificates.edit`, `employee_certificates.delete` | [src/Policy/EmployeeCertificatesTablePolicy.php](../../../hrm/src/Policy/EmployeeCertificatesTablePolicy.php) | `employee_certificates.view`, `employee_certificates.create`, `employee_certificates.edit`, `employee_certificates.delete` |
| [EmployeeDocumentRequests](../requirements/employee-document-requests.md) | `employee_document_requests.view`, `employee_document_requests.create`, `employee_document_requests.edit`, `employee_document_requests.delete` | [src/Policy/EmployeeDocumentRequestsTablePolicy.php](../../../hrm/src/Policy/EmployeeDocumentRequestsTablePolicy.php) | `employee_document_requests.view`, `employee_document_requests.create`, `employee_document_requests.edit`, `employee_document_requests.delete` |
| [EmployeeDuties](../requirements/employee-duties.md) | `employee_duties.view`, `employee_duties.create`, `employee_duties.edit`, `employee_duties.delete`, `employee_duties.submit`, `employee_duties.approve`, `employee_duties.reject`, `employee_duties.cancel` | [src/Policy/EmployeeDutiesTablePolicy.php](../../../hrm/src/Policy/EmployeeDutiesTablePolicy.php) | `employee_duties.view`, `employee_duties.create`, `employee_duties.edit`, `employee_duties.delete`, `employee_duties.submit`, `employee_duties.approve`, `employee_duties.reject`, `employee_duties.cancel` |
| [EmployeeGroups](../requirements/employee-groups.md) | `employee_groups.view`, `employee_groups.create`, `employee_groups.edit`, `employee_groups.delete` | [src/Policy/EmployeeGroupsTablePolicy.php](../../../hrm/src/Policy/EmployeeGroupsTablePolicy.php) | `employee_groups.view`, `employee_groups.create`, `employee_groups.edit`, `employee_groups.delete` |
| [EmployeeLevels](../requirements/employee-levels.md) | `employee_levels.view`, `employee_levels.create`, `employee_levels.edit`, `employee_levels.delete` | [src/Policy/EmployeeLevelsTablePolicy.php](../../../hrm/src/Policy/EmployeeLevelsTablePolicy.php) | `employee_levels.view`, `employee_levels.create`, `employee_levels.edit`, `employee_levels.delete` |
| [EmployeeQualifications](../requirements/employee-qualifications.md) | `employee_qualifications.view`, `employee_qualifications.create`, `employee_qualifications.edit`, `employee_qualifications.delete` | [src/Policy/EmployeeQualificationsTablePolicy.php](../../../hrm/src/Policy/EmployeeQualificationsTablePolicy.php) | `employee_qualifications.view`, `employee_qualifications.create`, `employee_qualifications.edit`, `employee_qualifications.delete` |
| [Employees](../requirements/employees.md) | `employees.view`, `employees.create`, `employees.edit`, `employees.delete` | [src/Policy/EmployeesTablePolicy.php](../../../hrm/src/Policy/EmployeesTablePolicy.php) | `employees.view`, `employees.create`, `employees.edit`, `employees.delete` |
| [EmployeeTypes](../requirements/employee-types.md) | `employee_types.view`, `employee_types.create`, `employee_types.edit`, `employee_types.delete` | [src/Policy/EmployeeTypesTablePolicy.php](../../../hrm/src/Policy/EmployeeTypesTablePolicy.php) | `employee_types.view`, `employee_types.create`, `employee_types.edit`, `employee_types.delete` |
| [Ethnics](../requirements/ethnics.md) | `ethnics.view`, `ethnics.create`, `ethnics.edit`, `ethnics.delete` | [src/Policy/EthnicsTablePolicy.php](../../../hrm/src/Policy/EthnicsTablePolicy.php) | `ethnics.view`, `ethnics.create`, `ethnics.edit`, `ethnics.delete` |
| [FaultTypes](../requirements/fault-types.md) | `fault_types.view`, `fault_types.create`, `fault_types.edit`, `fault_types.delete` | [src/Controller/FaultTypesController.php](../../../hrm/src/Controller/FaultTypesController.php) | `fault_types.view`, `fault_types.create`, `fault_types.edit`, `fault_types.delete` |
| [Graduations](../requirements/graduations.md) | `graduations.view`, `graduations.create`, `graduations.edit`, `graduations.delete` | [src/Policy/GraduationsTablePolicy.php](../../../hrm/src/Policy/GraduationsTablePolicy.php) | `graduations.view`, `graduations.create`, `graduations.edit`, `graduations.delete` |
| [JobTitles](../requirements/job-titles.md) | `job_titles.view`, `job_titles.create`, `job_titles.edit`, `job_titles.delete` | [src/Policy/JobTitlesTablePolicy.php](../../../hrm/src/Policy/JobTitlesTablePolicy.php) | `job_titles.view`, `job_titles.create`, `job_titles.edit`, `job_titles.delete` |
| [LaborForms](../requirements/labor-forms.md) | `labor_forms.view`, `labor_forms.create`, `labor_forms.edit`, `labor_forms.delete` | [src/Policy/LaborFormsTablePolicy.php](../../../hrm/src/Policy/LaborFormsTablePolicy.php) | `labor_forms.view`, `labor_forms.create`, `labor_forms.edit`, `labor_forms.delete` |
| [LaborTypes](../requirements/labor-types.md) | `labor_types.view`, `labor_types.create`, `labor_types.edit`, `labor_types.delete` | [src/Policy/LaborTypesTablePolicy.php](../../../hrm/src/Policy/LaborTypesTablePolicy.php) | `labor_types.view`, `labor_types.create`, `labor_types.edit`, `labor_types.delete` |
| [LeaveDays](../requirements/leave-days.md) | `leave_days.view`, `leave_days.create`, `leave_days.edit`, `leave_days.delete` | [src/Policy/LeaveDaysTablePolicy.php](../../../hrm/src/Policy/LeaveDaysTablePolicy.php) | `leave_days.view`, `leave_days.create`, `leave_days.edit`, `leave_days.delete` |
| [Options](../requirements/options.md) | — | [src/Controller/OptionsController.php](../../../hrm/src/Controller/OptionsController.php) | Quyền theo từng consumer, lưu ý action tổng V1 skipAuthorization |
| [OrgRosters](../requirements/org-rosters.md) | `org_rosters.view`, `org_rosters.create`, `org_rosters.edit`, `org_rosters.delete` | [src/Policy/OrgRostersTablePolicy.php](../../../hrm/src/Policy/OrgRostersTablePolicy.php) | `org_rosters.view`, `org_rosters.create`, `org_rosters.edit`, `org_rosters.delete` |
| [OrgStructures](../requirements/org-structures.md) | `org_structures.view`, `org_structures.create`, `org_structures.edit`, `org_structures.delete` | [src/Policy/OrgStructuresTablePolicy.php](../../../hrm/src/Policy/OrgStructuresTablePolicy.php) | `org_structures.view`, `org_structures.create`, `org_structures.edit`, `org_structures.delete` |
| [Overtimes](../requirements/overtimes.md) | `overtimes.view`, `overtimes.create`, `overtimes.edit`, `overtimes.delete` | [src/Policy/OvertimesTablePolicy.php](../../../hrm/src/Policy/OvertimesTablePolicy.php) | `overtimes.view`, `overtimes.create`, `overtimes.edit`, `overtimes.delete` |
| [Permissions](../requirements/permissions.md) | `permissions.view`, `permissions.assign` | [src/Policy/PermissionsTablePolicy.php](../../../hrm/src/Policy/PermissionsTablePolicy.php) | `permissions.view`, `permissions.assign` |
| [Positions](../requirements/positions.md) | `positions.view`, `positions.create`, `positions.edit`, `positions.delete` | [src/Policy/PositionsTablePolicy.php](../../../hrm/src/Policy/PositionsTablePolicy.php) | `positions.view`, `positions.create`, `positions.edit`, `positions.delete` |
| [ReasonResigns](../requirements/reason-resigns.md) | `reason_resigns.view`, `reason_resigns.create`, `reason_resigns.edit`, `reason_resigns.delete` | [src/Policy/ReasonResignsTablePolicy.php](../../../hrm/src/Policy/ReasonResignsTablePolicy.php) | `reason_resigns.view`, `reason_resigns.create`, `reason_resigns.edit`, `reason_resigns.delete` |
| [Regions](../requirements/regions.md) | `regions.view`, `regions.create`, `regions.edit`, `regions.delete` | [src/Policy/RegionsTablePolicy.php](../../../hrm/src/Policy/RegionsTablePolicy.php) | `regions.view`, `regions.create`, `regions.edit`, `regions.delete` |
| [Religions](../requirements/religions.md) | `religions.view`, `religions.create`, `religions.edit`, `religions.delete` | [src/Policy/ReligionsTablePolicy.php](../../../hrm/src/Policy/ReligionsTablePolicy.php) | `religions.view`, `religions.create`, `religions.edit`, `religions.delete` |
| [Rewards](../requirements/rewards.md) | `rewards.view`, `rewards.create`, `rewards.edit`, `rewards.delete` | [src/Controller/RewardsController.php](../../../hrm/src/Controller/RewardsController.php) | `rewards.view`, `rewards.create`, `rewards.edit`, `rewards.delete` |
| [RewardTypes](../requirements/reward-types.md) | `reward_types.view`, `reward_types.create`, `reward_types.edit`, `reward_types.delete` | [src/Controller/RewardTypesController.php](../../../hrm/src/Controller/RewardTypesController.php) | `reward_types.view`, `reward_types.create`, `reward_types.edit`, `reward_types.delete` |
| [Roles](../requirements/roles.md) | `roles.view`, `roles.create`, `roles.update`, `roles.delete`, `permissions.view`, `permissions.assign` | [src/Policy/RolesTablePolicy.php](../../../hrm/src/Policy/RolesTablePolicy.php) | Giữ roles.update, permissions.view, permissions.assign theo Starter |
| [Rosters](../requirements/rosters.md) | `rosters.view`, `rosters.create`, `rosters.edit`, `rosters.delete` | [src/Policy/RostersTablePolicy.php](../../../hrm/src/Policy/RostersTablePolicy.php) | `rosters.view`, `rosters.create`, `rosters.edit`, `rosters.delete` |
| [Shifts](../requirements/shifts.md) | `shifts.view`, `shifts.create`, `shifts.edit`, `shifts.delete` | [src/Policy/ShiftsTablePolicy.php](../../../hrm/src/Policy/ShiftsTablePolicy.php) | `shifts.view`, `shifts.create`, `shifts.edit`, `shifts.delete` |
| [UserPermissions](../requirements/user-permissions.md) | — | [src/Controller/PermissionsController.php](../../../hrm/src/Controller/PermissionsController.php) | Qua permissions.view/assign của Permissions |
| [Users](../requirements/users.md) | `users.view`, `users.create`, `users.edit`, `users.delete`, `users.change_status`, `users.reset_password` | [src/Policy/UsersTablePolicy.php](../../../hrm/src/Policy/UsersTablePolicy.php) | `users.view`, `users.create`, `users.edit`, `users.delete`, `users.change_status`, `users.reset_password` |

## Kiểm tra khi áp dụng

- CRUD V2 ánh xạ index/view → view, add → create, edit → edit, delete → delete. Users, Roles và Permissions giữ mã đặc thù Core. Users có canDelete trong Policy V1 trong khi Controller không có delete, còn action view thiếu canView trong Policy. [Policy V1](../../../hrm/src/Policy/UsersTablePolicy.php) · [Users V1](../../../hrm/src/Controller/UsersController.php)
- Phụ lục có quyền độc lập theo action và kiểm scope của hợp đồng cha. Attendances dùng attendances.calculate cho cả hai bước phân tích/tính. Duty kiểm submit/approve/reject/cancel cho EmployeeDuties và DutyRests.
- Rewards, Disciplines và ba danh mục liên quan kiểm quyền trực tiếp ở V1. Khi đưa về Policy V2, giữ quyền nhánh tạo/sửa khác nhau và kiểm từng luồng tải tệp/lookup.
- Kiểm tài khoản active, admin active, override Allow/Deny, role active và mặc định từ chối. So quyền hữu hiệu sau mapping. Seed cũ chứa role ID cố định, dùng code và phê duyệt quyền môi trường trước khi cấp quyền.
- Cần xác nhận quyền theo bản ghi, tổ chức và trường với hồ sơ, lương, ngân hàng, tệp, thiết bị, điều chỉnh trực và tính công toàn công ty. Thử truy cập trực tiếp, ID ngoài scope, override deny, role inactive, 403 và CSRF. [Nghiệm thu Starter](../development/starter-acceptance.md)

## Phase 4.2 — Master Data Batch 1

| Module | Prefix giữ theo V1 | View, add, edit, delete |
| --- | --- | --- |
| Religions | `religions` | `.view`, `.create`, `.edit`, `.delete` |
| Educations | `educations` | `.view`, `.create`, `.edit`, `.delete` |
| Graduations | `graduations` | `.view`, `.create`, `.edit`, `.delete` |
| LaborTypes | `labor_types` | `.view`, `.create`, `.edit`, `.delete` |
| LaborForms | `labor_forms` | `.view`, `.create`, `.edit`, `.delete` |
| ReasonResigns | `reason_resigns` | `.view`, `.create`, `.edit`, `.delete` |
| EmployeeLevels | `employee_levels` | `.view`, `.create`, `.edit`, `.delete` |
| EmployeeGroups | `employee_groups` | `.view`, `.create`, `.edit`, `.delete` |
| EmployeeTypes | `employee_types` | `.view`, `.create`, `.edit`, `.delete` |

Hai action lookup dùng `educations.view` và `labor_forms.view` theo module gọi. Policy và API đã kiểm ngoại tuyến. Catalog live NOT_TESTED. Chỉ đăng ký mã còn thiếu sau khi đối soát và duyệt. [Review quyền và query](phase-04-02-master-data-review.md#routes-common-và-quyền) · [Patch quyền](../../data/master_data_batch_1_permissions.sql)

## Phase 4.3 — Master Data Batch 2

| Policy V2 | Prefix | Nguồn mã |
| --- | --- | --- |
| [JobTitles](../../src/Policy/JobTitlesTablePolicy.php) | `job_titles` | Khớp mã V1 |
| [Positions](../../src/Policy/PositionsTablePolicy.php) | `positions` | Khớp mã V1 |
| [Regions](../../src/Policy/RegionsTablePolicy.php) | `regions` | Khớp mã V1 |
| [RewardTypes](../../src/Policy/RewardTypesTablePolicy.php) | `reward_types` | Khớp mã V1 |
| [DisciplineTypes](../../src/Policy/DisciplineTypesTablePolicy.php) | `discipline_types` | Khớp mã V1 |
| [FaultTypes](../../src/Policy/FaultTypesTablePolicy.php) | `fault_types` | Khớp mã V1 |
| [ContractTypes](../../src/Policy/ContractTypesTablePolicy.php) | `contract_types` | Quyền riêng đề xuất vì V1 chỉ dùng lookup |
| [AppContractTypes](../../src/Policy/AppContractTypesTablePolicy.php) | `app_contract_types` | Quyền riêng đề xuất vì V1 chỉ dùng lookup |

Mỗi prefix có `.view/.create/.edit/.delete`. JobTitles, Positions và ContractTypes kiểm `.view` của chính module khi cấp lookup cho form. Lookup LaborForms vẫn kiểm `labor_forms.view`. Kết quả đối chiếu catalog thật BLOCKED vì datasource chưa được xác minh local. Có 32 mã cần kiểm, patch chỉ đăng ký mã thiếu theo DDL hiện hành và giữ ID/quyền đã có. [Query quyền và hướng dẫn](phase-04-03-master-data-review.md#quyền-và-sql) · [Patch](../../data/master_data_batch_2_permissions.sql)

## Phase 4.4 — Lookup và quyền consumer

Phase 4.4 có 0 mã quyền và 0 patch SQL mới. `OptionService` là nội bộ. Khi consumer có action, kiểm quyền module và scope của hồ sơ/đơn vị trước khi truy vấn. Lần đọc ID lịch sử chỉ dùng ID thuộc bản ghi đã được cấp quyền. Chưa xác nhận catalog mã còn thiếu trên runtime. Giữ mapping và patch đã chuẩn bị cho các phase trước. [Quyền Organization](phase-05-readiness-review.md) · [Checklist Employees](phase-06-dependency-checklist.md)

## Phase 5 — Organization Management

Đối chiếu bốn mã `org_structures.view/.create/.edit/.delete` từ Policy V1. V2 dùng `.view` cho menu, index, view, getTree và getOptions. Từng action ghi có quyền riêng. Companies/Locations dùng projection theo quyền của consumer. Catalog live chờ xác minh, patch chèn mã thực sự thiếu và giữ ID/grant hiện có. [Policy V2](../../src/Policy/OrgStructuresTablePolicy.php) · [Patch](../../data/org_structures_permissions.sql) · [Báo cáo](phase-05-organization-review.md)

## Phase 6 — Employee Management

Bốn mã `employees.view/.create/.edit/.delete` khớp Policy V1. `.view` bảo vệ menu, list/profile/detail/options. Trang ghi kiểm quyền ghi và quyền đọc để nạp form. API lưu và xóa kiểm quyền action tương ứng. Quan hệ Users chưa có quyền gán/gỡ riêng đã duyệt. Catalog live chờ đối chiếu. [Patch Employees](../../data/employees_permissions.sql) · [Review](phase-06-employee-review.md)

## Phase 7 — Employee Documents & Professional Records

| Module | Prefix quyền V1/V2 |
| --- | --- |
| EmployeeQualifications | `employee_qualifications` |
| EmployeeCertificates | `employee_certificates` |
| EmployeeBankAccounts | `employee_bank_accounts` |
| EmployeeDocumentRequests | `employee_document_requests` |

Mỗi prefix có `.view`, `.create`, `.edit`, `.delete` theo Policy và 16 mã trong snapshot. `.view` kiểm danh sách, chi tiết, menu và lookup theo context của từng module. Bank `.view` cho phép đọc chi tiết số tài khoản qua endpoint chi tiết theo V1. Grid dùng mask. `is_submit` đổi qua `.edit`. Catalog live chờ đối chiếu. Patch chỉ điền thiếu, giữ mã ID và grant hiện hữu. [SQL Phase 7](../../data/phase_07_permissions.sql)

## Phase 7.7 — Rewards & Disciplines

Snapshot và Controller V1 xác nhận `rewards.view/create/edit/delete` và `disciplines.view/create/edit/delete`. V2 dùng Policy riêng cho từng Table. `.view` bảo vệ menu, danh sách, form chi tiết, options, Employee Lookup theo module và download. `.create` bảo vệ thêm, `.edit` bảo vệ PUT/POST cập nhật, `.delete` bảo vệ xóa mềm. Nguồn V1 áp dụng quyền phân hệ. Catalog live chờ đối chiếu. [Patch bổ sung nếu thiếu mã](../../data/phase_07_07_permissions.sql)

### Phase 8 — Hợp đồng và phụ lục

`ContractsTablePolicy` dùng `contracts.view/create/edit/delete`. `AppendixContractsTablePolicy` dùng `appendix_contracts.view/create/edit/delete` cho collection và bản ghi thuộc hợp đồng trong URL. Menu hợp đồng dùng `contracts.view`. Employee Lookup và OptionService kiểm quyền consumer trước khi trả dữ liệu. DDL snapshot có đủ tám mã, quyền trong runtime chưa được đối chiếu. [Patch có điều kiện](../../data/phase_08_permissions.sql) · [Báo cáo Phase 8](phase-08-contract-management-review.md)

### Phase 8.9 — Currencies

`CurrenciesTablePolicy` kiểm `currencies.view/create/edit/delete` tại trang và API. Bốn mã chưa có trong snapshot `hrm.sql`. Quyền runtime chưa xác minh. Lookup theo hợp đồng/phụ lục giữ quyền consumer và projection tối thiểu. [Patch quyền](../../data/phase_08_09_permissions.sql) · [Báo cáo Phase 8.9](phase-08-09-contract-refinement-review.md)

### Phase 10 — Cấu hình chấm công

- `att_grade_types.*`, `shifts.*`, `att_grades.*` đối chiếu 12 mã .view/.create/.edit/.delete trong snapshot và Policy nguồn.
- `leave_types.view/create/edit/delete` là bốn mã mới cho CRUD theo yêu cầu V2. Snapshot chưa có. Patch tổng hợp thêm mã thiếu, giữ quyền Role/User hiện tại. Trạng thái runtime chưa kiểm.
- API options kiểm `.view` của consumer. Employee Lookup context `att-grades` kiểm `att_grades.view`. Holidays chưa có màn hình/nhóm quyền mới.

[Permission snapshot](../../data/reference/hrm.sql#L2542) · [Patch](../../data/phase_10_permissions.sql) · [Review](phase-10-attendance-configuration-review.md)


### Phase 11 — Lịch làm việc

Snapshot xác nhận tám mã `rosters.view/create/edit/delete` (ID 69–72) và `org_rosters.view/create/edit/delete` (ID 73–76). Hai Policy V2 tiếp tục dùng các mã đó. `.view` bảo vệ mục menu, danh sách, chi tiết, options và cây đơn vị của module tương ứng. Employee Lookup context `rosters` kiểm `rosters.view` và trả ID/mã/tên tối thiểu. Kiểm mỗi quyền ghi tại action tương ứng. Catalog và gán quyền runtime giữ `NOT_TESTED`. [Catalog tham chiếu](../../data/reference/hrm.sql#L2554) · [Patch có điều kiện](../../data/phase_11_permissions.sql)


### Phase 12 — Nghỉ phép và tăng ca

DDL tham chiếu có đủ ID 36–43 cho `leave_days.view/create/edit/delete` và `overtimes.view/create/edit/delete`. Hai Policy V2 giữ đúng tiền tố. Employee Lookup context `leave-days` và `overtimes` cùng options kiểm quyền xem consumer. V1 dùng quyền sửa cho các trường duyệt. Mã quyền runtime chờ xác minh. [Catalog tham chiếu](../../data/reference/hrm.sql#L2521)


### Phase 13 — Duty

Có đủ 29 mã trong snapshot ID 105–133. Ba catalog dùng nhóm CRUD. EmployeeDuties và DutyRests có thêm `.submit/.approve/.reject/.cancel`. Lịch tháng và API calendar kiểm `employee_duties.view`. Đối soát chỉ có `duty_daily_adjustments.view`. Employee Lookup kiểm quyền xem consumer. Grant runtime cần nghiệm thu. [Snapshot](../../data/reference/hrm.sql#L2566)

## Phân tích ngày công Phase 14

| V2 | Quyền V1 dùng lại | Bằng chứng và triển khai |
| --- | --- | --- |
| Workdays index, getList, view, getOptions, analyse; Employee lookup context workdays | `attendances.calculate` | V1 `canCalculate`, mã có trong snapshot permissions. Menu và Policy cùng điều kiện. |
| AttendanceLogs reader, AnalyseWorkdays CLI | Quyền của action Workdays / quyền chạy console trên host | Không thêm mã `attendance_logs.*` hoặc `workdays.*`. Ghi CLI/web cần gate riêng áp dụng khi cutover được duyệt. |

Snapshot chưa thiếu mã cho phạm vi chuyển đổi, không cần SQL patch. Hiệu lực quyền và grant của từng tài khoản tại runtime chưa được xác minh. Quyền tác vụ V1 có phạm vi toàn cục; nếu cần ACL theo tổ chức, chốt mapping rồi mới cấp cho nhóm có phạm vi hạn chế. [Policy](../../src/Policy/WorkdaysTablePolicy.php) · [Controller V1](../../../hrm/src/Controller/AttendancesController.php#L344)

## Phase 15

Dùng mã từ snapshot `attendances.view` cho menu/index/list/detail/options/Employee Lookup, `attendances.create`, `attendances.edit`, `attendances.delete` cho Manual và `attendances.calculate` cho POST tính hoặc preview. Quyền tác vụ toàn cục như V1; lựa chọn đơn vị là điều kiện query. Snapshot có đủ năm mã. Grant runtime chưa kiểm và không cần SQL patch. [Policy](../../src/Policy/AttendancesTablePolicy.php)

## Phase 16.1 — Kiểm kê theo source ngày 2026-12-05

Mapping tĩnh cho 343 action V2. Policy lookup lấy authorize action từ body và tra code trực tiếp hoặc CrudTablePolicy. Các authorize động/helper phải được đối chiếu theo consumer. URL trong bảng là đường quy chiếu fallback, kiểm route explicit và ID khi chạy. Menu khai báo và quyền cấp thật cần đối soát riêng.

| Module | Action | Route/verb quy chiếu | Policy/action | Code và chứng cứ | API | Menu permission | UI | Test nhóm | Kiểm tra cần chạy |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| AppContractTypes | index | /app-contract-types GET | `AppContractTypesTablePolicy` index | `app_contract_types.view [patch]` | HTML/khác | app_contract_types.view | Menu | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| AppContractTypes | getAppContractTypes | /app-contract-types/get-app-contract-types GET | `AppContractTypesTablePolicy` view | `app_contract_types.view [patch]` | Opt-in | — | Grid/filter/lookup | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| AppContractTypes | view | /app-contract-types/view GET | `AppContractTypesTablePolicy` view | `app_contract_types.view [patch]` | Opt-in | — | Chi tiết | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| AppContractTypes | add | /app-contract-types/add POST | `AppContractTypesTablePolicy` add | `app_contract_types.create [patch]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| AppContractTypes | edit | /app-contract-types/edit PUT | `AppContractTypesTablePolicy` edit | `app_contract_types.edit [patch]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| AppContractTypes | delete | /app-contract-types/delete DELETE | `AppContractTypesTablePolicy` delete | `app_contract_types.delete [patch]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| AppendixContracts | getList | /appendix-contracts/get-list GET | `AppendixContractsTablePolicy` view | `appendix_contracts.view [dump]` | Opt-in | — | Grid/filter/lookup | Hợp đồng | 16.5 direct deny/allow, CSRF khi ghi |
| AppendixContracts | view | /appendix-contracts/view GET | `AppendixContractsTablePolicy` view | `appendix_contracts.view [dump]` | Opt-in | — | Chi tiết | Hợp đồng | 16.5 direct deny/allow, CSRF khi ghi |
| AppendixContracts | add | /appendix-contracts/add POST | `AppendixContractsTablePolicy` add | `appendix_contracts.create [dump]` | Opt-in | — | CrudUI/profile/workflow | Hợp đồng | 16.5 direct deny/allow, CSRF khi ghi |
| AppendixContracts | edit | /appendix-contracts/edit PUT | `AppendixContractsTablePolicy` edit | `appendix_contracts.edit [dump]` | Opt-in | — | CrudUI/profile/workflow | Hợp đồng | 16.5 direct deny/allow, CSRF khi ghi |
| AppendixContracts | delete | /appendix-contracts/delete DELETE | `AppendixContractsTablePolicy` delete | `appendix_contracts.delete [dump]` | Opt-in | — | CrudUI/profile/workflow | Hợp đồng | 16.5 direct deny/allow, CSRF khi ghi |
| AttGradeTypes | index | /att-grade-types GET | `AttGradeTypesTablePolicy` index | `att_grade_types.view [dump]` | HTML/khác | att_grade_types.view | Menu | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| AttGradeTypes | getList | /att-grade-types/get-list GET | `AttGradeTypesTablePolicy` view | `att_grade_types.view [dump]` | Opt-in | — | Grid/filter/lookup | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| AttGradeTypes | view | /att-grade-types/view GET | `AttGradeTypesTablePolicy` view | `att_grade_types.view [dump]` | Opt-in | — | Chi tiết | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| AttGradeTypes | getOptions | /att-grade-types/get-options GET | `AttGradeTypesTablePolicy` view | `att_grade_types.view [dump]` | Opt-in | — | Grid/filter/lookup | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| AttGradeTypes | add | /att-grade-types/add POST | `AttGradeTypesTablePolicy` add | `att_grade_types.create [dump]` | Opt-in | — | CrudUI/profile/workflow | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| AttGradeTypes | edit | /att-grade-types/edit PUT | `AttGradeTypesTablePolicy` edit | `att_grade_types.edit [dump]` | Opt-in | — | CrudUI/profile/workflow | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| AttGradeTypes | delete | /att-grade-types/delete DELETE | `AttGradeTypesTablePolicy` delete | `att_grade_types.delete [dump]` | Opt-in | — | CrudUI/profile/workflow | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| AttGrades | index | /att-grades GET | `AttGradesTablePolicy` index | `att_grades.view [dump]` | HTML/khác | att_grades.view | Menu | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| AttGrades | getList | /att-grades/get-list GET | `AttGradesTablePolicy` view | `att_grades.view [dump]` | Opt-in | — | Grid/filter/lookup | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| AttGrades | view | /att-grades/view GET | `AttGradesTablePolicy` view | `att_grades.view [dump]` | Opt-in | — | Chi tiết | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| AttGrades | getOptions | /att-grades/get-options GET | `AttGradesTablePolicy` view | `att_grades.view [dump]` | Opt-in | — | Grid/filter/lookup | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| AttGrades | add | /att-grades/add POST | `AttGradesTablePolicy` add | `att_grades.create [dump]` | Opt-in | — | CrudUI/profile/workflow | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| AttGrades | edit | /att-grades/edit PUT | `AttGradesTablePolicy` edit | `att_grades.edit [dump]` | Opt-in | — | CrudUI/profile/workflow | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| AttGrades | delete | /att-grades/delete DELETE | `AttGradesTablePolicy` delete | `att_grades.delete [dump]` | Opt-in | — | CrudUI/profile/workflow | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| Attendances | index | /attendances GET | `AttendancesTablePolicy` index | `attendances.view [dump]` | HTML/khác | attendances.view | Menu | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| Attendances | getList | /attendances/get-list GET | `AttendancesTablePolicy` view | `attendances.view [dump]` | Opt-in | — | Grid/filter/lookup | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| Attendances | getOptions | /attendances/get-options GET | `AttendancesTablePolicy` view | `attendances.view [dump]` | Opt-in | — | Grid/filter/lookup | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| Attendances | view | /attendances/view GET | `AttendancesTablePolicy` view | `attendances.view [dump]` | Opt-in | — | Chi tiết | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| Attendances | add | /attendances/add POST | `AttendancesTablePolicy` add | `attendances.create [dump]` | Opt-in | — | CrudUI/profile/workflow | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| Attendances | edit | /attendances/edit PUT, PATCH | `AttendancesTablePolicy` edit | `attendances.edit [dump]` | Opt-in | — | CrudUI/profile/workflow | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| Attendances | delete | /attendances/delete DELETE | `AttendancesTablePolicy` delete | `attendances.delete [dump]` | Opt-in | — | CrudUI/profile/workflow | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| Attendances | calculate | /attendances/calculate POST | `AttendancesTablePolicy` calculate | `attendances.calculate [dump]` | Opt-in | — | Theo nghiệp vụ | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| ContractTypes | index | /contract-types GET | `ContractTypesTablePolicy` index | `contract_types.view [patch]` | HTML/khác | contract_types.view | Menu | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| ContractTypes | getContractTypes | /contract-types/get-contract-types GET | `ContractTypesTablePolicy` view | `contract_types.view [patch]` | Opt-in | — | Grid/filter/lookup | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| ContractTypes | getOptions | /contract-types/get-options GET | `ContractTypesTablePolicy` view | `contract_types.view [patch]` | Opt-in | — | Grid/filter/lookup | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| ContractTypes | view | /contract-types/view GET | `ContractTypesTablePolicy` view | `contract_types.view [patch]` | Opt-in | — | Chi tiết | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| ContractTypes | add | /contract-types/add POST | `ContractTypesTablePolicy` add | `contract_types.create [patch]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| ContractTypes | edit | /contract-types/edit PUT | `ContractTypesTablePolicy` edit | `contract_types.edit [patch]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| ContractTypes | delete | /contract-types/delete DELETE | `ContractTypesTablePolicy` delete | `contract_types.delete [patch]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| Contracts | index | /contracts GET | `ContractsTablePolicy` index | `contracts.view [dump]` | HTML/khác | contracts.view | Menu | Hợp đồng | 16.5 direct deny/allow, CSRF khi ghi |
| Contracts | getList | /contracts/get-list GET | `ContractsTablePolicy` view | `contracts.view [dump]` | Opt-in | — | Grid/filter/lookup | Hợp đồng | 16.5 direct deny/allow, CSRF khi ghi |
| Contracts | add | /contracts/add GET | `ContractsTablePolicy` add/view | `contracts.create [dump]`, `contracts.view [dump]` | HTML/khác | — | CrudUI/profile/workflow | Hợp đồng | 16.5 direct deny/allow, CSRF khi ghi |
| Contracts | edit | /contracts/edit GET | `ContractsTablePolicy` edit/view | `contracts.edit [dump]`, `contracts.view [dump]` | HTML/khác | — | CrudUI/profile/workflow | Hợp đồng | 16.5 direct deny/allow, CSRF khi ghi |
| Contracts | details | /contracts/details GET | `ContractsTablePolicy` view | `contracts.view [dump]` | HTML/khác | — | Theo nghiệp vụ | Hợp đồng | 16.5 direct deny/allow, CSRF khi ghi |
| Contracts | view | /contracts/view GET | `ContractsTablePolicy` view | `contracts.view [dump]` | Opt-in | — | Chi tiết | Hợp đồng | 16.5 direct deny/allow, CSRF khi ghi |
| Contracts | saveNew | /contracts/save-new POST | `ContractsTablePolicy` add | `contracts.create [dump]` | Opt-in | — | CrudUI/profile/workflow | Hợp đồng | 16.5 direct deny/allow, CSRF khi ghi |
| Contracts | saveExisting | /contracts/save-existing PUT | `ContractsTablePolicy` edit | `contracts.edit [dump]` | Opt-in | — | CrudUI/profile/workflow | Hợp đồng | 16.5 direct deny/allow, CSRF khi ghi |
| Contracts | delete | /contracts/delete DELETE | `ContractsTablePolicy` delete | `contracts.delete [dump]` | Opt-in | — | CrudUI/profile/workflow | Hợp đồng | 16.5 direct deny/allow, CSRF khi ghi |
| Contracts | getOptions | /contracts/get-options GET | `ContractsTablePolicy` view | `contracts.view [dump]` | Opt-in | — | Grid/filter/lookup | Hợp đồng | 16.5 direct deny/allow, CSRF khi ghi |
| Currencies | index | /currencies GET | `CurrenciesTablePolicy` index | `currencies.view [patch]` | HTML/khác | currencies.view | Menu | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| Currencies | getCurrencies | /currencies/get-currencies GET | `CurrenciesTablePolicy` view | `currencies.view [patch]` | Opt-in | — | Grid/filter/lookup | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| Currencies | view | /currencies/view GET | `CurrenciesTablePolicy` view | `currencies.view [patch]` | Opt-in | — | Chi tiết | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| Currencies | add | /currencies/add POST | `CurrenciesTablePolicy` add | `currencies.create [patch]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| Currencies | edit | /currencies/edit PUT | `CurrenciesTablePolicy` edit | `currencies.edit [patch]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| Currencies | delete | /currencies/delete DELETE | `CurrenciesTablePolicy` delete | `currencies.delete [patch]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| Dashboard | index | / GET | `DashboardTablePolicy` | — | HTML/khác | null | Menu | System Core | 16.5 direct deny/allow, CSRF khi ghi |
| DemoCategories | index | /demo-categories GET | `DemoCategoriesTablePolicy` index | `demo_categories.view [dump]` | HTML/khác | demo_categories.view | Menu | Core/mẫu | 16.5 direct deny/allow, CSRF khi ghi |
| DemoCategories | getDemoCategories | /demo-categories/get-demo-categories GET | `DemoCategoriesTablePolicy` view | `demo_categories.view [dump]` | Opt-in | — | Grid/filter/lookup | Core/mẫu | 16.5 direct deny/allow, CSRF khi ghi |
| DemoCategories | view | /demo-categories/view GET | `DemoCategoriesTablePolicy` view | `demo_categories.view [dump]` | Opt-in | — | Chi tiết | Core/mẫu | 16.5 direct deny/allow, CSRF khi ghi |
| DemoCategories | add | /demo-categories/add POST | `DemoCategoriesTablePolicy` add | `demo_categories.create [dump]` | Opt-in | — | CrudUI/profile/workflow | Core/mẫu | 16.5 direct deny/allow, CSRF khi ghi |
| DemoCategories | edit | /demo-categories/edit PUT | `DemoCategoriesTablePolicy` edit | `demo_categories.edit [dump]` | Opt-in | — | CrudUI/profile/workflow | Core/mẫu | 16.5 direct deny/allow, CSRF khi ghi |
| DemoCategories | delete | /demo-categories/delete DELETE | `DemoCategoriesTablePolicy` delete | `demo_categories.delete [dump]` | Opt-in | — | CrudUI/profile/workflow | Core/mẫu | 16.5 direct deny/allow, CSRF khi ghi |
| DisciplineTypes | index | /discipline-types GET | `DisciplineTypesTablePolicy` index | `discipline_types.view [dump]` | HTML/khác | discipline_types.view | Menu | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| DisciplineTypes | getDisciplineTypes | /discipline-types/get-discipline-types GET | `DisciplineTypesTablePolicy` view | `discipline_types.view [dump]` | Opt-in | — | Grid/filter/lookup | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| DisciplineTypes | view | /discipline-types/view GET | `DisciplineTypesTablePolicy` view | `discipline_types.view [dump]` | Opt-in | — | Chi tiết | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| DisciplineTypes | add | /discipline-types/add POST | `DisciplineTypesTablePolicy` add | `discipline_types.create [dump]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| DisciplineTypes | edit | /discipline-types/edit PUT | `DisciplineTypesTablePolicy` edit | `discipline_types.edit [dump]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| DisciplineTypes | delete | /discipline-types/delete DELETE | `DisciplineTypesTablePolicy` delete | `discipline_types.delete [dump]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| Disciplines | index | /disciplines GET | `DisciplinesTablePolicy` index | `disciplines.view [dump]` | HTML/khác | disciplines.view | Menu | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| Disciplines | getList | /disciplines/get-list GET | `DisciplinesTablePolicy` view | `disciplines.view [dump]` | Opt-in | — | Grid/filter/lookup | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| Disciplines | getOptions | /disciplines/get-options GET | `DisciplinesTablePolicy` view | `disciplines.view [dump]` | Opt-in | — | Grid/filter/lookup | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| Disciplines | view | /disciplines/view GET | `DisciplinesTablePolicy` view | `disciplines.view [dump]` | Opt-in | — | Chi tiết | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| Disciplines | add | /disciplines/add POST | `DisciplinesTablePolicy` add | `disciplines.create [dump]` | Opt-in | — | CrudUI/profile/workflow | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| Disciplines | edit | /disciplines/edit PUT, POST | `DisciplinesTablePolicy` edit | `disciplines.edit [dump]` | Opt-in | — | CrudUI/profile/workflow | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| Disciplines | delete | /disciplines/delete DELETE | `DisciplinesTablePolicy` delete | `disciplines.delete [dump]` | Opt-in | — | CrudUI/profile/workflow | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| Disciplines | download | /disciplines/download GET | `DisciplinesTablePolicy` view | `disciplines.view [dump]` | Opt-in | — | Theo nghiệp vụ | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| DutyCreditRules | index | /duty-credit-rules GET | `DutyCreditRulesTablePolicy` index | `duty_credit_rules.view [dump]` | HTML/khác | duty_credit_rules.view | Menu | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| DutyCreditRules | getList | /duty-credit-rules/get-list GET | `DutyCreditRulesTablePolicy` view | `duty_credit_rules.view [dump]` | Opt-in | — | Grid/filter/lookup | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| DutyCreditRules | getOptions | /duty-credit-rules/get-options GET | `DutyCreditRulesTablePolicy` view | `duty_credit_rules.view [dump]` | Opt-in | — | Grid/filter/lookup | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| DutyCreditRules | view | /duty-credit-rules/view GET | `DutyCreditRulesTablePolicy` view | `duty_credit_rules.view [dump]` | Opt-in | — | Chi tiết | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| DutyCreditRules | add | /duty-credit-rules/add POST | `DutyCreditRulesTablePolicy` add | `duty_credit_rules.create [dump]` | Opt-in | — | CrudUI/profile/workflow | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| DutyCreditRules | edit | /duty-credit-rules/edit PUT, PATCH | `DutyCreditRulesTablePolicy` edit | `duty_credit_rules.edit [dump]` | Opt-in | — | CrudUI/profile/workflow | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| DutyCreditRules | delete | /duty-credit-rules/delete DELETE | `DutyCreditRulesTablePolicy` delete | `duty_credit_rules.delete [dump]` | Opt-in | — | CrudUI/profile/workflow | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| DutyDailyAdjustments | index | /duty-daily-adjustments GET | `DutyDailyAdjustmentsTablePolicy` index | `duty_daily_adjustments.view [dump]` | HTML/khác | duty_daily_adjustments.view | Menu | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| DutyDailyAdjustments | getList | /duty-daily-adjustments/get-list GET | `DutyDailyAdjustmentsTablePolicy` view | `duty_daily_adjustments.view [dump]` | Opt-in | — | Grid/filter/lookup | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| DutyDailyAdjustments | getOptions | /duty-daily-adjustments/get-options GET | `DutyDailyAdjustmentsTablePolicy` view | `duty_daily_adjustments.view [dump]` | Opt-in | — | Grid/filter/lookup | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| DutyDailyAdjustments | view | /duty-daily-adjustments/view GET | `DutyDailyAdjustmentsTablePolicy` view | `duty_daily_adjustments.view [dump]` | Opt-in | — | Chi tiết | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| DutyPolicies | index | /duty-policies GET | `DutyPoliciesTablePolicy` index | `duty_policies.view [dump]` | HTML/khác | duty_policies.view | Menu | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| DutyPolicies | getList | /duty-policies/get-list GET | `DutyPoliciesTablePolicy` view | `duty_policies.view [dump]` | Opt-in | — | Grid/filter/lookup | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| DutyPolicies | getOptions | /duty-policies/get-options GET | `DutyPoliciesTablePolicy` view | `duty_policies.view [dump]` | Opt-in | — | Grid/filter/lookup | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| DutyPolicies | view | /duty-policies/view GET | `DutyPoliciesTablePolicy` view | `duty_policies.view [dump]` | Opt-in | — | Chi tiết | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| DutyPolicies | add | /duty-policies/add POST | `DutyPoliciesTablePolicy` add | `duty_policies.create [dump]` | Opt-in | — | CrudUI/profile/workflow | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| DutyPolicies | edit | /duty-policies/edit PUT, PATCH | `DutyPoliciesTablePolicy` edit | `duty_policies.edit [dump]` | Opt-in | — | CrudUI/profile/workflow | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| DutyPolicies | delete | /duty-policies/delete DELETE | `DutyPoliciesTablePolicy` delete | `duty_policies.delete [dump]` | Opt-in | — | CrudUI/profile/workflow | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| DutyRests | index | /duty-rests GET | `DutyRestsTablePolicy` index | `duty_rests.view [dump]` | HTML/khác | duty_rests.view | Menu | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| DutyRests | getList | /duty-rests/get-list GET | `DutyRestsTablePolicy` view | `duty_rests.view [dump]` | Opt-in | — | Grid/filter/lookup | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| DutyRests | getOptions | /duty-rests/get-options GET | `DutyRestsTablePolicy` view | `duty_rests.view [dump]` | Opt-in | — | Grid/filter/lookup | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| DutyRests | view | /duty-rests/view GET | `DutyRestsTablePolicy` view | `duty_rests.view [dump]` | Opt-in | — | Chi tiết | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| DutyRests | add | /duty-rests/add POST | `DutyRestsTablePolicy` add | `duty_rests.create [dump]` | Opt-in | — | CrudUI/profile/workflow | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| DutyRests | edit | /duty-rests/edit PUT, PATCH | `DutyRestsTablePolicy` edit | `duty_rests.edit [dump]` | Opt-in | — | CrudUI/profile/workflow | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| DutyRests | delete | /duty-rests/delete DELETE | `DutyRestsTablePolicy` delete | `duty_rests.delete [dump]` | Opt-in | — | CrudUI/profile/workflow | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| DutyRests | submit | /duty-rests/submit POST | `DutyRestsTablePolicy` submit qua transition | `duty_rests.submit [dump]` | Opt-in | — | Theo nghiệp vụ | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| DutyRests | approve | /duty-rests/approve POST | `DutyRestsTablePolicy` approve qua transition | `duty_rests.approve [dump]` | Opt-in | — | Theo nghiệp vụ | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| DutyRests | reject | /duty-rests/reject POST | `DutyRestsTablePolicy` reject qua transition | `duty_rests.reject [dump]` | Opt-in | — | Theo nghiệp vụ | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| DutyRests | cancel | /duty-rests/cancel POST | `DutyRestsTablePolicy` cancel qua transition | `duty_rests.cancel [dump]` | Opt-in | — | Theo nghiệp vụ | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| DutyTypes | index | /duty-types GET | `DutyTypesTablePolicy` index | `duty_types.view [dump]` | HTML/khác | duty_types.view | Menu | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| DutyTypes | getList | /duty-types/get-list GET | `DutyTypesTablePolicy` view | `duty_types.view [dump]` | Opt-in | — | Grid/filter/lookup | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| DutyTypes | getOptions | /duty-types/get-options GET | `DutyTypesTablePolicy` view | `duty_types.view [dump]` | Opt-in | — | Grid/filter/lookup | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| DutyTypes | view | /duty-types/view GET | `DutyTypesTablePolicy` view | `duty_types.view [dump]` | Opt-in | — | Chi tiết | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| DutyTypes | add | /duty-types/add POST | `DutyTypesTablePolicy` add | `duty_types.create [dump]` | Opt-in | — | CrudUI/profile/workflow | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| DutyTypes | edit | /duty-types/edit PUT, PATCH | `DutyTypesTablePolicy` edit | `duty_types.edit [dump]` | Opt-in | — | CrudUI/profile/workflow | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| DutyTypes | delete | /duty-types/delete DELETE | `DutyTypesTablePolicy` delete | `duty_types.delete [dump]` | Opt-in | — | CrudUI/profile/workflow | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| Educations | index | /educations GET | `EducationsTablePolicy` index | `educations.view [dump]` | HTML/khác | educations.view | Menu | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| Educations | getEducations | /educations/get-educations GET | `EducationsTablePolicy` view | `educations.view [dump]` | Opt-in | — | Grid/filter/lookup | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| Educations | getOptions | /educations/get-options GET | `EducationsTablePolicy` view | `educations.view [dump]` | Opt-in | — | Grid/filter/lookup | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| Educations | view | /educations/view GET | `EducationsTablePolicy` view | `educations.view [dump]` | Opt-in | — | Chi tiết | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| Educations | add | /educations/add POST | `EducationsTablePolicy` add | `educations.create [dump]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| Educations | edit | /educations/edit PUT | `EducationsTablePolicy` edit | `educations.edit [dump]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| Educations | delete | /educations/delete DELETE | `EducationsTablePolicy` delete | `educations.delete [dump]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeBankAccounts | index | /employee-bank-accounts GET | `EmployeeBankAccountsTablePolicy` index | `employee_bank_accounts.view [dump]` | HTML/khác | employee_bank_accounts.view | Menu | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeBankAccounts | getList | /employee-bank-accounts/get-list GET | `EmployeeBankAccountsTablePolicy` view | `employee_bank_accounts.view [dump]` | Opt-in | — | Grid/filter/lookup | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeBankAccounts | getOptions | /employee-bank-accounts/get-options GET | `EmployeeBankAccountsTablePolicy` view | `employee_bank_accounts.view [dump]` | Opt-in | — | Grid/filter/lookup | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeBankAccounts | view | /employee-bank-accounts/view GET | `EmployeeBankAccountsTablePolicy` view | `employee_bank_accounts.view [dump]` | Opt-in | — | Chi tiết | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeBankAccounts | add | /employee-bank-accounts/add POST | `EmployeeBankAccountsTablePolicy` add | `employee_bank_accounts.create [dump]` | Opt-in | — | CrudUI/profile/workflow | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeBankAccounts | edit | /employee-bank-accounts/edit PUT | `EmployeeBankAccountsTablePolicy` edit | `employee_bank_accounts.edit [dump]` | Opt-in | — | CrudUI/profile/workflow | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeBankAccounts | delete | /employee-bank-accounts/delete DELETE | `EmployeeBankAccountsTablePolicy` delete | `employee_bank_accounts.delete [dump]` | Opt-in | — | CrudUI/profile/workflow | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeCertificates | index | /employee-certificates GET | `EmployeeCertificatesTablePolicy` index | `employee_certificates.view [dump]` | HTML/khác | employee_certificates.view | Menu | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeCertificates | getList | /employee-certificates/get-list GET | `EmployeeCertificatesTablePolicy` view | `employee_certificates.view [dump]` | Opt-in | — | Grid/filter/lookup | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeCertificates | view | /employee-certificates/view GET | `EmployeeCertificatesTablePolicy` view | `employee_certificates.view [dump]` | Opt-in | — | Chi tiết | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeCertificates | add | /employee-certificates/add POST | `EmployeeCertificatesTablePolicy` add | `employee_certificates.create [dump]` | Opt-in | — | CrudUI/profile/workflow | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeCertificates | edit | /employee-certificates/edit PUT | `EmployeeCertificatesTablePolicy` edit | `employee_certificates.edit [dump]` | Opt-in | — | CrudUI/profile/workflow | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeCertificates | delete | /employee-certificates/delete DELETE | `EmployeeCertificatesTablePolicy` delete | `employee_certificates.delete [dump]` | Opt-in | — | CrudUI/profile/workflow | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeDocumentRequests | index | /employee-document-requests GET | `EmployeeDocumentRequestsTablePolicy` index | `employee_document_requests.view [dump]` | HTML/khác | employee_document_requests.view | Menu | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeDocumentRequests | getList | /employee-document-requests/get-list GET | `EmployeeDocumentRequestsTablePolicy` view | `employee_document_requests.view [dump]` | Opt-in | — | Grid/filter/lookup | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeDocumentRequests | getOptions | /employee-document-requests/get-options GET | `EmployeeDocumentRequestsTablePolicy` view | `employee_document_requests.view [dump]` | Opt-in | — | Grid/filter/lookup | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeDocumentRequests | view | /employee-document-requests/view GET | `EmployeeDocumentRequestsTablePolicy` view | `employee_document_requests.view [dump]` | Opt-in | — | Chi tiết | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeDocumentRequests | add | /employee-document-requests/add POST | `EmployeeDocumentRequestsTablePolicy` add | `employee_document_requests.create [dump]` | Opt-in | — | CrudUI/profile/workflow | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeDocumentRequests | edit | /employee-document-requests/edit PUT | `EmployeeDocumentRequestsTablePolicy` edit | `employee_document_requests.edit [dump]` | Opt-in | — | CrudUI/profile/workflow | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeDocumentRequests | delete | /employee-document-requests/delete DELETE | `EmployeeDocumentRequestsTablePolicy` delete | `employee_document_requests.delete [dump]` | Opt-in | — | CrudUI/profile/workflow | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeDuties | index | /employee-duties GET | `EmployeeDutiesTablePolicy` index | `employee_duties.view [dump]` | HTML/khác | employee_duties.view | Menu | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeDuties | getList | /employee-duties/get-list GET | `EmployeeDutiesTablePolicy` view | `employee_duties.view [dump]` | Opt-in | — | Grid/filter/lookup | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeDuties | getOptions | /employee-duties/get-options GET | `EmployeeDutiesTablePolicy` view | `employee_duties.view [dump]` | Opt-in | — | Grid/filter/lookup | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeDuties | view | /employee-duties/view GET | `EmployeeDutiesTablePolicy` view | `employee_duties.view [dump]` | Opt-in | — | Chi tiết | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeDuties | add | /employee-duties/add POST | `EmployeeDutiesTablePolicy` add | `employee_duties.create [dump]` | Opt-in | — | CrudUI/profile/workflow | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeDuties | edit | /employee-duties/edit PUT, PATCH | `EmployeeDutiesTablePolicy` edit | `employee_duties.edit [dump]` | Opt-in | — | CrudUI/profile/workflow | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeDuties | delete | /employee-duties/delete DELETE | `EmployeeDutiesTablePolicy` delete | `employee_duties.delete [dump]` | Opt-in | — | CrudUI/profile/workflow | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeDuties | submit | /employee-duties/submit POST | `EmployeeDutiesTablePolicy` submit qua transition | `employee_duties.submit [dump]` | Opt-in | — | Theo nghiệp vụ | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeDuties | approve | /employee-duties/approve POST | `EmployeeDutiesTablePolicy` approve qua transition | `employee_duties.approve [dump]` | Opt-in | — | Theo nghiệp vụ | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeDuties | reject | /employee-duties/reject POST | `EmployeeDutiesTablePolicy` reject qua transition | `employee_duties.reject [dump]` | Opt-in | — | Theo nghiệp vụ | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeDuties | cancel | /employee-duties/cancel POST | `EmployeeDutiesTablePolicy` cancel qua transition | `employee_duties.cancel [dump]` | Opt-in | — | Theo nghiệp vụ | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeDuties | calendar | /employee-duties/calendar GET | `EmployeeDutiesTablePolicy` view | `employee_duties.view [dump]` | HTML/khác | — | Theo nghiệp vụ | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeDuties | getCalendar | /employee-duties/get-calendar GET | `EmployeeDutiesTablePolicy` view | `employee_duties.view [dump]` | Opt-in | — | Grid/filter/lookup | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeGroups | index | /employee-groups GET | `EmployeeGroupsTablePolicy` index | `employee_groups.view [dump]` | HTML/khác | employee_groups.view | Menu | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeGroups | getEmployeeGroups | /employee-groups/get-employee-groups GET | `EmployeeGroupsTablePolicy` view | `employee_groups.view [dump]` | Opt-in | — | Grid/filter/lookup | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeGroups | view | /employee-groups/view GET | `EmployeeGroupsTablePolicy` view | `employee_groups.view [dump]` | Opt-in | — | Chi tiết | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeGroups | add | /employee-groups/add POST | `EmployeeGroupsTablePolicy` add | `employee_groups.create [dump]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeGroups | edit | /employee-groups/edit PUT | `EmployeeGroupsTablePolicy` edit | `employee_groups.edit [dump]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeGroups | delete | /employee-groups/delete DELETE | `EmployeeGroupsTablePolicy` delete | `employee_groups.delete [dump]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeLevels | index | /employee-levels GET | `EmployeeLevelsTablePolicy` index | `employee_levels.view [dump]` | HTML/khác | employee_levels.view | Menu | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeLevels | getEmployeeLevels | /employee-levels/get-employee-levels GET | `EmployeeLevelsTablePolicy` view | `employee_levels.view [dump]` | Opt-in | — | Grid/filter/lookup | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeLevels | view | /employee-levels/view GET | `EmployeeLevelsTablePolicy` view | `employee_levels.view [dump]` | Opt-in | — | Chi tiết | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeLevels | add | /employee-levels/add POST | `EmployeeLevelsTablePolicy` add | `employee_levels.create [dump]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeLevels | edit | /employee-levels/edit PUT | `EmployeeLevelsTablePolicy` edit | `employee_levels.edit [dump]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeLevels | delete | /employee-levels/delete DELETE | `EmployeeLevelsTablePolicy` delete | `employee_levels.delete [dump]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeQualifications | index | /employee-qualifications GET | `EmployeeQualificationsTablePolicy` index | `employee_qualifications.view [dump]` | HTML/khác | employee_qualifications.view | Menu | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeQualifications | getList | /employee-qualifications/get-list GET | `EmployeeQualificationsTablePolicy` view | `employee_qualifications.view [dump]` | Opt-in | — | Grid/filter/lookup | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeQualifications | getOptions | /employee-qualifications/get-options GET | `EmployeeQualificationsTablePolicy` view | `employee_qualifications.view [dump]` | Opt-in | — | Grid/filter/lookup | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeQualifications | view | /employee-qualifications/view GET | `EmployeeQualificationsTablePolicy` view | `employee_qualifications.view [dump]` | Opt-in | — | Chi tiết | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeQualifications | add | /employee-qualifications/add POST | `EmployeeQualificationsTablePolicy` add | `employee_qualifications.create [dump]` | Opt-in | — | CrudUI/profile/workflow | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeQualifications | edit | /employee-qualifications/edit PUT | `EmployeeQualificationsTablePolicy` edit | `employee_qualifications.edit [dump]` | Opt-in | — | CrudUI/profile/workflow | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeQualifications | delete | /employee-qualifications/delete DELETE | `EmployeeQualificationsTablePolicy` delete | `employee_qualifications.delete [dump]` | Opt-in | — | CrudUI/profile/workflow | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeTypes | index | /employee-types GET | `EmployeeTypesTablePolicy` index | `employee_types.view [dump]` | HTML/khác | employee_types.view | Menu | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeTypes | getEmployeeTypes | /employee-types/get-employee-types GET | `EmployeeTypesTablePolicy` view | `employee_types.view [dump]` | Opt-in | — | Grid/filter/lookup | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeTypes | view | /employee-types/view GET | `EmployeeTypesTablePolicy` view | `employee_types.view [dump]` | Opt-in | — | Chi tiết | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeTypes | add | /employee-types/add POST | `EmployeeTypesTablePolicy` add | `employee_types.create [dump]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeTypes | edit | /employee-types/edit PUT | `EmployeeTypesTablePolicy` edit | `employee_types.edit [dump]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| EmployeeTypes | delete | /employee-types/delete DELETE | `EmployeeTypesTablePolicy` delete | `employee_types.delete [dump]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| Employees | index | /employees GET | `EmployeesTablePolicy` index | `employees.view [dump]` | HTML/khác | employees.view | Menu | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| Employees | getList | /employees/get-list GET | `EmployeesTablePolicy` view | `employees.view [dump]` | Opt-in | — | Grid/filter/lookup | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| Employees | add | /employees/add GET | `EmployeesTablePolicy` add/view | `employees.create [dump]`, `employees.view [dump]` | HTML/khác | — | CrudUI/profile/workflow | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| Employees | edit | /employees/edit GET | `EmployeesTablePolicy` edit/view | `employees.edit [patch]`, `employees.view [dump]` | HTML/khác | — | CrudUI/profile/workflow | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| Employees | profile | /employees/profile GET | `EmployeesTablePolicy` view | `employees.view [dump]` | HTML/khác | — | Theo nghiệp vụ | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| Employees | view | /employees/view GET | `EmployeesTablePolicy` view | `employees.view [dump]` | Opt-in | — | Chi tiết | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| Employees | getOptions | /employees/get-options GET | `EmployeesTablePolicy` view | `employees.view [dump]` | Opt-in | — | Grid/filter/lookup | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| Employees | lookup | /employees/lookup GET | `EmployeesTablePolicy` view | `employees.view [dump]` | Opt-in | — | Grid/filter/lookup | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| Employees | saveNew | /employees/save-new POST | `EmployeesTablePolicy` add | `employees.create [dump]` | Opt-in | — | CrudUI/profile/workflow | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| Employees | saveExisting | /employees/save-existing PUT | `EmployeesTablePolicy` edit | `employees.edit [patch]` | Opt-in | — | CrudUI/profile/workflow | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| Employees | delete | /employees/delete DELETE | `EmployeesTablePolicy` delete | `employees.delete [dump]` | Opt-in | — | CrudUI/profile/workflow | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| Ethnics | index | /ethnics GET | `EthnicsTablePolicy` index | `ethnics.view [dump]` | HTML/khác | ethnics.view | Menu | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| Ethnics | getEthnics | /ethnics/get-ethnics GET | `EthnicsTablePolicy` view | `ethnics.view [dump]` | Opt-in | — | Grid/filter/lookup | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| Ethnics | view | /ethnics/view GET | `EthnicsTablePolicy` view | `ethnics.view [dump]` | Opt-in | — | Chi tiết | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| Ethnics | add | /ethnics/add POST | `EthnicsTablePolicy` add | `ethnics.create [dump]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| Ethnics | edit | /ethnics/edit PUT | `EthnicsTablePolicy` edit | `ethnics.edit [dump]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| Ethnics | delete | /ethnics/delete DELETE | `EthnicsTablePolicy` delete | `ethnics.delete [dump]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| FaultTypes | index | /fault-types GET | `FaultTypesTablePolicy` index | `fault_types.view [dump]` | HTML/khác | fault_types.view | Menu | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| FaultTypes | getFaultTypes | /fault-types/get-fault-types GET | `FaultTypesTablePolicy` view | `fault_types.view [dump]` | Opt-in | — | Grid/filter/lookup | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| FaultTypes | view | /fault-types/view GET | `FaultTypesTablePolicy` view | `fault_types.view [dump]` | Opt-in | — | Chi tiết | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| FaultTypes | add | /fault-types/add POST | `FaultTypesTablePolicy` add | `fault_types.create [dump]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| FaultTypes | edit | /fault-types/edit PUT | `FaultTypesTablePolicy` edit | `fault_types.edit [dump]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| FaultTypes | delete | /fault-types/delete DELETE | `FaultTypesTablePolicy` delete | `fault_types.delete [dump]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| Graduations | index | /graduations GET | `GraduationsTablePolicy` index | `graduations.view [dump]` | HTML/khác | graduations.view | Menu | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| Graduations | getGraduations | /graduations/get-graduations GET | `GraduationsTablePolicy` view | `graduations.view [dump]` | Opt-in | — | Grid/filter/lookup | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| Graduations | view | /graduations/view GET | `GraduationsTablePolicy` view | `graduations.view [dump]` | Opt-in | — | Chi tiết | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| Graduations | add | /graduations/add POST | `GraduationsTablePolicy` add | `graduations.create [dump]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| Graduations | edit | /graduations/edit PUT | `GraduationsTablePolicy` edit | `graduations.edit [dump]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| Graduations | delete | /graduations/delete DELETE | `GraduationsTablePolicy` delete | `graduations.delete [dump]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| JobTitles | index | /job-titles GET | `JobTitlesTablePolicy` index | `job_titles.view [dump]` | HTML/khác | job_titles.view | Menu | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| JobTitles | getJobTitles | /job-titles/get-job-titles GET | `JobTitlesTablePolicy` view | `job_titles.view [dump]` | Opt-in | — | Grid/filter/lookup | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| JobTitles | getOptions | /job-titles/get-options GET | `JobTitlesTablePolicy` view | `job_titles.view [dump]` | Opt-in | — | Grid/filter/lookup | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| JobTitles | view | /job-titles/view GET | `JobTitlesTablePolicy` view | `job_titles.view [dump]` | Opt-in | — | Chi tiết | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| JobTitles | add | /job-titles/add POST | `JobTitlesTablePolicy` add | `job_titles.create [dump]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| JobTitles | edit | /job-titles/edit PUT | `JobTitlesTablePolicy` edit | `job_titles.edit [dump]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| JobTitles | delete | /job-titles/delete DELETE | `JobTitlesTablePolicy` delete | `job_titles.delete [dump]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| LaborForms | index | /labor-forms GET | `LaborFormsTablePolicy` index | `labor_forms.view [dump]` | HTML/khác | labor_forms.view | Menu | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| LaborForms | getLaborForms | /labor-forms/get-labor-forms GET | `LaborFormsTablePolicy` view | `labor_forms.view [dump]` | Opt-in | — | Grid/filter/lookup | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| LaborForms | getOptions | /labor-forms/get-options GET | `LaborFormsTablePolicy` view | `labor_forms.view [dump]` | Opt-in | — | Grid/filter/lookup | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| LaborForms | view | /labor-forms/view GET | `LaborFormsTablePolicy` view | `labor_forms.view [dump]` | Opt-in | — | Chi tiết | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| LaborForms | add | /labor-forms/add POST | `LaborFormsTablePolicy` add | `labor_forms.create [dump]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| LaborForms | edit | /labor-forms/edit PUT | `LaborFormsTablePolicy` edit | `labor_forms.edit [dump]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| LaborForms | delete | /labor-forms/delete DELETE | `LaborFormsTablePolicy` delete | `labor_forms.delete [dump]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| LaborTypes | index | /labor-types GET | `LaborTypesTablePolicy` index | `labor_types.view [dump]` | HTML/khác | labor_types.view | Menu | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| LaborTypes | getLaborTypes | /labor-types/get-labor-types GET | `LaborTypesTablePolicy` view | `labor_types.view [dump]` | Opt-in | — | Grid/filter/lookup | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| LaborTypes | view | /labor-types/view GET | `LaborTypesTablePolicy` view | `labor_types.view [dump]` | Opt-in | — | Chi tiết | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| LaborTypes | add | /labor-types/add POST | `LaborTypesTablePolicy` add | `labor_types.create [dump]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| LaborTypes | edit | /labor-types/edit PUT | `LaborTypesTablePolicy` edit | `labor_types.edit [dump]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| LaborTypes | delete | /labor-types/delete DELETE | `LaborTypesTablePolicy` delete | `labor_types.delete [dump]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| LeaveDays | index | /leave-days GET | `LeaveDaysTablePolicy` index | `leave_days.view [dump]` | HTML/khác | leave_days.view | Menu | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| LeaveDays | getList | /leave-days/get-list GET | `LeaveDaysTablePolicy` view | `leave_days.view [dump]` | Opt-in | — | Grid/filter/lookup | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| LeaveDays | view | /leave-days/view GET | `LeaveDaysTablePolicy` view | `leave_days.view [dump]` | Opt-in | — | Chi tiết | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| LeaveDays | getOptions | /leave-days/get-options GET | `LeaveDaysTablePolicy` view | `leave_days.view [dump]` | Opt-in | — | Grid/filter/lookup | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| LeaveDays | add | /leave-days/add POST | `LeaveDaysTablePolicy` add | `leave_days.create [dump]` | Opt-in | — | CrudUI/profile/workflow | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| LeaveDays | edit | /leave-days/edit PUT, PATCH | `LeaveDaysTablePolicy` edit | `leave_days.edit [dump]` | Opt-in | — | CrudUI/profile/workflow | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| LeaveDays | delete | /leave-days/delete DELETE | `LeaveDaysTablePolicy` delete | `leave_days.delete [dump]` | Opt-in | — | CrudUI/profile/workflow | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| LeaveTypes | index | /leave-types GET | `LeaveTypesTablePolicy` index | `leave_types.view [patch]` | HTML/khác | leave_types.view | Menu | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| LeaveTypes | getList | /leave-types/get-list GET | `LeaveTypesTablePolicy` view | `leave_types.view [patch]` | Opt-in | — | Grid/filter/lookup | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| LeaveTypes | view | /leave-types/view GET | `LeaveTypesTablePolicy` view | `leave_types.view [patch]` | Opt-in | — | Chi tiết | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| LeaveTypes | add | /leave-types/add POST | `LeaveTypesTablePolicy` add | `leave_types.create [patch]` | Opt-in | — | CrudUI/profile/workflow | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| LeaveTypes | edit | /leave-types/edit PUT | `LeaveTypesTablePolicy` edit | `leave_types.edit [patch]` | Opt-in | — | CrudUI/profile/workflow | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| LeaveTypes | delete | /leave-types/delete DELETE | `LeaveTypesTablePolicy` delete | `leave_types.delete [patch]` | Opt-in | — | CrudUI/profile/workflow | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| OrgRosters | index | /org-rosters GET | `OrgRostersTablePolicy` index | `org_rosters.view [dump]` | HTML/khác | org_rosters.view | Menu | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| OrgRosters | getList | /org-rosters/get-list GET | `OrgRostersTablePolicy` view | `org_rosters.view [dump]` | Opt-in | — | Grid/filter/lookup | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| OrgRosters | view | /org-rosters/view GET | `OrgRostersTablePolicy` view | `org_rosters.view [dump]` | Opt-in | — | Chi tiết | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| OrgRosters | getOptions | /org-rosters/get-options GET | `OrgRostersTablePolicy` view | `org_rosters.view [dump]` | Opt-in | — | Grid/filter/lookup | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| OrgRosters | add | /org-rosters/add POST | `OrgRostersTablePolicy` add | `org_rosters.create [dump]` | Opt-in | — | CrudUI/profile/workflow | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| OrgRosters | edit | /org-rosters/edit PUT | `OrgRostersTablePolicy` edit | `org_rosters.edit [dump]` | Opt-in | — | CrudUI/profile/workflow | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| OrgRosters | delete | /org-rosters/delete DELETE | `OrgRostersTablePolicy` delete | `org_rosters.delete [dump]` | Opt-in | — | CrudUI/profile/workflow | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| OrgStructures | index | /org-structures GET | `OrgStructuresTablePolicy` index | `org_structures.view [dump]` | HTML/khác | org_structures.view | Menu | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| OrgStructures | getTree | /org-structures/get-tree GET | `OrgStructuresTablePolicy` view | `org_structures.view [dump]` | Opt-in | — | Grid/filter/lookup | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| OrgStructures | getOptions | /org-structures/get-options GET | `OrgStructuresTablePolicy` view | `org_structures.view [dump]` | Opt-in | — | Grid/filter/lookup | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| OrgStructures | view | /org-structures/view GET | `OrgStructuresTablePolicy` view | `org_structures.view [dump]` | Opt-in | — | Chi tiết | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| OrgStructures | add | /org-structures/add POST | `OrgStructuresTablePolicy` add | `org_structures.create [dump]` | Opt-in | — | CrudUI/profile/workflow | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| OrgStructures | edit | /org-structures/edit PUT | `OrgStructuresTablePolicy` edit | `org_structures.edit [dump]` | Opt-in | — | CrudUI/profile/workflow | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| OrgStructures | delete | /org-structures/delete DELETE | `OrgStructuresTablePolicy` delete | `org_structures.delete [dump]` | Opt-in | — | CrudUI/profile/workflow | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| Overtimes | index | /overtimes GET | `OvertimesTablePolicy` index | `overtimes.view [dump]` | HTML/khác | overtimes.view | Menu | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| Overtimes | getList | /overtimes/get-list GET | `OvertimesTablePolicy` view | `overtimes.view [dump]` | Opt-in | — | Grid/filter/lookup | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| Overtimes | view | /overtimes/view GET | `OvertimesTablePolicy` view | `overtimes.view [dump]` | Opt-in | — | Chi tiết | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| Overtimes | getOptions | /overtimes/get-options GET | `OvertimesTablePolicy` view | `overtimes.view [dump]` | Opt-in | — | Grid/filter/lookup | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| Overtimes | add | /overtimes/add POST | `OvertimesTablePolicy` add | `overtimes.create [dump]` | Opt-in | — | CrudUI/profile/workflow | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| Overtimes | edit | /overtimes/edit PUT, PATCH | `OvertimesTablePolicy` edit | `overtimes.edit [dump]` | Opt-in | — | CrudUI/profile/workflow | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| Overtimes | delete | /overtimes/delete DELETE | `OvertimesTablePolicy` delete | `overtimes.delete [dump]` | Opt-in | — | CrudUI/profile/workflow | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| Permissions | index | /permissions GET | `PermissionsTablePolicy` index | `permissions.view [dump]` | HTML/khác | permissions.view | Menu | System Core | 16.5 direct deny/allow, CSRF khi ghi |
| Permissions | getRoles | /permissions/get-roles GET | `PermissionsTablePolicy` getRoles | `permissions.view [dump]` | JSON Core ngoài manifest | — | Grid/filter/lookup | System Core | 16.5 direct deny/allow, CSRF khi ghi |
| Permissions | getRolePermissions | /permissions/get-role-permissions GET | `PermissionsTablePolicy` getRolePermissions | `permissions.view [dump]` | JSON Core ngoài manifest | — | Grid/filter/lookup | System Core | 16.5 direct deny/allow, CSRF khi ghi |
| Permissions | assignRolePermissions | /permissions/assign-role-permissions PUT | `PermissionsTablePolicy` assignRolePermissions | `permissions.assign [dump]` | JSON Core ngoài manifest | — | Theo nghiệp vụ | System Core | 16.5 direct deny/allow, CSRF khi ghi |
| Permissions | getUsers | /permissions/get-users GET | `PermissionsTablePolicy` getUsers | `permissions.view [dump]` | JSON Core ngoài manifest | — | Grid/filter/lookup | System Core | 16.5 direct deny/allow, CSRF khi ghi |
| Permissions | getUserPermissions | /permissions/get-user-permissions GET | `PermissionsTablePolicy` getUserPermissions | `permissions.view [dump]` | JSON Core ngoài manifest | — | Grid/filter/lookup | System Core | 16.5 direct deny/allow, CSRF khi ghi |
| Permissions | assignUserPermissions | /permissions/assign-user-permissions PUT | `PermissionsTablePolicy` assignUserPermissions | `permissions.assign [dump]` | JSON Core ngoài manifest | — | Theo nghiệp vụ | System Core | 16.5 direct deny/allow, CSRF khi ghi |
| Positions | index | /positions GET | `PositionsTablePolicy` index | `positions.view [dump]` | HTML/khác | positions.view | Menu | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| Positions | getPositions | /positions/get-positions GET | `PositionsTablePolicy` view | `positions.view [dump]` | Opt-in | — | Grid/filter/lookup | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| Positions | getOptions | /positions/get-options GET | `PositionsTablePolicy` view | `positions.view [dump]` | Opt-in | — | Grid/filter/lookup | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| Positions | view | /positions/view GET | `PositionsTablePolicy` view | `positions.view [dump]` | Opt-in | — | Chi tiết | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| Positions | add | /positions/add POST | `PositionsTablePolicy` add | `positions.create [dump]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| Positions | edit | /positions/edit PUT | `PositionsTablePolicy` edit | `positions.edit [dump]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| Positions | delete | /positions/delete DELETE | `PositionsTablePolicy` delete | `positions.delete [dump]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| ReasonResigns | index | /reason-resigns GET | `ReasonResignsTablePolicy` index | `reason_resigns.view [dump]` | HTML/khác | reason_resigns.view | Menu | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| ReasonResigns | getReasonResigns | /reason-resigns/get-reason-resigns GET | `ReasonResignsTablePolicy` view | `reason_resigns.view [dump]` | Opt-in | — | Grid/filter/lookup | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| ReasonResigns | view | /reason-resigns/view GET | `ReasonResignsTablePolicy` view | `reason_resigns.view [dump]` | Opt-in | — | Chi tiết | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| ReasonResigns | add | /reason-resigns/add POST | `ReasonResignsTablePolicy` add | `reason_resigns.create [dump]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| ReasonResigns | edit | /reason-resigns/edit PUT | `ReasonResignsTablePolicy` edit | `reason_resigns.edit [dump]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| ReasonResigns | delete | /reason-resigns/delete DELETE | `ReasonResignsTablePolicy` delete | `reason_resigns.delete [dump]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| Regions | index | /regions GET | `RegionsTablePolicy` index | `regions.view [dump]` | HTML/khác | regions.view | Menu | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| Regions | getRegions | /regions/get-regions GET | `RegionsTablePolicy` view | `regions.view [dump]` | Opt-in | — | Grid/filter/lookup | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| Regions | view | /regions/view GET | `RegionsTablePolicy` view | `regions.view [dump]` | Opt-in | — | Chi tiết | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| Regions | add | /regions/add POST | `RegionsTablePolicy` add | `regions.create [dump]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| Regions | edit | /regions/edit PUT | `RegionsTablePolicy` edit | `regions.edit [dump]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| Regions | delete | /regions/delete DELETE | `RegionsTablePolicy` delete | `regions.delete [dump]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| Religions | index | /religions GET | `ReligionsTablePolicy` index | `religions.view [dump]` | HTML/khác | religions.view | Menu | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| Religions | getReligions | /religions/get-religions GET | `ReligionsTablePolicy` view | `religions.view [dump]` | Opt-in | — | Grid/filter/lookup | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| Religions | view | /religions/view GET | `ReligionsTablePolicy` view | `religions.view [dump]` | Opt-in | — | Chi tiết | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| Religions | add | /religions/add POST | `ReligionsTablePolicy` add | `religions.create [dump]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| Religions | edit | /religions/edit PUT | `ReligionsTablePolicy` edit | `religions.edit [dump]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| Religions | delete | /religions/delete DELETE | `ReligionsTablePolicy` delete | `religions.delete [dump]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| RewardTypes | index | /reward-types GET | `RewardTypesTablePolicy` index | `reward_types.view [dump]` | HTML/khác | reward_types.view | Menu | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| RewardTypes | getRewardTypes | /reward-types/get-reward-types GET | `RewardTypesTablePolicy` view | `reward_types.view [dump]` | Opt-in | — | Grid/filter/lookup | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| RewardTypes | view | /reward-types/view GET | `RewardTypesTablePolicy` view | `reward_types.view [dump]` | Opt-in | — | Chi tiết | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| RewardTypes | add | /reward-types/add POST | `RewardTypesTablePolicy` add | `reward_types.create [dump]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| RewardTypes | edit | /reward-types/edit PUT | `RewardTypesTablePolicy` edit | `reward_types.edit [dump]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| RewardTypes | delete | /reward-types/delete DELETE | `RewardTypesTablePolicy` delete | `reward_types.delete [dump]` | Opt-in | — | CrudUI/profile/workflow | Danh mục nhân sự | 16.5 direct deny/allow, CSRF khi ghi |
| Rewards | index | /rewards GET | `RewardsTablePolicy` index | `rewards.view [dump]` | HTML/khác | rewards.view | Menu | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| Rewards | getList | /rewards/get-list GET | `RewardsTablePolicy` view | `rewards.view [dump]` | Opt-in | — | Grid/filter/lookup | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| Rewards | getOptions | /rewards/get-options GET | `RewardsTablePolicy` view | `rewards.view [dump]` | Opt-in | — | Grid/filter/lookup | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| Rewards | view | /rewards/view GET | `RewardsTablePolicy` view | `rewards.view [dump]` | Opt-in | — | Chi tiết | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| Rewards | add | /rewards/add POST | `RewardsTablePolicy` add | `rewards.create [dump]` | Opt-in | — | CrudUI/profile/workflow | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| Rewards | edit | /rewards/edit PUT, POST | `RewardsTablePolicy` edit | `rewards.edit [dump]` | Opt-in | — | CrudUI/profile/workflow | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| Rewards | delete | /rewards/delete DELETE | `RewardsTablePolicy` delete | `rewards.delete [dump]` | Opt-in | — | CrudUI/profile/workflow | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| Rewards | download | /rewards/download GET | `RewardsTablePolicy` view | `rewards.view [dump]` | Opt-in | — | Theo nghiệp vụ | Tổ chức và hồ sơ | 16.5 direct deny/allow, CSRF khi ghi |
| Roles | index | /roles GET | `RolesTablePolicy` index | `roles.view [dump]` | HTML/khác | roles.view | Menu | System Core | 16.5 direct deny/allow, CSRF khi ghi |
| Roles | getRoles | /roles/get-roles GET | `RolesTablePolicy` getRoles | `roles.view [dump]` | JSON Core ngoài manifest | — | Grid/filter/lookup | System Core | 16.5 direct deny/allow, CSRF khi ghi |
| Roles | view | /roles/view GET | `RolesTablePolicy` view | `roles.view [dump]` | JSON Core ngoài manifest | — | Chi tiết | System Core | 16.5 direct deny/allow, CSRF khi ghi |
| Roles | add | /roles/add POST | `RolesTablePolicy` add | `roles.create [dump]` | JSON Core ngoài manifest | — | CrudUI/profile/workflow | System Core | 16.5 direct deny/allow, CSRF khi ghi |
| Roles | edit | /roles/edit PUT, PATCH | `RolesTablePolicy` edit | `roles.update [dump]` | JSON Core ngoài manifest | — | CrudUI/profile/workflow | System Core | 16.5 direct deny/allow, CSRF khi ghi |
| Roles | delete | /roles/delete DELETE | `RolesTablePolicy` delete | `roles.delete [dump]` | JSON Core ngoài manifest | — | CrudUI/profile/workflow | System Core | 16.5 direct deny/allow, CSRF khi ghi |
| Roles | getPermissions | /roles/get-permissions GET | `RolesTablePolicy` getPermissions | `permissions.view [dump]` | JSON Core ngoài manifest | — | Grid/filter/lookup | System Core | 16.5 direct deny/allow, CSRF khi ghi |
| Roles | assignPermissions | /roles/assign-permissions PUT | `RolesTablePolicy` assignPermissions | `permissions.assign [dump]` | JSON Core ngoài manifest | — | Theo nghiệp vụ | System Core | 16.5 direct deny/allow, CSRF khi ghi |
| Rosters | index | /rosters GET | `RostersTablePolicy` index | `rosters.view [dump]` | HTML/khác | rosters.view | Menu | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| Rosters | getList | /rosters/get-list GET | `RostersTablePolicy` view | `rosters.view [dump]` | Opt-in | — | Grid/filter/lookup | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| Rosters | view | /rosters/view GET | `RostersTablePolicy` view | `rosters.view [dump]` | Opt-in | — | Chi tiết | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| Rosters | getOptions | /rosters/get-options GET | `RostersTablePolicy` view | `rosters.view [dump]` | Opt-in | — | Grid/filter/lookup | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| Rosters | add | /rosters/add POST | `RostersTablePolicy` add | `rosters.create [dump]` | Opt-in | — | CrudUI/profile/workflow | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| Rosters | edit | /rosters/edit PUT | `RostersTablePolicy` edit | `rosters.edit [dump]` | Opt-in | — | CrudUI/profile/workflow | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| Rosters | delete | /rosters/delete DELETE | `RostersTablePolicy` delete | `rosters.delete [dump]` | Opt-in | — | CrudUI/profile/workflow | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| Shifts | index | /shifts GET | `ShiftsTablePolicy` index | `shifts.view [dump]` | HTML/khác | shifts.view | Menu | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| Shifts | getList | /shifts/get-list GET | `ShiftsTablePolicy` view | `shifts.view [dump]` | Opt-in | — | Grid/filter/lookup | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| Shifts | view | /shifts/view GET | `ShiftsTablePolicy` view | `shifts.view [dump]` | Opt-in | — | Chi tiết | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| Shifts | add | /shifts/add POST | `ShiftsTablePolicy` add | `shifts.create [dump]` | Opt-in | — | CrudUI/profile/workflow | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| Shifts | edit | /shifts/edit PUT | `ShiftsTablePolicy` edit | `shifts.edit [dump]` | Opt-in | — | CrudUI/profile/workflow | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| Shifts | delete | /shifts/delete DELETE | `ShiftsTablePolicy` delete | `shifts.delete [dump]` | Opt-in | — | CrudUI/profile/workflow | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| Users | login | /users/login GET, POST | `UsersTablePolicy` | — | HTML/khác | — | Theo nghiệp vụ | System Core | 16.5 direct deny/allow, CSRF khi ghi |
| Users | logout | /users/logout POST | `UsersTablePolicy` | — | HTML/khác | — | Theo nghiệp vụ | System Core | 16.5 direct deny/allow, CSRF khi ghi |
| Users | index | /users GET | `UsersTablePolicy` index | `users.view [dump]` | HTML/khác | users.view | Menu | System Core | 16.5 direct deny/allow, CSRF khi ghi |
| Users | getUsers | /users/get-users GET | `UsersTablePolicy` getUsers | `users.view [dump]` | JSON Core ngoài manifest | — | Grid/filter/lookup | System Core | 16.5 direct deny/allow, CSRF khi ghi |
| Users | view | /users/view GET | `UsersTablePolicy` view | `users.view [dump]` | JSON Core ngoài manifest | — | Chi tiết | System Core | 16.5 direct deny/allow, CSRF khi ghi |
| Users | add | /users/add POST | `UsersTablePolicy` add | `users.create [dump]` | JSON Core ngoài manifest | — | CrudUI/profile/workflow | System Core | 16.5 direct deny/allow, CSRF khi ghi |
| Users | edit | /users/edit PUT | `UsersTablePolicy` edit | `users.edit [patch]` | JSON Core ngoài manifest | — | CrudUI/profile/workflow | System Core | 16.5 direct deny/allow, CSRF khi ghi |
| Users | changeStatus | /users/change-status PATCH | `UsersTablePolicy` changeStatus | `users.change_status [dump]` | JSON Core ngoài manifest | — | Theo nghiệp vụ | System Core | 16.5 direct deny/allow, CSRF khi ghi |
| Users | resetPassword | /users/reset-password PATCH | `UsersTablePolicy` resetPassword | `users.reset_password [dump]` | JSON Core ngoài manifest | — | Theo nghiệp vụ | System Core | 16.5 direct deny/allow, CSRF khi ghi |
| Users | getRoles | /users/get-roles GET | `UsersTablePolicy` getUsers | `users.view [dump]` | JSON Core ngoài manifest | — | Grid/filter/lookup | System Core | 16.5 direct deny/allow, CSRF khi ghi |
| Workdays | index | /workdays GET | `WorkdaysTablePolicy` index | `attendances.calculate [dump]` | HTML/khác | attendances.calculate | Menu | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| Workdays | getOptions | /workdays/get-options GET | `WorkdaysTablePolicy` view | `attendances.calculate [dump]` | Opt-in | — | Grid/filter/lookup | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| Workdays | getList | /workdays/get-list GET | `WorkdaysTablePolicy` view | `attendances.calculate [dump]` | Opt-in | — | Grid/filter/lookup | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| Workdays | view | /workdays/view GET | `WorkdaysTablePolicy` view | `attendances.calculate [dump]` | Opt-in | — | Chi tiết | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |
| Workdays | analyse | /workdays/analyse POST | `WorkdaysTablePolicy` analyse | `attendances.calculate [dump]` | Opt-in | — | Theo nghiệp vụ | Chấm công | 16.5 direct deny/allow, CSRF khi ghi |

### Quyền và trường hợp đặc biệt

- Dump có 197 dòng mã quyền, 197 mã distinct và 0 lặp theo so sánh literal. Mã trong patch chỉ là bằng chứng source, grant và trùng khi so theo collation thực chưa được xác minh. [DDL](../../data/reference/hrm.sql)
- Dashboard là landing sau xác thực, menu permission NULL. User login/logout theo Authentication. Workdays dùng attendances.calculate cả view/analyse. Employee Lookup xác thực theo consumer, option endpoints cần test quyền field và record. Users delete policy tồn tại nhưng không có action delete. Role/UserPermissions dùng ma trận gán qua PermissionsController.
- Kiểm requireAuthorizationCheck=false trong Application. Với các action nhạy cảm, kiểm từng allow/deny trực tiếp, HTTP verbs, CSRF, mass-assignment, scope theo Employee/Org/parent và storage/download. Ẩn nút ở UI không thay kiểm server.
- Các mục menu đọc được tĩnh có action tương ứng và mã xuất hiện trong dump/patch hoặc NULL theo chủ đích.
- EmployeeDuties và DutyRests dùng transition() và authorize theo từng action submit/approve/reject/cancel. Kiểm state, scope và deny trực tiếp của từng quyền tại 16.5.
- Đối chiếu [permission matrix kế thừa](permission-mapping.md), [API manifest](../../config/api.php), [routes](../../config/routes.php) và [test H](../testing/master-regression-test-plan.md) trước cấp quyền. Patch chỉ áp dụng khi phát hiện thiếu trên đích đã duyệt.


### Endpoint JSON Core ngoài opt-in ApiErrorMiddleware

`Permissions.getRoles`, `Permissions.getRolePermissions`, `Permissions.assignRolePermissions`, `Permissions.getUsers`, `Permissions.getUserPermissions`, `Permissions.assignUserPermissions`, `Roles.getRoles`, `Roles.view`, `Roles.add`, `Roles.edit`, `Roles.delete`, `Roles.getPermissions`, `Roles.assignPermissions`, `Users.getUsers`, `Users.view`, `Users.add`, `Users.edit`, `Users.changeStatus`, `Users.resetPassword`, `Users.getRoles`. Kiểm khác biệt envelope/status với route opt-in ở A-03 và H-02. Source xác nhận đường trả JSON, runtime contract chưa chạy tại baseline.

## Phase 16.5 — Permission and security coverage

197 mã từ 343 actions, 49 concrete policies và 265 opt-in API. 49 menu items có index/entrypoint phù hợp. Runtime grants chưa đối chiếu. Giữ precedence ADMIN active → user override → role active → deny sau kiểm user active. users.delete là legacy Policy chưa có action. Workdays Analyse và Attendance Calculate tách view grants. Data scope và quyền Payroll còn chờ yêu cầu. [Ma trận](permission-coverage-matrix.md) · [Security review](phase-16-05-permission-security-review.md).
