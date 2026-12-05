# Phase 16.2 — Kết quả hồi quy backend

## 16.2.B — System Core và Common

PASS 77 tests / 323 assertions trong lượt nhóm B trước khi bổ sung ca CLI CreateAdmin với ApplicationConfigurationTest, StarterCoreTest, AdministrativeRolesTest, PermissionServiceTest và DemoCategories. Bao phủ login hợp lệ/sai mật khẩu, session inactive/foreign, logout POST/CSRF, role grant, user deny, deny request trực tiếp, API opt-in và account employee_id giữ nguyên. Bộ test role mới dùng Policy thật, HTTP integration và SQLite. P16-21 tái hiện ba ca lọc "0" trước khi sửa và PASS sau khi dùng chuẩn lọc chuỗi chung. Canh quyền theo role kết hợp scope runtime và luồng ghi ADMIN có khóa InnoDB để 16.4/16.5.

## 16.2.C — Master Data, OptionService và tổ chức

PASS 91 tests / 1.203 assertions với Ethnics, MasterDataBatchOneTest, PhaseFourCatalogTest, OrgStructuresTest và ReferenceOptionServiceTest. Kiểm các case có coverage thực tế gồm unique Ethnics, index thường/audit dạng chuỗi/NULL active ở Batch 1, lookup Graduation/JobTitles, LaborForms và EmployeeLevels decimal, chặn xóa theo reference, layout API Tree, các nhánh cha/con và kiểm vòng. SalaryRanks/SalaryRankDetails, địa chỉ và danh mục phụ kiểm tại lookup/consumer. Độ chính xác MySQL và quy tắc dữ liệu runtime nằm ở 16.4. Ca catalog có model assertions riêng không được tính là đã chạy đủ CRUD trên từng endpoint.

## 16.2.D — Employees, WorkHistories, hồ sơ và hợp đồng

PASS 24 tests / 511 assertions với EmployeesTest, EmployeeProfessionalRecordsTest, EmployeeDecisionsTest và ContractManagementTest. Kiểm partial update và các nhóm thông tin giữ nguyên, địa chỉ cũ nullable, scope tổ chức, audit, WorkHistories hiện có vẫn giữ, role/tệp fixture, parent phụ lục, currency historical ID, rollback default currency, precision chuỗi amount. WorkHistories là lookup/reader V2 và có ca effective-date resolver. Luân chuyển, gán lịch sử qua writer và transaction nhiều bảng chưa có workflow V2 đã duyệt. Dữ liệu ẩn danh, nhiều lịch sử cùng timestamp, lịch kỳ đã chốt và quyền PII tiếp tục mở.

## 16.2.E — Cấu hình chấm công, Leave, OT và Duty

PASS 20 tests / 582 assertions với AttendanceConfigurationTest, RosterManagementTest, LeaveOvertimeManagementTest và DutyManagementTest. Kiểm 00:00 và ca qua ngày, effective timestamp, enum và chu kỳ tuần, roster đã lưu, scope đơn vị, leave range, OT 4 slots và type/shift ID, approver, transition và rollback tạo nghỉ trực. Cờ Duty phân tích và credit độc lập được kiểm tiếp ở Workdays/Attendance. Ngày lễ, thai kỳ và công tác là nguồn reader; các nghiệp vụ phụ thuộc nguồn thật sẽ được nghiệm thu ở 16.4/16.6.

## 16.2.F — Attendance, Services, CLI và persistence

PASS 25 tests / 245 assertions trong final suite với WorkdaysTest và AttendancesTest. P16-01 có 5 ca đỏ trước sửa và PASS sau sửa, gồm HTTP calculate, CLI calculate, Manual add/edit/delete khi thiếu key. Bổ sung 2 assertions kiểm Workdays thiếu key qua HTTP và CLI. Preview thành công và các bảng đích không đổi. Các case cờ bật, replacement false, Manual, lỗi giữa batch, Worker active lock, precision, historical, IDs và source Workdays giữ kết quả kiểm hiện có.

Golden PHP V1/V2 đã chạy riêng trong process SQLite cô lập. Workday 25/25 ca, toàn bộ JSON ổn định bằng nhau gồm raw reader, preview, ghi và rows (22 case sinh kết quả). Attendance 25/25 ca, JSON ISO bằng nhau gồm preview, save fields, stale preview, recalculate và ba bảng đích (16 case được tính). Resolver roster PASS 23/23 trên mỗi checkout. Các timestamp audit biến động được bỏ bởi harness sẵn có. Đây là kiểm thực thi PHP trên synthetic fixtures. MySQL, SQL Server và Scheduler vẫn chưa được chạy.

CreateAdmin dùng parser và locator fixture, pass khi role ADMIN có hiệu lực, ghi password hash và liên kết join đúng. Từ chối thiếu role ADMIN và username đã tồn tại. Hai lệnh chấm công dùng ConsoleIo mock và service thật. CreateAdmin vẫn phụ thuộc locator ứng dụng khi được gọi qua CLI vận hành, nên target runtime cần phê duyệt trước khi sử dụng.

## 16.2.G — Final suite

| Lượt | Tests | Assertions | PASS | FAIL | Error | Skip | Incomplete | Warning | Thời gian | Peak memory |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Baseline | 227 | 2.810 | 227 | 0 | 0 | 0 | 0 | 0 | 7,396 s | 48 MB |
| Final | 238 | 2.874 | 238 | 0 | 0 | 0 | 0 | 0 | 9,347 s | 48 MB |

Tăng 11 ca và 64 assertions. Các nhóm có bộ lọc riêng dùng để chẩn đoán và có thể trùng với final suite. Tổng dưới đây lấy từ JUnit lượt cuối, mỗi test thuộc một class.

| Test class | Chạy | Assertions | Pass | Fail / error |
| --- | --- | --- | --- | --- |
| `ApplicationConfigurationTest` | 1 | 11 | 1 | 0 |
| `AdministrativeRolesTest` | 5 | 33 | 5 | 0 |
| `AttendanceConfigurationTest` | 5 | 141 | 5 | 0 |
| `AttendancesTest` | 17 | 140 | 17 | 0 |
| `ContractManagementTest` | 7 | 178 | 7 | 0 |
| `DemoCategoriesControllerTest` | 22 | 146 | 22 | 0 |
| `DutyManagementTest` | 6 | 137 | 6 | 0 |
| `EmployeeDecisionsTest` | 5 | 117 | 5 | 0 |
| `EmployeeProfessionalRecordsTest` | 6 | 103 | 6 | 0 |
| `EmployeesTest` | 6 | 113 | 6 | 0 |
| `EthnicsControllerTest` | 16 | 127 | 16 | 0 |
| `LeaveOvertimeManagementTest` | 4 | 152 | 4 | 0 |
| `MasterDataBatchOneTest` | 27 | 844 | 27 | 0 |
| `OrgStructuresTest` | 3 | 77 | 3 | 0 |
| `RosterManagementTest` | 5 | 152 | 5 | 0 |
| `StarterCoreTest` | 11 | 58 | 11 | 0 |
| `WorkdaysTest` | 8 | 105 | 8 | 0 |
| `DemoCategoriesValidationTest` | 29 | 40 | 29 | 0 |
| `EthnicsValidationTest` | 15 | 25 | 15 | 0 |
| `PhaseFourCatalogTest` | 13 | 63 | 13 | 0 |
| `PermissionServiceTest` | 10 | 45 | 10 | 0 |
| `ReferenceOptionServiceTest` | 17 | 67 | 17 | 0 |

### Chất lượng test và giới hạn

- JUnit cuối có 238 testcase và không có case 0 assertions. Ca gate và partial update kiểm record cụ thể hoặc số hàng. Test quyền Core mới dùng HTTP trực tiếp và Policy thật. Mock được giới hạn vào datasource, ConsoleIo hoặc kết quả truy vấn khi cần. Không đổi expected để PASS.
- Golden dùng kết quả PHP V1/V2 thực thi trên fixture tổng hợp. So sánh ổn định bao gồm output lưu và các nhánh lịch sử. Chưa kiểm fixture nguồn C#, dữ liệu thật ẩn danh hoặc adapter DATETIME trên MySQL ở lượt này.
- Login Core mô phỏng finder bằng mock và kiểm hasher/session thật. Cấu hình, API, policy và model có mức bao phủ khác nhau theo module. Fixture SQLite không chứng minh khả năng khóa nhiều transaction InnoDB hoặc lưu DECIMAL MySQL.
- Code coverage theo dòng/nhánh **NOT_TESTED**. Hồ sơ chạy cô lập tắt Xdebug. Browser, MySQL integration, SQL Server, Scheduler, migrations/SQL patches và concurrency/load **NOT_TESTED** hoặc **BLOCKED** theo từng gate.

[Báo cáo module và bàn giao](../migration/phase-16-02-backend-regression-review.md) · [Findings](backend-regression-findings.md)
