# Phase 16.3 — Checklist browser và UI

Phase 16.1 xác minh source và pattern. Tất cả check dưới đây ở trạng thái NOT_TESTED trên ứng dụng thật tại baseline b8b8d43. 40 Chrome checks của Phase 15 dùng HTML và API mock. Test data dùng fixture hoặc môi trường test được duyệt.

| ID | Màn hình | Kiểm tra | Input và cách quan sát |
| --- | --- | --- | --- |
| UI-01 | Core / tất cả | Đúng focus, loading, empty, flash và error. Back/refresh sau session timeout; phân quyền menu và màn hình. | Desktop và mobile, user chưa đăng nhập, chỉ xem và quản trị |
| UI-02 | Danh mục chuẩn | Mỗi nghiệp vụ có màn riêng; cột thao tác đầu/pinned khi cần; filter ngang 3–4 cột desktop, wrap mobile; search/reset với giá trị 0/NULL. | Ethnics làm mẫu, đối chiếu các danh mục cũ như RewardTypes |
| UI-03 | CRUD modal | Add/edit dùng chung modal, đóng/mở không giữ dữ liệu cũ, invalid giữ focus, showError và 422 field; hai lần click chỉ một write. | Dùng CrudCommon.withButton; test submit lặp, modal reopen và role view-only |
| UI-04 | Control ngày/giờ | Date qua JqxCommon.initDate, DateTime giữ giờ, Time giữ 00:00, ngày null, ca qua ngày, placeholder tiếng Việt. | Shifts, AttGrades, LeaveDays, Overtimes, Workdays, Attendance |
| UI-05 | Shared Grid/Form | FormCommon/FormSearch, GridCommon/GridLayout, CrudUI. Grid hiển thị text đã escape, số thứ tự và đúng content khi resize. | Chrome/Edge, dataset 0/1/nhiều, text dài/ký tự đặc biệt |
| UI-06 | Cây và lookup | OrgStructureTree single/multi, check all/cascade, popup modal không cắt, close/reset, theo parent. Employee Lookup chỉ theo consumer thực. | OrgStructures, Employees, OrgRosters, Workdays, Attendance, Duty |
| UI-07 | Profile và hợp đồng | Full-page và Master–Detail, 8 nhóm Employees, spacing/padding 16–24 px, amount/currency cùng hàng, phụ lục theo parent, thông tin lịch sử/ảnh. | Check tab, readonly fields, stored ID và amount scale. Các label ID kỹ thuật là follow-up |
| UI-08 | Business CRUD/workflow | Leave/OT/Duty đúng status label, quyền action, attachment download, chọn ca/people/approver, undo và thông báo lỗi. | Actor mỗi state, scope ngoài, disable/mất session, calendar khi data rỗng |
| UI-09 | Attendance Report | Filter period và scope tường minh, permission cho preview/calculate/manual, guard ngoài UI, trạng thái loading/empty và dữ liệu di động. | Workdays/Attendances CLI không qua UI; kiểm preview/test fixtures, role chỉ xem và cờ test |
| UI-10 | Read-only / matrix | DutyDailyAdjustments, Permissions Role/User matrix, Dashboard. Khóa tương tác không cấp phép, chọn actor/state hiển thị chính xác. | Positive/negative role, zero/empty, keyboard, paging hoặc scroll |

## Hàng đợi theo màn hình

| Module | Template | Pattern | Fingerprint | Status |
| --- | --- | --- | --- | --- |
| AppContractTypes | `templates/AppContractTypes/index.php` | Standard CRUD | UI-01/02/03/05 | NOT_TESTED |
| AttGradeTypes | `templates/AttGradeTypes/index.php` | Configuration Screen | UI-01/02/03/05 | NOT_TESTED |
| AttGrades | `templates/AttGrades/index.php` | Configuration Screen | UI-01/02/03/05 | NOT_TESTED |
| Attendances | `templates/Attendances/index.php` | Report + thao tác kỳ | UI-01/04/06/09 | NOT_TESTED |
| ContractTypes | `templates/ContractTypes/index.php` | Standard CRUD | UI-01/02/03/05 | NOT_TESTED |
| Contracts | `templates/Contracts/index.php` | Business CRUD | UI-01/04/06/07 | NOT_TESTED |
| Contracts | `templates/Contracts/profile.php` | Full-page Form + Master–Detail | UI-01/04/06/07 | NOT_TESTED |
| Currencies | `templates/Currencies/index.php` | Standard CRUD | UI-01/02/03/05 | NOT_TESTED |
| Dashboard | `templates/Dashboard/index.php` | Dashboard | UI-01/10 | NOT_TESTED |
| DemoCategories | `templates/DemoCategories/index.php` | Standard CRUD | UI-01/02/03/05 | NOT_TESTED |
| DisciplineTypes | `templates/DisciplineTypes/index.php` | Standard CRUD | UI-01/02/03/05 | NOT_TESTED |
| Disciplines | `templates/Disciplines/index.php` | Business CRUD | UI-01/02/03/05 | NOT_TESTED |
| DutyCreditRules | `templates/DutyCreditRules/index.php` | Standard CRUD | UI-01/04/06/08 | NOT_TESTED |
| DutyDailyAdjustments | `templates/DutyDailyAdjustments/index.php` | Read-only Grid | UI-01/04/06/08 | NOT_TESTED |
| DutyPolicies | `templates/DutyPolicies/index.php` | Standard CRUD | UI-01/04/06/08 | NOT_TESTED |
| DutyRests | `templates/DutyRests/index.php` | Business CRUD | UI-01/04/06/08 | NOT_TESTED |
| DutyTypes | `templates/DutyTypes/index.php` | Standard CRUD | UI-01/04/06/08 | NOT_TESTED |
| Educations | `templates/Educations/index.php` | Standard CRUD | UI-01/02/03/05 | NOT_TESTED |
| EmployeeBankAccounts | `templates/EmployeeBankAccounts/index.php` | Business CRUD | UI-01/02/03/05 | NOT_TESTED |
| EmployeeCertificates | `templates/EmployeeCertificates/index.php` | Business CRUD | UI-01/02/03/05 | NOT_TESTED |
| EmployeeDocumentRequests | `templates/EmployeeDocumentRequests/index.php` | Business CRUD | UI-01/02/03/05 | NOT_TESTED |
| EmployeeDuties | `templates/EmployeeDuties/calendar.php` | Calendar | UI-01/02/03/05 | NOT_TESTED |
| EmployeeDuties | `templates/EmployeeDuties/index.php` | Business CRUD | UI-01/02/03/05 | NOT_TESTED |
| EmployeeGroups | `templates/EmployeeGroups/index.php` | Standard CRUD | UI-01/02/03/05 | NOT_TESTED |
| EmployeeLevels | `templates/EmployeeLevels/index.php` | Standard CRUD | UI-01/02/03/05 | NOT_TESTED |
| EmployeeQualifications | `templates/EmployeeQualifications/index.php` | Business CRUD | UI-01/02/03/05 | NOT_TESTED |
| EmployeeTypes | `templates/EmployeeTypes/index.php` | Standard CRUD | UI-01/02/03/05 | NOT_TESTED |
| Employees | `templates/Employees/index.php` | Business CRUD | UI-01/04/06/07 | NOT_TESTED |
| Employees | `templates/Employees/profile.php` | Full-page Form + Master–Detail | UI-01/04/06/07 | NOT_TESTED |
| Ethnics | `templates/Ethnics/index.php` | Standard CRUD | UI-01/02/03/05 | NOT_TESTED |
| FaultTypes | `templates/FaultTypes/index.php` | Standard CRUD | UI-01/02/03/05 | NOT_TESTED |
| Graduations | `templates/Graduations/index.php` | Standard CRUD | UI-01/02/03/05 | NOT_TESTED |
| JobTitles | `templates/JobTitles/index.php` | Standard CRUD | UI-01/02/03/05 | NOT_TESTED |
| LaborForms | `templates/LaborForms/index.php` | Standard CRUD | UI-01/02/03/05 | NOT_TESTED |
| LaborTypes | `templates/LaborTypes/index.php` | Standard CRUD | UI-01/02/03/05 | NOT_TESTED |
| LeaveDays | `templates/LeaveDays/index.php` | Business CRUD | UI-01/04/06/08 | NOT_TESTED |
| LeaveTypes | `templates/LeaveTypes/index.php` | Configuration Screen | UI-01/04/06/08 | NOT_TESTED |
| OrgRosters | `templates/OrgRosters/index.php` | Configuration Screen | UI-01/02/03/05 | NOT_TESTED |
| OrgStructures | `templates/OrgStructures/index.php` | Master–Detail/cây | UI-01/02/03/05 | NOT_TESTED |
| Overtimes | `templates/Overtimes/index.php` | Business CRUD | UI-01/04/06/08 | NOT_TESTED |
| Pages | `templates/Pages/home.php` | Legacy stub | Stub, xác nhận route không dùng | NOT_APPLICABLE browser journey |
| Permissions | `templates/Permissions/index.php` | Matrix | UI-01/10 | NOT_TESTED |
| Positions | `templates/Positions/index.php` | Standard CRUD | UI-01/02/03/05 | NOT_TESTED |
| ReasonResigns | `templates/ReasonResigns/index.php` | Standard CRUD | UI-01/02/03/05 | NOT_TESTED |
| Regions | `templates/Regions/index.php` | Standard CRUD | UI-01/02/03/05 | NOT_TESTED |
| Religions | `templates/Religions/index.php` | Standard CRUD | UI-01/02/03/05 | NOT_TESTED |
| RewardTypes | `templates/RewardTypes/index.php` | Standard CRUD | UI-01/02/03/05 | NOT_TESTED |
| Rewards | `templates/Rewards/index.php` | Business CRUD | UI-01/02/03/05 | NOT_TESTED |
| Roles | `templates/Roles/index.php` | Standard CRUD | UI-01/02/03/05 | NOT_TESTED |
| Rosters | `templates/Rosters/index.php` | Configuration Screen | UI-01/02/03/05 | NOT_TESTED |
| Shifts | `templates/Shifts/index.php` | Configuration Screen | UI-01/02/03/05 | NOT_TESTED |
| Users | `templates/Users/index.php` | Standard CRUD | UI-01/02/03/05 | NOT_TESTED |
| Users | `templates/Users/login.php` | Full-page Form | UI-01/02/03/05 | NOT_TESTED |
| Workdays | `templates/Workdays/index.php` | Report + thao tác kỳ | UI-01/04/06/09 | NOT_TESTED |

So sánh trên Chrome/Edge desktop và mobile viewport 360–400 px, tablet khoảng 768 px, desktop 1280 px trở lên. Ghi browser, viewport, route, role, fixture, network status, screenshot đã bỏ PII, expected/actual và retest. Các điểm cần chú ý khi review Common gồm modal tree 11.9, dropdown selectionRenderer Employees, thứ tự cột của catalog cũ, nhãn ID/enum trong profile và sự khác nhau giữa bộ lọc báo cáo với CRUD. Những khác biệt đã quan sát cần tái hiện trên browser trước khi xếp thành lỗi. [Chuẩn UI](../development/hrm-ui-standard.md) · [Screen inventory](../migration/screen-inventory.md)


## Phase 16.3 — Kết quả và phần nghiệm thu thủ công

Smoke-load qua Chrome và kiểm tương tác theo nhóm trọng yếu trên HTML Cake render và HTTP mock. Xem kết quả theo từng route, viewport, CSS/JS, form và quyền trong [Browser regression report](browser-regression-report.md). Các dòng NOT_TESTED phía trên là trạng thái baseline lúc lập checklist. Môi trường HRM thật vẫn chưa nghiệm thu.

Manual trên test app được phê duyệt cần kiểm login/logout, timeout phiên thật, menu theo role, role và quyền thực từng route, lưu/xóa trên synthetic data, import/export/tệp khi có nghiệp vụ, overlay nhiều thiết bị và dữ liệu danh mục dài. Đối chiếu thêm filter "0", tree modal, tab có validation, contract currency lịch sử, chuyển phụ lục đúng cha, ca qua ngày, trạng thái preview Attendance và lỗi 403/422. Mọi thao tác ghi cần xác minh datasource test trước khi chạy.

## Phase 16.3.1 — Dialog SweetAlert2

- Kiểm dialog xóa với nhãn tiếng Việt, warning, hai màu nút và focus Cancel. Cancel, Escape hoặc click nền không gửi request. Khi xác nhận chỉ có một request đúng method, ID và payload. API lỗi giữ PNotify và không refresh sai.
- Với Bootstrap Modal, kiểm popup ở trên backdrop, focus quay về nút gọi, dữ liệu form và scroll giữ nguyên. Sau khi đóng, không còn overlay. Luồng Attendance kiểm bản xem trước còn hiệu lực. Workdays vẫn cảnh báo bảo toàn dòng Manual và cờ ghi vắng vẫn chỉ cho xem trước.
- Kết quả fixture Chrome 69/69 assertions và 42/42 test luồng xóa Node VM. Browser với phiên đăng nhập, grants và datasource thật vẫn NOT_TESTED. [Inventory và bằng chứng](../migration/phase-16-03-01-sweetalert2-dialog-standardization.md)
