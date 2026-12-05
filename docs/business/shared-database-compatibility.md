# Phase 16.4 — Shared database compatibility V1/V2

V2 baseline 66693f0, V1 a762abf, Starter v1.0.0. Phạm vi V2 gồm 77 bảng. Có 67 mục CONDITIONALLY_COMPATIBLE dựa trên DDL và đường đọc/ghi source, 13 mục NOT_VERIFIED trong 80 mục kiểm kê, gồm 3 bảng ngoài phạm vi đã xác minh. Zero COMPATIBLE toàn phần và zero INCOMPATIBLE được chứng minh bằng kiểm thử chéo. Các kết luận có điều kiện cần xác minh metadata và dataset độc lập.

## Persistence và rollback

| Workflow | Phạm vi transaction và giữ dữ liệu | Rủi ro dùng chung |
| --- | --- | --- |
| Employees và WorkHistories | Employee lock theo id trong transactional, patch allowlist với associated=[] và audit legacy. WorkHistory reader giữ context. | Không sinh lịch sử tự động. Thay giá trị gốc hoặc archive không xác nhận được V1/V2 đã chốt cùng thời điểm |
| Contracts và AppendixContracts | Scope parent/id. Khóa chung contract gốc cho ghi phụ lục và archive parent. Chuẩn hóa amount chuỗi, giữ field thiếu, lịch sử/currency đã gắn. Số hợp đồng dùng MySQL named lock theo schema | V1 thiếu named lock tương ứng trong Controller. Unique vật lý cho contract_no vắng khỏi snapshot. Không thể coi application check là rào chắn cross-writer |
| Rosters và OrgRosters | Lưu với HRM rules, khóa row/parent, allowlist và transactional. Áp cột tuần/ca theo DDL | Hồi tố ngày hiệu lực, overlap và tie bị thay đổi từ writer khác |
| Workdays | Khóa Employee đang active, generate và archive Machine theo người/tháng trong cùng transaction, giữ Manual. Dừng khi save lỗi | Không có physical unique key employee/date, cho phép nhiều ca. Cần kiểm InnoDB, stale input và quy tắc một writer |
| Attendances | Cùng transaction theo Employee, assertReplaceable và guard, archive item/header theo exact old IDs, save header/items và snapshot. Verify recheck Workdays và nguồn duty | Header identity thay khi replace · V1 không cùng guard, thiếu khóa kỳ và provenance. Chưa xác nhận lock/isolation hai tiến trình |
| Users, Roles, Permissions | Users thay role theo user_id và mã role, roll back khi lỗi. Roles và Permissions bulk delete/insert pivot trong transaction khóa row. Các FK snapshot bảo vệ hai pivot | Role/grant scope và deadlocks cần kiểm MySQL, không sửa rule cấp quyền từ audit tĩnh |

Các transaction của module chính được kiểm source, rollback đã có fixture offline Phase 16.2 và suite 16.4. V1/V2 cross-read live và cross-write InnoDB còn NOT_TESTED. P16-02, P16-03, P16-04, P16-05, P16-08, P16-09, P16-12 và P16-27 là điều kiện liên quan. [SQL audit](../../data/audit/README.md) · [Findings](../testing/database-integrity-findings.md).

## Compatibility theo bảng/module

| Bảng | Nhóm | V1 | V2 | Trạng thái | Điều kiện |
| --- | --- | --- | --- | --- | --- |
| `app_contract_types` | CONTRACT_DATA | AppContractTypes | AppContractTypes | CONDITIONALLY_COMPATIBLE | Giữ amounts dạng chuỗi, effective date, tiền tệ và parent. V2 named lock contract_no cần one-writer/DB proof. |
| `appendix_contracts` | CONTRACT_DATA | AppendixContracts | AppendixContracts | CONDITIONALLY_COMPATIBLE | Giữ amounts dạng chuỗi, effective date, tiền tệ và parent. V2 named lock contract_no cần one-writer/DB proof. |
| `att_grade_types` | ATTENDANCE_CONFIGURATION | AttGradeTypes | AttGradeTypes | CONDITIONALLY_COMPATIBLE | Giữ dropdown/enum, TIME ca qua ngày, cycle và biến hiệu lực. Hai writer phải theo cùng lock contract. |
| `att_grades` | ATTENDANCE_CONFIGURATION | AttGrades | AttGrades | CONDITIONALLY_COMPATIBLE | Giữ dropdown/enum, TIME ca qua ngày, cycle và biến hiệu lực. Hai writer phải theo cùng lock contract. |
| `attendance_items` | ATTENDANCE_RESULT | AttendanceItems | AttendanceItems | NOT_VERIFIED | Đọc theo stage và kỳ. Replace V1 đổi ID, V2 giữ guards và policy provenance/kỳ chốt còn mở. |
| `attendance_logs` | ATTENDANCE_TRANSACTION | AttendanceLogs | AttendanceLogs | NOT_VERIFIED | Giữ field status, slot, ngày/giờ và audit actor. Source logs và replay chưa xác minh. |
| `attendances` | ATTENDANCE_RESULT | Attendances | Attendances | NOT_VERIFIED | Đọc theo stage và kỳ. Replace V1 đổi ID, V2 giữ guards và policy provenance/kỳ chốt còn mở. |
| `banks` | MASTER_DATA | Banks | Banks | CONDITIONALLY_COMPATIBLE | Giữ chuỗi code/actor và quy tắc unique theo từng bảng. Kiểm collation, flag NULL, lookup và khóa delete. |
| `business_trip_costs` | LOOKUP_ONLY | BusinessTripCosts | Reader / guard | CONDITIONALLY_COMPATIBLE | Đọc lookup hoặc input gián tiếp, không có workflow ghi V2 đã duyệt. |
| `business_trip_employees` | LOOKUP_ONLY | BusinessTripEmployees | Reader / guard | CONDITIONALLY_COMPATIBLE | Đọc lookup hoặc input gián tiếp, không có workflow ghi V2 đã duyệt. |
| `business_trips` | LOOKUP_ONLY | BusinessTrips | Reader / guard | CONDITIONALLY_COMPATIBLE | Đọc lookup hoặc input gián tiếp, không có workflow ghi V2 đã duyệt. |
| `candidates` | FUTURE_MODULE | Candidates | Reader / guard | NOT_VERIFIED | Chỉ ghi nhận consumer hiện hành. Chức năng ghi chưa có đặc tả. |
| `companies` | LOOKUP_ONLY | — | Reader / guard | CONDITIONALLY_COMPATIBLE | Đọc lookup hoặc input gián tiếp, không có workflow ghi V2 đã duyệt. |
| `contract_types` | CONTRACT_DATA | ContractTypes | ContractTypes | CONDITIONALLY_COMPATIBLE | Giữ amounts dạng chuỗi, effective date, tiền tệ và parent. V2 named lock contract_no cần one-writer/DB proof. |
| `contracts` | CONTRACT_DATA | Contracts | Contracts | CONDITIONALLY_COMPATIBLE | Giữ amounts dạng chuỗi, effective date, tiền tệ và parent. V2 named lock contract_no cần one-writer/DB proof. |
| `cost_centers` | LOOKUP_ONLY | CostCenters | Reader / guard | CONDITIONALLY_COMPATIBLE | Đọc lookup hoặc input gián tiếp, không có workflow ghi V2 đã duyệt. |
| `countries` | LOOKUP_ONLY | Countries | Reader / guard | CONDITIONALLY_COMPATIBLE | Đọc lookup hoặc input gián tiếp, không có workflow ghi V2 đã duyệt. |
| `demo_categories` | SYSTEM_CORE | — | DemoCategories | NOT_VERIFIED | Core IDs và pivot theo khóa hiện có. Kiểm grants, roles, liên kết Users–Employees và cùng transaction khi rebuild pivot. |
| `discipline_types` | MASTER_DATA | DisciplineTypes | DisciplineTypes | CONDITIONALLY_COMPATIBLE | Giữ chuỗi code/actor và quy tắc unique theo từng bảng. Kiểm collation, flag NULL, lookup và khóa delete. |
| `disciplines` | EMPLOYEE_DATA | Disciplines | Disciplines | CONDITIONALLY_COMPATIBLE | Preserve ID, string tài khoản/card, lịch sử và actor. Kiểm quy tắc truy cập hồ sơ ở 16.5. |
| `districts` | LOOKUP_ONLY | Districts | Reader / guard | CONDITIONALLY_COMPATIBLE | Đọc lookup hoặc input gián tiếp, không có workflow ghi V2 đã duyệt. |
| `document_requests` | EMPLOYEE_DATA | DocumentRequests | DocumentRequests | CONDITIONALLY_COMPATIBLE | Preserve ID, string tài khoản/card, lịch sử và actor. Kiểm quy tắc truy cập hồ sơ ở 16.5. |
| `documents` | LEGACY_TABLE | Documents | — | NOT_VERIFIED | Chưa có bằng chứng về workflow V2 trong phạm vi hiện tại. |
| `duty_credit_rules` | ATTENDANCE_TRANSACTION | DutyCreditRules | DutyCreditRules | CONDITIONALLY_COMPATIBLE | Giữ field status, slot, ngày/giờ và audit actor. Source logs và replay chưa xác minh. |
| `duty_daily_adjustments` | ATTENDANCE_TRANSACTION | DutyDailyAdjustments | DutyDailyAdjustments | NOT_VERIFIED | Giữ field status, slot, ngày/giờ và audit actor. Source logs và replay chưa xác minh. |
| `duty_policies` | ATTENDANCE_TRANSACTION | DutyPolicies | DutyPolicies | CONDITIONALLY_COMPATIBLE | Giữ field status, slot, ngày/giờ và audit actor. Source logs và replay chưa xác minh. |
| `duty_rests` | ATTENDANCE_TRANSACTION | DutyRests | DutyRests | CONDITIONALLY_COMPATIBLE | Giữ field status, slot, ngày/giờ và audit actor. Source logs và replay chưa xác minh. |
| `duty_types` | ATTENDANCE_TRANSACTION | DutyTypes | DutyTypes | CONDITIONALLY_COMPATIBLE | Giữ field status, slot, ngày/giờ và audit actor. Source logs và replay chưa xác minh. |
| `educations` | MASTER_DATA | Educations | Educations | CONDITIONALLY_COMPATIBLE | Giữ chuỗi code/actor và quy tắc unique theo từng bảng. Kiểm collation, flag NULL, lookup và khóa delete. |
| `employee_bank_accounts` | EMPLOYEE_DATA | EmployeeBankAccounts | EmployeeBankAccounts | CONDITIONALLY_COMPATIBLE | Preserve ID, string tài khoản/card, lịch sử và actor. Kiểm quy tắc truy cập hồ sơ ở 16.5. |
| `employee_certificates` | EMPLOYEE_DATA | EmployeeCertificates | EmployeeCertificates | CONDITIONALLY_COMPATIBLE | Preserve ID, string tài khoản/card, lịch sử và actor. Kiểm quy tắc truy cập hồ sơ ở 16.5. |
| `employee_document_requests` | EMPLOYEE_DATA | EmployeeDocumentRequests | EmployeeDocumentRequests | CONDITIONALLY_COMPATIBLE | Preserve ID, string tài khoản/card, lịch sử và actor. Kiểm quy tắc truy cập hồ sơ ở 16.5. |
| `employee_duties` | ATTENDANCE_TRANSACTION | EmployeeDuties | EmployeeDuties | CONDITIONALLY_COMPATIBLE | Giữ field status, slot, ngày/giờ và audit actor. Source logs và replay chưa xác minh. |
| `employee_groups` | MASTER_DATA | EmployeeGroups | EmployeeGroups | CONDITIONALLY_COMPATIBLE | Giữ chuỗi code/actor và quy tắc unique theo từng bảng. Kiểm collation, flag NULL, lookup và khóa delete. |
| `employee_levels` | MASTER_DATA | EmployeeLevels | EmployeeLevels | CONDITIONALLY_COMPATIBLE | Giữ chuỗi code/actor và quy tắc unique theo từng bảng. Kiểm collation, flag NULL, lookup và khóa delete. |
| `employee_qualifications` | EMPLOYEE_DATA | EmployeeQualifications | EmployeeQualifications | CONDITIONALLY_COMPATIBLE | Preserve ID, string tài khoản/card, lịch sử và actor. Kiểm quy tắc truy cập hồ sơ ở 16.5. |
| `employee_types` | MASTER_DATA | EmployeeTypes | EmployeeTypes | CONDITIONALLY_COMPATIBLE | Giữ chuỗi code/actor và quy tắc unique theo từng bảng. Kiểm collation, flag NULL, lookup và khóa delete. |
| `employees` | EMPLOYEE_DATA | Employees | Employees | CONDITIONALLY_COMPATIBLE | Preserve ID, string tài khoản/card, lịch sử và actor. Kiểm quy tắc truy cập hồ sơ ở 16.5. |
| `ethnics` | MASTER_DATA | Ethnics | Ethnics | CONDITIONALLY_COMPATIBLE | Giữ chuỗi code/actor và quy tắc unique theo từng bảng. Kiểm collation, flag NULL, lookup và khóa delete. |
| `fault_types` | MASTER_DATA | FaultTypes | FaultTypes | CONDITIONALLY_COMPATIBLE | Giữ chuỗi code/actor và quy tắc unique theo từng bảng. Kiểm collation, flag NULL, lookup và khóa delete. |
| `graduations` | MASTER_DATA | Graduations | Graduations | CONDITIONALLY_COMPATIBLE | Giữ chuỗi code/actor và quy tắc unique theo từng bảng. Kiểm collation, flag NULL, lookup và khóa delete. |
| `holidays` | LOOKUP_ONLY | Holidays | Reader / guard | CONDITIONALLY_COMPATIBLE | Đọc lookup hoặc input gián tiếp, không có workflow ghi V2 đã duyệt. |
| `job_titles` | ORGANIZATION_DATA | JobTitles | JobTitles | CONDITIONALLY_COMPATIBLE | Cây đơn vị, cấp/parent và khóa V2 cần đối chiếu thay đổi đồng thời từ V1. Không reparent lịch sử. |
| `labor_forms` | MASTER_DATA | LaborForms | LaborForms | CONDITIONALLY_COMPATIBLE | Giữ chuỗi code/actor và quy tắc unique theo từng bảng. Kiểm collation, flag NULL, lookup và khóa delete. |
| `labor_types` | MASTER_DATA | LaborTypes | LaborTypes | CONDITIONALLY_COMPATIBLE | Giữ chuỗi code/actor và quy tắc unique theo từng bảng. Kiểm collation, flag NULL, lookup và khóa delete. |
| `leave_days` | ATTENDANCE_TRANSACTION | LeaveDays | LeaveDays | CONDITIONALLY_COMPATIBLE | Giữ field status, slot, ngày/giờ và audit actor. Source logs và replay chưa xác minh. |
| `leave_types` | ATTENDANCE_TRANSACTION | LeaveTypes | LeaveTypes | CONDITIONALLY_COMPATIBLE | Giữ field status, slot, ngày/giờ và audit actor. Source logs và replay chưa xác minh. |
| `locations` | LOOKUP_ONLY | Locations | Reader / guard | CONDITIONALLY_COMPATIBLE | Đọc lookup hoặc input gián tiếp, không có workflow ghi V2 đã duyệt. |
| `maternities` | ATTENDANCE_TRANSACTION | Maternities | Reader / guard | CONDITIONALLY_COMPATIBLE | Giữ field status, slot, ngày/giờ và audit actor. Source logs và replay chưa xác minh. |
| `nationalities` | LOOKUP_ONLY | Nationalities | Reader / guard | CONDITIONALLY_COMPATIBLE | Đọc lookup hoặc input gián tiếp, không có workflow ghi V2 đã duyệt. |
| `org_rosters` | ATTENDANCE_CONFIGURATION | OrgRosters | OrgRosters | CONDITIONALLY_COMPATIBLE | Giữ dropdown/enum, TIME ca qua ngày, cycle và biến hiệu lực. Hai writer phải theo cùng lock contract. |
| `org_structures` | ORGANIZATION_DATA | OrgStructures | OrgStructures | CONDITIONALLY_COMPATIBLE | Cây đơn vị, cấp/parent và khóa V2 cần đối chiếu thay đổi đồng thời từ V1. Không reparent lịch sử. |
| `overtime_types` | ATTENDANCE_TRANSACTION | OvertimeTypes | OvertimeTypes | CONDITIONALLY_COMPATIBLE | Giữ field status, slot, ngày/giờ và audit actor. Source logs và replay chưa xác minh. |
| `overtimes` | ATTENDANCE_TRANSACTION | Overtimes | Overtimes | CONDITIONALLY_COMPATIBLE | Giữ field status, slot, ngày/giờ và audit actor. Source logs và replay chưa xác minh. |
| `payroll_groups` | LOOKUP_ONLY | PayrollGroups | Reader / guard | NOT_VERIFIED | Đọc lookup hoặc input gián tiếp, không có workflow ghi V2 đã duyệt. |
| `payroll_tables` | LOOKUP_ONLY | PayrollTables | Reader / guard | NOT_VERIFIED | Đọc lookup hoặc input gián tiếp, không có workflow ghi V2 đã duyệt. |
| `permissions` | SYSTEM_CORE | Permissions | Permissions | CONDITIONALLY_COMPATIBLE | Core IDs và pivot theo khóa hiện có. Kiểm grants, roles, liên kết Users–Employees và cùng transaction khi rebuild pivot. |
| `positions` | ORGANIZATION_DATA | Positions | Positions | CONDITIONALLY_COMPATIBLE | Cây đơn vị, cấp/parent và khóa V2 cần đối chiếu thay đổi đồng thời từ V1. Không reparent lịch sử. |
| `pregnancies` | ATTENDANCE_TRANSACTION | Pregnancies | Reader / guard | CONDITIONALLY_COMPATIBLE | Giữ field status, slot, ngày/giờ và audit actor. Source logs và replay chưa xác minh. |
| `processes` | UNKNOWN_PURPOSE | Processes | — | NOT_VERIFIED | Nguồn V1 tham chiếu, cần chủ nghiệp vụ xác nhận. |
| `provinces` | LOOKUP_ONLY | Provinces | Reader / guard | CONDITIONALLY_COMPATIBLE | Đọc lookup hoặc input gián tiếp, không có workflow ghi V2 đã duyệt. |
| `reason_resigns` | MASTER_DATA | ReasonResigns | ReasonResigns | CONDITIONALLY_COMPATIBLE | Giữ chuỗi code/actor và quy tắc unique theo từng bảng. Kiểm collation, flag NULL, lookup và khóa delete. |
| `regions` | MASTER_DATA | Regions | Regions | CONDITIONALLY_COMPATIBLE | Giữ chuỗi code/actor và quy tắc unique theo từng bảng. Kiểm collation, flag NULL, lookup và khóa delete. |
| `religions` | MASTER_DATA | Religions | Religions | CONDITIONALLY_COMPATIBLE | Giữ chuỗi code/actor và quy tắc unique theo từng bảng. Kiểm collation, flag NULL, lookup và khóa delete. |
| `reward_types` | MASTER_DATA | RewardTypes | RewardTypes | CONDITIONALLY_COMPATIBLE | Giữ chuỗi code/actor và quy tắc unique theo từng bảng. Kiểm collation, flag NULL, lookup và khóa delete. |
| `rewards` | EMPLOYEE_DATA | Rewards | Rewards | CONDITIONALLY_COMPATIBLE | Preserve ID, string tài khoản/card, lịch sử và actor. Kiểm quy tắc truy cập hồ sơ ở 16.5. |
| `role_permissions` | SYSTEM_CORE | RolePermissions | RolePermissions | CONDITIONALLY_COMPATIBLE | Core IDs và pivot theo khóa hiện có. Kiểm grants, roles, liên kết Users–Employees và cùng transaction khi rebuild pivot. |
| `roles` | SYSTEM_CORE | Roles | Roles | CONDITIONALLY_COMPATIBLE | Core IDs và pivot theo khóa hiện có. Kiểm grants, roles, liên kết Users–Employees và cùng transaction khi rebuild pivot. |
| `rosters` | ATTENDANCE_CONFIGURATION | Rosters | Rosters | CONDITIONALLY_COMPATIBLE | Giữ dropdown/enum, TIME ca qua ngày, cycle và biến hiệu lực. Hai writer phải theo cùng lock contract. |
| `salary_rank_details` | FUTURE_MODULE | SalaryRankDetails | SalaryRankDetails | CONDITIONALLY_COMPATIBLE | Chỉ ghi nhận consumer hiện hành. Chức năng ghi chưa có đặc tả. |
| `salary_ranks` | FUTURE_MODULE | SalaryRanks | SalaryRanks | CONDITIONALLY_COMPATIBLE | Chỉ ghi nhận consumer hiện hành. Chức năng ghi chưa có đặc tả. |
| `shift_overtimes` | LEGACY_TABLE | ShiftOvertimes | — | NOT_VERIFIED | Chưa có bằng chứng về workflow V2 trong phạm vi hiện tại. |
| `shifts` | ATTENDANCE_CONFIGURATION | Shifts | Shifts | CONDITIONALLY_COMPATIBLE | Giữ dropdown/enum, TIME ca qua ngày, cycle và biến hiệu lực. Hai writer phải theo cùng lock contract. |
| `user_permissions` | SYSTEM_CORE | UserPermissions | UserPermissions | CONDITIONALLY_COMPATIBLE | Core IDs và pivot theo khóa hiện có. Kiểm grants, roles, liên kết Users–Employees và cùng transaction khi rebuild pivot. |
| `user_roles` | SYSTEM_CORE | UserRoles | UserRoles | CONDITIONALLY_COMPATIBLE | Core IDs và pivot theo khóa hiện có. Kiểm grants, roles, liên kết Users–Employees và cùng transaction khi rebuild pivot. |
| `users` | SYSTEM_CORE | Users | Users | CONDITIONALLY_COMPATIBLE | Core IDs và pivot theo khóa hiện có. Kiểm grants, roles, liên kết Users–Employees và cùng transaction khi rebuild pivot. |
| `wards` | LOOKUP_ONLY | Wards | Reader / guard | CONDITIONALLY_COMPATIBLE | Đọc lookup hoặc input gián tiếp, không có workflow ghi V2 đã duyệt. |
| `work_histories` | EMPLOYEE_DATA | WorkHistories | WorkHistories | CONDITIONALLY_COMPATIBLE | Preserve ID, string tài khoản/card, lịch sử và actor. Kiểm quy tắc truy cập hồ sơ ở 16.5. |
| `workdays` | ATTENDANCE_RESULT | Workdays | Workdays | NOT_VERIFIED | Đọc theo stage và kỳ. Replace V1 đổi ID, V2 giữ guards và policy provenance/kỳ chốt còn mở. |
| `currencies` | MASTER_DATA | — | Currencies | NOT_VERIFIED | Giữ chuỗi code/actor và quy tắc unique theo từng bảng. Kiểm collation, flag NULL, lookup và khóa delete. |
