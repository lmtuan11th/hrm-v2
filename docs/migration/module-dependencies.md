# Phase 1 — Phụ thuộc module

Mũi tên trong sơ đồ đi từ nguồn dữ liệu đến nơi sử dụng. Cột bằng chứng phân biệt quan hệ ORM, phụ thuộc runtime và phụ thuộc triển khai. Các FK xác minh theo DDL nằm trong [database-comparison.md](database-comparison.md).

## Luồng dữ liệu chấm công

```mermaid
flowchart LR
    ID[Employees và lịch sử công tác]
    CAL[Shifts và Rosters / OrgRosters]
    G[AttGrades / AttGradeTypes và LeaveTypes]
    RAW[AttendanceLogs]
    ABS[Đơn nghỉ, công tác, thai kỳ, thai sản và ngày lễ]
    OT[Overtimes đã duyệt]
    WA[WorkdayAnalysisService]
    WD[Workdays Machine và Manual]
    AC[AttendanceCalculationService]
    DUTY[Trực, nghỉ bù và quy tắc quy đổi]
    OUT[Attendances và AttendanceItems]
    SNAP[DutyDailyAdjustments]
    ID --> WA
    CAL --> WA
    G --> WA
    RAW --> WA
    ABS --> WA
    WA --> WD
    WD --> AC
    ID --> AC
    CAL --> AC
    G --> AC
    ABS --> AC
    OT --> AC
    DUTY -.->|opt-in| WA
    DUTY -.->|opt-in| AC
    AC --> OUT
    AC -.->|cùng transaction khi bật| SNAP
```

## Phụ thuộc theo nghiệp vụ

| Consumer | Điều kiện đầu vào và kiểu phụ thuộc | Hệ quả khi triển khai |
| --- | --- | --- |
| Users–Employees | Quan hệ ORM từ Employees hasOne Users, `users.employee_id` nullable unique theo DDL cũ, truyền trong JS/Controller cũ. | Core chạy trước. Chốt map identity và hồ sơ trước khi bật liên kết. Xác minh ID người dùng, nhân viên và scope chuyên trách riêng. |
| OptionService và API lookup | ORM/TableLocator cộng schema metadata. HRM có caller cho roles, địa giới, hồ sơ, hợp đồng, các danh mục và employee lookup. Một phần bảng có Table riêng, phần khác chỉ là alias. | Đặc tả allowlist theo consumer, có kiểm parent, quyền và giới hạn. Catalog thiếu phải được phát hiện trong nghiệm thu trước khi bật form cần catalog. |
| Employees | Form dùng Ethnics, OrgStructures, Locations, Positions → JobTitles, Graduations → Educations, danh mục lao động/nhóm/cấp/loại/tôn giáo/quốc tịch/nghỉ việc, CostCenters, PayrollGroups/PayrollTables và AttGradeTypes. ORM nguồn có hai chuỗi địa chỉ, self-reference quản lý và liên kết ứng viên. | Nạp danh mục theo quan hệ đã xác minh. Phân biệt current profile với lịch sử. Chốt lookup AttGradeTypes sớm nếu bắt buộc cho form Employees. Self-reference dùng thứ tự nạp phù hợp hoặc hai lượt theo DDL được duyệt. |
| WorkHistories | Nhân viên và tham chiếu OrgStructures theo `date_effective` ở runtime. ORM còn gồm AttGradeTypes và các association ngược. | Cần nguồn và lịch sử thực trước khi bật lựa chọn theo nhân viên hoặc fallback lịch đơn vị. |
| Contracts | Employees (chủ thể/người ký), WorkHistories cùng nhân viên, ContractTypes, SalaryRanks → SalaryRankDetails, Currencies theo option/field. | V2 có lookup bậc/lịch sử và currency theo từng khoản. Dữ liệu runtime và crosswalk GUID/ID cần đối soát theo Phase 8.9. |
| AppendixContracts | Contracts → AppendixContracts qua `contract_id`. Khi tạo phụ lục lấy nhân viên và mặc định lịch sử từ cha. Các tham chiếu khác gồm AppContractTypes, người ký và ngạch/bậc. | Chuyển cùng use case Contracts, nhập cha trước con, khóa/transaction cho tạo–xóa cạnh tranh. |
| EmployeeDocumentRequests | Employees + DocumentRequests (loại yêu cầu) theo ORM/service. | Chốt quyền hồ sơ và danh mục loại yêu cầu trước khi bật API. |
| EmployeeQualifications, EmployeeCertificates, EmployeeBankAccounts | Employees. Qualifications dùng Graduations, BankAccounts dùng Banks qua hai khóa, Certificates kiểm thời hạn. | Nạp danh mục và map employee trước hồ sơ. Kiểm quyền field chứng chỉ và tài khoản. |
| Rewards, Disciplines | Employees chủ thể/người ký, RewardTypes hoặc DisciplineTypes/FaultTypes và tệp đính kèm. | Nạp danh mục trước hồ sơ, đối chiếu quản lý tệp và quyền tải. |
| LeaveDays / Overtimes | Employees và các lookup liên quan theo ORM/runtime, gồm người duyệt kiểu Employee. LeaveDays dùng LeaveTypes. OT dùng shift và OvertimeTypes (4 vị trí). | Giữ payload/trạng thái, xử lý danh mục đã xóa ở dữ liệu lịch sử và chốt scope duyệt. |
| AttGradeTypes / AttGrades | Bốn tham chiếu LeaveTypes từ kiểu phương thức. AttGrades gắn Employees, AttGradeTypes tại ngày hiệu lực. | Có thể chuẩn bị kiểu trước Employees. Nhập AttGrades sau Employees. Kiểm thiếu, trùng/ngày hiệu lực và tất cả các mốc kỳ. |
| Rosters / OrgRosters | Rosters dùng Employees và Shifts qua 7 ô. OrgRosters dùng OrgStructures và Shifts qua 14 ô. Engine dùng WorkHistories để tìm OrgRoster theo đơn vị. | Chuyển Shifts trước lịch. Chốt rule tuần, lịch cá nhân chồng ngày và lịch sử tổ chức. |
| WorkdayAnalysisService | Truy vấn runtime Employees, Logs, Shifts, AttGrades/Types, Rosters/OrgRosters, WorkHistories, LeaveDays/Types, Holidays, Pregnancies, Maternities, BusinessTrips. Khi bật cờ đọc trực/nghỉ đã duyệt để thống kê. Ghi Workdays Machine theo tháng, đọc để bảo toàn Manual. | Chốt nguồn nhập log và ý nghĩa thời gian. Có thể chạy hồi quy với log giả lập trên DB test tách biệt khi được duyệt. |
| AttendanceCalculationService | Đọc Workdays và nguồn kỳ/leave/OT theo grade, có fallback roster cho NoInOut. Đọc lịch sử, ca, holiday, maternity, trip. Ghi header/items, thêm snapshot nếu opt-in. | Baseline Workdays trước tổng hợp. Test kỳ vắt tháng với dữ liệu nhiều tháng. Không tính lại lịch sử để thay dữ liệu trong lúc đối soát. |
| EmployeeDuties, DutyRests, DutyDailyAdjustments | DutyTypes, DutyPolicies theo scope OrgStructures/AttGradeTypes và ngày hiệu lực, DutyCreditRules, nhân viên và trực gốc. Snapshot dùng cả nguồn trực/nghỉ và Attendance. | Chuyển workflow và lookup sau cấu hình. Bật tính chênh lệch sau kiểm độc lập cả luồng công thường và luồng có trực/nghỉ. |
| Đồng bộ log | Writer thiết bị/scheduler chưa thấy trong repo. Reader hiện dùng `employee_id,time_log`. | Định danh và phạm vi hệ thống ngoài repo là điều kiện để lên kế hoạch chuyển đồng bộ. Fixture log đủ cho vòng phát triển thuật toán đầu tiên. |
| Payroll | PayrollGroups/PayrollTables và SalaryRanks/Details hiện hỗ trợ dữ liệu hồ sơ/hợp đồng. | Giữ dữ liệu danh mục cần trước. Đặc tả payroll riêng sau nghiệm thu đối soát Attendance. |

## Phụ thuộc ứng dụng và thứ tự đơn giản hóa

Phase 4.3 bổ sung JobTitles → Positions, Position → SalaryRanks → SalaryRankDetails ở form, Regions → OrgStructures/Provinces ở vòng đời, và giữ lookup JobTitles của LaborForms. RewardTypes được Rewards dùng, DisciplineTypes/FaultTypes được Disciplines dùng. ContractTypes được Contracts và loại hợp đồng kế tiếp dùng, AppContractTypes được AppendixContracts dùng. Danh mục tiếp tục giữ ID khi tham chiếu đã xóa hoặc lịch sử cần đọc. Consumer chưa được port sẽ nối OptionService theo quyền và scope của mình. [Chi tiết khóa](phase-04-03-master-data-review.md) · [Dependencies mở cho Phase 5/6](remaining-master-data.md)

1. **Core ngữ cảnh và quyền.** Routes/AppController/Auth/Authorization có trước màn hình. Menu, permission seed và quyền từng action được đối chiếu cùng lúc. Thay đổi Users–Employees cần duyệt riêng vì ảnh hưởng đăng nhập/quản trị.
2. **Danh mục có cha.** Countries → Provinces → Districts → Wards, Graduations → Educations, Positions → JobTitles, cây OrgStructures theo cha. Dựng Ethnics trước làm mẫu CRUD. Những danh mục chỉ có ORM có thể được nạp bằng nguồn đã duyệt ở phase schema và gắn lookup trước khi có yêu cầu xây CRUD.
3. **Lõi hồ sơ và dữ liệu hiệu lực.** Danh mục/OrgStructures → Employees → WorkHistories/AttGrades. Ghép tài khoản sau khi map, rồi Contracts → AppendixContracts và hồ sơ mở rộng.
4. **Chấm công và trực.** Shifts → Rosters/OrgRosters, LeaveTypes → AttGradeTypes/LeaveDays, OvertimeTypes → Overtimes. Cấu hình + log + dữ liệu nghiệp vụ → Workdays → Attendances/Items. Kiểm snapshot trực sau khi hai bước baseline ổn. Calendars, preview và jobs có quyền riêng theo yêu cầu được duyệt.
5. **Hợp đồng frontend.** Trang CRUD thường dùng Starter Common. Phụ thuộc đặc thù gồm widget phân cấp, tab hồ sơ, upload/download và server paging. Chốt payload JSON, record scope và URL trước khi tích hợp JS.

Mỗi module quản lý mở trang riêng, dù có liên kết lookup hoặc dùng chung Common. Phụ lục và items giữ context bản ghi cha, Workday Analysis có đề xuất điểm vào riêng và lịch trực tháng giữ route của EmployeeDuties. Đặc tả từng phụ thuộc có trong registry, với nhánh chỉ có bảng/alias giữ phạm vi consumer. [Module](module-inventory.md#kiểm-kê-chi-tiết-và-số-lượng) · [Mapping](screen-mapping.md) · [Quy chuẩn UI](../development/hrm-ui-standard.md)

Nguồn [menu](../../../hrm/config/menu.php) · [routes](../../../hrm/config/routes.php) · [OptionService](../../../hrm/src/Service/OptionService.php) · [WorkdayAnalysisService](../../../hrm/src/Service/WorkdayAnalysisService.php) · [AttendanceCalculationService](../../../hrm/src/Service/AttendanceCalculationService.php) · [DutyCatalogService](../../../hrm/src/Service/DutyCatalogService.php) · [DutyAdjustmentService](../../../hrm/src/Service/DutyAdjustmentService.php).

## Cập nhật dependencies Phase 4.4

Phase 5 bàn giao OrgStructures, service cây, picker đơn/nhiều và lookup Companies/Locations. Các consumer dùng `getTreeOptions($allowedIds)` và hàm mở rộng descendants sau khi kiểm quyền module/row. WorkHistories và OrgRosters có quan hệ trực tiếp. AttGrades và công/trực lấy thông tin đơn vị theo nguồn lịch sử đã xác minh. [Tiêu chuẩn cây](../development/organization-tree-standard.md) · [Checklist Phase 6](phase-06-dependency-checklist.md)

| Phase nhận | Consumer | Dependency |
| --- | --- | --- |
| 5 — Organization Management | Companies, Locations, OrgStructures | Địa chỉ ba cấp có lookup nội bộ. Cây, company/location và người quản lý cần scope, quyền và API theo consumer. [Ma trận Phase 5](phase-05-readiness-review.md) |
| 6 — Employee Management | Employees và WorkHistories theo use case | Danh mục nhân sự hiện có, quốc tịch, địa chỉ, cây và địa điểm. Kiểm quyền hồ sơ, quan hệ cấp trên, ứng viên và hiệu lực lịch sử. [Ma trận Phase 6](phase-06-dependency-checklist.md) |
| 7 — Employee Documents | Hồ sơ giấy tờ, bằng cấp, chứng chỉ và tài khoản | Xem nhóm Phase 7 bên dưới, gồm quyền bản ghi và tệp. |
| 8 — Contract Management | Contracts, AppendixContracts | Xem nhóm Phase 8 bên dưới, gồm lương, điều khoản và lịch sử. |
| 10 — Chấm công, 13 — Trực | Consumer cấu hình ngày công và trực | Đưa cấu hình vào phase tương ứng và đối chiếu fixture nghiệp vụ đã duyệt. |

## Dependencies Phase 7 và 8

Lookup danh mục chuẩn trả ID, tên, mã và ID cha khi có, lọc hiệu lực theo nguồn và sắp tên/ID. Các action phải authorize theo consumer. Các mục với dữ liệu nhân sự chỉ mở sau khi chốt quyền bản ghi và field.

| Phase / consumer | Field và nguồn | Điều kiện, cha và trạng thái V2 |
| --- | --- | --- |
| 7 / EmployeeDocumentRequests | `document_request_id` → `document_requests.paper_type_name` | 0/NULL, tên/ID. `getReferenceList('document_requests')` đã kiểm. Nối từ action của hồ sơ. Cây `documents.parent_id` là nguồn riêng, cần xác minh use case và quyền. |
| 7 / EmployeeQualifications | `graduation_id` → `graduations.graduation_name` | 0/NULL, tên/ID, dùng Table Batch 1. `subject/academy/grade` là thuộc tính văn bản của hồ sơ. |
| 7 / EmployeeCertificates | `employee_id` → `employees.employee_name` | Kiểm quyền hồ sơ và hiệu lực nhân viên, tên/ID. `speciality` là text. Chờ Phase 6/7 cho dữ liệu nhân viên và thuộc tính chứng chỉ. |
| 7 / EmployeeBankAccounts | `bank_id_1/bank_id_2` → `banks.bank_name` | 0/NULL, tên/ID. `getReferenceList('banks')` đã kiểm. Quyền số tài khoản và cập nhật thuộc hồ sơ. |
| 7 / các hồ sơ theo người | `employee_id` → `employees.employee_name` | Scope hồ sơ và tổ chức, hiệu lực 0/NULL nếu đã duyệt, tên/ID. Chờ Phase 6 và kiểm quyền tệp. |
| 8 / Contracts và AppendixContracts | `contract_type_id` → `contract_types.contract_type_name`, `appendix_contract_type_id` → `app_contract_types.app_contract_type_name` | Table Batch 2 đã có. Lookup V1 lấy 0/NULL, validator lưu lấy 0. Rule chọn mới dùng đúng cờ 0; Edit giữ giá trị lịch sử. |
| 8 / Contracts và AppendixContracts | `salary_rank_id` → `salary_ranks.salary_rank_name`; `salary_rank_detail_id` → `salary_rank_details.salary_rank_detail_name` | 0/NULL, tên/ID, lọc bậc theo ngạch. Hai reference types đã kiểm, chỉ trả nhãn và ID. Options authorize theo quyền module. Lưu kiểm ID mới và quan hệ cha. |
| 8 / Contracts và AppendixContracts | `employee_id/employee_signed_id` → `employees.employee_name`, `work_history_id` → `work_histories.code` | Lịch sử theo `employee_id`, kiểm hiệu lực, code/ID. V1 chưa cấu hình parent work_histories trong OptionService chung. V2 đã nối theo Employee ID, signer dùng Employee Lookup chung. |
| 8 / AppendixContracts | `contract_id` → `contracts`, số hợp đồng `contract_no` | Lấy context hợp đồng cha đã authorize. Ghi theo cha trong transaction riêng; khóa cha trên MySQL trước thao tác con. |
| 8 / lương, bảo hiểm và phụ cấp | Các field currency trong form V1 | V1 có alias `currencies`. Snapshot chưa xác nhận bảng. Nguồn nhãn, ID và nghiệp vụ tiền tệ NEEDS_REVIEW. |

Nguồn [Giấy tờ](../../../hrm/src/Service/EmployeeDocumentRequestService.php) · [Ngân hàng](../../../hrm/src/Service/EmployeeBankAccountService.php) · [Hợp đồng](../../../hrm/templates/element/Contracts/form.php) · [Phụ lục](../../../hrm/templates/element/Contracts/appendix_form.php).

## Cập nhật Phase 6

Employees cung cấp ID hồ sơ, lookup từ danh mục có sẵn và soft delete. Consumers Phase 7 cần quyền hồ sơ/field, cách xử lý Employee đã xóa và hợp đồng đọc tệp. Phase 8 vẫn cần chốt WorkHistories, điều chuyển và hiệu lực. [Readiness Phase 7](phase-07-readiness-review.md)

## Cập nhật Phase 7

| Nguồn | Phân loại | Consumer và kết quả |
| --- | --- | --- |
| Employees | LOOKUP_REQUIRED | Bốn màn hình dùng chung lookup giới hạn, kiểm `.view` theo module. Projection gồm ID/mã/tên. Liên kết cũ bind từ chính bản ghi đã mở. |
| Graduations | EXISTING | EmployeeQualifications dùng Table Batch 1 và `OptionService::getList`. |
| Banks | LOOKUP_REQUIRED | EmployeeBankAccounts dùng hai ID từ cùng nguồn OptionService. Chi nhánh là văn bản theo DDL. |
| DocumentRequests | LOOKUP_REQUIRED | EmployeeDocumentRequests dùng catalog loại giấy tờ. Chỉ có màn hình nghiệp vụ theo nhân viên. |
| Speciality, academy, grade | EXISTING | Trường văn bản trong hồ sơ. |
| File, Documents, nhắc hết hạn | NEEDS_BUSINESS_CONFIRMATION | Chờ bằng chứng writer, storage và quy trình. |
| Payroll, Contracts | FUTURE_MODULE | Xác minh hiệu lực, lựa chọn tài khoản và reference khi các phase tương ứng được giao. |

[Báo cáo Phase 7](phase-07-employee-documents-review.md) · [Readiness Phase 8](phase-08-readiness-review.md)

## Cập nhật Phase 7.7

Rewards dùng Employees và RewardTypes. Disciplines dùng Employees cho cả nhân viên và người ký, cùng DisciplineTypes và FaultTypes độc lập. Các options dùng quyền `.view` của module. Giữ ID/nhãn lịch sử từ chính bản ghi đã authorize, kiểm hiệu lực khi đổi liên kết. Tệp quyết định đi qua kho riêng tư và quyền download theo V1. Giá trị DECIMAL, ngày hiệu lực và nhân viên được ghi nhận cho đặc tả Payroll sau. [Nghiệp vụ và phụ thuộc](../business/employee-rewards-disciplines.md)

## Bàn giao Phase 8

Employees lưu đơn vị, vị trí và chức danh hiện tại. WorkHistories cung cấp tham chiếu thời điểm cho consumer. Contracts/AppendixContracts lưu điều khoản và lương trực tiếp, xử lý riêng hợp đồng gốc với phụ lục. Nghiệp vụ writer công tác và cách chọn dữ liệu theo kỳ vẫn cần xác nhận trước khi mở scope tương ứng. [Ngày hiệu lực](../business/contract-effective-dates.md) · [Nguồn Payroll](../business/payroll-source-data.md) · [Readiness 9/10](phase-09-readiness-review.md)

## Cập nhật Phase 9

Phase 10 dùng trước Shifts, AttGradeTypes và AttGrades cùng các lookup cần thiết. Roster dùng đơn vị WorkHistory tại đầu ngày, Attendance dùng ID WorkHistory cuối kỳ và Duty có thêm expiry. Currencies và dữ liệu Payroll được theo dõi riêng với hai runner Attendance. Chốt dữ liệu đối chứng theo từng consumer và nguồn writer log trước khi mở tương ứng. [Dependencies Attendance](attendance-dependencies.md) · [Database Mapping](attendance-database-mapping.md) · [Readiness 10](phase-10-readiness-review.md)

## Bàn giao Phase 10

Shifts có lookup ID/mã/tên, dependency cho lịch Phase 11. AttGradeTypes dùng Shifts và LeaveTypes theo từng field V1. AttGrades dùng Employee Lookup và AttGradeTypes, giữ ID của lựa chọn lịch sử. Employees đã có lookup loại công qua quyền xem hồ sơ. WorkHistories dùng cùng ID loại công ở phần snapshot, hiện chỉ đọc; tránh tạo quan hệ giả từ Employee/WorkHistory sang ID phân công. [Readiness 11](phase-11-readiness-review.md)


## Bàn giao Phase 11

Rosters ghi `employee_id` và bảy ID ca. OrgRosters ghi `org_structure_id`, thời điểm hiệu lực và 14 ID ca. Cả hai đọc nhãn lưu trữ và kiểm ca mới qua Shifts. Shifts và OrgStructures giữ kiểm tham chiếu khi xóa. Bộ chọn V1 dùng WorkHistories theo ngày. Phase 11 bàn giao fixture và mapping cho consumer. [Quy tắc chọn ca](../business/roster-resolution-rules.md) · [Readiness Phase 12](phase-12-readiness-review.md)


## Bàn giao Phase 12

LeaveDays đọc Employees và LeaveTypes. Overtimes đọc Employees, Shifts và OvertimeTypes. Hai approver của mỗi module cũng dùng Employees. Runtime Workday/Attendance đọc Approved từ nguồn khác với bộ lọc quản trị. Phase 12 bàn giao liên kết schema và dữ liệu fixture cho các consumer, gồm WorkHistory/roster để xác định ca của D. [Nghiệp vụ](../business/leave-overtime-attendance-dependencies.md)


## Bàn giao Phase 13

DutyTypes và DutyPolicies cung cấp lựa chọn cho EmployeeDuties. DutyCreditRules dùng khóa của DutyPolicies. Scope policy tra WorkHistories và AttGrades theo ngày trực. DutyRests dùng lịch đêm Approved và ngày D+1, DutyDailyAdjustments đọc dữ liệu do Attendance ghi. [Mapping consumer](../business/duty-attendance-dependencies.md)

## Phase 14 — phân tích và bàn giao Workdays

Runner đọc hồ sơ/lịch sử, ca, grade, roster, leave, ngày lễ, thai kỳ, thai sản, công tác và log theo cửa sổ. Trực/ra trực chỉ thống kê theo cờ. Lớp tương thích roster, Workday, formula và period chia sẻ qua hợp đồng Phase 15. Chưa có nguồn ghi SQL Server hoặc luồng Attendance chính thức. [Call graph](workday-analysis-call-graph.md) · [Readiness 15](phase-15-readiness-review.md)

## Phase 15 — Attendance Calculation

`AttendanceCalculationService` nhận Workdays và ngữ cảnh kỳ, sử dụng chính helper Phase 14 đã có, tính `Attendances/AttendanceItems` và có thể đồng bộ snapshot trực cùng transaction. Manual header là luồng riêng, gate ghi và thay thế cần phê duyệt. Phần nối với Payroll mới là bàn giao dữ liệu. [Call graph](attendance-calculation-call-graph.md)

## Phase 16.1 — Kiểm kê theo source ngày 2026-12-05

| Nguồn | Consumer và hợp đồng | Rủi ro hoặc mốc |
| --- | --- | --- |
| Users / Roles / Permissions | Authentication, PermissionService, BasePolicy/CrudTablePolicy; menu, action và options đồng bộ quyền | 16.5 role matrix / scope |
| Options và cây | OptionService, Employee Lookup, historical stored ID, cây OrgStructures và địa chỉ | Options V1 chuyển vào consumer. Kiểm PII, quyền field và null/archived |
| OrgStructures → Employees/WorkHistories | Cây, tổ chức hiện hành và bối cảnh theo ngày | Tie effective_date và policy luân chuyển |
| Employees → hồ sơ, hợp đồng/phụ lục | Parent, same-employee, ngạch bậc, amount và tiền tệ | Writer WorkHistories, GUID và locked period cần dữ liệu hoặc quyết định |
| Grade/Shift/Roster + Leave/OT/Duty | Ca, lịch, ngày nghỉ, approval, conflict và duty flags | 16.4/16.6 verify historical, scale và TIME |
| Thiết bị → SQL Server → Scheduler → attendance_logs | Định danh raw source, cursor, thẻ, máy và retry | Thiếu writer/task, không chạy scheduler. P16-02 |
| attendance_logs → Workdays → Attendances/items/snapshot | AnalyseWorkdaysCommand/web → Machine Workdays. CalculateAttendancesCommand/web → AttendanceCalculationService → engine port → header/items khi ghi | Giữ Manual Workdays, kiểm Attendance replacement, one writer và staleness |
| Common PHP | AppController helpers, PermissionService, OptionService, BasePolicy/CrudTablePolicy, OrgStructureHierarchyService, ApiErrorMiddleware, HrmRecordAttachmentService | Kiểm scope, fallback policy, error envelope ở 16.2/16.5 |
| Common JS | JqxCommon Date/DateTime/Time, FormCommon/FormSearch, GridCommon/GridLayout, CrudCommon/CrudUI, OrgStructureTree và Employee Lookup | Modal tree lifecycle, null/0/empty, dữ liệu lịch sử, chống double submit ở 16.3 |
| Common template/CSS | page_header, crud_toolbar, search_panel, grid_container, modal_form; form profile riêng, Common CSS/Crud UI | Kiểm padding, filter, thứ tự cột và placeholder |
| Payroll | Attendance, Contracts, work history, payroll catalogs, phép/OT/trực | NEEDS_BUSINESS_CONFIRMATION trước Phase 17 |

V1 có Controller concerns cho master catalog, attendance và duty. V2 dùng Table/Policy/Common và Controller riêng. AttendanceLegacyFormula/Grade/Period/Roster/Workday là thành phần của AttendanceLegacyEngine. Các điểm vào tính công V2 cùng dùng AttendanceCalculationService. Workday Analysis chạy bước trước đó. Kiểm cạnh tranh liên bước ở 16.7.


#### Các điểm dùng Common cần xác minh

- Cơ chế mapping cũ của JqxCommon và FormCommon cùng tồn tại theo hợp đồng tương thích. Rà flow đã port trước khi coi phần giao nhau là helper trùng. Tại checkpoint này chưa có chứng cứ đủ để bỏ implementation hoặc đổi shared APIs. [JqxCommon](../../webroot/js/common/jqx-common.js) · [FormCommon](../../webroot/js/common/form.js)
- Module roster/cây, profile, Duty calendar và Attendance report có rendering/scan ngày riêng theo nghiệp vụ. Review frontend tập trung việc lặp lifecycle/search/date controls, dữ liệu 0/NULL, label enum, vị trí cột hành động và error contract qua browser. [Chuẩn UI](../development/hrm-ui-standard.md)
- Kiểm từng dependency qua policy/consumer ở 16.2 và 16.5. Không chuẩn hóa diện rộng trong đợt lập inventory.


## Phase 16.10 — Tra dependency trước khi thay đổi

[Chỉ mục module V2](module-inventory.md#chỉ-mục-bàn-giao-v2-tại-phase-1610) nối class, route, policy, UI và evidence trên baseline 2ffa674. User account liên kết Employee qua ID hiện có. WorkHistories/ngạch/bậc là reader/lookup theo consumer. Workdays đã lưu là đầu vào CalculateAttendance, Approval của Duty có hai cờ analysis/credit độc lập. Đọc [bản đồ nghiệp vụ](../business/hrm-v2-business-map.md), [Attendance KB](../business/attendance-knowledge-base.md) và [gates](release-readiness-matrix.md) khi sửa consumer hoặc schema.
