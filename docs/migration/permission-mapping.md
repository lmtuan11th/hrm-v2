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
