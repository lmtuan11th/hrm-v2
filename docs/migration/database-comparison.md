# Phase 3 — So sánh database

## Nguồn và độ tin cậy

`data/reference/hrm.sql` là nguồn chính cho schema vật lý của snapshot V1. Có 78 bảng, 1.442 cột, 78 PK, 17 unique index ngoài PK, 251 index thường và 4 FK Core. File không chứa INSERT/REPLACE. Source `data/update.sql` V1 vẫn cung cấp bối cảnh Core ban đầu và quyền ví dụ. ORM, Services và SQL truy vấn xác định consumer và quan hệ logic. Độ phủ dữ liệu, số dòng, orphan và cấu hình instance thật vẫn cần nghiệm thu. [Cột/index từng bảng](database-schema-evidence.md) · [Kiểm kê](database-table-inventory.md)

Đích mặc định dùng lại 78 bảng đã nhận diện của `hrm`, gồm cả Core V1. Starter v1.0.0 dùng làm chuẩn code. DDL Core/Demo Starter và [DDL nghiệp vụ trích](../../data/hrm_v1_business_schema.sql) dành cho Fresh Installation tương lai. [Quyết định reuse](database-reuse-decision.md) · [Review tương thích Core](system-core-compatibility-review.md)

## System Core đối chiếu theo DDL

| Bảng | So HRM V1 với Starter Fresh | Quyết định reuse |
| --- | --- | --- |
| `users` | Hai bên giữ ID BIGINT UNSIGNED, unique username/email và index active. V1 còn `employee_id BIGINT UNSIGNED NULL` và unique `uq_users_employee`, không FK sang Employees. `employees.id` là INT signed. | Giữ `employee_id` và kiểu hiện có. Chốt vai trò gán/gỡ và kiểm round-trip trước mở luồng ghi. |
| `roles` | Cùng cột, kiểu, default hiệu lực và unique code. Dump ghi rõ collation theo cột, ROW_FORMAT và bộ đếm. | Giữ ID/code và active. Xác minh ADMIN đang dùng. |
| `permissions` | Cùng cột, kiểu, unique code và index module. Dump ghi rõ collation theo cột, ROW_FORMAT và bộ đếm. | Đối chiếu code, ngữ nghĩa action và mức sử dụng. Giữ ID, quyền cũ và các grant. |
| `user_roles` | Cùng PK ghép `(user_id, role_id)`, index role và 2 FK cascade theo DDL hai bên. | Giữ membership và FK, kiểm role hữu hiệu. |
| `role_permissions` | Cùng PK ghép `(role_id, permission_id)`, index permission và 2 FK cascade theo DDL hai bên. | Giữ grant và FK, kiểm bốn mã bảo vệ ADMIN. |
| `user_permissions` | V1: PK (`user_id`, `permission_id`) kiểu INT signed; `is_allowed` NOT NULL DEFAULT 1, `created` NOT NULL DEFAULT CURRENT_TIMESTAMP, vắng `modified` và FK, collation utf8mb4_0900_ai_ci. Starter: BIGINT UNSIGNED, `is_allowed` không default, `created`/`modified` nullable, 2 FK cascade, collation unicode_ci. | Giữ DDL V1. Kiểm dải INT và ghi 0/1 rõ ràng. Vắng dòng kế thừa quyền theo role. |
| `demo_categories` | Mẫu đích dùng ID INT, unique code VARCHAR(45), actor BIGINT và có `is_active`. Ethnics vật lý dùng code VARCHAR(32), name VARCHAR(50), audit INT nullable, unique `uq_ethnics_code` và không có `is_active`. | Demo chỉ là mẫu CRUD tùy chọn. Kiểm bảng/mã trước khi mở menu. |

Ngoài `user_permissions` V1, các bảng Core V1 đều InnoDB/utf8mb4_unicode_ci, giống collation của Core Starter. Employees audit dùng `user_create/user_update` VARCHAR(32) và `date_create/date_update` DATETIME, trong khi Ethnics dùng actor INT và nhiều bảng công/hợp đồng dùng VARCHAR(32). V1 giữ nullable hoặc default của từng cột `is_deleted`, gồm Workdays và Employees NULL DEFAULT NULL.

### Bàn giao liên kết Users–Employees sau Foundation

Users V2 quản lý tài khoản, reset mật khẩu, trạng thái và vai trò. `users.employee_id` ở V1 nullable unique nhưng Entity V1 chặn mass assignment dù Controller có payload. Giữ cột và dữ liệu hiện có. V2 vẫn hoạt động khi Employees chưa port. Nếu mở gán/gỡ, duyệt scope, vòng đời, kiểm dải ID/orphan và chạy thử trên DB độc lập. [Review Core](system-core-compatibility-review.md#tài-khoản-và-liên-kết-nhân-viên)

## Các quan hệ nghiệp vụ trọng yếu

| Cụm | Column và quan hệ trong mã | Cần kiểm dữ liệu hoặc chính sách |
| --- | --- | --- |
| Employees và tổ chức | `employees.id/code` định danh hồ sơ. Employees tự tham chiếu quản lý qua `direct_supervisor_id/senior_manager_id` và liên kết tổ chức, vị trí, chức danh cùng các danh mục hồ sơ. Hai chuỗi `temporary_*` và `permanent_*` theo country→province→district→ward. Cây OrgStructures dùng `parent_id`. `work_histories.employee_id/org_structure_id/date_effective` được dùng để chọn tổ chức lịch sử. | FK thực, sentinel cho root, orphan/chu trình, thay đổi địa giới, trùng mã/xử lý dòng đã xóa và ngày hiệu lực. |
| Hợp đồng và phụ lục | `contracts.employee_id,employee_signed_id,contract_type_id,work_history_id,salary_rank_id,salary_rank_detail_id`. `appendix_contracts.contract_id,employee_id,appendix_contract_type_id` và quan hệ liên quan. Controller kiểm lịch sử thuộc nhân viên, bậc thuộc ngạch. `salary_currency_id/ins_sal_currency_id/allowance_currency_id*` có ở Entity. | Tiền/phụ cấp VARCHAR(100), personal_rate DECIMAL(12,4). Catalog currencies vắng. Cần chốt cách diễn giải chuỗi, khóa số và rule uniqueness có tính xóa mềm. Kiểm phụ lục lệch nhân viên/cha, điều kiện xóa và giao dịch đồng thời. |
| LeaveDays và Overtimes | Cùng nhân viên, current/next approver trỏ Employees trong Table. Nghỉ dùng `leave_type_id,date_start,date_end,duration_type,status`. OT dùng `shift_id,work_date,approved_hours,status` và `overtime_type_id1..4/register_hours1..4` ở controller/engine. | Precision giờ, timestamp, trạng thái/enum và liên kết log/hồ sơ duyệt nếu có. |
| Lịch/ca/phương thức | `rosters.employee_id/date_start/date_end/roster_type` và 7 cột `{weekday}_shift_id`. `org_rosters.org_structure_id/date_effective` và 14 cột `{weekday}_shift_id{1,2}`. `shifts` có mốc giờ, break/đêm và cửa sổ quẹt. `att_grades.employee_id/att_grade_type_id/date_effective` gắn phương thức theo hiệu lực. Kiểu phương thức có bốn tham chiếu LeaveTypes, mốc kỳ và công thức. | Kiểm giá trị thực, ca qua ngày và trùng lịch. Các tên cột, kiểu và index đã theo DDL. |
| Log/Workday | `attendance_logs.employee_id,time_log,card_code,machine_no,location,log_type,status_type,miss_scan_reason_id`. `workdays.employee_id,shift_id,work_date,status` (Machine/Manual), mốc vào/ra và số liệu phân tích. | Log, mốc Workday và tháng công dùng DATETIME. Phần phút/giờ/công chủ yếu DECIMAL(10,2). Index nhân viên/thời gian đã có, chưa có unique dedup log. Chốt nguồn writer, timezone và lịch thẻ. Ý nghĩa `miss_scan_reason_id` chưa có association riêng tại Table. |
| Bảng công | Header có `attendances.employee_id,work_history_id,attendance_month` và chi tiết có `attendance_items.attendance_id,shift_id,attendance_date`. Engine lưu nhiều cột bucket leave/OT và các số thực. | Một header hiển thị theo nhân viên/tháng ở hành vi ứng dụng. Không có unique (employee_id, attendance_month) trong dump. Chốt quy tắc chạy lại với lịch sử xóa mềm. Giữ scale/NULL cho công chuẩn, công thực, công hưởng lương và cột bucket. |
| Trực/nghỉ bù | Trực có `employee_duties.employee_id,duty_policy_id,duty_type_id,duty_date` và nghỉ bù có `duty_rests.employee_duty_id,employee_id,rest_date`. Quy tắc gắn policy qua `duty_credit_rules.duty_policy_id`. Policy dùng đơn vị và kiểu phương thức công. `duty_daily_adjustments` liên kết các nguồn và header qua logic lưu snapshot. | Rule unique (policy, rest_type, worked_mask), snapshot unique duty_rest_id. EmployeeDuties/DutyRests có index thường. Chốt nghiệp vụ trùng, snapshot khác kỳ và race. |
| Hồ sơ bổ sung | Bank accounts có `bank_id_1/bank_id_2`. Qualifications có `graduation_id`. Employee document requests có `document_request_id`. Rewards/disciplines có nhân viên, người ký và tệp. | PII, quyền field, retention, file metadata cùng dữ liệu, thiếu tệp, dự phòng nếu bản ghi có đường dẫn cũ. |

Liên kết trên dựa vào Table, Entity và truy vấn, gồm cả quan hệ được Service thực thi khi ORM chưa khai báo. Nguồn [Table cũ](../../../hrm/src/Model/Table/) · [Entity cũ](../../../hrm/src/Model/Entity/) · [Services cũ](../../../hrm/src/Service/).

## Danh mục 77 Table nghiệp vụ và Core trong source cũ

PK là cấu hình ORM. `belongsTo` đọc khóa ở bảng dòng, `hasOne/hasMany` đọc khóa ở bảng liên kết. Dấu — nghĩa là không trích được association trực tiếp ở Table. Xem bảng trên với các quan hệ code phụ trách. Các quan hệ liệt kê là association PHP. Chỉ các FK ở bảng đối chiếu Core đã có bằng chứng DDL tương ứng.

| Bảng | PK ORM | Association và khóa khai báo |
| --- | --- | --- |
| `app_contract_types` | `id` | hasMany AppendixContracts `appendix_contract_type_id` |
| `appendix_contracts` | `id` | belongsTo Contracts `contract_id`<br>belongsTo Employees `employee_id`<br>belongsTo AppContractTypes `appendix_contract_type_id`<br>belongsTo WorkHistories `work_history_id`<br>belongsTo Signers → Employees `employee_signed_id`<br>belongsTo SalaryRanks `salary_rank_id`<br>belongsTo SalaryRankDetails `salary_rank_detail_id` |
| `attendance_items` | `id` | belongsTo Attendances `attendance_id`<br>belongsTo Shifts `shift_id` |
| `attendance_logs` | `id` | belongsTo Employees `employee_id` |
| `attendances` | `id` | belongsTo Employees `employee_id`<br>belongsTo WorkHistories `work_history_id`<br>hasMany AttendanceItems `attendance_id` |
| `att_grades` | `id` | belongsTo Employee → Employees `employee_id`<br>belongsTo AttGradeType → AttGradeTypes `att_grade_type_id` |
| `att_grade_types` | `id` | belongsTo MissInOutLeave → LeaveTypes `miss_in_out_leave_id`<br>belongsTo PregnantLeave → LeaveTypes `pregnant_leave_id`<br>belongsTo BusinessLeave → LeaveTypes `business_leave_id`<br>belongsTo HolidayLeave → LeaveTypes `holiday_leave_id`<br>hasMany AttGrades `att_grade_type_id` |
| `banks` | `id` | — |
| `business_trip_costs` | `id` | belongsTo BusinessTrips `business_trip_id` |
| `business_trip_employees` | `id` | belongsTo BusinessTrips `business_trip_id`<br>belongsTo Employees `employee_id` |
| `business_trips` | `id` | belongsTo Employees `employee_id`<br>belongsTo Countries `country_id`<br>belongsTo Provinces `province_id`<br>belongsTo Districts `district_id`<br>belongsTo Wards `ward_id`<br>hasMany BusinessTripCosts `business_trip_id`<br>hasMany BusinessTripEmployees `business_trip_id` |
| `candidates` | `id` | belongsTo Countries `country_id`<br>belongsTo Provinces `province_id`<br>belongsTo Districts `district_id`<br>belongsTo Wards `ward_id`<br>belongsTo Educations `education_id`<br>belongsTo Ethnics `ethnic_id`<br>belongsTo Religions `religion_id`<br>belongsTo Nationalities `nationality_id`<br>belongsTo Graduations `graduation_id`<br>hasMany Employees `candidate_id` |
| `contracts` | `id` | belongsTo Employees `employee_id`<br>belongsTo ContractTypes `contract_type_id`<br>belongsTo WorkHistories `work_history_id`<br>belongsTo Signers → Employees `employee_signed_id`<br>belongsTo SalaryRanks `salary_rank_id`<br>belongsTo SalaryRankDetails `salary_rank_detail_id`<br>hasMany AppendixContracts `contract_id` |
| `contract_types` | `id` | hasMany Contracts `contract_type_id` |
| `cost_centers` | `id` | hasMany Employees `cost_center_id`<br>hasMany JobTitles `cost_center_id`<br>hasMany WorkHistories `cost_center_id` |
| `countries` | `id` | hasMany Provinces `country_id` |
| `disciplines` | `id` | belongsTo Employees `employee_id`<br>belongsTo DisciplineTypes `discipline_type_id`<br>belongsTo FaultTypes `fault_type_id`<br>belongsTo SignedEmployees → Employees `employee_signed_id` |
| `discipline_types` | `id` | — |
| `districts` | `id` | belongsTo Provinces `province_id`<br>hasMany Wards `district_id` |
| `document_requests` | `id` | — |
| `documents` | `id` | belongsTo ParentDocuments → Documents `parent_id`<br>hasMany ChildDocuments → Documents `parent_id` |
| `duty_credit_rules` | `id` | — |
| `duty_daily_adjustments` | `id` | — |
| `duty_policies` | `id` | — |
| `duty_rests` | `id` | — |
| `duty_types` | `id` | — |
| `educations` | `id` | belongsTo RefGraduation → Graduations `graduation_id` |
| `employee_bank_accounts` | `id` | belongsTo Employees `employee_id`<br>belongsTo PrimaryBanks → Banks `bank_id_1`<br>belongsTo SecondaryBanks → Banks `bank_id_2` |
| `employee_certificates` | `id` | belongsTo Employees `employee_id` |
| `employee_document_requests` | `id` | belongsTo Employees `employee_id`<br>belongsTo DocumentRequests `document_request_id` |
| `employee_duties` | `id` | — |
| `employee_groups` | `id` | — |
| `employee_levels` | `id` | — |
| `employee_qualifications` | `id` | belongsTo Employees `employee_id`<br>belongsTo Graduations `graduation_id` |
| `employees` | `id` | belongsTo Ethnics `ethnic_id`<br>belongsTo OrgStructures `org_structure_id`<br>belongsTo Positions `position_id`<br>belongsTo JobTitles `job_title_id`<br>belongsTo LaborForms `labor_form_id`<br>belongsTo LaborTypes `labor_type_id`<br>belongsTo Educations `education_id`<br>belongsTo AttGradeTypes `att_grade_type_id`<br>belongsTo DirectSupervisors → Employees `direct_supervisor_id`<br>belongsTo SeniorManagers → Employees `senior_manager_id`<br>belongsTo TemporaryCountries → Countries `temporary_country_id`<br>belongsTo TemporaryProvinces → Provinces `temporary_province_id`<br>belongsTo TemporaryDistricts → Districts `temporary_district_id`<br>belongsTo TemporaryWards → Wards `temporary_ward_id`<br>belongsTo PermanentCountries → Countries `permanent_country_id`<br>belongsTo PermanentProvinces → Provinces `permanent_province_id`<br>belongsTo PermanentDistricts → Districts `permanent_district_id`<br>belongsTo PermanentWards → Wards `permanent_ward_id`<br>hasMany Contracts `employee_id`<br>hasMany AppendixContracts `employee_id`<br>hasMany SignedContracts → Contracts `employee_signed_id`<br>hasOne Users `employee_id` |
| `employee_types` | `id` | — |
| `ethnics` | `id` | — |
| `fault_types` | `id` | — |
| `graduations` | `id` | — |
| `holidays` | `id` | belongsTo Countries `country_id` |
| `job_titles` | `id` | belongsTo RefPosition → Positions `position_id`<br>belongsTo RefEmployeeType → EmployeeTypes `employee_type_id`<br>belongsTo RefEmployeeGroup → EmployeeGroups `employee_group_id`<br>belongsTo RefEmployeeLevel → EmployeeLevels `employee_level_id`<br>belongsTo RefLaborForm → LaborForms `labor_form_id`<br>belongsTo RefLaborType → LaborTypes `labor_type_id`<br>belongsTo RefPayrollTable → PayrollTables `payroll_table_id`<br>belongsTo RefPayrollGroup → PayrollGroups `payroll_group_id`<br>belongsTo RefCostCenter → CostCenters `cost_center_id`<br>belongsTo RefAttGradeType → AttGradeTypes `att_grade_type_id` |
| `labor_forms` | `id` | belongsTo RefJobTitle → JobTitles `job_title_id` |
| `labor_types` | `id` | — |
| `leave_days` | `id` | belongsTo Employees `employee_id`<br>belongsTo LeaveTypes `leave_type_id`<br>belongsTo CurrentApprovers → Employees `current_approve_by`<br>belongsTo NextApprovers → Employees `next_approve_by` |
| `leave_types` | `id` | hasMany LeaveDays `leave_type_id` |
| `locations` | `id` | belongsTo Countries `country_id`<br>belongsTo Provinces `province_id`<br>belongsTo Districts `district_id`<br>belongsTo Wards `ward_id`<br>hasMany Employees `location_id`<br>hasMany OrgStructures `location_id`<br>hasMany WorkHistories `location_id` |
| `maternities` | `id` | belongsTo Employees `employee_id` |
| `nationalities` | `id` | hasMany Employees `nationality_id` |
| `org_rosters` | `id` | belongsTo OrgStructure → OrgStructures `org_structure_id` |
| `org_structures` | `id` | belongsTo ParentOrgStructure → OrgStructures `parent_id`<br>belongsTo Manager → Employees `manager_id`<br>belongsTo SeniorManager → Employees `senior_manager_id`<br>belongsTo Region → Regions `region_id`<br>belongsTo Province → Provinces `province_id`<br>belongsTo District → Districts `district_id`<br>belongsTo Ward → Wards `ward_id`<br>belongsTo Company → Companies `company_id`<br>belongsTo Location → Locations `location_id`<br>hasMany OrgRosters `org_structure_id`<br>hasMany ChildOrgStructures → OrgStructures `parent_id` |
| `overtimes` | `id` | belongsTo Employees `employee_id`<br>belongsTo Shifts `shift_id`<br>belongsTo CurrentApprovers → Employees `current_approve_by`<br>belongsTo NextApprovers → Employees `next_approve_by` |
| `overtime_types` | `id` | — |
| `payroll_groups` | `id` | hasMany Employees `payroll_group_id`<br>hasMany JobTitles `payroll_group_id`<br>hasMany Positions `payroll_group_id`<br>hasMany WorkHistories `payroll_group_id` |
| `payroll_tables` | `id` | hasMany Employees `payroll_table_id`<br>hasMany JobTitles `payroll_table_id`<br>hasMany WorkHistories `payroll_table_id` |
| `permissions` | `id` | hasMany RolePermissions `permission_id` |
| `positions` | `id` | belongsTo RefSalaryRank → SalaryRanks `salary_rank_id`<br>belongsTo RefSalaryRankDetail → SalaryRankDetails `salary_rank_detail_id`<br>belongsTo RefAttGradeType → AttGradeTypes `att_grade_type_id`<br>belongsTo RefPayrollGroup → PayrollGroups `payroll_group_id` |
| `pregnancies` | `id` | belongsTo Employees `employee_id` |
| `processes` | `id` | belongsTo Users `user_id` |
| `provinces` | `id` | belongsTo Countries `country_id`<br>hasMany Districts `province_id` |
| `reason_resigns` | `id` | — |
| `regions` | `id` | — |
| `religions` | `id` | — |
| `rewards` | `id` | belongsTo Employees `employee_id`<br>belongsTo RewardTypes `reward_type_id` |
| `reward_types` | `id` | — |
| `role_permissions` | `[role_id, permission_id]` | belongsTo Roles `role_id`<br>belongsTo Permissions `permission_id` |
| `roles` | `id` | hasMany RolePermissions `role_id`<br>hasMany UserRoles `role_id` |
| `rosters` | `id` | belongsTo Employee → Employees `employee_id` |
| `salary_rank_details` | `id` | belongsTo SalaryRanks `salary_rank_id` |
| `salary_ranks` | `id` | hasMany SalaryRankDetails `salary_rank_id` |
| `shift_overtimes` | `id` | belongsTo Shifts `shift_id` |
| `shifts` | `id` | hasMany Workdays `shift_id` |
| `user_permissions` | `[user_id, permission_id]` | belongsTo Users `user_id`<br>belongsTo Permissions `permission_id` |
| `user_roles` | `[user_id, role_id]` | belongsTo Users `user_id`<br>belongsTo Roles `role_id` |
| `users` | `id` | hasMany UserRoles `user_id`<br>belongsToMany Roles `user_id` qua `user_roles` đích `role_id` |
| `wards` | `id` | belongsTo Districts `district_id` |
| `workdays` | `id` | belongsTo Employees `employee_id`<br>belongsTo Shifts `shift_id` |
| `work_histories` | `id` | belongsTo Employees `employee_id`<br>belongsTo AttGradeTypes `att_grade_type_id`<br>hasMany Attendances `work_history_id` |

## Các chênh lệch xác minh từ dump

- **Cột ngoài bảng bằng chứng trước.** Có 141 cột của 77 bảng ORM trước đây chưa được liệt kê trong registry field Phase 1, gồm audit/default ở nhiều danh mục và các field riêng của nhóm trực. Bảng companies bổ sung 21 cột. Một số thuộc tính ORM là association chứ không phải cột. Bốn Table/Entity DutyTypes, DutyPolicies, DutyCreditRules, DutyDailyAdjustments chia sẻ khai báo status/approved_by/approved_at nhưng những cột đó vắng trong các bảng vật lý tương ứng. [Bằng chứng từng bảng](database-schema-evidence.md)
- **Tổ chức và địa giới.** OrgStructures.company_id có index, companies.id là INT UNSIGNED. Companies có insurance_unit_id, đích liên kết chưa xác minh. Departments và Currencies vắng trong dump. Bảng địa giới có cột name và khóa theo cấp cha, cần giữ đường fallback name/code đã có của OptionService khi danh mục yêu cầu tên khác. [Companies](database-schema-evidence.md#companies) · [Options](../../../hrm/src/Service/OptionService.php#L172)
- **Nhân viên và hợp đồng.** Employees có 116 cột và chỉ có PK, code không unique vật lý. Nhiều quan hệ nghiệp vụ tham chiếu employees bằng INT UNSIGNED trong khi employees.id là INT signed. Contracts có index thường contract_no, không có unique vật lý. Kiểm dữ liệu cũ và concurrency trước quy tắc unique mới. [Employees](database-schema-evidence.md#employees) · [Contracts](database-schema-evidence.md#contracts)
- **Công và trực.** Workdays, AttendanceLogs, Attendances và AttendanceItems giữ các khóa và độ chính xác nguồn. Workdays dùng is_deleted NULL DEFAULT NULL, các bảng log/header/item dùng nullable DEFAULT 0. Trực có DATE ở ngày trực/nghỉ và TIME ở các khung giờ policy. Snapshot công trực dùng DECIMAL(6,2) cho base/target và DECIMAL(7,2) cho điều chỉnh. [Index](database-index-review.md) · [Từ điển](../database/data-dictionary.md)

## Phương án tích hợp database

1. Giữ schema và dữ liệu trong `hrm`. Xác minh đúng local, driver, DB user chỉ đọc, phiên bản, SQL mode và timezone. Đối chiếu metadata với snapshot và ghi các object runtime khác nếu có. [Checklist](database-reuse-checklist.md)
2. Xác minh dữ liệu Core, ID và quyền hiện có, hợp đồng kiểu, 0/null, audit và liên kết nhân viên. Giữ định danh, dữ liệu và grants tại chỗ. Gắn NEEDS_APPROVAL cho mọi patch được đề xuất.
3. Chuẩn bị backup, phục hồi thử và test riêng từ fixture phù hợp. So song song cột/khóa, trạng thái, ID, scope, audit, quyền, rollback và dữ liệu công Workday → Attendance. Chốt ứng dụng ghi cho từng luồng trước cutover. [Hướng dẫn database](database-migration-guide.md)

Kế hoạch phase và tiêu chí vào/ra được ghi ở [migration-plan.md](migration-plan.md). Các phụ thuộc theo luồng ở [module-dependencies.md](module-dependencies.md).
