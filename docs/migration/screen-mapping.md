# Phase 1 — Mapping màn hình V1 sang V2

URL đích là đề xuất theo Router/DashedRoute bên dưới base path. Ethnics và Core có hiện trạng riêng trong [tiến độ](migration-progress.md). Chỉ mở menu khi action đã có và permission đối chiếu với Policy.

| Module | Điểm vào V1 | Trang V2 | Loại | Form V2 | Phương án |
| --- | --- | --- | --- | --- | --- |
| [Attendances](../requirements/attendances.md) | `Attendances::index` | `/attendances` | G | Modal | Trang xử lý công riêng và server paging. Modal chỉnh header, chi tiết theo bản ghi. |
| [AttGrades](../requirements/att-grades.md) | `AttGrades::index` | `/att-grades` | C | Modal | Trang riêng, form Modal theo quy chuẩn Starter. |
| [AttGradeTypes](../requirements/att-grade-types.md) | `AttGradeTypes::index` | `/att-grade-types` | C | Full-page | Trang riêng, form Full-page theo quy chuẩn Starter. |
| [Contracts](../requirements/contracts.md) | `Contracts::index` | `/contracts` | E | Full-page | Danh sách riêng. Add, Edit, Details dùng chung form toàn trang. Phụ lục dùng Grid/Modal theo hợp đồng và quyền riêng. |
| [Dashboard](../requirements/dashboard.md) | `Dashboard::index` | Dashboard Starter | H | — | Giữ Dashboard Starter. Nội dung báo cáo cần xác nhận. |
| [Disciplines](../requirements/disciplines.md) | `Disciplines::index` | `/disciplines` | C | Modal | Trang riêng, quyết định kỷ luật và kho tệp bảo vệ. |
| [DisciplineTypes](../requirements/discipline-types.md) | `DisciplineTypes::index` | `/discipline-types` | A | Modal | V2 đã triển khai ở Batch 2. |
| [DutyCreditRules](../requirements/duty-credit-rules.md) | `DutyCreditRules::index` | `/duty-credit-rules` | C | Modal | Trang riêng, form Modal theo quy chuẩn Starter. |
| [DutyDailyAdjustments](../requirements/duty-daily-adjustments.md) | `DutyDailyAdjustments::index` | `/duty-daily-adjustments` | G | — | Màn hình đối soát chỉ đọc theo snapshot. |
| [DutyPolicies](../requirements/duty-policies.md) | `DutyPolicies::index` | `/duty-policies` | C | Full-page | Trang riêng, form Full-page theo quy chuẩn Starter. |
| [DutyRests](../requirements/duty-rests.md) | `DutyRests::index` | `/duty-rests` | C | Full-page | Trang riêng, form Full-page theo quy chuẩn Starter. |
| [DutyTypes](../requirements/duty-types.md) | `DutyTypes::index` | `/duty-types` | A | Modal | Trang danh sách riêng, thêm/sửa cùng Modal theo DemoCategories. |
| [Educations](../requirements/educations.md) | `Educations::index` | `/educations` | A | Modal | Trang danh sách riêng, thêm/sửa cùng Modal theo DemoCategories. |
| [EmployeeBankAccounts](../requirements/employee-bank-accounts.md) | `EmployeeBankAccounts::index` | `/employee-bank-accounts` | C | Modal | Grid riêng và modal chia hai nhóm tài khoản. |
| [EmployeeCertificates](../requirements/employee-certificates.md) | `EmployeeCertificates::index` | `/employee-certificates` | C | Modal | Grid riêng và modal DATETIME nullable. |
| [EmployeeDocumentRequests](../requirements/employee-document-requests.md) | `EmployeeDocumentRequests::index` | `/employee-document-requests` | C | Modal | Grid riêng và modal ghi tình trạng nộp. |
| [EmployeeDuties](../requirements/employee-duties.md) | `EmployeeDuties::index` | `/employee-duties` | C | Full-page | Trang quản lý và lịch tháng riêng cùng module. Giữ workflow. |
| [EmployeeGroups](../requirements/employee-groups.md) | `EmployeeGroups::index` | `/employee-groups` | A | Modal | Trang danh sách riêng, thêm/sửa cùng Modal theo DemoCategories. |
| [EmployeeLevels](../requirements/employee-levels.md) | `EmployeeLevels::index` | `/employee-levels` | A | Modal | Trang danh sách riêng, thêm/sửa cùng Modal theo DemoCategories. |
| [EmployeeQualifications](../requirements/employee-qualifications.md) | `EmployeeQualifications::index` | `/employee-qualifications` | C | Modal | Grid riêng và modal hồ sơ chuyên môn. |
| [Employees](../requirements/employees.md) | `Employees::index` | `/employees` | D | Full-page | Trang riêng, form Full-page theo quy chuẩn Starter. |
| [EmployeeTypes](../requirements/employee-types.md) | `EmployeeTypes::index` | `/employee-types` | A | Modal | Trang danh sách riêng, thêm/sửa cùng Modal theo DemoCategories. |
| [Ethnics](../requirements/ethnics.md) | `Ethnics::index` | `/ethnics` | A | Modal | Trang danh sách riêng, thêm/sửa cùng Modal theo DemoCategories. |
| [FaultTypes](../requirements/fault-types.md) | `FaultTypes::index` | `/fault-types` | A | Modal | V2 đã triển khai ở Batch 2. |
| [Graduations](../requirements/graduations.md) | `Graduations::index` | `/graduations` | A | Modal | Trang danh sách riêng, thêm/sửa cùng Modal theo DemoCategories. |
| [JobTitles](../requirements/job-titles.md) | `JobTitles::index` | `/job-titles` | A | Modal | V2 đã triển khai ở Batch 2. |
| [LaborForms](../requirements/labor-forms.md) | `LaborForms::index` | `/labor-forms` | A | Modal | Trang danh sách riêng, thêm/sửa cùng Modal theo DemoCategories. |
| [LaborTypes](../requirements/labor-types.md) | `LaborTypes::index` | `/labor-types` | A | Modal | Trang danh sách riêng, thêm/sửa cùng Modal theo DemoCategories. |
| [LeaveDays](../requirements/leave-days.md) | `LeaveDays::index` | `/leave-days` | C | Modal | Trang riêng, form Modal theo quy chuẩn Starter. |
| [OrgRosters](../requirements/org-rosters.md) | `OrgRosters::index` | `/org-rosters` | C | Full-page | Trang riêng, form Full-page theo quy chuẩn Starter. |
| [OrgStructures](../requirements/org-structures.md) | `OrgStructures::index` | `/org-structures` | B | Modal | Trang cây riêng, Modal giữ quan hệ cha và cascade. |
| [Overtimes](../requirements/overtimes.md) | `Overtimes::index` | `/overtimes` | C | Modal | Trang riêng, form Modal theo quy chuẩn Starter. |
| [Permissions](../requirements/permissions.md) | `Permissions::index` | `/permissions` | I | — | Giữ màn hình quản trị quyền Starter với các ngữ cảnh role/user. |
| [Positions](../requirements/positions.md) | `Positions::index` | `/positions` | A | Modal | V2 đã triển khai ở Batch 2. |
| [ReasonResigns](../requirements/reason-resigns.md) | `ReasonResigns::index` | `/reason-resigns` | A | Modal | Trang danh sách riêng, thêm/sửa cùng Modal theo DemoCategories. |
| [Regions](../requirements/regions.md) | `Regions::index` | `/regions` | A | Modal | V2 đã triển khai ở Batch 2. |
| [Religions](../requirements/religions.md) | `Religions::index` | `/religions` | A | Modal | Trang danh sách riêng, thêm/sửa cùng Modal theo DemoCategories. |
| [Rewards](../requirements/rewards.md) | `Rewards::index` | `/rewards` | C | Modal | Trang riêng, quyết định khen thưởng và kho tệp bảo vệ. |
| [RewardTypes](../requirements/reward-types.md) | `RewardTypes::index` | `/reward-types` | A | Modal | V2 đã triển khai ở Batch 2. |
| [ContractTypes](../requirements/contract-types.md) | Lookup Contracts V1 | `/contract-types` | A | Modal | Trang quản lý độc lập V2 đã triển khai ở Batch 2. |
| [AppContractTypes](../requirements/app-contract-types.md) | Lookup AppendixContracts V1 | `/app-contract-types` | A | Modal | Trang quản lý độc lập V2 đã triển khai ở Batch 2. |
| [Roles](../requirements/roles.md) | `Roles::index` | `/roles` | C | Modal | Giữ Core Starter và quyền gán. |
| [Rosters](../requirements/rosters.md) | `Rosters::index` | `/rosters` | C | Full-page | Trang riêng, form Full-page theo quy chuẩn Starter. |
| [Shifts](../requirements/shifts.md) | `Shifts::index` | `/shifts` | C | Modal | Trang riêng, form Modal theo quy chuẩn Starter. |
| [Users](../requirements/users.md) | `Users::index` | `/users` | C | Modal | Giữ Core Starter, liên kết nhân viên chờ DDL và chính sách. |

## Chức năng tách hoặc giữ điểm vào riêng

OrgStructures Phase 5 có màn hình cây tại `/org-structures`, gộp UI của add/edit V1 vào một Modal. API V2 theo phương thức và Policy của Starter. Companies và Locations là lookup của consumer. [Đặc tả V2](../requirements/org-structures.md)

Phase 4.4 giữ lookup nội bộ và dùng action theo consumer khi tích hợp. Địa chỉ, Nationalities, Banks, DocumentRequests và SalaryRanks/SalaryRankDetails không có route quản lý riêng từ lượt này. Form địa chỉ thuộc Organization Management và Employee Management ở Phase 5/6. [Nghiệp vụ địa chỉ](../business/address-management.md) · [Ma trận tiếp nhận](module-dependencies.md#cập-nhật-dependencies-phase-44)

- **Danh mục nhân sự, chấm công và trực.** V1 đã có Controller, URL và trang riêng cho từng danh mục dù dùng chung renderer hoặc nhóm menu. Tiếp tục tách theo module, mỗi trang dùng Common Starter. Không phát hiện màn hình nghiệp vụ duy nhất gộp các danh mục này thành nhiều tab. [Kiểm kê màn hình](screen-inventory.md)
- **Workdays.** V1 phân tích từ Attendances. Đề xuất điểm vào xử lý/preview riêng tại /workdays, có thể điều hướng từ bảng công. Giữ Attendances và AttendanceItems theo mô hình header/chi tiết. Chốt route chi tiết và quyền, xác minh cách ghi Manual trước khi thiết kế giao diện cho thao tác này. [Workdays](../requirements/workdays.md) · [Attendances](../requirements/attendances.md)
- **Lịch và trực.** Giữ danh sách và lịch tháng tại hai URL của EmployeeDuties, DutyRests và DutyDailyAdjustments có màn hình riêng.
- **Phụ lục và phân quyền.** AppendixContracts dùng Grid/Modal theo hợp đồng cùng Controller, giao diện module, API và Policy riêng. UserPermissions là override trong quản trị quyền của Starter. Giữ 8 tab thuộc cùng hồ sơ Employees.
- Mỗi báo cáo độc lập cần nguồn nghiệp vụ. Bảng chỉ có ORM, alias và CLI giữ vai trò theo consumer hiện có.

## Modal Popup

- **Danh mục bắt buộc** [DisciplineTypes](../requirements/discipline-types.md), [DutyTypes](../requirements/duty-types.md), [Educations](../requirements/educations.md), [EmployeeGroups](../requirements/employee-groups.md), [EmployeeLevels](../requirements/employee-levels.md), [EmployeeTypes](../requirements/employee-types.md), [Ethnics](../requirements/ethnics.md), [FaultTypes](../requirements/fault-types.md), [Graduations](../requirements/graduations.md), [JobTitles](../requirements/job-titles.md), [LaborForms](../requirements/labor-forms.md), [LaborTypes](../requirements/labor-types.md), [Positions](../requirements/positions.md), [ReasonResigns](../requirements/reason-resigns.md), [Regions](../requirements/regions.md), [Religions](../requirements/religions.md), [RewardTypes](../requirements/reward-types.md).
- **Form bổ sung theo nghiệp vụ** [AppendixContracts](../requirements/appendix-contracts.md), [AttGrades](../requirements/att-grades.md), [Attendances](../requirements/attendances.md), [DutyCreditRules](../requirements/duty-credit-rules.md), [LeaveDays](../requirements/leave-days.md), [OrgStructures](../requirements/org-structures.md), [Overtimes](../requirements/overtimes.md), [Roles](../requirements/roles.md), [Shifts](../requirements/shifts.md), [Users](../requirements/users.md). Attendances dùng Modal cho header, AppendixContracts cho Detail và Users/Roles giữ form Core.
- **Chuyển từ trang add/edit V1 sang Modal** [AttGrades](../requirements/att-grades.md), [DutyCreditRules](../requirements/duty-credit-rules.md), [DutyTypes](../requirements/duty-types.md), [Educations](../requirements/educations.md), [EmployeeGroups](../requirements/employee-groups.md), [EmployeeLevels](../requirements/employee-levels.md), [EmployeeTypes](../requirements/employee-types.md), [Graduations](../requirements/graduations.md), [JobTitles](../requirements/job-titles.md), [LaborForms](../requirements/labor-forms.md), [LaborTypes](../requirements/labor-types.md), [OrgStructures](../requirements/org-structures.md), [Positions](../requirements/positions.md), [ReasonResigns](../requirements/reason-resigns.md), [Regions](../requirements/regions.md), [Religions](../requirements/religions.md), [Shifts](../requirements/shifts.md).

## Full-page Form

[AttGradeTypes](../requirements/att-grade-types.md), [Contracts](../requirements/contracts.md), [DutyPolicies](../requirements/duty-policies.md), [DutyRests](../requirements/duty-rests.md), [EmployeeDuties](../requirements/employee-duties.md), [Employees](../requirements/employees.md), [OrgRosters](../requirements/org-rosters.md), [Rosters](../requirements/rosters.md). Employees và Contracts thực hiện theo Full-page Profile và Master–Detail. Các mục khác là đề xuất theo tệp, số nhóm field, ngày hiệu lực và workflow V1. [Quy chuẩn UI](../development/hrm-ui-standard.md)

## Employees Phase 6

Trang Add/Edit/Profile dùng cùng template và tám tab theo form V1. Danh sách phân trang server với tree filter đã chọn ID trực tiếp. [Mapping Employees](employee-screen-mapping.md) · [Chuẩn Full-page](../development/employee-profile-standard.md)


## Triển khai Phase 12

`LeaveDays::getList` và `Overtimes::getList` là API danh sách V2. Hai module dùng ngày riêng cho lọc và DateTime trên Modal. Grid đặt cột Thao tác trước các cột nguồn. Dùng Employee Lookup cho cả người được ghi nhận và hai người duyệt. [Báo cáo](phase-12-leave-overtime-review.md)


## Triển khai giao diện Phase 13

Form Full-page của các module trực V1 được bố trí theo nhóm trong Modal V2. EmployeeDuties giữ đường vào lịch tháng, ô lịch mở chi tiết từ danh sách. Cấu hình policy dùng cây ở cả filter ID chính xác và form chọn đơn vị. [Giao diện](../requirements/duty-management.md)

## Phân tích ngày công Phase 14

`Attendances::analyseWorkdays` (popup V1) được chuyển thành `Workdays::analyse` trên trang `/workdays`. Giữ tháng, Employee scope, preview và tổng hợp sau thao tác. V2 có thêm list/detail của dữ liệu trung gian đã lưu. Chức năng phân tích dùng quyền V1; menu raw log chờ xác nhận màn hình nguồn nếu có. [Spec](../requirements/workday-analysis.md)

## Phase 15

Màn hình V1 Attendances chuyển sang V2 ở `/attendances`. Menu, grid và modal xem/chỉnh header, chi tiết và tính công giữ cấu trúc nghiệp vụ. Nút phân tích Workday điều hướng đến trang riêng đã bàn giao. [Review](phase-15-attendance-calculation-review.md)
