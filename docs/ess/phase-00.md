# ESS 00 — Kiến trúc và nghiệp vụ HRM V2

31/12/2026 · Nền Git `b8f710f` · **Đã review, chờ duyệt thiết kế**. Phạm vi là tài liệu. Đối chiếu source đang mở, schema tham chiếu và các tài liệu nghiệp vụ. Chưa kiểm tra database vận hành, chưa thực thi SQL, chưa cấp quyền hoặc mở Portal. Các tên ESS bên dưới là đề xuất.

[Roadmap và tiêu chí nghiệm thu](roadmap.md) · [SQL dự thảo](schema-proposal.sql) · [Bối cảnh](../handover/ai-project-context.md) · [Roadmap HRM](../handover/development-roadmap.md) · [Schema tham chiếu](../migration/database-schema-evidence.md)

## 1. Quyết định kiến trúc

Dùng cùng ứng dụng CakePHP, database, session, CSRF và đăng nhập hiện tại. Tách không gian cá nhân ở `/portal`, quản lý ở `/portal/team`. Tách quyền thao tác, phạm vi dòng và danh sách trường được trả. Giữ nguyên các màn hình quản trị và các bộ tính công, phép, lương.

| Tầng dự kiến | Trách nhiệm |
| --- | --- |
| `config/routes.php`, `config/api.php` | Prefix Portal, route rõ method, action JSON opt-in theo controller/action thực tế. Kiểm tra trùng tên controller với quản trị trước khi đăng ký. |
| `src/Controller/Portal/` | Kế thừa AppController, xác thực, authorize từng action, kiểm tra input, trả trang hoặc JSON. Dùng tên controller riêng như MyProfile, MyAttendance, TeamApprovals. |
| `src/Policy/`, `src/Service/Portal/` | Policy theo OrmResolver và BasePolicy. PortalIdentity xác định nhân viên, TeamScope giới hạn tập phụ trách. Các dịch vụ đọc chỉ nhận phạm vi đã kiểm tra. Dùng finder, validator, service nghiệp vụ hiện có. |
| `templates/layout/portal.php`, `templates/Portal/`, `config/portal_menu.php` | Layout riêng dùng chung nhận diện và component. Menu lọc theo quyền, liên kết chuyển workspace chỉ hiện khi đủ điều kiện. |
| `webroot/js/modules/portal/`, `webroot/css/portal/` | Mobile trước, Axios chung, CSRF, HttpProgress, định dạng ngày, trạng thái tải, rỗng và lỗi theo từng khối. CSS trong phạm vi Portal. |

Luồng đọc là identity → tài khoản đang hoạt động → nhân viên hợp lệ → quyền action → truy vấn trong phạm vi → projection tối thiểu → response. Dùng `currentUserId()` cho actor, `setJsonResponse()` cho JSON. Kiểm tra lại ở mọi endpoint, kể cả lookup, dữ liệu tổng, chi tiết, in và tải. Cấu hình Authorization hiện để `requireAuthorizationCheck=false` nên cần test từng action. Không cấp quyền quản trị để dùng Portal.

[Application](../../src/Application.php) · [AppController](../../src/Controller/AppController.php) · [API middleware](../../src/Middleware/ApiErrorMiddleware.php) · [Layout hiện tại](../../templates/layout/default.php)

### Menu đề xuất

| Nhóm | URL | Điều kiện hiển thị |
| --- | --- | --- |
| Tổng quan | /portal | Tài khoản đủ điều kiện và quyền truy cập |
| Cá nhân | /portal/profile, /portal/contracts | Quyền hồ sơ, hợp đồng riêng |
| Thời gian làm việc | /portal/attendance, /portal/duties, /portal/leave-balance | Quyền công, trực, phép tương ứng |
| Đăng ký của tôi | /portal/requests | Quyền xem đơn. Nút tạo theo từng loại |
| Phiếu lương | /portal/payslips | Quyền cá nhân và cổng công bố được mở |
| Quản lý | /portal/team, /portal/team/approvals, /portal/team/attendance, /portal/team/duties | Quyền quản lý từng mục và phạm vi hợp lệ |
| Xử lý nhân sự | /portal/processing | HR được phân công áp dụng hoặc chuyển đơn |
| Công bố phiếu | /portal/publications | Payroll Officer được giao công bố hoặc thu hồi |
| Thông báo | /portal/notifications | Quyền nhận thông báo |

Giữ `/users/login`, logout POST. Sau login ưu tiên đích nội bộ đã kiểm quyền. Nếu chỉ có ESS thì chuyển đến Portal, nếu có cả hai thì giữ đích quản trị hiện tại và cho phép chuyển qua lại. Xác minh quyền mỗi lần chuyển, không dùng biến workspace trong session để nâng quyền. Các mục chưa triển khai phải ẩn.

## 2. Tài khoản và hồ sơ

| Nguồn | Hiện trạng |
| --- | --- |
| users | 10 cột gồm id BIGINT UNSIGNED, employee_id BIGINT UNSIGNED nullable, username, password, email, full_name, is_active, last_login, created, modified. Khóa duy nhất username, email và uq_users_employee. |
| employees | PK id INT có dấu. Hồ sơ có mã, định danh, tổ chức, công việc, liên hệ, giấy tờ, bảo hiểm, ngày vào/nghỉ, quản lý, dữ liệu chấm công/lương, audit, is_deleted. Có hasOne Users qua employee_id. |
| Quan hệ | Mỗi user có 0 hoặc 1 nhân viên. Mỗi nhân viên tối đa 1 tài khoản theo index tham chiếu. Nhiều tài khoản không liên kết được phép có NULL. Kiểm tra lại index và dữ liệu mồ côi trước khi mở. |
| Tạo tài khoản | UsersController::saveUser kiểm vai trò, username, tên, email, mật khẩu tối thiểu 12 ký tự khi tạo. Entity hash mật khẩu, user mới active, lưu user_roles trong giao dịch. Allowlist hiện không nhận employee_id. |
| Xác thực | Form dùng finder active. ActiveSessionAuthenticator kiểm tra lại user còn hoạt động và xóa session khi không còn hợp lệ. Việc này chưa xác nhận quan hệ nhân viên ở mỗi request. |

[Users](../../src/Controller/UsersController.php) · [UsersTable](../../src/Model/Table/UsersTable.php) · [User](../../src/Model/Entity/User.php) · [EmployeesTable](../../src/Model/Table/EmployeesTable.php) · [Session](../../src/Authenticator/ActiveSessionAuthenticator.php)

**Đề xuất ít thay đổi nhất** là giữ `users.employee_id`. Từ identity lấy user ID, đọc lại trên kết nối ghi với `users.is_active=1`, nối với `employees.id=users.employee_id`, áp dụng `Employees.findVisible` và điều kiện thời gian. Kiểm tra ID dương đúng miền của employees.id. Không khớp, thiếu liên kết, hồ sơ xóa hoặc không đủ điều kiện thì từ chối. Bỏ qua dữ liệu employee_id trong session cũ. API cá nhân từ chối tham số đổi chủ, kể cả trường lồng, header và payload nhiều ID.

Tạo hoặc gán tài khoản qua thao tác riêng của quản trị được duyệt. Kiểm tra danh tính bằng hồ sơ HR, khóa user và nhân viên, kiểm tra duy nhất, ghi actor và thời điểm, thu hồi phiên khi đổi liên kết. Không tự ghép theo email, tên, mã hoặc mật khẩu cũ trên hồ sơ. Cần phê duyệt quy trình gán, gỡ, tái tuyển và nhật ký trước khi thêm writer. Dùng liên kết hợp lệ sẵn có cho pilot.

Đề xuất mở từ ngày vào làm, dừng ESS từ đầu ngày `date_quit` theo Asia/Ho_Chi_Minh. Thiếu ngày vào làm hoặc trạng thái mâu thuẫn chuyển HR xác minh. `status` là chuỗi, chưa có enum vòng đời được xác nhận. Không dùng ngày xin nghỉ thay ngày nghỉ. HR thông báo quản trị khóa tài khoản nhân viên nghỉ việc qua `changeStatus`, thu hồi quyền và phiên, giữ liên kết để đối soát. Với tài khoản kiêm nhiệm, rà soát quyền quản trị riêng. Chưa mở truy cập cựu nhân viên.

## 3. Quyền và phạm vi

PermissionService kiểm tra tài khoản active, ADMIN active, quyền riêng user Allow/Deny, quyền từ role active, cuối cùng từ chối. ADMIN đi trước Deny. RolePermissions và UserPermissions dùng khóa ghép, user_permissions có is_allowed. BasePolicy lấy user ID từ identity, CrudTablePolicy tách quyền xem/tạo/sửa/xóa. Sidebar lọc quyền qua PermissionService. Các quyền này chưa tự giới hạn đối tượng.

[PermissionService](../../src/Service/PermissionService.php) · [BasePolicy](../../src/Policy/BasePolicy.php) · [CrudTablePolicy](../../src/Policy/CrudTablePolicy.php) · [PermissionsController](../../src/Controller/PermissionsController.php) · [Sidebar](../../templates/element/admin/sidebar.php)

### Ma trận quyền đề xuất

Dấu ✓ là đề xuất cấp theo vai trò, dấu – là không cấp theo vai trò. Nhân viên kiêm nhiệm nhận thêm quyền cá nhân riêng. Tất cả mã dưới đây là dự thảo.

| Mã quyền | Employee | Manager | HR | Payroll Officer | System Administrator |
| --- | --- | --- | --- | --- | --- |
| portal.access, portal.profile.view | ✓ | Cá nhân | Cá nhân | Cá nhân | Cá nhân |
| portal.profile.edit_contact | Sau duyệt | – | – | – | – |
| portal.contracts.view, portal.attendance.view, portal.duties.view, portal.leave_balance.view | ✓ | Cá nhân | Cá nhân | Cá nhân | Cá nhân |
| portal.requests.view, portal.requests.cancel | ✓ | Cá nhân | Cá nhân | Cá nhân | Cá nhân |
| portal.requests.leave.create, portal.requests.overtime.create, portal.requests.attendance.create | Theo loại | Cá nhân | Cá nhân | Cá nhân | Cá nhân |
| portal.team.view, portal.team.attendance.view, portal.team.duties.view | – | ✓ | – | – | – |
| portal.approvals.leave, portal.approvals.overtime, portal.approvals.attendance | – | Theo loại | – | – | – |
| portal.requests.apply, portal.requests.reassign | – | – | Theo nhiệm vụ | – | – |
| portal.payslips.view, portal.payslips.download | Sau ESS 07 | Cá nhân | Cá nhân | Cá nhân | Cá nhân |
| portal.payslips.publish, portal.payslips.revoke | – | – | – | Theo nhiệm vụ | – |
| portal.notifications.view | ✓ | Cá nhân | Cá nhân | Cá nhân | Cá nhân |
| portal.accounts.link | – | – | – | – | Theo nhiệm vụ |

Quyền “Cá nhân” yêu cầu vai trò Employee và liên kết hợp lệ. Quyền xem phiếu cá nhân cần được cấp riêng trước khi cấp quyền tải. Quyền duyệt theo loại bao gồm xem đơn được giao và quyết định. HR chỉ thấy đơn được giao xử lý, Payroll Officer chỉ thấy kỳ được giao công bố. Chưa xác nhận nguồn phân công cho hai nhóm này. Đề xuất dùng phạm vi đơn vị được cấp rõ ràng và kiểm tra theo kỳ. Nếu chưa có nguồn đáng tin cậy thì chưa mở các thao tác này.

**ADMIN** có quyền tổng quát trong Core. Đề xuất kiểm tra thêm điều kiện bắt buộc ở Portal cho mọi actor, gồm cả ADMIN. Không bỏ qua chủ sở hữu, người được giao, trạng thái công bố hoặc quy tắc cấm tự duyệt. Với thao tác đặc quyền như công bố, gán tài khoản và áp dụng đơn, cần quyền được cấp rõ ràng và kiểm tra phân nhiệm riêng. Phương án tối giản là dùng vai trò nghiệp vụ riêng, kiểm tra grant thực qua user_permissions hoặc role_permissions của role active ngoài ADMIN, có Deny thì chặn. Cần duyệt trước khi triển khai. Không sửa thứ tự quyền Core.

**MSS** dùng `work_histories.direct_supervisor_id` theo ngày, so với employee_id của quản lý. `senior_manager_id` là nguồn tiềm năng cho cấp hai, mặc định chưa mở. Profile cũng có hai trường này nhưng có thể khác lịch sử. Dùng WorkHistoryService::getActiveHistory và finder giao kỳ theo lô. Ngày hiệu lực và hết hạn bao gồm ngày cuối, ngày nghỉ loại khỏi phạm vi. Thiếu hoặc chồng lịch sử thì chặn đối tượng và báo HR. Không tự mở theo đơn vị, chức danh, cây cấp dưới hoặc quyền xuất báo cáo.

Danh sách đội chỉ gồm mã, tên, vị trí, đơn vị và lịch cần thiết. Kiểm tra quan hệ hiện tại và theo ngày dữ liệu. Chuyển quản lý thì người cũ mất quyền, người mới chỉ thấy phần được giao. Với kỳ có nhiều quản lý chỉ trả chi tiết ngày thuộc phạm vi, ẩn tổng tháng nếu không đủ cả kỳ. Đơn vắt qua hai phạm vi chuyển HR xử lý. Không cấp lương, hợp đồng, bảo hiểm, hồ sơ riêng hoặc lý do y tế cho manager. HR xử lý theo phân công riêng, không dùng quyền HR làm phạm vi mặc định cho MSS.

[WorkHistoryService](../../src/Service/WorkHistoryService.php) · [WorkHistoriesTable](../../src/Model/Table/WorkHistoriesTable.php) · [Phạm vi xuất Employees](../../src/Model/Table/EmployeesTable.php) · [Phạm vi lương](../../src/Service/Payroll/Provider/EmployeeProvider.php)

## 4. Hồ sơ và nguồn dữ liệu

| Nhóm | Đề xuất xem cá nhân | Ghi và giới hạn |
| --- | --- | --- |
| employees | Mã, tên, tên thường gọi, ngày sinh, giới tính, ngày vào làm, ngày hết thử việc, địa điểm, chức danh, vị trí, loại và nhóm nhân viên, đơn vị, tên quản lý | Chỉ đọc. Không nhận mã, cơ cấu, ngày hiệu lực, lương, trạng thái, nghỉ việc, phép, audit hay liên kết user |
| Liên hệ | Điện thoại, email công việc/cá nhân, địa chỉ của mình | Ban đầu chỉ đọc. Nếu duyệt cho tự sửa thì giới hạn mobile_phone, home_phone, private_email, temporary_address và các cấp địa chỉ tạm trú. Validate quan hệ địa chỉ, kiểm phiên bản, ghi audit. Không đổi email đăng nhập |
| work_histories | Mốc hiệu lực, đơn vị, vị trí và chức danh trước đây của mình | Chỉ đọc. Loại cấu hình lương/công, nhận xét nội bộ và lý do nghỉ |
| contracts, contract_types | Số, loại, ngày ký, hiệu lực, hết hạn, trạng thái đã lưu | Chỉ đọc. Không mở khoản tiền, file đính kèm hoặc mẫu in ở giai đoạn đầu |
| appendix_contracts, app_contract_types | Mã, loại, ngày hiệu lực và kết thúc. Kiểm tra cả hợp đồng cha và chủ sở hữu | Tên bảng thực tế là appendix_contracts. Không tự cộng thời hạn hoặc hiển thị nội dung lương |
| Bảo hiểm, phúc lợi | Mã BHXH che một phần, ngày đăng ký, tình trạng sổ, ngày tham gia công đoàn khi có dữ liệu | Không suy diễn quyền hưởng. Chưa xác nhận nguồn phúc lợi tổng hợp. Ẩn sức khỏe, người phụ thuộc, ngân hàng và hồ sơ của người khác |
| employee_document_requests, document_requests, employee_certificates, employee_qualifications | Tên giấy tờ, trạng thái is_submit, tên chứng chỉ, học vấn và ngày liên quan | Chỉ đọc. Không trả đường dẫn file, số định danh đầy đủ, dữ liệu người thân, mật khẩu, ghi chú nội bộ |

Không trả nguyên Entity hay gọi API quản trị từ Portal. `employees.view` và `contracts.view` có quyền rộng hơn nhu cầu cá nhân. Dịch vụ in hiện kiểm đơn vị và có thể chứa lương. Cần phép riêng, kiểm chủ sở hữu và nội dung trước khi mở PDF hoặc bản in.

[Employee](../../src/Model/Entity/Employee.php) · [Hồ sơ](../business/employee-profile.md) · [Giấy tờ](../../src/Controller/EmployeeDocumentRequestsController.php) · [Hợp đồng](../../src/Controller/ContractsController.php) · [In hợp đồng](../../src/Service/ContractPrintService.php) · [In phụ lục](../../src/Service/AppendixPrintService.php)

## 5. Công, trực và phép

| Nguồn | Cách sử dụng |
| --- | --- |
| attendance_logs | Lịch sử sự kiện time_log, log_type của chính mình, phân biệt nguồn thủ công và máy. Không suy diễn cặp giờ vào/ra từ log đầu/cuối. |
| rosters, org_rosters, shifts, work_histories | Lịch kế hoạch theo AttendanceLegacyRoster::getShifts và getShiftTimes. Ưu tiên lịch cá nhân, sau đó lịch đơn vị theo lịch sử và tuần. Giữ ca qua đêm, nhiều ca, ngày nghỉ. |
| workdays | Ngày công, ca, in_time/out_time, dữ liệu gốc và phút trễ/sớm. Dùng trạng thái thực tế và nguồn lưu, tách dữ liệu phân tích khỏi bảng công tháng. |
| attendances, attendance_items | Header tháng là nguồn chính thức của std_work_day, real_work_day, paid_work_day. Chi tiết theo attendance_id đã kiểm chủ sở hữu, ngày và ca. Không cộng lại phép, trực, ra trực, tăng ca hay công thức ngày. Trùng kỳ hoặc lịch sử sai thì chờ đối soát. |
| Báo cáo thiếu log, trễ/sớm | Tái sử dụng logic báo cáo theo ca và phương thức chấm công, ép tập ID cá nhân trước khi lấy dữ liệu. Phân biệt phút gốc và đã xử lý. Phần chưa phân tích không kết luận vi phạm. |
| employee_duties, duty_rests, duty_policies, duty_types | DutyEvidenceService đọc theo lô, có ngày liền kề khi qua kỳ. Lịch chính thức chỉ Approved. Các trạng thái khác chỉ hiển thị ở mục theo dõi. Ra trực liên kết trực đêm đã duyệt. |
| leave_budgets, leave_budget_details | LeaveBudgetReadService::list theo năm, tháng và đúng một nhân viên. Loại AnnualLeave, dùng remain, budget, used, tồn, hạn, calculated_at và state. Giữ số âm, NULL và 0. Không tự trừ đơn chờ hoặc gọi phân tích. |

[Workdays](../../src/Model/Table/WorkdaysTable.php) · [Attendances](../../src/Model/Table/AttendancesTable.php) · [Chi tiết](../../src/Model/Table/AttendanceItemsTable.php) · [Lịch](../../src/Service/AttendanceLegacyRoster.php) · [Thiếu log](../../src/Service/Report/AttendanceMissingLogsReportService.php) · [Trễ/sớm](../../src/Service/Report/AttendanceLateEarlyReportService.php) · [Trực](../../src/Service/DutyEvidenceService.php) · [Phép](../../src/Service/LeaveBudgetReadService.php)

Đối chiếu log cá nhân qua [AttendanceLogsTable](../../src/Model/Table/AttendanceLogsTable.php). Xem số phép theo tháng qua [LeaveBudgetReadService](../../src/Service/LeaveBudgetReadService.php). Bốn slot tăng ca trong chi tiết công là overtime_hours1 đến overtime_hours4. Khi dùng báo cáo để hiển thị, phải khóa tập nhân viên trên server và kiểm tra cả dữ liệu tổng hợp.

Chỉ yêu cầu bổ sung chấm công cho ngày/ca xác định, lý do và mốc đề nghị. HR đối soát với log, ca và kỳ đã tính. Không ghi từ Portal vào log, ngày công hoặc bảng công. Không mở check-in/out. Việc xử lý log thủ công và tính lại theo quy trình quản trị hiện có sau khi được phép. Không tự ghi đè dữ liệu máy.

## 6. Đăng ký, phê duyệt và lịch sử

| Nghiệp vụ | Hiện trạng | Cách tích hợp |
| --- | --- | --- |
| Nghỉ phép | LeaveDaysController CRUD quản trị, allowlist có status, current_approve_by, next_approve_by, phản hồi và lý do từ chối. Workday đọc Approved, phép năm đọc Approved thuộc AnnualLeave. | Đơn ESS riêng đến khi duyệt. Xác minh loại nghỉ, khoảng ngày, nửa ca, lịch, trùng đơn, phép và kỳ công. Hai ID người duyệt là nhân viên. |
| Tăng ca | OvertimesController CRUD, có bốn cặp loại và giờ, approved_hours, trường người duyệt. Tính công đọc Approved theo cửa sổ OT của grade và ngày công. | Kiểm giờ, ca, ngày nghiệp vụ, loại và số giờ được duyệt. Giữ timestamp chính xác. Không cho người lập gửi approved_hours. |
| Công tác | BusinessTripsController::approve và AttendanceInputService hỗ trợ duyệt riêng. Trạng thái trống, khoảng thực tế hợp lệ, actor có employee_id. | Tái sử dụng khi mở rộng, bổ sung kiểm tra giao người duyệt và cấm tự duyệt. Ban đầu chỉ xem chuyến của mình. |
| Trực, ra trực | DutyWorkflowService có submit, approve, reject, cancel, khóa nhân viên và cập nhật approved_by là user ID, approved_at. Tạo gợi ý ra trực khi phù hợp. | Dùng workflow hiện hữu nếu mở thao tác trực. Không tạo đơn trực song song. Cancel không nhận Approved. |
| Nghỉ bù | Ra trực có nghiệp vụ riêng. Chưa có bằng chứng về sổ nghỉ bù chung và quy đổi OT thành ngày nghỉ. | Chờ xác nhận danh mục, nguồn phát sinh, ngày hết hạn và quy tắc sử dụng. Không mặc định lấy ra trực làm số dư nghỉ bù. |

[LeaveDay](../../src/Model/Entity/LeaveDay.php) · [Overtime](../../src/Model/Entity/Overtime.php) · [Công tác](../../src/Model/Table/BusinessTripsTable.php) · [Duyệt trực](../../src/Service/DutyWorkflowService.php) · [Luồng công](../business/leave-overtime-attendance-dependencies.md)

Các trường người duyệt và audit hiện có không đủ dựng lịch sử chuyển trạng thái của đơn phép và OT. Đề xuất hai bảng `portal_requests`, `portal_request_events` cho ba loại đơn ban đầu. Không thêm bộ máy workflow động.

1. Người lập lưu Draft theo allowlist từng loại. Chủ đơn do server xác định. Gửi sang Pending khi xác định được đúng một quản lý trực tiếp có tài khoản active và quyền duyệt loại đó. Thiếu cấu hình thì giữ Draft, báo người lập và HR. Không tự duyệt.
2. Người được giao xem và quyết định Pending → Approved hoặc Rejected. Kiểm tra quan hệ, quyền, phiên bản và chủ đơn khi ghi. Cấm tự duyệt cả khi có quyền quản trị. Từ chối phải có lý do. Nếu đổi quản lý, HR phân công lại có lý do và lịch sử.
3. Chủ đơn được hủy Draft hoặc Pending. Sửa đơn bị từ chối bằng bản mới. Đơn đã duyệt cần xử lý điều chỉnh riêng theo kỳ công và quyết định HR. Không xóa lịch sử.
4. Approved là quyết định. HR kiểm tra lại nguồn và áp dụng thành Applied. Với phép/OT, dùng validation và quy tắc bảng hiện có, tạo một bản ghi Approved trong giao dịch cùng liên kết và event. Với bổ sung công, HR xác nhận bằng chứng xử lý thủ công, không sửa log tự động. Đơn chưa Applied không được coi là đã cập nhật công hoặc phép.
5. Khóa nhân viên và đơn theo thứ tự thống nhất, đọc lại dữ liệu trên kết nối ghi, kiểm tra xung đột và version. Ghi trạng thái, liên kết nguồn và sự kiện cùng giao dịch. Lỗi rollback toàn bộ. Gửi lại cùng khóa yêu cầu chỉ trả kết quả cũ nếu payload khớp. Hai người duyệt đồng thời chỉ một giao dịch thành công. Đơn áp dụng một lần.
6. Chỉ lưu dữ liệu cần thiết, ghi actor user ID và employee ID riêng. Hạn chế ghi lý do nhạy cảm. Màn hình lịch sử chỉ chiếu sự kiện trong phạm vi. Mọi thay đổi kỳ đã tính hoặc khóa cần quyết định vận hành riêng. Không tự kích hoạt tính lại.

## 7. Phiếu lương và điều kiện công bố

Nguồn là `payrolls`, `payroll_details`, `payroll_detail_items`, lịch sử `payroll_action_logs`, mẫu `payroll_tables`, `payroll_formulas` và `payslip_visibilities`. PayrollWorkflowService hỗ trợ Draft → Approved → Locked, thu hồi duyệt và mở khóa. PayslipService::listing chỉ trả định danh và trạng thái. slip đọc qua PayrollReportService và PayrollResultService. Bản khóa ghi “HR kiểm tra”, bản khác chỉ xem trước, `published=false`. Hiện có quyền `payslips.view`, `payslips.preview`, `payslips.print` cho quản trị, in hoặc tải HTML khi Locked. Chưa có công bố cá nhân hoặc quyền tải riêng cho ESS.

[Phiếu](../../src/Service/Payroll/PayslipService.php) · [Controller](../../src/Controller/PayrollReportsController.php) · [Policy](../../src/Policy/PayrollsTablePolicy.php) · [Lịch sử](../../src/Service/Payroll/PayrollActionHistory.php) · [Phase 09](../payroll/phase-09.md)

Cờ hiển thị của công thức phải bật. Nếu mẫu có dòng active thì cần cấu hình cho phép rõ ràng. Dòng trùng, giá trị không rõ, khác nhóm, khác mã/kiểu/công thức snapshot, thiếu kết quả hoặc thưởng riêng bị loại. Nếu mẫu không có dòng thì dùng cờ công thức. ESS đề xuất thêm chốt duyệt danh sách dòng trước công bố, không mở rộng theo thay đổi cấu hình sau đó. Không đưa nguồn tính, biểu thức hoặc snapshot nội bộ ra Portal.

**Chặn ESS 07** đến khi xử lý và kiểm thử lại P0/P1, đối chiếu schema, quyền, chính sách, kết quả HR và UAT trên bản sao được duyệt. Kết quả cô lập không chứng minh dữ liệu thực đã bị ảnh hưởng.

| Vấn đề Phase 10 | Điều kiện mở |
| --- | --- |
| P10-01 · P0 | Kiểm tra duy nhất theo người/tháng trước khi lọc ID, trạng thái hoặc phân trang. Chặn cả danh sách, xem, tải và công bố nếu trùng. |
| P10-02 · P1 | Đối soát nguồn thưởng lặp qua phép nhân, ABS, tham chiếu trung gian và thưởng chuyển kỳ. |
| P10-03 · P1 | Xác nhận tiền tệ từng khoản, chặn tổng khác đơn vị hoặc thiếu mã tiền. |
| P10-04 · P1 | Bảo toàn lịch sử công tác liên kết, kiểm chủ sở hữu và hiệu lực. Không mở rộng truy cập lịch sử đã xóa. |
| P10-05 · P1 | Đối soát cấu hình cộng trùng công, trực, phép và phụ cấp theo dữ liệu đã ghi nhận. |

[Danh sách vấn đề](../payroll/phase-10-findings.md) · [Báo cáo Phase 10](../payroll/phase-10.md)

Đề xuất `portal_payslip_publications` lưu một lần công bố theo mỗi phiên bản khóa, chỉ tham chiếu ID, kỳ, người, audit và dấu kết quả. Tách quyền công bố và thu hồi. Khi công bố, khóa nhân viên, xác minh bản Locked duy nhất, có snapshot, audit khóa mới nhất và đúng dấu kết quả, đúng danh sách dòng đã duyệt. Bản cũ thiếu bằng chứng bị chặn dù báo cáo HR có thể đọc.

Mỗi lần xem hoặc tải phải kiểm lại chủ sở hữu, quyền, trạng thái, revision và danh sách hiển thị. Chỉ trả giao của dòng đã công bố với dòng còn hợp lệ. Thay đổi mẫu, mất audit, đổi kết quả hoặc mở khóa làm phiếu cũ mất hiệu lực. Khóa lại cần công bố mới. Thu hồi ghi thời gian, actor và lý do, có hiệu lực với mọi lần đọc tiếp theo. Tệp đã tải về không thể thu hồi từ thiết bị. Không giữ tệp trong public, không gửi liên kết bỏ qua phiên, không tự tính lại lương. Đề xuất ưu tiên HTML có quyền tải riêng, PDF chờ duyệt định dạng và cách tạo.

## 8. Dashboard và thông báo

| Khối | Nguồn và quy tắc |
| --- | --- |
| Cá nhân | Projection của employees và lịch sử hiện hành. |
| Ca hôm nay | Bản ghi workdays theo ngày/ca, lịch kế hoạch từ roster nếu chưa phân tích, gắn nhãn nguồn. |
| Vào/ra | workdays.in_time/out_time theo ca, chi tiết tháng dùng attendance_items.first_time_in/last_time_out. Log máy hiển thị riêng. |
| Phép còn lại | leave_budget_details.remain đúng tháng, trạng thái và lần phân tích. Dữ liệu cũ nêu rõ cần đối soát. |
| Tăng ca tháng | Khoản đã tính từ các slot giờ OT ở attendance_items theo kỳ. Đơn Approved hiển thị riêng theo AttendanceOvertimeReportService. |
| Bảng công | attendances theo người và tháng, hiển thị công chuẩn, thực tế và hưởng lương đã lưu. |
| Lịch trực | employee_duties Approved từ hôm nay, ngày ra trực liên quan từ duty_rests. |
| Đăng ký gần đây | portal_requests của mình theo thời điểm cập nhật, trạng thái và loại. |
| Phiếu lương | Chỉ hiển thị kỳ đã công bố và còn hợp lệ. Không tải số tiền vào dashboard. |
| Thông báo | Sự kiện đơn và công bố theo người nhận. Chỉ hiển thị nội dung tối thiểu, mở chi tiết qua kiểm quyền mới. |

Chưa có lịch hoặc nguồn → “Chưa có dữ liệu”. Có lịch nhưng chưa có bảng công → “Chưa tính công”. Có kết quả số 0 → hiển thị 0 và đơn vị. Giá trị NULL để trống có giải thích. Không tự tạo dữ liệu minh họa. Nếu một nguồn lỗi, các khối khác vẫn hiển thị trong phạm vi riêng. Trước ESS 08 có thể lấy danh sách sự kiện trực tiếp. Chỉ cần bảng thông báo nếu lưu đã đọc hoặc có thông báo độc lập.

## 9. Kiểm soát truy cập và kiểm thử đề xuất

Từ chối mặc định. Mọi truy vấn bắt đầu từ phạm vi đã xác thực rồi mới lọc ID, tháng, trạng thái, sort, phân trang hoặc xuất. Kiểm tra liên kết cha–con, file, nhãn và tổng số. Không phân biệt bản ghi không tồn tại và ngoài phạm vi. Không đặt dữ liệu nhạy cảm trong URL, log, cache chia sẻ hoặc local storage. Dùng private, no-store cho trang và file. Tác vụ ghi yêu cầu CSRF, method rõ ràng, allowlist và kiểm tra lại sau khóa. [OWASP Authorization](https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html) · [OWASP IDOR](https://cheatsheetseries.owasp.org/cheatsheets/Insecure_Direct_Object_Reference_Prevention_Cheat_Sheet.html)

| Ca kiểm thử | Kỳ vọng |
| --- | --- |
| A truy cập hồ sơ, lịch sử, hợp đồng, phụ lục, công, phép, đơn, phiếu hoặc thông báo B | 404 cho đối tượng ngoài phạm vi. Không lộ tên, số tiền, số lượng hoặc file. |
| Đổi ID URL, query, payload, danh sách ID, gửi employee_id lồng hoặc thay parent ID | Từ chối trường ngoài allowlist. Không có truy vấn mở rộng khi danh sách ID rỗng. |
| API, PDF, Excel, bản in và đường dẫn cũ sau thu hồi | Kiểm quyền độc lập trên từng request. Chưa mở định dạng thì không có route. Không dùng file public hoặc URL cố định. |
| Manager cùng đơn vị nhưng không được giao, quản lý cũ, cấp cao chưa duyệt, thiếu lịch sử hoặc trùng mốc | Không có dòng ngoài phạm vi, kể cả lookup, dashboard, tổng tháng, export và drill-down. |
| Manager hoặc ADMIN tự duyệt, giả người duyệt, gửi status Approved, thay số giờ duyệt | Từ chối, không đổi đơn, dữ liệu nguồn hay audit quyết định. |
| Phiếu Draft, Approved, Locked chưa công bố, công bố hết hiệu lực, trùng kỳ, thiếu audit | Không hiện trong danh sách, dashboard hoặc tải. Không cho manager xem lương cấp dưới. |
| User bị khóa, hết hạn phiên, bỏ liên kết, nghỉ việc hoặc đổi vai trò khi đang mở trang | Kiểm tra lại trên request tiếp theo. API 401 khi mất xác thực, 403 khi thiếu quyền hoặc điều kiện Portal. |
| Xung đột version, phê duyệt đồng thời, lặp submit, lỗi giữa ghi nguồn và event | 409 khi xung đột, không tạo bản trùng, rollback cùng giao dịch. |
| Tài khoản chỉ ESS gọi trực tiếp API quản trị hoặc tài khoản kiêm nhiệm chuyển workspace | ESS không cấp quyền quản trị. Chuyển workspace không thay đổi phạm vi của endpoint. |

## 10. Database và điểm cần duyệt

Tái sử dụng Core, hồ sơ, danh mục, lịch sử, hợp đồng, chấm công, trực, phép, lương và audit đã nêu. Chưa thấy bảng đăng ký chung, lịch sử ESS, thông báo cá nhân hoặc công bố phiếu trong các nguồn đã rà. Không cần bảng liên kết user mới, bảng số dư, bảng tính công hay bảng tiền lương riêng. SQL dự thảo chỉ dùng khi được duyệt theo phase. Kiểm tra metadata đích, quy tắc NULL và kiểu ID trước khi áp dụng.

1. Chốt điều kiện mở tài khoản, xử lý nghỉ việc, tái tuyển, gán/gỡ và quyền người kiêm nhiệm. Quyết định có cần nhật ký liên kết riêng trước khi mở writer.
2. Chốt trường liên hệ được sửa, quy tắc xác minh, hiển thị giấy tờ, bảo hiểm, phúc lợi và quyền tài liệu.
3. Chốt quản lý trực tiếp, cấp hai, giao thay, đơn qua nhiều phạm vi và phân nhiệm HR. Xác nhận xử lý phép thiếu số dư, OT, nghỉ bù, công tác, trực và điều chỉnh kỳ đã chốt.
4. Chốt quy trình áp dụng đơn, audit, thời hạn lưu và quyền đọc lý do. Kiểm tra việc phối hợp với writer quản trị trước khi mở ghi.
5. Chốt người công bố, thu hồi, mẫu và định dạng phiếu sau khi xử lý P0/P1. Không mở quyền lương cá nhân trước nghiệm thu.
6. Chốt thông báo, thời hạn lưu, thiết bị và môi trường UAT. Chưa có phê duyệt production.

Kiểm tra kiểu ID trước khi mở ESS 07. Schema tham chiếu dùng users.id BIGINT UNSIGNED, trong khi đề xuất Phase 08 dùng payroll_action_logs.created_by INT UNSIGNED. Từ chối thao tác nếu actor vượt miền lưu trữ. Không ép kiểu làm mất dữ liệu. [DDL Phase 08](../../data/payroll_phase08_proposal.sql)

**Điểm dừng ESS 00** là chờ phê duyệt kiến trúc. Chưa triển khai ESS 01.
