# Phase 16.5 — Permission coverage matrix

Application router ghi nhận 19 route declarations gồm 17 fixed và 2 fallback. Có 50 controller concrete, AppController base, 49 Policy concrete và 2 base. 343 public actions được đối chiếu với method guards, 265 action đăng ký Api.errorActions, 197 permission codes trực tiếp hoặc qua consumer map. Menu có 49 mục đối chiếu quyền tương ứng. Mã Policy tồn tại độc lập với grant thực tế.

Path trong bảng là route chính hoặc path DashedRoute điển hình. Fallback cũng phân phối action theo Controller và vẫn thực thi allowMethod/Policy. Route legacy Pages::display không có Controller, đánh dấu stale và chưa có action thực thi. Auth-only gồm Dashboard, logout. Login là action guest duy nhất. Duty transitions sử dụng guard trong hàm private. Các test được liệt kê theo path hoặc nhóm consumer, chưa có behavior test riêng cho mọi role/action.

## Menu

| Menu | Controller | Key | Điều kiện |
| --- | --- | --- | --- |
| Tổng quan | Dashboard | Authenticated | Khớp index guard/entrypoint |
| Cơ cấu tổ chức | OrgStructures | org_structures.view | Khớp index guard/entrypoint |
| Nhân viên | Employees | employees.view | Khớp index guard/entrypoint |
| Trình độ chuyên môn | EmployeeQualifications | employee_qualifications.view | Khớp index guard/entrypoint |
| Chứng chỉ nhân viên | EmployeeCertificates | employee_certificates.view | Khớp index guard/entrypoint |
| Tài khoản ngân hàng | EmployeeBankAccounts | employee_bank_accounts.view | Khớp index guard/entrypoint |
| Yêu cầu giấy tờ | EmployeeDocumentRequests | employee_document_requests.view | Khớp index guard/entrypoint |
| Khen thưởng | Rewards | rewards.view | Khớp index guard/entrypoint |
| Kỷ luật | Disciplines | disciplines.view | Khớp index guard/entrypoint |
| Danh sách hợp đồng | Contracts | contracts.view | Khớp index guard/entrypoint |
| Tiền tệ | Currencies | currencies.view | Khớp index guard/entrypoint |
| Dân tộc | Ethnics | ethnics.view | Khớp index guard/entrypoint |
| Tôn giáo | Religions | religions.view | Khớp index guard/entrypoint |
| Trình độ học vấn | Educations | educations.view | Khớp index guard/entrypoint |
| Trình độ tốt nghiệp | Graduations | graduations.view | Khớp index guard/entrypoint |
| Loại lao động | LaborTypes | labor_types.view | Khớp index guard/entrypoint |
| Hình thức lao động | LaborForms | labor_forms.view | Khớp index guard/entrypoint |
| Lý do nghỉ việc | ReasonResigns | reason_resigns.view | Khớp index guard/entrypoint |
| Cấp bậc nhân viên | EmployeeLevels | employee_levels.view | Khớp index guard/entrypoint |
| Nhóm nhân viên | EmployeeGroups | employee_groups.view | Khớp index guard/entrypoint |
| Loại nhân viên | EmployeeTypes | employee_types.view | Khớp index guard/entrypoint |
| Chức danh công việc | JobTitles | job_titles.view | Khớp index guard/entrypoint |
| Vị trí công việc | Positions | positions.view | Khớp index guard/entrypoint |
| Vùng | Regions | regions.view | Khớp index guard/entrypoint |
| Loại khen thưởng | RewardTypes | reward_types.view | Khớp index guard/entrypoint |
| Loại kỷ luật | DisciplineTypes | discipline_types.view | Khớp index guard/entrypoint |
| Loại vi phạm | FaultTypes | fault_types.view | Khớp index guard/entrypoint |
| Loại hợp đồng | ContractTypes | contract_types.view | Khớp index guard/entrypoint |
| Loại phụ lục hợp đồng | AppContractTypes | app_contract_types.view | Khớp index guard/entrypoint |
| Phân tích ngày công | Workdays | attendances.calculate | Khớp index guard/entrypoint |
| Bảng công nhân viên | Attendances | attendances.view | Khớp index guard/entrypoint |
| Cấu hình | Shifts | shifts.view | Khớp index guard/entrypoint |
| Loại phương thức tính công | AttGradeTypes | att_grade_types.view | Khớp index guard/entrypoint |
| Phân công phương thức tính công | AttGrades | att_grades.view | Khớp index guard/entrypoint |
| Loại nghỉ phép | LeaveTypes | leave_types.view | Khớp index guard/entrypoint |
| Lịch làm việc | Rosters | rosters.view | Khớp index guard/entrypoint |
| Lịch làm việc đơn vị | OrgRosters | org_rosters.view | Khớp index guard/entrypoint |
| Nghỉ phép | LeaveDays | leave_days.view | Khớp index guard/entrypoint |
| Tăng ca | Overtimes | overtimes.view | Khớp index guard/entrypoint |
| Trực và ra trực | DutyTypes | duty_types.view | Khớp index guard/entrypoint |
| Chính sách trực và ra trực | DutyPolicies | duty_policies.view | Khớp index guard/entrypoint |
| Quy tắc công ra trực | DutyCreditRules | duty_credit_rules.view | Khớp index guard/entrypoint |
| Phân công trực nhân viên | EmployeeDuties | employee_duties.view | Khớp index guard/entrypoint |
| Đăng ký ra trực | DutyRests | duty_rests.view | Khớp index guard/entrypoint |
| Đối soát công trực | DutyDailyAdjustments | duty_daily_adjustments.view | Khớp index guard/entrypoint |
| Danh Demo | DemoCategories | demo_categories.view | Khớp index guard/entrypoint |
| Tài khoản | Users | users.view | Khớp index guard/entrypoint |
| Vai trò | Roles | roles.view | Khớp index guard/entrypoint |
| Phân quyền | Permissions | permissions.view | Khớp index guard/entrypoint |

## Public actions

### AppContractTypes

| Controller/action | Route và method | Authorization call | Policy và permission code | UI/consumer | Test files / scope | Kết quả |
| --- | --- | --- | --- | --- | --- | --- |
| [index](../../src/Controller/AppContractTypesController.php#L19) | `/app-contract-types` · GET | authorize($table, index) | AppContractTypesTablePolicy · `app_contract_types.view` | [app-contract-types.js](../../webroot/js/modules/app-contract-types.js) |  | VERIFIED static |
| [getAppContractTypes](../../src/Controller/AppContractTypesController.php#L37) | `/app-contract-types/get-app-contract-types` · GET · JSON opt-in | authorize($table, view) | AppContractTypesTablePolicy · `app_contract_types.view` | [app-contract-types.js](../../webroot/js/modules/app-contract-types.js) |  | VERIFIED static |
| [view](../../src/Controller/AppContractTypesController.php#L57) | `/app-contract-types/view/{id}` · GET · JSON opt-in | authorize($table, view) | AppContractTypesTablePolicy · `app_contract_types.view` | [app-contract-types.js](../../webroot/js/modules/app-contract-types.js) |  | VERIFIED static |
| [add](../../src/Controller/AppContractTypesController.php#L68) | `/app-contract-types/add` · POST · JSON opt-in | authorize($table, add) | AppContractTypesTablePolicy · `app_contract_types.create` | [app-contract-types.js](../../webroot/js/modules/app-contract-types.js) |  | VERIFIED static |
| [edit](../../src/Controller/AppContractTypesController.php#L78) | `/app-contract-types/edit/{id}` · PUT · JSON opt-in | authorize($table, edit) | AppContractTypesTablePolicy · `app_contract_types.edit` | [app-contract-types.js](../../webroot/js/modules/app-contract-types.js) |  | VERIFIED static |
| [delete](../../src/Controller/AppContractTypesController.php#L89) | `/app-contract-types/delete/{id}` · DELETE · JSON opt-in | authorize($table, delete) | AppContractTypesTablePolicy · `app_contract_types.delete` | [app-contract-types.js](../../webroot/js/modules/app-contract-types.js) |  | VERIFIED static |

### AppendixContracts

| Controller/action | Route và method | Authorization call | Policy và permission code | UI/consumer | Test files / scope | Kết quả |
| --- | --- | --- | --- | --- | --- | --- |
| [getList](../../src/Controller/AppendixContractsController.php#L16) | `/contracts/{contractId}/appendices` · GET · JSON opt-in | authorize($table, view) | AppendixContractsTablePolicy · `appendix_contracts.view` | UI hoặc API trong module | [ContractManagementTest](../../tests/TestCase/Controller/ContractManagementTest.php) | VERIFIED static · có test consumer |
| [view](../../src/Controller/AppendixContractsController.php#L36) | `/contracts/{contractId}/appendices/{id}` · GET · JSON opt-in | authorize($table, view) | AppendixContractsTablePolicy · `appendix_contracts.view` | UI hoặc API trong module | [ContractManagementTest](../../tests/TestCase/Controller/ContractManagementTest.php) | VERIFIED static · có test consumer |
| [add](../../src/Controller/AppendixContractsController.php#L58) | `/contracts/{contractId}/appendices` · POST · JSON opt-in | authorize($table, add) | AppendixContractsTablePolicy · `appendix_contracts.create` | UI hoặc API trong module | [ContractManagementTest](../../tests/TestCase/Controller/ContractManagementTest.php) | VERIFIED static · có test consumer |
| [edit](../../src/Controller/AppendixContractsController.php#L66) | `/contracts/{contractId}/appendices/{id}` · PUT · JSON opt-in | authorize($table, edit) | AppendixContractsTablePolicy · `appendix_contracts.edit` | UI hoặc API trong module | [ContractManagementTest](../../tests/TestCase/Controller/ContractManagementTest.php) | VERIFIED static · có test consumer |
| [delete](../../src/Controller/AppendixContractsController.php#L74) | `/contracts/{contractId}/appendices/{id}` · DELETE · JSON opt-in | authorize($table, delete) | AppendixContractsTablePolicy · `appendix_contracts.delete` | UI hoặc API trong module | [ContractManagementTest](../../tests/TestCase/Controller/ContractManagementTest.php) | VERIFIED static · có test consumer |

### AttGradeTypes

| Controller/action | Route và method | Authorization call | Policy và permission code | UI/consumer | Test files / scope | Kết quả |
| --- | --- | --- | --- | --- | --- | --- |
| [index](../../src/Controller/AttGradeTypesController.php#L14) | `/att-grade-types` · GET | authorize($table, index) | AttGradeTypesTablePolicy · `att_grade_types.view` | [att-grade-types.js](../../webroot/js/modules/att-grade-types.js) | [AttendanceConfigurationTest](../../tests/TestCase/Controller/AttendanceConfigurationTest.php) | VERIFIED static · có test consumer |
| [getList](../../src/Controller/AttGradeTypesController.php#L26) | `/att-grade-types/get-list` · GET · JSON opt-in | authorize($table, view) | AttGradeTypesTablePolicy · `att_grade_types.view` | [att-grade-types.js](../../webroot/js/modules/att-grade-types.js) |  | VERIFIED static |
| [view](../../src/Controller/AttGradeTypesController.php#L58) | `/att-grade-types/view/{id}` · GET · JSON opt-in | authorize($table, view) | AttGradeTypesTablePolicy · `att_grade_types.view` | [att-grade-types.js](../../webroot/js/modules/att-grade-types.js) | [AttendanceConfigurationTest](../../tests/TestCase/Controller/AttendanceConfigurationTest.php) | VERIFIED static · có test consumer |
| [getOptions](../../src/Controller/AttGradeTypesController.php#L78) | `/att-grade-types/get-options` · GET · JSON opt-in | authorize($table, view) | AttGradeTypesTablePolicy · `att_grade_types.view` | [att-grade-types.js](../../webroot/js/modules/att-grade-types.js) | [AttendanceConfigurationTest](../../tests/TestCase/Controller/AttendanceConfigurationTest.php) | VERIFIED static · có test consumer |
| [add](../../src/Controller/AttGradeTypesController.php#L89) | `/att-grade-types/add` · POST · JSON opt-in | authorize($table, add) | AttGradeTypesTablePolicy · `att_grade_types.create` | [att-grade-types.js](../../webroot/js/modules/att-grade-types.js) | [AttendanceConfigurationTest](../../tests/TestCase/Controller/AttendanceConfigurationTest.php) | VERIFIED static · có test consumer |
| [edit](../../src/Controller/AttGradeTypesController.php#L97) | `/att-grade-types/edit/{id}` · PUT · JSON opt-in | authorize($table, edit) | AttGradeTypesTablePolicy · `att_grade_types.edit` | [att-grade-types.js](../../webroot/js/modules/att-grade-types.js) | [AttendanceConfigurationTest](../../tests/TestCase/Controller/AttendanceConfigurationTest.php) | VERIFIED static · có test consumer |
| [delete](../../src/Controller/AttGradeTypesController.php#L105) | `/att-grade-types/delete/{id}` · DELETE · JSON opt-in | authorize($table, delete) | AttGradeTypesTablePolicy · `att_grade_types.delete` | [att-grade-types.js](../../webroot/js/modules/att-grade-types.js) | [AttendanceConfigurationTest](../../tests/TestCase/Controller/AttendanceConfigurationTest.php) | VERIFIED static · có test consumer |

### AttGrades

| Controller/action | Route và method | Authorization call | Policy và permission code | UI/consumer | Test files / scope | Kết quả |
| --- | --- | --- | --- | --- | --- | --- |
| [index](../../src/Controller/AttGradesController.php#L14) | `/att-grades` · GET | authorize($table, index) | AttGradesTablePolicy · `att_grades.view` | [att-grades.js](../../webroot/js/modules/att-grades.js) | [AttendanceConfigurationTest](../../tests/TestCase/Controller/AttendanceConfigurationTest.php) | VERIFIED static · có test consumer |
| [getList](../../src/Controller/AttGradesController.php#L26) | `/att-grades/get-list` · GET · JSON opt-in | authorize($table, view) | AttGradesTablePolicy · `att_grades.view` | [att-grades.js](../../webroot/js/modules/att-grades.js) | [AttendanceConfigurationTest](../../tests/TestCase/Controller/AttendanceConfigurationTest.php) | VERIFIED static · có test consumer |
| [view](../../src/Controller/AttGradesController.php#L57) | `/att-grades/view/{id}` · GET · JSON opt-in | authorize($table, view) | AttGradesTablePolicy · `att_grades.view` | [att-grades.js](../../webroot/js/modules/att-grades.js) | [AttendanceConfigurationTest](../../tests/TestCase/Controller/AttendanceConfigurationTest.php) | VERIFIED static · có test consumer |
| [getOptions](../../src/Controller/AttGradesController.php#L69) | `/att-grades/get-options` · GET · JSON opt-in | authorize($table, view) | AttGradesTablePolicy · `att_grades.view` | [att-grades.js](../../webroot/js/modules/att-grades.js) | [AttendanceConfigurationTest](../../tests/TestCase/Controller/AttendanceConfigurationTest.php) | VERIFIED static · có test consumer |
| [add](../../src/Controller/AttGradesController.php#L79) | `/att-grades/add` · POST · JSON opt-in | authorize($table, add) | AttGradesTablePolicy · `att_grades.create` | [att-grades.js](../../webroot/js/modules/att-grades.js) | [AttendanceConfigurationTest](../../tests/TestCase/Controller/AttendanceConfigurationTest.php) | VERIFIED static · có test consumer |
| [edit](../../src/Controller/AttGradesController.php#L87) | `/att-grades/edit/{id}` · PUT · JSON opt-in | authorize($table, edit) | AttGradesTablePolicy · `att_grades.edit` | [att-grades.js](../../webroot/js/modules/att-grades.js) | [AttendanceConfigurationTest](../../tests/TestCase/Controller/AttendanceConfigurationTest.php) | VERIFIED static · có test consumer |
| [delete](../../src/Controller/AttGradesController.php#L95) | `/att-grades/delete/{id}` · DELETE · JSON opt-in | authorize($table, delete) | AttGradesTablePolicy · `att_grades.delete` | [att-grades.js](../../webroot/js/modules/att-grades.js) | [AttendanceConfigurationTest](../../tests/TestCase/Controller/AttendanceConfigurationTest.php) | VERIFIED static · có test consumer |

### Attendances

| Controller/action | Route và method | Authorization call | Policy và permission code | UI/consumer | Test files / scope | Kết quả |
| --- | --- | --- | --- | --- | --- | --- |
| [index](../../src/Controller/AttendancesController.php#L21) | `/attendances` · GET | authorize($table, index) | AttendancesTablePolicy · `attendances.view` | [attendances.js](../../webroot/js/modules/attendances.js) | [AttendancesTest](../../tests/TestCase/Controller/AttendancesTest.php) | VERIFIED static · có test consumer |
| [getList](../../src/Controller/AttendancesController.php#L41) | `/attendances/get-list` · GET · JSON opt-in | authorize($table, view) | AttendancesTablePolicy · `attendances.view` | [attendances.js](../../webroot/js/modules/attendances.js) | [AttendancesTest](../../tests/TestCase/Controller/AttendancesTest.php) | VERIFIED static · có test consumer |
| [getOptions](../../src/Controller/AttendancesController.php#L86) | `/attendances/get-options` · GET · JSON opt-in | authorize($this->fetchTable('Attendances'), view) | AttendancesTablePolicy · `attendances.view` | [attendances.js](../../webroot/js/modules/attendances.js) | [AttendancesTest](../../tests/TestCase/Controller/AttendancesTest.php) | VERIFIED static · có test consumer |
| [view](../../src/Controller/AttendancesController.php#L93) | `/attendances/view/{id}` · GET · JSON opt-in | authorize($table, view) | AttendancesTablePolicy · `attendances.view` | [attendances.js](../../webroot/js/modules/attendances.js) | [AttendancesTest](../../tests/TestCase/Controller/AttendancesTest.php) | VERIFIED static · có test consumer |
| [add](../../src/Controller/AttendancesController.php#L123) | `/attendances/add` · POST · JSON opt-in | authorize($table, add) | AttendancesTablePolicy · `attendances.create` | [attendances.js](../../webroot/js/modules/attendances.js) | [AttendancesTest](../../tests/TestCase/Controller/AttendancesTest.php) | VERIFIED static · có test consumer |
| [edit](../../src/Controller/AttendancesController.php#L131) | `/attendances/edit/{id}` · PUT,PATCH · JSON opt-in | authorize($table, edit) | AttendancesTablePolicy · `attendances.edit` | [attendances.js](../../webroot/js/modules/attendances.js) | [AttendancesTest](../../tests/TestCase/Controller/AttendancesTest.php) | VERIFIED static · có test consumer |
| [delete](../../src/Controller/AttendancesController.php#L139) | `/attendances/delete/{id}` · DELETE · JSON opt-in | authorize($table, delete) | AttendancesTablePolicy · `attendances.delete` | [attendances.js](../../webroot/js/modules/attendances.js) | [AttendancesTest](../../tests/TestCase/Controller/AttendancesTest.php) | VERIFIED static · có test consumer |
| [calculate](../../src/Controller/AttendancesController.php#L165) | `/attendances/calculate` · POST · JSON opt-in | authorize($this->fetchTable('Attendances'), calculate) | AttendancesTablePolicy · `attendances.calculate` | [attendances.js](../../webroot/js/modules/attendances.js) | [AttendancesTest](../../tests/TestCase/Controller/AttendancesTest.php) | VERIFIED static · có test consumer |

### ContractTypes

| Controller/action | Route và method | Authorization call | Policy và permission code | UI/consumer | Test files / scope | Kết quả |
| --- | --- | --- | --- | --- | --- | --- |
| [index](../../src/Controller/ContractTypesController.php#L26) | `/contract-types` · GET | authorize($table, index) | ContractTypesTablePolicy · `contract_types.view` | [contract-types.js](../../webroot/js/modules/contract-types.js) |  | VERIFIED static |
| [getContractTypes](../../src/Controller/ContractTypesController.php#L44) | `/contract-types/get-contract-types` · GET · JSON opt-in | authorize($table, view) | ContractTypesTablePolicy · `contract_types.view` | [contract-types.js](../../webroot/js/modules/contract-types.js) |  | VERIFIED static |
| [getOptions](../../src/Controller/ContractTypesController.php#L64) | `/contract-types/get-options` · GET · JSON opt-in | authorize($table, view) | ContractTypesTablePolicy · `contract_types.view` | [contract-types.js](../../webroot/js/modules/contract-types.js) |  | VERIFIED static |
| [view](../../src/Controller/ContractTypesController.php#L74) | `/contract-types/view/{id}` · GET · JSON opt-in | authorize($table, view) | ContractTypesTablePolicy · `contract_types.view` | [contract-types.js](../../webroot/js/modules/contract-types.js) |  | VERIFIED static |
| [add](../../src/Controller/ContractTypesController.php#L85) | `/contract-types/add` · POST · JSON opt-in | authorize($table, add) | ContractTypesTablePolicy · `contract_types.create` | [contract-types.js](../../webroot/js/modules/contract-types.js) |  | VERIFIED static |
| [edit](../../src/Controller/ContractTypesController.php#L95) | `/contract-types/edit/{id}` · PUT · JSON opt-in | authorize($table, edit) | ContractTypesTablePolicy · `contract_types.edit` | [contract-types.js](../../webroot/js/modules/contract-types.js) |  | VERIFIED static |
| [delete](../../src/Controller/ContractTypesController.php#L106) | `/contract-types/delete/{id}` · DELETE · JSON opt-in | authorize($table, delete) | ContractTypesTablePolicy · `contract_types.delete` | [contract-types.js](../../webroot/js/modules/contract-types.js) |  | VERIFIED static |

### Contracts

| Controller/action | Route và method | Authorization call | Policy và permission code | UI/consumer | Test files / scope | Kết quả |
| --- | --- | --- | --- | --- | --- | --- |
| [index](../../src/Controller/ContractsController.php#L37) | `/contracts` · GET | authorize($table, index) | ContractsTablePolicy · `contracts.view` | [contracts.js](../../webroot/js/modules/contracts.js) | [ContractManagementTest](../../tests/TestCase/Controller/ContractManagementTest.php) | VERIFIED static · có test consumer |
| [getList](../../src/Controller/ContractsController.php#L46) | `/contracts/get-list` · GET · JSON opt-in | authorize($table, view) | ContractsTablePolicy · `contracts.view` | [contracts.js](../../webroot/js/modules/contracts.js) | [ContractManagementTest](../../tests/TestCase/Controller/ContractManagementTest.php) | VERIFIED static · có test consumer |
| [add](../../src/Controller/ContractsController.php#L112) | `/contracts/add` · GET | authorize($table, add) · authorize($table, view) | ContractsTablePolicy · `contracts.create`, `contracts.view` | [contracts.js](../../webroot/js/modules/contracts.js) | [ContractManagementTest](../../tests/TestCase/Controller/ContractManagementTest.php) | VERIFIED static · có test consumer |
| [edit](../../src/Controller/ContractsController.php#L121) | `/contracts/edit/{id}` · GET | authorize($table, edit) · authorize($table, view) | ContractsTablePolicy · `contracts.edit`, `contracts.view` | [contracts.js](../../webroot/js/modules/contracts.js) | [ContractManagementTest](../../tests/TestCase/Controller/ContractManagementTest.php) | VERIFIED static · có test consumer |
| [details](../../src/Controller/ContractsController.php#L131) | `/contracts/details/{id}` · GET | authorize($table, view) | ContractsTablePolicy · `contracts.view` | [contracts.js](../../webroot/js/modules/contracts.js) | [ContractManagementTest](../../tests/TestCase/Controller/ContractManagementTest.php) | VERIFIED static · có test consumer |
| [view](../../src/Controller/ContractsController.php#L140) | `/contracts/view/{id}` · GET · JSON opt-in | authorize($table, view) | ContractsTablePolicy · `contracts.view` | [contracts.js](../../webroot/js/modules/contracts.js) | [ContractManagementTest](../../tests/TestCase/Controller/ContractManagementTest.php) | VERIFIED static · có test consumer |
| [saveNew](../../src/Controller/ContractsController.php#L157) | `/contracts/add` · POST · JSON opt-in | authorize($table, add) | ContractsTablePolicy · `contracts.create` | [contracts.js](../../webroot/js/modules/contracts.js) | [ContractManagementTest](../../tests/TestCase/Controller/ContractManagementTest.php) | VERIFIED static · có test consumer |
| [saveExisting](../../src/Controller/ContractsController.php#L165) | `/contracts/edit/{id}` · PUT · JSON opt-in | authorize($table, edit) | ContractsTablePolicy · `contracts.edit` | [contracts.js](../../webroot/js/modules/contracts.js) | [ContractManagementTest](../../tests/TestCase/Controller/ContractManagementTest.php) | VERIFIED static · có test consumer |
| [delete](../../src/Controller/ContractsController.php#L173) | `/contracts/delete/{id}` · DELETE · JSON opt-in | authorize($table, delete) | ContractsTablePolicy · `contracts.delete` | [contracts.js](../../webroot/js/modules/contracts.js) | [ContractManagementTest](../../tests/TestCase/Controller/ContractManagementTest.php) | VERIFIED static · có test consumer |
| [getOptions](../../src/Controller/ContractsController.php#L199) | `/contracts/get-options` · GET · JSON opt-in | authorize($this->fetchTable('AppendixContracts'), view) · authorize($contracts, view) | AppendixContractsTablePolicy, ContractsTablePolicy · `appendix_contracts.view`, `contracts.view` | [contracts.js](../../webroot/js/modules/contracts.js) | [ContractManagementTest](../../tests/TestCase/Controller/ContractManagementTest.php) | VERIFIED static · có test consumer |

### Currencies

| Controller/action | Route và method | Authorization call | Policy và permission code | UI/consumer | Test files / scope | Kết quả |
| --- | --- | --- | --- | --- | --- | --- |
| [index](../../src/Controller/CurrenciesController.php#L14) | `/currencies` · GET | authorize($table, index) | CurrenciesTablePolicy · `currencies.view` | [currencies.js](../../webroot/js/modules/currencies.js) | [ContractManagementTest](../../tests/TestCase/Controller/ContractManagementTest.php) | VERIFIED static · có test consumer |
| [getCurrencies](../../src/Controller/CurrenciesController.php#L28) | `/currencies/get-currencies` · GET · JSON opt-in | authorize($table, view) | CurrenciesTablePolicy · `currencies.view` | [currencies.js](../../webroot/js/modules/currencies.js) | [ContractManagementTest](../../tests/TestCase/Controller/ContractManagementTest.php) | VERIFIED static · có test consumer |
| [view](../../src/Controller/CurrenciesController.php#L43) | `/currencies/view/{id}` · GET · JSON opt-in | authorize($table, view) | CurrenciesTablePolicy · `currencies.view` | [currencies.js](../../webroot/js/modules/currencies.js) | [ContractManagementTest](../../tests/TestCase/Controller/ContractManagementTest.php) | VERIFIED static · có test consumer |
| [add](../../src/Controller/CurrenciesController.php#L52) | `/currencies/add` · POST · JSON opt-in | authorize($table, add) | CurrenciesTablePolicy · `currencies.create` | [currencies.js](../../webroot/js/modules/currencies.js) | [ContractManagementTest](../../tests/TestCase/Controller/ContractManagementTest.php) | VERIFIED static · có test consumer |
| [edit](../../src/Controller/CurrenciesController.php#L60) | `/currencies/edit/{id}` · PUT · JSON opt-in | authorize($table, edit) | CurrenciesTablePolicy · `currencies.edit` | [currencies.js](../../webroot/js/modules/currencies.js) | [ContractManagementTest](../../tests/TestCase/Controller/ContractManagementTest.php) | VERIFIED static · có test consumer |
| [delete](../../src/Controller/CurrenciesController.php#L68) | `/currencies/delete/{id}` · DELETE · JSON opt-in | authorize($table, delete) | CurrenciesTablePolicy · `currencies.delete` | [currencies.js](../../webroot/js/modules/currencies.js) | [ContractManagementTest](../../tests/TestCase/Controller/ContractManagementTest.php) | VERIFIED static · có test consumer |

### Dashboard

| Controller/action | Route và method | Authorization call | Policy và permission code | UI/consumer | Test files / scope | Kết quả |
| --- | --- | --- | --- | --- | --- | --- |
| [index](../../src/Controller/DashboardController.php#L9) | `/` · GET | Active session | Active session | Template/pages |  | VERIFIED static |

### DemoCategories

| Controller/action | Route và method | Authorization call | Policy và permission code | UI/consumer | Test files / scope | Kết quả |
| --- | --- | --- | --- | --- | --- | --- |
| [index](../../src/Controller/DemoCategoriesController.php#L19) | `/demo-categories` · GET | authorize($table, index) | DemoCategoriesTablePolicy · `demo_categories.view` | [demo-categories.js](../../webroot/js/modules/demo-categories.js) | [DemoCategoriesControllerTest](../../tests/TestCase/Controller/DemoCategoriesControllerTest.php), [StarterCoreTest](../../tests/TestCase/Controller/StarterCoreTest.php) | VERIFIED static · có test consumer |
| [getDemoCategories](../../src/Controller/DemoCategoriesController.php#L40) | `/demo-categories/get-demo-categories` · GET · JSON opt-in | authorize($table, view) | DemoCategoriesTablePolicy · `demo_categories.view` | [demo-categories.js](../../webroot/js/modules/demo-categories.js) | [DemoCategoriesControllerTest](../../tests/TestCase/Controller/DemoCategoriesControllerTest.php), [StarterCoreTest](../../tests/TestCase/Controller/StarterCoreTest.php) | VERIFIED static · có test consumer |
| [view](../../src/Controller/DemoCategoriesController.php#L69) | `/demo-categories/view/{id}` · GET · JSON opt-in | authorize($table, view) | DemoCategoriesTablePolicy · `demo_categories.view` | [demo-categories.js](../../webroot/js/modules/demo-categories.js) | [DemoCategoriesControllerTest](../../tests/TestCase/Controller/DemoCategoriesControllerTest.php) | VERIFIED static · có test consumer |
| [add](../../src/Controller/DemoCategoriesController.php#L86) | `/demo-categories/add` · POST · JSON opt-in | authorize($table, add) | DemoCategoriesTablePolicy · `demo_categories.create` | [demo-categories.js](../../webroot/js/modules/demo-categories.js) | [DemoCategoriesControllerTest](../../tests/TestCase/Controller/DemoCategoriesControllerTest.php) | VERIFIED static · có test consumer |
| [edit](../../src/Controller/DemoCategoriesController.php#L97) | `/demo-categories/edit/{id}` · PUT · JSON opt-in | authorize($table, edit) | DemoCategoriesTablePolicy · `demo_categories.edit` | [demo-categories.js](../../webroot/js/modules/demo-categories.js) | [DemoCategoriesControllerTest](../../tests/TestCase/Controller/DemoCategoriesControllerTest.php) | VERIFIED static · có test consumer |
| [delete](../../src/Controller/DemoCategoriesController.php#L113) | `/demo-categories/delete/{id}` · DELETE · JSON opt-in | authorize($table, delete) | DemoCategoriesTablePolicy · `demo_categories.delete` | [demo-categories.js](../../webroot/js/modules/demo-categories.js) | [DemoCategoriesControllerTest](../../tests/TestCase/Controller/DemoCategoriesControllerTest.php) | VERIFIED static · có test consumer |

### DisciplineTypes

| Controller/action | Route và method | Authorization call | Policy và permission code | UI/consumer | Test files / scope | Kết quả |
| --- | --- | --- | --- | --- | --- | --- |
| [index](../../src/Controller/DisciplineTypesController.php#L21) | `/discipline-types` · GET | authorize($table, index) | DisciplineTypesTablePolicy · `discipline_types.view` | [discipline-types.js](../../webroot/js/modules/discipline-types.js) |  | VERIFIED static |
| [getDisciplineTypes](../../src/Controller/DisciplineTypesController.php#L39) | `/discipline-types/get-discipline-types` · GET · JSON opt-in | authorize($table, view) | DisciplineTypesTablePolicy · `discipline_types.view` | [discipline-types.js](../../webroot/js/modules/discipline-types.js) |  | VERIFIED static |
| [view](../../src/Controller/DisciplineTypesController.php#L59) | `/discipline-types/view/{id}` · GET · JSON opt-in | authorize($table, view) | DisciplineTypesTablePolicy · `discipline_types.view` | [discipline-types.js](../../webroot/js/modules/discipline-types.js) |  | VERIFIED static |
| [add](../../src/Controller/DisciplineTypesController.php#L70) | `/discipline-types/add` · POST · JSON opt-in | authorize($table, add) | DisciplineTypesTablePolicy · `discipline_types.create` | [discipline-types.js](../../webroot/js/modules/discipline-types.js) |  | VERIFIED static |
| [edit](../../src/Controller/DisciplineTypesController.php#L80) | `/discipline-types/edit/{id}` · PUT · JSON opt-in | authorize($table, edit) | DisciplineTypesTablePolicy · `discipline_types.edit` | [discipline-types.js](../../webroot/js/modules/discipline-types.js) |  | VERIFIED static |
| [delete](../../src/Controller/DisciplineTypesController.php#L91) | `/discipline-types/delete/{id}` · DELETE · JSON opt-in | authorize($table, delete) | DisciplineTypesTablePolicy · `discipline_types.delete` | [discipline-types.js](../../webroot/js/modules/discipline-types.js) |  | VERIFIED static |

### Disciplines

| Controller/action | Route và method | Authorization call | Policy và permission code | UI/consumer | Test files / scope | Kết quả |
| --- | --- | --- | --- | --- | --- | --- |
| [index](../../src/Controller/DisciplinesController.php#L57) | `/disciplines` · GET | authorize($table, index) | DisciplinesTablePolicy · `disciplines.view` | [disciplines.js](../../webroot/js/modules/disciplines.js) | [EmployeeDecisionsTest](../../tests/TestCase/Controller/EmployeeDecisionsTest.php) | VERIFIED static · có test consumer |
| [getList](../../src/Controller/DisciplinesController.php#L72) | `/disciplines/get-list` · GET · JSON opt-in | authorize($table, view) | DisciplinesTablePolicy · `disciplines.view` | [disciplines.js](../../webroot/js/modules/disciplines.js) |  | VERIFIED static |
| [getOptions](../../src/Controller/DisciplinesController.php#L126) | `/disciplines/get-options` · GET · JSON opt-in | authorize($table, view) | DisciplinesTablePolicy · `disciplines.view` | [disciplines.js](../../webroot/js/modules/disciplines.js) |  | VERIFIED static |
| [view](../../src/Controller/DisciplinesController.php#L138) | `/disciplines/view/{id}` · GET · JSON opt-in | authorize($table, view) | DisciplinesTablePolicy · `disciplines.view` | [disciplines.js](../../webroot/js/modules/disciplines.js) | [EmployeeDecisionsTest](../../tests/TestCase/Controller/EmployeeDecisionsTest.php) | VERIFIED static · có test consumer |
| [add](../../src/Controller/DisciplinesController.php#L156) | `/disciplines/add` · POST · JSON opt-in | authorize($table, add) | DisciplinesTablePolicy · `disciplines.create` | [disciplines.js](../../webroot/js/modules/disciplines.js) | [EmployeeDecisionsTest](../../tests/TestCase/Controller/EmployeeDecisionsTest.php) | VERIFIED static · có test consumer |
| [edit](../../src/Controller/DisciplinesController.php#L164) | `/disciplines/edit/{id}` · PUT,POST · JSON opt-in | authorize($table, edit) | DisciplinesTablePolicy · `disciplines.edit` | [disciplines.js](../../webroot/js/modules/disciplines.js) | [EmployeeDecisionsTest](../../tests/TestCase/Controller/EmployeeDecisionsTest.php) | VERIFIED static · có test consumer |
| [delete](../../src/Controller/DisciplinesController.php#L176) | `/disciplines/delete/{id}` · DELETE · JSON opt-in | authorize($table, delete) | DisciplinesTablePolicy · `disciplines.delete` | [disciplines.js](../../webroot/js/modules/disciplines.js) | [EmployeeDecisionsTest](../../tests/TestCase/Controller/EmployeeDecisionsTest.php) | VERIFIED static · có test consumer |
| [download](../../src/Controller/DisciplinesController.php#L199) | `/disciplines/download/{id}` · GET · JSON opt-in | authorize($table, view) | DisciplinesTablePolicy · `disciplines.view` | [disciplines.js](../../webroot/js/modules/disciplines.js) | [EmployeeDecisionsTest](../../tests/TestCase/Controller/EmployeeDecisionsTest.php) | VERIFIED static · có test consumer |

### DutyCreditRules

| Controller/action | Route và method | Authorization call | Policy và permission code | UI/consumer | Test files / scope | Kết quả |
| --- | --- | --- | --- | --- | --- | --- |
| [index](../../src/Controller/DutyCreditRulesController.php#L15) | `/duty-credit-rules` · GET | authorize($table, index) | DutyCreditRulesTablePolicy · `duty_credit_rules.view` | [duty-credit-rules.js](../../webroot/js/modules/duty-credit-rules.js) | [DutyManagementTest](../../tests/TestCase/Controller/DutyManagementTest.php) | VERIFIED static · có test consumer |
| [getList](../../src/Controller/DutyCreditRulesController.php#L28) | `/duty-credit-rules/get-list` · GET · JSON opt-in | authorize($table, view) | DutyCreditRulesTablePolicy · `duty_credit_rules.view` | [duty-credit-rules.js](../../webroot/js/modules/duty-credit-rules.js) |  | VERIFIED static |
| [getOptions](../../src/Controller/DutyCreditRulesController.php#L60) | `/duty-credit-rules/get-options` · GET · JSON opt-in | authorize($table, view) | DutyCreditRulesTablePolicy · `duty_credit_rules.view` | [duty-credit-rules.js](../../webroot/js/modules/duty-credit-rules.js) |  | VERIFIED static |
| [view](../../src/Controller/DutyCreditRulesController.php#L71) | `/duty-credit-rules/view/{id}` · GET · JSON opt-in | authorize($table, view) | DutyCreditRulesTablePolicy · `duty_credit_rules.view` | [duty-credit-rules.js](../../webroot/js/modules/duty-credit-rules.js) | [DutyManagementTest](../../tests/TestCase/Controller/DutyManagementTest.php) | VERIFIED static · có test consumer |
| [add](../../src/Controller/DutyCreditRulesController.php#L85) | `/duty-credit-rules/add` · POST · JSON opt-in | authorize($table, add) | DutyCreditRulesTablePolicy · `duty_credit_rules.create` | [duty-credit-rules.js](../../webroot/js/modules/duty-credit-rules.js) | [DutyManagementTest](../../tests/TestCase/Controller/DutyManagementTest.php) | VERIFIED static · có test consumer |
| [edit](../../src/Controller/DutyCreditRulesController.php#L93) | `/duty-credit-rules/edit/{id}` · PUT,PATCH · JSON opt-in | authorize($table, edit) | DutyCreditRulesTablePolicy · `duty_credit_rules.edit` | [duty-credit-rules.js](../../webroot/js/modules/duty-credit-rules.js) |  | VERIFIED static |
| [delete](../../src/Controller/DutyCreditRulesController.php#L101) | `/duty-credit-rules/delete/{id}` · DELETE · JSON opt-in | authorize($table, delete) | DutyCreditRulesTablePolicy · `duty_credit_rules.delete` | [duty-credit-rules.js](../../webroot/js/modules/duty-credit-rules.js) | [DutyManagementTest](../../tests/TestCase/Controller/DutyManagementTest.php) | VERIFIED static · có test consumer |

### DutyDailyAdjustments

| Controller/action | Route và method | Authorization call | Policy và permission code | UI/consumer | Test files / scope | Kết quả |
| --- | --- | --- | --- | --- | --- | --- |
| [index](../../src/Controller/DutyDailyAdjustmentsController.php#L13) | `/duty-daily-adjustments` · GET | authorize($table, index) | DutyDailyAdjustmentsTablePolicy · `duty_daily_adjustments.view` | [duty-daily-adjustments.js](../../webroot/js/modules/duty-daily-adjustments.js) | [DutyManagementTest](../../tests/TestCase/Controller/DutyManagementTest.php) | VERIFIED static · có test consumer |
| [getList](../../src/Controller/DutyDailyAdjustmentsController.php#L26) | `/duty-daily-adjustments/get-list` · GET · JSON opt-in | authorize($table, view) | DutyDailyAdjustmentsTablePolicy · `duty_daily_adjustments.view` | [duty-daily-adjustments.js](../../webroot/js/modules/duty-daily-adjustments.js) | [DutyManagementTest](../../tests/TestCase/Controller/DutyManagementTest.php) | VERIFIED static · có test consumer |
| [getOptions](../../src/Controller/DutyDailyAdjustmentsController.php#L59) | `/duty-daily-adjustments/get-options` · GET · JSON opt-in | authorize($table, view) | DutyDailyAdjustmentsTablePolicy · `duty_daily_adjustments.view` | [duty-daily-adjustments.js](../../webroot/js/modules/duty-daily-adjustments.js) |  | VERIFIED static |
| [view](../../src/Controller/DutyDailyAdjustmentsController.php#L67) | `/duty-daily-adjustments/view/{id}` · GET · JSON opt-in | authorize($table, view) | DutyDailyAdjustmentsTablePolicy · `duty_daily_adjustments.view` | [duty-daily-adjustments.js](../../webroot/js/modules/duty-daily-adjustments.js) | [DutyManagementTest](../../tests/TestCase/Controller/DutyManagementTest.php) | VERIFIED static · có test consumer |

### DutyPolicies

| Controller/action | Route và method | Authorization call | Policy và permission code | UI/consumer | Test files / scope | Kết quả |
| --- | --- | --- | --- | --- | --- | --- |
| [index](../../src/Controller/DutyPoliciesController.php#L16) | `/duty-policies` · GET | authorize($table, index) | DutyPoliciesTablePolicy · `duty_policies.view` | [duty-policies.js](../../webroot/js/modules/duty-policies.js) | [DutyManagementTest](../../tests/TestCase/Controller/DutyManagementTest.php) | VERIFIED static · có test consumer |
| [getList](../../src/Controller/DutyPoliciesController.php#L29) | `/duty-policies/get-list` · GET · JSON opt-in | authorize($table, view) | DutyPoliciesTablePolicy · `duty_policies.view` | [duty-policies.js](../../webroot/js/modules/duty-policies.js) | [DutyManagementTest](../../tests/TestCase/Controller/DutyManagementTest.php) | VERIFIED static · có test consumer |
| [getOptions](../../src/Controller/DutyPoliciesController.php#L62) | `/duty-policies/get-options` · GET · JSON opt-in | authorize($table, view) | DutyPoliciesTablePolicy · `duty_policies.view` | [duty-policies.js](../../webroot/js/modules/duty-policies.js) | [DutyManagementTest](../../tests/TestCase/Controller/DutyManagementTest.php) | VERIFIED static · có test consumer |
| [view](../../src/Controller/DutyPoliciesController.php#L74) | `/duty-policies/view/{id}` · GET · JSON opt-in | authorize($table, view) | DutyPoliciesTablePolicy · `duty_policies.view` | [duty-policies.js](../../webroot/js/modules/duty-policies.js) | [DutyManagementTest](../../tests/TestCase/Controller/DutyManagementTest.php) | VERIFIED static · có test consumer |
| [add](../../src/Controller/DutyPoliciesController.php#L88) | `/duty-policies/add` · POST · JSON opt-in | authorize($table, add) | DutyPoliciesTablePolicy · `duty_policies.create` | [duty-policies.js](../../webroot/js/modules/duty-policies.js) | [DutyManagementTest](../../tests/TestCase/Controller/DutyManagementTest.php) | VERIFIED static · có test consumer |
| [edit](../../src/Controller/DutyPoliciesController.php#L96) | `/duty-policies/edit/{id}` · PUT,PATCH · JSON opt-in | authorize($table, edit) | DutyPoliciesTablePolicy · `duty_policies.edit` | [duty-policies.js](../../webroot/js/modules/duty-policies.js) |  | VERIFIED static |
| [delete](../../src/Controller/DutyPoliciesController.php#L104) | `/duty-policies/delete/{id}` · DELETE · JSON opt-in | authorize($table, delete) | DutyPoliciesTablePolicy · `duty_policies.delete` | [duty-policies.js](../../webroot/js/modules/duty-policies.js) | [DutyManagementTest](../../tests/TestCase/Controller/DutyManagementTest.php) | VERIFIED static · có test consumer |

### DutyRests

| Controller/action | Route và method | Authorization call | Policy và permission code | UI/consumer | Test files / scope | Kết quả |
| --- | --- | --- | --- | --- | --- | --- |
| [index](../../src/Controller/DutyRestsController.php#L16) | `/duty-rests` · GET | authorize($table, index) | DutyRestsTablePolicy · `duty_rests.view` | [duty-rests.js](../../webroot/js/modules/duty-rests.js) | [DutyManagementTest](../../tests/TestCase/Controller/DutyManagementTest.php) | VERIFIED static · có test consumer |
| [getList](../../src/Controller/DutyRestsController.php#L32) | `/duty-rests/get-list` · GET · JSON opt-in | authorize($table, view) | DutyRestsTablePolicy · `duty_rests.view` | [duty-rests.js](../../webroot/js/modules/duty-rests.js) |  | VERIFIED static |
| [getOptions](../../src/Controller/DutyRestsController.php#L68) | `/duty-rests/get-options` · GET · JSON opt-in | authorize($table, view) | DutyRestsTablePolicy · `duty_rests.view` | [duty-rests.js](../../webroot/js/modules/duty-rests.js) | [DutyManagementTest](../../tests/TestCase/Controller/DutyManagementTest.php) | VERIFIED static · có test consumer |
| [view](../../src/Controller/DutyRestsController.php#L89) | `/duty-rests/view/{id}` · GET · JSON opt-in | authorize($table, view) | DutyRestsTablePolicy · `duty_rests.view` | [duty-rests.js](../../webroot/js/modules/duty-rests.js) | [DutyManagementTest](../../tests/TestCase/Controller/DutyManagementTest.php) | VERIFIED static · có test consumer |
| [add](../../src/Controller/DutyRestsController.php#L103) | `/duty-rests/add` · POST · JSON opt-in | authorize($table, add) | DutyRestsTablePolicy · `duty_rests.create` | [duty-rests.js](../../webroot/js/modules/duty-rests.js) | [DutyManagementTest](../../tests/TestCase/Controller/DutyManagementTest.php) | VERIFIED static · có test consumer |
| [edit](../../src/Controller/DutyRestsController.php#L111) | `/duty-rests/edit/{id}` · PUT,PATCH · JSON opt-in | authorize($table, edit) | DutyRestsTablePolicy · `duty_rests.edit` | [duty-rests.js](../../webroot/js/modules/duty-rests.js) | [DutyManagementTest](../../tests/TestCase/Controller/DutyManagementTest.php) | VERIFIED static · có test consumer |
| [delete](../../src/Controller/DutyRestsController.php#L119) | `/duty-rests/delete/{id}` · DELETE · JSON opt-in | authorize($table, delete) | DutyRestsTablePolicy · `duty_rests.delete` | [duty-rests.js](../../webroot/js/modules/duty-rests.js) | [DutyManagementTest](../../tests/TestCase/Controller/DutyManagementTest.php) | VERIFIED static · có test consumer |
| [submit](../../src/Controller/DutyRestsController.php#L143) | `/duty-rests/submit/{id}` · POST · JSON opt-in | authorize($table, submit) | DutyRestsTablePolicy · `duty_rests.submit` | [duty-rests.js](../../webroot/js/modules/duty-rests.js) | [DutyManagementTest](../../tests/TestCase/Controller/DutyManagementTest.php) | VERIFIED static · có test consumer |
| [approve](../../src/Controller/DutyRestsController.php#L148) | `/duty-rests/approve/{id}` · POST · JSON opt-in | authorize($table, approve) | DutyRestsTablePolicy · `duty_rests.approve` | [duty-rests.js](../../webroot/js/modules/duty-rests.js) |  | VERIFIED static |
| [reject](../../src/Controller/DutyRestsController.php#L153) | `/duty-rests/reject/{id}` · POST · JSON opt-in | authorize($table, reject) | DutyRestsTablePolicy · `duty_rests.reject` | [duty-rests.js](../../webroot/js/modules/duty-rests.js) |  | VERIFIED static |
| [cancel](../../src/Controller/DutyRestsController.php#L158) | `/duty-rests/cancel/{id}` · POST · JSON opt-in | authorize($table, cancel) | DutyRestsTablePolicy · `duty_rests.cancel` | [duty-rests.js](../../webroot/js/modules/duty-rests.js) |  | VERIFIED static |

### DutyTypes

| Controller/action | Route và method | Authorization call | Policy và permission code | UI/consumer | Test files / scope | Kết quả |
| --- | --- | --- | --- | --- | --- | --- |
| [index](../../src/Controller/DutyTypesController.php#L14) | `/duty-types` · GET | authorize($table, index) | DutyTypesTablePolicy · `duty_types.view` | [duty-types.js](../../webroot/js/modules/duty-types.js) | [DutyManagementTest](../../tests/TestCase/Controller/DutyManagementTest.php) | VERIFIED static · có test consumer |
| [getList](../../src/Controller/DutyTypesController.php#L27) | `/duty-types/get-list` · GET · JSON opt-in | authorize($table, view) | DutyTypesTablePolicy · `duty_types.view` | [duty-types.js](../../webroot/js/modules/duty-types.js) |  | VERIFIED static |
| [getOptions](../../src/Controller/DutyTypesController.php#L54) | `/duty-types/get-options` · GET · JSON opt-in | authorize($table, view) | DutyTypesTablePolicy · `duty_types.view` | [duty-types.js](../../webroot/js/modules/duty-types.js) |  | VERIFIED static |
| [view](../../src/Controller/DutyTypesController.php#L62) | `/duty-types/view/{id}` · GET · JSON opt-in | authorize($table, view) | DutyTypesTablePolicy · `duty_types.view` | [duty-types.js](../../webroot/js/modules/duty-types.js) |  | VERIFIED static |
| [add](../../src/Controller/DutyTypesController.php#L73) | `/duty-types/add` · POST · JSON opt-in | authorize($table, add) | DutyTypesTablePolicy · `duty_types.create` | [duty-types.js](../../webroot/js/modules/duty-types.js) | [DutyManagementTest](../../tests/TestCase/Controller/DutyManagementTest.php) | VERIFIED static · có test consumer |
| [edit](../../src/Controller/DutyTypesController.php#L81) | `/duty-types/edit/{id}` · PUT,PATCH · JSON opt-in | authorize($table, edit) | DutyTypesTablePolicy · `duty_types.edit` | [duty-types.js](../../webroot/js/modules/duty-types.js) | [DutyManagementTest](../../tests/TestCase/Controller/DutyManagementTest.php) | VERIFIED static · có test consumer |
| [delete](../../src/Controller/DutyTypesController.php#L89) | `/duty-types/delete/{id}` · DELETE · JSON opt-in | authorize($table, delete) | DutyTypesTablePolicy · `duty_types.delete` | [duty-types.js](../../webroot/js/modules/duty-types.js) | [DutyManagementTest](../../tests/TestCase/Controller/DutyManagementTest.php) | VERIFIED static · có test consumer |

### Educations

| Controller/action | Route và method | Authorization call | Policy và permission code | UI/consumer | Test files / scope | Kết quả |
| --- | --- | --- | --- | --- | --- | --- |
| [index](../../src/Controller/EducationsController.php#L17) | `/educations` · GET | authorize($table, index) | EducationsTablePolicy · `educations.view` | [educations.js](../../webroot/js/modules/educations.js) |  | VERIFIED static |
| [getEducations](../../src/Controller/EducationsController.php#L35) | `/educations/get-educations` · GET · JSON opt-in | authorize($table, view) | EducationsTablePolicy · `educations.view` | [educations.js](../../webroot/js/modules/educations.js) |  | VERIFIED static |
| [getOptions](../../src/Controller/EducationsController.php#L60) | `/educations/get-options` · GET · JSON opt-in | authorize($table, view) | EducationsTablePolicy · `educations.view` | [educations.js](../../webroot/js/modules/educations.js) |  | VERIFIED static |
| [view](../../src/Controller/EducationsController.php#L68) | `/educations/view/{id}` · GET · JSON opt-in | authorize($table, view) | EducationsTablePolicy · `educations.view` | [educations.js](../../webroot/js/modules/educations.js) |  | VERIFIED static |
| [add](../../src/Controller/EducationsController.php#L79) | `/educations/add` · POST · JSON opt-in | authorize($table, add) | EducationsTablePolicy · `educations.create` | [educations.js](../../webroot/js/modules/educations.js) |  | VERIFIED static |
| [edit](../../src/Controller/EducationsController.php#L89) | `/educations/edit/{id}` · PUT · JSON opt-in | authorize($table, edit) | EducationsTablePolicy · `educations.edit` | [educations.js](../../webroot/js/modules/educations.js) |  | VERIFIED static |
| [delete](../../src/Controller/EducationsController.php#L100) | `/educations/delete/{id}` · DELETE · JSON opt-in | authorize($table, delete) | EducationsTablePolicy · `educations.delete` | [educations.js](../../webroot/js/modules/educations.js) |  | VERIFIED static |

### EmployeeBankAccounts

| Controller/action | Route và method | Authorization call | Policy và permission code | UI/consumer | Test files / scope | Kết quả |
| --- | --- | --- | --- | --- | --- | --- |
| [index](../../src/Controller/EmployeeBankAccountsController.php#L60) | `/employee-bank-accounts` · GET | authorize($table, index) | EmployeeBankAccountsTablePolicy · `employee_bank_accounts.view` | [employee-bank-accounts.js](../../webroot/js/modules/employee-bank-accounts.js) | [EmployeeProfessionalRecordsTest](../../tests/TestCase/Controller/EmployeeProfessionalRecordsTest.php) | VERIFIED static · có test consumer |
| [getList](../../src/Controller/EmployeeBankAccountsController.php#L75) | `/employee-bank-accounts/get-list` · GET · JSON opt-in | authorize($table, view) | EmployeeBankAccountsTablePolicy · `employee_bank_accounts.view` | [employee-bank-accounts.js](../../webroot/js/modules/employee-bank-accounts.js) |  | VERIFIED static |
| [getOptions](../../src/Controller/EmployeeBankAccountsController.php#L129) | `/employee-bank-accounts/get-options` · GET · JSON opt-in | authorize($table, view) | EmployeeBankAccountsTablePolicy · `employee_bank_accounts.view` | [employee-bank-accounts.js](../../webroot/js/modules/employee-bank-accounts.js) |  | VERIFIED static |
| [view](../../src/Controller/EmployeeBankAccountsController.php#L138) | `/employee-bank-accounts/view/{id}` · GET · JSON opt-in | authorize($table, view) | EmployeeBankAccountsTablePolicy · `employee_bank_accounts.view` | [employee-bank-accounts.js](../../webroot/js/modules/employee-bank-accounts.js) |  | VERIFIED static |
| [add](../../src/Controller/EmployeeBankAccountsController.php#L155) | `/employee-bank-accounts/add` · POST · JSON opt-in | authorize($table, add) | EmployeeBankAccountsTablePolicy · `employee_bank_accounts.create` | [employee-bank-accounts.js](../../webroot/js/modules/employee-bank-accounts.js) |  | VERIFIED static |
| [edit](../../src/Controller/EmployeeBankAccountsController.php#L163) | `/employee-bank-accounts/edit/{id}` · PUT · JSON opt-in | authorize($table, edit) | EmployeeBankAccountsTablePolicy · `employee_bank_accounts.edit` | [employee-bank-accounts.js](../../webroot/js/modules/employee-bank-accounts.js) |  | VERIFIED static |
| [delete](../../src/Controller/EmployeeBankAccountsController.php#L171) | `/employee-bank-accounts/delete/{id}` · DELETE · JSON opt-in | authorize($table, delete) | EmployeeBankAccountsTablePolicy · `employee_bank_accounts.delete` | [employee-bank-accounts.js](../../webroot/js/modules/employee-bank-accounts.js) |  | VERIFIED static |

### EmployeeCertificates

| Controller/action | Route và method | Authorization call | Policy và permission code | UI/consumer | Test files / scope | Kết quả |
| --- | --- | --- | --- | --- | --- | --- |
| [index](../../src/Controller/EmployeeCertificatesController.php#L46) | `/employee-certificates` · GET | authorize($table, index) | EmployeeCertificatesTablePolicy · `employee_certificates.view` | [employee-certificates.js](../../webroot/js/modules/employee-certificates.js) | [EmployeeProfessionalRecordsTest](../../tests/TestCase/Controller/EmployeeProfessionalRecordsTest.php) | VERIFIED static · có test consumer |
| [getList](../../src/Controller/EmployeeCertificatesController.php#L61) | `/employee-certificates/get-list` · GET · JSON opt-in | authorize($table, view) | EmployeeCertificatesTablePolicy · `employee_certificates.view` | [employee-certificates.js](../../webroot/js/modules/employee-certificates.js) |  | VERIFIED static |
| [view](../../src/Controller/EmployeeCertificatesController.php#L117) | `/employee-certificates/view/{id}` · GET · JSON opt-in | authorize($table, view) | EmployeeCertificatesTablePolicy · `employee_certificates.view` | [employee-certificates.js](../../webroot/js/modules/employee-certificates.js) |  | VERIFIED static |
| [add](../../src/Controller/EmployeeCertificatesController.php#L134) | `/employee-certificates/add` · POST · JSON opt-in | authorize($table, add) | EmployeeCertificatesTablePolicy · `employee_certificates.create` | [employee-certificates.js](../../webroot/js/modules/employee-certificates.js) |  | VERIFIED static |
| [edit](../../src/Controller/EmployeeCertificatesController.php#L142) | `/employee-certificates/edit/{id}` · PUT · JSON opt-in | authorize($table, edit) | EmployeeCertificatesTablePolicy · `employee_certificates.edit` | [employee-certificates.js](../../webroot/js/modules/employee-certificates.js) |  | VERIFIED static |
| [delete](../../src/Controller/EmployeeCertificatesController.php#L150) | `/employee-certificates/delete/{id}` · DELETE · JSON opt-in | authorize($table, delete) | EmployeeCertificatesTablePolicy · `employee_certificates.delete` | [employee-certificates.js](../../webroot/js/modules/employee-certificates.js) |  | VERIFIED static |

### EmployeeDocumentRequests

| Controller/action | Route và method | Authorization call | Policy và permission code | UI/consumer | Test files / scope | Kết quả |
| --- | --- | --- | --- | --- | --- | --- |
| [index](../../src/Controller/EmployeeDocumentRequestsController.php#L40) | `/employee-document-requests` · GET | authorize($table, index) | EmployeeDocumentRequestsTablePolicy · `employee_document_requests.view` | [employee-document-requests.js](../../webroot/js/modules/employee-document-requests.js) | [EmployeeProfessionalRecordsTest](../../tests/TestCase/Controller/EmployeeProfessionalRecordsTest.php) | VERIFIED static · có test consumer |
| [getList](../../src/Controller/EmployeeDocumentRequestsController.php#L55) | `/employee-document-requests/get-list` · GET · JSON opt-in | authorize($table, view) | EmployeeDocumentRequestsTablePolicy · `employee_document_requests.view` | [employee-document-requests.js](../../webroot/js/modules/employee-document-requests.js) |  | VERIFIED static |
| [getOptions](../../src/Controller/EmployeeDocumentRequestsController.php#L112) | `/employee-document-requests/get-options` · GET · JSON opt-in | authorize($table, view) | EmployeeDocumentRequestsTablePolicy · `employee_document_requests.view` | [employee-document-requests.js](../../webroot/js/modules/employee-document-requests.js) |  | VERIFIED static |
| [view](../../src/Controller/EmployeeDocumentRequestsController.php#L121) | `/employee-document-requests/view/{id}` · GET · JSON opt-in | authorize($table, view) | EmployeeDocumentRequestsTablePolicy · `employee_document_requests.view` | [employee-document-requests.js](../../webroot/js/modules/employee-document-requests.js) |  | VERIFIED static |
| [add](../../src/Controller/EmployeeDocumentRequestsController.php#L138) | `/employee-document-requests/add` · POST · JSON opt-in | authorize($table, add) | EmployeeDocumentRequestsTablePolicy · `employee_document_requests.create` | [employee-document-requests.js](../../webroot/js/modules/employee-document-requests.js) |  | VERIFIED static |
| [edit](../../src/Controller/EmployeeDocumentRequestsController.php#L146) | `/employee-document-requests/edit/{id}` · PUT · JSON opt-in | authorize($table, edit) | EmployeeDocumentRequestsTablePolicy · `employee_document_requests.edit` | [employee-document-requests.js](../../webroot/js/modules/employee-document-requests.js) |  | VERIFIED static |
| [delete](../../src/Controller/EmployeeDocumentRequestsController.php#L154) | `/employee-document-requests/delete/{id}` · DELETE · JSON opt-in | authorize($table, delete) | EmployeeDocumentRequestsTablePolicy · `employee_document_requests.delete` | [employee-document-requests.js](../../webroot/js/modules/employee-document-requests.js) |  | VERIFIED static |

### EmployeeDuties

| Controller/action | Route và method | Authorization call | Policy và permission code | UI/consumer | Test files / scope | Kết quả |
| --- | --- | --- | --- | --- | --- | --- |
| [index](../../src/Controller/EmployeeDutiesController.php#L17) | `/employee-duties` · GET | authorize($table, index) | EmployeeDutiesTablePolicy · `employee_duties.view` | [employee-duties.js](../../webroot/js/modules/employee-duties.js) | [DutyManagementTest](../../tests/TestCase/Controller/DutyManagementTest.php) | VERIFIED static · có test consumer |
| [getList](../../src/Controller/EmployeeDutiesController.php#L33) | `/employee-duties/get-list` · GET · JSON opt-in | authorize($table, view) | EmployeeDutiesTablePolicy · `employee_duties.view` | [employee-duties.js](../../webroot/js/modules/employee-duties.js) |  | VERIFIED static |
| [getOptions](../../src/Controller/EmployeeDutiesController.php#L69) | `/employee-duties/get-options` · GET · JSON opt-in | authorize($table, view) | EmployeeDutiesTablePolicy · `employee_duties.view` | [employee-duties.js](../../webroot/js/modules/employee-duties.js) |  | VERIFIED static |
| [view](../../src/Controller/EmployeeDutiesController.php#L82) | `/employee-duties/view/{id}` · GET · JSON opt-in | authorize($table, view) | EmployeeDutiesTablePolicy · `employee_duties.view` | [employee-duties.js](../../webroot/js/modules/employee-duties.js) |  | VERIFIED static |
| [add](../../src/Controller/EmployeeDutiesController.php#L98) | `/employee-duties/add` · POST · JSON opt-in | authorize($table, add) | EmployeeDutiesTablePolicy · `employee_duties.create` | [employee-duties.js](../../webroot/js/modules/employee-duties.js) | [DutyManagementTest](../../tests/TestCase/Controller/DutyManagementTest.php) | VERIFIED static · có test consumer |
| [edit](../../src/Controller/EmployeeDutiesController.php#L106) | `/employee-duties/edit/{id}` · PUT,PATCH · JSON opt-in | authorize($table, edit) | EmployeeDutiesTablePolicy · `employee_duties.edit` | [employee-duties.js](../../webroot/js/modules/employee-duties.js) | [DutyManagementTest](../../tests/TestCase/Controller/DutyManagementTest.php) | VERIFIED static · có test consumer |
| [delete](../../src/Controller/EmployeeDutiesController.php#L114) | `/employee-duties/delete/{id}` · DELETE · JSON opt-in | authorize($table, delete) | EmployeeDutiesTablePolicy · `employee_duties.delete` | [employee-duties.js](../../webroot/js/modules/employee-duties.js) | [DutyManagementTest](../../tests/TestCase/Controller/DutyManagementTest.php) | VERIFIED static · có test consumer |
| [submit](../../src/Controller/EmployeeDutiesController.php#L138) | `/employee-duties/submit/{id}` · POST · JSON opt-in | authorize($table, submit) | EmployeeDutiesTablePolicy · `employee_duties.submit` | [employee-duties.js](../../webroot/js/modules/employee-duties.js) | [DutyManagementTest](../../tests/TestCase/Controller/DutyManagementTest.php) | VERIFIED static · có test consumer |
| [approve](../../src/Controller/EmployeeDutiesController.php#L143) | `/employee-duties/approve/{id}` · POST · JSON opt-in | authorize($table, approve) | EmployeeDutiesTablePolicy · `employee_duties.approve` | [employee-duties.js](../../webroot/js/modules/employee-duties.js) | [DutyManagementTest](../../tests/TestCase/Controller/DutyManagementTest.php) | VERIFIED static · có test consumer |
| [reject](../../src/Controller/EmployeeDutiesController.php#L148) | `/employee-duties/reject/{id}` · POST · JSON opt-in | authorize($table, reject) | EmployeeDutiesTablePolicy · `employee_duties.reject` | [employee-duties.js](../../webroot/js/modules/employee-duties.js) |  | VERIFIED static |
| [cancel](../../src/Controller/EmployeeDutiesController.php#L153) | `/employee-duties/cancel/{id}` · POST · JSON opt-in | authorize($table, cancel) | EmployeeDutiesTablePolicy · `employee_duties.cancel` | [employee-duties.js](../../webroot/js/modules/employee-duties.js) | [DutyManagementTest](../../tests/TestCase/Controller/DutyManagementTest.php) | VERIFIED static · có test consumer |
| [calendar](../../src/Controller/EmployeeDutiesController.php#L158) | `/employee-duties/calendar` · GET | authorize($this->fetchTable('EmployeeDuties'), view) | EmployeeDutiesTablePolicy · `employee_duties.view` | [employee-duties.js](../../webroot/js/modules/employee-duties.js) |  | VERIFIED static |
| [getCalendar](../../src/Controller/EmployeeDutiesController.php#L165) | `/employee-duties/get-calendar` · GET · JSON opt-in | authorize($table, view) | EmployeeDutiesTablePolicy · `employee_duties.view` | [employee-duties.js](../../webroot/js/modules/employee-duties.js) | [DutyManagementTest](../../tests/TestCase/Controller/DutyManagementTest.php) | VERIFIED static · có test consumer |

### EmployeeGroups

| Controller/action | Route và method | Authorization call | Policy và permission code | UI/consumer | Test files / scope | Kết quả |
| --- | --- | --- | --- | --- | --- | --- |
| [index](../../src/Controller/EmployeeGroupsController.php#L17) | `/employee-groups` · GET | authorize($table, index) | EmployeeGroupsTablePolicy · `employee_groups.view` | [employee-groups.js](../../webroot/js/modules/employee-groups.js) |  | VERIFIED static |
| [getEmployeeGroups](../../src/Controller/EmployeeGroupsController.php#L35) | `/employee-groups/get-employee-groups` · GET · JSON opt-in | authorize($table, view) | EmployeeGroupsTablePolicy · `employee_groups.view` | [employee-groups.js](../../webroot/js/modules/employee-groups.js) |  | VERIFIED static |
| [view](../../src/Controller/EmployeeGroupsController.php#L55) | `/employee-groups/view/{id}` · GET · JSON opt-in | authorize($table, view) | EmployeeGroupsTablePolicy · `employee_groups.view` | [employee-groups.js](../../webroot/js/modules/employee-groups.js) |  | VERIFIED static |
| [add](../../src/Controller/EmployeeGroupsController.php#L66) | `/employee-groups/add` · POST · JSON opt-in | authorize($table, add) | EmployeeGroupsTablePolicy · `employee_groups.create` | [employee-groups.js](../../webroot/js/modules/employee-groups.js) |  | VERIFIED static |
| [edit](../../src/Controller/EmployeeGroupsController.php#L76) | `/employee-groups/edit/{id}` · PUT · JSON opt-in | authorize($table, edit) | EmployeeGroupsTablePolicy · `employee_groups.edit` | [employee-groups.js](../../webroot/js/modules/employee-groups.js) |  | VERIFIED static |
| [delete](../../src/Controller/EmployeeGroupsController.php#L87) | `/employee-groups/delete/{id}` · DELETE · JSON opt-in | authorize($table, delete) | EmployeeGroupsTablePolicy · `employee_groups.delete` | [employee-groups.js](../../webroot/js/modules/employee-groups.js) |  | VERIFIED static |

### EmployeeLevels

| Controller/action | Route và method | Authorization call | Policy và permission code | UI/consumer | Test files / scope | Kết quả |
| --- | --- | --- | --- | --- | --- | --- |
| [index](../../src/Controller/EmployeeLevelsController.php#L17) | `/employee-levels` · GET | authorize($table, index) | EmployeeLevelsTablePolicy · `employee_levels.view` | [employee-levels.js](../../webroot/js/modules/employee-levels.js) |  | VERIFIED static |
| [getEmployeeLevels](../../src/Controller/EmployeeLevelsController.php#L35) | `/employee-levels/get-employee-levels` · GET · JSON opt-in | authorize($table, view) | EmployeeLevelsTablePolicy · `employee_levels.view` | [employee-levels.js](../../webroot/js/modules/employee-levels.js) |  | VERIFIED static |
| [view](../../src/Controller/EmployeeLevelsController.php#L55) | `/employee-levels/view/{id}` · GET · JSON opt-in | authorize($table, view) | EmployeeLevelsTablePolicy · `employee_levels.view` | [employee-levels.js](../../webroot/js/modules/employee-levels.js) |  | VERIFIED static |
| [add](../../src/Controller/EmployeeLevelsController.php#L66) | `/employee-levels/add` · POST · JSON opt-in | authorize($table, add) | EmployeeLevelsTablePolicy · `employee_levels.create` | [employee-levels.js](../../webroot/js/modules/employee-levels.js) |  | VERIFIED static |
| [edit](../../src/Controller/EmployeeLevelsController.php#L76) | `/employee-levels/edit/{id}` · PUT · JSON opt-in | authorize($table, edit) | EmployeeLevelsTablePolicy · `employee_levels.edit` | [employee-levels.js](../../webroot/js/modules/employee-levels.js) |  | VERIFIED static |
| [delete](../../src/Controller/EmployeeLevelsController.php#L87) | `/employee-levels/delete/{id}` · DELETE · JSON opt-in | authorize($table, delete) | EmployeeLevelsTablePolicy · `employee_levels.delete` | [employee-levels.js](../../webroot/js/modules/employee-levels.js) |  | VERIFIED static |

### EmployeeQualifications

| Controller/action | Route và method | Authorization call | Policy và permission code | UI/consumer | Test files / scope | Kết quả |
| --- | --- | --- | --- | --- | --- | --- |
| [index](../../src/Controller/EmployeeQualificationsController.php#L44) | `/employee-qualifications` · GET | authorize($table, index) | EmployeeQualificationsTablePolicy · `employee_qualifications.view` | [employee-qualifications.js](../../webroot/js/modules/employee-qualifications.js) | [EmployeeProfessionalRecordsTest](../../tests/TestCase/Controller/EmployeeProfessionalRecordsTest.php) | VERIFIED static · có test consumer |
| [getList](../../src/Controller/EmployeeQualificationsController.php#L59) | `/employee-qualifications/get-list` · GET · JSON opt-in | authorize($table, view) | EmployeeQualificationsTablePolicy · `employee_qualifications.view` | [employee-qualifications.js](../../webroot/js/modules/employee-qualifications.js) |  | VERIFIED static |
| [getOptions](../../src/Controller/EmployeeQualificationsController.php#L109) | `/employee-qualifications/get-options` · GET · JSON opt-in | authorize($table, view) | EmployeeQualificationsTablePolicy · `employee_qualifications.view` | [employee-qualifications.js](../../webroot/js/modules/employee-qualifications.js) |  | VERIFIED static |
| [view](../../src/Controller/EmployeeQualificationsController.php#L118) | `/employee-qualifications/view/{id}` · GET · JSON opt-in | authorize($table, view) | EmployeeQualificationsTablePolicy · `employee_qualifications.view` | [employee-qualifications.js](../../webroot/js/modules/employee-qualifications.js) |  | VERIFIED static |
| [add](../../src/Controller/EmployeeQualificationsController.php#L135) | `/employee-qualifications/add` · POST · JSON opt-in | authorize($table, add) | EmployeeQualificationsTablePolicy · `employee_qualifications.create` | [employee-qualifications.js](../../webroot/js/modules/employee-qualifications.js) |  | VERIFIED static |
| [edit](../../src/Controller/EmployeeQualificationsController.php#L143) | `/employee-qualifications/edit/{id}` · PUT · JSON opt-in | authorize($table, edit) | EmployeeQualificationsTablePolicy · `employee_qualifications.edit` | [employee-qualifications.js](../../webroot/js/modules/employee-qualifications.js) |  | VERIFIED static |
| [delete](../../src/Controller/EmployeeQualificationsController.php#L151) | `/employee-qualifications/delete/{id}` · DELETE · JSON opt-in | authorize($table, delete) | EmployeeQualificationsTablePolicy · `employee_qualifications.delete` | [employee-qualifications.js](../../webroot/js/modules/employee-qualifications.js) |  | VERIFIED static |

### EmployeeTypes

| Controller/action | Route và method | Authorization call | Policy và permission code | UI/consumer | Test files / scope | Kết quả |
| --- | --- | --- | --- | --- | --- | --- |
| [index](../../src/Controller/EmployeeTypesController.php#L17) | `/employee-types` · GET | authorize($table, index) | EmployeeTypesTablePolicy · `employee_types.view` | [employee-types.js](../../webroot/js/modules/employee-types.js) |  | VERIFIED static |
| [getEmployeeTypes](../../src/Controller/EmployeeTypesController.php#L35) | `/employee-types/get-employee-types` · GET · JSON opt-in | authorize($table, view) | EmployeeTypesTablePolicy · `employee_types.view` | [employee-types.js](../../webroot/js/modules/employee-types.js) |  | VERIFIED static |
| [view](../../src/Controller/EmployeeTypesController.php#L55) | `/employee-types/view/{id}` · GET · JSON opt-in | authorize($table, view) | EmployeeTypesTablePolicy · `employee_types.view` | [employee-types.js](../../webroot/js/modules/employee-types.js) |  | VERIFIED static |
| [add](../../src/Controller/EmployeeTypesController.php#L66) | `/employee-types/add` · POST · JSON opt-in | authorize($table, add) | EmployeeTypesTablePolicy · `employee_types.create` | [employee-types.js](../../webroot/js/modules/employee-types.js) |  | VERIFIED static |
| [edit](../../src/Controller/EmployeeTypesController.php#L76) | `/employee-types/edit/{id}` · PUT · JSON opt-in | authorize($table, edit) | EmployeeTypesTablePolicy · `employee_types.edit` | [employee-types.js](../../webroot/js/modules/employee-types.js) |  | VERIFIED static |
| [delete](../../src/Controller/EmployeeTypesController.php#L87) | `/employee-types/delete/{id}` · DELETE · JSON opt-in | authorize($table, delete) | EmployeeTypesTablePolicy · `employee_types.delete` | [employee-types.js](../../webroot/js/modules/employee-types.js) |  | VERIFIED static |

### Employees

| Controller/action | Route và method | Authorization call | Policy và permission code | UI/consumer | Test files / scope | Kết quả |
| --- | --- | --- | --- | --- | --- | --- |
| [index](../../src/Controller/EmployeesController.php#L28) | `/employees` · GET | authorize($table, index) | EmployeesTablePolicy · `employees.view` | [employees.js](../../webroot/js/modules/employees.js) | [AttendanceConfigurationTest](../../tests/TestCase/Controller/AttendanceConfigurationTest.php), [AttendancesTest](../../tests/TestCase/Controller/AttendancesTest.php), [ContractManagementTest](../../tests/TestCase/Controller/ContractManagementTest.php), [DutyManagementTest](../../tests/TestCase/Controller/DutyManagementTest.php) | VERIFIED static · có test consumer |
| [getList](../../src/Controller/EmployeesController.php#L37) | `/employees/get-list` · GET · JSON opt-in | authorize($table, view) | EmployeesTablePolicy · `employees.view` | [employees.js](../../webroot/js/modules/employees.js) | [EmployeesTest](../../tests/TestCase/Controller/EmployeesTest.php) | VERIFIED static · có test consumer |
| [add](../../src/Controller/EmployeesController.php#L123) | `/employees/add` · GET | authorize($table, add) · authorize($table, view) | EmployeesTablePolicy · `employees.create`, `employees.view` | [employees.js](../../webroot/js/modules/employees.js) | [EmployeesTest](../../tests/TestCase/Controller/EmployeesTest.php) | VERIFIED static · có test consumer |
| [edit](../../src/Controller/EmployeesController.php#L132) | `/employees/edit/{id}` · GET | authorize($table, edit) · authorize($table, view) | EmployeesTablePolicy · `employees.edit`, `employees.view` | [employees.js](../../webroot/js/modules/employees.js) | [EmployeesTest](../../tests/TestCase/Controller/EmployeesTest.php) | VERIFIED static · có test consumer |
| [profile](../../src/Controller/EmployeesController.php#L141) | `/employees/profile/{id}` · GET | authorize($table, view) | EmployeesTablePolicy · `employees.view` | [employees.js](../../webroot/js/modules/employees.js) | [EmployeesTest](../../tests/TestCase/Controller/EmployeesTest.php) | VERIFIED static · có test consumer |
| [view](../../src/Controller/EmployeesController.php#L149) | `/employees/view/{id}` · GET · JSON opt-in | authorize($table, view) | EmployeesTablePolicy · `employees.view` | [employees.js](../../webroot/js/modules/employees.js) | [EmployeesTest](../../tests/TestCase/Controller/EmployeesTest.php) | VERIFIED static · có test consumer |
| [getOptions](../../src/Controller/EmployeesController.php#L166) | `/employees/get-options` · GET · JSON opt-in | authorize($table, view) | EmployeesTablePolicy · `employees.view` | [employees.js](../../webroot/js/modules/employees.js) | [EmployeesTest](../../tests/TestCase/Controller/EmployeesTest.php) | VERIFIED static · có test consumer |
| [lookup](../../src/Controller/EmployeesController.php#L197) | `/employees/lookup` · GET · JSON opt-in | authorize(fetchTable(consumer), view) | EmployeeQualificationsTablePolicy, EmployeeCertificatesTablePolicy, EmployeeBankAccountsTablePolicy, EmployeeDocumentRequestsTablePolicy, RewardsTablePolicy, DisciplinesTablePolicy, ContractsTablePolicy, AppendixContractsTablePolicy, AttGradesTablePolicy, RostersTablePolicy, LeaveDaysTablePolicy, OvertimesTablePolicy, EmployeeDutiesTablePolicy, DutyRestsTablePolicy, DutyDailyAdjustmentsTablePolicy, WorkdaysTablePolicy, AttendancesTablePolicy · `employee_qualifications.view`, `employee_certificates.view`, `employee_bank_accounts.view`, `employee_document_requests.view`, `rewards.view`, `disciplines.view`, `contracts.view`, `appendix_contracts.view`, `att_grades.view`, `rosters.view`, `leave_days.view`, `overtimes.view`, `employee_duties.view`, `duty_rests.view`, `duty_daily_adjustments.view`, `attendances.calculate`, `attendances.view` | [employees.js](../../webroot/js/modules/employees.js) | [AttendanceConfigurationTest](../../tests/TestCase/Controller/AttendanceConfigurationTest.php), [AttendancesTest](../../tests/TestCase/Controller/AttendancesTest.php), [ContractManagementTest](../../tests/TestCase/Controller/ContractManagementTest.php), [DutyManagementTest](../../tests/TestCase/Controller/DutyManagementTest.php) | VERIFIED static · có test consumer |
| [saveNew](../../src/Controller/EmployeesController.php#L225) | `/employees/add` · POST · JSON opt-in | authorize($table, add) | EmployeesTablePolicy · `employees.create` | [employees.js](../../webroot/js/modules/employees.js) | [EmployeesTest](../../tests/TestCase/Controller/EmployeesTest.php) | VERIFIED static · có test consumer |
| [saveExisting](../../src/Controller/EmployeesController.php#L233) | `/employees/edit/{id}` · PUT · JSON opt-in | authorize($table, edit) | EmployeesTablePolicy · `employees.edit` | [employees.js](../../webroot/js/modules/employees.js) | [EmployeesTest](../../tests/TestCase/Controller/EmployeesTest.php) | VERIFIED static · có test consumer |
| [delete](../../src/Controller/EmployeesController.php#L241) | `/employees/delete/{id}` · DELETE · JSON opt-in | authorize($table, delete) | EmployeesTablePolicy · `employees.delete` | [employees.js](../../webroot/js/modules/employees.js) | [EmployeesTest](../../tests/TestCase/Controller/EmployeesTest.php) | VERIFIED static · có test consumer |

### Ethnics

| Controller/action | Route và method | Authorization call | Policy và permission code | UI/consumer | Test files / scope | Kết quả |
| --- | --- | --- | --- | --- | --- | --- |
| [index](../../src/Controller/EthnicsController.php#L17) | `/ethnics` · GET | authorize($table, index) | EthnicsTablePolicy · `ethnics.view` | [ethnics.js](../../webroot/js/modules/ethnics.js) | [EthnicsControllerTest](../../tests/TestCase/Controller/EthnicsControllerTest.php) | VERIFIED static · có test consumer |
| [getEthnics](../../src/Controller/EthnicsController.php#L35) | `/ethnics/get-ethnics` · GET · JSON opt-in | authorize($table, view) | EthnicsTablePolicy · `ethnics.view` | [ethnics.js](../../webroot/js/modules/ethnics.js) | [EthnicsControllerTest](../../tests/TestCase/Controller/EthnicsControllerTest.php) | VERIFIED static · có test consumer |
| [view](../../src/Controller/EthnicsController.php#L65) | `/ethnics/view/{id}` · GET · JSON opt-in | authorize($table, view) | EthnicsTablePolicy · `ethnics.view` | [ethnics.js](../../webroot/js/modules/ethnics.js) | [EthnicsControllerTest](../../tests/TestCase/Controller/EthnicsControllerTest.php) | VERIFIED static · có test consumer |
| [add](../../src/Controller/EthnicsController.php#L76) | `/ethnics/add` · POST · JSON opt-in | authorize($table, add) | EthnicsTablePolicy · `ethnics.create` | [ethnics.js](../../webroot/js/modules/ethnics.js) | [EthnicsControllerTest](../../tests/TestCase/Controller/EthnicsControllerTest.php) | VERIFIED static · có test consumer |
| [edit](../../src/Controller/EthnicsController.php#L86) | `/ethnics/edit/{id}` · PUT · JSON opt-in | authorize($table, edit) | EthnicsTablePolicy · `ethnics.edit` | [ethnics.js](../../webroot/js/modules/ethnics.js) | [EthnicsControllerTest](../../tests/TestCase/Controller/EthnicsControllerTest.php) | VERIFIED static · có test consumer |
| [delete](../../src/Controller/EthnicsController.php#L97) | `/ethnics/delete/{id}` · DELETE · JSON opt-in | authorize($table, delete) | EthnicsTablePolicy · `ethnics.delete` | [ethnics.js](../../webroot/js/modules/ethnics.js) | [EthnicsControllerTest](../../tests/TestCase/Controller/EthnicsControllerTest.php) | VERIFIED static · có test consumer |

### FaultTypes

| Controller/action | Route và method | Authorization call | Policy và permission code | UI/consumer | Test files / scope | Kết quả |
| --- | --- | --- | --- | --- | --- | --- |
| [index](../../src/Controller/FaultTypesController.php#L21) | `/fault-types` · GET | authorize($table, index) | FaultTypesTablePolicy · `fault_types.view` | [fault-types.js](../../webroot/js/modules/fault-types.js) |  | VERIFIED static |
| [getFaultTypes](../../src/Controller/FaultTypesController.php#L39) | `/fault-types/get-fault-types` · GET · JSON opt-in | authorize($table, view) | FaultTypesTablePolicy · `fault_types.view` | [fault-types.js](../../webroot/js/modules/fault-types.js) |  | VERIFIED static |
| [view](../../src/Controller/FaultTypesController.php#L59) | `/fault-types/view/{id}` · GET · JSON opt-in | authorize($table, view) | FaultTypesTablePolicy · `fault_types.view` | [fault-types.js](../../webroot/js/modules/fault-types.js) |  | VERIFIED static |
| [add](../../src/Controller/FaultTypesController.php#L70) | `/fault-types/add` · POST · JSON opt-in | authorize($table, add) | FaultTypesTablePolicy · `fault_types.create` | [fault-types.js](../../webroot/js/modules/fault-types.js) |  | VERIFIED static |
| [edit](../../src/Controller/FaultTypesController.php#L80) | `/fault-types/edit/{id}` · PUT · JSON opt-in | authorize($table, edit) | FaultTypesTablePolicy · `fault_types.edit` | [fault-types.js](../../webroot/js/modules/fault-types.js) |  | VERIFIED static |
| [delete](../../src/Controller/FaultTypesController.php#L91) | `/fault-types/delete/{id}` · DELETE · JSON opt-in | authorize($table, delete) | FaultTypesTablePolicy · `fault_types.delete` | [fault-types.js](../../webroot/js/modules/fault-types.js) |  | VERIFIED static |

### Graduations

| Controller/action | Route và method | Authorization call | Policy và permission code | UI/consumer | Test files / scope | Kết quả |
| --- | --- | --- | --- | --- | --- | --- |
| [index](../../src/Controller/GraduationsController.php#L17) | `/graduations` · GET | authorize($table, index) | GraduationsTablePolicy · `graduations.view` | [graduations.js](../../webroot/js/modules/graduations.js) |  | VERIFIED static |
| [getGraduations](../../src/Controller/GraduationsController.php#L35) | `/graduations/get-graduations` · GET · JSON opt-in | authorize($table, view) | GraduationsTablePolicy · `graduations.view` | [graduations.js](../../webroot/js/modules/graduations.js) |  | VERIFIED static |
| [view](../../src/Controller/GraduationsController.php#L55) | `/graduations/view/{id}` · GET · JSON opt-in | authorize($table, view) | GraduationsTablePolicy · `graduations.view` | [graduations.js](../../webroot/js/modules/graduations.js) |  | VERIFIED static |
| [add](../../src/Controller/GraduationsController.php#L66) | `/graduations/add` · POST · JSON opt-in | authorize($table, add) | GraduationsTablePolicy · `graduations.create` | [graduations.js](../../webroot/js/modules/graduations.js) |  | VERIFIED static |
| [edit](../../src/Controller/GraduationsController.php#L76) | `/graduations/edit/{id}` · PUT · JSON opt-in | authorize($table, edit) | GraduationsTablePolicy · `graduations.edit` | [graduations.js](../../webroot/js/modules/graduations.js) |  | VERIFIED static |
| [delete](../../src/Controller/GraduationsController.php#L87) | `/graduations/delete/{id}` · DELETE · JSON opt-in | authorize($table, delete) | GraduationsTablePolicy · `graduations.delete` | [graduations.js](../../webroot/js/modules/graduations.js) |  | VERIFIED static |

### JobTitles

| Controller/action | Route và method | Authorization call | Policy và permission code | UI/consumer | Test files / scope | Kết quả |
| --- | --- | --- | --- | --- | --- | --- |
| [index](../../src/Controller/JobTitlesController.php#L41) | `/job-titles` · GET | authorize($table, index) | JobTitlesTablePolicy · `job_titles.view` | [job-titles.js](../../webroot/js/modules/job-titles.js) |  | VERIFIED static |
| [getJobTitles](../../src/Controller/JobTitlesController.php#L59) | `/job-titles/get-job-titles` · GET · JSON opt-in | authorize($table, view) | JobTitlesTablePolicy · `job_titles.view` | [job-titles.js](../../webroot/js/modules/job-titles.js) |  | VERIFIED static |
| [getOptions](../../src/Controller/JobTitlesController.php#L91) | `/job-titles/get-options` · GET · JSON opt-in | authorize($table, view) | JobTitlesTablePolicy · `job_titles.view` | [job-titles.js](../../webroot/js/modules/job-titles.js) |  | VERIFIED static |
| [view](../../src/Controller/JobTitlesController.php#L101) | `/job-titles/view/{id}` · GET · JSON opt-in | authorize($table, view) | JobTitlesTablePolicy · `job_titles.view` | [job-titles.js](../../webroot/js/modules/job-titles.js) |  | VERIFIED static |
| [add](../../src/Controller/JobTitlesController.php#L112) | `/job-titles/add` · POST · JSON opt-in | authorize($table, add) | JobTitlesTablePolicy · `job_titles.create` | [job-titles.js](../../webroot/js/modules/job-titles.js) |  | VERIFIED static |
| [edit](../../src/Controller/JobTitlesController.php#L122) | `/job-titles/edit/{id}` · PUT · JSON opt-in | authorize($table, edit) | JobTitlesTablePolicy · `job_titles.edit` | [job-titles.js](../../webroot/js/modules/job-titles.js) |  | VERIFIED static |
| [delete](../../src/Controller/JobTitlesController.php#L133) | `/job-titles/delete/{id}` · DELETE · JSON opt-in | authorize($table, delete) | JobTitlesTablePolicy · `job_titles.delete` | [job-titles.js](../../webroot/js/modules/job-titles.js) |  | VERIFIED static |

### LaborForms

| Controller/action | Route và method | Authorization call | Policy và permission code | UI/consumer | Test files / scope | Kết quả |
| --- | --- | --- | --- | --- | --- | --- |
| [index](../../src/Controller/LaborFormsController.php#L17) | `/labor-forms` · GET | authorize($table, index) | LaborFormsTablePolicy · `labor_forms.view` | [labor-forms.js](../../webroot/js/modules/labor-forms.js) |  | VERIFIED static |
| [getLaborForms](../../src/Controller/LaborFormsController.php#L35) | `/labor-forms/get-labor-forms` · GET · JSON opt-in | authorize($table, view) | LaborFormsTablePolicy · `labor_forms.view` | [labor-forms.js](../../webroot/js/modules/labor-forms.js) |  | VERIFIED static |
| [getOptions](../../src/Controller/LaborFormsController.php#L60) | `/labor-forms/get-options` · GET · JSON opt-in | authorize($table, view) | LaborFormsTablePolicy · `labor_forms.view` | [labor-forms.js](../../webroot/js/modules/labor-forms.js) |  | VERIFIED static |
| [view](../../src/Controller/LaborFormsController.php#L68) | `/labor-forms/view/{id}` · GET · JSON opt-in | authorize($table, view) | LaborFormsTablePolicy · `labor_forms.view` | [labor-forms.js](../../webroot/js/modules/labor-forms.js) |  | VERIFIED static |
| [add](../../src/Controller/LaborFormsController.php#L79) | `/labor-forms/add` · POST · JSON opt-in | authorize($table, add) | LaborFormsTablePolicy · `labor_forms.create` | [labor-forms.js](../../webroot/js/modules/labor-forms.js) |  | VERIFIED static |
| [edit](../../src/Controller/LaborFormsController.php#L89) | `/labor-forms/edit/{id}` · PUT · JSON opt-in | authorize($table, edit) | LaborFormsTablePolicy · `labor_forms.edit` | [labor-forms.js](../../webroot/js/modules/labor-forms.js) |  | VERIFIED static |
| [delete](../../src/Controller/LaborFormsController.php#L100) | `/labor-forms/delete/{id}` · DELETE · JSON opt-in | authorize($table, delete) | LaborFormsTablePolicy · `labor_forms.delete` | [labor-forms.js](../../webroot/js/modules/labor-forms.js) |  | VERIFIED static |

### LaborTypes

| Controller/action | Route và method | Authorization call | Policy và permission code | UI/consumer | Test files / scope | Kết quả |
| --- | --- | --- | --- | --- | --- | --- |
| [index](../../src/Controller/LaborTypesController.php#L17) | `/labor-types` · GET | authorize($table, index) | LaborTypesTablePolicy · `labor_types.view` | [labor-types.js](../../webroot/js/modules/labor-types.js) |  | VERIFIED static |
| [getLaborTypes](../../src/Controller/LaborTypesController.php#L35) | `/labor-types/get-labor-types` · GET · JSON opt-in | authorize($table, view) | LaborTypesTablePolicy · `labor_types.view` | [labor-types.js](../../webroot/js/modules/labor-types.js) |  | VERIFIED static |
| [view](../../src/Controller/LaborTypesController.php#L55) | `/labor-types/view/{id}` · GET · JSON opt-in | authorize($table, view) | LaborTypesTablePolicy · `labor_types.view` | [labor-types.js](../../webroot/js/modules/labor-types.js) |  | VERIFIED static |
| [add](../../src/Controller/LaborTypesController.php#L66) | `/labor-types/add` · POST · JSON opt-in | authorize($table, add) | LaborTypesTablePolicy · `labor_types.create` | [labor-types.js](../../webroot/js/modules/labor-types.js) |  | VERIFIED static |
| [edit](../../src/Controller/LaborTypesController.php#L76) | `/labor-types/edit/{id}` · PUT · JSON opt-in | authorize($table, edit) | LaborTypesTablePolicy · `labor_types.edit` | [labor-types.js](../../webroot/js/modules/labor-types.js) |  | VERIFIED static |
| [delete](../../src/Controller/LaborTypesController.php#L87) | `/labor-types/delete/{id}` · DELETE · JSON opt-in | authorize($table, delete) | LaborTypesTablePolicy · `labor_types.delete` | [labor-types.js](../../webroot/js/modules/labor-types.js) |  | VERIFIED static |

### LeaveDays

| Controller/action | Route và method | Authorization call | Policy và permission code | UI/consumer | Test files / scope | Kết quả |
| --- | --- | --- | --- | --- | --- | --- |
| [index](../../src/Controller/LeaveDaysController.php#L14) | `/leave-days` · GET | authorize($table, index) | LeaveDaysTablePolicy · `leave_days.view` | [leave-days.js](../../webroot/js/modules/leave-days.js) | [LeaveOvertimeManagementTest](../../tests/TestCase/Controller/LeaveOvertimeManagementTest.php) | VERIFIED static · có test consumer |
| [getList](../../src/Controller/LeaveDaysController.php#L26) | `/leave-days/get-list` · GET · JSON opt-in | authorize($table, view) | LeaveDaysTablePolicy · `leave_days.view` | [leave-days.js](../../webroot/js/modules/leave-days.js) | [LeaveOvertimeManagementTest](../../tests/TestCase/Controller/LeaveOvertimeManagementTest.php) | VERIFIED static · có test consumer |
| [view](../../src/Controller/LeaveDaysController.php#L66) | `/leave-days/view/{id}` · GET · JSON opt-in | authorize($table, view) | LeaveDaysTablePolicy · `leave_days.view` | [leave-days.js](../../webroot/js/modules/leave-days.js) | [LeaveOvertimeManagementTest](../../tests/TestCase/Controller/LeaveOvertimeManagementTest.php) | VERIFIED static · có test consumer |
| [getOptions](../../src/Controller/LeaveDaysController.php#L81) | `/leave-days/get-options` · GET · JSON opt-in | authorize($table, view) | LeaveDaysTablePolicy · `leave_days.view` | [leave-days.js](../../webroot/js/modules/leave-days.js) | [LeaveOvertimeManagementTest](../../tests/TestCase/Controller/LeaveOvertimeManagementTest.php) | VERIFIED static · có test consumer |
| [add](../../src/Controller/LeaveDaysController.php#L92) | `/leave-days/add` · POST · JSON opt-in | authorize($table, add) | LeaveDaysTablePolicy · `leave_days.create` | [leave-days.js](../../webroot/js/modules/leave-days.js) | [LeaveOvertimeManagementTest](../../tests/TestCase/Controller/LeaveOvertimeManagementTest.php) | VERIFIED static · có test consumer |
| [edit](../../src/Controller/LeaveDaysController.php#L100) | `/leave-days/edit/{id}` · PUT,PATCH · JSON opt-in | authorize($table, edit) | LeaveDaysTablePolicy · `leave_days.edit` | [leave-days.js](../../webroot/js/modules/leave-days.js) | [LeaveOvertimeManagementTest](../../tests/TestCase/Controller/LeaveOvertimeManagementTest.php) | VERIFIED static · có test consumer |
| [delete](../../src/Controller/LeaveDaysController.php#L108) | `/leave-days/delete/{id}` · DELETE · JSON opt-in | authorize($table, delete) | LeaveDaysTablePolicy · `leave_days.delete` | [leave-days.js](../../webroot/js/modules/leave-days.js) | [LeaveOvertimeManagementTest](../../tests/TestCase/Controller/LeaveOvertimeManagementTest.php) | VERIFIED static · có test consumer |

### LeaveTypes

| Controller/action | Route và method | Authorization call | Policy và permission code | UI/consumer | Test files / scope | Kết quả |
| --- | --- | --- | --- | --- | --- | --- |
| [index](../../src/Controller/LeaveTypesController.php#L13) | `/leave-types` · GET | authorize($table, index) | LeaveTypesTablePolicy · `leave_types.view` | [leave-types.js](../../webroot/js/modules/leave-types.js) | [AttendanceConfigurationTest](../../tests/TestCase/Controller/AttendanceConfigurationTest.php) | VERIFIED static · có test consumer |
| [getList](../../src/Controller/LeaveTypesController.php#L25) | `/leave-types/get-list` · GET · JSON opt-in | authorize($table, view) | LeaveTypesTablePolicy · `leave_types.view` | [leave-types.js](../../webroot/js/modules/leave-types.js) | [AttendanceConfigurationTest](../../tests/TestCase/Controller/AttendanceConfigurationTest.php) | VERIFIED static · có test consumer |
| [view](../../src/Controller/LeaveTypesController.php#L57) | `/leave-types/view/{id}` · GET · JSON opt-in | authorize($table, view) | LeaveTypesTablePolicy · `leave_types.view` | [leave-types.js](../../webroot/js/modules/leave-types.js) | [AttendanceConfigurationTest](../../tests/TestCase/Controller/AttendanceConfigurationTest.php) | VERIFIED static · có test consumer |
| [add](../../src/Controller/LeaveTypesController.php#L67) | `/leave-types/add` · POST · JSON opt-in | authorize($table, add) | LeaveTypesTablePolicy · `leave_types.create` | [leave-types.js](../../webroot/js/modules/leave-types.js) | [AttendanceConfigurationTest](../../tests/TestCase/Controller/AttendanceConfigurationTest.php) | VERIFIED static · có test consumer |
| [edit](../../src/Controller/LeaveTypesController.php#L75) | `/leave-types/edit/{id}` · PUT · JSON opt-in | authorize($table, edit) | LeaveTypesTablePolicy · `leave_types.edit` | [leave-types.js](../../webroot/js/modules/leave-types.js) | [AttendanceConfigurationTest](../../tests/TestCase/Controller/AttendanceConfigurationTest.php) | VERIFIED static · có test consumer |
| [delete](../../src/Controller/LeaveTypesController.php#L83) | `/leave-types/delete/{id}` · DELETE · JSON opt-in | authorize($table, delete) | LeaveTypesTablePolicy · `leave_types.delete` | [leave-types.js](../../webroot/js/modules/leave-types.js) | [AttendanceConfigurationTest](../../tests/TestCase/Controller/AttendanceConfigurationTest.php) | VERIFIED static · có test consumer |

### OrgRosters

| Controller/action | Route và method | Authorization call | Policy và permission code | UI/consumer | Test files / scope | Kết quả |
| --- | --- | --- | --- | --- | --- | --- |
| [index](../../src/Controller/OrgRostersController.php#L15) | `/org-rosters` · GET | authorize($table, index) | OrgRostersTablePolicy · `org_rosters.view` | [org-rosters.js](../../webroot/js/modules/org-rosters.js) | [RosterManagementTest](../../tests/TestCase/Controller/RosterManagementTest.php) | VERIFIED static · có test consumer |
| [getList](../../src/Controller/OrgRostersController.php#L27) | `/org-rosters/get-list` · GET · JSON opt-in | authorize($table, view) | OrgRostersTablePolicy · `org_rosters.view` | [org-rosters.js](../../webroot/js/modules/org-rosters.js) | [RosterManagementTest](../../tests/TestCase/Controller/RosterManagementTest.php) | VERIFIED static · có test consumer |
| [view](../../src/Controller/OrgRostersController.php#L57) | `/org-rosters/view/{id}` · GET · JSON opt-in | authorize($table, view) | OrgRostersTablePolicy · `org_rosters.view` | [org-rosters.js](../../webroot/js/modules/org-rosters.js) | [RosterManagementTest](../../tests/TestCase/Controller/RosterManagementTest.php) | VERIFIED static · có test consumer |
| [getOptions](../../src/Controller/OrgRostersController.php#L81) | `/org-rosters/get-options` · GET · JSON opt-in | authorize($table, view) | OrgRostersTablePolicy · `org_rosters.view` | [org-rosters.js](../../webroot/js/modules/org-rosters.js) | [RosterManagementTest](../../tests/TestCase/Controller/RosterManagementTest.php) | VERIFIED static · có test consumer |
| [add](../../src/Controller/OrgRostersController.php#L92) | `/org-rosters/add` · POST · JSON opt-in | authorize($table, add) | OrgRostersTablePolicy · `org_rosters.create` | [org-rosters.js](../../webroot/js/modules/org-rosters.js) | [RosterManagementTest](../../tests/TestCase/Controller/RosterManagementTest.php) | VERIFIED static · có test consumer |
| [edit](../../src/Controller/OrgRostersController.php#L100) | `/org-rosters/edit/{id}` · PUT · JSON opt-in | authorize($table, edit) | OrgRostersTablePolicy · `org_rosters.edit` | [org-rosters.js](../../webroot/js/modules/org-rosters.js) | [RosterManagementTest](../../tests/TestCase/Controller/RosterManagementTest.php) | VERIFIED static · có test consumer |
| [delete](../../src/Controller/OrgRostersController.php#L108) | `/org-rosters/delete/{id}` · DELETE · JSON opt-in | authorize($table, delete) | OrgRostersTablePolicy · `org_rosters.delete` | [org-rosters.js](../../webroot/js/modules/org-rosters.js) | [RosterManagementTest](../../tests/TestCase/Controller/RosterManagementTest.php) | VERIFIED static · có test consumer |

### OrgStructures

| Controller/action | Route và method | Authorization call | Policy và permission code | UI/consumer | Test files / scope | Kết quả |
| --- | --- | --- | --- | --- | --- | --- |
| [index](../../src/Controller/OrgStructuresController.php#L39) | `/org-structures` · GET | authorize($table, index) | OrgStructuresTablePolicy · `org_structures.view` | [org-structures.js](../../webroot/js/modules/org-structures.js) | [OrgStructuresTest](../../tests/TestCase/Controller/OrgStructuresTest.php) | VERIFIED static · có test consumer |
| [getTree](../../src/Controller/OrgStructuresController.php#L57) | `/org-structures/get-tree` · GET · JSON opt-in | authorize($table, view) | OrgStructuresTablePolicy · `org_structures.view` | [org-structures.js](../../webroot/js/modules/org-structures.js) | [OrgStructuresTest](../../tests/TestCase/Controller/OrgStructuresTest.php) | VERIFIED static · có test consumer |
| [getOptions](../../src/Controller/OrgStructuresController.php#L74) | `/org-structures/get-options` · GET · JSON opt-in | authorize($table, view) | OrgStructuresTablePolicy · `org_structures.view` | [org-structures.js](../../webroot/js/modules/org-structures.js) | [OrgStructuresTest](../../tests/TestCase/Controller/OrgStructuresTest.php) | VERIFIED static · có test consumer |
| [view](../../src/Controller/OrgStructuresController.php#L110) | `/org-structures/view/{id}` · GET · JSON opt-in | authorize($table, view) | OrgStructuresTablePolicy · `org_structures.view` | [org-structures.js](../../webroot/js/modules/org-structures.js) | [OrgStructuresTest](../../tests/TestCase/Controller/OrgStructuresTest.php) | VERIFIED static · có test consumer |
| [add](../../src/Controller/OrgStructuresController.php#L134) | `/org-structures/add` · POST · JSON opt-in | authorize($table, add) | OrgStructuresTablePolicy · `org_structures.create` | [org-structures.js](../../webroot/js/modules/org-structures.js) | [OrgStructuresTest](../../tests/TestCase/Controller/OrgStructuresTest.php) | VERIFIED static · có test consumer |
| [edit](../../src/Controller/OrgStructuresController.php#L144) | `/org-structures/edit/{id}` · PUT · JSON opt-in | authorize($table, edit) | OrgStructuresTablePolicy · `org_structures.edit` | [org-structures.js](../../webroot/js/modules/org-structures.js) | [OrgStructuresTest](../../tests/TestCase/Controller/OrgStructuresTest.php) | VERIFIED static · có test consumer |
| [delete](../../src/Controller/OrgStructuresController.php#L155) | `/org-structures/delete/{id}` · DELETE · JSON opt-in | authorize($table, delete) | OrgStructuresTablePolicy · `org_structures.delete` | [org-structures.js](../../webroot/js/modules/org-structures.js) | [OrgStructuresTest](../../tests/TestCase/Controller/OrgStructuresTest.php) | VERIFIED static · có test consumer |

### Overtimes

| Controller/action | Route và method | Authorization call | Policy và permission code | UI/consumer | Test files / scope | Kết quả |
| --- | --- | --- | --- | --- | --- | --- |
| [index](../../src/Controller/OvertimesController.php#L14) | `/overtimes` · GET | authorize($table, index) | OvertimesTablePolicy · `overtimes.view` | [overtimes.js](../../webroot/js/modules/overtimes.js) | [LeaveOvertimeManagementTest](../../tests/TestCase/Controller/LeaveOvertimeManagementTest.php) | VERIFIED static · có test consumer |
| [getList](../../src/Controller/OvertimesController.php#L26) | `/overtimes/get-list` · GET · JSON opt-in | authorize($table, view) | OvertimesTablePolicy · `overtimes.view` | [overtimes.js](../../webroot/js/modules/overtimes.js) | [LeaveOvertimeManagementTest](../../tests/TestCase/Controller/LeaveOvertimeManagementTest.php) | VERIFIED static · có test consumer |
| [view](../../src/Controller/OvertimesController.php#L71) | `/overtimes/view/{id}` · GET · JSON opt-in | authorize($table, view) | OvertimesTablePolicy · `overtimes.view` | [overtimes.js](../../webroot/js/modules/overtimes.js) | [LeaveOvertimeManagementTest](../../tests/TestCase/Controller/LeaveOvertimeManagementTest.php) | VERIFIED static · có test consumer |
| [getOptions](../../src/Controller/OvertimesController.php#L90) | `/overtimes/get-options` · GET · JSON opt-in | authorize($table, view) | OvertimesTablePolicy · `overtimes.view` | [overtimes.js](../../webroot/js/modules/overtimes.js) | [LeaveOvertimeManagementTest](../../tests/TestCase/Controller/LeaveOvertimeManagementTest.php) | VERIFIED static · có test consumer |
| [add](../../src/Controller/OvertimesController.php#L104) | `/overtimes/add` · POST · JSON opt-in | authorize($table, add) | OvertimesTablePolicy · `overtimes.create` | [overtimes.js](../../webroot/js/modules/overtimes.js) | [LeaveOvertimeManagementTest](../../tests/TestCase/Controller/LeaveOvertimeManagementTest.php) | VERIFIED static · có test consumer |
| [edit](../../src/Controller/OvertimesController.php#L112) | `/overtimes/edit/{id}` · PUT,PATCH · JSON opt-in | authorize($table, edit) | OvertimesTablePolicy · `overtimes.edit` | [overtimes.js](../../webroot/js/modules/overtimes.js) | [LeaveOvertimeManagementTest](../../tests/TestCase/Controller/LeaveOvertimeManagementTest.php) | VERIFIED static · có test consumer |
| [delete](../../src/Controller/OvertimesController.php#L120) | `/overtimes/delete/{id}` · DELETE · JSON opt-in | authorize($table, delete) | OvertimesTablePolicy · `overtimes.delete` | [overtimes.js](../../webroot/js/modules/overtimes.js) | [LeaveOvertimeManagementTest](../../tests/TestCase/Controller/LeaveOvertimeManagementTest.php) | VERIFIED static · có test consumer |

### Permissions

| Controller/action | Route và method | Authorization call | Policy và permission code | UI/consumer | Test files / scope | Kết quả |
| --- | --- | --- | --- | --- | --- | --- |
| [index](../../src/Controller/PermissionsController.php#L14) | `/permissions` · GET | authorize($table, index) | PermissionsTablePolicy · `permissions.view` | [permissions.js](../../webroot/js/modules/permissions.js) | [AdministrativeRolesTest](../../tests/TestCase/Controller/AdministrativeRolesTest.php), [StarterCoreTest](../../tests/TestCase/Controller/StarterCoreTest.php) | VERIFIED static · có test consumer |
| [getRoles](../../src/Controller/PermissionsController.php#L33) | `/permissions/get-roles` · GET | authorize($table, getRoles) | PermissionsTablePolicy · `permissions.view` | [permissions.js](../../webroot/js/modules/permissions.js) | [AdministrativeRolesTest](../../tests/TestCase/Controller/AdministrativeRolesTest.php) | VERIFIED static · có test consumer |
| [getRolePermissions](../../src/Controller/PermissionsController.php#L73) | `/permissions/get-role-permissions/{id}` · GET | authorize($table, getRolePermissions) | PermissionsTablePolicy · `permissions.view` | [permissions.js](../../webroot/js/modules/permissions.js) |  | VERIFIED static |
| [assignRolePermissions](../../src/Controller/PermissionsController.php#L133) | `/permissions/assign-role-permissions/{id}` · PUT | authorize($table, assignRolePermissions) | PermissionsTablePolicy · `permissions.assign` | [permissions.js](../../webroot/js/modules/permissions.js) | [AdministrativeRolesTest](../../tests/TestCase/Controller/AdministrativeRolesTest.php) | VERIFIED static · có test consumer |
| [getUsers](../../src/Controller/PermissionsController.php#L279) | `/permissions/get-users` · GET | authorize($this->fetchTable('Permissions'), getUsers) | PermissionsTablePolicy · `permissions.view` | [permissions.js](../../webroot/js/modules/permissions.js) | [AdministrativeRolesTest](../../tests/TestCase/Controller/AdministrativeRolesTest.php), [StarterCoreTest](../../tests/TestCase/Controller/StarterCoreTest.php) | VERIFIED static · có test consumer |
| [getUserPermissions](../../src/Controller/PermissionsController.php#L310) | `/permissions/get-user-permissions/{id}` · GET | authorize($this->fetchTable('Permissions'), getUserPermissions) | PermissionsTablePolicy · `permissions.view` | [permissions.js](../../webroot/js/modules/permissions.js) |  | VERIFIED static |
| [assignUserPermissions](../../src/Controller/PermissionsController.php#L380) | `/permissions/assign-user-permissions/{id}` · PUT | authorize($permissionsTable, assignUserPermissions) | PermissionsTablePolicy · `permissions.assign` | [permissions.js](../../webroot/js/modules/permissions.js) | [AdministrativeRolesTest](../../tests/TestCase/Controller/AdministrativeRolesTest.php) | VERIFIED static · có test consumer |

### Positions

| Controller/action | Route và method | Authorization call | Policy và permission code | UI/consumer | Test files / scope | Kết quả |
| --- | --- | --- | --- | --- | --- | --- |
| [index](../../src/Controller/PositionsController.php#L29) | `/positions` · GET | authorize($table, index) | PositionsTablePolicy · `positions.view` | [positions.js](../../webroot/js/modules/positions.js) |  | VERIFIED static |
| [getPositions](../../src/Controller/PositionsController.php#L47) | `/positions/get-positions` · GET · JSON opt-in | authorize($table, view) | PositionsTablePolicy · `positions.view` | [positions.js](../../webroot/js/modules/positions.js) |  | VERIFIED static |
| [getOptions](../../src/Controller/PositionsController.php#L77) | `/positions/get-options` · GET · JSON opt-in | authorize($table, view) | PositionsTablePolicy · `positions.view` | [positions.js](../../webroot/js/modules/positions.js) |  | VERIFIED static |
| [view](../../src/Controller/PositionsController.php#L87) | `/positions/view/{id}` · GET · JSON opt-in | authorize($table, view) | PositionsTablePolicy · `positions.view` | [positions.js](../../webroot/js/modules/positions.js) |  | VERIFIED static |
| [add](../../src/Controller/PositionsController.php#L98) | `/positions/add` · POST · JSON opt-in | authorize($table, add) | PositionsTablePolicy · `positions.create` | [positions.js](../../webroot/js/modules/positions.js) |  | VERIFIED static |
| [edit](../../src/Controller/PositionsController.php#L108) | `/positions/edit/{id}` · PUT · JSON opt-in | authorize($table, edit) | PositionsTablePolicy · `positions.edit` | [positions.js](../../webroot/js/modules/positions.js) |  | VERIFIED static |
| [delete](../../src/Controller/PositionsController.php#L119) | `/positions/delete/{id}` · DELETE · JSON opt-in | authorize($table, delete) | PositionsTablePolicy · `positions.delete` | [positions.js](../../webroot/js/modules/positions.js) |  | VERIFIED static |

### ReasonResigns

| Controller/action | Route và method | Authorization call | Policy và permission code | UI/consumer | Test files / scope | Kết quả |
| --- | --- | --- | --- | --- | --- | --- |
| [index](../../src/Controller/ReasonResignsController.php#L17) | `/reason-resigns` · GET | authorize($table, index) | ReasonResignsTablePolicy · `reason_resigns.view` | [reason-resigns.js](../../webroot/js/modules/reason-resigns.js) |  | VERIFIED static |
| [getReasonResigns](../../src/Controller/ReasonResignsController.php#L35) | `/reason-resigns/get-reason-resigns` · GET · JSON opt-in | authorize($table, view) | ReasonResignsTablePolicy · `reason_resigns.view` | [reason-resigns.js](../../webroot/js/modules/reason-resigns.js) |  | VERIFIED static |
| [view](../../src/Controller/ReasonResignsController.php#L55) | `/reason-resigns/view/{id}` · GET · JSON opt-in | authorize($table, view) | ReasonResignsTablePolicy · `reason_resigns.view` | [reason-resigns.js](../../webroot/js/modules/reason-resigns.js) |  | VERIFIED static |
| [add](../../src/Controller/ReasonResignsController.php#L66) | `/reason-resigns/add` · POST · JSON opt-in | authorize($table, add) | ReasonResignsTablePolicy · `reason_resigns.create` | [reason-resigns.js](../../webroot/js/modules/reason-resigns.js) |  | VERIFIED static |
| [edit](../../src/Controller/ReasonResignsController.php#L76) | `/reason-resigns/edit/{id}` · PUT · JSON opt-in | authorize($table, edit) | ReasonResignsTablePolicy · `reason_resigns.edit` | [reason-resigns.js](../../webroot/js/modules/reason-resigns.js) |  | VERIFIED static |
| [delete](../../src/Controller/ReasonResignsController.php#L87) | `/reason-resigns/delete/{id}` · DELETE · JSON opt-in | authorize($table, delete) | ReasonResignsTablePolicy · `reason_resigns.delete` | [reason-resigns.js](../../webroot/js/modules/reason-resigns.js) |  | VERIFIED static |

### Regions

| Controller/action | Route và method | Authorization call | Policy và permission code | UI/consumer | Test files / scope | Kết quả |
| --- | --- | --- | --- | --- | --- | --- |
| [index](../../src/Controller/RegionsController.php#L22) | `/regions` · GET | authorize($table, index) | RegionsTablePolicy · `regions.view` | [regions.js](../../webroot/js/modules/regions.js) |  | VERIFIED static |
| [getRegions](../../src/Controller/RegionsController.php#L40) | `/regions/get-regions` · GET · JSON opt-in | authorize($table, view) | RegionsTablePolicy · `regions.view` | [regions.js](../../webroot/js/modules/regions.js) |  | VERIFIED static |
| [view](../../src/Controller/RegionsController.php#L60) | `/regions/view/{id}` · GET · JSON opt-in | authorize($table, view) | RegionsTablePolicy · `regions.view` | [regions.js](../../webroot/js/modules/regions.js) |  | VERIFIED static |
| [add](../../src/Controller/RegionsController.php#L71) | `/regions/add` · POST · JSON opt-in | authorize($table, add) | RegionsTablePolicy · `regions.create` | [regions.js](../../webroot/js/modules/regions.js) |  | VERIFIED static |
| [edit](../../src/Controller/RegionsController.php#L81) | `/regions/edit/{id}` · PUT · JSON opt-in | authorize($table, edit) | RegionsTablePolicy · `regions.edit` | [regions.js](../../webroot/js/modules/regions.js) |  | VERIFIED static |
| [delete](../../src/Controller/RegionsController.php#L92) | `/regions/delete/{id}` · DELETE · JSON opt-in | authorize($table, delete) | RegionsTablePolicy · `regions.delete` | [regions.js](../../webroot/js/modules/regions.js) |  | VERIFIED static |

### Religions

| Controller/action | Route và method | Authorization call | Policy và permission code | UI/consumer | Test files / scope | Kết quả |
| --- | --- | --- | --- | --- | --- | --- |
| [index](../../src/Controller/ReligionsController.php#L17) | `/religions` · GET | authorize($table, index) | ReligionsTablePolicy · `religions.view` | [religions.js](../../webroot/js/modules/religions.js) |  | VERIFIED static |
| [getReligions](../../src/Controller/ReligionsController.php#L35) | `/religions/get-religions` · GET · JSON opt-in | authorize($table, view) | ReligionsTablePolicy · `religions.view` | [religions.js](../../webroot/js/modules/religions.js) |  | VERIFIED static |
| [view](../../src/Controller/ReligionsController.php#L55) | `/religions/view/{id}` · GET · JSON opt-in | authorize($table, view) | ReligionsTablePolicy · `religions.view` | [religions.js](../../webroot/js/modules/religions.js) |  | VERIFIED static |
| [add](../../src/Controller/ReligionsController.php#L66) | `/religions/add` · POST · JSON opt-in | authorize($table, add) | ReligionsTablePolicy · `religions.create` | [religions.js](../../webroot/js/modules/religions.js) |  | VERIFIED static |
| [edit](../../src/Controller/ReligionsController.php#L76) | `/religions/edit/{id}` · PUT · JSON opt-in | authorize($table, edit) | ReligionsTablePolicy · `religions.edit` | [religions.js](../../webroot/js/modules/religions.js) |  | VERIFIED static |
| [delete](../../src/Controller/ReligionsController.php#L87) | `/religions/delete/{id}` · DELETE · JSON opt-in | authorize($table, delete) | ReligionsTablePolicy · `religions.delete` | [religions.js](../../webroot/js/modules/religions.js) |  | VERIFIED static |

### RewardTypes

| Controller/action | Route và method | Authorization call | Policy và permission code | UI/consumer | Test files / scope | Kết quả |
| --- | --- | --- | --- | --- | --- | --- |
| [index](../../src/Controller/RewardTypesController.php#L21) | `/reward-types` · GET | authorize($table, index) | RewardTypesTablePolicy · `reward_types.view` | [reward-types.js](../../webroot/js/modules/reward-types.js) |  | VERIFIED static |
| [getRewardTypes](../../src/Controller/RewardTypesController.php#L39) | `/reward-types/get-reward-types` · GET · JSON opt-in | authorize($table, view) | RewardTypesTablePolicy · `reward_types.view` | [reward-types.js](../../webroot/js/modules/reward-types.js) |  | VERIFIED static |
| [view](../../src/Controller/RewardTypesController.php#L59) | `/reward-types/view/{id}` · GET · JSON opt-in | authorize($table, view) | RewardTypesTablePolicy · `reward_types.view` | [reward-types.js](../../webroot/js/modules/reward-types.js) |  | VERIFIED static |
| [add](../../src/Controller/RewardTypesController.php#L70) | `/reward-types/add` · POST · JSON opt-in | authorize($table, add) | RewardTypesTablePolicy · `reward_types.create` | [reward-types.js](../../webroot/js/modules/reward-types.js) |  | VERIFIED static |
| [edit](../../src/Controller/RewardTypesController.php#L80) | `/reward-types/edit/{id}` · PUT · JSON opt-in | authorize($table, edit) | RewardTypesTablePolicy · `reward_types.edit` | [reward-types.js](../../webroot/js/modules/reward-types.js) |  | VERIFIED static |
| [delete](../../src/Controller/RewardTypesController.php#L91) | `/reward-types/delete/{id}` · DELETE · JSON opt-in | authorize($table, delete) | RewardTypesTablePolicy · `reward_types.delete` | [reward-types.js](../../webroot/js/modules/reward-types.js) |  | VERIFIED static |

### Rewards

| Controller/action | Route và method | Authorization call | Policy và permission code | UI/consumer | Test files / scope | Kết quả |
| --- | --- | --- | --- | --- | --- | --- |
| [index](../../src/Controller/RewardsController.php#L53) | `/rewards` · GET | authorize($table, index) | RewardsTablePolicy · `rewards.view` | [rewards.js](../../webroot/js/modules/rewards.js) | [EmployeeDecisionsTest](../../tests/TestCase/Controller/EmployeeDecisionsTest.php) | VERIFIED static · có test consumer |
| [getList](../../src/Controller/RewardsController.php#L68) | `/rewards/get-list` · GET · JSON opt-in | authorize($table, view) | RewardsTablePolicy · `rewards.view` | [rewards.js](../../webroot/js/modules/rewards.js) | [EmployeeDecisionsTest](../../tests/TestCase/Controller/EmployeeDecisionsTest.php) | VERIFIED static · có test consumer |
| [getOptions](../../src/Controller/RewardsController.php#L122) | `/rewards/get-options` · GET · JSON opt-in | authorize($table, view) | RewardsTablePolicy · `rewards.view` | [rewards.js](../../webroot/js/modules/rewards.js) |  | VERIFIED static |
| [view](../../src/Controller/RewardsController.php#L133) | `/rewards/view/{id}` · GET · JSON opt-in | authorize($table, view) | RewardsTablePolicy · `rewards.view` | [rewards.js](../../webroot/js/modules/rewards.js) | [EmployeeDecisionsTest](../../tests/TestCase/Controller/EmployeeDecisionsTest.php) | VERIFIED static · có test consumer |
| [add](../../src/Controller/RewardsController.php#L151) | `/rewards/add` · POST · JSON opt-in | authorize($table, add) | RewardsTablePolicy · `rewards.create` | [rewards.js](../../webroot/js/modules/rewards.js) | [EmployeeDecisionsTest](../../tests/TestCase/Controller/EmployeeDecisionsTest.php) | VERIFIED static · có test consumer |
| [edit](../../src/Controller/RewardsController.php#L159) | `/rewards/edit/{id}` · PUT,POST · JSON opt-in | authorize($table, edit) | RewardsTablePolicy · `rewards.edit` | [rewards.js](../../webroot/js/modules/rewards.js) | [EmployeeDecisionsTest](../../tests/TestCase/Controller/EmployeeDecisionsTest.php) | VERIFIED static · có test consumer |
| [delete](../../src/Controller/RewardsController.php#L171) | `/rewards/delete/{id}` · DELETE · JSON opt-in | authorize($table, delete) | RewardsTablePolicy · `rewards.delete` | [rewards.js](../../webroot/js/modules/rewards.js) | [EmployeeDecisionsTest](../../tests/TestCase/Controller/EmployeeDecisionsTest.php) | VERIFIED static · có test consumer |
| [download](../../src/Controller/RewardsController.php#L194) | `/rewards/download/{id}` · GET · JSON opt-in | authorize($table, view) | RewardsTablePolicy · `rewards.view` | [rewards.js](../../webroot/js/modules/rewards.js) | [EmployeeDecisionsTest](../../tests/TestCase/Controller/EmployeeDecisionsTest.php) | VERIFIED static · có test consumer |

### Roles

| Controller/action | Route và method | Authorization call | Policy và permission code | UI/consumer | Test files / scope | Kết quả |
| --- | --- | --- | --- | --- | --- | --- |
| [index](../../src/Controller/RolesController.php#L14) | `/roles` · GET | authorize($table, index) | RolesTablePolicy · `roles.view` | [roles.js](../../webroot/js/modules/roles.js) | [AdministrativeRolesTest](../../tests/TestCase/Controller/AdministrativeRolesTest.php), [StarterCoreTest](../../tests/TestCase/Controller/StarterCoreTest.php) | VERIFIED static · có test consumer |
| [getRoles](../../src/Controller/RolesController.php#L42) | `/roles/get-roles` · GET | authorize($table, getRoles) | RolesTablePolicy · `roles.view` | [roles.js](../../webroot/js/modules/roles.js) | [AdministrativeRolesTest](../../tests/TestCase/Controller/AdministrativeRolesTest.php), [StarterCoreTest](../../tests/TestCase/Controller/StarterCoreTest.php) | VERIFIED static · có test consumer |
| [view](../../src/Controller/RolesController.php#L107) | `/roles/view/{id}` · GET | authorize($table, view) | RolesTablePolicy · `roles.view` | [roles.js](../../webroot/js/modules/roles.js) |  | VERIFIED static |
| [add](../../src/Controller/RolesController.php#L141) | `/roles/add` · POST | authorize($table, add) | RolesTablePolicy · `roles.create` | [roles.js](../../webroot/js/modules/roles.js) |  | VERIFIED static |
| [edit](../../src/Controller/RolesController.php#L151) | `/roles/edit/{id}` · PUT,PATCH | authorize($table, edit) | RolesTablePolicy · `roles.update` | [roles.js](../../webroot/js/modules/roles.js) |  | VERIFIED static |
| [delete](../../src/Controller/RolesController.php#L252) | `/roles/delete/{id}` · DELETE | authorize($table, delete) | RolesTablePolicy · `roles.delete` | [roles.js](../../webroot/js/modules/roles.js) |  | VERIFIED static |
| [getPermissions](../../src/Controller/RolesController.php#L313) | `/roles/get-permissions/{id}` · GET | authorize($table, getPermissions) | RolesTablePolicy · `permissions.view` | [roles.js](../../webroot/js/modules/roles.js) |  | VERIFIED static |
| [assignPermissions](../../src/Controller/RolesController.php#L360) | `/roles/assign-permissions/{id}` · PUT | authorize($table, assignPermissions) | RolesTablePolicy · `permissions.assign` | [roles.js](../../webroot/js/modules/roles.js) |  | VERIFIED static |

### Rosters

| Controller/action | Route và method | Authorization call | Policy và permission code | UI/consumer | Test files / scope | Kết quả |
| --- | --- | --- | --- | --- | --- | --- |
| [index](../../src/Controller/RostersController.php#L14) | `/rosters` · GET | authorize($table, index) | RostersTablePolicy · `rosters.view` | [rosters.js](../../webroot/js/modules/rosters.js) | [RosterManagementTest](../../tests/TestCase/Controller/RosterManagementTest.php) | VERIFIED static · có test consumer |
| [getList](../../src/Controller/RostersController.php#L26) | `/rosters/get-list` · GET · JSON opt-in | authorize($table, view) | RostersTablePolicy · `rosters.view` | [rosters.js](../../webroot/js/modules/rosters.js) | [RosterManagementTest](../../tests/TestCase/Controller/RosterManagementTest.php) | VERIFIED static · có test consumer |
| [view](../../src/Controller/RostersController.php#L62) | `/rosters/view/{id}` · GET · JSON opt-in | authorize($table, view) | RostersTablePolicy · `rosters.view` | [rosters.js](../../webroot/js/modules/rosters.js) | [RosterManagementTest](../../tests/TestCase/Controller/RosterManagementTest.php) | VERIFIED static · có test consumer |
| [getOptions](../../src/Controller/RostersController.php#L86) | `/rosters/get-options` · GET · JSON opt-in | authorize($table, view) | RostersTablePolicy · `rosters.view` | [rosters.js](../../webroot/js/modules/rosters.js) |  | VERIFIED static |
| [add](../../src/Controller/RostersController.php#L96) | `/rosters/add` · POST · JSON opt-in | authorize($table, add) | RostersTablePolicy · `rosters.create` | [rosters.js](../../webroot/js/modules/rosters.js) | [RosterManagementTest](../../tests/TestCase/Controller/RosterManagementTest.php) | VERIFIED static · có test consumer |
| [edit](../../src/Controller/RostersController.php#L104) | `/rosters/edit/{id}` · PUT · JSON opt-in | authorize($table, edit) | RostersTablePolicy · `rosters.edit` | [rosters.js](../../webroot/js/modules/rosters.js) | [RosterManagementTest](../../tests/TestCase/Controller/RosterManagementTest.php) | VERIFIED static · có test consumer |
| [delete](../../src/Controller/RostersController.php#L112) | `/rosters/delete/{id}` · DELETE · JSON opt-in | authorize($table, delete) | RostersTablePolicy · `rosters.delete` | [rosters.js](../../webroot/js/modules/rosters.js) | [RosterManagementTest](../../tests/TestCase/Controller/RosterManagementTest.php) | VERIFIED static · có test consumer |

### Shifts

| Controller/action | Route và method | Authorization call | Policy và permission code | UI/consumer | Test files / scope | Kết quả |
| --- | --- | --- | --- | --- | --- | --- |
| [index](../../src/Controller/ShiftsController.php#L13) | `/shifts` · GET | authorize($table, index) | ShiftsTablePolicy · `shifts.view` | [shifts.js](../../webroot/js/modules/shifts.js) | [AttendanceConfigurationTest](../../tests/TestCase/Controller/AttendanceConfigurationTest.php), [RosterManagementTest](../../tests/TestCase/Controller/RosterManagementTest.php) | VERIFIED static · có test consumer |
| [getList](../../src/Controller/ShiftsController.php#L25) | `/shifts/get-list` · GET · JSON opt-in | authorize($table, view) | ShiftsTablePolicy · `shifts.view` | [shifts.js](../../webroot/js/modules/shifts.js) | [AttendanceConfigurationTest](../../tests/TestCase/Controller/AttendanceConfigurationTest.php) | VERIFIED static · có test consumer |
| [view](../../src/Controller/ShiftsController.php#L54) | `/shifts/view/{id}` · GET · JSON opt-in | authorize($table, view) | ShiftsTablePolicy · `shifts.view` | [shifts.js](../../webroot/js/modules/shifts.js) |  | VERIFIED static |
| [add](../../src/Controller/ShiftsController.php#L64) | `/shifts/add` · POST · JSON opt-in | authorize($table, add) | ShiftsTablePolicy · `shifts.create` | [shifts.js](../../webroot/js/modules/shifts.js) | [AttendanceConfigurationTest](../../tests/TestCase/Controller/AttendanceConfigurationTest.php) | VERIFIED static · có test consumer |
| [edit](../../src/Controller/ShiftsController.php#L72) | `/shifts/edit/{id}` · PUT · JSON opt-in | authorize($table, edit) | ShiftsTablePolicy · `shifts.edit` | [shifts.js](../../webroot/js/modules/shifts.js) | [AttendanceConfigurationTest](../../tests/TestCase/Controller/AttendanceConfigurationTest.php) | VERIFIED static · có test consumer |
| [delete](../../src/Controller/ShiftsController.php#L80) | `/shifts/delete/{id}` · DELETE · JSON opt-in | authorize($table, delete) | ShiftsTablePolicy · `shifts.delete` | [shifts.js](../../webroot/js/modules/shifts.js) | [AttendanceConfigurationTest](../../tests/TestCase/Controller/AttendanceConfigurationTest.php), [RosterManagementTest](../../tests/TestCase/Controller/RosterManagementTest.php) | VERIFIED static · có test consumer |

### Users

| Controller/action | Route và method | Authorization call | Policy và permission code | UI/consumer | Test files / scope | Kết quả |
| --- | --- | --- | --- | --- | --- | --- |
| [login](../../src/Controller/UsersController.php#L38) | `/users/login` · GET,POST | Allow unauthenticated | Allow unauthenticated | [users.js](../../webroot/js/modules/users.js) | [AdministrativeRolesTest](../../tests/TestCase/Controller/AdministrativeRolesTest.php), [DemoCategoriesControllerTest](../../tests/TestCase/Controller/DemoCategoriesControllerTest.php), [EthnicsControllerTest](../../tests/TestCase/Controller/EthnicsControllerTest.php), [StarterCoreTest](../../tests/TestCase/Controller/StarterCoreTest.php) | VERIFIED static · có test consumer |
| [logout](../../src/Controller/UsersController.php#L58) | `/users/logout` · POST | Active session | Active session | [users.js](../../webroot/js/modules/users.js) | [AdministrativeRolesTest](../../tests/TestCase/Controller/AdministrativeRolesTest.php), [StarterCoreTest](../../tests/TestCase/Controller/StarterCoreTest.php) | VERIFIED static · có test consumer |
| [index](../../src/Controller/UsersController.php#L67) | `/users` · GET | authorize($table, index) | UsersTablePolicy · `users.view` | [users.js](../../webroot/js/modules/users.js) | [AdministrativeRolesTest](../../tests/TestCase/Controller/AdministrativeRolesTest.php), [DemoCategoriesControllerTest](../../tests/TestCase/Controller/DemoCategoriesControllerTest.php), [EthnicsControllerTest](../../tests/TestCase/Controller/EthnicsControllerTest.php), [StarterCoreTest](../../tests/TestCase/Controller/StarterCoreTest.php) | VERIFIED static · có test consumer |
| [getUsers](../../src/Controller/UsersController.php#L90) | `/users/get-users` · GET | authorize($table, getUsers) | UsersTablePolicy · `users.view` | [users.js](../../webroot/js/modules/users.js) | [AdministrativeRolesTest](../../tests/TestCase/Controller/AdministrativeRolesTest.php), [StarterCoreTest](../../tests/TestCase/Controller/StarterCoreTest.php) | VERIFIED static · có test consumer |
| [view](../../src/Controller/UsersController.php#L187) | `/users/view/{id}` · GET | authorize($table, view) | UsersTablePolicy · `users.view` | [users.js](../../webroot/js/modules/users.js) |  | VERIFIED static |
| [add](../../src/Controller/UsersController.php#L220) | `/users/add` · POST | authorize($table, add) | UsersTablePolicy · `users.create` | [users.js](../../webroot/js/modules/users.js) |  | VERIFIED static |
| [edit](../../src/Controller/UsersController.php#L230) | `/users/edit/{id}` · PUT | authorize($table, edit) | UsersTablePolicy · `users.edit` | [users.js](../../webroot/js/modules/users.js) |  | VERIFIED static |
| [changeStatus](../../src/Controller/UsersController.php#L258) | `/users/change-status/{id}` · PATCH | authorize($table, changeStatus) | UsersTablePolicy · `users.change_status` | [users.js](../../webroot/js/modules/users.js) |  | VERIFIED static |
| [resetPassword](../../src/Controller/UsersController.php#L312) | `/users/reset-password/{id}` · PATCH | authorize($table, resetPassword) | UsersTablePolicy · `users.reset_password` | [users.js](../../webroot/js/modules/users.js) |  | VERIFIED static |
| [getRoles](../../src/Controller/UsersController.php#L534) | `/users/get-roles` · GET | authorize($table, getUsers) | UsersTablePolicy · `users.view` | [users.js](../../webroot/js/modules/users.js) |  | VERIFIED static |

### Workdays

| Controller/action | Route và method | Authorization call | Policy và permission code | UI/consumer | Test files / scope | Kết quả |
| --- | --- | --- | --- | --- | --- | --- |
| [index](../../src/Controller/WorkdaysController.php#L18) | `/workdays` · GET | authorize($this->fetchTable('Workdays'), index) | WorkdaysTablePolicy · `attendances.calculate` | [workdays.js](../../webroot/js/modules/workdays.js) | [WorkdaysTest](../../tests/TestCase/Controller/WorkdaysTest.php) | VERIFIED static · có test consumer |
| [getOptions](../../src/Controller/WorkdaysController.php#L30) | `/workdays/get-options` · GET · JSON opt-in | authorize($this->fetchTable('Workdays'), view) | WorkdaysTablePolicy · `attendances.calculate` | [workdays.js](../../webroot/js/modules/workdays.js) | [WorkdaysTest](../../tests/TestCase/Controller/WorkdaysTest.php) | VERIFIED static · có test consumer |
| [getList](../../src/Controller/WorkdaysController.php#L40) | `/workdays/get-list` · GET · JSON opt-in | authorize($this->fetchTable('Workdays'), view) | WorkdaysTablePolicy · `attendances.calculate` | [workdays.js](../../webroot/js/modules/workdays.js) | [WorkdaysTest](../../tests/TestCase/Controller/WorkdaysTest.php) | VERIFIED static · có test consumer |
| [view](../../src/Controller/WorkdaysController.php#L82) | `/workdays/view/{id}` · GET · JSON opt-in | authorize($this->fetchTable('Workdays'), view) | WorkdaysTablePolicy · `attendances.calculate` | [workdays.js](../../webroot/js/modules/workdays.js) | [WorkdaysTest](../../tests/TestCase/Controller/WorkdaysTest.php) | VERIFIED static · có test consumer |
| [analyse](../../src/Controller/WorkdaysController.php#L92) | `/workdays/analyse` · POST · JSON opt-in | authorize($this->fetchTable('Workdays'), analyse) | WorkdaysTablePolicy · `attendances.calculate` | [workdays.js](../../webroot/js/modules/workdays.js) | [WorkdaysTest](../../tests/TestCase/Controller/WorkdaysTest.php) | VERIFIED static · có test consumer |

## Bổ sung

- users.delete là Policy legacy chưa có action xóa. roles.update là mã sửa Role. CrudTablePolicy có canUpdate nhưng CRUD màn hình dùng canEdit theo phase hiện tại.
- Attendance dùng Workdays view/analyse và Attendances view/calculate/save/edit/delete theo bảng action. CLI áp write guards nhưng có trust boundary của tài khoản hệ điều hành.
- Employee lookup kiểm quyền view của consumer đã whitelist, trả dữ liệu tối thiểu cho picker. SalaryRanks/Details, WorkHistories, AttendanceLogs không có màn hình quản lý riêng trong scope.
- Module permission theo chức năng. Record/parent scoping đã port cho child context, còn chưa có policy phân vùng Employee/Org theo người dùng đã được duyệt. [Findings](../testing/security-audit-findings.md).
