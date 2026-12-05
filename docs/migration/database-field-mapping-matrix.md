# Phase 16.4 — Database field mapping matrix

Đối chiếu 77 bảng và 1422 cột, gồm 60 Table CakePHP khởi tạo trên locator độc lập và 17 reader/guards. Tên tệp trong ma trận chỉ đến src/Model/Table, src/Controller, src/Service hoặc src/Command tương ứng. DDL hiển thị đầy đủ type, length/precision/scale, nullable/default và collation của từng field nếu khai báo khác table.

FULLY_MAPPED ghi nhận cấu hình ORM và tham chiếu code hoặc form. Cột ghi là quyền marshalling ở Entity, còn Controller/Service điều tiết allowlist và validation. READ_ONLY nghĩa là tìm thấy tham chiếu nhưng không thấy đường ghi đã xác minh trong nhóm consumer. LEGACY_COMPATIBILITY là bằng chứng V1 còn tham chiếu. NEEDS_BUSINESS_CONFIRMATION gồm field còn thiếu bằng chứng tĩnh, kể cả code động hoặc wildcard. Danh sách consumer mỗi vế rút gọn đến 3 trong V1 và 4 trong V2. Không có suy diễn thiếu mapping từ field vắng khỏi UI.

## Table và Entity

| Bảng | Table V2 | Entity | Display field | Behavior | Associations | Finders / hooks / rules | Field validation literal | Entity metadata |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `app_contract_types` | AppContractTypesTable | AppContractType | app_contract_type_name | Timestamp | 1 | beforeMarshal, validationDefault, findVisible, findSearch | 3 | Accessible 3 cols/properties · hidden: — · virtual: — · — |
| `appendix_contracts` | AppendixContractsTable | AppendixContract | code | Timestamp | 7 | findVisible, findWithLabels, findForContract, validationDefault, buildRules | 0 | Accessible 34 cols/properties · hidden: — · virtual: — · — |
| `att_grade_types` | AttGradeTypesTable | AttGradeType | att_grade_name | Timestamp | 1 | findVisible, validationDefault, buildRules | 2 | Accessible 37 cols/properties · hidden: — · virtual: — · — |
| `att_grades` | AttGradesTable | AttGrade | code | Timestamp | 2 | findVisible, findWithNames, validationDefault, buildRules | 0 | Accessible 5 cols/properties · hidden: — · virtual: — · — |
| `attendance_items` | AttendanceItemsTable | AttendanceItem | — | Timestamp | 2 | findVisible, findForAttendance, findForDisplay | 0 | Accessible 45 cols/properties · hidden: — · virtual: — · — |
| `attendance_logs` | AttendanceLogsTable | AttendanceLog | — | — | 1 | findForAnalysis | 0 | Accessible 0 cols/properties · hidden: — · virtual: — · — |
| `attendances` | AttendancesTable | Attendance | — | Timestamp | 3 | validationDefault, findVisible, findForDisplay, findInMonth | 0 | Accessible 57 cols/properties · hidden: — · virtual: — · — |
| `banks` | BanksTable | Entity | bank_name | — | 0 |  | 0 | Accessible 1 cols/properties · hidden: — · virtual: — · — |
| `business_trip_costs` | Reader SQL | — | — | — | 0 |  | 0 | — |
| `business_trip_employees` | Reader SQL | — | — | — | 0 |  | 0 | — |
| `business_trips` | Reader SQL | — | — | — | 0 |  | 0 | — |
| `candidates` | Reader SQL | — | — | — | 0 |  | 0 | — |
| `companies` | Reader SQL | — | — | — | 0 |  | 0 | — |
| `contract_types` | ContractTypesTable | ContractType | contract_type_name | Timestamp | 2 | beforeMarshal, validationDefault, buildRules, findVisible, findSearch | 9 | Accessible 10 cols/properties · hidden: — · virtual: — · — |
| `contracts` | ContractsTable | Contract | contract_no | Timestamp | 7 | findVisible, findWithLabels, findActiveById, validationDefault, buildRules | 0 | Accessible 37 cols/properties · hidden: — · virtual: — · — |
| `cost_centers` | Reader SQL | — | — | — | 0 |  | 0 | — |
| `countries` | Reader SQL | — | — | — | 0 |  | 0 | — |
| `demo_categories` | DemoCategoriesTable | DemoCategory | name | Timestamp | 0 | beforeMarshal, validationDefault, buildRules, findVisible, findSearch | 5 | Accessible 5 cols/properties · hidden: — · virtual: — · — |
| `discipline_types` | DisciplineTypesTable | DisciplineType | discipline_type_name | Timestamp | 0 | beforeMarshal, validationDefault, buildRules, findVisible, findSearch | 3 | Accessible 3 cols/properties · hidden: — · virtual: — · — |
| `disciplines` | DisciplinesTable | Discipline | discipline_no | Timestamp | 4 | findVisible, findWithLabels, validationDefault, buildRules | 1 | Accessible 16 cols/properties · hidden: file_attached · virtual: — · — |
| `districts` | Reader SQL | — | — | — | 0 |  | 0 | — |
| `document_requests` | DocumentRequestsTable | Entity | paper_type_name | — | 0 |  | 0 | Accessible 1 cols/properties · hidden: — · virtual: — · — |
| `duty_credit_rules` | DutyCreditRulesTable | DutyCreditRule | — | Timestamp | 1 | findVisible, findWithNames, validationDefault, buildRules | 1 | Accessible 5 cols/properties · hidden: — · virtual: — · — |
| `duty_daily_adjustments` | DutyDailyAdjustmentsTable | DutyDailyAdjustment | — | — | 3 | findVisible, findWithNames | 0 | Accessible 0 cols/properties · hidden: — · virtual: — · — |
| `duty_policies` | DutyPoliciesTable | DutyPolicy | policy_name | Timestamp | 2 | findVisible, findWithNames, validationDefault, buildRules | 0 | Accessible 17 cols/properties · hidden: — · virtual: — · — |
| `duty_rests` | DutyRestsTable | DutyRest | — | Timestamp | 2 | findVisible, findWithNames, validationDefault, buildRules | 0 | Accessible 3 cols/properties · hidden: — · virtual: — · — |
| `duty_types` | DutyTypesTable | DutyType | duty_type_name | Timestamp | 0 | findVisible, validationDefault, buildRules, beforeSave | 0 | Accessible 5 cols/properties · hidden: — · virtual: — · — |
| `educations` | EducationsTable | Education | education_name | Timestamp | 1 | beforeMarshal, validationDefault, buildRules, findVisible, findSearch | 5 | Accessible 5 cols/properties · hidden: — · virtual: — · — |
| `employee_bank_accounts` | EmployeeBankAccountsTable | EmployeeBankAccount | code | Timestamp | 3 | findVisible, findWithLabels, validationDefault, buildRules | 19 | Accessible 21 cols/properties · hidden: account_no, account_no_2, iban, iban_2, swift_code, swift_code_2, sort_code, sort_code_2 · virtual: — · — |
| `employee_certificates` | EmployeeCertificatesTable | EmployeeCertificate | code | Timestamp | 1 | findVisible, findWithLabels, validationDefault, buildRules | 6 | Accessible 8 cols/properties · hidden: — · virtual: — · — |
| `employee_document_requests` | EmployeeDocumentRequestsTable | EmployeeDocumentRequest | code | Timestamp | 2 | findVisible, findWithLabels, validationDefault, buildRules | 5 | Accessible 5 cols/properties · hidden: — · virtual: — · — |
| `employee_duties` | EmployeeDutiesTable | EmployeeDuty | code | Timestamp | 5 | findVisible, findWithNames, validationDefault, buildRules, findApprovedNight | 0 | Accessible 7 cols/properties · hidden: — · virtual: — · — |
| `employee_groups` | EmployeeGroupsTable | EmployeeGroup | employee_group_name | Timestamp | 0 | beforeMarshal, validationDefault, buildRules, findVisible, findSearch | 3 | Accessible 3 cols/properties · hidden: — · virtual: — · — |
| `employee_levels` | EmployeeLevelsTable | EmployeeLevel | employee_level_name | Timestamp | 0 | beforeMarshal, validationDefault, buildRules, findVisible, findSearch | 6 | Accessible 6 cols/properties · hidden: — · virtual: — · — |
| `employee_qualifications` | EmployeeQualificationsTable | EmployeeQualification | code | Timestamp | 2 | findVisible, findWithLabels, validationDefault, buildRules | 8 | Accessible 8 cols/properties · hidden: — · virtual: — · — |
| `employee_types` | EmployeeTypesTable | EmployeeType | employee_type_name | Timestamp | 0 | beforeMarshal, validationDefault, buildRules, findVisible, findSearch | 4 | Accessible 4 cols/properties · hidden: — · virtual: — · — |
| `employees` | EmployeesTable | Employee | employee_name | Timestamp | 16 | findVisible, validationDefault, buildRules | 0 | Accessible 109 cols/properties · hidden: password, users · virtual: — · — |
| `ethnics` | EthnicsTable | Ethnic | name | Timestamp | 0 | beforeMarshal, validationDefault, buildRules, findVisible, findSearch | 4 | Accessible 4 cols/properties · hidden: — · virtual: — · — |
| `fault_types` | FaultTypesTable | FaultType | fault_type_name | Timestamp | 0 | beforeMarshal, validationDefault, buildRules, findVisible, findSearch | 3 | Accessible 3 cols/properties · hidden: — · virtual: — · — |
| `graduations` | GraduationsTable | Graduation | graduation_name | Timestamp | 0 | beforeMarshal, validationDefault, buildRules, findVisible, findSearch | 4 | Accessible 4 cols/properties · hidden: — · virtual: — · — |
| `holidays` | Reader SQL | — | — | — | 0 |  | 0 | — |
| `job_titles` | JobTitlesTable | JobTitle | job_title_name | Timestamp | 10 | beforeMarshal, validationDefault, buildRules, findVisible, findSearch | 13 | Accessible 23 cols/properties · hidden: — · virtual: — · — |
| `labor_forms` | LaborFormsTable | LaborForm | labor_form_name | Timestamp | 1 | beforeMarshal, validationDefault, buildRules, findVisible, findSearch | 5 | Accessible 5 cols/properties · hidden: — · virtual: — · — |
| `labor_types` | LaborTypesTable | LaborType | labor_type_name | Timestamp | 0 | beforeMarshal, validationDefault, buildRules, findVisible, findSearch | 3 | Accessible 3 cols/properties · hidden: — · virtual: — · — |
| `leave_days` | LeaveDaysTable | LeaveDay | code | Timestamp | 4 | findVisible, findWithNames, validationDefault, buildRules | 0 | Accessible 17 cols/properties · hidden: — · virtual: — · — |
| `leave_types` | LeaveTypesTable | LeaveType | name | Timestamp | 1 | findVisible, validationDefault | 0 | Accessible 11 cols/properties · hidden: — · virtual: — · — |
| `locations` | Reader SQL | — | — | — | 0 |  | 0 | — |
| `maternities` | Reader SQL | — | — | — | 0 |  | 0 | — |
| `nationalities` | Reader SQL | — | — | — | 0 |  | 0 | — |
| `org_rosters` | OrgRostersTable | OrgRoster | code | Timestamp | 1 | findVisible, findWithNames, validationDefault, buildRules | 0 | Accessible 19 cols/properties · hidden: — · virtual: — · — |
| `org_structures` | OrgStructuresTable | OrgStructure | org_structure_name | Timestamp | 0 | beforeMarshal, validationDefault, buildRules, findVisible | 2 | Accessible 19 cols/properties · hidden: — · virtual: — · — |
| `overtime_types` | OvertimeTypesTable | Entity | overtime_type_name | — | 0 |  | 0 | Accessible 1 cols/properties · hidden: — · virtual: — · — |
| `overtimes` | OvertimesTable | Overtime | code | Timestamp | 8 | findVisible, findWithNames, validationDefault, buildRules | 0 | Accessible 25 cols/properties · hidden: — · virtual: — · — |
| `payroll_groups` | Reader SQL | — | — | — | 0 |  | 0 | — |
| `payroll_tables` | Reader SQL | — | — | — | 0 |  | 0 | — |
| `permissions` | PermissionsTable | Permission | name | Timestamp | 1 | validationDefault, buildRules | 4 | Accessible 7 cols/properties · hidden: — · virtual: — · — |
| `positions` | PositionsTable | Position | position_name | Timestamp | 4 | beforeMarshal, validationDefault, buildRules, findVisible, findSearch | 7 | Accessible 11 cols/properties · hidden: — · virtual: — · — |
| `pregnancies` | Reader SQL | — | — | — | 0 |  | 0 | — |
| `provinces` | Reader SQL | — | — | — | 0 |  | 0 | — |
| `reason_resigns` | ReasonResignsTable | ReasonResign | reason_resign_name | Timestamp | 0 | beforeMarshal, validationDefault, buildRules, findVisible, findSearch | 3 | Accessible 3 cols/properties · hidden: — · virtual: — · — |
| `regions` | RegionsTable | Region | region_name | Timestamp | 0 | beforeMarshal, validationDefault, buildRules, findVisible, findSearch | 4 | Accessible 4 cols/properties · hidden: — · virtual: — · — |
| `religions` | ReligionsTable | Religion | religion_name | Timestamp | 0 | beforeMarshal, validationDefault, buildRules, findVisible, findSearch | 4 | Accessible 4 cols/properties · hidden: — · virtual: — · — |
| `reward_types` | RewardTypesTable | RewardType | reward_type_name | Timestamp | 0 | beforeMarshal, validationDefault, buildRules, findVisible, findSearch | 3 | Accessible 3 cols/properties · hidden: — · virtual: — · — |
| `rewards` | RewardsTable | Reward | reward_no | Timestamp | 2 | findVisible, findWithLabels, validationDefault, buildRules | 1 | Accessible 12 cols/properties · hidden: file_attached · virtual: — · — |
| `role_permissions` | RolePermissionsTable | RolePermission | — | Timestamp | 2 | buildRules | 0 | Accessible 5 cols/properties · hidden: — · virtual: — · — |
| `roles` | RolesTable | Role | name | Timestamp | 2 | validationDefault, buildRules | 4 | Accessible 8 cols/properties · hidden: — · virtual: — · — |
| `rosters` | RostersTable | Roster | code | Timestamp | 1 | findVisible, findWithNames, validationDefault, buildRules | 1 | Accessible 14 cols/properties · hidden: — · virtual: — · — |
| `salary_rank_details` | SalaryRankDetailsTable | SalaryRankDetail | salary_rank_detail_name | — | 1 |  | 0 | Accessible 0 cols/properties · hidden: — · virtual: — · — |
| `salary_ranks` | SalaryRanksTable | SalaryRank | salary_rank_name | — | 1 |  | 0 | Accessible 0 cols/properties · hidden: — · virtual: — · — |
| `shifts` | ShiftsTable | Shift | shift_name | Timestamp | 1 | findVisible, validationDefault, buildRules | 0 | Accessible 19 cols/properties · hidden: — · virtual: — · — |
| `user_permissions` | UserPermissionsTable | UserPermission | — | Timestamp | 2 | validationDefault, buildRules | 1 | Accessible 6 cols/properties · hidden: — · virtual: — · — |
| `user_roles` | UserRolesTable | UserRole | — | Timestamp | 2 | buildRules | 0 | Accessible 5 cols/properties · hidden: — · virtual: — · — |
| `users` | UsersTable | User | username | Timestamp | 2 | validationDefault, buildRules, findActive | 6 | Accessible 4 cols/properties · hidden: password · virtual: — · _setPassword |
| `wards` | Reader SQL | — | — | — | 0 |  | 0 | — |
| `work_histories` | WorkHistoriesTable | Entity | code | — | 0 |  | 0 | Accessible 1 cols/properties · hidden: — · virtual: — · — |
| `workdays` | WorkdaysTable | Workday | — | Timestamp | 3 | findVisible, findForDisplay, findManual | 0 | Accessible 24 cols/properties · hidden: — · virtual: — · — |
| `currencies` | CurrenciesTable | Currency | currency_name | Timestamp | 0 | validationDefault, buildRules, findVisible, findSearch | 4 | Accessible 4 cols/properties · hidden: — · virtual: — · — |

## Từng cột

### app_contract_types

[DDL](../../data/reference/hrm.sql#L24) · V1 AppContractTypesTable.php · V2 AppContractTypesTable / AppContractType.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | AppendixContractsController, ContractsController, AppContractTypesTable | AppContractTypesController, AppendixContractsController, ContractsController, AppContractTypesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | ContractsController, AppendixContractsTable | AppContractTypesController, AppendixContractsController, ContractsController, AppContractTypesTable | code | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `app_contract_type_name` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên loại phụ lục hợp đồng | AppContractTypesTable | AppContractTypesController, AppendixContractsController, ContractsController, AppContractTypesTable | app_contract_type_name | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả, ghi chú |  | AppContractTypesController, AppendixContractsController, AppContractTypesTable, AppendixContractsTable | description | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `export_id` | `int UNSIGNED NULL DEFAULT NULL` | ID cấu hình xuất biểu mẫu phụ lục hợp đồng |  | AppContractTypesController | export_id | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema | AppendixContractsController, ContractsController | AppendixContractsController, ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema | AppendixContractsController, ContractsController | AppendixContractsController, ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo | AppendixContractsController, ContractsController | AppendixContractsController, ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật | AppendixContractsController, ContractsController | AppendixContractsController, ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm | AppendixContractsController, ContractsController | AppContractTypesController, AppendixContractsController, ContractsController, AppContractTypesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### appendix_contracts

[DDL](../../data/reference/hrm.sql#L48) · V1 AppendixContractsTable.php · V2 AppendixContractsTable / AppendixContract.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | AppendixContractsController, ContractsController, AppContractTypesTable | AppendixContractsController, ContractsController, EmployeesController, AppContractTypesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | ContractsController, AppendixContractsTable, EmployeesTable | AppendixContractsController, ContractsController, EmployeesController, AppContractTypesTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `employee_id` | `int UNSIGNED NULL DEFAULT NULL` | Hồ sơ nhân sự | AppendixContractsController, ContractsController, AppendixContractsTable | AppendixContractsController, ContractsController, EmployeesController, AppendixContractsTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `work_history_id` | `int UNSIGNED NULL DEFAULT NULL` | Bối cảnh công tác lịch sử | AppendixContractsController, ContractsController, AppendixContractsTable | AppendixContractsController, AppendixContractsTable, ContractsTable, ContractInputService | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `contract_id` | `int UNSIGNED NULL DEFAULT NULL` | ID hợp đồng gốc, liên kết logic với contracts.id | AppendixContractsController, ContractsController, AppendixContractsTable | AppendixContractsController, ContractsController, AppendixContractsTable, ContractsTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `appendix_contract_type_id` | `int UNSIGNED NULL DEFAULT NULL` | ID loại phụ lục, liên kết logic với app_contract_types.id | AppendixContractsController, AppContractTypesTable, AppendixContractsTable | AppContractTypesTable, AppendixContractsTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `date_effect` | `datetime NULL DEFAULT NULL` | Ngày giờ phụ lục bắt đầu hiệu lực | AppendixContractsController, AppendixContractsTable | AppendixContractsController, AppendixContractsTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `date_end` | `datetime NULL DEFAULT NULL` | Ngày giờ kết thúc hiệu lực phụ lục | AppendixContractsController, ContractsController, AppendixContractsTable | AppendixContractsController, ContractsController, AppendixContractsTable, ContractsTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `date_signed` | `datetime NULL DEFAULT NULL` | Ngày giờ ký phụ lục hợp đồng | AppendixContractsController, ContractsController, AppendixContractsTable | ContractsController, AppendixContractsTable, ContractsTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `employee_signed_id` | `int UNSIGNED NULL DEFAULT NULL` | ID nhân viên đại diện ký phụ lục | AppendixContractsController, ContractsController, AppendixContractsTable | AppendixContractsTable, ContractsTable, ContractInputService | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `salary_rank_id` | `int UNSIGNED NULL DEFAULT NULL` | ID bậc lương áp dụng trong phụ lục | AppendixContractsController, ContractsController, AppendixContractsTable | AppendixContractsTable, ContractsTable, ContractInputService | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `salary_rank_detail_id` | `int UNSIGNED NULL DEFAULT NULL` | ID chi tiết bậc lương áp dụng trong phụ lục | AppendixContractsController, ContractsController, AppendixContractsTable | AppendixContractsTable, ContractsTable, ContractInputService | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `basic_salary` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Lương cơ bản trong phụ lục · giữ VARCHAR(100) theo dữ liệu gốc |  | AppendixContractsController, ContractsController, ContractInputService | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `salary_currency_id` | `int UNSIGNED NULL DEFAULT NULL` | ID tiền tệ của lương cơ bản trong phụ lục |  | CurrenciesTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `insurance_salary` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Lương đóng bảo hiểm trong phụ lục · giữ VARCHAR(100) |  | ContractInputService | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `ins_sal_currency_id` | `int UNSIGNED NULL DEFAULT NULL` | ID tiền tệ của lương đóng bảo hiểm trong phụ lục |  | CurrenciesTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `personal_rate` | `decimal(12, 4) NULL DEFAULT NULL` | Tỷ lệ hoặc hệ số cá nhân trong phụ lục, cần xác nhận đơn vị tính |  | ContractInputService | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `allowance_currency_id1` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tiền tệ của khoản phụ cấp số 1 |  | CurrenciesTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `allowance_value1` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Giá trị khoản phụ cấp số 1 · giữ VARCHAR(100) theo dữ liệu gốc |  | ContractInputService | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `allowance_currency_id2` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tiền tệ của khoản phụ cấp số 2 |  | CurrenciesTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `allowance_value2` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Giá trị khoản phụ cấp số 2 · giữ VARCHAR(100) theo dữ liệu gốc |  | ContractInputService | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `allowance_currency_id3` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tiền tệ của khoản phụ cấp số 3 |  | CurrenciesTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `allowance_value3` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Giá trị khoản phụ cấp số 3 · giữ VARCHAR(100) theo dữ liệu gốc |  | ContractInputService | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `allowance_currency_id4` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tiền tệ của khoản phụ cấp số 4 |  | CurrenciesTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `allowance_value4` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Giá trị khoản phụ cấp số 4 · giữ VARCHAR(100) theo dữ liệu gốc |  | ContractInputService | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `allowance_currency_id5` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tiền tệ của khoản phụ cấp số 5 |  | CurrenciesTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `allowance_value5` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Giá trị khoản phụ cấp số 5 · giữ VARCHAR(100) theo dữ liệu gốc |  | ContractInputService | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `allowance_currency_id6` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tiền tệ của khoản phụ cấp số 6 |  | CurrenciesTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `allowance_value6` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Giá trị khoản phụ cấp số 6 · giữ VARCHAR(100) theo dữ liệu gốc |  | ContractInputService | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `allowance_currency_id7` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tiền tệ của khoản phụ cấp số 7 |  | CurrenciesTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `allowance_value7` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Giá trị khoản phụ cấp số 7 · giữ VARCHAR(100) theo dữ liệu gốc |  | ContractInputService | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `allowance_currency_id8` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tiền tệ của khoản phụ cấp số 8 |  | CurrenciesTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `allowance_value8` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Giá trị khoản phụ cấp số 8 · giữ VARCHAR(100) theo dữ liệu gốc |  | ContractInputService | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `allowance_currency_id9` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tiền tệ của khoản phụ cấp số 9 |  | CurrenciesTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `allowance_value9` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Giá trị khoản phụ cấp số 9 · giữ VARCHAR(100) theo dữ liệu gốc |  | ContractInputService | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả, ghi chú | EmployeesTable | AppendixContractsController, AppContractTypesTable, AppendixContractsTable, ContractsTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema | AppendixContractsController, ContractsController | AppendixContractsController, ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema | AppendixContractsController, ContractsController | AppendixContractsController, ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo | AppendixContractsController, ContractsController | AppendixContractsController, ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật | AppendixContractsController, ContractsController | AppendixContractsController, ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm | AppendixContractsController, ContractsController, EmployeesTable | AppendixContractsController, ContractsController, EmployeesController, AppContractTypesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `file_attached` | `varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Thông tin hoặc đường dẫn tệp phụ lục đính kèm | EmployeesTable | AppendixContractsTable, ContractsTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |

### att_grade_types

[DDL](../../data/reference/hrm.sql#L106) · V1 AttGradeTypesTable.php · V2 AttGradeTypesTable / AttGradeType.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | AttGradeTypesTable, AttGradesTable, EmployeesTable | AttGradeTypesController, AttGradesController, DutyPoliciesController, AttendanceCalculationService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | AttGradeTypesTable, EmployeesTable, JobTitlesTable | AttGradeTypesController, AttGradesController, DutyPoliciesController, AttendanceCalculationService | code | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `att_grade_name` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên phương thức tính công | AttGradeTypesTable | AttGradeTypesController, OptionService, AttGradeTypesTable, AttGradesTable | att_grade_name | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `std_work_day` | `varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Biểu thức tính số ngày công chuẩn trong kỳ |  | AttendanceCalculationService, AttGradeTypesTable | std_work_day | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `w_from` | `int NULL DEFAULT NULL` | Ngày bắt đầu kỳ tính công theo cấu hình |  | WorkdayAnalysisService, AttGradeTypesTable | w_from | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `w_end` | `int NULL DEFAULT NULL` | Ngày kết thúc kỳ tính công theo cấu hình |  | WorkdayAnalysisService, AttGradeTypesTable | w_end | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `ot_from` | `int NULL DEFAULT NULL` | Ngày bắt đầu kỳ tổng hợp tăng ca |  | WorkdayAnalysisService, AttGradeTypesTable | ot_from | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `ot_end` | `int NULL DEFAULT NULL` | Ngày kết thúc kỳ tổng hợp tăng ca |  | WorkdayAnalysisService, AttGradeTypesTable | ot_end | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `l_from` | `int NULL DEFAULT NULL` | Ngày bắt đầu kỳ tổng hợp nghỉ phép |  | WorkdayAnalysisService, AttGradeTypesTable | l_from | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `l_end` | `int NULL DEFAULT NULL` | Ngày kết thúc kỳ tổng hợp nghỉ phép |  | WorkdayAnalysisService, AttGradeTypesTable | l_end | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `w_closed` | `int NULL DEFAULT NULL` | Cấu hình ngày chốt kỳ công · cần xác nhận giá trị |  | AttGradeTypesTable | w_closed | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `w_deposit` | `int NULL DEFAULT NULL` | Cấu hình ngày tạm tính hoặc ứng công · cần xác nhận giá trị |  | WorkdayAnalysisService, AttGradeTypesTable | w_deposit | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `method_count_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã phương pháp cộng hoặc trừ công |  | AttGradeTypesController, AttGradeTypesTable | method_count_type | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `min_work_day` | `decimal(10, 2) NULL DEFAULT NULL` | Số công tối thiểu theo cấu hình |  | AttGradeTypesTable | min_work_day | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `tracking_method_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã phương thức theo dõi công, ví dụ không quẹt thẻ |  | AttGradeTypesController, AttendanceCalculationService, WorkdayAnalysisService, AttGradeTypesTable | tracking_method_type | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `is_overtime` | `tinyint(1) NULL DEFAULT NULL` | Cờ cho phép hoặc áp dụng tăng ca |  | AttGradeTypesTable | is_overtime | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `annual_leave_on_year` | `decimal(10, 2) NULL DEFAULT NULL` | Số ngày phép năm theo cấu hình |  | AttGradeTypesTable | annual_leave_on_year | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `annual_seniority_year` | `decimal(10, 2) NULL DEFAULT NULL` | Mốc thâm niên tính phép năm theo cấu hình |  | AttGradeTypesTable | annual_seniority_year | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `annual_seniority_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã quy tắc hoặc loại thâm niên tính phép |  | AttGradeTypesTable | annual_seniority_type | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `annual_leave_formula` | `varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Biểu thức tính phép năm |  | AttGradeTypesTable | annual_leave_formula | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `is_annual_probation` | `tinyint(1) NULL DEFAULT NULL` | Cờ áp dụng phép năm trong thử việc |  | AttGradeTypesTable | is_annual_probation | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `annual_is_advance` | `tinyint(1) NULL DEFAULT NULL` | Cờ cho phép ứng trước phép năm |  | AttGradeTypesTable | annual_is_advance | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `annual_advance_no` | `decimal(10, 2) NULL DEFAULT NULL` | Số ngày phép được ứng trước theo cấu hình |  | AttGradeTypesTable | annual_advance_no | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `shift_monday_id` | `int UNSIGNED NULL DEFAULT NULL` | ID ca mặc định thứ Hai |  | AttGradeTypesTable | shift_monday_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `shift_tuesday_id` | `int UNSIGNED NULL DEFAULT NULL` | ID ca mặc định thứ Ba |  | AttGradeTypesTable | shift_tuesday_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `shift_wednesday_id` | `int UNSIGNED NULL DEFAULT NULL` | ID ca mặc định thứ Tư |  | AttGradeTypesTable | shift_wednesday_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `shift_thursday_id` | `int UNSIGNED NULL DEFAULT NULL` | ID ca mặc định thứ Năm |  | AttGradeTypesTable | shift_thursday_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `shift_friday_id` | `int UNSIGNED NULL DEFAULT NULL` | ID ca mặc định thứ Sáu |  | AttGradeTypesTable | shift_friday_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `shift_saturday_id` | `int UNSIGNED NULL DEFAULT NULL` | ID ca mặc định thứ Bảy |  | AttGradeTypesTable | shift_saturday_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `shift_sunday_id` | `int UNSIGNED NULL DEFAULT NULL` | ID ca mặc định Chủ nhật |  | AttGradeTypesTable | shift_sunday_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `late_min_formular` | `varchar(300) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Biểu thức làm tròn số phút đi trễ · giữ nguyên tên gốc Formular |  | WorkdayAnalysisService, AttGradeTypesTable | late_min_formular | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `early_min_formular` | `varchar(300) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Biểu thức làm tròn số phút về sớm · giữ nguyên tên gốc Formular |  | WorkdayAnalysisService, AttGradeTypesTable | early_min_formular | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `miss_in_out_leave_id` | `int UNSIGNED NULL DEFAULT NULL` | ID loại nghỉ tự động khi thiếu giờ vào hoặc ra | AttGradeTypesTable | AttGradeTypesTable | miss_in_out_leave_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `pregnant_leave_id` | `int UNSIGNED NULL DEFAULT NULL` | ID loại nghỉ tự động cho kỳ thai sản | AttGradeTypesTable | WorkdayAnalysisService, AttGradeTypesTable | pregnant_leave_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `business_leave_id` | `int UNSIGNED NULL DEFAULT NULL` | ID loại nghỉ tự động khi đi công tác | AttGradeTypesTable | WorkdayAnalysisService, AttGradeTypesTable | business_leave_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `holiday_leave_id` | `int UNSIGNED NULL DEFAULT NULL` | ID loại nghỉ tự động vào ngày lễ | AttGradeTypesTable | WorkdayAnalysisService, AttGradeTypesTable | holiday_leave_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `night_shift_formular` | `varchar(300) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Biểu thức làm tròn số phút ca đêm · giữ nguyên tên gốc Formular |  | AttGradeTypesTable | night_shift_formular | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả hoặc ghi chú | EmployeesTable, JobTitlesTable, PositionsTable | AttGradeTypesController, AttGradesController, DutyPoliciesController, AttendanceCalculationService | description | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema | WorkHistoriesTable | AttendanceCalculationService, WorkdayAnalysisService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema | WorkHistoriesTable | AttendanceCalculationService, WorkdayAnalysisService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |  | AttendanceCalculationService, DutyPoliciesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |  | AttendanceCalculationService, DutyPoliciesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm | EmployeesTable, WorkHistoriesTable | AttGradeTypesController, AttGradesController, DutyPoliciesController, AttendanceCalculationService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### att_grades

[DDL](../../data/reference/hrm.sql#L164) · V1 AttGradesTable.php · V2 AttGradesTable / AttGrade.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | AttGradeTypesTable, AttGradesTable | AttGradesController, EmployeesController, AttendanceCalculationService, WorkdayAnalysisService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | AttGradeTypesTable | AttGradesController, EmployeesController, AttendanceCalculationService, AttGradeTypesTable | code | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `employee_id` | `int UNSIGNED NULL DEFAULT NULL` | Hồ sơ nhân sự | AttGradesTable | AttGradesController, EmployeesController, AttendanceCalculationService, WorkdayAnalysisService | employee_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `att_grade_type_id` | `int UNSIGNED NULL DEFAULT NULL` | ID phương thức tính công | AttGradeTypesTable, AttGradesTable | AttGradesController, WorkdayAnalysisService, AttGradeTypesTable, AttGradesTable | att_grade_type_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `date_effective` | `datetime NULL DEFAULT NULL` | Ngày bắt đầu áp dụng phương thức công | AttGradesTable | AttGradesController, EmployeesController, AttendanceCalculationService, WorkdayAnalysisService | date_effective | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả hoặc ghi chú |  | AttGradesController, AttendanceCalculationService, AttGradeTypesTable, AttGradesTable | description | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema |  | AttendanceCalculationService, WorkdayAnalysisService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema |  | AttendanceCalculationService, WorkdayAnalysisService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |  | AttendanceCalculationService, EmployeeDutiesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |  | AttendanceCalculationService, EmployeeDutiesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm |  | AttGradesController, EmployeesController, AttendanceCalculationService, WorkdayAnalysisService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### attendance_items

[DDL](../../data/reference/hrm.sql#L191) · V1 AttendanceItemsTable.php · V2 AttendanceItemsTable / AttendanceItem.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | AttendancesController, AttendanceItemsTable, AttendancesTable | AttendancesController, AttendanceCalculationService, AttendanceItemsTable, AttendancesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | AttendancesController, AttendanceItemsTable, AttendancesTable | AttendancesController, AttendanceCalculationService, AttendancesTable, LeaveTypesTable | — | Có tham chiếu | Service/pivot | SYSTEM_MANAGED |
| `attendance_id` | `int UNSIGNED NULL DEFAULT NULL` | ID bảng tổng hợp công cha | AttendancesController, AttendanceItemsTable, AttendancesTable | AttendancesController, AttendanceCalculationService, AttendanceItemsTable, AttendancesTable | — | Có tham chiếu | Service/pivot | SYSTEM_MANAGED |
| `attendance_date` | `datetime NULL DEFAULT NULL` | Ngày phát sinh chi tiết công | AttendancesController, AttendanceItemsTable | AttendanceItemsTable, AttendanceLegacyEngine | — | Có tham chiếu | Service/pivot | SYSTEM_MANAGED |
| `workday_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã loại ngày công: ngày thường, ngày nghỉ, ngày lễ | AttendanceItemsTable | AttendanceItemsTable, AttendanceLegacyEngine | — | Có tham chiếu | Service/pivot | SYSTEM_MANAGED |
| `first_time_in` | `datetime NULL DEFAULT NULL` | Thời điểm vào làm được sử dụng khi tổng hợp | AttendancesController, AttendanceItemsTable | AttendanceItemsTable, AttendanceLegacyEngine | — | Có tham chiếu | Service/pivot | SYSTEM_MANAGED |
| `last_time_out` | `datetime NULL DEFAULT NULL` | Thời điểm ra về được sử dụng khi tổng hợp | AttendancesController, AttendanceItemsTable | AttendanceItemsTable, AttendanceLegacyEngine | — | Có tham chiếu | Service/pivot | SYSTEM_MANAGED |
| `break_time_start` | `datetime NULL DEFAULT NULL` | Thời điểm bắt đầu nghỉ giữa ca | AttendancesController, AttendanceItemsTable | AttendanceItemsTable, AttendanceLegacyEngine | — | Có tham chiếu | Service/pivot | SYSTEM_MANAGED |
| `break_time_end` | `datetime NULL DEFAULT NULL` | Thời điểm kết thúc nghỉ giữa ca | AttendancesController, AttendanceItemsTable | AttendanceItemsTable, AttendanceLegacyEngine | — | Có tham chiếu | Service/pivot | SYSTEM_MANAGED |
| `shift_id` | `int UNSIGNED NULL DEFAULT NULL` | ID ca làm việc | AttendanceItemsTable | AttendanceCalculationService, AttendanceItemsTable, AttendanceLegacyEngine | — | Có tham chiếu | Service/pivot | SYSTEM_MANAGED |
| `late_min` | `decimal(10, 2) NULL DEFAULT NULL` | Số phút đi trễ ban đầu | AttendanceItemsTable | AttendanceItemsTable, AttendanceLegacyEngine | — | Có tham chiếu | Service/pivot | SYSTEM_MANAGED |
| `early_min` | `decimal(10, 2) NULL DEFAULT NULL` | Số phút về sớm ban đầu | AttendanceItemsTable | AttendanceItemsTable, AttendanceLegacyEngine | — | Có tham chiếu | Service/pivot | SYSTEM_MANAGED |
| `late_min_round` | `decimal(10, 2) NULL DEFAULT NULL` | Số phút đi trễ sau làm tròn | AttendanceItemsTable | AttendanceItemsTable, AttendanceLegacyEngine | — | Có tham chiếu | Service/pivot | SYSTEM_MANAGED |
| `early_min_round` | `decimal(10, 2) NULL DEFAULT NULL` | Số phút về sớm sau làm tròn | AttendanceItemsTable | AttendanceItemsTable, AttendanceLegacyEngine | — | Có tham chiếu | Service/pivot | SYSTEM_MANAGED |
| `work_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ làm việc thực tế được tính | AttendanceItemsTable | AttendanceItemsTable, AttendanceLegacyEngine | — | Có tham chiếu | Service/pivot | SYSTEM_MANAGED |
| `un_paid_leave_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ nghỉ không lương | AttendanceItemsTable, AttendancesTable | AttendanceItemsTable, AttendancesTable, AttendanceLegacyEngine | — | Có tham chiếu | Service/pivot | SYSTEM_MANAGED |
| `paid_leave_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ nghỉ có lương | AttendanceItemsTable, AttendancesTable | AttendanceItemsTable, AttendancesTable, AttendanceLegacyEngine | — | Có tham chiếu | Service/pivot | SYSTEM_MANAGED |
| `work_paid_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ làm việc dùng để quy đổi công hưởng lương | AttendanceItemsTable | AttendanceItemsTable, AttendanceLegacyEngine | — | Có tham chiếu | Service/pivot | SYSTEM_MANAGED |
| `night_shift_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ làm ban đêm ngày thường | AttendanceItemsTable, AttendancesTable | AttendanceItemsTable, AttendancesTable, AttendanceLegacyEngine | — | Có tham chiếu | Service/pivot | SYSTEM_MANAGED |
| `weekend_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ làm ngày nghỉ hàng tuần | AttendanceItemsTable, AttendancesTable | AttendanceItemsTable, AttendancesTable, AttendanceLegacyEngine | — | Có tham chiếu | Service/pivot | SYSTEM_MANAGED |
| `weekend_night_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ làm ban đêm ngày nghỉ hàng tuần | AttendanceItemsTable, AttendancesTable | AttendanceItemsTable, AttendancesTable, AttendanceLegacyEngine | — | Có tham chiếu | Service/pivot | SYSTEM_MANAGED |
| `holiday_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ làm ngày lễ | AttendanceItemsTable, AttendancesTable | AttendanceItemsTable, AttendancesTable, AttendanceLegacyEngine | — | Có tham chiếu | Service/pivot | SYSTEM_MANAGED |
| `holiday_night_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ làm ban đêm ngày lễ | AttendanceItemsTable, AttendancesTable | AttendanceItemsTable, AttendancesTable, AttendanceLegacyEngine | — | Có tham chiếu | Service/pivot | SYSTEM_MANAGED |
| `is_holiday` | `tinyint(1) NULL DEFAULT NULL` | Cờ đánh dấu ngày lễ | AttendanceItemsTable | AttendanceItemsTable, AttendanceLegacyEngine | — | Có tham chiếu | Service/pivot | SYSTEM_MANAGED |
| `late_early_count` | `int NULL DEFAULT NULL` | Số lần đi trễ hoặc về sớm trong chi tiết công | AttendanceItemsTable, AttendancesTable | AttendanceItemsTable, AttendancesTable, AttendanceLegacyEngine | — | Có tham chiếu | Service/pivot | SYSTEM_MANAGED |
| `leave_type_id1` | `int UNSIGNED NULL DEFAULT NULL` | ID loại nghỉ thứ 1 trong kết quả công | AttendanceItemsTable, AttendancesTable | AttendanceItemsTable, LeaveTypesTable | — | Có tham chiếu | Service/pivot | SYSTEM_MANAGED |
| `leave_type_id2` | `int UNSIGNED NULL DEFAULT NULL` | ID loại nghỉ thứ 2 trong kết quả công | AttendanceItemsTable, AttendancesTable | AttendanceItemsTable, LeaveTypesTable | — | Có tham chiếu | Service/pivot | SYSTEM_MANAGED |
| `leave_type_id3` | `int UNSIGNED NULL DEFAULT NULL` | ID loại nghỉ thứ 3 trong kết quả công | AttendanceItemsTable, AttendancesTable | AttendanceItemsTable, LeaveTypesTable | — | Có tham chiếu | Service/pivot | SYSTEM_MANAGED |
| `leave_hours1` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ nghỉ thuộc loại nghỉ thứ 1 | AttendanceItemsTable, AttendancesTable | AttendanceItemsTable | — | Có tham chiếu | Service/pivot | SYSTEM_MANAGED |
| `leave_hours2` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ nghỉ thuộc loại nghỉ thứ 2 | AttendanceItemsTable, AttendancesTable | AttendanceItemsTable | — | Có tham chiếu | Service/pivot | SYSTEM_MANAGED |
| `leave_hours3` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ nghỉ thuộc loại nghỉ thứ 3 | AttendanceItemsTable, AttendancesTable | AttendanceItemsTable | — | Có tham chiếu | Service/pivot | SYSTEM_MANAGED |
| `overtime_type_id1` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tăng ca thứ 1 trong kết quả công | AttendanceItemsTable, AttendancesTable | AttendanceItemsTable | — | Có tham chiếu | Service/pivot | SYSTEM_MANAGED |
| `overtime_type_id2` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tăng ca thứ 2 trong kết quả công | AttendanceItemsTable, AttendancesTable | AttendanceItemsTable | — | Có tham chiếu | Service/pivot | SYSTEM_MANAGED |
| `overtime_type_id3` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tăng ca thứ 3 trong kết quả công | AttendanceItemsTable, AttendancesTable | AttendanceItemsTable | — | Có tham chiếu | Service/pivot | SYSTEM_MANAGED |
| `overtime_type_id4` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tăng ca thứ 4 trong kết quả công | AttendanceItemsTable, AttendancesTable | AttendanceItemsTable | — | Có tham chiếu | Service/pivot | SYSTEM_MANAGED |
| `overtime_hours1` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ tăng ca thuộc loại tăng ca thứ 1 | AttendanceItemsTable, AttendancesTable | AttendanceItemsTable | — | Có tham chiếu | Service/pivot | SYSTEM_MANAGED |
| `overtime_hours2` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ tăng ca thuộc loại tăng ca thứ 2 | AttendanceItemsTable, AttendancesTable | AttendanceItemsTable | — | Có tham chiếu | Service/pivot | SYSTEM_MANAGED |
| `overtime_hours3` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ tăng ca thuộc loại tăng ca thứ 3 | AttendanceItemsTable, AttendancesTable | AttendanceItemsTable | — | Có tham chiếu | Service/pivot | SYSTEM_MANAGED |
| `overtime_hours4` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ tăng ca thuộc loại tăng ca thứ 4 | AttendanceItemsTable, AttendancesTable | AttendanceItemsTable | — | Có tham chiếu | Service/pivot | SYSTEM_MANAGED |
| `pregnancy_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ liên quan chế độ thai sản | AttendanceItemsTable | AttendanceItemsTable, AttendanceLegacyEngine | — | Có tham chiếu | Service/pivot | SYSTEM_MANAGED |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả hoặc ghi chú | AttendancesController, AttendanceItemsTable, AttendancesTable | AttendanceCalculationService, AttendancesTable, LeaveTypesTable | — | Có tham chiếu | Service/pivot | SYSTEM_MANAGED |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema | AttendancesController, AttendanceItemsTable, AttendancesTable | AttendancesController, AttendanceCalculationService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema | AttendancesController, AttendanceItemsTable, AttendancesTable | AttendancesController, AttendanceCalculationService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo | AttendancesController | AttendanceCalculationService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật | AttendancesController | AttendanceCalculationService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm | AttendancesController, AttendanceItemsTable, AttendancesTable | AttendancesController, AttendanceCalculationService, AttendancesTable, LeaveTypesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### attendance_logs

[DDL](../../data/reference/hrm.sql#L283) · V1 AttendanceLogsTable.php · V2 AttendanceLogsTable / AttendanceLog.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | AttendanceLogsTable | WorkdayAnalysisService, AttendanceLogsTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | AttendanceLogsTable |  | — | ORM schema | Chưa xác minh | LEGACY_COMPATIBILITY |
| `employee_id` | `int UNSIGNED NULL DEFAULT NULL` | Hồ sơ nhân sự | AttendanceLogsTable | WorkdayAnalysisService, AttendanceLogsTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `card_code` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã thẻ hoặc mã nhận diện chấm công | AttendanceLogsTable |  | — | ORM schema | Chưa xác minh | LEGACY_COMPATIBILITY |
| `machine_no` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã hoặc số máy chấm công | AttendanceLogsTable |  | — | ORM schema | Chưa xác minh | LEGACY_COMPATIBILITY |
| `location` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Vị trí phát sinh nhật ký chấm công | AttendanceLogsTable |  | — | ORM schema | Chưa xác minh | LEGACY_COMPATIBILITY |
| `time_log` | `datetime NULL DEFAULT NULL` | Ngày giờ quẹt thẻ hoặc ghi nhận chấm công | AttendanceLogsTable | AttendanceLogsTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `log_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã loại nhật ký chấm công | AttendanceLogsTable | AttendanceLogsTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `status_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã trạng thái nhật ký chấm công | AttendanceLogsTable |  | — | ORM schema | Chưa xác minh | LEGACY_COMPATIBILITY |
| `miss_scan_reason_id` | `int UNSIGNED NULL DEFAULT NULL` | ID lý do thiếu lần quẹt thẻ | AttendanceLogsTable |  | — | ORM schema | Chưa xác minh | LEGACY_COMPATIBILITY |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả hoặc ghi chú | AttendanceLogsTable |  | — | ORM schema | Chưa xác minh | LEGACY_COMPATIBILITY |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema | AttendanceLogsTable | WorkdayAnalysisService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema | AttendanceLogsTable | WorkdayAnalysisService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |  |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |  |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm | AttendanceLogsTable | WorkdayAnalysisService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### attendances

[DDL](../../data/reference/hrm.sql#L358) · V1 AttendancesTable.php · V2 AttendancesTable / Attendance.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | AttendancesController, AttendanceItemsTable, AttendancesTable | AttendancesController, EmployeesController, AttendanceCalculationService, AttendanceItemsTable | id | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | AttendancesController, AttendanceItemsTable, AttendancesTable | AttendancesController, EmployeesController, AttendanceCalculationService, AttendancesTable | code | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `attendance_month` | `datetime NULL DEFAULT NULL` | Tháng hoặc kỳ công được tổng hợp | AttendancesController, AttendancesTable | AttendancesController, AttendanceCalculationService, AttendancesTable, AttendanceLegacyEngine | attendance_month | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `employee_id` | `int UNSIGNED NULL DEFAULT NULL` | Hồ sơ nhân sự | AttendancesController, AttendancesTable, WorkHistoriesTable | AttendancesController, EmployeesController, AttendanceCalculationService, AttendancesTable | employee_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `work_history_id` | `int UNSIGNED NULL DEFAULT NULL` | Bối cảnh công tác lịch sử | AttendancesTable, WorkHistoriesTable | AttendanceCalculationService, AttendancesTable, AttendanceLegacyEngine | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `std_work_day` | `decimal(10, 2) NULL DEFAULT NULL` | Số công chuẩn của kỳ | AttendancesController, AttendancesTable | AttendancesController, AttendanceCalculationService, AttendancesTable, AttendanceLegacyEngine | std_work_day | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `real_work_day` | `decimal(10, 2) NULL DEFAULT NULL` | Số công thực tế theo thuật toán tổng hợp | AttendancesController, AttendancesTable | AttendancesController, AttendanceCalculationService, AttendancesTable, AttendanceLegacyEngine | real_work_day | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `paid_work_day` | `decimal(10, 2) NULL DEFAULT NULL` | Số công được tính hưởng lương | AttendancesController, AttendancesTable | AttendancesController, AttendanceCalculationService, AttendancesTable, AttendanceLegacyEngine | paid_work_day | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `night_shift_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Tổng giờ làm việc ban đêm ngày thường | AttendanceItemsTable, AttendancesTable | AttendanceItemsTable, AttendancesTable, AttendanceLegacyEngine | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `weekend_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Tổng giờ làm vào ngày nghỉ hàng tuần | AttendanceItemsTable, AttendancesTable | AttendanceItemsTable, AttendancesTable, AttendanceLegacyEngine | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `weekend_night_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Tổng giờ đêm vào ngày nghỉ hàng tuần | AttendanceItemsTable, AttendancesTable | AttendanceItemsTable, AttendancesTable, AttendanceLegacyEngine | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `holiday_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Tổng giờ làm vào ngày lễ | AttendanceItemsTable, AttendancesTable | AttendanceItemsTable, AttendancesTable, AttendanceLegacyEngine | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `holiday_night_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Tổng giờ đêm vào ngày lễ | AttendanceItemsTable, AttendancesTable | AttendanceItemsTable, AttendancesTable, AttendanceLegacyEngine | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `paid_leave_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Tổng giờ nghỉ được phân loại có lương | AttendanceItemsTable, AttendancesTable | AttendanceItemsTable, AttendancesTable, AttendanceLegacyEngine | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `un_paid_leave_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Tổng giờ nghỉ không lương | AttendanceItemsTable, AttendancesTable | AttendanceItemsTable, AttendancesTable, AttendanceLegacyEngine | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `leave_type_id1` | `int UNSIGNED NULL DEFAULT NULL` | ID loại nghỉ thứ 1 trong kết quả công | AttendanceItemsTable, AttendancesTable | AttendanceItemsTable, LeaveTypesTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `leave_type_id2` | `int UNSIGNED NULL DEFAULT NULL` | ID loại nghỉ thứ 2 trong kết quả công | AttendanceItemsTable, AttendancesTable | AttendanceItemsTable, LeaveTypesTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `leave_type_id3` | `int UNSIGNED NULL DEFAULT NULL` | ID loại nghỉ thứ 3 trong kết quả công | AttendanceItemsTable, AttendancesTable | AttendanceItemsTable, LeaveTypesTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `leave_type_id4` | `int UNSIGNED NULL DEFAULT NULL` | ID loại nghỉ thứ 4 trong kết quả công | AttendancesTable | LeaveTypesTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `leave_type_id5` | `int UNSIGNED NULL DEFAULT NULL` | ID loại nghỉ thứ 5 trong kết quả công | AttendancesTable | LeaveTypesTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `leave_type_id6` | `int UNSIGNED NULL DEFAULT NULL` | ID loại nghỉ thứ 6 trong kết quả công | AttendancesTable | LeaveTypesTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `leave_hours1` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ nghỉ thuộc loại nghỉ thứ 1 | AttendanceItemsTable, AttendancesTable | AttendanceItemsTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `leave_hours2` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ nghỉ thuộc loại nghỉ thứ 2 | AttendanceItemsTable, AttendancesTable | AttendanceItemsTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `leave_hours3` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ nghỉ thuộc loại nghỉ thứ 3 | AttendanceItemsTable, AttendancesTable | AttendanceItemsTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `leave_hours4` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ nghỉ thuộc loại nghỉ thứ 4 | AttendancesTable |  | — | ORM schema | Entity cho phép, qua allowlist | SYSTEM_MANAGED |
| `leave_hours5` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ nghỉ thuộc loại nghỉ thứ 5 | AttendancesTable |  | — | ORM schema | Entity cho phép, qua allowlist | SYSTEM_MANAGED |
| `leave_hours6` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ nghỉ thuộc loại nghỉ thứ 6 | AttendancesTable |  | — | ORM schema | Entity cho phép, qua allowlist | SYSTEM_MANAGED |
| `overtime_type_id1` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tăng ca thứ 1 trong kết quả công | AttendanceItemsTable, AttendancesTable | AttendanceItemsTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `overtime_type_id2` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tăng ca thứ 2 trong kết quả công | AttendanceItemsTable, AttendancesTable | AttendanceItemsTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `overtime_type_id3` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tăng ca thứ 3 trong kết quả công | AttendanceItemsTable, AttendancesTable | AttendanceItemsTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `overtime_type_id4` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tăng ca thứ 4 trong kết quả công | AttendanceItemsTable, AttendancesTable | AttendanceItemsTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `overtime_type_id5` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tăng ca thứ 5 trong kết quả công | AttendancesTable |  | — | ORM schema | Entity cho phép, qua allowlist | SYSTEM_MANAGED |
| `overtime_type_id6` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tăng ca thứ 6 trong kết quả công | AttendancesTable |  | — | ORM schema | Entity cho phép, qua allowlist | SYSTEM_MANAGED |
| `overtime_type_id7` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tăng ca thứ 7 trong kết quả công | AttendancesTable |  | — | ORM schema | Entity cho phép, qua allowlist | SYSTEM_MANAGED |
| `overtime_type_id8` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tăng ca thứ 8 trong kết quả công | AttendancesTable |  | — | ORM schema | Entity cho phép, qua allowlist | SYSTEM_MANAGED |
| `overtime_hours1` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ tăng ca thuộc loại tăng ca thứ 1 | AttendanceItemsTable, AttendancesTable | AttendanceItemsTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `overtime_hours2` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ tăng ca thuộc loại tăng ca thứ 2 | AttendanceItemsTable, AttendancesTable | AttendanceItemsTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `overtime_hours3` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ tăng ca thuộc loại tăng ca thứ 3 | AttendanceItemsTable, AttendancesTable | AttendanceItemsTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `overtime_hours4` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ tăng ca thuộc loại tăng ca thứ 4 | AttendanceItemsTable, AttendancesTable | AttendanceItemsTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `overtime_hours5` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ tăng ca thuộc loại tăng ca thứ 5 | AttendancesTable |  | — | ORM schema | Entity cho phép, qua allowlist | SYSTEM_MANAGED |
| `overtime_hours6` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ tăng ca thuộc loại tăng ca thứ 6 | AttendancesTable |  | — | ORM schema | Entity cho phép, qua allowlist | SYSTEM_MANAGED |
| `overtime_hours7` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ tăng ca thuộc loại tăng ca thứ 7 | AttendancesTable |  | — | ORM schema | Entity cho phép, qua allowlist | SYSTEM_MANAGED |
| `overtime_hours8` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ tăng ca thuộc loại tăng ca thứ 8 | AttendancesTable |  | — | ORM schema | Entity cho phép, qua allowlist | SYSTEM_MANAGED |
| `sick_day_taken` | `decimal(10, 2) NULL DEFAULT NULL` | Số ngày nghỉ ốm đã sử dụng | AttendancesTable | AttendanceCalculationService, AttendancesTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `sick_day_remain` | `decimal(10, 2) NULL DEFAULT NULL` | Số ngày nghỉ ốm còn lại | AttendancesTable | AttendanceCalculationService, AttendancesTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `anl_day_available` | `decimal(10, 2) NULL DEFAULT NULL` | Số ngày phép năm có thể sử dụng | AttendancesTable | AttendanceCalculationService, AttendancesTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `anl_day_addin` | `decimal(10, 2) NULL DEFAULT NULL` | Số ngày phép năm cộng bổ sung | AttendancesTable | AttendanceCalculationService, AttendancesTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `anl_day_using` | `decimal(10, 2) NULL DEFAULT NULL` | Số ngày phép năm đã sử dụng | AttendancesTable | AttendanceCalculationService, AttendancesTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `anl_day_remain` | `decimal(10, 2) NULL DEFAULT NULL` | Số ngày phép năm còn lại | AttendancesTable | AttendanceCalculationService, AttendancesTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `late_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Tổng giờ đi trễ đã quy đổi | AttendancesTable | AttendancesTable, AttendanceLegacyEngine | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `early_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Tổng giờ về sớm đã quy đổi | AttendancesTable | AttendancesTable, AttendanceLegacyEngine | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `late_early_count` | `int NULL DEFAULT NULL` | Tổng số lần đi trễ hoặc về sớm | AttendanceItemsTable, AttendancesTable | AttendanceItemsTable, AttendancesTable, AttendanceLegacyEngine | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả hoặc ghi chú | AttendancesController, AttendanceItemsTable, AttendancesTable | AttendanceCalculationService, AttendancesTable, LeaveTypesTable | description | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema | AttendancesController, AttendanceItemsTable, AttendancesTable | AttendancesController, AttendanceCalculationService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema | AttendancesController, AttendanceItemsTable, AttendancesTable | AttendancesController, AttendanceCalculationService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo | AttendancesController | AttendanceCalculationService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật | AttendancesController | AttendanceCalculationService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm | AttendancesController, AttendanceItemsTable, AttendancesTable | AttendancesController, EmployeesController, AttendanceCalculationService, AttendancesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### banks

[DDL](../../data/reference/hrm.sql#L433) · V1 BanksTable.php · V2 BanksTable / Entity.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | EmployeeBankAccountsController, BanksTable, EmployeeBankAccountsTable | EmployeeBankAccountsController, OptionService, BanksTable, EmployeeBankAccountsTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | EmployeeBankAccountsController, BanksTable, EmployeeBankAccountsTable | EmployeeBankAccountsController, OptionService, EmployeeBankAccountsTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `bank_name` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên ngân hàng | EmployeeBankAccountsController, BanksTable | EmployeeBankAccountsController, OptionService, BanksTable, EmployeeBankAccountsTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `bank_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Loại ngân hàng | BanksTable |  | — | ORM schema | Chưa xác minh | LEGACY_COMPATIBILITY |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả, ghi chú | EmployeeBankAccountsController, BanksTable, EmployeeBankAccountsTable | EmployeeBankAccountsController, EmployeeBankAccountsTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema | EmployeeBankAccountsController, BanksTable | EmployeeBankAccountsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema | EmployeeBankAccountsController, BanksTable | EmployeeBankAccountsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo | EmployeeBankAccountsController | EmployeeBankAccountsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật | EmployeeBankAccountsController | EmployeeBankAccountsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm | EmployeeBankAccountsController, BanksTable | EmployeeBankAccountsController, OptionService, EmployeeBankAccountsTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### business_trip_costs

[DDL](../../data/reference/hrm.sql#L488) · V1 BusinessTripCostsTable.php · V2 reader hoặc guard.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | BusinessTripCostsTable, BusinessTripsTable | ContractsController, CurrenciesTable, EmployeesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | BusinessTripCostsTable, BusinessTripsTable | ContractsController, CurrenciesTable, EmployeesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `business_trip_id` | `int UNSIGNED NULL DEFAULT NULL` | ID chuyến công tác | BusinessTripCostsTable, BusinessTripsTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `business_cost_id` | `int UNSIGNED NULL DEFAULT NULL` | ID danh mục loại chi phí công tác | BusinessTripCostsTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `cost_submited` | `decimal(18, 2) NULL DEFAULT NULL` | Số tiền chi phí đề nghị · giữ nguyên chính tả Submited của bảng gốc | BusinessTripCostsTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `cost_approved` | `decimal(18, 2) NULL DEFAULT NULL` | Số tiền chi phí được duyệt | BusinessTripCostsTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `cost_payment` | `decimal(18, 2) NULL DEFAULT NULL` | Số tiền chi phí thanh toán | BusinessTripCostsTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `currency_id` | `int UNSIGNED NULL DEFAULT NULL` | ID đơn vị tiền tệ | BusinessTripCostsTable, BusinessTripsTable | CurrenciesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả hoặc ghi chú | BusinessTripCostsTable, BusinessTripsTable | CurrenciesTable, EmployeesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema | BusinessTripCostsTable, BusinessTripsTable | ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema | BusinessTripCostsTable, BusinessTripsTable | ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |  | ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |  | ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm | BusinessTripCostsTable, BusinessTripsTable | ContractsController, CurrenciesTable, EmployeesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### business_trip_employees

[DDL](../../data/reference/hrm.sql#L516) · V1 BusinessTripEmployeesTable.php · V2 reader hoặc guard.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | BusinessTripEmployeesTable, BusinessTripsTable | ContractsController, CurrenciesTable, EmployeesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | BusinessTripEmployeesTable, BusinessTripsTable | ContractsController, CurrenciesTable, EmployeesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `business_trip_id` | `int UNSIGNED NULL DEFAULT NULL` | ID chuyến công tác | BusinessTripEmployeesTable, BusinessTripsTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `employee_id` | `int UNSIGNED NULL DEFAULT NULL` | Hồ sơ nhân sự | BusinessTripEmployeesTable, BusinessTripsTable | ContractsController, EmployeesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `is_required_visa` | `tinyint(1) NULL DEFAULT NULL` | Cờ nhân viên cần thị thực | BusinessTripEmployeesTable, BusinessTripsTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `date_issued` | `datetime NULL DEFAULT NULL` | Ngày cấp thị thực hoặc giấy tờ | BusinessTripEmployeesTable, BusinessTripsTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `date_expiry` | `datetime NULL DEFAULT NULL` | Ngày hết hạn thị thực hoặc giấy tờ | BusinessTripEmployeesTable, BusinessTripsTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `business_cost` | `decimal(18, 2) NULL DEFAULT NULL` | Chi phí công tác phân bổ cho nhân viên | BusinessTripEmployeesTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `currency_id` | `int UNSIGNED NULL DEFAULT NULL` | ID tiền tệ áp dụng | BusinessTripEmployeesTable, BusinessTripsTable | CurrenciesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả hoặc ghi chú | BusinessTripEmployeesTable, BusinessTripsTable | CurrenciesTable, EmployeesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema | BusinessTripEmployeesTable, BusinessTripsTable | ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema | BusinessTripEmployeesTable, BusinessTripsTable | ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |  | ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |  | ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm | BusinessTripEmployeesTable, BusinessTripsTable | ContractsController, CurrenciesTable, EmployeesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### business_trips

[DDL](../../data/reference/hrm.sql#L546) · V1 BusinessTripsTable.php · V2 reader hoặc guard.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | BusinessTripCostsTable, BusinessTripEmployeesTable, BusinessTripsTable | ContractsController, AttendanceCalculationService, AttendanceLegacyEngine, DutyCreditEngine | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | BusinessTripCostsTable, BusinessTripEmployeesTable, BusinessTripsTable | ContractsController, AttendanceCalculationService, CurrenciesTable, EmployeesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `employee_id` | `int UNSIGNED NULL DEFAULT NULL` | Hồ sơ nhân sự | BusinessTripEmployeesTable, BusinessTripsTable | ContractsController, AttendanceCalculationService, AttendanceLegacyEngine, DutyCreditEngine | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `business_trip_name` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên hoặc tiêu đề chuyến công tác | BusinessTripsTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `business_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã loại công tác | BusinessTripsTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `proposed_by` | `int UNSIGNED NULL DEFAULT NULL` | ID nhân viên đề xuất | BusinessTripsTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `country_id` | `int UNSIGNED NULL DEFAULT NULL` | ID quốc gia nơi công tác | BusinessTripsTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `province_id` | `int UNSIGNED NULL DEFAULT NULL` | ID tỉnh hoặc thành phố nơi công tác | BusinessTripsTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `district_id` | `int UNSIGNED NULL DEFAULT NULL` | ID quận hoặc huyện nơi công tác | BusinessTripsTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `ward_id` | `int UNSIGNED NULL DEFAULT NULL` | ID phường hoặc xã nơi công tác | BusinessTripsTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `address` | `varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Địa chỉ công tác | BusinessTripsTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `inviter` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Đơn vị hoặc cá nhân mời công tác | BusinessTripsTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `date_from_plan` | `datetime NULL DEFAULT NULL` | Ngày giờ bắt đầu công tác dự kiến | BusinessTripsTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `date_end_plan` | `datetime NULL DEFAULT NULL` | Ngày giờ kết thúc công tác dự kiến | BusinessTripsTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `date_start_actual` | `datetime NULL DEFAULT NULL` | Ngày giờ bắt đầu công tác thực tế | BusinessTripsTable | AttendanceCalculationService, AttendanceLegacyEngine, DutyCreditEngine, WorkdayAnalysisService | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `date_end_actual` | `datetime NULL DEFAULT NULL` | Ngày giờ kết thúc công tác thực tế | BusinessTripsTable | AttendanceCalculationService, AttendanceLegacyEngine, DutyCreditEngine, WorkdayAnalysisService | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `total_business_cost` | `decimal(18, 2) NULL DEFAULT NULL` | Tổng chi phí công tác | BusinessTripsTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `currency_id` | `int UNSIGNED NULL DEFAULT NULL` | ID đơn vị tiền tệ | BusinessTripCostsTable, BusinessTripEmployeesTable, BusinessTripsTable | CurrenciesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `is_required_visa` | `tinyint(1) NULL DEFAULT NULL` | Cờ có yêu cầu thị thực (visa) | BusinessTripEmployeesTable, BusinessTripsTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `date_issued` | `datetime NULL DEFAULT NULL` | Ngày cấp thị thực hoặc giấy tờ | BusinessTripEmployeesTable, BusinessTripsTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `date_expiry` | `datetime NULL DEFAULT NULL` | Ngày hết hạn thị thực hoặc giấy tờ | BusinessTripEmployeesTable, BusinessTripsTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `status` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã trạng thái phê duyệt chuyến công tác | BusinessTripsTable | ContractsController, AttendanceCalculationService, DutyCreditEngine, WorkdayAnalysisService | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `is_send_mail` | `tinyint(1) NULL DEFAULT NULL` | Cờ liên quan việc gửi email | BusinessTripsTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `current_approve_by` | `int UNSIGNED NULL DEFAULT NULL` | ID nhân viên duyệt hiện tại | BusinessTripsTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `next_approve_by` | `int UNSIGNED NULL DEFAULT NULL` | ID nhân viên dự kiến duyệt tiếp theo | BusinessTripsTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `feedback_comment` | `varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Nội dung phản hồi | BusinessTripsTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `reject_comment` | `varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Nội dung hoặc lý do từ chối | BusinessTripsTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả hoặc ghi chú | BusinessTripCostsTable, BusinessTripEmployeesTable, BusinessTripsTable | AttendanceCalculationService, CurrenciesTable, EmployeesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema | BusinessTripCostsTable, BusinessTripEmployeesTable, BusinessTripsTable | ContractsController, AttendanceCalculationService, WorkdayAnalysisService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema | BusinessTripCostsTable, BusinessTripEmployeesTable, BusinessTripsTable | ContractsController, AttendanceCalculationService, WorkdayAnalysisService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |  | ContractsController, AttendanceCalculationService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |  | ContractsController, AttendanceCalculationService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm | BusinessTripCostsTable, BusinessTripEmployeesTable, BusinessTripsTable | ContractsController, AttendanceCalculationService, DutyCreditEngine, WorkdayAnalysisService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### candidates

[DDL](../../data/reference/hrm.sql#L595) · V1 CandidatesTable.php · V2 reader hoặc guard.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | CandidatesTable | ContractsController, CurrenciesTable, EmployeesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | CandidatesTable | ContractsController, CurrenciesTable, EmployeesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `candidate_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Loại ứng viên | CandidatesTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `candidate_name` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Họ và tên ứng viên | CandidatesTable | EmployeesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `date_of_birth` | `datetime NULL DEFAULT NULL` | Ngày sinh | CandidatesTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `yob` | `int NULL DEFAULT NULL` | Năm sinh | CandidatesTable | EmployeesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `place_of_birth` | `varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Nơi sinh | CandidatesTable | EmployeesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `place_of_birth_id` | `int UNSIGNED NULL DEFAULT NULL` | ID tỉnh, thành nơi sinh | CandidatesTable | EmployeesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `gender` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Giới tính | CandidatesTable | EmployeesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `id_number` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Số giấy tờ tùy thân (CCCD/CMND) | CandidatesTable | EmployeesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `date_id_number` | `datetime NULL DEFAULT NULL` | Ngày cấp giấy tờ tùy thân | CandidatesTable | EmployeesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `place_id_number` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Nơi cấp giấy tờ tùy thân | CandidatesTable | EmployeesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `place_id_number_id` | `int UNSIGNED NULL DEFAULT NULL` | ID tỉnh, thành nơi cấp giấy tờ | CandidatesTable | EmployeesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `cell_phone` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Số điện thoại di động | CandidatesTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `email` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Địa chỉ email | CandidatesTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `country_id` | `int UNSIGNED NULL DEFAULT NULL` | ID quốc gia địa chỉ thường trú | CandidatesTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `province_id` | `int UNSIGNED NULL DEFAULT NULL` | ID tỉnh, thành thường trú | CandidatesTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `district_id` | `int UNSIGNED NULL DEFAULT NULL` | ID quận, huyện thường trú | CandidatesTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `ward_id` | `int UNSIGNED NULL DEFAULT NULL` | ID phường, xã thường trú | CandidatesTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `address` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Địa chỉ thường trú chi tiết | CandidatesTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `tem_country_id` | `int UNSIGNED NULL DEFAULT NULL` | ID quốc gia tạm trú (TemCountryID từ nguồn) | CandidatesTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `tem_province_id` | `int UNSIGNED NULL DEFAULT NULL` | ID tỉnh, thành tạm trú (TemProvinceID) | CandidatesTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `tem_district_id` | `int UNSIGNED NULL DEFAULT NULL` | ID quận, huyện tạm trú (TemDistrictID) | CandidatesTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `tem_ward_id` | `int UNSIGNED NULL DEFAULT NULL` | ID phường, xã tạm trú (TemWardID) | CandidatesTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `team_address` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Địa chỉ tạm trú · giữ đúng tên TeamAddress của nguồn | CandidatesTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `education_id` | `int UNSIGNED NULL DEFAULT NULL` | ID trình độ học vấn | CandidatesTable | EmployeesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `candidate_source_id` | `int UNSIGNED NULL DEFAULT NULL` | ID nguồn tuyển dụng | CandidatesTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `requisition_id` | `int UNSIGNED NULL DEFAULT NULL` | ID yêu cầu tuyển dụng | CandidatesTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `years_of_experience` | `decimal(10, 2) NULL DEFAULT NULL` | Số năm kinh nghiệm | CandidatesTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `achievements` | `varchar(250) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Thành tích | CandidatesTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `strength` | `varchar(250) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Điểm mạnh | CandidatesTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `weakness` | `varchar(250) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Điểm yếu | CandidatesTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `interests` | `varchar(250) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Sở thích | CandidatesTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `picture` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Đường dẫn ảnh ứng viên | CandidatesTable | EmployeesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `application_stage_id` | `int UNSIGNED NULL DEFAULT NULL` | ID giai đoạn tuyển dụng | CandidatesTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `status` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Trạng thái hồ sơ ứng viên | CandidatesTable | ContractsController, EmployeesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `sal_current` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mức lương hiện tại theo dữ liệu nguồn | CandidatesTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `sal_current_currency_id` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tiền mức lương hiện tại | CandidatesTable | CurrenciesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `sal_expect` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mức lương kỳ vọng theo dữ liệu nguồn | CandidatesTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `sal_expect_currency_id` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tiền mức lương kỳ vọng | CandidatesTable | CurrenciesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `join_date_expect` | `datetime NULL DEFAULT NULL` | Ngày dự kiến bắt đầu làm việc | CandidatesTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `marital_status` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tình trạng hôn nhân | CandidatesTable | EmployeesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `ethnic_id` | `int UNSIGNED NULL DEFAULT NULL` | ID dân tộc | CandidatesTable | EmployeesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `religion_id` | `int UNSIGNED NULL DEFAULT NULL` | ID tôn giáo | CandidatesTable | EmployeesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `nationality_id` | `int UNSIGNED NULL DEFAULT NULL` | ID quốc tịch | CandidatesTable | EmployeesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `origin_country` | `varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Thông tin nguyên quán, quê quán | CandidatesTable | EmployeesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `origin_id` | `int UNSIGNED NULL DEFAULT NULL` | ID tỉnh, thành nguyên quán | CandidatesTable | EmployeesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `graduation_id` | `int UNSIGNED NULL DEFAULT NULL` | ID trình độ tốt nghiệp | CandidatesTable | EmployeesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `date_send_email` | `datetime NULL DEFAULT NULL` | Ngày gửi email tuyển dụng | CandidatesTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `is_analyse` | `tinyint(1) NULL DEFAULT NULL` | Đánh dấu đã phân tích hồ sơ | CandidatesTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `file_attached` | `varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tệp đính kèm thứ nhất | CandidatesTable | EmployeesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `file_attached1` | `varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tệp đính kèm thứ hai | CandidatesTable | EmployeesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Ghi chú, mô tả | CandidatesTable | CurrenciesTable, EmployeesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema | CandidatesTable | ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema | CandidatesTable | ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |  | ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |  | ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NOT NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm | CandidatesTable | ContractsController, CurrenciesTable, EmployeesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### companies

[DDL](../../data/reference/hrm.sql#L673) · V1 reader/không có Table · V2 reader hoặc guard.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính |  | ContractsController, OrgStructuresController, OptionService, EmployeesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng |  | ContractsController, OrgStructuresController, OptionService, EmployeesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `company_code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã công ty |  |  | — | Chưa thấy field | Chưa xác minh | NEEDS_BUSINESS_CONFIRMATION |
| `company_name` | `varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên công ty |  | OptionService | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `company_name_en` | `varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên công ty tiếng Anh |  |  | — | Chưa thấy field | Chưa xác minh | NEEDS_BUSINESS_CONFIRMATION |
| `address` | `varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Địa chỉ công ty |  | OrgStructuresController, OrgStructuresTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `address_en` | `varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Địa chỉ tiếng Anh |  |  | — | Chưa thấy field | Chưa xác minh | NEEDS_BUSINESS_CONFIRMATION |
| `company_phone` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Số điện thoại công ty |  |  | — | Chưa thấy field | Chưa xác minh | NEEDS_BUSINESS_CONFIRMATION |
| `company_fax` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Số fax công ty |  |  | — | Chưa thấy field | Chưa xác minh | NEEDS_BUSINESS_CONFIRMATION |
| `account_no` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Số tài khoản (AccoountNo hệ thống cũ) |  |  | — | Chưa thấy field | Chưa xác minh | NEEDS_BUSINESS_CONFIRMATION |
| `license_information` | `varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Thông tin giấy phép |  |  | — | Chưa thấy field | Chưa xác minh | NEEDS_BUSINESS_CONFIRMATION |
| `discipline_information` | `varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Thông tin kỷ luật |  |  | — | Chưa thấy field | Chưa xác minh | NEEDS_BUSINESS_CONFIRMATION |
| `reward_information` | `varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Thông tin khen thưởng |  |  | — | Chưa thấy field | Chưa xác minh | NEEDS_BUSINESS_CONFIRMATION |
| `logo` | `varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Đường dẫn hoặc thông tin logo |  |  | — | Chưa thấy field | Chưa xác minh | NEEDS_BUSINESS_CONFIRMATION |
| `insurance_unit_id` | `int UNSIGNED NULL DEFAULT NULL` | ID đơn vị bảo hiểm (quan hệ logic) |  |  | — | Chưa thấy field | Chưa xác minh | NEEDS_BUSINESS_CONFIRMATION |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Ghi chú, mô tả |  | OrgStructuresController, EmployeesTable, OrgStructuresTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema |  | ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema |  | ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |  | ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |  | ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm |  | ContractsController, OrgStructuresController, OptionService, EmployeesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### contract_types

[DDL](../../data/reference/hrm.sql#L710) · V1 ContractTypesTable.php · V2 ContractTypesTable / ContractType.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | ContractsController, ContractTypesTable, ContractsTable | AppContractTypesController, AppendixContractsController, ContractTypesController, ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | ContractsController | AppContractTypesController, AppendixContractsController, ContractTypesController, ContractsController | code | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `contract_type_name` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên loại hợp đồng lao động | ContractTypesTable | ContractTypesController, ContractsController, ContractTypesTable, ContractsTable | contract_type_name | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `contract_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nhóm phân loại hợp đồng, cần đối chiếu danh mục nghiệp vụ |  | ContractTypesController, ContractTypesTable | contract_type | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `duration_month` | `decimal(10, 2) NULL DEFAULT NULL` | Thời hạn hợp đồng, tính theo tháng |  | ContractTypesController, ContractTypesTable | duration_month | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả, ghi chú |  | AppContractTypesController, AppendixContractsController, ContractTypesController, AppContractTypesTable | description | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `is_social_ins` | `tinyint(1) NULL DEFAULT NULL` | Cờ áp dụng bảo hiểm xã hội |  | ContractTypesController, ContractTypesTable | is_social_ins | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `is_health_ins` | `tinyint(1) NULL DEFAULT NULL` | Cờ áp dụng bảo hiểm y tế |  | ContractTypesController, ContractTypesTable | is_health_ins | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `is_un_employ_ins` | `tinyint(1) NULL DEFAULT NULL` | Cờ áp dụng bảo hiểm thất nghiệp |  | ContractTypesController, ContractTypesTable | is_un_employ_ins | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `next_contract_id` | `int UNSIGNED NULL DEFAULT NULL` | ID loại hợp đồng kế tiếp, tham chiếu logic đến contract_types.id |  | ContractTypesController, ContractTypesTable | next_contract_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `export_id` | `int UNSIGNED NULL DEFAULT NULL` | ID cấu hình xuất biểu mẫu hợp đồng, liên kết logic với bảng xuất |  | AppContractTypesController, ContractTypesController | export_id | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `day_expire_warning` | `int NULL DEFAULT NULL` | Số ngày cảnh báo trước khi hợp đồng hết hạn |  | ContractTypesController, ContractTypesTable | day_expire_warning | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema | ContractsController | AppendixContractsController, ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema | ContractsController | AppendixContractsController, ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo | ContractsController | AppendixContractsController, ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật | ContractsController | AppendixContractsController, ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm | ContractsController | AppContractTypesController, AppendixContractsController, ContractTypesController, ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### contracts

[DDL](../../data/reference/hrm.sql#L743) · V1 ContractsTable.php · V2 ContractsTable / Contract.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | AppendixContractsController, ContractsController, AppendixContractsTable | AppendixContractsController, ContractsController, EmployeesController, AppendixContractsTable | id | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | ContractsController, AppendixContractsTable, EmployeesTable | AppendixContractsController, ContractsController, EmployeesController, AppendixContractsTable | code | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `employee_id` | `int UNSIGNED NULL DEFAULT NULL` | Hồ sơ nhân sự | AppendixContractsController, ContractsController, AppendixContractsTable | AppendixContractsController, ContractsController, EmployeesController, AppendixContractsTable | employee_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `work_history_id` | `int UNSIGNED NULL DEFAULT NULL` | Bối cảnh công tác lịch sử | AppendixContractsController, ContractsController, AppendixContractsTable | AppendixContractsController, AppendixContractsTable, ContractsTable, ContractInputService | work_history_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `contract_no` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Số hợp đồng lao động | ContractsController, ContractsTable | ContractsController, ContractsTable | contract_no | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `contract_type_id` | `int UNSIGNED NULL DEFAULT NULL` | ID loại hợp đồng, liên kết logic với contract_types.id | ContractsController, ContractTypesTable, ContractsTable | ContractsController, ContractTypesTable, ContractsTable | contract_type_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `date_signed` | `datetime NULL DEFAULT NULL` | Ngày giờ ký hợp đồng | AppendixContractsController, ContractsController, AppendixContractsTable | ContractsController, AppendixContractsTable, ContractsTable | date_signed | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `date_start` | `datetime NULL DEFAULT NULL` | Ngày giờ bắt đầu hiệu lực hợp đồng | ContractsController, ContractsTable | ContractsController, ContractsTable | date_start | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `date_end` | `datetime NULL DEFAULT NULL` | Ngày giờ kết thúc hợp đồng | AppendixContractsController, ContractsController, AppendixContractsTable | AppendixContractsController, ContractsController, AppendixContractsTable, ContractsTable | date_end | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `employee_signed_id` | `int UNSIGNED NULL DEFAULT NULL` | ID nhân viên đại diện ký hợp đồng | AppendixContractsController, ContractsController, AppendixContractsTable | AppendixContractsTable, ContractsTable, ContractInputService | employee_signed_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `salary_rank_id` | `int UNSIGNED NULL DEFAULT NULL` | ID bậc lương | AppendixContractsController, ContractsController, AppendixContractsTable | AppendixContractsTable, ContractsTable, ContractInputService | salary_rank_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `salary_rank_detail_id` | `int UNSIGNED NULL DEFAULT NULL` | ID chi tiết bậc lương | AppendixContractsController, ContractsController, AppendixContractsTable | AppendixContractsTable, ContractsTable, ContractInputService | salary_rank_detail_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `basic_salary` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Lương cơ bản · giữ VARCHAR(100) theo dữ liệu gốc |  | AppendixContractsController, ContractsController, ContractInputService | basic_salary | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `salary_currency_id` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tiền tệ của lương cơ bản |  | CurrenciesTable | salary_currency_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `insurance_salary` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Lương đóng bảo hiểm · giữ VARCHAR(100) theo dữ liệu gốc |  | ContractInputService | insurance_salary | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `ins_sal_currency_id` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tiền tệ của lương đóng bảo hiểm |  | CurrenciesTable | ins_sal_currency_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `personal_rate` | `decimal(12, 4) NULL DEFAULT NULL` | Tỷ lệ hoặc hệ số cá nhân, cần xác nhận đơn vị tính |  | ContractInputService | personal_rate | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `allowance_currency_id1` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tiền tệ của khoản phụ cấp số 1 |  | CurrenciesTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `allowance_value1` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Giá trị khoản phụ cấp số 1 · giữ VARCHAR(100) theo dữ liệu gốc |  | ContractInputService | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `allowance_currency_id2` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tiền tệ của khoản phụ cấp số 2 |  | CurrenciesTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `allowance_value2` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Giá trị khoản phụ cấp số 2 · giữ VARCHAR(100) theo dữ liệu gốc |  | ContractInputService | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `allowance_currency_id3` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tiền tệ của khoản phụ cấp số 3 |  | CurrenciesTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `allowance_value3` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Giá trị khoản phụ cấp số 3 · giữ VARCHAR(100) theo dữ liệu gốc |  | ContractInputService | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `allowance_currency_id4` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tiền tệ của khoản phụ cấp số 4 |  | CurrenciesTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `allowance_value4` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Giá trị khoản phụ cấp số 4 · giữ VARCHAR(100) theo dữ liệu gốc |  | ContractInputService | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `allowance_currency_id5` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tiền tệ của khoản phụ cấp số 5 |  | CurrenciesTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `allowance_value5` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Giá trị khoản phụ cấp số 5 · giữ VARCHAR(100) theo dữ liệu gốc |  | ContractInputService | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `allowance_currency_id6` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tiền tệ của khoản phụ cấp số 6 |  | CurrenciesTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `allowance_value6` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Giá trị khoản phụ cấp số 6 · giữ VARCHAR(100) theo dữ liệu gốc |  | ContractInputService | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `allowance_currency_id7` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tiền tệ của khoản phụ cấp số 7 |  | CurrenciesTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `allowance_value7` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Giá trị khoản phụ cấp số 7 · giữ VARCHAR(100) theo dữ liệu gốc |  | ContractInputService | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `allowance_currency_id8` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tiền tệ của khoản phụ cấp số 8 |  | CurrenciesTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `allowance_value8` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Giá trị khoản phụ cấp số 8 · giữ VARCHAR(100) theo dữ liệu gốc |  | ContractInputService | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `allowance_currency_id9` | `int UNSIGNED NULL DEFAULT NULL` | ID loại tiền tệ của khoản phụ cấp số 9 |  | CurrenciesTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `allowance_value9` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Giá trị khoản phụ cấp số 9 · giữ VARCHAR(100) theo dữ liệu gốc |  | ContractInputService | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `status` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã trạng thái hợp đồng | ContractsController, EmployeesTable | ContractsController, EmployeesController, ContractsTable | status | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả, ghi chú | EmployeesTable | AppendixContractsController, AppendixContractsTable, ContractTypesTable, ContractsTable | description | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema | AppendixContractsController, ContractsController | AppendixContractsController, ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema | AppendixContractsController, ContractsController | AppendixContractsController, ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo | AppendixContractsController, ContractsController | AppendixContractsController, ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật | AppendixContractsController, ContractsController | AppendixContractsController, ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm | AppendixContractsController, ContractsController, EmployeesTable | AppendixContractsController, ContractsController, EmployeesController, AppendixContractsTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `file_attached` | `varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Thông tin hoặc đường dẫn tệp hợp đồng đính kèm | EmployeesTable | AppendixContractsTable, ContractsTable | file_attached | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |

### cost_centers

[DDL](../../data/reference/hrm.sql#L804) · V1 CostCentersTable.php · V2 reader hoặc guard.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | CostCentersTable, JobTitlesTable | ContractsController, EmployeesTable, JobTitlesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | CostCentersTable, JobTitlesTable | ContractsController, EmployeesTable, JobTitlesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `cost_center_name` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên trung tâm chi phí | CostCentersTable | EmployeesTable, JobTitlesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `cost_center_group` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Nhóm trung tâm chi phí | CostCentersTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Ghi chú, mô tả | CostCentersTable, JobTitlesTable | EmployeesTable, JobTitlesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema | CostCentersTable | ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema | CostCentersTable | ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |  | ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |  | ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NOT NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm | CostCentersTable | ContractsController, EmployeesTable, JobTitlesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### countries

[DDL](../../data/reference/hrm.sql#L853) · V1 CountriesTable.php · V2 reader hoặc guard.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int NOT NULL AUTO_INCREMENT` | Định danh chính | BusinessTripsTable, CandidatesTable, CountriesTable | ContractsController, EmployeeAddressValidator, OptionService, EmployeesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | BusinessTripsTable, CandidatesTable, CountriesTable | ContractsController, OptionService, EmployeesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `ins_code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | ins_code | CountriesTable, ProvincesTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `tax_code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | tax_code | CountriesTable, ProvincesTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `name` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | name | CountriesTable, ProvincesTable | ContractsController, OptionService, EmployeesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `name_en` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | name_en | CountriesTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `is_default` | `tinyint(1) NOT NULL DEFAULT 0` | is_default | CountriesTable | OptionService | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | description | BusinessTripsTable, CandidatesTable, CountriesTable | EmployeesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `order_no` | `int NULL DEFAULT NULL` | order_no | CountriesTable, ProvincesTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `created_by` | `int NULL DEFAULT NULL` | Actor tạo theo schema | BusinessTripsTable, CandidatesTable, CountriesTable | ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `int NULL DEFAULT NULL` | Actor cập nhật theo schema | BusinessTripsTable, CandidatesTable, CountriesTable | ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |  | ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |  | ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NOT NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm | BusinessTripsTable, CandidatesTable, CountriesTable | ContractsController, EmployeeAddressValidator, OptionService, EmployeesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### demo_categories

[DDL](../../data/reference/hrm.sql#L881) · V1 reader/không có Table · V2 DemoCategoriesTable / DemoCategory.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int NOT NULL AUTO_INCREMENT` | Định danh chính |  | DemoCategoriesController, DemoCategoriesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL` | Mã nghiệp vụ theo bảng |  | DemoCategoriesController, DemoCategoriesTable | code | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `name` | `varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL` | name |  | DemoCategoriesController, DemoCategoriesTable | name | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `description` | `varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | description |  | DemoCategoriesController, DemoCategoriesTable | description | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `order_no` | `int NOT NULL DEFAULT 0` | order_no |  | DemoCategoriesController, DemoCategoriesTable | order_no | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `is_active` | `tinyint(1) NOT NULL DEFAULT 1` | is_active |  | DemoCategoriesController, DemoCategoriesTable | is_active | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `created_by` | `bigint UNSIGNED NOT NULL` | Actor tạo theo schema |  |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `bigint UNSIGNED NOT NULL` | Actor cập nhật theo schema |  |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NOT NULL DEFAULT CURRENT_TIMESTAMP` | Thời điểm tạo |  | DemoCategoriesController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |  | DemoCategoriesController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NOT NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm |  | DemoCategoriesController, DemoCategoriesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### discipline_types

[DDL](../../data/reference/hrm.sql#L906) · V1 DisciplineTypesTable.php · V2 DisciplineTypesTable / DisciplineType.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int NOT NULL AUTO_INCREMENT` | Định danh chính | DisciplineTypesController, DisciplinesController, DisciplineTypesTable | DisciplineTypesController, DisciplinesController, DisciplineTypesTable, DisciplinesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | DisciplineTypesController, DisciplinesController, DisciplineTypesTable | DisciplineTypesController, DisciplinesController, DisciplineTypesTable, DisciplinesTable | code | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `discipline_type_name` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên loại kỷ luật | DisciplineTypesController, DisciplinesController, DisciplineTypesTable | DisciplineTypesController, DisciplinesController, DisciplineTypesTable, DisciplinesTable | discipline_type_name | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Ghi chú, mô tả | DisciplineTypesController, DisciplinesController, DisciplineTypesTable | DisciplineTypesController, DisciplinesController, DisciplineTypesTable, DisciplinesTable | description | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema | DisciplineTypesController, DisciplinesController, DisciplineTypesTable | DisciplinesController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema | DisciplineTypesController, DisciplinesController, DisciplineTypesTable | DisciplinesController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |  | DisciplinesController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |  | DisciplinesController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NOT NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm | DisciplineTypesController, DisciplinesController | DisciplineTypesController, DisciplinesController, DisciplineTypesTable, DisciplinesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### disciplines

[DDL](../../data/reference/hrm.sql#L933) · V1 DisciplinesTable.php · V2 DisciplinesTable / Discipline.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int NOT NULL AUTO_INCREMENT` | Định danh chính | DisciplineTypesController, DisciplinesController, FaultTypesController | DisciplinesController, EmployeesController, DisciplineTypesTable, DisciplinesTable | id | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | DisciplineTypesController, DisciplinesController, FaultTypesController | DisciplinesController, EmployeesController, DisciplineTypesTable, DisciplinesTable | code | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `discipline_no` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Số quyết định kỷ luật | DisciplinesController, DisciplinesTable | DisciplinesController, DisciplinesTable | discipline_no | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `discipline_level` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mức độ kỷ luật (giá trị gốc dạng chuỗi) | DisciplinesController, DisciplinesTable | DisciplinesController, DisciplinesTable | discipline_level | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `employee_id` | `int NULL DEFAULT NULL` | Hồ sơ nhân sự | DisciplinesController, DisciplinesTable | DisciplinesController, EmployeesController, DisciplinesTable | employee_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `discipline_type_id` | `int NULL DEFAULT NULL` | ID danh mục loại kỷ luật | DisciplineTypesController, DisciplinesController, DisciplinesTable | DisciplinesController, DisciplineTypesTable, DisciplinesTable | discipline_type_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `discipline_reason` | `varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Lý do kỷ luật | DisciplinesController, DisciplinesTable | DisciplinesController, DisciplinesTable | discipline_reason | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `fault_type_id` | `int NULL DEFAULT NULL` | ID loại vi phạm | DisciplinesController, FaultTypesController, DisciplinesTable | DisciplinesController, DisciplinesTable, FaultTypesTable | fault_type_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `description_fault` | `varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả chi tiết hành vi vi phạm | DisciplinesController, DisciplinesTable | DisciplinesController, DisciplinesTable | description_fault | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `date_violation` | `datetime NULL DEFAULT NULL` | Ngày xảy ra vi phạm | DisciplinesController | DisciplinesController, DisciplinesTable | date_violation | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `date_review` | `datetime NULL DEFAULT NULL` | Ngày xem xét xử lý | DisciplinesController | DisciplinesController, DisciplinesTable | date_review | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `date_issued` | `datetime NULL DEFAULT NULL` | Ngày ban hành quyết định | DisciplinesController | DisciplinesController, DisciplinesTable | date_issued | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `date_start` | `datetime NULL DEFAULT NULL` | Ngày bắt đầu hiệu lực | DisciplinesController | DisciplinesController, DisciplinesTable | date_start | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `date_end` | `datetime NULL DEFAULT NULL` | Ngày kết thúc hiệu lực | DisciplinesController | DisciplinesController, DisciplinesTable | date_end | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `discipline_value` | `decimal(18, 2) NULL DEFAULT NULL` | Giá trị liên quan kỷ luật (không mặc định khấu trừ lương) | DisciplinesController, DisciplinesTable | DisciplinesController, DisciplinesTable | discipline_value | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `employee_signed_id` | `int NULL DEFAULT NULL` | ID nhân viên ký quyết định | DisciplinesController, DisciplinesTable | DisciplinesController, DisciplinesTable | employee_signed_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Ghi chú, mô tả | DisciplineTypesController, DisciplinesController, FaultTypesController | DisciplinesController, DisciplineTypesTable, DisciplinesTable, FaultTypesTable | description | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema | DisciplineTypesController, DisciplinesController, FaultTypesController | DisciplinesController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema | DisciplineTypesController, DisciplinesController, FaultTypesController | DisciplinesController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |  | DisciplinesController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |  | DisciplinesController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NOT NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm | DisciplineTypesController, DisciplinesController, FaultTypesController | DisciplinesController, EmployeesController, DisciplineTypesTable, DisciplinesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `file_attached` | `varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Đường dẫn tệp đính kèm | DisciplinesController, DisciplinesTable | DisciplinesController | — | Ẩn khi serialize | Chưa thấy ghi | READ_ONLY |

### districts

[DDL](../../data/reference/hrm.sql#L975) · V1 DistrictsTable.php · V2 reader hoặc guard.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int NOT NULL AUTO_INCREMENT` | Định danh chính | EmployeesController, BusinessTripsTable, CandidatesTable | ContractsController, EmployeesController, OrgStructuresController, EmployeeAddressValidator | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `province_id` | `int NULL DEFAULT NULL` | Tham chiếu province | BusinessTripsTable, CandidatesTable, DistrictsTable | OrgStructuresController, EmployeeAddressValidator, OptionService, OrgStructuresTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | EmployeesController, BusinessTripsTable, CandidatesTable | ContractsController, EmployeesController, OrgStructuresController, OptionService | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `ins_code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | ins_code | DistrictsTable, ProvincesTable, WardsTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `tax_code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | tax_code | DistrictsTable, ProvincesTable, WardsTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `name` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | name | DistrictsTable, ProvincesTable, WardsTable | ContractsController, OptionService, EmployeesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | description | BusinessTripsTable, CandidatesTable, DistrictsTable | OrgStructuresController, EmployeesTable, OrgStructuresTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `order_no` | `int NULL DEFAULT NULL` | order_no | DistrictsTable, ProvincesTable, WardsTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `created_by` | `int NULL DEFAULT NULL` | Actor tạo theo schema | BusinessTripsTable, CandidatesTable, DistrictsTable | ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `int NULL DEFAULT NULL` | Actor cập nhật theo schema | BusinessTripsTable, CandidatesTable, DistrictsTable | ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |  | ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |  | ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NOT NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm | EmployeesController, BusinessTripsTable, CandidatesTable | ContractsController, EmployeesController, OrgStructuresController, EmployeeAddressValidator | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### document_requests

[DDL](../../data/reference/hrm.sql#L1002) · V1 DocumentRequestsTable.php · V2 DocumentRequestsTable / Entity.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | EmployeeDocumentRequestsController, DocumentRequestsTable, EmployeeDocumentRequestsTable | EmployeeDocumentRequestsController, OptionService, DocumentRequestsTable, EmployeeDocumentRequestsTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | EmployeeDocumentRequestsController, DocumentRequestsTable, EmployeeDocumentRequestsTable | EmployeeDocumentRequestsController, OptionService, EmployeeDocumentRequestsTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `paper_type_name` | `varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên loại giấy tờ yêu cầu | EmployeeDocumentRequestsController, DocumentRequestsTable | EmployeeDocumentRequestsController, OptionService, DocumentRequestsTable, EmployeeDocumentRequestsTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `order_number` | `int NULL DEFAULT NULL` | Thứ tự hiển thị | DocumentRequestsTable |  | — | ORM schema | Chưa xác minh | LEGACY_COMPATIBILITY |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả, ghi chú | EmployeeDocumentRequestsController, DocumentRequestsTable, EmployeeDocumentRequestsTable | EmployeeDocumentRequestsController, EmployeeDocumentRequestsTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema | EmployeeDocumentRequestsController, DocumentRequestsTable | EmployeeDocumentRequestsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema | EmployeeDocumentRequestsController, DocumentRequestsTable | EmployeeDocumentRequestsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo | EmployeeDocumentRequestsController | EmployeeDocumentRequestsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật | EmployeeDocumentRequestsController | EmployeeDocumentRequestsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm | EmployeeDocumentRequestsController, DocumentRequestsTable | EmployeeDocumentRequestsController, OptionService, EmployeeDocumentRequestsTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### duty_credit_rules

[DDL](../../data/reference/hrm.sql#L1072) · V1 DutyCreditRulesTable.php · V2 DutyCreditRulesTable / DutyCreditRule.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | DutyCreditRulesTable | DutyCreditRulesController, DutyAdjustmentService, DutyCreditEngine, DutyCreditRulesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `duty_policy_id` | `int UNSIGNED NOT NULL` | Chính sách trực |  | DutyCreditRulesController, DutyAdjustmentService, DutyCreditEngine, DutyCreditRulesTable | duty_policy_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `rest_type` | `tinyint UNSIGNED NOT NULL` | 0 Đi làm, 1 RT sáng, 2 RT chiều, 3 RT cả ngày |  | DutyCreditRulesController, DutyAdjustmentService, DutyCreditEngine, DutyCreditRulesTable | rest_type | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `worked_mask` | `tinyint UNSIGNED NOT NULL` | 0 Không làm, 1 Sáng, 2 Chiều, 3 Cả ngày |  | DutyCreditRulesController, DutyAdjustmentService, DutyCreditEngine, DutyCreditRulesTable | worked_mask | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `target_paid_days` | `decimal(6, 2) NOT NULL` | TỔNG công hưởng lương mục tiêu cho ngày ra trực |  | DutyCreditRulesController, DutyAdjustmentService, DutyCreditEngine, DutyCreditRulesTable | target_paid_days | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `description` | `varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | description |  | DutyCreditRulesController, DutyCreditRulesTable, DutyPoliciesTable | description | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema |  | DutyAdjustmentService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema |  | DutyAdjustmentService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |  | DutyAdjustmentService, DutyCreditRulesTable, DutyPoliciesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |  | DutyAdjustmentService, DutyCreditRulesTable, DutyPoliciesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NOT NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm |  | DutyCreditRulesController, DutyAdjustmentService, DutyCreditEngine | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### duty_daily_adjustments

[DDL](../../data/reference/hrm.sql#L1097) · V1 DutyDailyAdjustmentsTable.php · V2 DutyDailyAdjustmentsTable / DutyDailyAdjustment.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | DutyDailyAdjustmentsTable | DutyDailyAdjustmentsController, EmployeesController, AttendanceCalculationService, DutyAdjustmentService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `duty_rest_id` | `int UNSIGNED NOT NULL` | Nguồn đăng ký ra trực |  | DutyDailyAdjustmentsController, DutyAdjustmentService, DutyDailyAdjustmentsTable, DutyRestsTable | duty_rest_id | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `employee_id` | `int UNSIGNED NOT NULL` | Hồ sơ nhân sự |  | DutyDailyAdjustmentsController, EmployeesController, AttendanceCalculationService, DutyAdjustmentService | employee_id | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `work_date` | `date NOT NULL` | Ngày điều chỉnh · dùng để hạch toán đúng tháng |  | DutyDailyAdjustmentsController, AttendanceCalculationService, DutyAdjustmentService, DutyDailyAdjustmentsTable | work_date | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `attendance_id` | `int UNSIGNED NULL DEFAULT NULL` | Bảng công tháng liên quan |  | DutyDailyAdjustmentsController, AttendanceCalculationService, DutyAdjustmentService, AttendancesTable | attendance_id | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `duty_policy_id` | `int UNSIGNED NOT NULL` | Chính sách đã dùng |  | DutyDailyAdjustmentsController, DutyAdjustmentService, DutyDailyAdjustmentsTable, DutyCreditEngine | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `worked_mask` | `tinyint UNSIGNED NOT NULL` | Mặt nạ sáng/chiều thực làm đã xác thực |  | DutyDailyAdjustmentsController, DutyAdjustmentService, DutyCreditEngine | worked_mask | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `base_paid_days` | `decimal(6, 2) NOT NULL` | Công ngày theo thuật toán gốc (trước trực) |  | DutyDailyAdjustmentsController, DutyCreditEngine | base_paid_days | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `target_paid_days` | `decimal(6, 2) NOT NULL` | Công ngày mục tiêu theo chính sách trực |  | DutyDailyAdjustmentsController, DutyAdjustmentService, DutyCreditEngine | target_paid_days | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `adjustment_paid_days` | `decimal(7, 2) NOT NULL` | Phần chênh = công mục tiêu - công gốc |  | DutyDailyAdjustmentsController, DutyCreditEngine | adjustment_paid_days | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `calculated_at` | `datetime NOT NULL` | Thời điểm tính |  | DutyDailyAdjustmentsController, DutyAdjustmentService, DutyDailyAdjustmentsTable | calculated_at | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema |  | AttendanceCalculationService, DutyAdjustmentService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema |  | AttendanceCalculationService, DutyAdjustmentService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |  | AttendanceCalculationService, DutyAdjustmentService, DutyDailyAdjustmentsTable, DutyRestsTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |  | AttendanceCalculationService, DutyAdjustmentService, DutyDailyAdjustmentsTable, DutyRestsTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NOT NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm |  | EmployeesController, AttendanceCalculationService, DutyAdjustmentService, AttendancesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### duty_policies

[DDL](../../data/reference/hrm.sql#L1128) · V1 DutyPoliciesTable.php · V2 DutyPoliciesTable / DutyPolicy.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | DutyPoliciesTable | DutyCreditRulesController, DutyPoliciesController, EmployeeDutiesController, DutyAdjustmentService | id | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL` | Mã nghiệp vụ theo bảng |  | DutyPoliciesController, EmployeeDutiesController, OptionService, DutyDailyAdjustmentsTable | code | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `policy_name` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL` | Tên chính sách trực và ra trực |  | DutyCreditRulesController, DutyPoliciesController, EmployeeDutiesController, OptionService | policy_name | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `org_structure_id` | `int UNSIGNED NULL DEFAULT NULL` | Phạm vi đơn vị · NULL là mặc định chung |  | DutyPoliciesController, DutyPoliciesTable, EmployeeDutiesTable | org_structure_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `att_grade_type_id` | `int UNSIGNED NULL DEFAULT NULL` | Phạm vi phương thức công · NULL là mặc định chung |  | DutyPoliciesController, DutyPoliciesTable, EmployeeDutiesTable | att_grade_type_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `date_effective` | `date NOT NULL` | Ngày bắt đầu áp dụng · dùng để phiên bản hóa chính sách |  | DutyPoliciesController, DutyCreditEngine, DutyPoliciesTable, EmployeeDutiesTable | date_effective | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `morning_start` | `time NULL DEFAULT NULL` | Giờ bắt đầu phần trực sáng |  | DutyPoliciesController, DutyPoliciesTable | morning_start | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `morning_end` | `time NULL DEFAULT NULL` | Giờ kết thúc phần trực sáng |  | DutyPoliciesController, DutyPoliciesTable | morning_end | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `afternoon_start` | `time NULL DEFAULT NULL` | Giờ bắt đầu phần trực chiều |  | DutyPoliciesController, DutyPoliciesTable | afternoon_start | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `afternoon_end` | `time NULL DEFAULT NULL` | Giờ kết thúc phần trực chiều |  | DutyPoliciesController, DutyPoliciesTable | afternoon_end | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `night_start` | `time NULL DEFAULT NULL` | Giờ bắt đầu phần trực đêm |  | DutyPoliciesController, DutyPoliciesTable | night_start | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `night_end` | `time NULL DEFAULT NULL` | Giờ kết thúc phần trực đêm |  | DutyPoliciesController, DutyPoliciesTable | night_end | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `night_end_next_day` | `tinyint(1) NOT NULL DEFAULT 1` | Đêm kết thúc vào ngày kế tiếp |  | DutyPoliciesController, DutyPoliciesTable | night_end_next_day | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `auto_suggest_rest` | `tinyint(1) NOT NULL DEFAULT 1` | Gợi ý tạo đăng ký RT hôm sau, không tự duyệt |  | DutyPoliciesController, DutyWorkflowService, DutyPoliciesTable | auto_suggest_rest | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `default_rest_type` | `tinyint UNSIGNED NULL DEFAULT 3` | 0 Đi làm, 1 RT sáng, 2 RT chiều, 3 RT cả ngày |  | DutyPoliciesController, DutyWorkflowService, DutyPoliciesTable | default_rest_type | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `overtime_handling` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'SEPARATE'` | SEPARATE: trực không tự chuyển thành tăng ca |  | DutyPoliciesController, DutyPoliciesTable | overtime_handling | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `description` | `varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | description |  | DutyCreditRulesController, DutyPoliciesController, EmployeeDutiesController, DutyCreditRulesTable | description | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `is_active` | `tinyint(1) NOT NULL DEFAULT 1` | is_active |  | DutyPoliciesController, DutyPoliciesTable, EmployeeDutiesTable | is_active | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema |  | DutyAdjustmentService, DutyWorkflowService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema |  | DutyAdjustmentService, DutyWorkflowService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |  | DutyAdjustmentService, DutyCreditRulesTable, DutyDailyAdjustmentsTable, DutyPoliciesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |  | DutyAdjustmentService, DutyCreditRulesTable, DutyDailyAdjustmentsTable, DutyPoliciesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NOT NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm |  | DutyCreditRulesController, DutyPoliciesController, EmployeeDutiesController, DutyAdjustmentService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### duty_rests

[DDL](../../data/reference/hrm.sql#L1166) · V1 DutyRestsTable.php · V2 DutyRestsTable / DutyRest.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | DutyRestsTable | DutyRestsController, EmployeesController, DutyAdjustmentService, DutyCreditEngine | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `employee_duty_id` | `int UNSIGNED NOT NULL` | Lịch trực đêm trước đó |  | DutyRestsController, DutyAdjustmentService, DutyCreditEngine, DutyWorkflowService | employee_duty_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `employee_id` | `int UNSIGNED NOT NULL` | Hồ sơ nhân sự |  | DutyRestsController, EmployeesController, DutyAdjustmentService, DutyCreditEngine | employee_id | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `rest_date` | `date NOT NULL` | Ngày ra trực · có thể nằm ở tháng kế tiếp |  | DutyRestsController, DutyAdjustmentService, DutyCreditEngine, DutyWorkflowService | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `rest_type` | `tinyint UNSIGNED NOT NULL` | 0 Đi làm, 1 RT sáng, 2 RT chiều, 3 RT cả ngày |  | DutyRestsController, DutyAdjustmentService, DutyCreditEngine, DutyWorkflowService | rest_type | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `status` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Draft'` | Draft / Pending / Approved / Rejected / Cancelled |  | DutyRestsController, EmployeesController, DutyAdjustmentService, DutyCreditEngine | status | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `is_suggested` | `tinyint(1) NOT NULL DEFAULT 0` | Được hệ thống đề xuất từ lịch trực đêm |  | DutyRestsController, DutyWorkflowService | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `approved_by` | `int UNSIGNED NULL DEFAULT NULL` | Actor duyệt |  | DutyRestsController, DutyWorkflowService | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `approved_at` | `datetime NULL DEFAULT NULL` | approved_at |  | DutyRestsController, DutyWorkflowService, DutyRestsTable, EmployeeDutiesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `description` | `varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | description |  | DutyRestsController, DutyRestsTable, EmployeeDutiesTable | description | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema |  | DutyAdjustmentService, DutyWorkflowService, WorkdayAnalysisService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema |  | DutyAdjustmentService, DutyWorkflowService, WorkdayAnalysisService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |  | DutyAdjustmentService, DutyDailyAdjustmentsTable, DutyRestsTable, EmployeeDutiesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |  | DutyAdjustmentService, DutyDailyAdjustmentsTable, DutyRestsTable, EmployeeDutiesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NOT NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm |  | DutyRestsController, EmployeesController, DutyAdjustmentService, DutyCreditEngine | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### duty_types

[DDL](../../data/reference/hrm.sql#L1195) · V1 DutyTypesTable.php · V2 DutyTypesTable / DutyType.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | DutyTypesTable | DutyTypesController, EmployeeDutiesController, DutyAdjustmentService, DutyCreditEngine | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL` | Mã nghiệp vụ theo bảng |  | DutyTypesController, EmployeeDutiesController, OptionService, DutyTypesTable | code | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `duty_type_name` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL` | Tên loại trực |  | DutyTypesController, EmployeeDutiesController, OptionService, DutyTypesTable | duty_type_name | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `legacy_value` | `tinyint UNSIGNED NOT NULL` | Giá trị dropdown của hệ thống cũ (1..7) |  | DutyTypesController, DutyTypesTable | legacy_value | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `period_mask` | `tinyint UNSIGNED NOT NULL` | Bitmask: sáng=1, chiều=2, đêm=4 |  | DutyTypesController, DutyAdjustmentService, DutyCreditEngine, DutyWorkflowService | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `description` | `varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Diễn giải |  | DutyTypesController, EmployeeDutiesController, DutyTypesTable, EmployeeDutiesTable | description | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `is_active` | `tinyint(1) NOT NULL DEFAULT 1` | Còn sử dụng |  | DutyTypesController, DutyTypesTable, EmployeeDutiesTable | is_active | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema |  | DutyAdjustmentService, DutyWorkflowService, WorkdayAnalysisService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema |  | DutyAdjustmentService, DutyWorkflowService, WorkdayAnalysisService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |  | DutyAdjustmentService, DutyTypesTable, EmployeeDutiesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |  | DutyAdjustmentService, DutyTypesTable, EmployeeDutiesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NOT NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm |  | DutyTypesController, EmployeeDutiesController, DutyAdjustmentService, DutyCreditEngine | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### educations

[DDL](../../data/reference/hrm.sql#L1229) · V1 EducationsTable.php · V2 EducationsTable / Education.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | CandidatesTable, EducationsTable, EmployeesTable | EducationsController, EducationsTable, EmployeesTable, GraduationsTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | CandidatesTable, EducationsTable, EmployeesTable | EducationsController, EducationsTable, EmployeesTable, GraduationsTable | code | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `order_no` | `int NULL DEFAULT NULL` | Thứ tự |  | EducationsController, EducationsTable | order_no | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `education_name` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên trình độ học vấn | EducationsTable | EducationsController, EducationsTable, EmployeesTable | education_name | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `graduation_id` | `int UNSIGNED NULL DEFAULT NULL` | Trình độ tốt nghiệp | CandidatesTable, EducationsTable, EmployeesTable | EducationsController, EducationsTable, EmployeesTable, GraduationsTable | graduation_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Ghi chú, mô tả | CandidatesTable, EducationsTable, EmployeesTable | EducationsController, EducationsTable, EmployeesTable, GraduationsTable | description | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema | CandidatesTable |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema | CandidatesTable |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |  |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |  |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm | CandidatesTable, EmployeesTable | EducationsController, EducationsTable, EmployeesTable, GraduationsTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### employee_bank_accounts

[DDL](../../data/reference/hrm.sql#L1274) · V1 EmployeeBankAccountsTable.php · V2 EmployeeBankAccountsTable / EmployeeBankAccount.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | EmployeeBankAccountsController, EmployeeBankAccountsTable | EmployeeBankAccountsController, EmployeesController, EmployeeBankAccountsTable | id | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | EmployeeBankAccountsController, EmployeeBankAccountsTable | EmployeeBankAccountsController, EmployeesController, EmployeeBankAccountsTable | code | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `employee_id` | `int UNSIGNED NULL DEFAULT NULL` | Hồ sơ nhân sự | EmployeeBankAccountsController, EmployeeBankAccountsTable | EmployeeBankAccountsController, EmployeesController, EmployeeBankAccountsTable | employee_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `is_transfer` | `tinyint(1) NULL DEFAULT NULL` | Trả qua chuyển khoản: 1 có, 0 không | EmployeeBankAccountsController, EmployeeBankAccountsTable | EmployeeBankAccountsController, EmployeeBankAccountsTable | is_transfer | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `is_cash` | `tinyint(1) NULL DEFAULT NULL` | Trả bằng tiền mặt: 1 có, 0 không | EmployeeBankAccountsController, EmployeeBankAccountsTable | EmployeeBankAccountsController, EmployeeBankAccountsTable | is_cash | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `bank_id_1` | `int UNSIGNED NULL DEFAULT NULL` | Ngân hàng tài khoản 1 (banks.id) | EmployeeBankAccountsController, EmployeeBankAccountsTable | EmployeeBankAccountsController, EmployeeBankAccountsTable | bank_id_1 | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `bank_branch_1` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Chi nhánh ngân hàng 1 | EmployeeBankAccountsController, EmployeeBankAccountsTable | EmployeeBankAccountsController, EmployeeBankAccountsTable | bank_branch_1 | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `account_name` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Chủ tài khoản 1 | EmployeeBankAccountsController, EmployeeBankAccountsTable | EmployeeBankAccountsController, EmployeeBankAccountsTable | account_name | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `account_no` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Số tài khoản 1, lưu VARCHAR tránh mất số 0 đầu | EmployeeBankAccountsController, EmployeeBankAccountsTable | EmployeeBankAccountsController, EmployeeBankAccountsTable | account_no | Ẩn khi serialize | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `iban` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | IBAN tài khoản 1 | EmployeeBankAccountsController, EmployeeBankAccountsTable | EmployeeBankAccountsController, EmployeeBankAccountsTable | iban | Ẩn khi serialize | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `swift_code` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | SWIFT tài khoản 1 | EmployeeBankAccountsController, EmployeeBankAccountsTable | EmployeeBankAccountsController, EmployeeBankAccountsTable | swift_code | Ẩn khi serialize | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `sort_code` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Sort code tài khoản 1 | EmployeeBankAccountsController, EmployeeBankAccountsTable | EmployeeBankAccountsController, EmployeeBankAccountsTable | sort_code | Ẩn khi serialize | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `date_expiry_1` | `datetime NULL DEFAULT NULL` | Ngày hết hạn 1 | EmployeeBankAccountsController, EmployeeBankAccountsTable | EmployeeBankAccountsController, EmployeeBankAccountsTable | date_expiry_1 | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `bank_id_2` | `int UNSIGNED NULL DEFAULT NULL` | Ngân hàng tài khoản 2 (banks.id) | EmployeeBankAccountsController, EmployeeBankAccountsTable | EmployeeBankAccountsController, EmployeeBankAccountsTable | bank_id_2 | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `bank_branch_2` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Chi nhánh ngân hàng 2 | EmployeeBankAccountsController, EmployeeBankAccountsTable | EmployeeBankAccountsController, EmployeeBankAccountsTable | bank_branch_2 | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `account_name_2` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Chủ tài khoản 2 | EmployeeBankAccountsController, EmployeeBankAccountsTable | EmployeeBankAccountsController, EmployeeBankAccountsTable | account_name_2 | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `account_no_2` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Số tài khoản 2 | EmployeeBankAccountsController, EmployeeBankAccountsTable | EmployeeBankAccountsController, EmployeeBankAccountsTable | account_no_2 | Ẩn khi serialize | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `iban_2` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | IBAN tài khoản 2 | EmployeeBankAccountsController, EmployeeBankAccountsTable | EmployeeBankAccountsController, EmployeeBankAccountsTable | iban_2 | Ẩn khi serialize | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `swift_code_2` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | SWIFT tài khoản 2 | EmployeeBankAccountsController, EmployeeBankAccountsTable | EmployeeBankAccountsController, EmployeeBankAccountsTable | swift_code_2 | Ẩn khi serialize | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `sort_code_2` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Sort code tài khoản 2 | EmployeeBankAccountsController, EmployeeBankAccountsTable | EmployeeBankAccountsController, EmployeeBankAccountsTable | sort_code_2 | Ẩn khi serialize | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `date_expiry_2` | `datetime NULL DEFAULT NULL` | Ngày hết hạn 2 | EmployeeBankAccountsController, EmployeeBankAccountsTable | EmployeeBankAccountsController, EmployeeBankAccountsTable | date_expiry_2 | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Ghi chú | EmployeeBankAccountsController, EmployeeBankAccountsTable | EmployeeBankAccountsController, EmployeeBankAccountsTable | description | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema | EmployeeBankAccountsController | EmployeeBankAccountsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema | EmployeeBankAccountsController | EmployeeBankAccountsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo | EmployeeBankAccountsController | EmployeeBankAccountsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật | EmployeeBankAccountsController | EmployeeBankAccountsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm | EmployeeBankAccountsController | EmployeeBankAccountsController, EmployeesController, EmployeeBankAccountsTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### employee_certificates

[DDL](../../data/reference/hrm.sql#L1320) · V1 EmployeeCertificatesTable.php · V2 EmployeeCertificatesTable / EmployeeCertificate.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | EmployeeCertificatesController, EmployeeCertificatesTable | EmployeeCertificatesController, EmployeesController, EmployeeCertificatesTable | id | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | EmployeeCertificatesController, EmployeeCertificatesTable | EmployeeCertificatesController, EmployeesController, EmployeeCertificatesTable | code | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `employee_id` | `int UNSIGNED NULL DEFAULT NULL` | Hồ sơ nhân sự | EmployeeCertificatesController, EmployeeCertificatesTable | EmployeeCertificatesController, EmployeesController, EmployeeCertificatesTable | employee_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `date_issue` | `datetime NULL DEFAULT NULL` | Ngày cấp chứng chỉ | EmployeeCertificatesController, EmployeeCertificatesTable | EmployeeCertificatesController, EmployeeCertificatesTable | date_issue | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `date_expired` | `datetime NULL DEFAULT NULL` | Ngày hết hạn chứng chỉ · nguồn DateExpried | EmployeeCertificatesController, EmployeeCertificatesTable | EmployeeCertificatesController, EmployeeCertificatesTable | date_expired | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `speciality` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Chuyên môn / chuyên khoa | EmployeeCertificatesController, EmployeeCertificatesTable | EmployeeCertificatesController, EmployeeCertificatesTable | speciality | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `place_issue` | `varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Nơi cấp | EmployeeCertificatesController, EmployeeCertificatesTable | EmployeeCertificatesController, EmployeeCertificatesTable | place_issue | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `is_practicing` | `tinyint(1) NULL DEFAULT NULL` | Là chứng chỉ hành nghề: 1 có, 0 không | EmployeeCertificatesController, EmployeeCertificatesTable | EmployeeCertificatesController, EmployeeCertificatesTable | is_practicing | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Ghi chú | EmployeeCertificatesController, EmployeeCertificatesTable | EmployeeCertificatesController, EmployeeCertificatesTable | description | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema | EmployeeCertificatesController | EmployeeCertificatesController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema | EmployeeCertificatesController | EmployeeCertificatesController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo | EmployeeCertificatesController | EmployeeCertificatesController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật | EmployeeCertificatesController | EmployeeCertificatesController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm | EmployeeCertificatesController | EmployeeCertificatesController, EmployeesController, EmployeeCertificatesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### employee_document_requests

[DDL](../../data/reference/hrm.sql#L1350) · V1 EmployeeDocumentRequestsTable.php · V2 EmployeeDocumentRequestsTable / EmployeeDocumentRequest.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | EmployeeDocumentRequestsController, EmployeeDocumentRequestsTable | EmployeeDocumentRequestsController, EmployeesController, EmployeeDocumentRequestsTable | id | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | EmployeeDocumentRequestsController, EmployeeDocumentRequestsTable | EmployeeDocumentRequestsController, EmployeesController, EmployeeDocumentRequestsTable | code | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `employee_id` | `int UNSIGNED NULL DEFAULT NULL` | Hồ sơ nhân sự | EmployeeDocumentRequestsController, EmployeeDocumentRequestsTable | EmployeeDocumentRequestsController, EmployeesController, EmployeeDocumentRequestsTable | employee_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `document_request_id` | `int UNSIGNED NULL DEFAULT NULL` | Loại giấy tờ được yêu cầu (document_requests.id) | EmployeeDocumentRequestsController, EmployeeDocumentRequestsTable | EmployeeDocumentRequestsController, EmployeeDocumentRequestsTable | document_request_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `is_submit` | `tinyint(1) NULL DEFAULT 0` | Đã nộp giấy tờ: 1 đã nộp, 0 chưa nộp | EmployeeDocumentRequestsController, EmployeeDocumentRequestsTable | EmployeeDocumentRequestsController, EmployeeDocumentRequestsTable | is_submit | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả, ghi chú | EmployeeDocumentRequestsController, EmployeeDocumentRequestsTable | EmployeeDocumentRequestsController, EmployeeDocumentRequestsTable | description | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema | EmployeeDocumentRequestsController | EmployeeDocumentRequestsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema | EmployeeDocumentRequestsController | EmployeeDocumentRequestsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo | EmployeeDocumentRequestsController | EmployeeDocumentRequestsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật | EmployeeDocumentRequestsController | EmployeeDocumentRequestsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm | EmployeeDocumentRequestsController | EmployeeDocumentRequestsController, EmployeesController, EmployeeDocumentRequestsTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### employee_duties

[DDL](../../data/reference/hrm.sql#L1379) · V1 EmployeeDutiesTable.php · V2 EmployeeDutiesTable / EmployeeDuty.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | EmployeeDutiesController, EmployeeDutiesTable | DutyRestsController, EmployeeDutiesController, EmployeesController, DutyAdjustmentService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng |  | DutyRestsController, EmployeeDutiesController, EmployeesController, DutyPoliciesTable | code | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `employee_id` | `int UNSIGNED NOT NULL` | Hồ sơ nhân sự | EmployeeDutiesController | DutyRestsController, EmployeeDutiesController, EmployeesController, DutyAdjustmentService | employee_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `duty_date` | `date NOT NULL` | Ngày bắt đầu trực, làm mốc ca qua đêm | EmployeeDutiesController | DutyRestsController, EmployeeDutiesController, DutyAdjustmentService, DutyCreditEngine | duty_date | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `duty_type_id` | `int UNSIGNED NOT NULL` | Tham chiếu logic duty_types | EmployeeDutiesController | EmployeeDutiesController, DutyAdjustmentService, DutyCreditEngine, DutyWorkflowService | duty_type_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `duty_policy_id` | `int UNSIGNED NOT NULL` | Chính sách tại thời điểm trực |  | EmployeeDutiesController, DutyAdjustmentService, DutyCreditEngine, DutyWorkflowService | duty_policy_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `night_shift_id` | `int UNSIGNED NULL DEFAULT NULL` | Ca trực đêm cụ thể nếu cần dùng Shifts · không bắt buộc |  | EmployeeDutiesController, EmployeeDutiesTable | night_shift_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `status` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Draft'` | Draft / Pending / Approved / Rejected / Cancelled | EmployeeDutiesController | DutyRestsController, EmployeeDutiesController, EmployeesController, DutyAdjustmentService | status | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `approved_by` | `int UNSIGNED NULL DEFAULT NULL` | Actor duyệt |  | DutyRestsController, EmployeeDutiesController, DutyWorkflowService | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `approved_at` | `datetime NULL DEFAULT NULL` | Thời điểm duyệt |  | DutyRestsController, EmployeeDutiesController, DutyWorkflowService, DutyRestsTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `description` | `varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | description |  | DutyRestsController, EmployeeDutiesController, DutyCreditRulesTable, DutyPoliciesTable | description | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema |  | DutyAdjustmentService, DutyWorkflowService, WorkdayAnalysisService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema |  | DutyAdjustmentService, DutyWorkflowService, WorkdayAnalysisService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |  | DutyAdjustmentService, DutyCreditRulesTable, DutyPoliciesTable, DutyRestsTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |  | DutyAdjustmentService, DutyCreditRulesTable, DutyPoliciesTable, DutyRestsTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NOT NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm |  | DutyRestsController, EmployeeDutiesController, EmployeesController, DutyAdjustmentService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### employee_groups

[DDL](../../data/reference/hrm.sql#L1410) · V1 EmployeeGroupsTable.php · V2 EmployeeGroupsTable / EmployeeGroup.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | EmployeeGroupsTable, JobTitlesTable | EmployeeGroupsController, EmployeeGroupsTable, EmployeesTable, JobTitlesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | EmployeeGroupsTable, JobTitlesTable | EmployeeGroupsController, EmployeeGroupsTable, EmployeesTable, JobTitlesTable | code | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `employee_group_name` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên nhóm nhân viên | EmployeeGroupsTable | EmployeeGroupsController, EmployeeGroupsTable, EmployeesTable, JobTitlesTable | employee_group_name | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả hoặc ghi chú | EmployeeGroupsTable, JobTitlesTable | EmployeeGroupsController, EmployeeGroupsTable, EmployeesTable, JobTitlesTable | description | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema |  |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema |  |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |  |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |  |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm |  | EmployeeGroupsController, EmployeeGroupsTable, EmployeesTable, JobTitlesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### employee_levels

[DDL](../../data/reference/hrm.sql#L1445) · V1 EmployeeLevelsTable.php · V2 EmployeeLevelsTable / EmployeeLevel.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | EmployeeLevelsTable, JobTitlesTable | EmployeeLevelsController, EmployeeLevelsTable, EmployeesTable, JobTitlesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | EmployeeLevelsTable, JobTitlesTable | EmployeeLevelsController, EmployeeLevelsTable, EmployeesTable, JobTitlesTable | code | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `employee_level_name` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên cấp bậc nhân viên | EmployeeLevelsTable | EmployeeLevelsController, EmployeeLevelsTable, EmployeesTable, JobTitlesTable | employee_level_name | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `salary_range_from` | `decimal(18, 2) NULL DEFAULT NULL` | Mức lương từ |  | EmployeeLevelsController, EmployeeLevelsTable | salary_range_from | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `salary_range_to` | `decimal(18, 2) NULL DEFAULT NULL` | Mức lương đến |  | EmployeeLevelsController, EmployeeLevelsTable | salary_range_to | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `bonus_rate` | `decimal(18, 6) NULL DEFAULT NULL` | Tỷ lệ thưởng, chuyển từ float(53) sang decimal |  | EmployeeLevelsController, EmployeeLevelsTable, JobTitlesTable | bonus_rate | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả hoặc ghi chú | EmployeeLevelsTable, JobTitlesTable | EmployeeLevelsController, EmployeeLevelsTable, EmployeesTable, JobTitlesTable | description | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema |  |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema |  |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |  |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |  |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm |  | EmployeeLevelsController, EmployeeLevelsTable, EmployeesTable, JobTitlesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### employee_qualifications

[DDL](../../data/reference/hrm.sql#L1485) · V1 EmployeeQualificationsTable.php · V2 EmployeeQualificationsTable / EmployeeQualification.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | EmployeeQualificationsController, EmployeeQualificationsTable | EmployeeQualificationsController, EmployeesController, EmployeeQualificationsTable | id | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | EmployeeQualificationsController, EmployeeQualificationsTable | EmployeeQualificationsController, EmployeesController, EmployeeQualificationsTable | code | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `employee_id` | `int UNSIGNED NULL DEFAULT NULL` | Hồ sơ nhân sự | EmployeeQualificationsController, EmployeeQualificationsTable | EmployeeQualificationsController, EmployeesController, EmployeeQualificationsTable | employee_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `graduation_id` | `int UNSIGNED NULL DEFAULT NULL` | Trình độ tốt nghiệp (graduations.id) | EmployeeQualificationsController, EmployeeQualificationsTable | EmployeeQualificationsController, EmployeeQualificationsTable | graduation_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `subject` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Chuyên ngành, môn học | EmployeeQualificationsController, EmployeeQualificationsTable | EmployeeQualificationsController, EmployeeQualificationsTable | subject | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `academy` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Trường, cơ sở đào tạo | EmployeeQualificationsController, EmployeeQualificationsTable | EmployeeQualificationsController, EmployeeQualificationsTable | academy | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `grade` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Xếp loại tốt nghiệp | EmployeeQualificationsController, EmployeeQualificationsTable | EmployeeQualificationsController, EmployeeQualificationsTable | grade | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `year` | `int NULL DEFAULT NULL` | Năm tốt nghiệp | EmployeeQualificationsController, EmployeeQualificationsTable | EmployeeQualificationsController, EmployeeQualificationsTable | year | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Ghi chú | EmployeeQualificationsController, EmployeeQualificationsTable | EmployeeQualificationsController, EmployeeQualificationsTable | description | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema | EmployeeQualificationsController | EmployeeQualificationsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema | EmployeeQualificationsController | EmployeeQualificationsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo | EmployeeQualificationsController | EmployeeQualificationsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật | EmployeeQualificationsController | EmployeeQualificationsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm | EmployeeQualificationsController | EmployeeQualificationsController, EmployeesController, EmployeeQualificationsTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### employee_types

[DDL](../../data/reference/hrm.sql#L1515) · V1 EmployeeTypesTable.php · V2 EmployeeTypesTable / EmployeeType.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | EmployeeTypesTable, JobTitlesTable | EmployeeTypesController, EmployeeTypesTable, EmployeesTable, JobTitlesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | EmployeeTypesTable, JobTitlesTable | EmployeeTypesController, EmployeeTypesTable, EmployeesTable, JobTitlesTable | code | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `employee_type_name` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên loại nhân viên | EmployeeTypesTable | EmployeeTypesController, EmployeeTypesTable, EmployeesTable, JobTitlesTable | employee_type_name | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `bonus_rate` | `decimal(18, 6) NULL DEFAULT NULL` | Tỷ lệ thưởng, chuyển từ float(53) sang decimal |  | EmployeeTypesController, EmployeeTypesTable, JobTitlesTable | bonus_rate | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả hoặc ghi chú | EmployeeTypesTable, JobTitlesTable | EmployeeTypesController, EmployeeTypesTable, EmployeesTable, JobTitlesTable | description | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema |  |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema |  |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |  |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |  |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm |  | EmployeeTypesController, EmployeeTypesTable, EmployeesTable, JobTitlesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### employees

[DDL](../../data/reference/hrm.sql#L1545) · V1 EmployeesTable.php · V2 EmployeesTable / Employee.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int NOT NULL AUTO_INCREMENT` | Định danh chính | AppendixContractsController, AttendancesController, ContractsController | AppendixContractsController, AttendancesController, ContractsController, DisciplinesController | id | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | AttendancesController, ContractsController, DisciplinesController | AppendixContractsController, AttendancesController, ContractsController, DisciplinesController | code | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `employee_name` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Họ và tên nhân viên | AttendancesController, DisciplinesController, EmployeeBankAccountsController | AttendancesController, ContractsController, DisciplinesController, DutyDailyAdjustmentsController | employee_name | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `nick_name` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên gọi khác | EmployeesTable | EmployeesTable | nick_name | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `card_code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã thẻ chấm công hoặc thẻ nhân viên | AttendanceLogsTable, EmployeesTable | EmployeesTable | card_code | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `date_card_code` | `datetime NULL DEFAULT NULL` | Ngày cấp hoặc kích hoạt thẻ | EmployeesTable | EmployeesTable | date_card_code | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `dob` | `datetime NULL DEFAULT NULL` | Ngày sinh | EmployeesController, EmployeesTable | EmployeesTable | dob | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `yob` | `int NULL DEFAULT NULL` | Năm sinh | CandidatesTable, EmployeesTable | EmployeesTable | yob | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `place_of_birth_id` | `int NULL DEFAULT NULL` | ID tỉnh thành nơi sinh | CandidatesTable, EmployeesTable | EmployeesTable | place_of_birth_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `place_of_birth` | `varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Nơi sinh dạng văn bản | CandidatesTable, EmployeesTable | EmployeesTable | place_of_birth | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `gender` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Giới tính | EmployeesController, CandidatesTable, EmployeesTable | EmployeesTable | gender | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `marital_status` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tình trạng hôn nhân | CandidatesTable, EmployeesTable | EmployeesTable | marital_status | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `employee_type_id` | `int NULL DEFAULT NULL` | ID loại nhân viên | EmployeesController, EmployeesTable, WorkHistoriesTable | EmployeesController, EmployeeTypesTable, EmployeesTable, JobTitlesTable | employee_type_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `employee_group_id` | `int NULL DEFAULT NULL` | ID nhóm nhân viên | EmployeesTable, WorkHistoriesTable | EmployeeGroupsTable, EmployeesTable, JobTitlesTable | employee_group_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `employee_level_id` | `int NULL DEFAULT NULL` | ID cấp bậc nhân viên | EmployeesTable, WorkHistoriesTable | EmployeeLevelsTable, EmployeesTable, JobTitlesTable | employee_level_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `org_structure_id` | `int NULL DEFAULT NULL` | ID đơn vị trong cơ cấu tổ chức | EmployeesController, EmployeesTable, OrgStructuresTable | AttendancesController, EmployeesController, WorkdaysController, AttendanceCalculationService | org_structure_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `location_id` | `int NULL DEFAULT NULL` | ID địa điểm làm việc | EmployeesController, EmployeesTable, LocationsTable | EmployeesController, OrgStructuresController, EmployeesTable, OrgStructuresTable | location_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `position_id` | `int NULL DEFAULT NULL` | ID vị trí công việc | EmployeesController, EmployeesTable, WorkHistoriesTable | EmployeesController, EmployeesTable, JobTitlesTable, PositionsTable | position_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `job_title_id` | `int NULL DEFAULT NULL` | ID chức danh công việc | EmployeesController, EmployeesTable, WorkHistoriesTable | EmployeesController, EmployeesTable, JobTitlesTable, LaborFormsTable | job_title_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `direct_supervisor_id` | `int NULL DEFAULT NULL` | ID người quản lý trực tiếp | EmployeesTable, WorkHistoriesTable | EmployeesTable | direct_supervisor_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `senior_manager_id` | `int NULL DEFAULT NULL` | ID quản lý cấp cao | EmployeesTable, OrgStructuresTable, WorkHistoriesTable | OrgStructuresController, EmployeesTable, OrgStructuresTable | senior_manager_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `labor_form_id` | `int NULL DEFAULT NULL` | ID hình thức lao động | EmployeesTable, WorkHistoriesTable | EmployeesTable, JobTitlesTable, LaborFormsTable | labor_form_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `labor_type_id` | `int NULL DEFAULT NULL` | ID loại lao động | EmployeesTable, WorkHistoriesTable | EmployeesTable, JobTitlesTable, LaborTypesTable | labor_type_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `cost_center_id` | `int NULL DEFAULT NULL` | ID trung tâm chi phí | CostCentersTable, EmployeesTable, WorkHistoriesTable | EmployeesTable, JobTitlesTable | cost_center_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `payroll_group_id` | `int NULL DEFAULT NULL` | ID nhóm tính lương | EmployeesTable, PayrollGroupsTable, WorkHistoriesTable | EmployeesTable, JobTitlesTable, PositionsTable | payroll_group_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `att_grade_type_id` | `int NULL DEFAULT NULL` | ID loại cấp bậc chấm công | AttGradesTable, EmployeesTable, WorkHistoriesTable | WorkdayAnalysisService, AttGradesTable, EmployeeDutiesTable, EmployeesTable | att_grade_type_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `payroll_table_id` | `int NULL DEFAULT NULL` | ID bảng lương | EmployeesTable, PayrollTablesTable, WorkHistoriesTable | EmployeesTable, JobTitlesTable | payroll_table_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `job_rotation_type` | `int NULL DEFAULT NULL` | ID loại điều chuyển công việc | EmployeesTable, WorkHistoriesTable | EmployeesTable | job_rotation_type | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `date_effective` | `datetime NULL DEFAULT NULL` | Ngày bắt đầu có hiệu lực | DisciplinesController, EmployeesController, RewardsController | EmployeesController, RewardsController, AttendanceCalculationService, WorkdayAnalysisService | date_effective | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `business_phone` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Số điện thoại công việc | EmployeesTable | EmployeesTable | business_phone | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `mobile_phone` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Số điện thoại di động | EmployeesController, EmployeesTable | EmployeesController, EmployeesTable | mobile_phone | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `home_phone` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Số điện thoại nhà | EmployeesTable | EmployeesTable | home_phone | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `business_email` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Email công việc | EmployeesController, EmployeesTable | EmployeesTable | business_email | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `private_email` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Email cá nhân | EmployeesTable | EmployeesTable | private_email | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `emergency_contact_tem_adress` | `varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Địa chỉ tạm trú của người liên hệ khẩn cấp | EmployeesTable | EmployeesTable | emergency_contact_tem_adress | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `emergency_contact_adress` | `varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Địa chỉ người liên hệ khẩn cấp | EmployeesTable | EmployeesTable | emergency_contact_adress | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `emergency_contact_name` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Họ tên người liên hệ khẩn cấp | EmployeesTable | EmployeesTable | emergency_contact_name | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `emergency_relation_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mối quan hệ với người liên hệ khẩn cấp | EmployeesTable | EmployeesTable | emergency_relation_type | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `emergency_contact_phone` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Điện thoại liên hệ khẩn cấp | EmployeesTable | EmployeesTable | emergency_contact_phone | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `date_employment` | `datetime NULL DEFAULT NULL` | Ngày vào làm việc | EmployeesController, EmployeesTable | EmployeesController, WorkdayAnalysisService, EmployeesTable | date_employment | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `date_end_probation` | `datetime NULL DEFAULT NULL` | Ngày kết thúc thử việc | EmployeesTable | EmployeesTable | date_end_probation | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `date_quit` | `datetime NULL DEFAULT NULL` | Ngày nghỉ việc | EmployeesTable, WorkHistoriesTable | AttendancesController, AttendanceCalculationService, WorkdayAnalysisService, EmployeesTable | date_quit | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `date_quit_request` | `datetime NULL DEFAULT NULL` | Ngày đề nghị nghỉ việc | EmployeesTable | EmployeesTable | date_quit_request | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `termination_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Loại chấm dứt lao động | EmployeesTable | EmployeesTable | termination_type | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `reason_resign_id` | `int NULL DEFAULT NULL` | ID lý do nghỉ việc | EmployeesTable, WorkHistoriesTable | EmployeesTable, ReasonResignsTable | reason_resign_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `other_reason_resign` | `varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Lý do nghỉ việc khác | EmployeesTable, WorkHistoriesTable | EmployeesTable | other_reason_resign | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `is_black_list` | `tinyint(1) NULL DEFAULT NULL` | Có thuộc danh sách hạn chế hay không | EmployeesTable | EmployeesTable | is_black_list | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `back_list_reason` | `varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Lý do đưa vào danh sách hạn chế | EmployeesTable | EmployeesTable | back_list_reason | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `id_number` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Số CCCD hoặc giấy tờ định danh | CandidatesTable, EmployeesTable | EmployeesTable | id_number | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `date_id_number` | `datetime NULL DEFAULT NULL` | Ngày cấp giấy tờ định danh | CandidatesTable, EmployeesTable | EmployeesTable | date_id_number | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `place_id_number_id` | `int NULL DEFAULT NULL` | ID tỉnh thành nơi cấp giấy tờ | CandidatesTable, EmployeesTable | EmployeesTable | place_id_number_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `place_id_number` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Nơi cấp giấy tờ định danh | CandidatesTable, EmployeesTable | EmployeesTable | place_id_number | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `passport_no` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Số hộ chiếu | EmployeesTable | EmployeesTable | passport_no | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `date_passport` | `datetime NULL DEFAULT NULL` | Ngày cấp hộ chiếu | EmployeesTable | EmployeesTable | date_passport | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `place_passport` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Nơi cấp hộ chiếu | EmployeesTable | EmployeesTable | place_passport | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `date_expiry_passport` | `datetime NULL DEFAULT NULL` | Ngày hết hạn hộ chiếu | EmployeesTable | EmployeesTable | date_expiry_passport | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `annual_leave_days` | `double NULL DEFAULT NULL` | Số ngày phép năm | EmployeesTable | EmployeesTable, JobTitlesTable, PositionsTable | annual_leave_days | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `nationality_id` | `int NULL DEFAULT NULL` | ID quốc tịch | CandidatesTable, EmployeesTable, NationalitiesTable | EmployeesTable | nationality_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `origin_id` | `int NULL DEFAULT NULL` | ID tỉnh thành nguyên quán | CandidatesTable, EmployeesTable | EmployeesTable | origin_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `origin_country` | `varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Quốc gia nguyên quán | CandidatesTable, EmployeesTable | EmployeesTable | origin_country | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `pit_code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã số thuế thu nhập cá nhân | EmployeesTable | EmployeesTable | pit_code | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `date_pit_code` | `datetime NULL DEFAULT NULL` | Ngày cấp mã số thuế | EmployeesTable | EmployeesTable | date_pit_code | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `place_pit_code` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Nơi cấp mã số thuế | EmployeesTable | EmployeesTable | place_pit_code | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `ethnic_id` | `int NULL DEFAULT NULL` | ID dân tộc | CandidatesTable, EmployeesTable | EmployeesTable | ethnic_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `religion_id` | `int NULL DEFAULT NULL` | ID tôn giáo | CandidatesTable, EmployeesTable | EmployeesTable, ReligionsTable | religion_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `graduation_id` | `int NULL DEFAULT NULL` | ID trình độ tốt nghiệp | EmployeeQualificationsController, CandidatesTable, EmployeeQualificationsTable | EmployeeQualificationsController, EducationsTable, EmployeeQualificationsTable, EmployeesTable | graduation_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `education_id` | `int NULL DEFAULT NULL` | ID trình độ học vấn | CandidatesTable, EmployeesTable | EducationsTable, EmployeesTable | education_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `temporary_country_id` | `int NULL DEFAULT NULL` | ID quốc gia tạm trú | EmployeesTable |  | temporary_country_id | ORM schema | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `temporary_province_id` | `int NULL DEFAULT NULL` | ID tỉnh thành tạm trú | EmployeesTable |  | temporary_province_id | ORM schema | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `temporary_district_id` | `int NULL DEFAULT NULL` | ID quận huyện tạm trú | EmployeesTable |  | temporary_district_id | ORM schema | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `temporary_ward_id` | `int NULL DEFAULT NULL` | ID phường xã tạm trú | EmployeesTable |  | temporary_ward_id | ORM schema | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `temporary_address` | `varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Địa chỉ tạm trú chi tiết | EmployeesTable | EmployeesTable | temporary_address | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `permanent_country_id` | `int NULL DEFAULT NULL` | ID quốc gia thường trú | EmployeesTable |  | permanent_country_id | ORM schema | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `permanent_province_id` | `int NULL DEFAULT NULL` | ID tỉnh thành thường trú | EmployeesTable |  | permanent_province_id | ORM schema | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `permanent_district_id` | `int NULL DEFAULT NULL` | ID quận huyện thường trú | EmployeesTable |  | permanent_district_id | ORM schema | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `permanent_ward_id` | `int NULL DEFAULT NULL` | ID phường xã thường trú | EmployeesTable |  | permanent_ward_id | ORM schema | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `permanent_address` | `varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Địa chỉ thường trú chi tiết | EmployeesTable | EmployeesTable | permanent_address | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `household_name` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Họ tên chủ hộ | EmployeesTable | EmployeesTable | household_name | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `household_phone` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Số điện thoại hộ gia đình | EmployeesTable | EmployeesTable | household_phone | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `household_book_no` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Số sổ hộ khẩu | EmployeesTable | EmployeesTable | household_book_no | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `household_papers_type` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Loại giấy tờ hộ gia đình | EmployeesTable | EmployeesTable | household_papers_type | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `household_id_number` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Số giấy tờ định danh chủ hộ | EmployeesTable | EmployeesTable | household_id_number | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `house_hold_date_of_birth` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Ngày sinh chủ hộ lưu dạng chuỗi theo nguồn | EmployeesTable | EmployeesTable | house_hold_date_of_birth | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `house_holder_relation_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Quan hệ với chủ hộ | EmployeesTable | EmployeesTable | house_holder_relation_type | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `house_hold_code` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã hộ gia đình | EmployeesTable | EmployeesTable | house_hold_code | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `social_ins_no` | `varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Số bảo hiểm xã hội | EmployeesTable | EmployeesTable | social_ins_no | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `social_ins_register_date` | `datetime NULL DEFAULT NULL` | Ngày đăng ký bảo hiểm xã hội | EmployeesTable | EmployeesTable | social_ins_register_date | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `social_ins_issued_date` | `datetime NULL DEFAULT NULL` | Ngày cấp bảo hiểm xã hội | EmployeesTable | EmployeesTable | social_ins_issued_date | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `social_ins_issued_place` | `varchar(300) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Nơi cấp bảo hiểm xã hội | EmployeesTable | EmployeesTable | social_ins_issued_place | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `socical_ins_no_join` | `tinyint(1) NULL DEFAULT NULL` | Đánh dấu không tham gia bảo hiểm xã hội | EmployeesTable | EmployeesTable | socical_ins_no_join | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `status_book_social` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Trạng thái sổ bảo hiểm xã hội | EmployeesTable | EmployeesTable | status_book_social | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `unemployment_ins_register_date` | `datetime NULL DEFAULT NULL` | Ngày đăng ký bảo hiểm thất nghiệp | EmployeesTable | EmployeesTable | unemployment_ins_register_date | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `union_joined_date` | `datetime NULL DEFAULT NULL` | Ngày gia nhập công đoàn | EmployeesTable | EmployeesTable | union_joined_date | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `health_type` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Phân loại sức khỏe | EmployeesTable | EmployeesTable | health_type | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `blood_group` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Nhóm máu | EmployeesTable | EmployeesTable | blood_group | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `description_health` | `varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Ghi chú tình trạng sức khỏe | EmployeesTable | EmployeesTable | description_health | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `height` | `double NULL DEFAULT NULL` | Chiều cao nhân viên | EmployeesTable | EmployeesTable | height | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `weight` | `double NULL DEFAULT NULL` | Cân nặng nhân viên | EmployeesTable | EmployeesTable | weight | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `shoe_size` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Cỡ giày | EmployeesTable | EmployeesTable | shoe_size | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `pant_size` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Cỡ quần | EmployeesTable | EmployeesTable | pant_size | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `coat_size` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Cỡ áo | EmployeesTable | EmployeesTable | coat_size | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `password` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Bí mật đăng nhập hoặc field legacy | EmployeesController, EmployeesTable |  | — | Ẩn khi serialize | Chưa xác minh | LEGACY_COMPATIBILITY |
| `picture` | `varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Đường dẫn ảnh nhân viên | CandidatesTable, EmployeesTable | EmployeesTable | picture | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `status` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Trạng thái nhân viên theo hệ thống cũ | ContractsController, EmployeesController, LeaveDaysController | ContractsController, EmployeesController, AttendanceCalculationService, DutyFields | status | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `original_employee_id` | `int NULL DEFAULT NULL` | ID hồ sơ nhân viên gốc | EmployeesTable | EmployeesTable | original_employee_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `file_attached` | `varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tệp đính kèm | DisciplinesController, RewardsController, CandidatesTable | DisciplinesController, RewardsController, AppendixContractsTable, ContractsTable | file_attached | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `is_handover` | `tinyint(1) NULL DEFAULT NULL` | Đã bàn giao hay chưa | EmployeesTable | EmployeesTable | is_handover | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `date_handover` | `datetime NULL DEFAULT NULL` | Ngày bàn giao | EmployeesTable | EmployeesTable | date_handover | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `file_attached1` | `varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tệp đính kèm bổ sung | CandidatesTable, EmployeesTable | EmployeesTable | file_attached1 | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Ghi chú nhân viên | AttendancesController, DisciplinesController, EmployeeBankAccountsController | AppendixContractsController, DisciplinesController, EmployeeBankAccountsController, EmployeeCertificatesController | description | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `user_create` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người tạo | EmployeesTable | EmployeeInputService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `user_update` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã người cập nhật | EmployeesTable | EmployeeInputService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `date_create` | `datetime NULL DEFAULT NULL` | Thời điểm tạo | EmployeesController, EmployeesTable | EmployeesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `date_update` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật | EmployeesController, EmployeesTable | EmployeesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NULL DEFAULT NULL` | Trạng thái lưu trữ/xóa mềm | AppendixContractsController, AttendancesController, ContractsController | AppendixContractsController, AttendancesController, ContractsController, DisciplinesController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `candidate_id` | `int NULL DEFAULT NULL` | ID ứng viên liên quan | CandidatesTable, EmployeesTable | EmployeesTable | candidate_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |

### ethnics

[DDL](../../data/reference/hrm.sql#L1674) · V1 EthnicsTable.php · V2 EthnicsTable / Ethnic.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int NOT NULL AUTO_INCREMENT` | Định danh chính | DisciplineTypesController, EthnicsController, FaultTypesController | EthnicsController, EmployeesTable, EthnicsTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL` | Mã nghiệp vụ theo bảng | DisciplineTypesController, EthnicsController, FaultTypesController | EthnicsController, EmployeesTable, EthnicsTable | code | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `name` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL` | name | DisciplineTypesController, EthnicsController, FaultTypesController | EthnicsController, EmployeesTable, EthnicsTable | name | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | description | DisciplineTypesController, EthnicsController, FaultTypesController | EthnicsController, EmployeesTable, EthnicsTable | description | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `order_no` | `int NULL DEFAULT NULL` | order_no | EthnicsController, EthnicsTable | EthnicsController, EthnicsTable | order_no | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `created_by` | `int NULL DEFAULT NULL` | Actor tạo theo schema | DisciplineTypesController, EthnicsController, FaultTypesController |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `int NULL DEFAULT NULL` | Actor cập nhật theo schema | DisciplineTypesController, EthnicsController, FaultTypesController |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo | EthnicsController | EthnicsController, EthnicsTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật | EthnicsController | EthnicsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NOT NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm | DisciplineTypesController, EthnicsController, FaultTypesController | EthnicsController, EmployeesTable, EthnicsTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### fault_types

[DDL](../../data/reference/hrm.sql#L1718) · V1 FaultTypesTable.php · V2 FaultTypesTable / FaultType.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int NOT NULL AUTO_INCREMENT` | Định danh chính | DisciplinesController, FaultTypesController, DisciplinesTable | DisciplinesController, FaultTypesController, DisciplinesTable, FaultTypesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | DisciplinesController, FaultTypesController, DisciplinesTable | DisciplinesController, FaultTypesController, DisciplinesTable, FaultTypesTable | code | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `fault_type_name` | `varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên loại vi phạm | DisciplinesController, FaultTypesController, FaultTypesTable | DisciplinesController, FaultTypesController, DisciplinesTable, FaultTypesTable | fault_type_name | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Ghi chú, mô tả | DisciplinesController, FaultTypesController, DisciplinesTable | DisciplinesController, FaultTypesController, DisciplinesTable, FaultTypesTable | description | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema | DisciplinesController, FaultTypesController, DisciplinesTable | DisciplinesController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema | DisciplinesController, FaultTypesController, DisciplinesTable | DisciplinesController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |  | DisciplinesController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |  | DisciplinesController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NOT NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm | DisciplinesController, FaultTypesController | DisciplinesController, FaultTypesController, DisciplinesTable, FaultTypesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### graduations

[DDL](../../data/reference/hrm.sql#L1761) · V1 GraduationsTable.php · V2 GraduationsTable / Graduation.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | EmployeeQualificationsController, CandidatesTable, EducationsTable | EmployeeQualificationsController, GraduationsController, EducationsTable, EmployeeQualificationsTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | EmployeeQualificationsController, CandidatesTable, EducationsTable | EmployeeQualificationsController, GraduationsController, EducationsTable, EmployeeQualificationsTable | code | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `order_number` | `int NULL DEFAULT NULL` | Thứ tự hiển thị, từ OrderNo |  | GraduationsController, GraduationsTable | order_number | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `graduation_name` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên trình độ tốt nghiệp | EmployeeQualificationsController, GraduationsTable | EmployeeQualificationsController, GraduationsController, EducationsTable, EmployeeQualificationsTable | graduation_name | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả hoặc ghi chú | EmployeeQualificationsController, CandidatesTable, EducationsTable | EmployeeQualificationsController, GraduationsController, EducationsTable, EmployeeQualificationsTable | description | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema | EmployeeQualificationsController, CandidatesTable | EmployeeQualificationsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema | EmployeeQualificationsController, CandidatesTable | EmployeeQualificationsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo | EmployeeQualificationsController | EmployeeQualificationsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật | EmployeeQualificationsController | EmployeeQualificationsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm | EmployeeQualificationsController, CandidatesTable | EmployeeQualificationsController, GraduationsController, EducationsTable, EmployeeQualificationsTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### holidays

[DDL](../../data/reference/hrm.sql#L1795) · V1 HolidaysTable.php · V2 reader hoặc guard.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | HolidaysTable | ContractsController, AttendanceCalculationService, AttendanceLegacyEngine, DutyCreditEngine | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | HolidaysTable | ContractsController, AttendanceCalculationService, EmployeesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `holiday_name` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên ngày lễ, ngày nghỉ | HolidaysTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `holiday_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã loại ngày lễ hoặc ngày nghỉ | HolidaysTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `country_id` | `int UNSIGNED NULL DEFAULT NULL` | ID quốc gia áp dụng ngày lễ, liên kết logic với countries.id | HolidaysTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `holiday_date` | `datetime NULL DEFAULT NULL` | Ngày giờ diễn ra ngày lễ hoặc ngày nghỉ | HolidaysTable | AttendanceCalculationService, AttendanceLegacyEngine, DutyCreditEngine, WorkdayAnalysisService | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả, ghi chú ngày lễ hoặc ngày nghỉ | HolidaysTable | AttendanceCalculationService, EmployeesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema | HolidaysTable | ContractsController, AttendanceCalculationService, WorkdayAnalysisService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema | HolidaysTable | ContractsController, AttendanceCalculationService, WorkdayAnalysisService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |  | ContractsController, AttendanceCalculationService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |  | ContractsController, AttendanceCalculationService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm | HolidaysTable | ContractsController, AttendanceCalculationService, DutyCreditEngine, WorkdayAnalysisService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### job_titles

[DDL](../../data/reference/hrm.sql#L1822) · V1 JobTitlesTable.php · V2 JobTitlesTable / JobTitle.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | EmployeesController, CostCentersTable, EmployeesTable | EmployeesController, JobTitlesController, EmployeeGroupsTable, EmployeeLevelsTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | EmployeesController, CostCentersTable, EmployeesTable | EmployeesController, JobTitlesController, EmployeeGroupsTable, EmployeeLevelsTable | code | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `position_id` | `int UNSIGNED NULL DEFAULT NULL` | Vị trí công việc | EmployeesController, EmployeesTable, JobTitlesTable | EmployeesController, JobTitlesController, EmployeesTable, JobTitlesTable | position_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `job_title_name` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên chức danh | EmployeesController, JobTitlesTable | EmployeesController, JobTitlesController, EmployeesTable, JobTitlesTable | job_title_name | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `job_title_name_en` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên chức danh tiếng Anh | JobTitlesTable | JobTitlesController, JobTitlesTable | job_title_name_en | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `job_title_name_ins` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên chức danh dùng bảo hiểm | JobTitlesTable | JobTitlesController, JobTitlesTable | job_title_name_ins | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `annual_leave_days` | `decimal(12, 2) NULL DEFAULT NULL` | Số ngày phép năm | EmployeesTable | JobTitlesController, EmployeesTable, JobTitlesTable, PositionsTable | annual_leave_days | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `bonus_rate` | `decimal(12, 4) NULL DEFAULT NULL` | Tỷ lệ thưởng |  | JobTitlesController, EmployeeLevelsTable, EmployeeTypesTable, JobTitlesTable | bonus_rate | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `employee_type_id` | `int UNSIGNED NULL DEFAULT NULL` | Loại nhân viên | EmployeesController, EmployeesTable, JobTitlesTable | EmployeesController, JobTitlesController, EmployeeTypesTable, EmployeesTable | employee_type_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `employee_group_id` | `int UNSIGNED NULL DEFAULT NULL` | Nhóm nhân viên | EmployeesTable, JobTitlesTable | JobTitlesController, EmployeeGroupsTable, EmployeesTable, JobTitlesTable | employee_group_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `employee_level_id` | `int UNSIGNED NULL DEFAULT NULL` | Cấp bậc nhân viên | EmployeesTable, JobTitlesTable | JobTitlesController, EmployeeLevelsTable, EmployeesTable, JobTitlesTable | employee_level_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `labor_form_id` | `int UNSIGNED NULL DEFAULT NULL` | Hình thức lao động | EmployeesTable, JobTitlesTable | JobTitlesController, EmployeesTable, JobTitlesTable, LaborFormsTable | labor_form_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `labor_type_id` | `int UNSIGNED NULL DEFAULT NULL` | Loại lao động | EmployeesTable, JobTitlesTable | JobTitlesController, EmployeesTable, JobTitlesTable, LaborTypesTable | labor_type_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `payroll_table_id` | `int UNSIGNED NULL DEFAULT NULL` | Bảng lương | EmployeesTable, JobTitlesTable, PayrollTablesTable | JobTitlesController, EmployeesTable, JobTitlesTable | payroll_table_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `payroll_group_id` | `int UNSIGNED NULL DEFAULT NULL` | Nhóm tính lương | EmployeesTable, JobTitlesTable, PayrollGroupsTable | JobTitlesController, EmployeesTable, JobTitlesTable, PositionsTable | payroll_group_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `cost_center_id` | `int UNSIGNED NULL DEFAULT NULL` | Trung tâm chi phí | CostCentersTable, EmployeesTable, JobTitlesTable | JobTitlesController, EmployeesTable, JobTitlesTable | cost_center_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `att_grade_type_id` | `int UNSIGNED NULL DEFAULT NULL` | Loại phương thức tính công | EmployeesTable, JobTitlesTable | JobTitlesController, EmployeesTable, JobTitlesTable, PositionsTable | att_grade_type_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `max_ins_accident` | `decimal(12, 2) NULL DEFAULT NULL` | Mức tối đa bảo hiểm tai nạn |  | JobTitlesController, JobTitlesTable | max_ins_accident | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `color_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Kiểu màu | JobTitlesTable | JobTitlesController, JobTitlesTable | color_type | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `style` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Kiểu hiển thị | JobTitlesTable | JobTitlesController, JobTitlesTable | style | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `is_assign_uniform` | `tinyint(1) NULL DEFAULT NULL` | Có cấp đồng phục |  | JobTitlesController, JobTitlesTable | is_assign_uniform | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `probation_days` | `int NULL DEFAULT NULL` | Số ngày thử việc |  | JobTitlesController, JobTitlesTable | probation_days | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `headcount` | `int NULL DEFAULT NULL` | Biên chế |  | JobTitlesController, JobTitlesTable | headcount | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Ghi chú, mô tả | CostCentersTable, EmployeesTable, JobTitlesTable | JobTitlesController, EmployeeGroupsTable, EmployeeLevelsTable, EmployeeTypesTable | description | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema | CostCentersTable, PayrollGroupsTable, PayrollTablesTable |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema | CostCentersTable, PayrollGroupsTable, PayrollTablesTable |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |  |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |  |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm | EmployeesController, CostCentersTable, EmployeesTable | EmployeesController, JobTitlesController, EmployeeGroupsTable, EmployeeLevelsTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### labor_forms

[DDL](../../data/reference/hrm.sql#L1913) · V1 LaborFormsTable.php · V2 LaborFormsTable / LaborForm.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | EmployeesTable, JobTitlesTable, LaborFormsTable | LaborFormsController, EmployeesTable, JobTitlesTable, LaborFormsTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | EmployeesTable, JobTitlesTable, LaborFormsTable | LaborFormsController, EmployeesTable, JobTitlesTable, LaborFormsTable | code | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `labor_form_name` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên hình thức lao động | LaborFormsTable | LaborFormsController, EmployeesTable, JobTitlesTable, LaborFormsTable | labor_form_name | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `job_title_id` | `int UNSIGNED NULL DEFAULT NULL` | Chức danh công việc | EmployeesTable, LaborFormsTable | LaborFormsController, EmployeesTable, JobTitlesTable, LaborFormsTable | job_title_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `bonus_rate` | `decimal(12, 4) NULL DEFAULT NULL` | Tỷ lệ thưởng |  | LaborFormsController, JobTitlesTable, LaborFormsTable | bonus_rate | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Ghi chú, mô tả | EmployeesTable, JobTitlesTable, LaborFormsTable | LaborFormsController, EmployeesTable, JobTitlesTable, LaborFormsTable | description | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema |  |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema |  |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |  |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |  |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm | EmployeesTable | LaborFormsController, EmployeesTable, JobTitlesTable, LaborFormsTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### labor_types

[DDL](../../data/reference/hrm.sql#L1955) · V1 LaborTypesTable.php · V2 LaborTypesTable / LaborType.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | EmployeesTable, JobTitlesTable, LaborTypesTable | LaborTypesController, EmployeesTable, JobTitlesTable, LaborTypesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | EmployeesTable, JobTitlesTable, LaborTypesTable | LaborTypesController, EmployeesTable, JobTitlesTable, LaborTypesTable | code | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `labor_type_name` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên loại lao động | LaborTypesTable | LaborTypesController, EmployeesTable, JobTitlesTable, LaborTypesTable | labor_type_name | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Ghi chú, mô tả | EmployeesTable, JobTitlesTable, LaborTypesTable | LaborTypesController, EmployeesTable, JobTitlesTable, LaborTypesTable | description | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema |  |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema |  |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |  |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |  |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm | EmployeesTable | LaborTypesController, EmployeesTable, JobTitlesTable, LaborTypesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### leave_days

[DDL](../../data/reference/hrm.sql#L1988) · V1 LeaveDaysTable.php · V2 LeaveDaysTable / LeaveDay.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int NOT NULL AUTO_INCREMENT` | Định danh chính | LeaveDaysController, LeaveDaysTable, LeaveTypesTable | EmployeesController, LeaveDaysController, AttendanceCalculationService, DutyAdjustmentService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | LeaveDaysController, LeaveDaysTable, LeaveTypesTable | EmployeesController, LeaveDaysController, AttendanceCalculationService, LeaveDaysTable | code | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `employee_id` | `int NULL DEFAULT NULL` | Hồ sơ nhân sự | LeaveDaysController, LeaveDaysTable | EmployeesController, LeaveDaysController, AttendanceCalculationService, DutyAdjustmentService | employee_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `date_start` | `datetime NULL DEFAULT NULL` | Ngày giờ bắt đầu nghỉ phép | LeaveDaysController, LeaveDaysTable | LeaveDaysController, AttendanceCalculationService, WorkdayAnalysisService, LeaveDaysTable | date_start | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `date_end` | `datetime NULL DEFAULT NULL` | Ngày giờ kết thúc nghỉ phép | LeaveDaysController, LeaveDaysTable | LeaveDaysController, AttendanceCalculationService, WorkdayAnalysisService, LeaveDaysTable | date_end | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `leave_type_id` | `int NULL DEFAULT NULL` | ID loại nghỉ phép | LeaveDaysController, LeaveDaysTable, LeaveTypesTable | LeaveDaysController, WorkdayAnalysisService, LeaveDaysTable, LeaveTypesTable | leave_type_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `duration_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Loại thời gian nghỉ (nguyên ngày, nửa ngày...) | LeaveDaysController, LeaveDaysTable | LeaveDaysController, WorkdayAnalysisService, LeaveDaysTable | duration_type | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `status` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Trạng thái đơn nghỉ phép | LeaveDaysController, LeaveDaysTable | EmployeesController, LeaveDaysController, AttendanceCalculationService, DutyAdjustmentService | status | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `current_approve_by` | `int NULL DEFAULT NULL` | ID người phê duyệt hiện tại | LeaveDaysController, LeaveDaysTable | LeaveDaysTable | current_approve_by | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `next_approve_by` | `int NULL DEFAULT NULL` | ID người phê duyệt tiếp theo | LeaveDaysController, LeaveDaysTable | LeaveDaysTable | next_approve_by | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `is_feedback` | `tinyint(1) NULL DEFAULT NULL` | Đã có phản hồi | LeaveDaysController, LeaveDaysTable | LeaveDaysController, LeaveDaysTable | is_feedback | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `is_send_mail` | `tinyint(1) NULL DEFAULT NULL` | Đã gửi email thông báo | LeaveDaysController, LeaveDaysTable | LeaveDaysController, LeaveDaysTable | is_send_mail | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `feedback_comment` | `varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Nội dung phản hồi | LeaveDaysController, LeaveDaysTable | LeaveDaysTable | feedback_comment | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `reject_comment` | `varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Lý do từ chối đơn | LeaveDaysController, LeaveDaysTable | LeaveDaysTable | reject_comment | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `date_inform` | `datetime NULL DEFAULT NULL` | Ngày giờ thông báo | LeaveDaysController, LeaveDaysTable | LeaveDaysController, LeaveDaysTable | date_inform | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `is_document_ins` | `tinyint(1) NULL DEFAULT NULL` | Có chứng từ bảo hiểm | LeaveDaysController, LeaveDaysTable | LeaveDaysController, LeaveDaysTable | is_document_ins | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `is_pregnant` | `tinyint(1) NULL DEFAULT NULL` | Liên quan đến thai sản | LeaveDaysController, LeaveDaysTable | LeaveDaysController, LeaveDaysTable | is_pregnant | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Ghi chú đơn nghỉ phép | LeaveDaysController, LeaveDaysTable, LeaveTypesTable | LeaveDaysController, AttendanceCalculationService, LeaveDaysTable, LeaveTypesTable | description | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `created_by` | `int NULL DEFAULT NULL` | Actor tạo theo schema | LeaveDaysController, LeaveDaysTable, LeaveTypesTable | AttendanceCalculationService, DutyAdjustmentService, WorkdayAnalysisService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `int NULL DEFAULT NULL` | Actor cập nhật theo schema | LeaveDaysController, LeaveDaysTable, LeaveTypesTable | LeaveDaysController, AttendanceCalculationService, DutyAdjustmentService, WorkdayAnalysisService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo | LeaveDaysController | LeaveDaysController, AttendanceCalculationService, DutyAdjustmentService, LeaveDaysTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật | LeaveDaysController | AttendanceCalculationService, DutyAdjustmentService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NOT NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm | LeaveDaysController, LeaveDaysTable, LeaveTypesTable | EmployeesController, LeaveDaysController, AttendanceCalculationService, DutyAdjustmentService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### leave_types

[DDL](../../data/reference/hrm.sql#L2034) · V1 LeaveTypesTable.php · V2 LeaveTypesTable / LeaveType.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | LeaveDaysController, AttGradeTypesTable, LeaveDaysTable | AttGradeTypesController, AttendancesController, LeaveDaysController, LeaveTypesController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL` | Mã nghiệp vụ theo bảng | LeaveDaysController, AttGradeTypesTable, LeaveDaysTable | AttGradeTypesController, AttendancesController, LeaveDaysController, LeaveTypesController | code | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `name` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL` | name | LeaveDaysController, LeaveTypesTable | AttGradeTypesController, AttendancesController, LeaveTypesController, OptionService | name | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `leave_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | leave_type | LeaveDaysController, LeaveTypesTable | LeaveTypesController, LeaveTypesTable | leave_type | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `max_per_time` | `decimal(10, 2) NULL DEFAULT NULL` | max_per_time | LeaveTypesTable | LeaveTypesTable | max_per_time | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `max_per_year` | `decimal(10, 2) NULL DEFAULT NULL` | max_per_year | LeaveTypesTable | LeaveTypesTable | max_per_year | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `ins_doc_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | ins_doc_type | LeaveTypesTable | LeaveTypesTable | ins_doc_type | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `company_rate` | `decimal(5, 2) NULL DEFAULT NULL` | company_rate | LeaveTypesTable | LeaveTypesController, AttendanceLegacyEngine, LeaveTypesTable | company_rate | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `insurance_rate` | `decimal(5, 2) NULL DEFAULT NULL` | insurance_rate | LeaveTypesTable | LeaveTypesController, LeaveTypesTable | insurance_rate | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `remove_holiday` | `tinyint(1) NOT NULL DEFAULT 0` | remove_holiday | LeaveTypesTable | LeaveTypesController, AttendanceLegacyEngine, WorkdayAnalysisService, LeaveTypesTable | remove_holiday | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `is_not_show_portal` | `tinyint(1) NOT NULL DEFAULT 0` | is_not_show_portal | LeaveTypesTable | LeaveTypesTable | is_not_show_portal | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | description | LeaveDaysController, LeaveDaysTable, LeaveTypesTable | AttGradeTypesController, LeaveDaysController, LeaveTypesController, AttendanceCalculationService | description | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `created_by` | `int UNSIGNED NULL DEFAULT NULL` | Actor tạo theo schema | LeaveDaysController, LeaveDaysTable, LeaveTypesTable | AttendancesController, AttendanceCalculationService, WorkdayAnalysisService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `int UNSIGNED NULL DEFAULT NULL` | Actor cập nhật theo schema | LeaveDaysController, LeaveDaysTable, LeaveTypesTable | AttendancesController, LeaveDaysController, AttendanceCalculationService, WorkdayAnalysisService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo | LeaveDaysController | LeaveDaysController, AttendanceCalculationService, LeaveDaysTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật | LeaveDaysController | AttendanceCalculationService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NOT NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm | LeaveDaysController, LeaveDaysTable, LeaveTypesTable | AttGradeTypesController, AttendancesController, LeaveDaysController, LeaveTypesController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### locations

[DDL](../../data/reference/hrm.sql#L2068) · V1 LocationsTable.php · V2 reader hoặc guard.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | EmployeesController, LocationsTable, OrgStructuresTable | ContractsController, EmployeesController, OrgStructuresController, OptionService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | EmployeesController, LocationsTable, OrgStructuresTable | ContractsController, EmployeesController, OrgStructuresController, OptionService | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `location_name` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên địa điểm làm việc | EmployeesController, LocationsTable | EmployeesController, OptionService, EmployeesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `region_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã loại khu vực của địa điểm | LocationsTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `country_id` | `int UNSIGNED NULL DEFAULT NULL` | ID quốc gia (quan hệ logic) | LocationsTable | OptionService | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `province_id` | `int UNSIGNED NULL DEFAULT NULL` | ID tỉnh/thành phố (quan hệ logic) | LocationsTable, OrgStructuresTable | OrgStructuresController, OptionService, OrgStructuresTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `district_id` | `int UNSIGNED NULL DEFAULT NULL` | ID quận/huyện (quan hệ logic) | LocationsTable, OrgStructuresTable | OrgStructuresController, OptionService, OrgStructuresTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `ward_id` | `int UNSIGNED NULL DEFAULT NULL` | ID phường/xã (quan hệ logic) | LocationsTable, OrgStructuresTable | OrgStructuresController, OrgStructuresTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `address` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Địa chỉ chi tiết | LocationsTable | OrgStructuresController, OrgStructuresTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Ghi chú, mô tả | LocationsTable | OrgStructuresController, EmployeesTable, OrgStructuresTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema | LocationsTable | ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema | LocationsTable | ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |  | ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |  | ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm | EmployeesController, LocationsTable | ContractsController, EmployeesController, OrgStructuresController, OptionService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### maternities

[DDL](../../data/reference/hrm.sql#L2101) · V1 MaternitiesTable.php · V2 reader hoặc guard.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | MaternitiesTable | ContractsController, AttendanceCalculationService, AttendanceLegacyEngine, DutyCreditEngine | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | MaternitiesTable | ContractsController, AttendanceCalculationService, EmployeesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `employee_id` | `int UNSIGNED NULL DEFAULT NULL` | Hồ sơ nhân sự | MaternitiesTable | ContractsController, AttendanceCalculationService, AttendanceLegacyEngine, DutyCreditEngine | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `date_start` | `datetime NULL DEFAULT NULL` | Ngày bắt đầu kỳ thai sản | MaternitiesTable | ContractsController, AttendanceCalculationService, AttendanceLegacyEngine, DutyCreditEngine | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `date_end` | `datetime NULL DEFAULT NULL` | Ngày kết thúc dự kiến kỳ thai sản | MaternitiesTable | ContractsController, AttendanceCalculationService, AttendanceLegacyEngine, DutyCreditEngine | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `date_end_real` | `datetime NULL DEFAULT NULL` | Ngày kết thúc thai sản thực tế | MaternitiesTable | AttendanceLegacyEngine, WorkdayAnalysisService | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `is_pregnant` | `tinyint(1) NULL DEFAULT NULL` | Cờ mang thai theo hệ thống gốc | MaternitiesTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả hoặc ghi chú | MaternitiesTable | AttendanceCalculationService, EmployeesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema | MaternitiesTable | ContractsController, AttendanceCalculationService, WorkdayAnalysisService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema | MaternitiesTable | ContractsController, AttendanceCalculationService, WorkdayAnalysisService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |  | ContractsController, AttendanceCalculationService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |  | ContractsController, AttendanceCalculationService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm | MaternitiesTable | ContractsController, AttendanceCalculationService, DutyCreditEngine, WorkdayAnalysisService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### nationalities

[DDL](../../data/reference/hrm.sql#L2128) · V1 NationalitiesTable.php · V2 reader hoặc guard.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | CandidatesTable, NationalitiesTable | ContractsController, OptionService, EmployeesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | CandidatesTable, NationalitiesTable | ContractsController, OptionService, EmployeesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `nationality_name` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên quốc tịch hiển thị tiếng Việt | NationalitiesTable | OptionService, EmployeesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `order_number` | `int NULL DEFAULT NULL` | Thứ tự hiển thị (Việt Nam ưu tiên đầu) | NationalitiesTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Ghi chú, mô tả | CandidatesTable, NationalitiesTable | EmployeesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema | CandidatesTable, NationalitiesTable | ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema | CandidatesTable, NationalitiesTable | ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |  | ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |  | ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NOT NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm | CandidatesTable, NationalitiesTable | ContractsController, OptionService, EmployeesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### org_rosters

[DDL](../../data/reference/hrm.sql#L2210) · V1 OrgRostersTable.php · V2 OrgRostersTable / OrgRoster.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | OrgRostersTable, OrgStructuresTable | OrgRostersController, AttendanceCalculationService, WorkdayAnalysisService, OrgRostersTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | OrgStructuresTable | OrgRostersController, AttendanceCalculationService, OrgRostersTable, OrgStructuresTable | code | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `org_structure_id` | `int UNSIGNED NULL DEFAULT NULL` | ID đơn vị trong cơ cấu tổ chức | OrgRostersTable, OrgStructuresTable | OrgRostersController, AttendanceCalculationService, WorkdayAnalysisService, OrgRostersTable | org_structure_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `date_effective` | `datetime NULL DEFAULT NULL` | Ngày giờ bắt đầu hiệu lực lịch đơn vị | OrgRostersTable | OrgRostersController, AttendanceCalculationService, WorkdayAnalysisService, OrgRostersTable | date_effective | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `mon_shift_id1` | `int UNSIGNED NULL DEFAULT NULL` | ID ca số 1 thứ Hai |  | WorkdayAnalysisService, OrgRostersTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `tue_shift_id1` | `int UNSIGNED NULL DEFAULT NULL` | ID ca số 1 thứ Ba |  | WorkdayAnalysisService, OrgRostersTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `wed_shift_id1` | `int UNSIGNED NULL DEFAULT NULL` | ID ca số 1 thứ Tư |  | WorkdayAnalysisService, OrgRostersTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `thu_shift_id1` | `int UNSIGNED NULL DEFAULT NULL` | ID ca số 1 thứ Năm |  | WorkdayAnalysisService, OrgRostersTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `fri_shift_id1` | `int UNSIGNED NULL DEFAULT NULL` | ID ca số 1 thứ Sáu |  | WorkdayAnalysisService, OrgRostersTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `sat_shift_id1` | `int UNSIGNED NULL DEFAULT NULL` | ID ca số 1 thứ Bảy |  | WorkdayAnalysisService, OrgRostersTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `sun_shift_id1` | `int UNSIGNED NULL DEFAULT NULL` | ID ca số 1 Chủ nhật |  | WorkdayAnalysisService, OrgRostersTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `mon_shift_id2` | `int UNSIGNED NULL DEFAULT NULL` | ID ca số 2 thứ Hai |  | WorkdayAnalysisService, OrgRostersTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `tue_shift_id2` | `int UNSIGNED NULL DEFAULT NULL` | ID ca số 2 thứ Ba |  | WorkdayAnalysisService, OrgRostersTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `wed_shift_id2` | `int UNSIGNED NULL DEFAULT NULL` | ID ca số 2 thứ Tư |  | WorkdayAnalysisService, OrgRostersTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `thu_shift_id2` | `int UNSIGNED NULL DEFAULT NULL` | ID ca số 2 thứ Năm |  | WorkdayAnalysisService, OrgRostersTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `fri_shift_id2` | `int UNSIGNED NULL DEFAULT NULL` | ID ca số 2 thứ Sáu |  | WorkdayAnalysisService, OrgRostersTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `sat_shift_id2` | `int UNSIGNED NULL DEFAULT NULL` | ID ca số 2 thứ Bảy |  | WorkdayAnalysisService, OrgRostersTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `sun_shift_id2` | `int UNSIGNED NULL DEFAULT NULL` | ID ca số 2 Chủ nhật |  | WorkdayAnalysisService, OrgRostersTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `status` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã trạng thái lịch tổ chức, cần xác nhận giá trị |  | OrgRostersController, AttendanceCalculationService, WorkdayAnalysisService, OrgRostersTable | status | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả hoặc ghi chú lịch đơn vị |  | AttendanceCalculationService, OrgRostersTable, OrgStructuresTable, ShiftsTable | description | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema |  | AttendanceCalculationService, WorkdayAnalysisService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema |  | AttendanceCalculationService, WorkdayAnalysisService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |  | AttendanceCalculationService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |  | AttendanceCalculationService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NULL DEFAULT NULL` | Trạng thái lưu trữ/xóa mềm |  | OrgRostersController, AttendanceCalculationService, WorkdayAnalysisService, OrgStructuresTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### org_structures

[DDL](../../data/reference/hrm.sql#L2250) · V1 OrgStructuresTable.php · V2 OrgStructuresTable / OrgStructure.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | EmployeesController, EmployeesTable, LocationsTable | AttendancesController, DutyPoliciesController, EmployeesController, OrgRostersController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `parent_id` | `int UNSIGNED NULL DEFAULT NULL` | Đơn vị tổ chức cha | EmployeesController, OrgStructuresTable | EmployeesController, OrgStructuresController, OrgStructureHierarchyService, OrgStructuresTable | parent_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | EmployeesController, EmployeesTable, LocationsTable | AttendancesController, DutyPoliciesController, EmployeesController, OrgRostersController | code | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `order_number` | `int NULL DEFAULT NULL` | Thứ tự hiển thị |  | OrgStructuresController, OrgStructureHierarchyService, OrgStructuresTable, RegionsTable | order_number | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `org_structure_level` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Cấp tổ chức |  | OrgStructuresController, OrgStructuresTable | org_structure_level | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `org_structure_name` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên đơn vị tổ chức | EmployeesController, OrgStructuresTable | EmployeesController, OrgStructuresController, OrgStructureHierarchyService, AttendancesTable | org_structure_name | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `org_structure_name_en` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên đơn vị tổ chức tiếng Anh |  | OrgStructuresController, OrgStructuresTable | org_structure_name_en | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `manager_id` | `int UNSIGNED NULL DEFAULT NULL` | ID nhân viên quản lý đơn vị | OrgStructuresTable | OrgStructuresController, OrgStructuresTable | manager_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `senior_manager_id` | `int UNSIGNED NULL DEFAULT NULL` | ID nhân viên quản lý cấp cao | EmployeesTable, OrgStructuresTable | OrgStructuresController, EmployeesTable, OrgStructuresTable | senior_manager_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `region_id` | `int UNSIGNED NULL DEFAULT NULL` | Vùng hoạt động | OrgStructuresTable | OrgStructuresController, OrgStructuresTable, RegionsTable | region_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `province_id` | `int UNSIGNED NULL DEFAULT NULL` | Tỉnh thành | LocationsTable, OrgStructuresTable | OrgStructuresController, OrgStructuresTable | province_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `district_id` | `int UNSIGNED NULL DEFAULT NULL` | Quận huyện | LocationsTable, OrgStructuresTable | OrgStructuresController, OrgStructuresTable | district_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `ward_id` | `int UNSIGNED NULL DEFAULT NULL` | Phường xã | LocationsTable, OrgStructuresTable | OrgStructuresController, OrgStructuresTable | ward_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `address` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Địa chỉ | LocationsTable | OrgStructuresController, OrgStructuresTable | address | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Ghi chú, mô tả | EmployeesTable, LocationsTable | DutyPoliciesController, OrgStructuresController, AttendancesTable, DutyPoliciesTable | description | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `headcount_plan` | `decimal(12, 2) NULL DEFAULT NULL` | Biên chế dự kiến |  | OrgStructuresController, OrgStructuresTable | headcount_plan | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `company_id` | `int UNSIGNED NULL DEFAULT NULL` | Công ty | OrgStructuresTable | OrgStructuresController, OrgStructuresTable | company_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `date_start` | `datetime NULL DEFAULT NULL` | Ngày bắt đầu |  | OrgStructuresController, OrgStructureHierarchyService, OrgStructuresTable | date_start | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `date_end` | `datetime NULL DEFAULT NULL` | Ngày kết thúc |  | OrgStructuresController, OrgStructureHierarchyService, OrgStructuresTable | date_end | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `location_id` | `int UNSIGNED NULL DEFAULT NULL` | Địa điểm làm việc | EmployeesController, EmployeesTable, LocationsTable | EmployeesController, OrgStructuresController, EmployeesTable, OrgStructuresTable | location_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema | LocationsTable | AttendancesController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema | LocationsTable | AttendancesController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |  | DutyPoliciesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |  | DutyPoliciesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm | EmployeesController, EmployeesTable, LocationsTable | AttendancesController, DutyPoliciesController, EmployeesController, OrgRostersController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### overtime_types

[DDL](../../data/reference/hrm.sql#L2318) · V1 OvertimeTypesTable.php · V2 OvertimeTypesTable / Entity.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int NOT NULL AUTO_INCREMENT` | Định danh chính | OvertimesController, OvertimeTypesTable, OvertimesTable | AttendancesController, OvertimesController, OptionService, OvertimeTypesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | OvertimesController, OvertimeTypesTable, OvertimesTable | AttendancesController, OvertimesController, OptionService, OvertimesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `overtime_type_name` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên loại tăng ca | OvertimesController, OvertimeTypesTable | OptionService, OvertimeTypesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `overtime_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nhóm hoặc tính chất loại tăng ca | OvertimeTypesTable |  | — | ORM schema | Chưa xác minh | LEGACY_COMPATIBILITY |
| `overtime_rate` | `decimal(10, 4) NULL DEFAULT NULL` | Hệ số hoặc tỷ lệ tăng ca, cần xác định đơn vị | OvertimeTypesTable |  | — | ORM schema | Chưa xác minh | LEGACY_COMPATIBILITY |
| `payment_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã phương thức chi trả tăng ca | OvertimeTypesTable |  | — | ORM schema | Chưa xác minh | LEGACY_COMPATIBILITY |
| `cash_rate` | `decimal(10, 4) NULL DEFAULT NULL` | Hệ số hoặc tỷ lệ quy đổi thanh toán tiền | OvertimeTypesTable |  | — | ORM schema | Chưa xác minh | LEGACY_COMPATIBILITY |
| `compensatory_rate` | `decimal(10, 4) NULL DEFAULT NULL` | Hệ số hoặc tỷ lệ quy đổi nghỉ bù | OvertimeTypesTable |  | — | ORM schema | Chưa xác minh | LEGACY_COMPATIBILITY |
| `tax_rate` | `decimal(10, 4) NULL DEFAULT NULL` | Hệ số hoặc tỷ lệ thuế liên quan tăng ca | OvertimeTypesTable |  | — | ORM schema | Chưa xác minh | LEGACY_COMPATIBILITY |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả loại tăng ca | OvertimesController, OvertimeTypesTable, OvertimesTable | OvertimesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema | OvertimesController, OvertimeTypesTable, OvertimesTable | AttendancesController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema | OvertimesController, OvertimeTypesTable, OvertimesTable | AttendancesController, OvertimesController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo | OvertimesController | OvertimesController, OvertimesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật | OvertimesController |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NOT NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm | OvertimesController, OvertimeTypesTable, OvertimesTable | AttendancesController, OvertimesController, OptionService, OvertimesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### overtimes

[DDL](../../data/reference/hrm.sql#L2349) · V1 OvertimesTable.php · V2 OvertimesTable / Overtime.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int NOT NULL AUTO_INCREMENT` | Định danh chính | OvertimesController, OvertimesTable | EmployeesController, OvertimesController, AttendanceCalculationService, AttendanceLegacyEngine | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | OvertimesController, OvertimesTable | EmployeesController, OvertimesController, AttendanceCalculationService, OvertimesTable | code | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `employee_id` | `int NULL DEFAULT NULL` | Hồ sơ nhân sự | OvertimesController, OvertimesTable | EmployeesController, OvertimesController, AttendanceCalculationService, AttendanceLegacyEngine | employee_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `duration_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã hình thức hoặc cách xác định thời lượng tăng ca | OvertimesController, OvertimesTable | OvertimesController, AttendanceLegacyEngine, OvertimesTable | duration_type | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `shift_id` | `int NULL DEFAULT NULL` | ID ca làm việc, bảng shifts, không phải shift_overtimes | OvertimesController, OvertimesTable | OvertimesController, AttendanceCalculationService, AttendanceLegacyEngine, DutyCreditEngine | shift_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `work_date` | `datetime NULL DEFAULT NULL` | Ngày làm việc có đăng ký tăng ca | OvertimesController, OvertimesTable | OvertimesController, AttendanceCalculationService, AttendanceLegacyEngine, DutyCreditEngine | work_date | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `in_time` | `datetime NULL DEFAULT NULL` | Thời điểm bắt đầu tăng ca | OvertimesController, OvertimesTable | OvertimesController, AttendanceLegacyEngine, OvertimesTable | in_time | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `out_time` | `datetime NULL DEFAULT NULL` | Thời điểm kết thúc tăng ca | OvertimesController, OvertimesTable | OvertimesController, AttendanceLegacyEngine, OvertimesTable | out_time | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `register_hours1` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ đăng ký cho nhóm loại tăng ca số 1 | OvertimesController, OvertimesTable | OvertimesController | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `overtime_type_id1` | `int NULL DEFAULT NULL` | ID loại tăng ca ứng với register_hours1, bảng overtime_types | OvertimesController, OvertimesTable |  | — | ORM schema | Entity cho phép, qua allowlist | LEGACY_COMPATIBILITY |
| `register_hours2` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ đăng ký cho nhóm loại tăng ca số 2 | OvertimesController, OvertimesTable | OvertimesController | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `overtime_type_id2` | `int NULL DEFAULT NULL` | ID loại tăng ca ứng với register_hours2, bảng overtime_types | OvertimesController, OvertimesTable |  | — | ORM schema | Entity cho phép, qua allowlist | LEGACY_COMPATIBILITY |
| `register_hours3` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ đăng ký cho nhóm loại tăng ca số 3 | OvertimesController, OvertimesTable | OvertimesController | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `overtime_type_id3` | `int NULL DEFAULT NULL` | ID loại tăng ca ứng với register_hours3, bảng overtime_types | OvertimesController, OvertimesTable |  | — | ORM schema | Entity cho phép, qua allowlist | LEGACY_COMPATIBILITY |
| `register_hours4` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ đăng ký cho nhóm loại tăng ca số 4 | OvertimesController, OvertimesTable | OvertimesController | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `overtime_type_id4` | `int NULL DEFAULT NULL` | ID loại tăng ca ứng với register_hours4, bảng overtime_types | OvertimesController, OvertimesTable |  | — | ORM schema | Entity cho phép, qua allowlist | LEGACY_COMPATIBILITY |
| `approved_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ tăng ca được phê duyệt | OvertimesController, OvertimesTable | OvertimesController, AttendanceLegacyEngine, DutyCreditEngine, OvertimesTable | approved_hours | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `reason_ot` | `varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Lý do đề nghị tăng ca | OvertimesController, OvertimesTable | OvertimesController, OvertimesTable | reason_ot | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `status` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã trạng thái xử lý hoặc phê duyệt đơn | OvertimesController, OvertimesTable | EmployeesController, OvertimesController, AttendanceCalculationService, DutyCreditEngine | status | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `current_approve_by` | `int NULL DEFAULT NULL` | ID nhân viên duyệt tại bước hiện tại, bảng employees | OvertimesController, OvertimesTable | OvertimesTable | current_approve_by | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `next_approve_by` | `int NULL DEFAULT NULL` | ID nhân viên dự kiến duyệt bước tiếp theo, bảng employees | OvertimesController, OvertimesTable | OvertimesTable | next_approve_by | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `is_feedback` | `tinyint(1) NULL DEFAULT NULL` | Cờ có phản hồi trên đơn tăng ca | OvertimesController, OvertimesTable | OvertimesTable | is_feedback | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `is_send_mail` | `tinyint(1) NULL DEFAULT NULL` | Cờ xử lý gửi email hoặc thông báo | OvertimesController, OvertimesTable | OvertimesTable | is_send_mail | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `feedback_comment` | `varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Nội dung phản hồi đối với đơn | OvertimesController, OvertimesTable | OvertimesTable | feedback_comment | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `reject_comment` | `varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Lý do hoặc ghi chú khi từ chối đơn | OvertimesController, OvertimesTable | OvertimesTable | reject_comment | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Ghi chú bổ sung | OvertimesController, OvertimesTable | AttendanceCalculationService, OvertimesTable | description | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema | OvertimesController, OvertimesTable | AttendanceCalculationService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema | OvertimesController, OvertimesTable | OvertimesController, AttendanceCalculationService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo | OvertimesController | OvertimesController, AttendanceCalculationService, OvertimesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật | OvertimesController | AttendanceCalculationService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NOT NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm | OvertimesController, OvertimesTable | EmployeesController, OvertimesController, AttendanceCalculationService, DutyCreditEngine | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### payroll_groups

[DDL](../../data/reference/hrm.sql#L2404) · V1 PayrollGroupsTable.php · V2 reader hoặc guard.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | JobTitlesTable, PayrollGroupsTable, PositionsTable | ContractsController, EmployeesTable, JobTitlesTable, PositionsTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | JobTitlesTable, PayrollGroupsTable, PositionsTable | ContractsController, EmployeesTable, JobTitlesTable, PositionsTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `payroll_group_name` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên nhóm tính lương | PayrollGroupsTable | EmployeesTable, JobTitlesTable, PositionsTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả hoặc ghi chú | JobTitlesTable, PayrollGroupsTable, PositionsTable | EmployeesTable, JobTitlesTable, PositionsTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema | PayrollGroupsTable | ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema | PayrollGroupsTable | ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |  | ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |  | ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm | PayrollGroupsTable | ContractsController, EmployeesTable, JobTitlesTable, PositionsTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### payroll_tables

[DDL](../../data/reference/hrm.sql#L2427) · V1 PayrollTablesTable.php · V2 reader hoặc guard.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | JobTitlesTable, PayrollTablesTable | ContractsController, EmployeesTable, JobTitlesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | JobTitlesTable, PayrollTablesTable | ContractsController, EmployeesTable, JobTitlesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `payroll_table_name` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên bảng lương | PayrollTablesTable | EmployeesTable, JobTitlesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `export_id` | `int UNSIGNED NULL DEFAULT NULL` | ID cấu hình xuất dữ liệu (từ D02_Export · chưa khai báo khóa ngoại) | PayrollTablesTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Ghi chú, mô tả | JobTitlesTable, PayrollTablesTable | EmployeesTable, JobTitlesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema | PayrollTablesTable | ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema | PayrollTablesTable | ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |  | ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |  | ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm | PayrollTablesTable | ContractsController, EmployeesTable, JobTitlesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### permissions

[DDL](../../data/reference/hrm.sql#L2470) · V1 PermissionsTable.php · V2 PermissionsTable / Permission.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `bigint UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | PermissionsController, RolesController, PermissionsTable | PermissionsController, RolesController, PermissionService, PermissionsTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL` | Mã nghiệp vụ theo bảng | PermissionsController, RolesController, PermissionsTable | PermissionsController, RolesController, PermissionService, PermissionsTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `name` | `varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL` | name | PermissionsController, RolesController, PermissionsTable | PermissionsController, RolesController, PermissionsTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `module` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL` | module | PermissionsController, RolesController, PermissionsTable | PermissionsController, RolesController, PermissionsTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `description` | `varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | description | PermissionsController, RolesController, PermissionsTable | PermissionsController, RolesController, PermissionsTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo | PermissionsController, RolesController | PermissionsController, RolesController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật | RolesController | RolesController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### positions

[DDL](../../data/reference/hrm.sql#L2688) · V1 PositionsTable.php · V2 PositionsTable / Position.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | EmployeesController, EmployeesTable, JobTitlesTable | EmployeesController, PositionsController, EmployeesTable, JobTitlesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | EmployeesController, EmployeesTable, JobTitlesTable | EmployeesController, PositionsController, EmployeesTable, JobTitlesTable | code | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `position_name` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên vị trí | EmployeesController, PositionsTable | EmployeesController, PositionsController, EmployeesTable, JobTitlesTable | position_name | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `position_name_en` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên vị trí tiếng Anh | PositionsTable | PositionsController, PositionsTable | position_name_en | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `position_name_ins` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên vị trí dùng bảo hiểm | PositionsTable | PositionsController, PositionsTable | position_name_ins | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `annual_leave_days` | `decimal(12, 2) NULL DEFAULT NULL` | Số ngày phép năm | EmployeesTable | PositionsController, EmployeesTable, JobTitlesTable, PositionsTable | annual_leave_days | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `is_sign_nda` | `tinyint(1) NULL DEFAULT NULL` | Yêu cầu ký thỏa thuận bảo mật |  | PositionsController, PositionsTable | is_sign_nda | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `salary_rank_id` | `int UNSIGNED NULL DEFAULT NULL` | Ngạch lương | PositionsTable | PositionsController, PositionsTable | salary_rank_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `salary_rank_detail_id` | `int UNSIGNED NULL DEFAULT NULL` | Bậc lương | PositionsTable | PositionsController, PositionsTable | salary_rank_detail_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `att_grade_type_id` | `int UNSIGNED NULL DEFAULT NULL` | Loại phương thức tính công | EmployeesTable, JobTitlesTable, PositionsTable | PositionsController, EmployeesTable, JobTitlesTable, PositionsTable | att_grade_type_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `payroll_group_id` | `int UNSIGNED NULL DEFAULT NULL` | Nhóm tính lương | EmployeesTable, JobTitlesTable, PayrollGroupsTable | PositionsController, EmployeesTable, JobTitlesTable, PositionsTable | payroll_group_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Ghi chú, mô tả | EmployeesTable, JobTitlesTable, PayrollGroupsTable | PositionsController, EmployeesTable, JobTitlesTable, PositionsTable | description | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema | PayrollGroupsTable |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema | PayrollGroupsTable |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |  |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |  |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm | EmployeesController, EmployeesTable, PayrollGroupsTable | EmployeesController, PositionsController, EmployeesTable, JobTitlesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### pregnancies

[DDL](../../data/reference/hrm.sql#L2740) · V1 PregnanciesTable.php · V2 reader hoặc guard.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | PregnanciesTable | ContractsController, WorkdayAnalysisService, EmployeesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | PregnanciesTable | ContractsController, EmployeesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `employee_id` | `int UNSIGNED NULL DEFAULT NULL` | Hồ sơ nhân sự | PregnanciesTable | ContractsController, WorkdayAnalysisService, EmployeesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `date_start` | `datetime NULL DEFAULT NULL` | Ngày giờ bắt đầu thời gian áp dụng | PregnanciesTable | ContractsController, WorkdayAnalysisService | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `date_end` | `datetime NULL DEFAULT NULL` | Ngày giờ kết thúc thời gian áp dụng | PregnanciesTable | ContractsController, WorkdayAnalysisService | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `pregnancy_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã loại chế độ thai sản, cần xác nhận danh mục | PregnanciesTable | WorkdayAnalysisService | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `early_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã hình thức về sớm hoặc ưu tiên thời gian, cần xác nhận nghiệp vụ | PregnanciesTable | WorkdayAnalysisService | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `relative_id` | `int UNSIGNED NULL DEFAULT NULL` | ID thân nhân liên quan hồ sơ | PregnanciesTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `children_name` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Họ và tên con | PregnanciesTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `children_birthday` | `datetime NULL DEFAULT NULL` | Ngày giờ sinh của con | PregnanciesTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `is_pregnant` | `tinyint(1) NULL DEFAULT NULL` | Cờ xác định trạng thái mang thai theo hệ thống cũ | PregnanciesTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả hoặc ghi chú hồ sơ | PregnanciesTable | EmployeesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema | PregnanciesTable | ContractsController, WorkdayAnalysisService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema | PregnanciesTable | ContractsController, WorkdayAnalysisService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |  | ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |  | ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NULL DEFAULT NULL` | Trạng thái lưu trữ/xóa mềm | PregnanciesTable | ContractsController, WorkdayAnalysisService, EmployeesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### provinces

[DDL](../../data/reference/hrm.sql#L2807) · V1 ProvincesTable.php · V2 reader hoặc guard.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int NOT NULL AUTO_INCREMENT` | Định danh chính | EmployeesController, BusinessTripsTable, CandidatesTable | ContractsController, EmployeesController, OrgStructuresController, EmployeeAddressValidator | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `country_id` | `int NULL DEFAULT NULL` | Tham chiếu country | BusinessTripsTable, CandidatesTable, CountriesTable | EmployeeAddressValidator, OptionService | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `region_id` | `int NULL DEFAULT NULL` | Tham chiếu region | OrgStructuresTable, ProvincesTable | OrgStructuresController, OrgStructuresTable, RegionsTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | EmployeesController, BusinessTripsTable, CandidatesTable | ContractsController, EmployeesController, OrgStructuresController, OptionService | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `ins_code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | ins_code | CountriesTable, DistrictsTable, ProvincesTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `tax_code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | tax_code | CountriesTable, DistrictsTable, ProvincesTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `map_code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | map_code | ProvincesTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `name` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | name | CountriesTable, DistrictsTable, ProvincesTable | ContractsController, OptionService, EmployeesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | description | BusinessTripsTable, CandidatesTable, CountriesTable | OrgStructuresController, EmployeesTable, OrgStructuresTable, RegionsTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `order_no` | `int NULL DEFAULT NULL` | order_no | CountriesTable, DistrictsTable, ProvincesTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `created_by` | `int NULL DEFAULT NULL` | Actor tạo theo schema | BusinessTripsTable, CandidatesTable, CountriesTable | ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `int NULL DEFAULT NULL` | Actor cập nhật theo schema | BusinessTripsTable, CandidatesTable, CountriesTable | ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |  | ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |  | ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NOT NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm | EmployeesController, BusinessTripsTable, CandidatesTable | ContractsController, EmployeesController, OrgStructuresController, EmployeeAddressValidator | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### reason_resigns

[DDL](../../data/reference/hrm.sql#L2837) · V1 ReasonResignsTable.php · V2 ReasonResignsTable / ReasonResign.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | ReasonResignsTable | ReasonResignsController, EmployeesTable, ReasonResignsTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | ReasonResignsTable | ReasonResignsController, EmployeesTable, ReasonResignsTable | code | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `reason_resign_name` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên lý do nghỉ việc | ReasonResignsTable | ReasonResignsController, EmployeesTable, ReasonResignsTable | reason_resign_name | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả hoặc ghi chú | ReasonResignsTable | ReasonResignsController, EmployeesTable, ReasonResignsTable | description | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema |  |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema |  |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |  |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |  |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm |  | ReasonResignsController, EmployeesTable, ReasonResignsTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### regions

[DDL](../../data/reference/hrm.sql#L2860) · V1 RegionsTable.php · V2 RegionsTable / Region.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | OrgStructuresTable, RegionsTable | OrgStructuresController, RegionsController, OrgStructuresTable, RegionsTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | OrgStructuresTable, RegionsTable | OrgStructuresController, RegionsController, OrgStructuresTable, RegionsTable | code | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `order_number` | `int NULL DEFAULT NULL` | Thứ tự hiển thị (OrderNo hệ thống cũ) | RegionsTable | OrgStructuresController, RegionsController, OrgStructuresTable, RegionsTable | order_number | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `region_name` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên vùng | RegionsTable | OrgStructuresController, RegionsController, RegionsTable | region_name | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Ghi chú, mô tả | RegionsTable | OrgStructuresController, RegionsController, OrgStructuresTable, RegionsTable | description | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema |  |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema |  |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |  |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |  |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm |  | OrgStructuresController, RegionsController, OrgStructuresTable, RegionsTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### religions

[DDL](../../data/reference/hrm.sql#L2887) · V1 ReligionsTable.php · V2 ReligionsTable / Religion.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | CandidatesTable, ReligionsTable | ReligionsController, EmployeesTable, ReligionsTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | CandidatesTable, ReligionsTable | ReligionsController, EmployeesTable, ReligionsTable | code | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `order_number` | `int NULL DEFAULT NULL` | Thứ tự hiển thị, từ OrderNo |  | ReligionsController, ReligionsTable | order_number | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `religion_name` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên tôn giáo | ReligionsTable | ReligionsController, EmployeesTable, ReligionsTable | religion_name | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả hoặc ghi chú | CandidatesTable, ReligionsTable | ReligionsController, EmployeesTable, ReligionsTable | description | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema | CandidatesTable |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema | CandidatesTable |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |  |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |  |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm | CandidatesTable | ReligionsController, EmployeesTable, ReligionsTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### reward_types

[DDL](../../data/reference/hrm.sql#L2920) · V1 RewardTypesTable.php · V2 RewardTypesTable / RewardType.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int NOT NULL AUTO_INCREMENT` | Định danh chính | RewardTypesController, RewardsController, RewardTypesTable | RewardTypesController, RewardsController, RewardTypesTable, RewardsTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | RewardTypesController, RewardsController, RewardTypesTable | RewardTypesController, RewardsController, RewardTypesTable, RewardsTable | code | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `reward_type_name` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên loại khen thưởng | RewardTypesController, RewardsController, RewardTypesTable | RewardTypesController, RewardsController, RewardTypesTable, RewardsTable | reward_type_name | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Ghi chú, mô tả | RewardTypesController, RewardsController, RewardTypesTable | RewardTypesController, RewardsController, RewardTypesTable, RewardsTable | description | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema | RewardTypesController, RewardsController, RewardTypesTable | RewardsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema | RewardTypesController, RewardsController, RewardTypesTable | RewardsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |  | RewardsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |  | RewardsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NOT NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm | RewardTypesController, RewardsController | RewardTypesController, RewardsController, RewardTypesTable, RewardsTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### rewards

[DDL](../../data/reference/hrm.sql#L2958) · V1 RewardsTable.php · V2 RewardsTable / Reward.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int NOT NULL AUTO_INCREMENT` | Định danh chính | RewardTypesController, RewardsController, RewardsTable | EmployeesController, RewardsController, RewardTypesTable, RewardsTable | id | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | RewardTypesController, RewardsController, RewardsTable | EmployeesController, RewardsController, RewardTypesTable, RewardsTable | code | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `reward_no` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Số quyết định khen thưởng | RewardsController, RewardsTable | RewardsController, RewardsTable | reward_no | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `employee_id` | `int NULL DEFAULT NULL` | Hồ sơ nhân sự | RewardsController, RewardsTable | EmployeesController, RewardsController, RewardsTable | employee_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `reward_type_id` | `int NULL DEFAULT NULL` | ID danh mục loại khen thưởng | RewardTypesController, RewardsController, RewardsTable | RewardsController, RewardTypesTable, RewardsTable | reward_type_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `department_submit` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Bộ phận trình khen thưởng | RewardsController, RewardsTable | RewardsController, RewardsTable | department_submit | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `date_issued` | `datetime NULL DEFAULT NULL` | Ngày ban hành quyết định | RewardsController | RewardsController, RewardsTable | date_issued | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `date_effective` | `datetime NULL DEFAULT NULL` | Ngày hiệu lực | RewardsController | EmployeesController, RewardsController, RewardsTable | date_effective | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `date_expiry` | `datetime NULL DEFAULT NULL` | Ngày hết hiệu lực | RewardsController | RewardsController, RewardsTable | date_expiry | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `reward_reason` | `varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Lý do khen thưởng | RewardsController, RewardsTable | RewardsController, RewardsTable | reward_reason | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `reward_material` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Hình thức hiện vật khen thưởng | RewardsController, RewardsTable | RewardsController, RewardsTable | reward_material | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `reward_value` | `decimal(18, 2) NULL DEFAULT NULL` | Giá trị khen thưởng | RewardsController, RewardsTable | RewardsController, RewardsTable | reward_value | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Ghi chú, mô tả | RewardTypesController, RewardsController, RewardsTable | RewardsController, RewardTypesTable, RewardsTable | description | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema | RewardTypesController, RewardsController, RewardsTable | RewardsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema | RewardTypesController, RewardsController, RewardsTable | RewardsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |  | RewardsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |  | RewardsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NOT NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm | RewardTypesController, RewardsController | EmployeesController, RewardsController, RewardTypesTable, RewardsTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `file_attached` | `varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Đường dẫn tệp đính kèm | RewardsController, RewardsTable | RewardsController | — | Ẩn khi serialize | Chưa thấy ghi | READ_ONLY |

### role_permissions

[DDL](../../data/reference/hrm.sql#L2994) · V1 RolePermissionsTable.php · V2 RolePermissionsTable / RolePermission.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `role_id` | `bigint UNSIGNED NOT NULL` | Tham chiếu role | PermissionsController, RolesController, RolePermissionsTable | PermissionsController, RolesController, UsersController, PermissionService | — | Có tham chiếu | Service/pivot | SYSTEM_MANAGED |
| `permission_id` | `bigint UNSIGNED NOT NULL` | Tham chiếu permission | PermissionsController, RolesController, PermissionsTable | PermissionsController, RolesController, UsersController, PermissionService | — | Có tham chiếu | Service/pivot | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo | PermissionsController, RolesController | PermissionsController, RolesController, UsersController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### roles

[DDL](../../data/reference/hrm.sql#L3212) · V1 RolesTable.php · V2 RolesTable / Role.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `bigint UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | PermissionsController, RolesController, UsersController | PermissionsController, RolesController, UsersController, PermissionService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL` | Mã nghiệp vụ theo bảng | PermissionsController, RolesController, RolesTable | PermissionsController, RolesController, UsersController, PermissionService | code | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `name` | `varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL` | name | PermissionsController, RolesController, UsersController | PermissionsController, RolesController, UsersController, RolesTable | name | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `description` | `varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | description | PermissionsController, RolesController, RolesTable | PermissionsController, RolesController, RolesTable | description | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `is_active` | `tinyint(1) NOT NULL DEFAULT 1` | is_active | PermissionsController, RolesController, UsersController | PermissionsController, RolesController, UsersController, PermissionService | is_active | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo | PermissionsController, RolesController, UsersController | PermissionsController, RolesController, UsersController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật | RolesController | RolesController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### rosters

[DDL](../../data/reference/hrm.sql#L3237) · V1 RostersTable.php · V2 RostersTable / Roster.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | RostersTable | EmployeesController, OrgRostersController, RostersController, AttendanceCalculationService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng |  | EmployeesController, OrgRostersController, RostersController, AttendanceCalculationService | code | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `employee_id` | `int UNSIGNED NULL DEFAULT NULL` | Hồ sơ nhân sự | RostersTable | EmployeesController, RostersController, AttendanceCalculationService, WorkdayAnalysisService | employee_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `date_start` | `datetime NULL DEFAULT NULL` | Ngày giờ bắt đầu áp dụng lịch | RostersTable | RostersController, AttendanceCalculationService, WorkdayAnalysisService, RostersTable | date_start | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `date_end` | `datetime NULL DEFAULT NULL` | Ngày giờ kết thúc áp dụng lịch | RostersTable | RostersController, AttendanceCalculationService, WorkdayAnalysisService, RostersTable | date_end | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `roster_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã loại lịch làm việc, cần đối chiếu danh mục nghiệp vụ |  | RostersController, WorkdayAnalysisService, RostersTable, AttendanceLegacyRoster | roster_type | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `mon_shift_id` | `int UNSIGNED NULL DEFAULT NULL` | ID ca làm việc thứ Hai |  | WorkdayAnalysisService, RostersTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `tue_shift_id` | `int UNSIGNED NULL DEFAULT NULL` | ID ca làm việc thứ Ba |  | WorkdayAnalysisService, RostersTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `wed_shift_id` | `int UNSIGNED NULL DEFAULT NULL` | ID ca làm việc thứ Tư |  | WorkdayAnalysisService, RostersTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `thu_shift_id` | `int UNSIGNED NULL DEFAULT NULL` | ID ca làm việc thứ Năm |  | WorkdayAnalysisService, RostersTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `fri_shift_id` | `int UNSIGNED NULL DEFAULT NULL` | ID ca làm việc thứ Sáu |  | WorkdayAnalysisService, RostersTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `sat_shift_id` | `int UNSIGNED NULL DEFAULT NULL` | ID ca làm việc thứ Bảy |  | WorkdayAnalysisService, RostersTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `sun_shift_id` | `int UNSIGNED NULL DEFAULT NULL` | ID ca làm việc Chủ nhật |  | WorkdayAnalysisService, RostersTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `status` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã trạng thái lịch làm việc, cần xác nhận giá trị |  | EmployeesController, OrgRostersController, RostersController, AttendanceCalculationService | status | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả hoặc ghi chú lịch làm việc |  | AttendanceCalculationService, OrgRostersTable, RostersTable, ShiftsTable | description | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema |  | AttendanceCalculationService, WorkdayAnalysisService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema |  | AttendanceCalculationService, WorkdayAnalysisService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |  | AttendanceCalculationService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |  | AttendanceCalculationService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NULL DEFAULT NULL` | Trạng thái lưu trữ/xóa mềm |  | EmployeesController, OrgRostersController, RostersController, AttendanceCalculationService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### salary_rank_details

[DDL](../../data/reference/hrm.sql#L3273) · V1 SalaryRankDetailsTable.php · V2 SalaryRankDetailsTable / SalaryRankDetail.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | AppendixContractsController, ContractsController, AppendixContractsTable | ContractsController, ContractInputService, OptionService, AppendixContractsTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | ContractsController, AppendixContractsTable, PositionsTable | ContractsController, OptionService, AppendixContractsTable, ContractsTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `salary_rank_id` | `int UNSIGNED NULL DEFAULT NULL` | salary_ranks.id | AppendixContractsController, ContractsController, AppendixContractsTable | ContractInputService, OptionService, AppendixContractsTable, ContractsTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `salary_rank_detail_name` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | salary_rank_detail_name | SalaryRankDetailsTable | OptionService, AppendixContractsTable, ContractsTable, PositionsTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `amount` | `decimal(20, 4) NULL DEFAULT NULL` | amount |  |  | — | ORM schema | Chưa xác minh | NEEDS_BUSINESS_CONFIRMATION |
| `amount2` | `decimal(20, 4) NULL DEFAULT NULL` | amount2 |  |  | — | ORM schema | Chưa xác minh | NEEDS_BUSINESS_CONFIRMATION |
| `amount_ins` | `decimal(20, 4) NULL DEFAULT NULL` | amount_ins |  |  | — | ORM schema | Chưa xác minh | NEEDS_BUSINESS_CONFIRMATION |
| `rate_amount` | `double NULL DEFAULT NULL` | SQL Server float(53) |  |  | — | ORM schema | Chưa xác minh | NEEDS_BUSINESS_CONFIRMATION |
| `rate_amount_ins` | `double NULL DEFAULT NULL` | SQL Server float(53) |  |  | — | ORM schema | Chưa xác minh | NEEDS_BUSINESS_CONFIRMATION |
| `rank_type` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | rank_type |  |  | — | ORM schema | Chưa xác minh | NEEDS_BUSINESS_CONFIRMATION |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | description | PositionsTable | AppendixContractsTable, ContractsTable, PositionsTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `user_create` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | user_create |  |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `user_update` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | user_update |  |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `date_create` | `datetime NULL DEFAULT NULL` | date_create |  |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `date_update` | `datetime NULL DEFAULT NULL` | date_update |  |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm | AppendixContractsController, ContractsController | ContractsController, ContractInputService, OptionService, AppendixContractsTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### salary_ranks

[DDL](../../data/reference/hrm.sql#L3304) · V1 SalaryRanksTable.php · V2 SalaryRanksTable / SalaryRank.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | AppendixContractsController, ContractsController, AppendixContractsTable | ContractsController, OptionService, AppendixContractsTable, ContractsTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | ContractsController, AppendixContractsTable, PositionsTable | ContractsController, OptionService, AppendixContractsTable, ContractsTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `salary_rank_name` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên ngạch lương | SalaryRanksTable | ContractsController, OptionService, AppendixContractsTable, ContractsTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `increase_year` | `double NULL DEFAULT NULL` | Chu kỳ tăng lương (giữ kiểu float(53) tương đương) |  |  | — | ORM schema | Chưa xác minh | NEEDS_BUSINESS_CONFIRMATION |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | description | PositionsTable | AppendixContractsTable, ContractsTable, PositionsTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `user_create` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | user_create |  |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `user_update` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | user_update |  |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `date_create` | `datetime NULL DEFAULT NULL` | date_create |  |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `date_update` | `datetime NULL DEFAULT NULL` | date_update |  |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm | AppendixContractsController, ContractsController | ContractsController, OptionService, AppendixContractsTable, ContractsTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### shifts

[DDL](../../data/reference/hrm.sql#L3354) · V1 ShiftsTable.php · V2 ShiftsTable / Shift.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | AttendancesController, OvertimesController, AttendanceItemsTable | AttGradeTypesController, EmployeeDutiesController, OrgRostersController, OvertimesController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | AttendancesController, OvertimesController, AttendanceItemsTable | AttGradeTypesController, EmployeeDutiesController, OrgRostersController, OvertimesController | code | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `statistic_code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã thống kê ca làm việc |  | ShiftsController, ShiftsTable | statistic_code | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `shift_name` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Tên ca làm việc | AttendancesController, OvertimesController, ShiftsTable | EmployeeDutiesController, OvertimesController, ShiftsController, OptionService | shift_name | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `work_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ làm việc của ca | AttendanceItemsTable | ShiftsController, AttendanceLegacyEngine, DutyCreditEngine, WorkdayAnalysisService | work_hours | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `paid_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ được tính công hoặc trả lương |  | ShiftsController, AttendanceLegacyEngine, DutyCreditEngine, ShiftsTable | paid_hours | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `time_start` | `datetime NULL DEFAULT NULL` | Thời điểm bắt đầu ca theo dữ liệu gốc | ShiftsTable | ShiftsController, WorkdayAnalysisService, ShiftsTable | time_start | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `time_end` | `datetime NULL DEFAULT NULL` | Thời điểm kết thúc ca theo dữ liệu gốc | ShiftsTable | ShiftsController, WorkdayAnalysisService, ShiftsTable | time_end | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `before_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ trước ca theo cấu hình |  | WorkdayAnalysisService, ShiftsTable | before_hours | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `after_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ sau ca theo cấu hình |  | WorkdayAnalysisService, ShiftsTable | after_hours | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `break_time_start` | `datetime NULL DEFAULT NULL` | Thời điểm bắt đầu nghỉ giữa ca | AttendancesController, AttendanceItemsTable | AttendanceLegacyEngine, WorkdayAnalysisService, AttendanceItemsTable, ShiftsTable | break_time_start | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `break_time_end` | `datetime NULL DEFAULT NULL` | Thời điểm kết thúc nghỉ giữa ca | AttendancesController, AttendanceItemsTable | AttendanceLegacyEngine, WorkdayAnalysisService, AttendanceItemsTable, ShiftsTable | break_time_end | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `is_night_shift` | `tinyint(1) NULL DEFAULT NULL` | Đánh dấu ca đêm: 1 có, 0 không |  | ShiftsController, ShiftsTable | is_night_shift | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `night_shift_start` | `datetime NULL DEFAULT NULL` | Thời điểm bắt đầu khung ca đêm |  | AttendanceLegacyEngine, WorkdayAnalysisService, ShiftsTable | night_shift_start | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `night_shift_end` | `datetime NULL DEFAULT NULL` | Thời điểm kết thúc khung ca đêm |  | AttendanceLegacyEngine, WorkdayAnalysisService, ShiftsTable | night_shift_end | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `first_half_as_full` | `tinyint(1) NULL DEFAULT NULL` | Cờ quy đổi nửa ca đầu thành công đủ, cần xác nhận nghiệp vụ |  | WorkdayAnalysisService, ShiftsTable | first_half_as_full | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `color_shift` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã màu hiển thị của ca |  | ShiftsTable | color_shift | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `pregnancy_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã loại áp dụng cho thai sản, cần xác nhận danh mục |  | WorkdayAnalysisService, ShiftsTable | pregnancy_type | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `pregnancy_priority` | `tinyint(1) NULL DEFAULT NULL` | Cờ ưu tiên thai sản |  | WorkdayAnalysisService, ShiftsTable | pregnancy_priority | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả, ghi chú ca làm việc | AttendancesController, OvertimesController, AttendanceItemsTable | AttGradeTypesController, EmployeeDutiesController, AttendanceCalculationService, AttGradeTypesTable | description | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema | AttendancesController, OvertimesController, AttendanceItemsTable | AttendanceCalculationService, WorkdayAnalysisService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema | AttendancesController, OvertimesController, AttendanceItemsTable | OvertimesController, AttendanceCalculationService, WorkdayAnalysisService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo | AttendancesController, OvertimesController | OvertimesController, AttendanceCalculationService, EmployeeDutiesTable, OvertimesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật | AttendancesController, OvertimesController | AttendanceCalculationService, EmployeeDutiesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm | AttendancesController, OvertimesController, AttendanceItemsTable | AttGradeTypesController, EmployeeDutiesController, OrgRostersController, OvertimesController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### user_permissions

[DDL](../../data/reference/hrm.sql#L3395) · V1 UserPermissionsTable.php · V2 UserPermissionsTable / UserPermission.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `user_id` | `int NOT NULL` | Tham chiếu user | PermissionsController, UserPermissionsTable | PermissionsController, PermissionService, UserPermissionsTable | — | Có tham chiếu | Service/pivot | SYSTEM_MANAGED |
| `permission_id` | `int NOT NULL` | Tham chiếu permission | PermissionsController, UserPermissionsTable | PermissionsController, PermissionService, UserPermissionsTable | — | Có tham chiếu | Service/pivot | SYSTEM_MANAGED |
| `is_allowed` | `tinyint(1) NOT NULL DEFAULT 1` | is_allowed | PermissionsController, UserPermissionsTable | PermissionsController, PermissionService, UserPermissionsTable | — | Có tham chiếu | Service/pivot | SYSTEM_MANAGED |
| `created` | `datetime NOT NULL DEFAULT CURRENT_TIMESTAMP` | Thời điểm tạo | PermissionsController | PermissionsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### user_roles

[DDL](../../data/reference/hrm.sql#L3413) · V1 UserRolesTable.php · V2 UserRolesTable / UserRole.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `user_id` | `bigint UNSIGNED NOT NULL` | Tham chiếu user | PermissionsController, UsersController, UserRolesTable | PermissionsController, UsersController, PermissionService, UserRolesTable | — | Có tham chiếu | Service/pivot | SYSTEM_MANAGED |
| `role_id` | `bigint UNSIGNED NOT NULL` | Tham chiếu role | PermissionsController, RolesController, UsersController | PermissionsController, RolesController, UsersController, PermissionService | — | Có tham chiếu | Service/pivot | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo | PermissionsController, RolesController, UsersController | PermissionsController, RolesController, UsersController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### users

[DDL](../../data/reference/hrm.sql#L3434) · V1 UsersTable.php · V2 UsersTable / User.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `bigint UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | PermissionsController, UsersController, EmployeesTable | PermissionsController, UsersController, PermissionService, EmployeesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `employee_id` | `bigint UNSIGNED NULL DEFAULT NULL` | Hồ sơ nhân sự | UsersController, EmployeesTable, UsersTable | EmployeesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `username` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL` | username | PermissionsController, UsersController, UsersTable | PermissionsController, UsersController, CreateAdminCommand, UsersTable | username | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `password` | `varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL` | Bí mật đăng nhập hoặc field legacy | UsersController, EmployeesTable, UsersTable | UsersController, CreateAdminCommand, UsersTable | password | Ẩn khi serialize | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `email` | `varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | email | UsersController, UsersTable | UsersController, UsersTable | email | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `full_name` | `varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL` | full_name | UsersController, UsersTable | UsersController, CreateAdminCommand, UsersTable | full_name | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `is_active` | `tinyint(1) NOT NULL DEFAULT 1` | is_active | PermissionsController, UsersController, UsersTable | PermissionsController, UsersController, PermissionService, CreateAdminCommand | is_active | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `last_login` | `datetime NULL DEFAULT NULL` | last_login | UsersController, UsersTable | UsersController, UsersTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo | PermissionsController, UsersController | PermissionsController, UsersController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |  |  | — | ORM schema | Hệ thống / legacy | SYSTEM_MANAGED |

### wards

[DDL](../../data/reference/hrm.sql#L3463) · V1 WardsTable.php · V2 reader hoặc guard.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int NOT NULL AUTO_INCREMENT` | Định danh chính | EmployeesController, BusinessTripsTable, CandidatesTable | ContractsController, EmployeesController, OrgStructuresController, EmployeeAddressValidator | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `district_id` | `int NULL DEFAULT NULL` | Tham chiếu district | BusinessTripsTable, CandidatesTable, DistrictsTable | OrgStructuresController, EmployeeAddressValidator, OptionService, OrgStructuresTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | EmployeesController, BusinessTripsTable, CandidatesTable | ContractsController, EmployeesController, OrgStructuresController, OptionService | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `ins_code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | ins_code | DistrictsTable, WardsTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `tax_code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | tax_code | DistrictsTable, WardsTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `name` | `varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | name | DistrictsTable, WardsTable | ContractsController, OptionService, EmployeesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | description | BusinessTripsTable, CandidatesTable, DistrictsTable | OrgStructuresController, EmployeesTable, OrgStructuresTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `full_address` | `varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | full_address | WardsTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `order_no` | `int NULL DEFAULT NULL` | order_no | DistrictsTable, WardsTable |  | — | Chưa thấy field | Chưa xác minh | LEGACY_COMPATIBILITY |
| `created_by` | `int NULL DEFAULT NULL` | Actor tạo theo schema | BusinessTripsTable, CandidatesTable, DistrictsTable | ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `int NULL DEFAULT NULL` | Actor cập nhật theo schema | BusinessTripsTable, CandidatesTable, DistrictsTable | ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |  | ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |  | ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NOT NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm | EmployeesController, BusinessTripsTable, CandidatesTable | ContractsController, EmployeesController, OrgStructuresController, EmployeeAddressValidator | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### work_histories

[DDL](../../data/reference/hrm.sql#L3491) · V1 WorkHistoriesTable.php · V2 WorkHistoriesTable / Entity.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | ContractsController, AppendixContractsTable, AttendancesTable | AttendancesController, ContractsController, AttendanceCalculationService, ContractInputService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | ContractsController, AppendixContractsTable, AttendancesTable | AttendancesController, ContractsController, AttendanceCalculationService, OptionService | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `employee_code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nhân viên tại bản ghi lịch sử | WorkHistoriesTable | AppendixContractsTable, AttendancesTable, ContractsTable, EmployeeDutiesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `employee_id` | `int UNSIGNED NULL DEFAULT NULL` | Hồ sơ nhân sự | ContractsController, AppendixContractsTable, AttendancesTable | AttendancesController, ContractsController, AttendanceCalculationService, ContractInputService | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `employee_type_id` | `int UNSIGNED NULL DEFAULT NULL` | ID loại nhân viên | WorkHistoriesTable | EmployeeTypesTable, JobTitlesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `payroll_table_id` | `int UNSIGNED NULL DEFAULT NULL` | ID bảng lương áp dụng | PayrollTablesTable, WorkHistoriesTable | JobTitlesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `payroll_group_id` | `int UNSIGNED NULL DEFAULT NULL` | ID nhóm tính lương | PayrollGroupsTable, WorkHistoriesTable | JobTitlesTable, PositionsTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `att_grade_type_id` | `int UNSIGNED NULL DEFAULT NULL` | ID phương thức tính công tại thời điểm lịch sử | WorkHistoriesTable | WorkdayAnalysisService, EmployeeDutiesTable, JobTitlesTable, PositionsTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `employee_level_id` | `int UNSIGNED NULL DEFAULT NULL` | ID cấp bậc nhân viên | WorkHistoriesTable | EmployeeLevelsTable, JobTitlesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `employee_group_id` | `int UNSIGNED NULL DEFAULT NULL` | ID nhóm nhân viên | WorkHistoriesTable | EmployeeGroupsTable, JobTitlesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `org_structure_id` | `int UNSIGNED NULL DEFAULT NULL` | ID đơn vị trong cơ cấu tổ chức | WorkHistoriesTable | AttendancesController, AttendanceCalculationService, WorkdayAnalysisService, EmployeeDutiesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `location_id` | `int UNSIGNED NULL DEFAULT NULL` | ID địa điểm làm việc | LocationsTable, WorkHistoriesTable | OrgStructuresTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `job_title_id` | `int UNSIGNED NULL DEFAULT NULL` | ID chức danh công việc | WorkHistoriesTable | JobTitlesTable, LaborFormsTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `position_id` | `int UNSIGNED NULL DEFAULT NULL` | ID vị trí công tác | WorkHistoriesTable | JobTitlesTable, PositionsTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `direct_supervisor_id` | `int UNSIGNED NULL DEFAULT NULL` | ID người quản lý trực tiếp | WorkHistoriesTable |  | — | ORM schema | Chưa xác minh | LEGACY_COMPATIBILITY |
| `senior_manager_id` | `int UNSIGNED NULL DEFAULT NULL` | ID quản lý cấp cao | WorkHistoriesTable | OrgStructuresTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `labor_form_id` | `int UNSIGNED NULL DEFAULT NULL` | ID hình thức lao động | WorkHistoriesTable | JobTitlesTable, LaborFormsTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `labor_type_id` | `int UNSIGNED NULL DEFAULT NULL` | ID loại lao động | WorkHistoriesTable | JobTitlesTable, LaborTypesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `cost_center_id` | `int UNSIGNED NULL DEFAULT NULL` | ID trung tâm chi phí | CostCentersTable, WorkHistoriesTable | JobTitlesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `job_rotation_type` | `int UNSIGNED NULL DEFAULT NULL` | ID loại điều chuyển công tác · tên gốc không có ID | WorkHistoriesTable |  | — | ORM schema | Chưa xác minh | LEGACY_COMPATIBILITY |
| `date_effective` | `datetime NULL DEFAULT NULL` | Ngày có hiệu lực thay đổi công tác | WorkHistoriesTable | AttendanceCalculationService, WorkdayAnalysisService, EmployeeDutiesTable, AttendanceLegacyRoster | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `date_expiry` | `datetime NULL DEFAULT NULL` | Ngày hết hiệu lực thông tin công tác | WorkHistoriesTable | EmployeeDutiesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `date_quit` | `datetime NULL DEFAULT NULL` | Ngày nhân viên nghỉ việc theo lịch sử | WorkHistoriesTable | AttendancesController, AttendanceCalculationService, WorkdayAnalysisService | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `reason_resign_id` | `int UNSIGNED NULL DEFAULT NULL` | ID lý do nghỉ việc | WorkHistoriesTable | ReasonResignsTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `other_reason_resign` | `varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Nội dung lý do nghỉ việc khác | WorkHistoriesTable |  | — | ORM schema | Chưa xác minh | LEGACY_COMPATIBILITY |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mô tả hoặc ghi chú | AttendancesTable, CostCentersTable, LocationsTable | AttendanceCalculationService, AppendixContractsTable, AttendancesTable, ContractsTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema | ContractsController, AttendancesTable, CostCentersTable | AttendancesController, ContractsController, AttendanceCalculationService, WorkdayAnalysisService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema | ContractsController, AttendancesTable, CostCentersTable | AttendancesController, ContractsController, AttendanceCalculationService, WorkdayAnalysisService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo | ContractsController | ContractsController, AttendanceCalculationService, EmployeeDutiesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật | ContractsController | ContractsController, AttendanceCalculationService, EmployeeDutiesTable | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NULL DEFAULT 0` | Trạng thái lưu trữ/xóa mềm | ContractsController, AttendancesTable, CostCentersTable | AttendancesController, ContractsController, AttendanceCalculationService, ContractInputService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### workdays

[DDL](../../data/reference/hrm.sql#L3539) · V1 WorkdaysTable.php · V2 WorkdaysTable / Workday.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `int UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | ShiftsTable, WorkdaysTable | EmployeesController, WorkdaysController, AttendanceCalculationService, AttendanceLegacyEngine | id | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | ShiftsTable, WorkdaysTable | EmployeesController, WorkdaysController, AttendanceCalculationService, LeaveTypesTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `data_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Phân loại Valid / MissIn / MissOut / MissInOut / Extraordinary |  | WorkdayAnalysisService, WorkdaysTable, AttendanceLegacyWorkday | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `workday_type` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Loại ngày Workday / Weekend / Holiday |  | AttendanceLegacyEngine, DutyCreditEngine, WorkdaysTable, AttendanceLegacyWorkday | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `employee_id` | `int UNSIGNED NULL DEFAULT NULL` | Hồ sơ nhân sự | WorkdaysTable | EmployeesController, WorkdaysController, AttendanceCalculationService, AttendanceLegacyEngine | employee_id | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `work_date` | `datetime NULL DEFAULT NULL` | Ngày làm việc |  | WorkdaysController, AttendanceCalculationService, AttendanceLegacyEngine, DutyCreditEngine | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `in_time` | `datetime NULL DEFAULT NULL` | Giờ vào đã xử lý |  | AttendanceLegacyEngine, WorkdayAnalysisService, WorkdaysTable, AttendanceLegacyWorkday | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `out_time` | `datetime NULL DEFAULT NULL` | Giờ ra đã xử lý |  | AttendanceLegacyEngine, WorkdayAnalysisService, WorkdaysTable, AttendanceLegacyWorkday | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `in_time_root` | `datetime NULL DEFAULT NULL` | Giờ vào trước khi xử lý |  | WorkdayAnalysisService, WorkdaysTable, AttendanceLegacyWorkday | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `out_time_root` | `datetime NULL DEFAULT NULL` | Giờ ra trước khi xử lý |  | WorkdayAnalysisService, WorkdaysTable, AttendanceLegacyWorkday | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `shift_id` | `int UNSIGNED NULL DEFAULT NULL` | ID ca làm việc | ShiftsTable, WorkdaysTable | AttendanceCalculationService, AttendanceLegacyEngine, DutyCreditEngine, WorkdayAnalysisService | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `late_min` | `decimal(10, 2) NULL DEFAULT NULL` | Số phút đi trễ gốc |  | AttendanceLegacyEngine, WorkdaysTable, AttendanceLegacyWorkday | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `early_min` | `decimal(10, 2) NULL DEFAULT NULL` | Số phút về sớm gốc |  | AttendanceLegacyEngine, WorkdaysTable, AttendanceLegacyWorkday | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `late_min_round` | `decimal(10, 2) NULL DEFAULT NULL` | Số phút đi trễ theo công thức |  | AttendanceLegacyEngine, WorkdaysTable, AttendanceLegacyWorkday | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `early_min_round` | `decimal(10, 2) NULL DEFAULT NULL` | Số phút về sớm theo công thức |  | AttendanceLegacyEngine, WorkdaysTable, AttendanceLegacyWorkday | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `pregnancy_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Số giờ chế độ thai kỳ |  | AttendanceLegacyEngine, WorkdaysTable, AttendanceLegacyWorkday | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `weekend_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Giờ ngày nghỉ |  | AttendanceLegacyEngine, DutyCreditEngine, WorkdaysTable, AttendanceLegacyWorkday | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `weekend_night_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Giờ đêm ngày nghỉ |  | AttendanceLegacyEngine, DutyCreditEngine, WorkdaysTable, AttendanceLegacyWorkday | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `holiday_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Giờ ngày lễ |  | AttendanceLegacyEngine, DutyCreditEngine, WorkdaysTable, AttendanceLegacyWorkday | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `holiday_night_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Giờ đêm ngày lễ |  | AttendanceLegacyEngine, DutyCreditEngine, WorkdaysTable, AttendanceLegacyWorkday | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `leave_type_id` | `int UNSIGNED NULL DEFAULT NULL` | Loại nghỉ tự động |  | AttendanceLegacyEngine, WorkdayAnalysisService, LeaveTypesTable, WorkdaysTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `work_hours` | `decimal(10, 2) NULL DEFAULT NULL` | Giờ làm thực tế |  | AttendanceLegacyEngine, DutyCreditEngine, WorkdayAnalysisService, ShiftsTable | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `status` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Nguồn Machine / Manual |  | EmployeesController, AttendanceCalculationService, DutyCreditEngine, WorkdayAnalysisService | — | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `description` | `varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Ghi chú |  | AttendanceCalculationService, LeaveTypesTable, ShiftsTable | — | Có tham chiếu | Chưa thấy ghi | READ_ONLY |
| `created_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor tạo theo schema |  | AttendanceCalculationService, WorkdayAnalysisService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL` | Actor cập nhật theo schema |  | AttendanceCalculationService, WorkdayAnalysisService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `datetime NULL DEFAULT NULL` | Thời điểm tạo |  | AttendanceCalculationService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `datetime NULL DEFAULT NULL` | Thời điểm cập nhật |  | AttendanceCalculationService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `tinyint(1) NULL DEFAULT NULL` | Trạng thái lưu trữ/xóa mềm |  | EmployeesController, AttendanceCalculationService, DutyCreditEngine, WorkdayAnalysisService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |

### currencies

[DDL](../../data/currencies.sql#L3) · V1 reader/không có Table · V2 CurrenciesTable / Currency.

| Field | Kiểu / NULL / default | Nghĩa | V1 tham chiếu | V2 tham chiếu | Form | Đọc | Ghi | Trạng thái source |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id` | `INT UNSIGNED NOT NULL AUTO_INCREMENT` | Định danh chính | ContractsController | AppendixContractsController, ContractsController, CurrenciesController, ContractInputService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `code` | `VARCHAR(32) NULL DEFAULT NULL` | Mã nghiệp vụ theo bảng | ContractsController | AppendixContractsController, ContractsController, CurrenciesController, OptionService | code | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `currency_name` | `VARCHAR(50) NULL DEFAULT NULL` | Tên tiền tệ |  | CurrenciesController, OptionService, CurrenciesTable | currency_name | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `is_default` | `TINYINT(1) NULL DEFAULT NULL` | Cờ tiền tệ mặc định |  | CurrenciesController, OptionService, CurrenciesTable | is_default | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `description` | `VARCHAR(100) NULL DEFAULT NULL` | Mô tả |  | AppendixContractsController, CurrenciesController, CurrenciesTable | description | Có tham chiếu | Entity cho phép, qua allowlist | FULLY_MAPPED |
| `created_by` | `VARCHAR(32) NULL DEFAULT NULL` | Actor tạo theo schema | ContractsController | AppendixContractsController, ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified_by` | `VARCHAR(32) NULL DEFAULT NULL` | Actor cập nhật theo schema | ContractsController | AppendixContractsController, ContractsController, CurrenciesController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `created` | `DATETIME NULL DEFAULT NULL` | Thời điểm tạo | ContractsController | AppendixContractsController, ContractsController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `modified` | `DATETIME NULL DEFAULT NULL` | Thời điểm cập nhật | ContractsController | AppendixContractsController, ContractsController, CurrenciesController | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
| `is_deleted` | `TINYINT(1) NULL DEFAULT NULL` | Trạng thái lưu trữ/xóa mềm | ContractsController | AppendixContractsController, ContractsController, CurrenciesController, ContractInputService | — | Có tham chiếu | Hệ thống / legacy | SYSTEM_MANAGED |
