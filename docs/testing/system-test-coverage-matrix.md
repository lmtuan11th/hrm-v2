# Phase 16 — Ma trận coverage kiểm thử

Kết quả cuối đã ghi tại Phase 15.11 là **227 tests / 2.810 assertions**. Suite Phase 16.1 chưa chạy. Workday 25/25, Attendance 25/25 sau ISO normalization và resolver 23/23 là thực thi PHP V1/V2 trên dữ liệu tổng hợp. 40 Chrome checks Phase 15 dùng HTML và API mock. Không có nghiệm thu MySQL, SQL Server hoặc concurrent cross-host.

## V2 test inventory

| File | Module/behavior | Loại | Datasource | Kết quả gần nhất hoặc bằng chứng | Gap/follow-up |
| --- | --- | --- | --- | --- | --- |
| [AttendanceFixture.php](../../tests/Support/AttendanceFixture.php) | AttendanceFixture.php | Fixtures | Isolated synthetic/fixture, xác minh guard trước chạy | Artifact hỗ trợ | Chạy lại theo scope, thêm MySQL/actor/gate khi phù hợp |
| [WorkdayFixture.php](../../tests/Support/WorkdayFixture.php) | WorkdayFixture.php | Fixtures | Isolated synthetic/fixture, xác minh guard trước chạy | Artifact hỗ trợ | Chạy lại theo scope, thêm MySQL/actor/gate khi phù hợp |
| [ApplicationConfigurationTest.php](../../tests/TestCase/Config/ApplicationConfigurationTest.php) | Config, middleware và ánh xạ route/menu | Config/unit | Offline, xem test setup | Trong suite lịch sử PASS 227/2810; Phase 16.1 NOT_TESTED | Chạy lại theo scope, thêm MySQL/actor/gate khi phù hợp |
| [AttendanceConfigurationTest.php](../../tests/TestCase/Controller/AttendanceConfigurationTest.php) | Grade, shift, time/precision | Config/unit | Offline, xem test setup | Trong suite lịch sử PASS 227/2810; Phase 16.1 NOT_TESTED | Chạy lại theo scope, thêm MySQL/actor/gate khi phù hợp |
| [AttendancesTest.php](../../tests/TestCase/Controller/AttendancesTest.php) | Tính công/preview, HTTP/CLI, gate, rollback/re-entry, precision fixtures và F01 | Controller/IntegrationTestTrait | Isolated synthetic/fixture, xác minh guard trước chạy | Trong suite lịch sử PASS 227/2810; Phase 16.1 NOT_TESTED | Chạy lại theo scope, thêm MySQL/actor/gate khi phù hợp |
| [ContractManagementTest.php](../../tests/TestCase/Controller/ContractManagementTest.php) | Parent/phụ lục, lookup, currency và dynamic fields | Controller/IntegrationTestTrait | Isolated synthetic/fixture, xác minh guard trước chạy | Trong suite lịch sử PASS 227/2810; Phase 16.1 NOT_TESTED | Chạy lại theo scope, thêm MySQL/actor/gate khi phù hợp |
| [DemoCategoriesControllerTest.php](../../tests/TestCase/Controller/DemoCategoriesControllerTest.php) | DemoCategoriesControllerTest.php | Controller/IntegrationTestTrait | Isolated synthetic/fixture, xác minh guard trước chạy | Trong suite lịch sử PASS 227/2810; Phase 16.1 NOT_TESTED | Chạy lại theo scope, thêm MySQL/actor/gate khi phù hợp |
| [DemoCategoriesTestApplication.php](../../tests/TestCase/Controller/DemoCategoriesTestApplication.php) | DemoCategoriesTestApplication.php | Bootstrap/support | Isolated synthetic/fixture, xác minh guard trước chạy | Artifact hỗ trợ | Chạy lại theo scope, thêm MySQL/actor/gate khi phù hợp |
| [DutyManagementTest.php](../../tests/TestCase/Controller/DutyManagementTest.php) | Workflow, rules, snapshot, gate | Controller/IntegrationTestTrait | Isolated synthetic/fixture, xác minh guard trước chạy | Trong suite lịch sử PASS 227/2810; Phase 16.1 NOT_TESTED | Chạy lại theo scope, thêm MySQL/actor/gate khi phù hợp |
| [EmployeeDecisionsTest.php](../../tests/TestCase/Controller/EmployeeDecisionsTest.php) | Quyết định, loại và file download | Controller/IntegrationTestTrait | Isolated synthetic/fixture, xác minh guard trước chạy | Trong suite lịch sử PASS 227/2810; Phase 16.1 NOT_TESTED | Chạy lại theo scope, thêm MySQL/actor/gate khi phù hợp |
| [EmployeeProfessionalRecordsTest.php](../../tests/TestCase/Controller/EmployeeProfessionalRecordsTest.php) | Tài liệu, trình độ, chứng chỉ, bank | Controller/IntegrationTestTrait | Isolated synthetic/fixture, xác minh guard trước chạy | Trong suite lịch sử PASS 227/2810; Phase 16.1 NOT_TESTED | Chạy lại theo scope, thêm MySQL/actor/gate khi phù hợp |
| [EmployeesTest.php](../../tests/TestCase/Controller/EmployeesTest.php) | Profile, PII, danh mục, ghi và organization scope | Controller/IntegrationTestTrait | Isolated synthetic/fixture, xác minh guard trước chạy | Trong suite lịch sử PASS 227/2810; Phase 16.1 NOT_TESTED | Chạy lại theo scope, thêm MySQL/actor/gate khi phù hợp |
| [EthnicsControllerTest.php](../../tests/TestCase/Controller/EthnicsControllerTest.php) | EthnicsControllerTest.php | Controller/IntegrationTestTrait | Isolated synthetic/fixture, xác minh guard trước chạy | Trong suite lịch sử PASS 227/2810; Phase 16.1 NOT_TESTED | Chạy lại theo scope, thêm MySQL/actor/gate khi phù hợp |
| [LeaveOvertimeManagementTest.php](../../tests/TestCase/Controller/LeaveOvertimeManagementTest.php) | Nghỉ, OT, trạng thái, precision và tham chiếu | Controller/IntegrationTestTrait | Isolated synthetic/fixture, xác minh guard trước chạy | Trong suite lịch sử PASS 227/2810; Phase 16.1 NOT_TESTED | Chạy lại theo scope, thêm MySQL/actor/gate khi phù hợp |
| [MasterDataBatchOneTest.php](../../tests/TestCase/Controller/MasterDataBatchOneTest.php) | 9 danh mục, audit, nullable, soft delete và lookup | Controller/IntegrationTestTrait | Isolated synthetic/fixture, xác minh guard trước chạy | Trong suite lịch sử PASS 227/2810; Phase 16.1 NOT_TESTED | Chạy lại theo scope, thêm MySQL/actor/gate khi phù hợp |
| [OrgStructuresTest.php](../../tests/TestCase/Controller/OrgStructuresTest.php) | Hierarchy, getTree, quyền và tham chiếu | Controller/IntegrationTestTrait | Isolated synthetic/fixture, xác minh guard trước chạy | Trong suite lịch sử PASS 227/2810; Phase 16.1 NOT_TESTED | Chạy lại theo scope, thêm MySQL/actor/gate khi phù hợp |
| [RosterManagementTest.php](../../tests/TestCase/Controller/RosterManagementTest.php) | Roster, OrgRoster, cycle, conflict | Controller/IntegrationTestTrait | Isolated synthetic/fixture, xác minh guard trước chạy | Trong suite lịch sử PASS 227/2810; Phase 16.1 NOT_TESTED | Chạy lại theo scope, thêm MySQL/actor/gate khi phù hợp |
| [StarterCoreTest.php](../../tests/TestCase/Controller/StarterCoreTest.php) | Authentication, session, permissions, API error handling, menu và Users/Roles | Controller/IntegrationTestTrait | Isolated synthetic/fixture, xác minh guard trước chạy | Trong suite lịch sử PASS 227/2810; Phase 16.1 NOT_TESTED | Chạy lại theo scope, thêm MySQL/actor/gate khi phù hợp |
| [StarterTestApplication.php](../../tests/TestCase/Controller/StarterTestApplication.php) | StarterTestApplication.php | Bootstrap/support | Isolated synthetic/fixture, xác minh guard trước chạy | Artifact hỗ trợ | Chạy lại theo scope, thêm MySQL/actor/gate khi phù hợp |
| [WorkdaysTest.php](../../tests/TestCase/Controller/WorkdaysTest.php) | Phân tích, Manual giữ lại, scope, rollback/re-entry và F01 | Controller/IntegrationTestTrait | Isolated synthetic/fixture, xác minh guard trước chạy | Trong suite lịch sử PASS 227/2810; Phase 16.1 NOT_TESTED | Chạy lại theo scope, thêm MySQL/actor/gate khi phù hợp |
| [DemoCategoriesValidationTest.php](../../tests/TestCase/Model/Table/DemoCategoriesValidationTest.php) | DemoCategoriesValidationTest.php | Model/validation | Offline, xem test setup | Trong suite lịch sử PASS 227/2810; Phase 16.1 NOT_TESTED | Chạy lại theo scope, thêm MySQL/actor/gate khi phù hợp |
| [EthnicsValidationTest.php](../../tests/TestCase/Model/Table/EthnicsValidationTest.php) | EthnicsValidationTest.php | Model/validation | Offline, xem test setup | Trong suite lịch sử PASS 227/2810; Phase 16.1 NOT_TESTED | Chạy lại theo scope, thêm MySQL/actor/gate khi phù hợp |
| [PhaseFourCatalogTest.php](../../tests/TestCase/Model/Table/PhaseFourCatalogTest.php) | Catalog Phase 4 và model/rule | Model/validation | Isolated synthetic/fixture, xác minh guard trước chạy | Trong suite lịch sử PASS 227/2810; Phase 16.1 NOT_TESTED | Chạy lại theo scope, thêm MySQL/actor/gate khi phù hợp |
| [PermissionServiceTest.php](../../tests/TestCase/Service/PermissionServiceTest.php) | Grant/deny, precedence | Service/authorization | Isolated synthetic/fixture, xác minh guard trước chạy | Trong suite lịch sử PASS 227/2810; Phase 16.1 NOT_TESTED | Chạy lại theo scope, thêm MySQL/actor/gate khi phù hợp |
| [ReferenceOptionServiceTest.php](../../tests/TestCase/Service/ReferenceOptionServiceTest.php) | Lookup và historical reference | Service | Isolated synthetic/fixture, xác minh guard trước chạy | Trong suite lịch sử PASS 227/2810; Phase 16.1 NOT_TESTED | Chạy lại theo scope, thêm MySQL/actor/gate khi phù hợp |
| [bootstrap.php](../../tests/bootstrap.php) | bootstrap.php | Bootstrap/support | Offline, xem test setup | Artifact hỗ trợ | Chạy lại theo scope, thêm MySQL/actor/gate khi phù hợp |
| [tree-dropdown-modal.html](../../tests/browser/tree-dropdown-modal.html) | tree-dropdown-modal.html | Browser fixture | Static fixture / API mock | Fixture UI; nghiệm thu browser thật NOT_TESTED | Role thật, layout và target offline |
| [tree-dropdown.html](../../tests/browser/tree-dropdown.html) | tree-dropdown.html | Browser fixture | Static fixture / API mock | Fixture UI; nghiệm thu browser thật NOT_TESTED | Role thật, layout và target offline |
| [attendance-performance.php](../../tests/smoke/attendance-performance.php) | attendance-performance.php | Performance | Isolated synthetic/fixture, xác minh guard trước chạy | Baseline synthetic trong report tương ứng | MySQL concurrent benchmark |
| [attendance-v1-parity.php](../../tests/smoke/attendance-v1-parity.php) | attendance-v1-parity.php | Actual V1/V2 parity | Isolated synthetic/fixture, xác minh guard trước chạy | 25/25 ISO Phase 15.11 | Data đã ẩn danh và tie input |
| [roster-v1-parity.php](../../tests/smoke/roster-v1-parity.php) | roster-v1-parity.php | Actual V1/V2 parity | Isolated synthetic/fixture, xác minh guard trước chạy | Golden roster Phase 11 | Data đã ẩn danh và tie input |
| [workday-performance.php](../../tests/smoke/workday-performance.php) | workday-performance.php | Performance | Isolated synthetic/fixture, xác minh guard trước chạy | Baseline synthetic trong report tương ứng | MySQL concurrent benchmark |
| [workday-v1-parity.php](../../tests/smoke/workday-v1-parity.php) | workday-v1-parity.php | Actual V1/V2 parity | Isolated synthetic/fixture, xác minh guard trước chạy | 25/25 Phase 14–15.11 | Data đã ẩn danh và tie input |

## V1 test inventory và fixtures

| Nhóm | Số file | Đường dẫn V1 |
| --- | --- | --- |
| tests/Fixture/AppContractTypesFixture.php | 1 | `tests/Fixture/AppContractTypesFixture.php` |
| tests/Fixture/AppendixContractsFixture.php | 1 | `tests/Fixture/AppendixContractsFixture.php` |
| tests/Fixture/AttGradeTypesFixture.php | 1 | `tests/Fixture/AttGradeTypesFixture.php` |
| tests/Fixture/AttGradesFixture.php | 1 | `tests/Fixture/AttGradesFixture.php` |
| tests/Fixture/AttendanceItemsFixture.php | 1 | `tests/Fixture/AttendanceItemsFixture.php` |
| tests/Fixture/AttendanceLogsFixture.php | 1 | `tests/Fixture/AttendanceLogsFixture.php` |
| tests/Fixture/AttendancesFixture.php | 1 | `tests/Fixture/AttendancesFixture.php` |
| tests/Fixture/BanksFixture.php | 1 | `tests/Fixture/BanksFixture.php` |
| tests/Fixture/BusinessTripCostsFixture.php | 1 | `tests/Fixture/BusinessTripCostsFixture.php` |
| tests/Fixture/BusinessTripEmployeesFixture.php | 1 | `tests/Fixture/BusinessTripEmployeesFixture.php` |
| tests/Fixture/BusinessTripsFixture.php | 1 | `tests/Fixture/BusinessTripsFixture.php` |
| tests/Fixture/CandidatesFixture.php | 1 | `tests/Fixture/CandidatesFixture.php` |
| tests/Fixture/ContractTypesFixture.php | 1 | `tests/Fixture/ContractTypesFixture.php` |
| tests/Fixture/ContractsFixture.php | 1 | `tests/Fixture/ContractsFixture.php` |
| tests/Fixture/CostCentersFixture.php | 1 | `tests/Fixture/CostCentersFixture.php` |
| tests/Fixture/CountriesFixture.php | 1 | `tests/Fixture/CountriesFixture.php` |
| tests/Fixture/DistrictsFixture.php | 1 | `tests/Fixture/DistrictsFixture.php` |
| tests/Fixture/DocumentRequestsFixture.php | 1 | `tests/Fixture/DocumentRequestsFixture.php` |
| tests/Fixture/DocumentsFixture.php | 1 | `tests/Fixture/DocumentsFixture.php` |
| tests/Fixture/EmployeesFixture.php | 1 | `tests/Fixture/EmployeesFixture.php` |
| tests/Fixture/EthnicsFixture.php | 1 | `tests/Fixture/EthnicsFixture.php` |
| tests/Fixture/HolidaysFixture.php | 1 | `tests/Fixture/HolidaysFixture.php` |
| tests/Fixture/LeaveDaysFixture.php | 1 | `tests/Fixture/LeaveDaysFixture.php` |
| tests/Fixture/LeaveTypesFixture.php | 1 | `tests/Fixture/LeaveTypesFixture.php` |
| tests/Fixture/LocationsFixture.php | 1 | `tests/Fixture/LocationsFixture.php` |
| tests/Fixture/MaternitiesFixture.php | 1 | `tests/Fixture/MaternitiesFixture.php` |
| tests/Fixture/NationalitiesFixture.php | 1 | `tests/Fixture/NationalitiesFixture.php` |
| tests/Fixture/OrgRostersFixture.php | 1 | `tests/Fixture/OrgRostersFixture.php` |
| tests/Fixture/OvertimeTypesFixture.php | 1 | `tests/Fixture/OvertimeTypesFixture.php` |
| tests/Fixture/OvertimesFixture.php | 1 | `tests/Fixture/OvertimesFixture.php` |
| tests/Fixture/PayrollGroupsFixture.php | 1 | `tests/Fixture/PayrollGroupsFixture.php` |
| tests/Fixture/PayrollTablesFixture.php | 1 | `tests/Fixture/PayrollTablesFixture.php` |
| tests/Fixture/PermissionsFixture.php | 1 | `tests/Fixture/PermissionsFixture.php` |
| tests/Fixture/PregnanciesFixture.php | 1 | `tests/Fixture/PregnanciesFixture.php` |
| tests/Fixture/ProcessesFixture.php | 1 | `tests/Fixture/ProcessesFixture.php` |
| tests/Fixture/ProvincesFixture.php | 1 | `tests/Fixture/ProvincesFixture.php` |
| tests/Fixture/RolePermissionsFixture.php | 1 | `tests/Fixture/RolePermissionsFixture.php` |
| tests/Fixture/RolesFixture.php | 1 | `tests/Fixture/RolesFixture.php` |
| tests/Fixture/RostersFixture.php | 1 | `tests/Fixture/RostersFixture.php` |
| tests/Fixture/ShiftOvertimesFixture.php | 1 | `tests/Fixture/ShiftOvertimesFixture.php` |
| tests/Fixture/ShiftsFixture.php | 1 | `tests/Fixture/ShiftsFixture.php` |
| tests/Fixture/UserPermissionsFixture.php | 1 | `tests/Fixture/UserPermissionsFixture.php` |
| tests/Fixture/UserRolesFixture.php | 1 | `tests/Fixture/UserRolesFixture.php` |
| tests/Fixture/UsersFixture.php | 1 | `tests/Fixture/UsersFixture.php` |
| tests/Fixture/WardsFixture.php | 1 | `tests/Fixture/WardsFixture.php` |
| tests/Fixture/WorkHistoriesFixture.php | 1 | `tests/Fixture/WorkHistoriesFixture.php` |
| tests/TestCase/ApplicationTest.php | 1 | `tests/TestCase/ApplicationTest.php` |
| tests/TestCase/Command | 1 | `tests/TestCase/Command/CreateAdminCommandTest.php` |
| tests/TestCase/Controller | 3 | `tests/TestCase/Controller/Component/.gitkeep`, `tests/TestCase/Controller/DashboardControllerTest.php`, `tests/TestCase/Controller/PagesControllerTest.php` |
| tests/TestCase/Model | 47 | `tests/TestCase/Model/Behavior/.gitkeep`, `tests/TestCase/Model/Table/AppContractTypesTableTest.php`, `tests/TestCase/Model/Table/AppendixContractsTableTest.php`, `tests/TestCase/Model/Table/AttGradeTypesTableTest.php`, `tests/TestCase/Model/Table/AttGradesTableTest.php`, `tests/TestCase/Model/Table/AttendanceItemsTableTest.php`, `tests/TestCase/Model/Table/AttendanceLogsTableTest.php`, `tests/TestCase/Model/Table/AttendancesTableTest.php`, `tests/TestCase/Model/Table/BanksTableTest.php`, `tests/TestCase/Model/Table/BusinessTripCostsTableTest.php`, `tests/TestCase/Model/Table/BusinessTripEmployeesTableTest.php`, `tests/TestCase/Model/Table/BusinessTripsTableTest.php`, `tests/TestCase/Model/Table/CandidatesTableTest.php`, `tests/TestCase/Model/Table/ContractTypesTableTest.php`, `tests/TestCase/Model/Table/ContractsTableTest.php`, `tests/TestCase/Model/Table/CostCentersTableTest.php`, `tests/TestCase/Model/Table/CountriesTableTest.php`, `tests/TestCase/Model/Table/DistrictsTableTest.php`, `tests/TestCase/Model/Table/DocumentRequestsTableTest.php`, `tests/TestCase/Model/Table/DocumentsTableTest.php`, `tests/TestCase/Model/Table/EmployeesTableTest.php`, `tests/TestCase/Model/Table/EthnicsTableTest.php`, `tests/TestCase/Model/Table/HolidaysTableTest.php`, `tests/TestCase/Model/Table/LeaveDaysTableTest.php`, `tests/TestCase/Model/Table/LeaveTypesTableTest.php`, `tests/TestCase/Model/Table/LocationsTableTest.php`, `tests/TestCase/Model/Table/MaternitiesTableTest.php`, `tests/TestCase/Model/Table/NationalitiesTableTest.php`, `tests/TestCase/Model/Table/OrgRostersTableTest.php`, `tests/TestCase/Model/Table/OvertimeTypesTableTest.php`, `tests/TestCase/Model/Table/OvertimesTableTest.php`, `tests/TestCase/Model/Table/PayrollGroupsTableTest.php`, `tests/TestCase/Model/Table/PayrollTablesTest.php`, `tests/TestCase/Model/Table/PermissionsTableTest.php`, `tests/TestCase/Model/Table/PregnanciesTableTest.php`, `tests/TestCase/Model/Table/ProcessesTableTest.php`, `tests/TestCase/Model/Table/ProvincesTableTest.php`, `tests/TestCase/Model/Table/RolePermissionsTableTest.php`, `tests/TestCase/Model/Table/RolesTableTest.php`, `tests/TestCase/Model/Table/RostersTableTest.php`, `tests/TestCase/Model/Table/ShiftOvertimesTableTest.php`, `tests/TestCase/Model/Table/ShiftsTableTest.php`, `tests/TestCase/Model/Table/UserPermissionsTableTest.php`, `tests/TestCase/Model/Table/UserRolesTableTest.php`, `tests/TestCase/Model/Table/UsersTableTest.php`, `tests/TestCase/Model/Table/WardsTableTest.php`, `tests/TestCase/Model/Table/WorkHistoriesTableTest.php` |
| tests/TestCase/View | 1 | `tests/TestCase/View/Helper/.gitkeep` |
| tests/bootstrap.php | 1 | `tests/bootstrap.php` |
| tests/schema.sql | 1 | `tests/schema.sql` |

## Các nhóm riêng cần môi trường

| Loại | Bằng chứng | Thiếu | Checkpoint |
| --- | --- | --- | --- |
| Actual parity | 25/25 Workday, 25/25 Attendance ISO, 23/23 resolver synthetic | Dữ liệu đã ẩn danh, timezone DB/locale, tie WorkHistory/Grade, negative OT và parser | 16.6 |
| Concurrency | SQLite mô phỏng F01 và pre-write lifecycle, có transaction | FOR UPDATE đa tiến trình, deadlock/retry, V1/V2 multiwriter, source changes và ingress cursor | 16.7 |
| Performance | 500×31 SQLite Preview 201 SQL, ~1,95 s; ghi 18.722 SQL, 11,79 s | MySQL peak lock time, memory/SLA, plan và 1.000+ người | 16.7 |
| Browser | 40 mock Chrome Phase 15 và fixtures tree | Luồng ứng dụng và role thật, 53 template có controller, viewport và gia hạn session | 16.3 |
| Integration | Tests HTTP/CLI với SQLite và fixture guards | Isolated MySQL/MariaDB, storage test, SQL modes, seed/grant, SQL Server importer | 16.4/16.5/16.6 |
| Security | 401/403/405/422 và CSRF đã có theo module, audit F01 | Full actor/permission matrix, quyền Options/PII, absent gate fallback và CLI runtime guard | 16.2/16.5 |

Nguồn [audit test](attendance-algorithm-audit-report.md), [parity](attendance-calculation-parity-report.md), [concurrency](attendance-calculation-concurrency-report.md) và [kế hoạch regression](master-regression-test-plan.md).


## Phase 16.2 — Kết quả kiểm thử mới nhất

- PHPUnit trước sửa 227 tests, 2.810 assertions. Final 238 tests, 2.874 assertions. 238 PASS và 0 failures, errors, skipped, incomplete hoặc warnings. Driver MySQL chỉ dùng compile SQL và rules; các writes dùng SQLite :memory:.
- AdministrativeRolesTest mới có 3 dataset cho filter "0", 1 ca direct authorization và 1 ca CreateAdmin CLI. Policy thật, HTTP integration và SQLite. StarterCoreTest thêm sai mật khẩu. Không dùng account thật.
- AttendancesTest thêm 5 dataset/test ở HTTP, Manual add/edit/delete và CLI khi key vắng. Cùng đối chiếu record/dòng và preview. WorkdaysTest mở rộng xác minh key vắng qua HTTP/CLI.
- Actual PHP V1/V2 Workday 25/25, Attendance 25/25 ISO, roster 23/23 mỗi source. MySQL precision, SQL Server ingress, Scheduler, code coverage, browser, vai trò live, performance và concurrence thật chưa chạy.
- Các test groups, test count, assertion theo class và giới hạn được ghi trong [Backend regression report](backend-regression-report.md). [Baseline](backend-regression-baseline.md) · [Findings](backend-regression-findings.md)


## Phase 16.3 — Frontend và Chrome

Smoke toàn bộ template hoạt động qua CakePHP fixture render và API mock. Smoke form login và kiểm tương tác Core catalog, FormCommon/JqxCommon/GridCommon, OrgStructureTree, Employee Lookup, Employees/Contracts, Attendance configuration, Leave/OT/Duty, Workdays và Attendances theo bằng chứng riêng. Có fixture dropdown label mới và dùng lại hai fixture cây. Không sửa PHP hoặc chạy lại suite backend. Kết quả Phase 16.2 vẫn là 238/238 tests, 2.874 assertions. Đối chiếu browser role thực, dữ liệu đầy đủ, round trip MySQL và session/tệp runtime tiếp tục NOT_TESTED. [Browser report](browser-regression-report.md) · [Common](common-frontend-component-review.md)

## Phase 16.4 — Database integrity

| Nhóm | Kết quả mới | Phạm vi còn mở |
| --- | --- | --- |
| ORM/DDL/relations | 60 Table, 77 scope tables, 1.422 columns, 240 relations static VERIFIED | Runtime schema/constraints metadata, permissions và actual data NOT_TESTED |
| Duplicate/orphan/organization | 200 SQL SELECT mới chạy trên SQLite synthetic, 11 kiểm giá trị kể cả SQL Phase 9 | Count trên approved snapshot bằng [SQL audit](../../data/audit/README.md) |
| Thao tác ghi/rollback | 238/238 PHPUnit, 2.874 assertions. Mock và SQLite :memory: | Cross-version MySQL integration, concurrency, integrity snapshot/Precision, App TZ P16-26 |
| SQL Server/công | 5 gate false từ probe config CLI, engine không kết nối | Actual SQL Server ingress, Workday/Attendance và khóa kỳ P16-02–05 |

[Báo cáo Phase 16.4](database-integrity-audit-report.md).

## Phase 16.5 — Security

248/248 PHPUnit, 2.919 assertions, 10 ca mới. Auth/Policy fixtures kiểm login và stale user, role/override, direct API denial, logout method/CSRF, sanitization của bộ lọc và CLI failure. Toàn bộ action guards rà tĩnh. MySQL, grants/HTTPS web runtime và SQL Server chưa chạy. [Security regression](security-regression-report.md) · [Action matrix](../migration/permission-coverage-matrix.md).

## Phase 16.6 — Attendance business acceptance

Workday Golden 25/25, Attendance mở rộng 32/32 ISO và 23/23 resolver mỗi checkout. Hai sai lệch locale V1 đã biết. 248/248 PHPUnit với 2.919 assertions. MySQL, SQL Server, thời hạn/kỳ đã ẩn danh và UAT chấm công chưa nghiệm thu. [Parity](attendance-end-to-end-parity-report.md) · [Nghiệm thu](attendance-business-acceptance-report.md).

## Phase 16.7 — Performance regression

248/248 PHPUnit, 2.919 assertions. V2 trước/sau giữ JSON của Workday 25/25, Attendance 25/25 và E2E 32/32 ISO. Resolver 23/23 mỗi checkout. Benchmark SQL/memory/wall với fixture 1–1000 nhân viên có số mẫu và scope. InnoDB concurrency, SQL Server và browser timing NOT_TESTED. [Regression](performance-regression-report.md).

### Phase 16.8

39 ca workflow có định danh. 34 được đánh giá, 26 PASS và 6 PARTIALLY_VERIFIED. 249/249 PHPUnit với 2.945 assertions, 4/4 Chrome fixture. Một regression test mới nối hai endpoint Workday/Attendance trên một SQLite datasource và chứng minh dự phòng khi tính lại. Còn 38 mục chờ người dùng ghi trên checklist; 0 actual E2E trên môi trường được duyệt. [UAT matrix](uat-business-workflow-matrix.md) · [Execution](uat-execution-report.md)


## Phase 16.9 — Final regression

| Lớp | Kết quả | Giới hạn / điều kiện |
| --- | --- | --- |
| Unit và isolated HTTP/ORM | 249/249, 2.945 assertions | SQLite memory và mocks, data/permissions thật chờ UAT. |
| Chrome fixture | 4/4. Cộng riêng 13 HTTP renders trên fixture Phase 16.3 | Full browser journey và runtime grants còn mở. |
| Extract parity | Workday 25/25, Attendance ISO 25/25, pipeline ISO 32/32, resolver 23/23 mỗi version | PHP V1/V2 synthetic và fixture period. |
| Static config/source/assets | 485 PHP, 61 JS app, 49 layout refs, 12 font refs | Package sạch và production config chờ xác minh. |
| MySQL, SQL Server, performance target | BLOCKED hoặc NOT_VERIFIED | DBA/vận hành xác nhận endpoint cô lập, round trip, replay, concurrent writers và budget. |
| Manual business/UAT | PENDING_USER_ACCEPTANCE | 38 mục, owner ký theo scope. |

[Report](final-regression-report.md) · [Gate matrix](../migration/release-readiness-matrix.md)
