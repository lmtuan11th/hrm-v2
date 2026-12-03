# Phase 9 — Employee Records Review & Attendance Readiness

Ngày 03/12/2026 · **READY_FOR_PHASE_10 cho phạm vi cấu hình và kiểm thử ngoại tuyến**

Phase 8.9 đã được người dùng xác nhận hoàn thành. Đối chiếu working tree sạch ở `b23f982` trước đợt rà soát. Phase 9 bổ sung tài liệu, truy vấn thống kê chỉ đọc và quy chuẩn. Quyết định runtime còn được theo dõi riêng.

## Kết quả rà soát hồ sơ

**29 module có luồng nghiệp vụ V2**, đếm từ 28 màn hình độc lập đã đăng ký và AppendixContracts quản lý trong hợp đồng. Phạm vi gồm 19 danh mục, chín màn hình tổ chức/hồ sơ/nghiệp vụ và một detail. Core, Dashboard, DemoCategories và lookup độc lập không cộng vào số này. `IMPLEMENTED` thể hiện có luồng nguồn V2, `READY_FOR_MANUAL_ACCEPTANCE` thể hiện đủ code và bằng chứng ngoại tuyến, còn trạng thái DB/role live tách riêng. [Menu](../../config/menu.php) · [Inventory](module-inventory.md)

| Nhóm | Trạng thái Phase 9 | Tác động và quyết định |
| --- | --- | --- |
| OrgStructures và Employees | IMPLEMENTED / READY_FOR_MANUAL_ACCEPTANCE | Nguồn hồ sơ và cây scope. Phase 10 tái sử dụng ID/cây. Dữ liệu hiệu lực và quyền runtime chờ đối soát. |
| EmployeeQualifications, EmployeeCertificates, EmployeeBankAccounts, EmployeeDocumentRequests | IMPLEMENTED / READY_FOR_MANUAL_ACCEPTANCE | Màn hình Phase 7 đủ để nghiệm thu riêng. Khóa tài khoản và tệp thuộc quản trị hồ sơ/Payroll, không là đầu vào trực tiếp của Workday hoặc Attendance. |
| Rewards và Disciplines | IMPLEMENTED / READY_FOR_MANUAL_ACCEPTANCE | Đã làm ở Phase 7.7. Quyền `rewards.*`, `disciplines.*` gồm view/create/edit/delete và kiểm quyền tải theo module. Phụ thuộc Employee, người ký và catalogs RewardTypes/DisciplineTypes/FaultTypes. Giá trị DECIMAL, hồ sơ quyết định và mốc hiệu lực là đầu vào có thể dùng ở Payroll sau khi xác nhận quy tắc theo kỳ. [Review Phase 7.7](phase-07-07-rewards-disciplines-review.md) |
| Contracts và AppendixContracts | IMPLEMENTED / READY_FOR_MANUAL_ACCEPTANCE | Điều khoản gốc và phụ lục độc lập, gắn lịch sử đã có, kiểm cùng Employee. Hai runner V1 không đọc khoản tiền, bậc hoặc hợp đồng. |
| Currencies | IMPLEMENTED / READY_FOR_MANUAL_ACCEPTANCE | CRUD và lookup trong source. SQL DDL/seed/permission đã chuẩn bị. Cấu hình đích không loopback nên chưa kiểm bảng, seed và quyền đang áp dụng. Crosswalk GUID/ID và quyết định một mặc định chuyển theo backlog hợp đồng/Payroll. [Review Phase 8.9](phase-08-09-contract-refinement-review.md) |
| 18 danh mục trước Currency | IMPLEMENTED / READY_FOR_MANUAL_ACCEPTANCE | Ethnics, Religions, Educations, Graduations, LaborTypes, LaborForms, ReasonResigns, EmployeeLevels, EmployeeGroups, EmployeeTypes, JobTitles, Positions, Regions, RewardTypes, DisciplineTypes, FaultTypes, ContractTypes và AppContractTypes. |
| WorkHistories | PARTIALLY_IMPLEMENTED, LOOKUP_ONLY | V2 có ORM tra cứu theo Employee và kiểm quan hệ khi ghi hợp đồng. Chưa xác minh writer, màn hình điều chuyển hoặc quy tắc cùng giờ. Dữ liệu đọc là dependency chính của Roster/Attendance. |
| SalaryRanks/Details, Companies, Locations, Countries/Provinces/Districts/Wards, Nationalities, Banks, DocumentRequests | LOOKUP_ONLY | Giữ 11 nguồn đọc này theo consumer. WorkHistories ở dòng riêng. Phase 9 không phát sinh nhu cầu tạo CRUD mới cho nhóm này. |
| CostCenters, PayrollGroups, PayrollTables, AttGradeTypes | LOOKUP_ONLY trong hồ sơ đang có | AttGradeTypes sẽ có nghiệp vụ riêng ở Phase 10. Nhóm trung tâm chi phí/lương tiếp tục làm dữ liệu nền. Source chưa đủ để mở writer trong Phase 9. |
| Candidates và liên kết gán/gỡ Users–Employees | FUTURE_MODULE hoặc NOT_STARTED đối với writer | V2 giữ `candidate_id` và `users.employee_id` đã tồn tại. Tuyển dụng/chuyển ứng viên và gán/gỡ tài khoản đợi use case, quyền và xác nhận nghiệp vụ. ID Employee hoạt động bình thường cho Phase 10. |
| Documents, ShiftOvertimes và Processes | NOT_APPLICABLE cho màn hình riêng trong Phase 9 | Có bảng/ORM hoặc tham chiếu. Cần consumer và workflow xác nhận trước khi mở màn hình/writer. Documents khác loại giấy tờ DocumentRequests và nghiệp vụ EmployeeDocumentRequests đã có. |
| Pregnancies, Maternities, BusinessTrips | NOT_STARTED cho quản trị V2. Nguồn dữ liệu bắt buộc khi đối soát nhánh liên quan. | Rà nguồn nhập/đọc ở Phase 14/15. Hàng BusinessTrips Approved dùng ngày thực tế. Các bảng người đi và chi phí chờ use case riêng. |
| AttendanceLogs và writer thiết bị | BLOCKED cho tích hợp nguồn | V1 có Table đọc, chưa xác minh SQL Server nguồn, ánh xạ thẻ, de-dup, cursor, lịch chạy hoặc retry. Chặn mở writer chứ không chặn danh mục Phase 10. |

## WorkHistories, vòng đời và toàn vẹn

- V1 mở rộng cây hiện tại cho phạm vi nhân viên, nhưng OrgRoster fallback dùng `work_histories.org_structure_id` tại 00:00. Attendance chọn WorkHistory theo cuối kỳ và có thể lưu NULL. Duty chọn trước 23:59:59 và xét `date_expiry`. Roster/Attendance không xét expiry trong lựa chọn lịch sử tương ứng. Hai runner nạp cờ 0/NULL, loại cờ 1. Thiếu lịch sử khiến fallback OrgRoster rỗng, lịch cá nhân vẫn được xét trước. Hàng trùng giờ chưa có khóa phụ. [Quá trình công tác](../business/work-history-management.md) · [Phụ thuộc tính công](../business/attendance-calculation-dependencies.md)
- Employees lưu trạng thái, mã, mã thẻ và snapshot hồ sơ. `AttendanceLogs.employee_id` là input đã map của Workday. Workday bắt đầu từ ngày vào làm và bỏ từ ngày nghỉ việc. Attendance All lọc thêm biên ngày nghỉ so đầu tháng, còn explicit IDs theo nhánh tồn tại và cờ xóa. Grade lấy từ AttGrades theo ngày/kỳ. Khác biệt giữa hoàn toàn thiếu tập grade và thiếu kiểu tại một ngày đã ghi rõ để kiểm hồi quy. [Mapping vòng đời](attendance-dependencies.md)
- Đã chuẩn bị thống kê chỉ đọc cho quan hệ nhân sự, địa chỉ, hợp đồng, WorkHistory, salary, currency và bảng công. Thống kê phân biệt NULL, 0, ID âm, thiếu đích, đích xóa/NULL, sai cha và nhóm trùng. Kết quả runtime **NOT_TESTED** vì host hiện ngoài loopback. SQL đã kiểm logic tổng hợp với dữ liệu giả trong SQLite, có chuyển cú pháp YEAR_MONTH cho fixture. [SQL hồ sơ/chấm công](../../data/phase_09_integrity.sql) · [SQL currency](../../data/phase_09_currency_integrity.sql) · [Mapping vật lý](attendance-database-mapping.md)

## Kiến trúc, rủi ro và điều kiện chuyển phase

- Ghi nhận hai runner và CLI/web tương ứng, các module cấu hình, lịch, phép, OT, trực và nguồn ngoại lệ. Phân kỳ 10 cấu hình, 11 lịch, 12 phép/OT, 13 trực, 14 log/Workdays, 15 Attendance và 16 đối soát. Các test case đều có căn cứ PHP V1. Chưa thu golden từng dòng. Hai command và scheduler chưa chạy trong Phase 9. [Kiểm kê Attendance](attendance-module-inventory.md) · [Kiến trúc và tích hợp](../business/attendance-architecture.md) · [Regression](../testing/attendance-regression-plan.md)
- Rủi ro cần quyết định trước ghi gồm thay header từng sửa tay khi tính lại, thiếu writer và tie của WorkHistory, thiếu khóa/đối soát khi hai tuyến ghi Workdays, và metadata cờ Duty có thể thiếu do ghi đè result. Phase 9 ghi phạm vi ảnh hưởng vào backlog. Các dòng cần đối soát ở nghiệp vụ sau giữ trạng thái `NEEDS_BUSINESS_CONFIRMATION`, `NOT_TESTED` hoặc `BLOCKED` tương ứng.
- UI review xác nhận các mẫu horizontal filter, jQuery Common, org tree single/multi, Employee Lookup, currency và modal/full-page. Bố cục Card/tab và cột thao tác được ghi thành chuẩn. Danh mục cũ có action đặt sau cột dữ liệu, ví dụ RewardTypes, được đưa vào backlog vì chưa chặn nghiệp vụ. [Quy chuẩn UI](../development/hrm-ui-standard.md) · [Backlog](technical-backlog.md)
- Phase 10 giới hạn **Shifts, AttGradeTypes, AttGrades** và lookup đọc tối thiểu LeaveTypes/Holidays. Nguồn/permission đã xác minh đủ để bắt đầu trên test độc lập. DB dùng chung, WorkHistory writer, đồng bộ log và ghi bảng công thuộc các đợt nghiệm thu sau. [Readiness Phase 10](phase-10-readiness-review.md) · [Kế hoạch](attendance-migration-plan.md)

## Kiểm thử và thay đổi

| Kiểm thử hoặc kiểm tra | Kết quả |
| --- | --- |
| PHPUnit toàn bộ V2 ngoại tuyến | **PASS 187 test, 2.009 assertion**. Bao phủ System Core, Master Data, OrgStructures, Employees/WorkHistory reference, hồ sơ Phase 7, Rewards/Disciplines, Contracts/AppendixContracts, Currency và OptionService. Bootstrap dùng cấu hình test riêng và fixture ghi trên SQLite in-memory. |
| Common Tree Dropdown Chrome | **PASS** fixture dùng chung cho cây. |
| Hai truy vấn audit | **PASS** kiểm bằng fixture SQLite synthetic về nhóm thống kê. MySQL runtime chưa thực thi. |
| Runtime role, bảng/seed Currencies, dữ liệu toàn vẹn thực tế | **NOT_TESTED**, chờ local đã xác minh. |
| Importer, counter log thật, scheduler, chạy Workday/Attendance, parity V1/V2 và ghi MySQL | **NOT_TESTED**. Writer log chưa có nguồn để thử. |

Tạo [Phase 9 Review](phase-09-employee-records-review.md), [Phase 10 Readiness](phase-10-readiness-review.md), [Attendance Inventory](attendance-module-inventory.md), [Dependencies](attendance-dependencies.md), [Database Mapping](attendance-database-mapping.md), [Lộ trình](attendance-migration-plan.md), [Kiến trúc](../business/attendance-architecture.md), [Quy tắc tính](../business/attendance-calculation-dependencies.md), [Test Strategy](../testing/attendance-regression-plan.md) và hai file SQL thống kê ở trên. Cập nhật [Inventory chung](module-inventory.md), [Dependencies chung](module-dependencies.md), [Lộ trình chung](migration-plan.md), [Tiến độ](migration-progress.md), [Readiness trước Phase 9](phase-09-readiness-review.md), [Backlog](technical-backlog.md), [Workday](../business/workday-analysis.md), [WorkHistories](../business/work-history-management.md), [UI](../development/hrm-ui-standard.md) và [AGENTS](../../AGENTS.md). Toàn bộ thay đổi nằm trong HRM V2.
