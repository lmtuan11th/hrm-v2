# Phase 16.2 — Backend Regression Testing & Business Logic Verification

**READY_FOR_PHASE_16_3** cho hồi quy frontend với profile test cô lập. Phạm vi backend có thể chạy an toàn đã hoàn thành. Ghi runtime **BLOCKED**, tích hợp MySQL/SQL Server **BLOCKED**, Payroll **WAITING_FOR_BUSINESS_REQUIREMENTS**.

## A. Baseline

V2 b8b8d43, V1 a762abf, Starter 92db10f. PHP 8.2.12 và PHPUnit 10.5.66. Baseline 227/227 tests, 2.810 assertions sau khi nạp driver biên dịch MySQL. Lượt SQLite-only gặp 12 lỗi môi trường tại constructor Cake Mysql. Test bootstrap không config alias runtime. HTTP integration và DDL/DML synthetic chạy cô lập. [Baseline](../testing/backend-regression-baseline.md)

## B. Kết quả theo module

Các số X/Y chỉ tổng ca chạy và PASS của **lớp test** có ca cho module. Một lớp chia sẻ với các module khác được ghi lặp để tra cứu, không cộng các dòng. PARTIALLY_VERIFIED là mức module, với các nhánh liệt kê có bằng chứng offline. Trạng thái production là riêng.

| Module | Implementation | Backend verification | Class chạy / pass | Fail cuối | Finding / fix | Phạm vi và phần còn lại |
| --- | --- | --- | --- | --- | --- | --- |
| Dashboard | IMPLEMENTED | PARTIALLY_VERIFIED | StarterCoreTest 11/11 | 0 | — | Landing xác thực, render menu/header. |
| Users | IMPLEMENTED | PARTIALLY_VERIFIED | StarterCoreTest 11/11, AdministrativeRolesTest 5/5 | 0 | — | Login đúng/sai, session, logout CSRF và giữ employee_id. HTTP CRUD và concurrency runtime còn thiếu ca. |
| Roles | IMPLEMENTED | PARTIALLY_VERIFIED | AdministrativeRolesTest 5/5, StarterCoreTest 11/11, PermissionServiceTest 10/10 | 0 | P16-21 FIXED | Lọc 0 và grant/deny đã kiểm. InnoDB assign/rollback còn mở. |
| Permissions | IMPLEMENTED | PARTIALLY_VERIFIED | AdministrativeRolesTest 5/5, StarterCoreTest 11/11, PermissionServiceTest 10/10 | 0 | P16-21 FIXED | Direct API, role grant và user deny. Ghi ma trận thành công với FOR UPDATE chưa kiểm MySQL. |
| Ethnics | IMPLEMENTED | PARTIALLY_VERIFIED | EthnicsControllerTest 16/16, EthnicsValidationTest 15/15 | 0 | — | HTTP CRUD, unique code, xóa mềm và search/rules. |
| Religions | IMPLEMENTED | PARTIALLY_VERIFIED | MasterDataBatchOneTest 27/27 | 0 | — | HTTP CRUD, validation/rules theo schema fixture, audit chuỗi và active NULL. |
| Educations | IMPLEMENTED | PARTIALLY_VERIFIED | MasterDataBatchOneTest 27/27 | 0 | — | CRUD, FK Graduation, NULL active và audit chuỗi. |
| Graduations | IMPLEMENTED | PARTIALLY_VERIFIED | MasterDataBatchOneTest 27/27 | 0 | — | HTTP CRUD, validation/rules theo schema fixture, audit chuỗi và active NULL. |
| LaborTypes | IMPLEMENTED | PARTIALLY_VERIFIED | MasterDataBatchOneTest 27/27 | 0 | — | HTTP CRUD, validation/rules theo schema fixture, audit chuỗi và active NULL. |
| LaborForms | IMPLEMENTED | PARTIALLY_VERIFIED | MasterDataBatchOneTest 27/27 | 0 | — | CRUD, JobTitles lookup và scale 4 ở bonus_rate. |
| ReasonResigns | IMPLEMENTED | PARTIALLY_VERIFIED | MasterDataBatchOneTest 27/27 | 0 | — | HTTP CRUD, validation/rules theo schema fixture, audit chuỗi và active NULL. |
| EmployeeLevels | IMPLEMENTED | PARTIALLY_VERIFIED | MasterDataBatchOneTest 27/27 | 0 | — | CRUD và so ngưỡng salary chính xác qua rules. |
| EmployeeGroups | IMPLEMENTED | PARTIALLY_VERIFIED | MasterDataBatchOneTest 27/27 | 0 | — | HTTP CRUD, validation/rules theo schema fixture, audit chuỗi và active NULL. |
| EmployeeTypes | IMPLEMENTED | PARTIALLY_VERIFIED | MasterDataBatchOneTest 27/27 | 0 | — | HTTP CRUD, validation/rules theo schema fixture, audit chuỗi và active NULL. |
| Regions | IMPLEMENTED | PARTIALLY_VERIFIED | MasterDataBatchOneTest 27/27, PhaseFourCatalogTest 13/13 | 0 | — | HTTP danh mục, field/lookup và chặn xóa tham chiếu theo module. |
| Positions | IMPLEMENTED | PARTIALLY_VERIFIED | MasterDataBatchOneTest 27/27, PhaseFourCatalogTest 13/13 | 0 | — | HTTP danh mục, field/lookup và chặn xóa tham chiếu theo module. |
| JobTitles | IMPLEMENTED | PARTIALLY_VERIFIED | MasterDataBatchOneTest 27/27, PhaseFourCatalogTest 13/13 | 0 | — | HTTP danh mục, field/lookup và chặn xóa tham chiếu theo module. |
| ContractTypes | IMPLEMENTED | PARTIALLY_VERIFIED | MasterDataBatchOneTest 27/27, PhaseFourCatalogTest 13/13 | 0 | — | HTTP danh mục, field/lookup và chặn xóa tham chiếu theo module. |
| AppContractTypes | IMPLEMENTED | PARTIALLY_VERIFIED | MasterDataBatchOneTest 27/27, PhaseFourCatalogTest 13/13 | 0 | — | HTTP danh mục, field/lookup và chặn xóa tham chiếu theo module. |
| RewardTypes | IMPLEMENTED | PARTIALLY_VERIFIED | MasterDataBatchOneTest 27/27, PhaseFourCatalogTest 13/13 | 0 | — | HTTP danh mục, field/lookup và chặn xóa tham chiếu theo module. |
| DisciplineTypes | IMPLEMENTED | PARTIALLY_VERIFIED | MasterDataBatchOneTest 27/27, PhaseFourCatalogTest 13/13 | 0 | — | HTTP danh mục, field/lookup và chặn xóa tham chiếu theo module. |
| FaultTypes | IMPLEMENTED | PARTIALLY_VERIFIED | MasterDataBatchOneTest 27/27, PhaseFourCatalogTest 13/13 | 0 | — | HTTP danh mục, field/lookup và chặn xóa tham chiếu theo module. |
| Currencies | IMPLEMENTED | PARTIALLY_VERIFIED | ContractManagementTest 7/7, ReferenceOptionServiceTest 17/17 | 0 | — | CRUD, default hợp lệ/rollback và giữ ID tiền tệ đã lưu. GUID/ID lịch sử và runtime còn mở. |
| OrgStructures | IMPLEMENTED | PARTIALLY_VERIFIED | OrgStructuresTest 3/3 | 0 | — | Hierarchy, root, child, cycle và chặn xóa tham chiếu. Browser tree 16.3. |
| Employees | IMPLEMENTED | PARTIALLY_VERIFIED | EmployeesTest 6/6, EmployeeProfessionalRecordsTest 6/6 | 0 | — | Partial profile, địa chỉ, scope, historical preservation và Employee Lookup. |
| EmployeeBankAccounts | IMPLEMENTED | PARTIALLY_VERIFIED | EmployeeProfessionalRecordsTest 6/6 | 0 | — | Audit, nullable/giá trị lịch sử, parent hoặc quyền dữ liệu nhạy cảm theo fixture. |
| EmployeeCertificates | IMPLEMENTED | PARTIALLY_VERIFIED | EmployeeProfessionalRecordsTest 6/6 | 0 | — | Audit, nullable/giá trị lịch sử, parent hoặc quyền dữ liệu nhạy cảm theo fixture. |
| EmployeeQualifications | IMPLEMENTED | PARTIALLY_VERIFIED | EmployeeProfessionalRecordsTest 6/6 | 0 | — | Audit, nullable/giá trị lịch sử, parent hoặc quyền dữ liệu nhạy cảm theo fixture. |
| EmployeeDocumentRequests | IMPLEMENTED | PARTIALLY_VERIFIED | EmployeeProfessionalRecordsTest 6/6 | 0 | — | Audit, nullable/giá trị lịch sử, parent hoặc quyền dữ liệu nhạy cảm theo fixture. |
| Rewards | IMPLEMENTED | PARTIALLY_VERIFIED | EmployeeDecisionsTest 5/5 | 0 | — | Quan hệ, audit, quyền và download/rollback qua storage fixture. |
| Disciplines | IMPLEMENTED | PARTIALLY_VERIFIED | EmployeeDecisionsTest 5/5 | 0 | — | Quan hệ, audit, quyền và download/rollback qua storage fixture. |
| Contracts | IMPLEMENTED | PARTIALLY_VERIFIED | ContractManagementTest 7/7, ReferenceOptionServiceTest 17/17 | 0 | — | WorkHistory, parent, tiền tệ và chuỗi amount. Chọn điều khoản theo kỳ cần xác nhận. |
| AppendixContracts | IMPLEMENTED | PARTIALLY_VERIFIED | ContractManagementTest 7/7 | 0 | — | Scope cha, lịch sử, số tiền/currency và quan hệ tham chiếu. |
| AttGradeTypes | IMPLEMENTED | PARTIALLY_VERIFIED | AttendanceConfigurationTest 5/5 | 0 | — | Quan hệ, quyền, giờ hoặc DATETIME/enum và precision theo module. Historical references đã có ca. |
| AttGrades | IMPLEMENTED | PARTIALLY_VERIFIED | AttendanceConfigurationTest 5/5 | 0 | — | Quan hệ, quyền, giờ hoặc DATETIME/enum và precision theo module. Historical references đã có ca. |
| Shifts | IMPLEMENTED | PARTIALLY_VERIFIED | AttendanceConfigurationTest 5/5 | 0 | — | Quan hệ, quyền, giờ hoặc DATETIME/enum và precision theo module. Historical references đã có ca. |
| LeaveTypes | IMPLEMENTED | PARTIALLY_VERIFIED | AttendanceConfigurationTest 5/5 | 0 | — | Quan hệ, quyền, giờ hoặc DATETIME/enum và precision theo module. Historical references đã có ca. |
| Rosters | IMPLEMENTED | PARTIALLY_VERIFIED | RosterManagementTest 5/5 | 0 | — | Chu kỳ, lịch cá nhân/đơn vị, conflict và lịch sử. Resolver PHP 23/23 mỗi checkout. |
| OrgRosters | IMPLEMENTED | PARTIALLY_VERIFIED | RosterManagementTest 5/5 | 0 | — | Chu kỳ, lịch cá nhân/đơn vị, conflict và lịch sử. Resolver PHP 23/23 mỗi checkout. |
| LeaveDays | IMPLEMENTED | PARTIALLY_VERIFIED | LeaveOvertimeManagementTest 4/4 | 0 | — | Scope, approver, duration và type/shift, zero/NULL từ mỗi record. |
| Overtimes | IMPLEMENTED | PARTIALLY_VERIFIED | LeaveOvertimeManagementTest 4/4 | 0 | — | Scope, approver, duration và type/shift, zero/NULL từ mỗi record. |
| DutyCreditRules | IMPLEMENTED | PARTIALLY_VERIFIED | DutyManagementTest 6/6 | 0 | — | Catalog, policy/clock/matrix và guard. State action legacy ngoài scope cần owner. |
| DutyPolicies | IMPLEMENTED | PARTIALLY_VERIFIED | DutyManagementTest 6/6 | 0 | — | Catalog, policy/clock/matrix và guard. State action legacy ngoài scope cần owner. |
| DutyTypes | IMPLEMENTED | PARTIALLY_VERIFIED | DutyManagementTest 6/6 | 0 | — | Catalog, policy/clock/matrix và guard. State action legacy ngoài scope cần owner. |
| DutyDailyAdjustments | PARTIALLY_IMPLEMENTED | PARTIALLY_VERIFIED | DutyManagementTest 6/6, AttendancesTest 17/17 | 0 | — | Read-only snapshot và integrity khi cập nhật. Writer ngoài pipeline chưa được duyệt. |
| DutyRests | IMPLEMENTED | PARTIALLY_VERIFIED | DutyManagementTest 6/6, WorkdaysTest 8/8 | 0 | — | Approval, xung đột, ca tạo nghỉ suggestions và rollback. Duty flags độc lập. |
| EmployeeDuties | IMPLEMENTED | PARTIALLY_VERIFIED | DutyManagementTest 6/6, WorkdaysTest 8/8 | 0 | — | Approval, xung đột, ca tạo nghỉ suggestions và rollback. Duty flags độc lập. |
| Workdays | IMPLEMENTED | PARTIALLY_VERIFIED | WorkdaysTest 8/8 | 0 | — | Raw reader, scope, preview, Manual và rollback. Actual PHP 25/25. |
| Attendances | IMPLEMENTED | PARTIALLY_VERIFIED | AttendancesTest 17/17 | 0 | P16-01 FIXED | Web/CLI gate, precision fixture, replacement và employee rollback. Actual PHP ISO 25/25. |
| DemoCategories | NOT_APPLICABLE (mẫu Starter) | PARTIALLY_VERIFIED | DemoCategoriesControllerTest 22/22, DemoCategoriesValidationTest 29/29 | 0 | — | Core CRUD, timestamp, opt-in error và menu điều kiện. |
| WorkHistories | LOOKUP_ONLY | PARTIALLY_VERIFIED | EmployeesTest 6/6, ContractManagementTest 7/7, WorkdaysTest 8/8, AttendancesTest 17/17 | 0 | — | Giữ history, lookup theo parent và resolver. Writer/transaction WorkHistories NOT_TESTED vì chưa duyệt. |
| SalaryRanks / SalaryRankDetails | LOOKUP_ONLY | PARTIALLY_VERIFIED | ContractManagementTest 7/7, ReferenceOptionServiceTest 17/17, PhaseFourCatalogTest 13/13 | 0 | — | Lookup ngạch/bậc, long DECIMAL dạng fixture và parent. CRUD riêng không có coverage. |
| Địa chỉ, quốc tịch, ngân hàng, company/location, OvertimeTypes | LOOKUP_ONLY | PARTIALLY_VERIFIED | EmployeesTest 6/6, EmployeeProfessionalRecordsTest 6/6, ReferenceOptionServiceTest 17/17, LeaveOvertimeManagementTest 4/4 | 0 | — | Lookup qua consumer, active/cascade và các trường legacy. Quản lý riêng và completeness runtime còn mở. |
| RolePermissions / UserPermissions | Dependency Core | PARTIALLY_VERIFIED | AdministrativeRolesTest 5/5, PermissionServiceTest 10/10 | 0 | — | Kế thừa, override, gán từ request bị từ chối đúng. Ghi thay toàn bộ quyền có lock MySQL để 16.4/16.5. |
| AttendanceLogs, Holiday, Pregnancies, Maternities, BusinessTrips | Reader / internal | PARTIALLY_VERIFIED | WorkdaysTest 8/8, AttendancesTest 17/17 | 0 | — | Fixture reader synthetic, raw duplicates và dữ liệu lịch sử. Ingress SQL Server BLOCKED. |
| Payroll | DEFERRED | NOT_TESTED | — | — | — | WAITING_FOR_BUSINESS_REQUIREMENTS. Phase 17 riêng. |

### Services và Commands

| Thành phần | Hợp đồng được kiểm | Bằng chứng và giới hạn |
| --- | --- | --- |
| PermissionService / AppController / BasePolicy / CrudTablePolicy | Actor, quyền hữu hiệu, schema helper và HTTP envelope | Policy thật, Core test, deny direct, lookup/CRUD, zero và Session |
| OptionService / OrgStructureHierarchyService | Consumer scoped options, cây và stored IDs | ReferenceOptionServiceTest, OrgStructuresTest, EmployeesTest |
| EmployeeInputService / EmployeeAddressValidator | Patch chỉ field đã gửi, địa chỉ historical và audit | EmployeesTest. Cây địa chỉ mới chờ schema/owner |
| ContractInputService / HrmRecordAttachmentService | Amounts/currency, date nullable, scope file và rollback | ContractManagementTest và EmployeeDecisionsTest |
| AttendanceConfigurationRules | Kiểu cấu hình, grade/roster và giờ | AttendanceConfigurationTest, RosterManagementTest |
| DutyWorkflowService / DutyFields / DutyCreditEngine / DutyAdjustmentService | Trạng thái trực, khóa người, tính và lưu điều chỉnh, error/rollback | DutyManagementTest, WorkdaysTest, AttendancesTest và cả hai golden |
| WorkdayAnalysisService / AttendanceLegacyWorkday | Raw logs, phân tích theo kỳ, bảo toàn Manual và writer | WorkdaysTest, Workday golden, timestamp/rollback SQLite |
| AttendanceCalculationService / AttendanceLegacyEngine | Read Workdays, gate, transaction từng người và persistence header/items | AttendancesTest, Attendance golden và test P16-01 |
| AttendanceLegacyPeriod / AttendanceLegacyRoster / AttendanceLegacyGrade / AttendanceLegacyFormula | Biên tháng và lịch, effective-date/grade, công thức supported grammar | Resolver + hai golden. Ties, C#/RedExpress và dữ liệu ẩn danh còn mở |

- `create_admin` được kiểm bằng parser, ConsoleIo mock và locator SQLite. Từ chối thiếu role ADMIN và tài khoản trùng, tạo hash cùng liên kết role trên fixture. Chạy thực qua CLI dùng profile ứng dụng và cần đích được phê duyệt.
- `analyse_workdays` và `calculate_attendances` kiểm CLI với args thật, scope, preview, invalid params và exit code. Guard service dùng chung với HTTP; help được đọc từ cấu hình parser. SQL Server sync command chưa xác định source có thể chạy. [Test suite](../testing/backend-regression-report.md)

## C. Findings

P16-01 (P1) đã sửa mặc định ghi Attendance. P16-21 (P2) đã sửa mất bộ lọc chuỗi "0" ở hai Controller Core. P16-22 (P3) là lỗi cấu hình lượt SQLite-only, đã xử lý ở harness chạy. Không phát hiện P0 trong scope. Các quyết định Manual, kỳ chốt, writer công tác, OT âm, hiệu lực trùng ngày và currency vẫn mở. Thiếu MySQL riêng, SQL Server contract và grants runtime. [Findings](../testing/backend-regression-findings.md) · [Backlog](technical-backlog.md)

## D. Thay đổi source

- [AttendanceCalculationService](../../src/Service/AttendanceCalculationService.php) khôi phục fallback false. Gate replace, khóa và công thức giữ hợp đồng đã xác nhận.
- [RolesController](../../src/Controller/RolesController.php) và [PermissionsController](../../src/Controller/PermissionsController.php) dùng helper lọc chuỗi sẵn có. Helper nhận code/name/keyword "0". Không sửa AppController, Policy, Common frontend hay route manifest.
- Thêm ca quyền, bộ lọc và CLI quản trị. Mở rộng kiểm key ghi bị thiếu cho Workdays và Attendance, kiểm sai mật khẩu cho Core. [AdministrativeRolesTest](../../tests/TestCase/Controller/AdministrativeRolesTest.php) · [AttendancesTest](../../tests/TestCase/Controller/AttendancesTest.php) · [WorkdaysTest](../../tests/TestCase/Controller/WorkdaysTest.php) · [StarterCoreTest](../../tests/TestCase/Controller/StarterCoreTest.php)

## E. Final testing

| Lượt | Tests PASS | Assertions | FAIL / error / skip / incomplete / warning |
| --- | --- | --- | --- |
| Baseline | 227/227 | 2.810 | 0 / 0 / 0 / 0 / 0 |
| Final | 238/238 | 2.874 | 0 / 0 / 0 / 0 / 0 |
| Golden PHP synthetic | Workday 25/25, Attendance 25/25 ISO; roster 23/23 mỗi checkout | So output ổn định | 0 mismatches |

Composer platform, autoload, 289 file PHP khi baseline, PHP lint cho toàn bộ file PHP đổi và git diff --check đạt. Không đo coverage code. MySQL/MariaDB, SQL Server, Scheduler, role/grants và concurrency runtime chưa được kiểm. Browser và frontend còn ở Phase 16.3. [Test report](../testing/backend-regression-report.md)

## F. Bàn giao

Phase 16.2 A–G hoàn thành phạm vi ngoại tuyến. Có thể bắt đầu Phase 16.3 khi được chỉ định với test app, dữ liệu synthetic và role test. Xác minh thao tác filter "0" ở Roles/Permissions và kiểm UI Attendance preview, disabled state và quyền với cờ thiếu hoặc false. Probe config-only sau sửa xác nhận key vắng và giá trị hiệu lực false. Default MySQL ngoài loopback trỏ hrm, alias test localhost không trỏ hrm_v2_test. Chỉ mở hành vi write trong fixture cô lập, theo browser checklist. Phase 16.10 handover chờ sau 16.9. Phase 17 đang chờ yêu cầu nghiệp vụ.

[Readiness Phase 16.3](phase-16-03-readiness-review.md) · [Checkpoints](phase-16-checkpoints.md)
