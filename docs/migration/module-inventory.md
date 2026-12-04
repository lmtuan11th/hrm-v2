# Phase 1 — Danh mục module và chức năng HRM cũ

Phạm vi ở commit `a762abf`. Danh sách dưới đây bao phủ 48 Controller trực tiếp, 77 cặp Table/Entity, 38 Policy, 27 Service, 3 Command và 21 JS module. Mức **Có luồng** nghĩa là có đường vào qua Controller/CLI với xử lý tĩnh tìm được. **Dữ liệu** nghĩa là có lớp ORM phục vụ module khác hoặc mới có phần nền. **Chưa xác minh** là phần thiếu đường vào, schema hoặc bằng chứng thực thi. Các mức này mô tả source, còn trạng thái kiểm thử nằm ở [migration-progress.md](migration-progress.md).

## System và ứng dụng

| Controller | Chức năng tìm được | Template và JS | Hướng chuyển |
| --- | --- | --- | --- |
| App, Error, Pages | Khởi tạo component và JSON, xử lý lỗi và phục vụ trang CakePHP mặc định dưới routes /pages. | `layout/*`, `Error/*`, `Pages/home`, sidebar/account cell. | Dùng nền Starter. |
| Dashboard | Trang đích. Có action view/add/edit/delete dạng scaffold. Chỉ có template index trong Dashboard. | `Dashboard/index.php`. | Dùng Dashboard Starter. Cần xác nhận nếu người dùng có yêu cầu báo cáo nội dung riêng. |
| Users | Login/logout, danh sách và lọc, chi tiết, thêm/sửa, trạng thái, reset mật khẩu, chọn role. Tham chiếu Employees qua payload/`employee_id`. | `Users/{index,login}`, element Users, `users.js`. | Giữ Starter và áp dụng liên kết nhân viên sau khi chốt schema/quyền. |
| Roles | CRUD role, xem/gán permission, lọc. | `Roles/index.php`, element Roles, `roles.js`. | Giữ Core Starter, map code và quyền hữu hiệu. |
| Permissions | Danh sách role/user, quyền theo role, override Allow/Deny theo user, ghi thay thế cấu hình gán. | `Permissions/index.php`, element Permissions, `permissions.js`. | Giữ Core Starter và hợp nhất catalog quyền. |
| Options | GET một danh mục theo type. Có nhánh dùng chung trong các Controller HRM. | JSON, caller theo module. | Chuyển hợp đồng có caller sau khi chốt scope. |

Các Table/Entity Core là Users/User, Roles/Role, Permissions/Permission, UserRoles/UserRole, RolePermissions/RolePermission, UserPermissions/UserPermission. Nguồn [routes](../../../hrm/config/routes.php) · [menu](../../../hrm/config/menu.php) · [Controllers](../../../hrm/src/Controller/) · [Policies](../../../hrm/src/Policy/).

## Module có luồng người dùng

Các module trong bảng có Table/Entity cùng họ tên Controller, trừ API tổng hợp Options. Cột UI dùng tên JS trong `webroot/js/modules/`. Tên element theo module nếu dùng riêng. Tra các trường/tham chiếu ở [database-comparison.md](database-comparison.md).

| Nhóm và module | Chức năng | Template và JS |
| --- | --- | --- |
| Ethnics | Danh sách/lọc `getEthnics`, xem, thêm/sửa, xóa mềm, unique code trong Validator/RulesChecker. Dùng cho Employees và Candidates. | `Ethnics/index.php`, form/search modal, `ethnics.js`. |
| LaborTypes, LaborForms, ReasonResigns, Religions, Graduations, Educations | List, xem, trang thêm/sửa, xóa mềm và options qua EmployeeMasterCatalogCrudTrait. Educations theo Graduation. Các danh mục phục vụ hồ sơ và lựa chọn. | Template module bọc element `EmployeeMasterCatalogs/`, `employee-master-catalog.js`. |
| EmployeeLevels, EmployeeGroups, EmployeeTypes, JobTitles, Positions, Regions | Cùng nhóm CRUD/lookup. JobTitles dùng Position và các tham chiếu khai báo ở catalog. Regions có dữ liệu phân vùng. | Cùng mẫu EmployeeMasterCatalogs. |
| OrgStructures | Quản lý cây đơn vị từ cùng trait danh mục nhân sự, parent, options và kiểm quan hệ. Service riêng tìm nhánh tổ chức dùng trong filter. | Cùng mẫu EmployeeMasterCatalogs, widget cây. |
| Employees | Danh sách, lọc nhánh tổ chức, CRUD/xóa mềm, API options theo lô hoặc theo cấp địa chỉ. Hồ sơ form tám tab, tóm tắt hồ sơ/ảnh. | `Employees/{index,add,edit}`, `element/Employees`, `employees.js`, `employees-profile.js`. |
| Contracts | Danh sách/lọc, chi tiết, trang thêm/sửa, API options, lưu hợp đồng, xóa mềm có kiểm phụ lục. Dữ liệu lương/phụ cấp/bảo hiểm trong hợp đồng. | `Contracts/{index,add,edit}`, search/form và phần phụ lục, `contracts.js`. |
| AppendixContracts | List theo cha, xem, thêm/sửa, xóa mềm. Nhân viên lấy từ cha, có quyền riêng. | Gắn trong Contracts, `appendix_form.php`, `contracts.js`. |
| EmployeeDocumentRequests | Yêu cầu giấy tờ theo nhân viên và loại yêu cầu. Có list/filter, options, xem JSON, chi tiết, thêm/sửa, xóa mềm. | Trang index/add/edit/details và element form/search, `employee-document-requests.js`. |
| EmployeeQualifications | Hồ sơ bằng cấp theo nhân viên và Graduation. Có list/filter, options, xem/chi tiết, thêm/sửa, xóa mềm. | Trang index/add/edit/details, `employee-qualifications.js`. |
| EmployeeCertificates | Hồ sơ chứng chỉ theo nhân viên và thời hạn. Có list/filter, options, xem/chi tiết, thêm/sửa, xóa mềm. | Trang index/add/edit/details, `employee-certificates.js`. |
| EmployeeBankAccounts | Tài khoản ngân hàng theo nhân viên. Hỗ trợ ngân hàng thứ nhất/thứ hai và field tài khoản tương ứng. Có list/filter, options, xem/chi tiết, thêm/sửa, xóa mềm. | Trang index/add/edit/details, `employee-bank-accounts.js`. |
| Rewards, Disciplines | Hồ sơ quyết định theo nhân viên/người ký. Có list, detail, options, form add/edit/view, saveAjax/deleteAjax, upload/xóa/thay/tải tệp. Discipline có loại kỷ luật và lỗi vi phạm. | Template module, element form/search, `rewards.js`, `disciplines.js`. |
| RewardTypes, DisciplineTypes, FaultTypes | Danh mục khen thưởng, kỷ luật, lỗi. List/detail, saveAjax/deleteAjax. Permission check riêng qua Controller. | Trang index, form/search modal, `reward-discipline-catalogs.js`. |
| LeaveDays | CRUD/xóa mềm và options cho đơn có khoảng thời gian, loại/thời lượng nghỉ, trạng thái, phản hồi và cờ hồ sơ. Đơn Approved đi vào chấm công. | `LeaveDays/index.php`, form/search, `leave-days.js`. |
| Overtimes | CRUD/xóa mềm cho đơn có nhân viên, ngày công, ca, tối đa bốn loại/giờ đăng ký, giờ duyệt và trạng thái. Đơn Approved đi vào tính công. | `Overtimes/index.php`, form/search, `overtimes.js`. |
| AttGradeTypes, AttGrades | CRUD/options cấu hình phương thức, kỳ công/phép/OT, mã phép/công thức, gán nhân viên theo ngày hiệu lực. | Trang index/add/edit bọc element AttendanceCatalogs, `attendance-catalog.js`. |
| Shifts, Rosters, OrgRosters | CRUD/options ca, lịch cá nhân và lịch đơn vị theo ngày hiệu lực, kiểm tham chiếu khi xóa. | Cùng mẫu AttendanceCatalogs. |
| Attendances | List/lọc/phân trang server, header/items, thêm/sửa header, xóa mềm header và chi tiết, phân tích Workdays, preview/tính bảng công. | `Attendances/index.php`, form/search, `attendances.js`. |
| DutyTypes, DutyPolicies, DutyCreditRules | Danh mục loại trực, chính sách hiệu lực và rule quy đổi theo loại nghỉ/phần ca. CRUD/options qua DutyCatalogCrudTrait và service. | Trang index/add/edit dùng element DutyCatalogs, `duty-catalog.js`. |
| EmployeeDuties, DutyRests | Danh sách, thêm/sửa/xóa theo trạng thái, submit (Draft/Rejected → Pending), approve/reject, cancel theo điều kiện. Duyệt trực đêm có thể gợi ý nghỉ bù Draft. Nghỉ liên kết ca trực gốc và kiểm đã duyệt. EmployeeDuties có lịch/calendar và JSON. | Dùng DutyCatalogs, `duty-catalog.js`, `duty-calendar.js`. |
| DutyDailyAdjustments | Trang tra cứu snapshot quy đổi ngày nghỉ bù, bộ lọc và quyền xem. Cấu hình chỉ đọc. | `DutyDailyAdjustments/index.php`, `duty-catalog.js`. |

### Tích hợp chung ở các nhóm

- **Controller và Policy.** Bốn họ có kiểu khác nhau gồm CRUD JSON/modal, CRUD trang riêng, CRUD dùng Trait và API ghép ghi/tải tệp. 38 Policy có mẫu CRUD và một số quyền nghiệp vụ. Năm Controller Rewards, Disciplines, RewardTypes, DisciplineTypes, FaultTypes kiểm permission nội bộ thay cho một TablePolicy riêng trong source. `OptionsController` skip authorization. Đưa từng action về conventions Starter sau khi xác nhận hợp đồng, gồm quyền `attendances.calculate`, `appendix_contracts.*` và thao tác workflow trực.
- **ORM.** `Table::initialize`, Validator, RulesChecker và Entity accessible phản ánh hợp đồng đang dùng. Có Table như Rosters/OrgRosters dùng cấu hình/Service cho phần lớn validation, các bảng trực phụ thuộc cấu hình và truy vấn của Service. Kiểm column/association và allowlist riêng khi chuyển để tránh mở field audit hoặc quan hệ do client gửi.
- **UI.** Layout có `hrm-form.js`, `jqx-common.js`, `grid-layout.js`, `tree-dropdown.js`, Axios/CSRF và notify. `HrmFieldHelper` cung cấp field có metadata để binding. Các trang dùng modal hoặc form page. Bộ điều khiển catalog dùng config tạo field. Giữ thứ tự nạp options, luồng lọc, cascade và thông báo. Chuyển sang Common Starter trước khi cân nhắc helper đặc thù. Kiểm 0, null, checkbox ba trạng thái, disabled, readonly và escape dữ liệu.

## Dữ liệu và module chưa có đường quản trị riêng

| Table/Entity nguồn | Vai trò có bằng chứng | Phần cần xác nhận |
| --- | --- | --- |
| Countries, Provinces, Districts, Wards | Lookup địa giới theo cha và kiểm tính nhất quán địa chỉ. | Nguồn cập nhật danh mục, phiên bản địa giới, ánh xạ lịch sử. |
| Locations, CostCenters, Nationalities, Banks | Danh mục cho hồ sơ, công tác, đơn vị hoặc tài khoản qua ORM/options. | Chủ quản dữ liệu, schema, luồng CRUD/import bên ngoài nếu có. |
| ContractTypes, AppContractTypes, SalaryRanks, SalaryRankDetails | Loại hợp đồng/phụ lục, ngạch và bậc cho hợp đồng. | Nguồn duy trì danh mục, dropdown phụ thuộc và quyền lương. |
| DocumentRequests, Documents | Danh mục loại yêu cầu được dùng bởi EmployeeDocumentRequests. Documents là cây parent/child riêng. | Nguồn dữ liệu, ý nghĩa Documents và quan hệ thực tế với tác vụ hồ sơ. |
| Candidates | Model ứng viên, relations danh mục và Employees. Có trong allowlist. | Chưa thấy luồng tuyển dụng/chuyển ứng viên thành nhân viên. |
| WorkHistories | Dữ liệu hiệu lực dùng cho hợp đồng, fallback OrgRoster và bảng công. | Chưa thấy màn hình/Writer riêng. Xác nhận nguồn ghi và cách xử lý trùng ngày hiệu lực. |
| Danh mục và dữ liệu chấm công như LeaveTypes, OvertimeTypes, ShiftOvertimes, Holidays | Rules/options và input chấm công theo từng lớp. | ShiftOvertimes có quan hệ với Shifts ở ORM, còn engine tổng hợp từ Overtimes. Xác định nơi quản trị ký hiệu, ngày lễ và cấu hình OT. |
| AttendanceLogs, Workdays, AttendanceItems | Log đầu vào, ngày công trung gian, chi tiết bảng công đầu ra. | Nguồn nhập log, con đường sửa Manual, lưu giữ log, phạm vi đọc và chốt công. |
| Pregnancies, Maternities | Đầu vào giảm/trừ giờ hoặc áp nghỉ thai kỳ/thai sản. | Chưa thấy luồng quản trị riêng cho cả hai. Nguồn dữ liệu hiệu lực và ngày kết thúc thực tế. |
| BusinessTrips, BusinessTripEmployees, BusinessTripCosts | Engine dùng trực tiếp `BusinessTrips.employee_id` với khoảng thực tế và status Approved. Các bảng người đi/chi phí có ORM. | Xác nhận quan hệ bản ghi chính và các nhân viên đi cùng. Không đổi cách chọn dữ liệu engine trước khi đối soát. |
| Processes | Có ORM/fixture. Dịch vụ tính công khởi tạo `process_id=null`. | Chưa thấy job queue, tiến độ hoặc xử lý Processes trong hai luồng công hiện tại. |
| PayrollGroups, PayrollTables | Model và options cho hồ sơ/nhóm bảng lương. | Chưa thấy màn hình tính lương, kỳ lương, công thức hoặc kết xuất chính thức. |
| Departments, Companies, Currencies | Alias chỉ thấy trong OptionService. | Xác nhận bảng và nguồn dữ liệu thực tế. Ba tên này nằm ngoài 77 Table/Entity tùy biến. |

## Services và Commands

| Nhóm | Lớp và trách nhiệm | Hướng chuyển |
| --- | --- | --- |
| Core/lookup | `PermissionService` kiểm quyền hữu hiệu. `OptionService` dùng allowlist và metadata để trả danh mục. `OrgStructureHierarchyService` mở rộng nhánh đơn vị. | Dùng PermissionService Starter. Tích hợp lại lookup và query scope. |
| Hồ sơ nhân sự | `EmployeeInputService`, `EmployeeAddressValidator`, `EmployeeMasterCatalogConfig`, `EmployeeMasterCatalogService`. | Giữ quy tắc địa chỉ/cây. Kiểm danh sách trường ghi, đưa validation/finder về vị trí phù hợp Starter. |
| Hợp đồng, hồ sơ mở rộng | `ContractInputService`, `EmployeeBankAccountService`, `EmployeeCertificateService`, `EmployeeDocumentRequestService`, `EmployeeQualificationService`, `HrmRecordAttachmentService`. | Giữ hợp đồng dữ liệu và tham chiếu, refactor nhánh HTTP/ORM/lưu tệp khi tích hợp. |
| Danh mục chấm công | `AttendanceCatalogConfig`, `AttendanceCatalogService`. | Giữ rule theo loại catalog và điều kiện xóa. Dựng UI theo Common hoặc trang riêng với nhóm field có nghiệp vụ. |
| Tính công | `WorkdayAnalysisService`, `AttendanceCalculationService`, `AttendanceLegacyEngine/Formula/Grade/Period/Roster/Workday`. | Đóng băng chuẩn đầu vào/ra, port các lớp tính trước, sau đó adapter đọc/ghi/API. |
| Trực/nghỉ bù | `DutyCatalogConfig`, `DutyCatalogService`, `DutyAdjustmentService`, `DutyCreditEngine`. | Giữ workflow, hiệu lực, kiểm trùng và snapshot. Kiểm hai cờ opt-in độc lập. |
| CLI | `CreateAdminCommand`, `AnalyseWorkdaysCommand`, `CalculateAttendancesCommand`. | CreateAdmin từ Starter. Bảo toàn flags/exit code của hai command công và chốt quyền CLI. Đối chiếu nguồn đồng bộ ngoài repo trước khi bật. |

## Kiểm kê chi tiết và số lượng

Có 82 mục theo phạm vi phân tích gồm 77 module dữ liệu có Table, Dashboard, Options và ba alias nguồn. Một Table có thể phục vụ lookup, chi tiết hoặc dữ liệu nội bộ. Calendar thuộc EmployeeDuties và có một màn hình nhóm F, còn ba Command thống kê theo entry point. G là xử lý, H là báo cáo theo quy chuẩn UI bổ sung. [Quy chuẩn](../development/hrm-ui-standard.md)

| Loại | Số module chính | Phân loại |
| --- | --- | --- |
| A | 17 | Standard CRUD |
| B | 2 | Tree CRUD |
| C | 24 | Business CRUD |
| D | 1 | Full-page Profile |
| E | 4 | Master–Detail |
| F | 0 | Calendar |
| G | 4 | Business Processing |
| H | 1 | Report |
| I | 29 | Integration, Core hoặc ORM hỗ trợ |

| Module | Loại | Bằng chứng V1 | Trạng thái | Đích |
| --- | --- | --- | --- | --- |
| [AppContractTypes](../requirements/app-contract-types.md) | A | [src/Model/Table/AppContractTypesTable.php](../../../hrm/src/Model/Table/AppContractTypesTable.php) | READY_FOR_MANUAL_ACCEPTANCE (V2) | Trang riêng, Modal |
| [AppendixContracts](../requirements/appendix-contracts.md) | E | [src/Controller/AppendixContractsController.php](../../../hrm/src/Controller/AppendixContractsController.php) | READY_FOR_MANUAL_ACCEPTANCE (V2) | Grid/Modal trong hợp đồng |
| [AttendanceItems](../requirements/attendance-items.md) | I | [src/Model/Table/AttendanceItemsTable.php](../../../hrm/src/Model/Table/AttendanceItemsTable.php) | VERIFIED_FROM_SOURCE | Grid đọc theo header, thao tác ghi nằm trong engine. |
| [AttendanceLogs](../requirements/attendance-logs.md) | I | [src/Model/Table/AttendanceLogsTable.php](../../../hrm/src/Model/Table/AttendanceLogsTable.php) | NEEDS_BUSINESS_CONFIRMATION | Nguồn đọc cho Workday Analysis, chờ xác minh tích hợp thiết bị. |
| [Attendances](../requirements/attendances.md) | G | [src/Controller/AttendancesController.php](../../../hrm/src/Controller/AttendancesController.php) | VERIFIED_FROM_SOURCE | Modal |
| [AttGrades](../requirements/att-grades.md) | C | [src/Controller/AttGradesController.php](../../../hrm/src/Controller/AttGradesController.php) | VERIFIED_FROM_SOURCE | Modal |
| [AttGradeTypes](../requirements/att-grade-types.md) | C | [src/Controller/AttGradeTypesController.php](../../../hrm/src/Controller/AttGradeTypesController.php) | VERIFIED_FROM_SOURCE | Full-page |
| [Banks](../requirements/banks.md) | I | [src/Model/Table/BanksTable.php](../../../hrm/src/Model/Table/BanksTable.php) | NEEDS_BUSINESS_CONFIRMATION | Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. |
| [BusinessTripCosts](../requirements/business-trip-costs.md) | I | [src/Model/Table/BusinessTripCostsTable.php](../../../hrm/src/Model/Table/BusinessTripCostsTable.php) | NEEDS_BUSINESS_CONFIRMATION | Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. |
| [BusinessTripEmployees](../requirements/business-trip-employees.md) | I | [src/Model/Table/BusinessTripEmployeesTable.php](../../../hrm/src/Model/Table/BusinessTripEmployeesTable.php) | NEEDS_BUSINESS_CONFIRMATION | Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. |
| [BusinessTrips](../requirements/business-trips.md) | C | [src/Model/Table/BusinessTripsTable.php](../../../hrm/src/Model/Table/BusinessTripsTable.php) | NEEDS_BUSINESS_CONFIRMATION | Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. |
| [Candidates](../requirements/candidates.md) | C | [src/Model/Table/CandidatesTable.php](../../../hrm/src/Model/Table/CandidatesTable.php) | NOT_IMPLEMENTED | Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. |
| [Companies](../requirements/companies.md) | I | [src/Service/OptionService.php](../../../hrm/src/Service/OptionService.php) | VERIFIED_FROM_SNAPSHOT | Bảng `companies` và consumer OrgStructures đã xác nhận. Phase 5 chốt scope và giao diện. |
| [Contracts](../requirements/contracts.md) | E | [src/Controller/ContractsController.php](../../../hrm/src/Controller/ContractsController.php) | READY_FOR_MANUAL_ACCEPTANCE (V2) | Full-page |
| [ContractTypes](../requirements/contract-types.md) | A | [src/Model/Table/ContractTypesTable.php](../../../hrm/src/Model/Table/ContractTypesTable.php) | READY_FOR_MANUAL_ACCEPTANCE (V2) | Trang riêng, Modal |
| [CostCenters](../requirements/cost-centers.md) | I | [src/Model/Table/CostCentersTable.php](../../../hrm/src/Model/Table/CostCentersTable.php) | NEEDS_BUSINESS_CONFIRMATION | Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. |
| [Countries](../requirements/countries.md) | I | [src/Model/Table/CountriesTable.php](../../../hrm/src/Model/Table/CountriesTable.php) | NEEDS_BUSINESS_CONFIRMATION | Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. |
| [Currencies](../requirements/currencies.md) | A | [Controller V2](../../src/Controller/CurrenciesController.php) | READY_FOR_MANUAL_ACCEPTANCE (V2) | Danh mục độc lập và Modal. DDL đã đối chiếu C03. Quyền runtime và ánh xạ ID lịch sử cần nghiệm thu. |
| [Dashboard](../requirements/dashboard.md) | H | [src/Controller/DashboardController.php](../../../hrm/src/Controller/DashboardController.php) | PARTIALLY_IMPLEMENTED | Giữ Dashboard Starter. Nội dung báo cáo cần xác nhận. |
| [Departments](../requirements/departments.md) | I | [src/Service/OptionService.php](../../../hrm/src/Service/OptionService.php) | NEEDS_DATABASE_SCHEMA | Giữ phạm vi alias đến khi có schema và consumer. |
| [Disciplines](../requirements/disciplines.md) | C | [src/Controller/DisciplinesController.php](../../../hrm/src/Controller/DisciplinesController.php) | VERIFIED_FROM_SOURCE | Full-page |
| [DisciplineTypes](../requirements/discipline-types.md) | A | [src/Controller/DisciplineTypesController.php](../../../hrm/src/Controller/DisciplineTypesController.php) | VERIFIED_FROM_SOURCE | Modal |
| [Districts](../requirements/districts.md) | I | [src/Model/Table/DistrictsTable.php](../../../hrm/src/Model/Table/DistrictsTable.php) | NEEDS_BUSINESS_CONFIRMATION | Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. |
| [DocumentRequests](../requirements/document-requests.md) | I | [src/Model/Table/DocumentRequestsTable.php](../../../hrm/src/Model/Table/DocumentRequestsTable.php) | NEEDS_BUSINESS_CONFIRMATION | Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. |
| [Documents](../requirements/documents.md) | B | [src/Model/Table/DocumentsTable.php](../../../hrm/src/Model/Table/DocumentsTable.php) | NEEDS_BUSINESS_CONFIRMATION | Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. |
| [DutyCreditRules](../requirements/duty-credit-rules.md) | C | [src/Controller/DutyCreditRulesController.php](../../../hrm/src/Controller/DutyCreditRulesController.php) | VERIFIED_FROM_SOURCE | Modal |
| [DutyDailyAdjustments](../requirements/duty-daily-adjustments.md) | G | [src/Controller/DutyDailyAdjustmentsController.php](../../../hrm/src/Controller/DutyDailyAdjustmentsController.php) | VERIFIED_FROM_SOURCE | Màn hình đối soát chỉ đọc theo snapshot. |
| [DutyPolicies](../requirements/duty-policies.md) | C | [src/Controller/DutyPoliciesController.php](../../../hrm/src/Controller/DutyPoliciesController.php) | VERIFIED_FROM_SOURCE | Full-page |
| [DutyRests](../requirements/duty-rests.md) | C | [src/Controller/DutyRestsController.php](../../../hrm/src/Controller/DutyRestsController.php) | VERIFIED_FROM_SOURCE | Full-page |
| [DutyTypes](../requirements/duty-types.md) | A | [src/Controller/DutyTypesController.php](../../../hrm/src/Controller/DutyTypesController.php) | VERIFIED_FROM_SOURCE | Modal |
| [Educations](../requirements/educations.md) | A | [src/Controller/EducationsController.php](../../../hrm/src/Controller/EducationsController.php) | VERIFIED_FROM_SOURCE | Modal |
| [EmployeeBankAccounts](../requirements/employee-bank-accounts.md) | C | [src/Controller/EmployeeBankAccountsController.php](../../../hrm/src/Controller/EmployeeBankAccountsController.php) | VERIFIED_FROM_SOURCE | Full-page |
| [EmployeeCertificates](../requirements/employee-certificates.md) | C | [src/Controller/EmployeeCertificatesController.php](../../../hrm/src/Controller/EmployeeCertificatesController.php) | VERIFIED_FROM_SOURCE | Full-page |
| [EmployeeDocumentRequests](../requirements/employee-document-requests.md) | C | [src/Controller/EmployeeDocumentRequestsController.php](../../../hrm/src/Controller/EmployeeDocumentRequestsController.php) | VERIFIED_FROM_SOURCE | Full-page |
| [EmployeeDuties](../requirements/employee-duties.md) | C | [src/Controller/EmployeeDutiesController.php](../../../hrm/src/Controller/EmployeeDutiesController.php) | VERIFIED_FROM_SOURCE | Full-page |
| [EmployeeGroups](../requirements/employee-groups.md) | A | [src/Controller/EmployeeGroupsController.php](../../../hrm/src/Controller/EmployeeGroupsController.php) | VERIFIED_FROM_SOURCE | Modal |
| [EmployeeLevels](../requirements/employee-levels.md) | A | [src/Controller/EmployeeLevelsController.php](../../../hrm/src/Controller/EmployeeLevelsController.php) | VERIFIED_FROM_SOURCE | Modal |
| [EmployeeQualifications](../requirements/employee-qualifications.md) | C | [src/Controller/EmployeeQualificationsController.php](../../../hrm/src/Controller/EmployeeQualificationsController.php) | VERIFIED_FROM_SOURCE | Full-page |
| [Employees](../requirements/employees.md) | D | [src/Controller/EmployeesController.php](../../../hrm/src/Controller/EmployeesController.php) | VERIFIED_FROM_SOURCE | Full-page |
| [EmployeeTypes](../requirements/employee-types.md) | A | [src/Controller/EmployeeTypesController.php](../../../hrm/src/Controller/EmployeeTypesController.php) | VERIFIED_FROM_SOURCE | Modal |
| [Ethnics](../requirements/ethnics.md) | A | [src/Controller/EthnicsController.php](../../../hrm/src/Controller/EthnicsController.php) | VERIFIED_FROM_SOURCE | Modal |
| [FaultTypes](../requirements/fault-types.md) | A | [src/Controller/FaultTypesController.php](../../../hrm/src/Controller/FaultTypesController.php) | VERIFIED_FROM_SOURCE | Modal |
| [Graduations](../requirements/graduations.md) | A | [src/Controller/GraduationsController.php](../../../hrm/src/Controller/GraduationsController.php) | VERIFIED_FROM_SOURCE | Modal |
| [Holidays](../requirements/holidays.md) | I | [src/Model/Table/HolidaysTable.php](../../../hrm/src/Model/Table/HolidaysTable.php) | NEEDS_BUSINESS_CONFIRMATION | Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. |
| [JobTitles](../requirements/job-titles.md) | A | [src/Controller/JobTitlesController.php](../../../hrm/src/Controller/JobTitlesController.php) | VERIFIED_FROM_SOURCE | Modal |
| [LaborForms](../requirements/labor-forms.md) | A | [src/Controller/LaborFormsController.php](../../../hrm/src/Controller/LaborFormsController.php) | VERIFIED_FROM_SOURCE | Modal |
| [LaborTypes](../requirements/labor-types.md) | A | [src/Controller/LaborTypesController.php](../../../hrm/src/Controller/LaborTypesController.php) | VERIFIED_FROM_SOURCE | Modal |
| [LeaveDays](../requirements/leave-days.md) | C | [src/Controller/LeaveDaysController.php](../../../hrm/src/Controller/LeaveDaysController.php) | VERIFIED_FROM_SOURCE | Modal |
| [LeaveTypes](../requirements/leave-types.md) | I | [src/Model/Table/LeaveTypesTable.php](../../../hrm/src/Model/Table/LeaveTypesTable.php) | NEEDS_BUSINESS_CONFIRMATION | Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. |
| [Locations](../requirements/locations.md) | I | [src/Model/Table/LocationsTable.php](../../../hrm/src/Model/Table/LocationsTable.php) | NEEDS_BUSINESS_CONFIRMATION | Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. |
| [Maternities](../requirements/maternities.md) | C | [src/Model/Table/MaternitiesTable.php](../../../hrm/src/Model/Table/MaternitiesTable.php) | NEEDS_BUSINESS_CONFIRMATION | Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. |
| [Nationalities](../requirements/nationalities.md) | I | [src/Model/Table/NationalitiesTable.php](../../../hrm/src/Model/Table/NationalitiesTable.php) | NEEDS_BUSINESS_CONFIRMATION | Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. |
| [Options](../requirements/options.md) | I | [src/Controller/OptionsController.php](../../../hrm/src/Controller/OptionsController.php) | PARTIALLY_IMPLEMENTED | API lookup theo consumer và scope đã duyệt. |
| [OrgRosters](../requirements/org-rosters.md) | C | [src/Controller/OrgRostersController.php](../../../hrm/src/Controller/OrgRostersController.php) | VERIFIED_FROM_SOURCE | Full-page |
| [OrgStructures](../requirements/org-structures.md) | B | [src/Controller/OrgStructuresController.php](../../../hrm/src/Controller/OrgStructuresController.php) | VERIFIED_FROM_SOURCE | Modal |
| [Overtimes](../requirements/overtimes.md) | C | [src/Controller/OvertimesController.php](../../../hrm/src/Controller/OvertimesController.php) | VERIFIED_FROM_SOURCE | Modal |
| [OvertimeTypes](../requirements/overtime-types.md) | I | [src/Model/Table/OvertimeTypesTable.php](../../../hrm/src/Model/Table/OvertimeTypesTable.php) | NEEDS_BUSINESS_CONFIRMATION | Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. |
| [PayrollGroups](../requirements/payroll-groups.md) | I | [src/Model/Table/PayrollGroupsTable.php](../../../hrm/src/Model/Table/PayrollGroupsTable.php) | NOT_IMPLEMENTED | Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. |
| [PayrollTables](../requirements/payroll-tables.md) | G | [src/Model/Table/PayrollTablesTable.php](../../../hrm/src/Model/Table/PayrollTablesTable.php) | NOT_IMPLEMENTED | Lookup Employees, nghiệp vụ lương thuộc phase sau. |
| [Permissions](../requirements/permissions.md) | I | [src/Controller/PermissionsController.php](../../../hrm/src/Controller/PermissionsController.php) | VERIFIED_FROM_SOURCE | Giữ màn hình quản trị quyền Starter với các ngữ cảnh role/user. |
| [Positions](../requirements/positions.md) | A | [src/Controller/PositionsController.php](../../../hrm/src/Controller/PositionsController.php) | VERIFIED_FROM_SOURCE | Modal |
| [Pregnancies](../requirements/pregnancies.md) | C | [src/Model/Table/PregnanciesTable.php](../../../hrm/src/Model/Table/PregnanciesTable.php) | NEEDS_BUSINESS_CONFIRMATION | Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. |
| [Processes](../requirements/processes.md) | I | [src/Model/Table/ProcessesTable.php](../../../hrm/src/Model/Table/ProcessesTable.php) | NOT_IMPLEMENTED | Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. |
| [Provinces](../requirements/provinces.md) | I | [src/Model/Table/ProvincesTable.php](../../../hrm/src/Model/Table/ProvincesTable.php) | NEEDS_BUSINESS_CONFIRMATION | Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. |
| [ReasonResigns](../requirements/reason-resigns.md) | A | [src/Controller/ReasonResignsController.php](../../../hrm/src/Controller/ReasonResignsController.php) | VERIFIED_FROM_SOURCE | Modal |
| [Regions](../requirements/regions.md) | A | [src/Controller/RegionsController.php](../../../hrm/src/Controller/RegionsController.php) | VERIFIED_FROM_SOURCE | Modal |
| [Religions](../requirements/religions.md) | A | [src/Controller/ReligionsController.php](../../../hrm/src/Controller/ReligionsController.php) | VERIFIED_FROM_SOURCE | Modal |
| [Rewards](../requirements/rewards.md) | C | [src/Controller/RewardsController.php](../../../hrm/src/Controller/RewardsController.php) | VERIFIED_FROM_SOURCE | Full-page |
| [RewardTypes](../requirements/reward-types.md) | A | [src/Controller/RewardTypesController.php](../../../hrm/src/Controller/RewardTypesController.php) | VERIFIED_FROM_SOURCE | Modal |
| [RolePermissions](../requirements/role-permissions.md) | I | [src/Model/Table/RolePermissionsTable.php](../../../hrm/src/Model/Table/RolePermissionsTable.php) | NEEDS_BUSINESS_CONFIRMATION | Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. |
| [Roles](../requirements/roles.md) | C | [src/Controller/RolesController.php](../../../hrm/src/Controller/RolesController.php) | VERIFIED_FROM_SOURCE | Modal |
| [Rosters](../requirements/rosters.md) | C | [src/Controller/RostersController.php](../../../hrm/src/Controller/RostersController.php) | VERIFIED_FROM_SOURCE | Full-page |
| [SalaryRankDetails](../requirements/salary-rank-details.md) | E | [src/Model/Table/SalaryRankDetailsTable.php](../../../hrm/src/Model/Table/SalaryRankDetailsTable.php) | READY_FOR_MANUAL_ACCEPTANCE (V2) | Lookup theo consumer, writer độc lập cần nghiệp vụ đã duyệt. |
| [SalaryRanks](../requirements/salary-ranks.md) | E | [src/Model/Table/SalaryRanksTable.php](../../../hrm/src/Model/Table/SalaryRanksTable.php) | READY_FOR_MANUAL_ACCEPTANCE (V2) | Lookup theo consumer, writer độc lập cần nghiệp vụ đã duyệt. |
| [ShiftOvertimes](../requirements/shift-overtimes.md) | I | [src/Model/Table/ShiftOvertimesTable.php](../../../hrm/src/Model/Table/ShiftOvertimesTable.php) | NEEDS_BUSINESS_CONFIRMATION | Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. |
| [Shifts](../requirements/shifts.md) | C | [src/Controller/ShiftsController.php](../../../hrm/src/Controller/ShiftsController.php) | VERIFIED_FROM_SOURCE | Modal |
| [UserPermissions](../requirements/user-permissions.md) | I | [src/Model/Table/UserPermissionsTable.php](../../../hrm/src/Model/Table/UserPermissionsTable.php) | VERIFIED_FROM_SOURCE | Tích hợp override theo user ở Permissions. |
| [UserRoles](../requirements/user-roles.md) | I | [src/Model/Table/UserRolesTable.php](../../../hrm/src/Model/Table/UserRolesTable.php) | NEEDS_BUSINESS_CONFIRMATION | Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. |
| [Users](../requirements/users.md) | C | [src/Controller/UsersController.php](../../../hrm/src/Controller/UsersController.php) | PARTIALLY_IMPLEMENTED | Modal |
| [Wards](../requirements/wards.md) | I | [src/Model/Table/WardsTable.php](../../../hrm/src/Model/Table/WardsTable.php) | NEEDS_BUSINESS_CONFIRMATION | Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. |
| [Workdays](../requirements/workdays.md) | G | [src/Model/Table/WorkdaysTable.php](../../../hrm/src/Model/Table/WorkdaysTable.php) | PARTIALLY_IMPLEMENTED | Luồng phân tích/preview độc lập có thể điều hướng từ Attendances. Chốt quyền mở trang và phạm vi sửa Manual. |
| [WorkHistories](../requirements/work-histories.md) | C | [src/Model/Table/WorkHistoriesTable.php](../../../hrm/src/Model/Table/WorkHistoriesTable.php) | NEEDS_BUSINESS_CONFIRMATION | Tích hợp theo consumer. Màn hình hoặc writer riêng cần nghiệp vụ đã duyệt. |

## Entry point không có Table riêng

| Entry point | Loại | Nguồn | Trạng thái |
| --- | --- | --- | --- |
| Lịch trực tháng | F | [src/Controller/EmployeeDutiesController.php](../../../hrm/src/Controller/EmployeeDutiesController.php) | VERIFIED_FROM_SOURCE |
| AnalyseWorkdays | I | [src/Command/AnalyseWorkdaysCommand.php](../../../hrm/src/Command/AnalyseWorkdaysCommand.php) | VERIFIED_FROM_SOURCE |
| CalculateAttendances | I | [src/Command/CalculateAttendancesCommand.php](../../../hrm/src/Command/CalculateAttendancesCommand.php) | VERIFIED_FROM_SOURCE |
| CreateAdmin | I | [src/Command/CreateAdminCommand.php](../../../hrm/src/Command/CreateAdminCommand.php) | VERIFIED_FROM_SOURCE |
| Nguồn đồng bộ thiết bị | I | [src/Service/WorkdayAnalysisService.php](../../../hrm/src/Service/WorkdayAnalysisService.php) | NEEDS_BUSINESS_CONFIRMATION |

Trạng thái trên mô tả chức năng. DDL và runtime có trạng thái riêng tại [schema](database-schema-evidence.md) và [tiến độ](migration-progress.md).

Bằng chứng [Services](../../../hrm/src/Service/) · [Commands](../../../hrm/src/Command/) · [Tables](../../../hrm/src/Model/Table/) · [Entities](../../../hrm/src/Model/Entity/) · [Templates](../../../hrm/templates/) · [JS modules](../../../hrm/webroot/js/modules/).

## Cập nhật Phase 4.2

Có Controller, Table, Entity, Policy, view, form và JS V2 cho `Religions`, `Educations`, `Graduations`, `LaborTypes`, `LaborForms`, `ReasonResigns`, `EmployeeLevels`, `EmployeeGroups`, `EmployeeTypes`. Mỗi module là một trang độc lập với modal dùng chung cho thêm/sửa. Cả chín ở READY_FOR_MANUAL_ACCEPTANCE. [Ma trận module và dependencies](phase-04-02-master-data-review.md#trạng-thái-từng-module)

## Cập nhật Phase 4.3

V2 có tám danh mục độc lập JobTitles, Positions, Regions, RewardTypes, DisciplineTypes, FaultTypes, ContractTypes và AppContractTypes. Có Controller, Table, Entity, Policy, view, popup, JS và quyền riêng cho từng danh mục. Tất cả ở READY_FOR_MANUAL_ACCEPTANCE. Các mục nguồn bên trên ghi hiện trạng phân tích V1. [Ma trận Phase 4.3](phase-04-03-master-data-review.md) · [Danh mục còn lại](remaining-master-data.md)

## Cập nhật Phase 4.4

V2 có 18 màn hình danh mục. Bốn bảng địa chỉ, Nationalities, Banks, DocumentRequests và SalaryRanks/SalaryRankDetails có lookup nội bộ chỉ đọc. V1 có bảng `companies` trong snapshot và sử dụng qua alias/association, phần triển khai cùng Locations và OrgStructures thuộc Phase 5. Hồ sơ chuyên môn/chứng chỉ là tính năng trên bản ghi nhân viên, với Graduations đã có cho bằng cấp. Các danh mục và luồng còn lại ghi theo phân loại, người dùng và phase. [Danh mục sau 4.4](remaining-master-data.md)

## Cập nhật Phase 5

OrgStructures có màn hình độc lập, Controller/Table/Entity/Policy và hierarchy service. Companies và Locations là nguồn lookup qua OptionService. Trạng thái CRUD của hai nguồn là NOT_APPLICABLE. Nghĩa vụ scope của Employees và các consumer cây chuyển theo phase tương ứng. [Báo cáo Phase 5](phase-05-organization-review.md)

## Cập nhật Phase 6

Employees có danh sách, hồ sơ Full-page, API, Table/Entity, Policy, input và validator địa chỉ. Users giữ ID liên kết hiện có. Contracts, WorkHistories và hồ sơ mở rộng tiếp tục theo từng scope. [Review Phase 6](phase-06-employee-review.md)

## Cập nhật Phase 7

EmployeeQualifications, EmployeeCertificates, EmployeeBankAccounts và EmployeeDocumentRequests có bốn màn hình nghiệp vụ riêng trong V2. Banks và DocumentRequests được nối dạng lookup-only. Graduations dùng danh mục đã có. Tệp, cảnh báo chứng chỉ, tài khoản mặc định và luồng phê duyệt là các quyết định nghiệp vụ riêng. [Báo cáo Phase 7](phase-07-employee-documents-review.md)

## Cập nhật Phase 7.7

Rewards và Disciplines đã có màn hình độc lập, modal hồ sơ và quản lý tệp quyết định theo V1. Cả hai chuyển từ Phase 9 sang Phase 7.7. Phase 9 giữ phần review Employee Records còn thiếu. [Báo cáo Phase 7.7](phase-07-07-rewards-disciplines-review.md)

### Phase 8 — Hợp đồng

Contracts có danh sách riêng, trang thêm/sửa/xem. AppendixContracts có Grid trong hợp đồng và Modal theo quyền riêng. SalaryRanks và SalaryRankDetails ở chế độ lookup. [Báo cáo Phase 8](phase-08-contract-management-review.md)

## Rà soát Phase 9

V2 có 29 module nghiệp vụ tổ chức/nhân sự đã triển khai, gồm 28 màn hình độc lập và phụ lục thuộc hợp đồng. Currencies có CRUD sau Phase 8.9. WorkHistories có lookup trong Contracts và chờ xác nhận workflow ghi. Các nguồn lương, địa giới và giấy tờ lookup tiếp tục được dùng theo consumer. Các module chấm công, dữ liệu ngoại lệ và phạm vi phase tương ứng có inventory riêng. [Review hồ sơ](phase-09-employee-records-review.md) · [Inventory Attendance](attendance-module-inventory.md)

## Cập nhật Phase 10

Phase 10 đã hoàn thành theo xác nhận người dùng. Kiểm MySQL và quyền runtime theo dõi riêng. AttGradeTypes, Shifts, AttGrades và LeaveTypes đều có danh sách và Modal. Holidays ở phạm vi tham chiếu. ShiftOvertimes chưa thấy consumer thuật toán cần chuyển. [Review Phase 10](phase-10-attendance-configuration-review.md)


## Cập nhật Phase 11

| Module V2 | Route | Mẫu màn hình | Trạng thái |
| --- | --- | --- | --- |
| Rosters | `/rosters` | Grid và Modal bảy ô ca, Employee Lookup | `READY_FOR_MANUAL_ACCEPTANCE` |
| OrgRosters | `/org-rosters` | Grid và Modal hai tuần, OrgStructureTree chọn đơn | `READY_FOR_MANUAL_ACCEPTANCE` |

[Báo cáo Phase 11](phase-11-roster-management-review.md)


## Phase 12 — Nghỉ phép và tăng ca

`LeaveDays` tại `/leave-days` và `Overtimes` tại `/overtimes` có CRUD Modal độc lập, `READY_FOR_MANUAL_ACCEPTANCE`. OvertimeTypes chỉ là nguồn lookup từ catalog hiện có. [Báo cáo](phase-12-leave-overtime-review.md)


## Phase 13 — Trực và ra trực

DutyTypes, DutyPolicies, DutyCreditRules, EmployeeDuties và DutyRests có CRUD Modal. EmployeeDuties có lịch tháng từ V1. DutyDailyAdjustments xem snapshot chỉ đọc. Trạng thái triển khai là `READY_FOR_MANUAL_ACCEPTANCE`. Điều chỉnh công do runner Attendance ở phase sau. [Báo cáo](phase-13-duty-management-review.md)

## Triển khai Phase 14

Workdays có màn hình độc lập, API đọc, preview và phân tích có lưu và CLI. AttendanceLogs có Table/Entity nội bộ cho reader; source V1 thiếu màn hình/log writer. Holidays, Pregnancies, Maternities và BusinessTrips được đọc như nguồn engine. Đồng bộ SQL Server đang BLOCKED. Attendances, AttendanceItems và snapshot Duty vẫn ở Phase 15. [Review Phase 14](phase-14-workday-analysis-review.md)

## Triển khai Phase 15

Attendances và AttendanceItems đã chuyển giao màn hình tổng hợp tháng, modal, Table/Entity, Policy, CLI và engine. Phép tính dùng Workdays đã lưu và NoInOut khi đủ điều kiện. [Review](phase-15-attendance-calculation-review.md)
