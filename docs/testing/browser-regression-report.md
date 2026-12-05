# Phase 16.3 — Browser regression report

Chrome headless 158.0.8127.108 dùng HTML Cake render từ SQLite memory và API mock trên 127.0.0.1. Các profile gom theo viewport và không dùng cookie, tài khoản, dữ liệu hoặc HTTP runtime. Link Google Fonts bị loại khỏi HTML fixture. Lỗi JS được thu qua error/unhandledrejection, lỗi asset qua resource listener. Request được ghi nhận ở máy chủ mock. [Baseline](frontend-regression-baseline.md)

## Kết quả

| Lượt | Viewport | Pass | Fail | Giới hạn |
| --- | --- | --- | --- | --- |
| Baseline smoke | 1366 × 768 | 60 | 0 | 60 lượt GET/HTML, grid rỗng. |
| Final smoke | 1366 × 768 | 60 | 0 | 60 lượt GET/HTML sau sửa, 53 template và 7 biến thể. |
| Responsive smoke | 390 × 720 | 12 | 0 | Màn hình đại diện, không quan sát overflow toàn trang trong trạng thái đo. |
| Tương tác fixture | 1280 × 720; 1366 × 768; 1440 × 900; 1920 × 1080 | 83 | 0 | Assertions theo bảng dưới, không cộng vào smoke. |
| Standalone browser | 1280 × 720 | 3 | 0 | TreeDropdown, TreeDropdown Modal và dropdown label. |
| Tích hợp browser runtime | — | NOT_TESTED | — | Chưa có test host/role/datasource được duyệt. |

Final smoke không ghi nhận lỗi JS không xử lý, thiếu asset cục bộ, script nạp trùng hoặc overflow trang theo điều kiện đo. Số resource entries mỗi lượt từ 2 đến 85. Các request mock 403/422, lỗi danh sách và partial failure là tình huống test có chủ đích. Đây là số đo local fixture, không dùng làm benchmark production.

## Tương tác chi tiết

| Nhóm | Viewport | Pass | Fail | Bằng chứng |
| --- | --- | --- | --- | --- |
| Form/Common và grid order Ethnics | 1366 × 768 | 19 | 0 | native 0 readonly disabled password, TIME 00:00 with seconds, DATE leap and DATETIME seconds, dropdown value 0 checkbox 0, label remains text, label never made a DOM node, invalid date cleared and other fields retained, reset handler once and clear widgets, double submit suppressed, button reenabled, grid newest wins and literal text, destroy ignores new request, action column first, edit opens right record, button busy, single partial write and 422 in modal, reopen Add clears old record/error and backdrop, modal backdrop removed, CSRF header present |
| Roles filter 0 | 1366 × 768 | 2 | 0 | role filter keeps code/status zero, role grid and escaped data |
| Employees bộ lọc | 1366 × 768 | 2 | 0 | employee visible label, employee filter value |
| Ethnics view-only | 1366 × 768 | 1 | 0 | view-only without write controls |
| Employees edit | 1366 × 768 | 4 | 0 | profile 8 tabs with org and date, switch retains code and archived option, employee partial payload, employee field error and form retained |
| Contracts edit và AppendixContracts | 1440 × 900 | 5 | 0 | contract full page three tabs and ID currency, currency and precision before request, salary error on matching tab, appendix grid and parent route, appendix edit same parent |
| Shifts edit | 1366 × 768 | 2 | 0 | shift midnight seconds, shift decimal kept |
| LeaveDays edit | 1280 × 720 | 1 | 0 | leave scope ID and cross-year seconds |
| Overtimes edit | 1280 × 720 | 1 | 0 | OT references, decimal and midnight |
| EmployeeDuties edit | 1280 × 720 | 1 | 0 | duty references, date and status |
| OrgRosters popup | 1280 × 720 | 3 | 0 | roster popup inside modal outside scroll body, roster popup aligned and within viewport, roster popup closes on scroll |
| Workdays preview | 1280 × 720 | 17 | 0 | mở trang, điều hướng và ẩn nút ghi, giây, nhãn trạng thái và escape HTML, phân trang server từ trang 1, trạng thái tải, tải đúng trang 2, chi tiết chỉ đọc, giữ số 0 và escape HTML, chặn khoảng ngày đảo ngược, reset hai jqxDate, check all và cascade chọn nhánh gốc, gửi ID nhánh tới server, Employee Lookup đúng consumer, preview idempotent trên UI và mở tổng hợp, kết quả rỗng, hiển thị lỗi API, bố cục bộ lọc theo viewport, grid hỗ trợ cuộn ngang, không có lỗi JavaScript |
| Attendances calculation mock | 1920 × 1080 | 20 | 0 | grid tháng và escape, cột thao tác ghim, trạng thái tải, trang 2, detail qua ngày, giây, 0 và escape, Employee Lookup, Check All cascade server, reset ngày và cây, scope rỗng bị chặn, đang xem trước, preview scope nhân viên và chống click lặp, đổi scope hủy preview, popup cây nằm trong modal, preview scope tổ chức, xác nhận và lưu một lần, ghi một phần và refresh, danh sách rỗng, lỗi API, responsive và cuộn ngang, không lỗi JS |
| Attendances view-only và Employee Lookup | 1366 × 768 | 4 | 0 | attendance view only, employee lookup keeps historical ID, employee lookup drops stale result, employee lookup respects disabled |
| Attendances actor có quyền khi thiếu cờ ghi | 1366 × 768 | 1 | 0 | attendance preview only with key absent |

Hai điểm test đã hiệu chỉnh trong khi chạy gồm schema mock currency là mảng và chờ đúng shown/hidden của Bootstrap. Lượt sau khi bỏ renderer cục bộ bắt hai tham chiếu settings còn sót ở JobTitles/Positions, đã bỏ và final smoke xác nhận cả hai khởi tạo grid. Các ca dữ liệu còn lại theo [Checklist](ui-regression-checklist.md).

## Theo template hoạt động

CSS cột dưới chỉ CSS module. Main layout dùng Pcoded, Common styles và jqx styles. Common cột dưới nêu tree, Employee Lookup và CrudUI khi script được trang nạp. Menu/backend authorization và quyền cấp thật chưa nằm trong sweep.

| Module | URL | Template | Pattern | JS module | CSS module | Grid | Filter | Form | Common bổ sung | Permission UI | Kiểm chứng | Finding |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Users | /users/login | templates/Users/login.php | Login | — | — | — | Theo màn hình | — | — | Route/menu | SMOKE PASS fixture | — |
| AppContractTypes | /app-contract-types | templates/AppContractTypes/index.php | Standard CRUD | app-contract-types.js | — | 1 jqxGrid | formSearchAppContractTypes | formAppContractType | crud-ui.js | view, create, edit, delete | SMOKE PASS fixture | — |
| AttGradeTypes | /att-grade-types | templates/AttGradeTypes/index.php | Configuration Screen | attendance-configuration-fields.js, att-grade-types.js | — | 1 jqxGrid | formSearchAttGradeTypes | formAttGradeType | crud-ui.js | view, create, edit, delete | SMOKE PASS fixture | — |
| AttGrades | /att-grades | templates/AttGrades/index.php | Configuration Screen | attendance-configuration-fields.js, att-grades.js | — | 1 jqxGrid | formSearchAttGrades | formAttGrade | crud-ui.js, employee-lookup.js | view, create, edit, delete | SMOKE PASS fixture | — |
| Attendances | /attendances | templates/Attendances/index.php | Report + thao tác kỳ | attendances.js | — | 1 jqxGrid | formSearchAttendances | formAttendance, formAttendanceCalculation | crud-ui.js, employee-lookup.js, tree-dropdown.js | view, create, edit, delete, calculate | PARTIALLY_VERIFIED fixture | — |
| ContractTypes | /contract-types | templates/ContractTypes/index.php | Standard CRUD | contract-types.js | — | 1 jqxGrid | formSearchContractTypes | formContractType | crud-ui.js | view, create, edit, delete | SMOKE PASS fixture | P16-24 fixed |
| Contracts | /contracts | templates/Contracts/index.php | Full-page Form + Master–Detail | contracts.js | — | 1 jqxGrid | formSearchContracts | — | crud-ui.js, employee-lookup.js | view, create, edit, delete | PARTIALLY_VERIFIED fixture | — |
| Contracts | /contracts/add | templates/Contracts/profile.php | Full-page / master–detail | contracts.js | — | — | Theo màn hình | formContract | crud-ui.js, employee-lookup.js | Route/menu | PARTIALLY_VERIFIED fixture | — |
| Currencies | /currencies | templates/Currencies/index.php | Standard CRUD | — | — | — | Theo màn hình | — | — | Route/menu | SMOKE PASS fixture | — |
| Dashboard | / | templates/Dashboard/index.php | Dashboard | — | — | — | Theo màn hình | — | — | Route/menu | SMOKE PASS fixture | — |
| DemoCategories | /demo-categories | templates/DemoCategories/index.php | Standard CRUD | demo-categories.js | — | 1 jqxGrid | formSearchDemoCategories | formDemoCategory | crud-ui.js | view, create, edit, delete | SMOKE PASS fixture | — |
| DisciplineTypes | /discipline-types | templates/DisciplineTypes/index.php | Standard CRUD | discipline-types.js | — | 1 jqxGrid | formSearchDisciplineTypes | formDisciplineType | crud-ui.js | view, create, edit, delete | SMOKE PASS fixture | — |
| Disciplines | /disciplines | templates/Disciplines/index.php | Business CRUD | disciplines.js | — | 1 jqxGrid | formSearchDisciplines | formDiscipline | crud-ui.js, employee-lookup.js | view, create, edit, delete | SMOKE PASS fixture | — |
| DutyCreditRules | /duty-credit-rules | templates/DutyCreditRules/index.php | Standard CRUD | attendance-configuration-fields.js, duty-credit-rules.js | — | 1 jqxGrid | formSearchDutyCreditRules | formDutyCreditRule | crud-ui.js | view, create, edit, delete | SMOKE PASS fixture | — |
| DutyDailyAdjustments | /duty-daily-adjustments | templates/DutyDailyAdjustments/index.php | Read-only Grid | attendance-configuration-fields.js, duty-daily-adjustments.js | — | 1 jqxGrid | formSearchDutyDailyAdjustments | formDutyDailyAdjustment | crud-ui.js, employee-lookup.js | view, create, edit, delete | SMOKE PASS fixture | — |
| DutyPolicies | /duty-policies | templates/DutyPolicies/index.php | Standard CRUD | attendance-configuration-fields.js, duty-policies.js | — | 1 jqxGrid | formSearchDutyPolicies | formDutyPolicy | crud-ui.js, tree-dropdown.js | view, create, edit, delete | SMOKE PASS fixture | — |
| DutyRests | /duty-rests | templates/DutyRests/index.php | Business CRUD | attendance-configuration-fields.js, duty-rests.js | — | 1 jqxGrid | formSearchDutyRests | formDutyRest | crud-ui.js, employee-lookup.js | view, create, edit, delete, submit, approve, reject, cancel | SMOKE PASS fixture | — |
| DutyTypes | /duty-types | templates/DutyTypes/index.php | Standard CRUD | attendance-configuration-fields.js, duty-types.js | — | 1 jqxGrid | formSearchDutyTypes | formDutyType | crud-ui.js | view, create, edit, delete | SMOKE PASS fixture | — |
| Educations | /educations | templates/Educations/index.php | Standard CRUD | educations.js | — | 1 jqxGrid | formSearchEducations | formEducation | crud-ui.js | view, create, edit, delete | SMOKE PASS fixture | — |
| EmployeeBankAccounts | /employee-bank-accounts | templates/EmployeeBankAccounts/index.php | Business CRUD | employee-bank-accounts.js | — | 1 jqxGrid | formSearchEmployeeBankAccounts | formEmployeeBankAccount | crud-ui.js, employee-lookup.js | view, create, edit, delete | SMOKE PASS fixture | — |
| EmployeeCertificates | /employee-certificates | templates/EmployeeCertificates/index.php | Business CRUD | employee-certificates.js | — | 1 jqxGrid | formSearchEmployeeCertificates | formEmployeeCertificate | crud-ui.js, employee-lookup.js | view, create, edit, delete | SMOKE PASS fixture | — |
| EmployeeDocumentRequests | /employee-document-requests | templates/EmployeeDocumentRequests/index.php | Business CRUD | employee-document-requests.js | — | 1 jqxGrid | formSearchEmployeeDocumentRequests | formEmployeeDocumentRequest | crud-ui.js, employee-lookup.js | view, create, edit, delete | SMOKE PASS fixture | — |
| EmployeeDuties | /employee-duties/calendar | templates/EmployeeDuties/calendar.php | Calendar | duty-calendar.js | — | — | Theo màn hình | formDutyCalendar | employee-lookup.js | Route/menu | PARTIALLY_VERIFIED fixture | — |
| EmployeeDuties | /employee-duties | templates/EmployeeDuties/index.php | Business CRUD | attendance-configuration-fields.js, employee-duties.js | — | 1 jqxGrid | formSearchEmployeeDuties | formEmployeeDuty | crud-ui.js, employee-lookup.js | view, create, edit, delete, submit, approve, reject, cancel | PARTIALLY_VERIFIED fixture | — |
| EmployeeGroups | /employee-groups | templates/EmployeeGroups/index.php | Standard CRUD | employee-groups.js | — | 1 jqxGrid | formSearchEmployeeGroups | formEmployeeGroup | crud-ui.js | view, create, edit, delete | SMOKE PASS fixture | — |
| EmployeeLevels | /employee-levels | templates/EmployeeLevels/index.php | Standard CRUD | employee-levels.js | — | 1 jqxGrid | formSearchEmployeeLevels | formEmployeeLevel | crud-ui.js | view, create, edit, delete | SMOKE PASS fixture | — |
| EmployeeQualifications | /employee-qualifications | templates/EmployeeQualifications/index.php | Business CRUD | employee-qualifications.js | — | 1 jqxGrid | formSearchEmployeeQualifications | formEmployeeQualification | crud-ui.js, employee-lookup.js | view, create, edit, delete | SMOKE PASS fixture | — |
| EmployeeTypes | /employee-types | templates/EmployeeTypes/index.php | Standard CRUD | employee-types.js | — | 1 jqxGrid | formSearchEmployeeTypes | formEmployeeType | crud-ui.js | view, create, edit, delete | SMOKE PASS fixture | — |
| Employees | /employees | templates/Employees/index.php | Full-page Form + Master–Detail | employees.js | — | 1 jqxGrid | formSearchEmployees | — | tree-dropdown.js, crud-ui.js | view, create, edit, delete | PARTIALLY_VERIFIED fixture | P16-24 fixed |
| Employees | /employees/add | templates/Employees/profile.php | Full-page / master–detail | employees-profile.js | — | — | Theo màn hình | employeeProfileForm | tree-dropdown.js | Route/menu | PARTIALLY_VERIFIED fixture | P16-24 fixed |
| Ethnics | /ethnics | templates/Ethnics/index.php | Standard CRUD | ethnics.js | — | 1 jqxGrid | formSearchEthnics | formEthnic | crud-ui.js | view, create, edit, delete | PARTIALLY_VERIFIED fixture | P16-25 fixed |
| FaultTypes | /fault-types | templates/FaultTypes/index.php | Standard CRUD | fault-types.js | — | 1 jqxGrid | formSearchFaultTypes | formFaultType | crud-ui.js | view, create, edit, delete | SMOKE PASS fixture | — |
| Graduations | /graduations | templates/Graduations/index.php | Standard CRUD | graduations.js | — | 1 jqxGrid | formSearchGraduations | formGraduation | crud-ui.js | view, create, edit, delete | SMOKE PASS fixture | — |
| JobTitles | /job-titles | templates/JobTitles/index.php | Standard CRUD | job-titles.js | — | 1 jqxGrid | formSearchJobTitles | formJobTitle | crud-ui.js | view, create, edit, delete | SMOKE PASS fixture | P16-24 fixed |
| LaborForms | /labor-forms | templates/LaborForms/index.php | Standard CRUD | labor-forms.js | — | 1 jqxGrid | formSearchLaborForms | formLaborForm | crud-ui.js | view, create, edit, delete | SMOKE PASS fixture | — |
| LaborTypes | /labor-types | templates/LaborTypes/index.php | Standard CRUD | labor-types.js | — | 1 jqxGrid | formSearchLaborTypes | formLaborType | crud-ui.js | view, create, edit, delete | SMOKE PASS fixture | — |
| LeaveDays | /leave-days | templates/LeaveDays/index.php | Business CRUD | attendance-configuration-fields.js, leave-days.js | — | 1 jqxGrid | formSearchLeaveDays | formLeaveDay | crud-ui.js, employee-lookup.js | view, create, edit, delete | PARTIALLY_VERIFIED fixture | — |
| LeaveTypes | /leave-types | templates/LeaveTypes/index.php | Configuration Screen | attendance-configuration-fields.js, leave-types.js | — | 1 jqxGrid | formSearchLeaveTypes | formLeaveType | crud-ui.js | view, create, edit, delete | SMOKE PASS fixture | — |
| OrgRosters | /org-rosters | templates/OrgRosters/index.php | Configuration Screen | attendance-configuration-fields.js, org-rosters.js | — | 1 jqxGrid | formSearchOrgRosters | formOrgRoster | crud-ui.js, tree-dropdown.js | view, create, edit, delete | PARTIALLY_VERIFIED fixture | — |
| OrgStructures | /org-structures | templates/OrgStructures/index.php | Master–Detail/cây | org-structures.js | — | 1 jqxGrid | formSearchOrgStructures | formOrgStructure | tree-dropdown.js, crud-ui.js | view, create, edit, delete | SMOKE PASS fixture | P16-24 fixed |
| Overtimes | /overtimes | templates/Overtimes/index.php | Business CRUD | attendance-configuration-fields.js, overtimes.js | — | 1 jqxGrid | formSearchOvertimes | formOvertime | crud-ui.js, employee-lookup.js | view, create, edit, delete | PARTIALLY_VERIFIED fixture | — |
| Permissions | /permissions | templates/Permissions/index.php | Matrix | permissions.js | permissions.css | — | Theo màn hình | — | — | Route/menu | SMOKE PASS fixture | — |
| Positions | /positions | templates/Positions/index.php | Standard CRUD | positions.js | — | 1 jqxGrid | formSearchPositions | formPosition | crud-ui.js | view, create, edit, delete | SMOKE PASS fixture | P16-24 fixed |
| ReasonResigns | /reason-resigns | templates/ReasonResigns/index.php | Standard CRUD | reason-resigns.js | — | 1 jqxGrid | formSearchReasonResigns | formReasonResign | crud-ui.js | view, create, edit, delete | SMOKE PASS fixture | — |
| Regions | /regions | templates/Regions/index.php | Standard CRUD | regions.js | — | 1 jqxGrid | formSearchRegions | formRegion | crud-ui.js | view, create, edit, delete | SMOKE PASS fixture | — |
| Religions | /religions | templates/Religions/index.php | Standard CRUD | religions.js | — | 1 jqxGrid | formSearchReligions | formReligion | crud-ui.js | view, create, edit, delete | SMOKE PASS fixture | — |
| RewardTypes | /reward-types | templates/RewardTypes/index.php | Standard CRUD | reward-types.js | — | 1 jqxGrid | formSearchRewardTypes | formRewardType | crud-ui.js | view, create, edit, delete | PARTIALLY_VERIFIED fixture | P16-25 fixed |
| Rewards | /rewards | templates/Rewards/index.php | Business CRUD | rewards.js | — | 1 jqxGrid | formSearchRewards | formReward | crud-ui.js, employee-lookup.js | view, create, edit, delete | SMOKE PASS fixture | — |
| Roles | /roles | templates/Roles/index.php | Standard CRUD | roles.js | roles.css | 1 jqxGrid | Theo màn hình | formRole | — | Route/menu | PARTIALLY_VERIFIED fixture | — |
| Rosters | /rosters | templates/Rosters/index.php | Configuration Screen | attendance-configuration-fields.js, rosters.js | — | 1 jqxGrid | formSearchRosters | formRoster | crud-ui.js, employee-lookup.js | view, create, edit, delete | SMOKE PASS fixture | — |
| Shifts | /shifts | templates/Shifts/index.php | Configuration Screen | attendance-configuration-fields.js, shifts.js | — | 1 jqxGrid | formSearchShifts | formShift | crud-ui.js | view, create, edit, delete | PARTIALLY_VERIFIED fixture | — |
| Users | /users | templates/Users/index.php | Full-page Form | users.js | users.css | 1 jqxGrid | formSearchUsers | — | — | Route/menu | SMOKE PASS fixture | — |
| Workdays | /workdays | templates/Workdays/index.php | Report + thao tác kỳ | workdays.js | — | 1 jqxGrid | formSearchWorkdays | — | crud-ui.js, employee-lookup.js, tree-dropdown.js | Route/menu | PARTIALLY_VERIFIED fixture | — |

Pages/home không có journey thực thi. Biến thể bổ sung gồm Employees Edit, Contracts Edit/Detail, Ethnics view-only, Attendance view-only và actor có quyền khi cờ vắng, Workdays cờ vắng. Browser fixture mới có thể mở file tests/browser/dropdown-label.html trong Chrome với bộ asset cục bộ. [Dropdown fixture](../../tests/browser/dropdown-label.html) · [Tổng kết Phase 16.3](../migration/phase-16-03-frontend-ui-regression-review.md)
