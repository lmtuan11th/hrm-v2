# Phase 1 — Phân tích source HRM V2

## Kết luận

HRM cũ đã có giao diện và API cho hồ sơ nhân viên, hợp đồng/phụ lục, các hồ sơ mở rộng, khen thưởng/kỷ luật, danh mục, nghỉ phép, tăng ca, lịch làm việc, trực/nghỉ bù và bảng công. Luồng tính công PHP gồm hai bước có thể chạy từ web hoặc CLI. Phần nhập log từ thiết bị và các nghiệp vụ chỉ có model phải được xác minh riêng. Để bảo toàn kết quả, đề xuất cố định đầu vào và kết quả của hai bước chấm công trên bộ dữ liệu giả lập trước khi đổi HTTP, ORM hoặc giao diện.

## Phạm vi bằng chứng

| Source | Mốc khảo sát | Kết quả đối chiếu |
| --- | --- | --- |
| HRM cũ | Git `a762abf` | 48 Controller cấp trực tiếp (gồm App/Error/Pages), 3 Trait controller, 77 Table, 77 Entity, 38 Policy, 27 Service, 3 Command và 21 JS module. |
| Starter | Tag `v1.0.0`, Git `92db10f` | Baseline System Core và DemoCategories. |
| HRM V2 | Git `6141418` | 149 file được so sánh, cùng tập đường dẫn và cùng SHA-256 với Starter ở các nhóm source, template, JS/CSS, test, data, docs/development và cấu hình chính đã chọn. |

Ba `composer.lock` cùng SHA-256. Lock có CakePHP 5.4.3, Authentication 4.2.1, Authorization 3.5.3, Chronos 3.5.1 và Migrations 4.9.7. Manifest khai báo PHP >=8.1 và phiên CLI dùng để kiểm tra là PHP 8.2.12. Layout cùng dùng Pcoded, Bootstrap 5.0.2, jQuery 3.7.1, jQuery UI 1.14.2, jqxWidgets, Axios, Moment, SweetAlert2 và PNotify. Phạm vi khảo sát gồm `AGENTS.md`, yêu cầu HRM V2, skill cakephp-crud, năm tài liệu development, DemoCategories và các lớp Common liên quan. [Yêu cầu HRM V2](../requirements/hrm-v2.md) · [Chuẩn module](../development/module-pattern.md) · [Skill](../../.agents/skills/cakephp-crud/SKILL.md)

## System Core

| Hạng mục | HRM cũ | Starter và hướng giữ trong V2 |
| --- | --- | --- |
| Authentication và routes | Session chuẩn, Form xác thực theo tài khoản hoạt động, redirect login theo đường dẫn cứng. DashedRoute fallback và route riêng cho hợp đồng/phụ lục. | ActiveSessionAuthenticator kiểm lại tài khoản sau đăng nhập. Có route tên dashboard/login/logout, cấu hình cô lập session/CSRF/cache/log, và phân biệt hết phiên API opt-in với redirect HTML. Sinh URL qua Router cho module HRM và rà lại các URI legacy có caller thật. |
| Authorization | OrmResolver và Policy riêng từng Table. PermissionService ưu tiên tài khoản active, ADMIN active, override Allow/Deny của user, role active rồi mặc định từ chối. | Giữ cùng thứ tự và cơ chế Starter, gồm bảo vệ tài khoản quản trị, kiểm tra quyền được phép ủy quyền/gán và quyền quản lý tài khoản. Cả hai tắt kiểm tra bắt buộc toàn request qua `requireAuthorizationCheck=false`, nên từng action phải authorize. Phạm vi bản ghi cần đặc tả riêng. |
| Users, Roles, Permissions | Login/logout, list/view/ghi Users, trạng thái/reset mật khẩu, gán role/quyền theo role và user. Users có trường `employee_id` phía schema và payload. Entity chặn mass assignment trường này nên phải kiểm tra đường lưu thực tế. Users cũ gọi authorize `view` nhưng Policy cũ thiếu `canView`. | Dùng Users/Roles/Permissions/PermissionService/CreateAdmin của Starter. Bổ sung liên kết Employees theo đặc tả được duyệt và kiểm tra persist/read trên DB test. Giữ hash/ẩn mật khẩu và các bảo vệ tài khoản. Đối chiếu quyền hữu hiệu sau map role/permission. |
| Backend CRUD và lỗi | `setJsonResponse` ở AppController, xử lý lỗi và HTTP method khác giữa module, bảng danh mục dùng trait, nhiều endpoint vừa trả trang vừa ghi. | AppController, BasePolicy/CrudTablePolicy, opt-in `ApiErrorMiddleware` sau Routing. Map hiện chỉ có 5 action JSON DemoCategories. Dùng `index/view/add/edit/delete` và giữ quyền đặc thù. DemoCategories có finder, projection, allowlist, PUT partial, khóa ghi edit/delete, xóa mềm, 409 trùng mã. [Chuẩn controller](../development/controller-standard.md) · [Lỗi API](../development/api-error-integration.md) |
| Frontend và paging | HrmFieldHelper, HrmForm, JqxCommon, grid-layout, tree-dropdown, modal hoặc trang riêng. Có module dùng URL tuyệt đối, global và render riêng. Attendances dùng jqx server paging `data,total`. | Dùng các element Common, FormSearch/FormCommon, GridLayout, CrudCommon, CrudUI, GridCommon.textCell, URL từ Router và CSRF qua Axios. Giữ phân trang server cho Attendances và kiểm tải các grid khác trước khi chọn client paging. Form nhiều tab và workflow dùng mẫu riêng trong phạm vi module. [Chuẩn UI](../development/crud-ui-pattern.md) |

Nguồn đối chiếu trực tiếp gồm [Application cũ](../../../hrm/src/Application.php), [Application Starter](../../src/Application.php), [PermissionService cũ](../../../hrm/src/Service/PermissionService.php), [PermissionService Starter](../../src/Service/PermissionService.php), [DemoCategories](../../src/Controller/DemoCategoriesController.php) và [layout Starter](../../templates/layout/default.php).

## Hồ sơ nhân sự và hợp đồng

### Employees

- `index/getList/view/add/edit/delete/getOptions`. List có projection, tìm theo mã/tên/điện thoại, lọc nhiều danh mục và hỗ trợ nhánh tổ chức qua `OrgStructureHierarchyService`. Kiểm tra scope danh sách, chi tiết, ghi và options cùng nhau. Chi tiết chuyển đổi sang projection theo quyền vì form và payload có thông tin cá nhân.
- Trang add/edit dùng một form tám tab gồm Tổng quan, Công việc & tổ chức, Liên hệ & địa chỉ, Giấy tờ & học vấn, Chấm công & lương, Bảo hiểm & sức khỏe, Quá trình công tác, Gia đình & hồ sơ khác. `HrmFieldHelper` sinh metadata, `employees.js` xử lý widgets, cây, địa chỉ phân cấp và lưu. `employees-profile.js` cập nhật phần tóm tắt/ảnh xem trước. Cần đối chiếu field, cách lưu ảnh thật và quyền xem theo vai trò trước khi chuyển.
- `EmployeeInputService` giao input với schema + Entity accessible, chặn field hệ thống, nhận scalar/null và đổi ID rỗng thành null. Controller bắt buộc mã/tên, kiểm tra trùng mã ở bản ghi `is_deleted=0`. Table dùng Validator và rules cho một số quan hệ. `EmployeeAddressValidator` kiểm cấp cha thật của cả địa chỉ tạm trú và thường trú trên dữ liệu ghép khi sửa một phần. Lưu transaction và audit `date_create/date_update` và áp dụng xóa mềm. Cần chốt quy tắc mã trùng với dòng đã xóa, giá trị null legacy, phạm vi của quản lý trực tiếp/cấp trên, và hành vi khi hồ sơ đang được tài khoản, hợp đồng hoặc lịch công tham chiếu.
- Phân biệt field liên kết hiện tại trên Employees với `WorkHistories.date_effective` và `AttGrades.date_effective` được dùng trong tính công. Tab Quá trình công tác chứa mốc thử việc, nghỉ việc, bàn giao và trạng thái hồ sơ. Lưu form chỉ ghi Employees. Cần xác nhận nguồn sinh WorkHistories/AttGrades và luồng điều chuyển theo hiệu lực.

Nguồn [EmployeesController](../../../hrm/src/Controller/EmployeesController.php) · [EmployeesTable](../../../hrm/src/Model/Table/EmployeesTable.php) · [Employee](../../../hrm/src/Model/Entity/Employee.php) · [EmployeeInputService](../../../hrm/src/Service/EmployeeInputService.php) · [EmployeeAddressValidator](../../../hrm/src/Service/EmployeeAddressValidator.php) · [Form](../../../hrm/templates/element/Employees/form.php).

### Contracts và AppendixContracts

- Contracts có list, view JSON, add/edit page và API, details, options, xóa mềm. Kiểm tra số hợp đồng ở bản ghi `is_deleted=0`, ngày bắt đầu/kết thúc, nhân viên, loại hợp đồng, lịch sử theo đúng nhân viên, bậc theo đúng ngạch. Hợp đồng có các khoản lương, bảo hiểm, phụ cấp và tiền tệ đã lưu. Công thức tiền lương thuộc phase sau.
- Phụ lục quản lý từ Contracts, dùng quyền riêng `appendix_contracts.*`. Khi thêm lấy nhân viên từ hợp đồng và mặc định lịch sử nếu có, khi sửa giữ cha cố định. Kiểm lại cha còn hiệu lực bằng `exists()` trong transaction, chưa thấy khóa cha ở phép kiểm này. Xóa hợp đồng trả 409 nếu còn phụ lục `is_deleted=0`. Kiểm thử cạnh tranh tạo phụ lục/xóa cha và chốt cách hai luồng phối hợp khóa.
- `ContractInputService` lọc từ schema/Entity với danh sách field chặn. Giữ validation liên bảng trong Table hoặc Service thích hợp và chốt cách phân biệt null với không gửi khi PUT. `contracts.js` dùng HrmForm và tải bậc lương/lịch sử theo cha. Lỗi ở hợp đồng options được ghi bên dưới. Chốt quyền đọc/ghi lương, phạm vi điều khoản, quan hệ nhân viên/người ký và trạng thái hồ sơ.

Nguồn [ContractsController](../../../hrm/src/Controller/ContractsController.php) · [AppendixContractsController](../../../hrm/src/Controller/AppendixContractsController.php) · [ContractInputService](../../../hrm/src/Service/ContractInputService.php) · [contracts.js](../../../hrm/webroot/js/modules/contracts.js).

## Nghỉ phép, tăng ca, ca và lịch

| Module | Logic xác minh từ source | Điểm phải giữ hoặc xác nhận khi chuyển |
| --- | --- | --- |
| LeaveDays | CRUD, options, lọc theo ngày bắt đầu và thông tin đơn, mềm xóa. Kiểm nhân viên/loại nghỉ và khoảng bắt đầu–kết thúc. Có ngày thông báo, phản hồi, hạng mục hồ sơ bảo hiểm và cờ thai sản. Phân tích/tính công lấy `Approved`. | Giữ `Full/FirstHalfShift/LastHalfShift/MiddleShift`, `remove_holiday`, `company_rate`, thời gian qua ngày và cách đọc đơn lịch sử. CRUD có nhận `status`, chưa thấy action phê duyệt độc lập. Xác nhận quyền đổi trạng thái, số dư, chồng đơn và rule bán ca. |
| Overtimes | CRUD và options nạp vào index. Kiểm nhân viên/ca, cặp loại–giờ đăng ký 1–4, tham chiếu loại OT/ca. Có `approved_hours`, `work_date`, các trường nghiệp vụ và soft delete. | Giữ phân bổ giờ duyệt theo thứ tự 1–4 và so thời điểm `work_date` đầy đủ trong engine. Xác nhận được phép thay đổi trạng thái/giờ duyệt, phạm vi khi sửa dòng cũ có danh mục đã xóa, và quan hệ giữa giờ đăng ký với giờ thiết bị. |
| Shifts | AttendanceCatalogCrudTrait + AttendanceCatalogConfig/Service điều khiển form, options và validation. Ca có giờ vào/ra, break, đêm, `work_hours/paid_hours`, cửa sổ trước/sau. Service kiểm tham chiếu khi xóa mềm. | Giữ hình thức lưu giờ, điều kiện ghép ca qua đêm, ngày quy chiếu, giá trị null và độ chính xác. Xác nhận tác động lịch sử khi sửa định nghĩa ca đã sử dụng. |
| Rosters và OrgRosters | Lịch cá nhân có ngày bắt đầu/kết thúc, `Off/Switch/Daily`, 7 ô ca. Lịch đơn vị có ngày hiệu lực và 14 ô ca hai phiên tuần. Cùng dùng AttendanceCatalog. Kiểm trùng tổ hợp lịch cá nhân, ngày hiệu lực của tổ chức và quan hệ ca. | Giữ thứ tự ưu tiên từ `AttendanceLegacyRoster`, kiểm lịch chồng khoảng, tie cùng ngày, lịch Off và tuần chuyển năm. |
| AttGradeTypes và AttGrades | Kiểu phương thức có kỳ công/phép/OT, công thức, tracking/counting và mã nghỉ tự động. AttGrades gán kiểu theo ngày hiệu lực/nhân viên, kiểm trùng cặp nhân viên và ngày hiệu lực. | Khóa baseline kiểu đang dùng và danh mục ký hiệu. Kiểm riêng cách chọn grade theo từng ngày và theo kỳ trước khi thay truy vấn. |

Nguồn [LeaveDays](../../../hrm/src/Controller/LeaveDaysController.php) · [Overtimes](../../../hrm/src/Controller/OvertimesController.php) · [AttendanceCatalogService](../../../hrm/src/Service/AttendanceCatalogService.php) · [AttendanceCatalogConfig](../../../hrm/src/Service/AttendanceCatalogConfig.php) · [attendance-catalog.js](../../../hrm/webroot/js/modules/attendance-catalog.js).

## Hai bước chấm công

### 1. Phân tích AttendanceLogs thành Workdays

`AttendancesController::analyseWorkdays` hoặc `AnalyseWorkdaysCommand` gọi `WorkdayAnalysisService::analyse`. Service duyệt tháng lịch, chia lô 100 và đọc log theo `employee_id,time_log` từ đầu tháng đến trước mốc đầu tháng kế tiếp cộng một ngày. Đầu vào gồm lịch sử công tác, lịch cá nhân/đơn vị, ca, phương thức theo ngày, nghỉ/công tác `Approved`, ngày lễ, thai kỳ và thai sản. Phân tích `is_deleted=0 OR NULL` nếu bảng có cột. Ngày ngoài thời gian lao động và ngày có Workday Manual được bỏ qua khi dựng kết quả.

- Lịch cá nhân hiệu lực được ưu tiên. Có `Off` thì nghỉ, kế đến `Switch` rồi `Daily` có ca cho thứ đang xét. Có lịch cá nhân nhưng thiếu ca thì trả rỗng. Trường hợp không có lịch cá nhân dùng WorkHistory và OrgRoster hiệu lực gần nhất với ô tuần lẻ/chẵn. PHP mặc định tuần ISO. Quy tắc extension C# cần bằng chứng.
- `getShiftTimes` dịch mốc ra ca sang hôm sau nếu giờ kết thúc nhỏ hơn hoặc bằng giờ bắt đầu. Dịch break/đêm theo mốc ca và dùng hai mốc break trùng ở giữa ca khi thiếu giờ nghỉ. `AttendanceLegacyWorkday` lấy first/last trong cửa sổ trước–sau ca, xử lý một log, `NoInOut`, thiếu quẹt, phép toàn/nửa/giữa ca, thai kỳ, rounding LateMin/EarlyMin, ngoài giờ và phần đêm/lễ/cuối tuần. Ngày không lịch vẫn có Weekend/Holiday và nhánh dò log không xếp ca.
- Chế độ ghi xóa mềm Workdays `Machine` trong tháng và tạo lại kết quả ở transaction riêng từng nhân viên. Manual được giữ. Chế độ preview đọc và tính nhưng bỏ qua đoạn lưu. Hiện chưa thấy khóa Employees trong transaction phân tích tương đương bước tính công. Cần kiểm đua với sửa tay/tính lại. Cờ `HRM.dutyAnalysisEnabled` mặc định false, khi bật chỉ bổ sung thống kê trực/nghỉ, và giá trị cờ gán vào `result` trước khi mảng bị khởi tạo lại.

Nguồn [WorkdayAnalysisService](../../../hrm/src/Service/WorkdayAnalysisService.php) · [AttendanceLegacyWorkday](../../../hrm/src/Service/AttendanceLegacyWorkday.php) · [AttendanceLegacyRoster](../../../hrm/src/Service/AttendanceLegacyRoster.php).

### 2. Tính Workdays thành Attendances và AttendanceItems

Tên class thực tế là `AttendanceCalculationService`. `AttendancesController::calculate` và `CalculateAttendancesCommand` gọi cùng service. Tính theo lô 100. Chế độ tất cả còn lọc ngày nghỉ việc khi có cột `date_quit`. Service chọn phương thức theo lịch sử hiệu lực và điểm cuối kỳ, dựng ba khoảng attendance/leave/overtime. Thiếu cấu hình ngày thì dùng tháng/kỳ công theo hợp đồng cũ. Kỳ vắt tháng áp dụng quy tắc clamp cuối tháng như nhánh PHP mô phỏng C#. Chỉ tổng hợp Workdays trong kỳ. Nếu hoàn toàn thiếu và grade là `NoInOut` thì có thể dựng tạm từ lịch. `work_history_id` lấy bản ghi hiệu lực gần nhất đến cuối kỳ.

- Engine sắp theo `work_date,id`, giữ giá trị null và số 0 theo từng field. Giờ ca mặc định 8 khi không có ca, giờ trả công dùng `paid_hours` hoặc `work_hours` theo nhánh. Tính đêm và phần qua ngày theo mốc ca đã resolve, nghỉ giữa ca và ngày kế tiếp. Phân loại ngày lễ dùng bản ghi có mốc `00:00:00`. Biến `CountHoliday` đếm các dòng holiday trong kỳ, cần ca thử trùng ngày và giờ khác nửa đêm.
- Thứ tự phép tự động là thiếu quẹt → công tác → lễ → thai sản, theo các điều kiện chặn và quyền ghi đè cụ thể. Tính phép toàn/nửa/giữa ca, trừ break nếu áp dụng, tách có lương theo `company_rate > 0`. Giới hạn bucket phép là 3 chi tiết/6 tháng, OT là 4 chi tiết/8 tháng. OT dùng đúng timestamp WorkDate và số giờ `Approved`, phân bổ từ ô 1 đến 4. Khi vượt bucket hoặc giờ dương nhưng thiếu ID loại hợp lệ, PHP báo lỗi theo nhân viên. Comment nguồn mô tả C# bỏ nhóm vượt, cần kết quả gốc để xác nhận khác biệt.
- `Addition` cộng `work_paid_hours / paid_hours` theo dòng. `Subtraction` lấy công chuẩn trừ phần phép không lương theo giờ ca. `work_paid_hours` vẫn được tính ở Workday thiếu IN/OUT. Giữ điều kiện cộng `real_work_day` theo dòng, clamp các giờ theo engine và sự khác nhau giữa giờ thực, giờ trả, làm đêm, cuối tuần, ngày lễ.
- `AttendanceLegacyFormula` thực thi số học, ngoặc, biến được cung cấp theo ngữ cảnh (`CountDay/CountHoliday/CountSat/CountSun`, `LateMin/EarlyMin/NightShiftMin` ở các caller phù hợp). Công thức thực tế được ưu tiên hơn comment đầu Engine đã cũ về rounding đêm. Hàm/cú pháp ngoài tập parser hiện tại báo lỗi. Cần danh sách biểu thức đã dùng và kết quả tham chiếu.
- `HRM.dutyCreditEnabled` mặc định false. Khi bật, DutyAdjustmentService tính chênh lệch công theo `rest_date`, xác minh lại nguồn đã duyệt và ghi snapshot cùng transaction. DutyCreditEngine kiểm trường hợp xung đột nghỉ/công tác/OT/ca và rule theo policy, loại nghỉ, phần ca làm. Giữ chi tiết gốc và kiểm riêng header, điều chỉnh cùng lịch sử snapshot.
- Khi ghi, khóa dòng Employees, xóa mềm Attendances cũ theo nhân viên/tháng và AttendanceItems theo IDs cũ rồi lưu header + items + snapshot. Lỗi rollback theo nhân viên, kết quả có trạng thái success/skipped. `process_id` trong response khởi tạo null. Header chỉnh tay là một luồng riêng trong Controller. Cần xác nhận cách bảo vệ bảng công đã sửa/chốt khi tính lại.
- UI có preview, chọn cá nhân hoặc tất cả, kết quả theo nhân viên và server paging. Cả hai action POST dùng `attendances.calculate` và mặc định preview khi vắng field. API giới hạn danh sách chọn tối đa 100, tất cả được chia lô. Cần ghi nhận và kiểm tra cách API phân biệt preview malformed với yêu cầu ghi khi chuyển. Chữ ký preview phía JS là điều kiện UI. Kiểm server/API riêng nếu nghiệp vụ đòi chứng minh preview vẫn còn hiệu lực. Không coi phản hồi HTTP thành công là mọi nhân viên đã xử lý.

Nguồn [AttendanceCalculationService](../../../hrm/src/Service/AttendanceCalculationService.php) · [AttendanceLegacyEngine](../../../hrm/src/Service/AttendanceLegacyEngine.php) · [Grade](../../../hrm/src/Service/AttendanceLegacyGrade.php) · [Period](../../../hrm/src/Service/AttendanceLegacyPeriod.php) · [Formula](../../../hrm/src/Service/AttendanceLegacyFormula.php) · [DutyAdjustmentService](../../../hrm/src/Service/DutyAdjustmentService.php) · [DutyCreditEngine](../../../hrm/src/Service/DutyCreditEngine.php) · [AttendancesController](../../../hrm/src/Controller/AttendancesController.php) · [attendances.js](../../../hrm/webroot/js/modules/attendances.js).

### AttendanceLogs, CLI và tích hợp thiết bị

| Thành phần | Bằng chứng |
| --- | --- |
| AttendanceLogs | Table/Entity/fixture với `employee_id,card_code,machine_no,location,time_log,log_type,status_type,miss_scan_reason_id`, audit và soft delete. ORM liên kết Employees. Reader dựa vào `employee_id,time_log` và điều kiện soft delete, trong khi các field thiết bị/thẻ chưa được dùng để nhận dạng nhân viên tại bước phân tích. Chưa thấy UI, Controller/Policy riêng, writer hoặc DDL nghiệp vụ cho log. |
| `analyse_workdays` | Tháng bắt buộc, `--user-id` dương bắt buộc, tùy chọn `--employee-id` dương và `--preview`. Mặc định bỏ preview là ghi Workdays. In chi tiết/tổng hợp, exit lỗi khi có skipped. |
| `calculate_attendances` | Cùng giao diện CLI, mặc định bỏ preview là ghi bảng công. Kiểm ID numeric dương, chưa thấy kiểm quyền web/action trong CLI. |
| Đồng bộ nguồn ngoài | Theo cây hiện tại và lịch sử file `src/Command` trong các ref Git cục bộ, chỉ có hai command trên và `CreateAdminCommand` (`create_admin`). `syncSnapshots` ghi điều chỉnh nội bộ. Cần xác nhận repo/host tích hợp, kết nối, lịch chạy, khóa chống trùng, mapping thiết bị/thẻ–nhân viên, timezone, checkpoint và chính sách retry trước khi lập kế hoạch bật. |

Nguồn [AttendanceLogsTable](../../../hrm/src/Model/Table/AttendanceLogsTable.php) · [AttendanceLog](../../../hrm/src/Model/Entity/AttendanceLog.php) · [AnalyseWorkdaysCommand](../../../hrm/src/Command/AnalyseWorkdaysCommand.php) · [CalculateAttendancesCommand](../../../hrm/src/Command/CalculateAttendancesCommand.php).

## OptionService và API danh mục

- Service có allowlist alias và tên hiển thị, đọc danh sách bảng từ metadata của connection mặc định trong mỗi instance. Khi bảng/field hiển thị thiếu có nhánh rỗng/fallback `name` hoặc `code`. Lọc active và ẩn deleted khi cột tồn tại. Sắp tên rồi ID. Dữ liệu `id/name/code/parent_id`, nhãn ghép mã–tên hoặc `#id`. GetLists loại trùng key. Parent map hiện có provinces→country, districts→province, wards→district, job_titles→position, org_structures→parent, educations→graduation.
- `OptionsController::index` GET giới hạn type ở service nhưng gọi `skipAuthorization()`. Authentication và quyền từng danh mục cần đánh giá riêng. `Employees::getOptions` có quyền Employees, chế độ batch tối đa 40 type từ allowlist chung của Service hoặc parent với địa chỉ. Contracts, Rewards, Disciplines và các trait có đường options riêng. LeaveDays có options riêng, Overtimes nạp vào trang. Giữ cấu trúc và các caller thực tế khi quyết định route đích.
- Có chênh lệch hợp đồng giữa Controller và Service. Contracts yêu cầu parent cho `salary_rank_details` và `work_histories`, JS gọi cả hai, nhưng hai loại vắng trong parent map của OptionService nên service từ chối. Khi bảng hoặc tên hiển thị thiếu có thể trả rỗng sớm. Khi có schema, xác nhận `salary_rank_id` và `employee_id` rồi nghiệm thu từng endpoint. Tránh coi danh mục bắt buộc rỗng là cấu hình hợp lệ.
- `Departments/Companies/Currencies` có alias nhưng thiếu Table/Entity tùy biến trong snapshot. Bằng chứng về sự tồn tại/field của các bảng này cần DDL độc lập. Scope option nhân viên/danh mục nhạy cảm, danh mục inactive cần hiện lại khi sửa lịch sử, phân trang và cache phải có quy tắc theo consumer.

Nguồn [OptionService](../../../hrm/src/Service/OptionService.php) · [OptionsController](../../../hrm/src/Controller/OptionsController.php) · [Employees options](../../../hrm/src/Controller/EmployeesController.php) · [Contracts options](../../../hrm/src/Controller/ContractsController.php).

## Quyết định chuyển đổi

| Cách xử lý | Thành phần |
| --- | --- |
| Dùng baseline đích | Core Starter, Middleware/API Error, layout/Common/element, DemoCategories tham chiếu và CreateAdmin của Starter. |
| Ứng viên giữ nguyên mã trong lần port đầu | Sáu class `AttendanceLegacy{Engine,Formula,Grade,Period,Roster,Workday}` trên cùng hợp đồng mảng và timezone, `DutyCreditEngine` với fixture riêng, cùng các quy tắc thuần đầu vào đã được đối chiếu. Đây là đề xuất có điều kiện qua kiểm hồi quy, vì nguồn C# và kết quả chuẩn chưa được giao. |
| Chuyển logic, refactor tích hợp | Controllers/Policies/allowlist, Table/Entity theo schema thật, OptionService và API, templates/JS/CSS, attachment, binding phân quyền, batch API/CLI, truy vấn và ghi transaction trong hai service chấm công, Duty snapshots. Giữ trật tự và kết quả của thuật toán khi thay tích hợp. |
| Cần bổ sung bằng chứng hoặc đặc tả | DDL nghiệp vụ, nguồn nhập log, workflow duyệt nghỉ/OT, WorkHistories, công thức C# chưa xác minh, chính sách chốt công, các model thiếu màn hình, phạm vi tiền lương. |

Danh mục đầy đủ ở [module-inventory.md](module-inventory.md), schema ở [database-comparison.md](database-comparison.md), và các quyết định cần duyệt ở [migration-plan.md](migration-plan.md).

## Bổ sung Phase 1 ngày 02/12/2026

Kiểm kê 82 mục nghiệp vụ và hỗ trợ theo định nghĩa trong registry. Tìm được 113 template trên 43 module có trang, gồm 70 template action con và lịch trực. Ba trait và renderer dùng chung vẫn mở các URL module V1 độc lập. Các khoảng trống đã xác minh gồm Dashboard scaffold, Contracts/details thiếu template, Options thiếu hai khóa lọc theo cha và Users/view thiếu action Policy. [Module](module-inventory.md#kiểm-kê-chi-tiết-và-số-lượng) · [Màn hình](screen-inventory.md) · [Mapping V2](screen-mapping.md)

Bổ sung phân tích tám tab Employees, Master–Detail Contracts, Duty workflow và hồi quy hai bước chấm công. Kiểm source ở config không nhạy cảm, routes/menu, Controller/Concern, Table/Entity, Policy, Service/Command, template/element, JS/CSS module, data/resources và tests. DDL nghiệp vụ vẫn cần schema-only, chưa có nguồn ghi log hoặc fixture chuẩn chứng minh parity C#. [Nghiệp vụ](../business/business-overview.md) · [Bằng chứng schema](database-schema-evidence.md) · [Quyền](permission-mapping.md) · [Tiến độ](migration-progress.md)
