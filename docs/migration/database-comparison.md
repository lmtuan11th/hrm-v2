# Phase 1 — So sánh database

## Nguồn và độ tin cậy

| Nguồn | Kết quả |
| --- | --- |
| HRM cũ `data/update.sql` | DDL cho 5 bảng Core và ví dụ seed quyền LeaveDays có role ID cố định. File không cung cấp DDL `user_permissions` hoặc bảng nghiệp vụ. |
| HRM cũ `tests/schema.sql`, `config/schema/`, `tests/Fixture/` | Test schema chỉ có comment. Config schema là ví dụ session/i18n. Fixture và ORM có thể dùng để đối chiếu tên/ứng xử, chưa đủ để xác nhận kiểu, default, index hoặc FK của DB đang dùng. Chưa thấy migrations nghiệp vụ trong worktree. |
| Starter và HRM V2 `data/` | Cùng DDL 6 bảng Core, seed Core, DDL DemoCategories và seed quyền DemoCategories. `demo_categories` là bảng mẫu độc lập. |
| Database thực | Chưa có DDL đầy đủ hoặc snapshot schema độc lập. Chưa kiểm engine/version, row count, orphan, định dạng audit, khóa, collation từng cột, vòng đời dữ liệu hay tiến độ nhập log. |

Nguồn [DDL HRM cũ](../../../hrm/data/update.sql) · [test schema cũ](../../../hrm/tests/schema.sql) · [DDL Core đích](../../data/starter_system.sql) · [DDL DemoCategories](../../data/demo_categories.sql).

Hồ sơ [cột và bằng chứng từng bảng](database-schema-evidence.md) ghi tên cột, hợp đồng PHP, associations, audit và hướng giữ/chuyển cho 77 mục ORM. Năm bảng ORM nguồn có DDL trong repo. 72 bảng còn thiếu kiểu vật lý, default, nullable, unique/index và FK đã xác minh. Hai DDL mẫu hạ tầng session/i18n nằm ngoài 77 mục. Cần export schema-only từ môi trường nguồn được duyệt, gồm ba alias chưa xác định bảng thực.

## System Core đối chiếu theo DDL

| Bảng | Kết quả xác minh | Đề xuất map |
| --- | --- | --- |
| `users` | Cùng `BIGINT UNSIGNED` ID, unique username/email, index active và các cột username/password/email/full_name/is_active/last_login/created/modified. Cũ có thêm `employee_id BIGINT UNSIGNED NULL`, unique `uq_users_employee`, DDL cũ không ghi FK sang Employees. | Cần đặc tả bổ sung cột/liên kết ở V2. Đối chiếu ID và kiểu cột Employees, tài khoản không gắn hồ sơ, hồ sơ đã xóa và orphan trước khi quyết định FK. |
| `roles` | DDL trùng, unique code, có active. | Đối chiếu theo code và active. Bảo toàn tài khoản quản trị hợp lệ. Xử lý ID trùng qua mapping đã duyệt. |
| `permissions` | DDL trùng, unique code và index module. | Đối chiếu code, ngữ nghĩa action và seed Starter. Ghi mapping cũ–mới và ghi nhận quyền chưa dùng. |
| `user_roles` | Cùng PK ghép `(user_id, role_id)`, index role và 2 FK cascade theo DDL hai bên. | Nhập sau hai bảng cha, đối chiếu khả năng đăng nhập/role hữu hiệu. |
| `role_permissions` | Cùng PK ghép `(role_id, permission_id)`, index permission và 2 FK cascade theo DDL hai bên. | Nhập sau role/permission, tránh gán theo role ID cứng từ SQL cũ. |
| `user_permissions` | Đích có PK ghép `(user_id, permission_id)`, index permission, hai FK cascade, `is_allowed` NOT NULL, created/modified nullable. Cũ có Table/Entity với PK ghép, `is_allowed` và logic override, thiếu DDL. | Xuất DDL, kiểm giá trị, giữ đủ allow/deny. Không có dòng override thì kế thừa. |
| `demo_categories` | Mẫu đích có ID INT, code VARCHAR(45) unique trên toàn bảng, index visible/order và actor BIGINT. | Dùng làm mẫu kỹ thuật. Dùng schema Ethnics đã xác minh. Validator nguồn giới hạn code 32, cho phép `order_no` rỗng, và ORM nguồn không khai báo `is_active`. Xác minh DDL trước khi áp dụng field/default của DemoCategories. |

DDL Core hai bên dùng InnoDB/utf8mb4_unicode_ci ở các bảng cùng có. Không suy rộng quy ước này sang bảng nghiệp vụ. Audit Employees dùng `date_create/date_update` và Entity có các trường người tạo/cập nhật. Nhiều bảng nghiệp vụ dùng `created/modified` và `created_by/modified_by`, nơi tính công truyền actor dạng chuỗi. So sánh mỗi cột audit với kiểu và ngữ nghĩa nguồn, gồm ID user, ID employee, mã người dùng hoặc giá trị hệ thống nếu có. Một số luồng đọc `is_deleted=0`, trong khi option/service tính công nhận cả null. Giữ ba trạng thái dữ liệu gốc cho đến khi duyệt chuẩn hóa.

### Bàn giao liên kết Users–Employees sau Foundation

Users V2 quản lý thông tin đăng nhập, reset mật khẩu, trạng thái và vai trò. Employees quản lý hồ sơ nhân sự. Users V1 có cột `employee_id` nullable unique theo DDL và payload có dấu vết field này, trong khi Entity chặn mass assignment. EmployeesTable V1 có hasOne Users qua `employee_id`. V2 giữ Users/Policy/DDL của Starter. Phase 3 thu DDL nguồn, đối soát kiểu/ID, duplicate/orphan, tài khoản nhiều vai trò và hồ sơ đã xóa. Nếu chốt dùng liên kết, duyệt nullable, unique, FK và hành vi xóa/tái liên kết cùng quyền theo bản ghi trước khi viết schema hoặc nhập. [Users V1](../../../hrm/src/Controller/UsersController.php) · [Entity V1](../../../hrm/src/Model/Entity/User.php) · [EmployeesTable V1](../../../hrm/src/Model/Table/EmployeesTable.php) · [Users V2](../../src/Controller/UsersController.php) · [Review Foundation](phase-02-foundation-review.md)

## Các quan hệ nghiệp vụ trọng yếu

| Cụm | Column và quan hệ trong mã | Cần kiểm schema thực |
| --- | --- | --- |
| Employees và tổ chức | `employees.id/code` định danh hồ sơ. Employees tự tham chiếu quản lý qua `direct_supervisor_id/senior_manager_id` và liên kết tổ chức, vị trí, chức danh cùng các danh mục hồ sơ. Hai chuỗi `temporary_*` và `permanent_*` theo country→province→district→ward. Cây OrgStructures dùng `parent_id`. `work_histories.employee_id/org_structure_id/date_effective` được dùng để chọn tổ chức lịch sử. | FK thực, sentinel cho root, orphan/chu trình, thay đổi địa giới, trùng mã/xử lý dòng đã xóa và ngày hiệu lực. |
| Hợp đồng và phụ lục | `contracts.employee_id,employee_signed_id,contract_type_id,work_history_id,salary_rank_id,salary_rank_detail_id`. `appendix_contracts.contract_id,employee_id,appendix_contract_type_id` và quan hệ liên quan. Controller kiểm lịch sử thuộc nhân viên, bậc thuộc ngạch. `salary_currency_id/ins_sal_currency_id/allowance_currency_id*` có ở Entity. | Kiểu tiền, độ chính xác, nguồn Currencies, khóa số hợp đồng và rule uniqueness có tính xóa mềm. Kiểm phụ lục lệch nhân viên/cha, điều kiện xóa và giao dịch đồng thời. |
| LeaveDays và Overtimes | Cùng nhân viên, current/next approver trỏ Employees trong Table. Nghỉ dùng `leave_type_id,date_start,date_end,duration_type,status`. OT dùng `shift_id,work_date,approved_hours,status` và `overtime_type_id1..4/register_hours1..4` ở controller/engine. | Precision giờ, timestamp, trạng thái/enum và liên kết log/hồ sơ duyệt nếu có. |
| Lịch/ca/phương thức | `rosters.employee_id/date_start/date_end/roster_type` và 7 cột `{weekday}_shift_id`. `org_rosters.org_structure_id/date_effective` và 14 cột `{weekday}_shift_id{1,2}`. `shifts` có mốc giờ, break/đêm và cửa sổ quẹt. `att_grades.employee_id/att_grade_type_id/date_effective` gắn phương thức theo hiệu lực. Kiểu phương thức có bốn tham chiếu LeaveTypes, mốc kỳ và công thức. | Tên/kiểu cột từng ô, nullable/thời gian rỗng, time vs datetime, index theo nhân viên/đơn vị/ngày và ràng buộc trùng. |
| Log/Workday | `attendance_logs.employee_id,time_log,card_code,machine_no,location,log_type,status_type,miss_scan_reason_id`. `workdays.employee_id,shift_id,work_date,status` (Machine/Manual), mốc vào/ra và số liệu phân tích. | Cách sinh ID log, độ chính xác/múi giờ, khóa chống trùng thật, lịch sử gắn thẻ, index truy vấn và chồng ca qua tháng. Ý nghĩa `miss_scan_reason_id` chưa có association riêng tại Table. |
| Bảng công | Header có `attendances.employee_id,work_history_id,attendance_month` và chi tiết có `attendance_items.attendance_id,shift_id,attendance_date`. Engine lưu nhiều cột bucket leave/OT và các số thực. | Một header hiển thị theo nhân viên/tháng ở hành vi ứng dụng. Xác minh unique DB tương thích lịch sử xóa mềm. Giữ scale/NULL cho công chuẩn, công thực, công hưởng lương và cột bucket. |
| Trực/nghỉ bù | Trực có `employee_duties.employee_id,duty_policy_id,duty_type_id,duty_date` và nghỉ bù có `duty_rests.employee_duty_id,employee_id,rest_date`. Quy tắc gắn policy qua `duty_credit_rules.duty_policy_id`. Policy dùng đơn vị và kiểu phương thức công. `duty_daily_adjustments` liên kết các nguồn và header qua logic lưu snapshot. | Khóa định danh nghiệp vụ, unique để tái sử dụng dòng soft-deleted, lịch hiệu lực, snapshot đã xóa/ghi lại và ràng buộc với header. |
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

## Phương án chuyển database

1. Lấy export **schema-only** có ủy quyền từ nguồn đúng môi trường, gồm tables, indexes, FK, views/triggers/procedures nếu có, phiên bản máy chủ, timezone/SQL mode. Nhận snapshot nghiệp vụ đã khử định danh riêng để profile số dòng, null/default, trùng tự nhiên, orphan và dải ID. Không chứa dữ liệu khách hàng trong Git.
2. Dựng ma trận nguồn–đích từng cột theo DDL thật. Ghi khác biệt precision/charset/default, bảng tham chiếu runtime, điều kiện xóa và cách map actor. Ưu tiên giữ PK/ID nghiệp vụ và mã, chỉ tạo mapping khi trùng hoặc cần đổi có phê duyệt. Soát độ rộng kiểu PHP/JSON/JS cho ID lớn và cài lại giá trị auto-increment sau nhập.
3. Chuẩn bị script versioned cho DB riêng đề xuất `hrm_v2_dev`. Dùng baseline Starter, script phần mở rộng liên kết Users–Employees đã duyệt, DDL HRM và seed quyền HRM tách khỏi seed/gán role. Có kế hoạch rollback bằng snapshot DB đích. Ghi xử lý dữ liệu lỗi và bằng chứng đối soát. Trình duyệt trước lần chạy đầu.
4. Bắt đầu nhập danh mục và Core identity đã thống nhất ID → cây tổ chức/nhân viên và các khóa tự tham chiếu → liên kết Users–Employees và lịch sử → hợp đồng/phụ lục/hồ sơ → cấu hình & dữ liệu chấm công → log và lịch sử Workdays/header/items/snapshot. Với vòng phụ thuộc đã xác minh, xử lý bằng tải staging và cập nhật tham chiếu theo hai lượt trong hợp đồng đã duyệt. ID nhân viên, user, role và permission map riêng.
5. Đối chiếu theo bảng và khóa nghiệp vụ, gồm số dòng tổng/còn hiệu lực/đã xóa, checksum trường chuẩn hóa, unmatched/orphan, code trùng sau collation, lịch sử và tệp, quyền hữu hiệu, số liệu từng nhân viên/ngày/tháng. Tái chạy batch kiểm dữ liệu trùng/thiếu và ghi nhận chênh lệch ở bảng lỗi được duyệt.
6. Với kết quả công lịch sử, mặc định đề xuất bảo toàn dữ liệu đã nhập và lưu bộ số liệu tham chiếu. Tính lại trên bản thử nghiệm theo log/Workdays đã đối chiếu. Chốt quyết định ghi lại và cách xử lý bản Manual, phiên chốt công và snapshot sau khi nghiệp vụ duyệt. Chốt runbook cutover, mốc dừng ghi, nhập delta hoặc snapshot cuối và diễn tập rollback trước triển khai.

Kế hoạch phase và tiêu chí vào/ra được ghi ở [migration-plan.md](migration-plan.md). Các phụ thuộc theo luồng ở [module-dependencies.md](module-dependencies.md).
