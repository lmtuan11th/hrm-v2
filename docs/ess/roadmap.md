# Roadmap Employee Self-Service và Manager Self-Service

31/12/2026 · Nền `b8f710f` · [Review ESS 00](phase-00.md) · [SQL dự thảo](schema-proposal.sql)

ESS 00 đã review. ESS 01 đã hoàn thành tại `692337b`. ESS 02 đã hoàn thành tại `865de17`. ESS 03 đã triển khai và kiểm thử cô lập, chờ nghiệm thu. ESS 04–09 là đề xuất chờ phê duyệt. Chỉ mở từng nhóm sau khi đạt tiêu chí và được duyệt. Kiểm thử ghi trên fixture cô lập hoặc bản sao được phép. Mỗi phase ghi lại revision, môi trường, kết quả, điểm chưa kiểm chứng và quyết định trước khi tiếp tục.

Tên file dưới đây là dự kiến. Với mỗi màn hình, bổ sung template dưới `templates/Portal/<Controller>/`, JS theo module trong `webroot/js/modules/portal/`, CSS khi cần và test tích hợp dưới `tests/TestCase/Controller/Portal/`. Logic dùng lại được kiểm thử ở `tests/TestCase/Service/Portal/`. Tất cả phase dùng cùng ứng dụng và database HRM V2. Đăng ký quyền và gán vai trò cần phê duyệt riêng.

## ESS 00 · Review và thiết kế

- **Mục tiêu và phạm vi** xác định nguồn dữ liệu, ranh giới Portal, quyền, nghiệp vụ, khoảng trống schema và điều kiện mở.
- **Dependency** source HRM V2, schema tham chiếu, tài liệu nghiệp vụ và kết quả Payroll Phase 10.
- **Tệp** `docs/ess/phase-00.md`, `roadmap.md`, `schema-proposal.sql`. Database giữ nguyên.
- **Hoàn thành** có phương án, ma trận, test và các quyết định chờ duyệt. Dừng trước ESS 01.
- **Kiểm tra** đối chiếu quan hệ user, trạng thái đơn, nguồn công, phép, phiếu, quyền và liên kết tài liệu. Không thực thi SQL hay test ghi.

## ESS 01 · Portal Foundation · Hoàn thành

31/12/2026 · Nền `b8f710f` · PHPUnit đạt 677 test trên môi trường kiểm thử. Đã kiểm tra giao diện desktop và mobile bằng Chrome với fixture SQLite. Còn xác minh tài khoản pilot và quyền trên môi trường được duyệt. [Bàn giao ESS 01](phase-01.md)

- **Mục tiêu và phạm vi** dùng login hiện tại, layout riêng, menu có điều kiện, dashboard tối thiểu, chuyển workspace và xác định employee từ user mỗi request.
- **Dependency** duyệt ESS 00, chốt vòng đời tài khoản, xác nhận index và liên kết hợp lệ, quyền pilot.
- **Tệp** `config/routes.php`, `config/api.php`, `config/portal_menu.php`, `src/Controller/Portal/HomeController.php`, `src/Service/Portal/PortalIdentity.php`, `src/Policy/PortalAccessPolicy.php`, `templates/layout/portal.php`, `PortalAccessTest.php`. Kiểm tra đích login và chuyển workspace trong UsersController và layout hiện có.
- **Database** dùng users.employee_id và bảng quyền Core. Chưa mở thao tác gán/gỡ mới cho pilot. Tách đề xuất permission trước khi cấp.
- **Hoàn thành** một session, kiểm quyền từng action, menu khớp API, từ chối thiếu liên kết và giữ hành vi quản trị. Mục chưa triển khai ẩn.
- **Test** user chỉ ESS, chỉ quản trị, kiêm nhiệm, ADMIN thiếu liên kết, nhiều user NULL, hồ sơ xóa, ngày nghỉ, khóa giữa phiên, CSRF, đích redirect ngoài hệ thống, API 401/403 và URL quản trị trực tiếp.

## ESS 02 · Personal Profile · Hoàn thành

31/12/2026 · Nền `692337b` · [Bàn giao ESS 02](phase-02.md) · [SQL đăng ký quyền](../../data/ess_phase02_permissions.sql). Ba màn hình chỉ đọc, hai quyền chức năng và ba API GET. Kiểm thử SQLite và Chrome. Chờ xác nhận metadata và tài khoản pilot.

- **Mục tiêu và phạm vi** đọc hồ sơ, lịch sử, hợp đồng, phụ lục, giấy tờ và bảo hiểm đã duyệt. Chỉ mở chỉnh liên hệ khi có đặc tả riêng.
- **Dependency** ESS 01, quyền `portal.access` và quyền riêng theo chức năng.
- **Tệp** `MyProfileController.php`, `MyContractsController.php`, `PortalProfilePolicy.php`, `PortalProfileService.php`, `PortalProfileTest.php`.
- **Database** dùng bảng hiện có. Nếu yêu cầu duyệt sửa liên hệ thì xem xét mở rộng loại đơn ở ESS 05 sau phê duyệt.
- **Hoàn thành** projection theo từng nhóm, kiểm tra cha–con và chủ sở hữu, không có file hoặc trường tài chính ngoài danh sách.
- **Test** A/B đổi ID, phụ lục sai hợp đồng, hồ sơ xóa, lịch sử chồng lấn, địa chỉ sai cấp, gửi trường lương hoặc audit, kiểm tra không lộ dữ liệu gốc qua JSON hoặc HTML.

## ESS 03 · Attendance & Duty · Chờ review

31/12/2026 · Nền `865de17` · [Bàn giao ESS 03](phase-03.md) · [SQL đăng ký quyền](../../data/ess_phase03_permissions.sql). Năm màn hình chỉ đọc, 10 test Phase 03, toàn bộ PHPUnit đạt 694 test. Đã đối soát với API quản trị trên SQLite và kiểm tra Chrome desktop/mobile. Chờ nghiệm thu trên tài khoản pilot.

- **Mục tiêu và phạm vi** lịch tháng và tuần, log cá nhân, ngày công, chi tiết tháng, thiếu log, trễ/sớm, trực, ra trực và lịch sử tăng ca. Chỉ đọc.
- **Dependency** ESS 01, đối chiếu dữ liệu ca và kết quả công đã lưu, xác nhận phạm vi hiển thị số liệu cá nhân.
- **Tệp** `MyAttendanceController.php`, `MyDutiesController.php`, `PortalAttendancePolicy.php`, `PortalAttendanceService.php`, `PortalDutyService.php`, `PortalAttendanceTest.php`.
- **Database** tái sử dụng logs, roster, workdays, attendances, attendance_items và bảng trực.
- **Hoàn thành** thể hiện rõ kế hoạch, log, ngày công và kết quả tháng. Giữ nguyên công hưởng lương đã lưu, không gọi runner.
- **Test** ca qua đêm, nhiều ca, lịch cá nhân và đơn vị, thiếu IN/OUT, ngày nghỉ, số 0, kỳ trùng, kỳ chưa tính, trực đêm qua tháng, ra trực sai chủ sở hữu, ID ngoài phạm vi.

## ESS 04 · Leave Balance

- **Mục tiêu và phạm vi** xem phép năm, tồn, hạn, đã dùng, còn lại, trạng thái và thời điểm phân tích.
- **Dependency** ESS 01, dữ liệu phép lưu theo tháng, HR xác nhận quy tắc hiển thị số dư cũ và âm.
- **Tệp** `MyLeaveBalanceController.php`, `PortalLeaveBalancePolicy.php`, `MyLeaveBalanceTest.php`. Dùng LeaveBudgetReadService.
- **Database** dùng leave_budgets và leave_budget_details.
- **Hoàn thành** chỉ đọc đúng nhân viên và kỳ. Phân biệt chưa phân tích, cần đối soát và số 0. Không tự chạy phân tích.
- **Test** tồn năm trước, hết hạn, tháng thiếu, số dư âm, trạng thái cũ, thay đổi đơn vị giữa năm, đổi ID, không có lịch sử, đơn chờ chưa trừ vào số dư.

## ESS 05 · Employee Requests

- **Mục tiêu và phạm vi** lập, sửa nháp, gửi, theo dõi, hủy đơn phép, OT và bổ sung công. Có lịch sử trạng thái. Không mở ghi dữ liệu đã duyệt.
- **Dependency** ESS 01, 03, 04, duyệt danh mục, quy tắc kiểm trùng, dữ liệu thiếu, người nhận duyệt, xử lý kỳ và SQL. Pilot chỉ mở gửi khi có người xử lý được chỉ định.
- **Tệp** `MyRequestsController.php`, `PortalRequestsTable.php`, `PortalRequestEventsTable.php`, entity tương ứng, `PortalRequestsTablePolicy.php`, `PortalRequestService.php`, `MyRequestsTest.php`.
- **Database** đề xuất portal_requests và portal_request_events. Không dùng bảng phép/OT chính thức cho bản nháp.
- **Hoàn thành** owner từ session, allowlist theo loại, khóa chống gửi lặp, audit đầy đủ. Thiếu người duyệt thì giữ Draft. Không có đường tự duyệt.
- **Test** lệch ngày, nửa ca, OT qua đêm, giờ sai, trùng đơn, số dư thiếu, giả status/actor, gửi lặp, sửa sau submit, hủy đồng thời và rollback khi lỗi ghi event.

## ESS 06 · Manager Approvals

- **Mục tiêu và phạm vi** danh sách phụ trách, bảng công và lịch trực đội nhóm, inbox, duyệt/từ chối, HR phân công lại và áp dụng quyết định.
- **Dependency** ESS 03–05, xác nhận quan hệ quản lý, phân nhiệm, kỳ đã xử lý, nghiệp vụ điều chỉnh và bảo vệ writer quản trị.
- **Tệp** `TeamController.php`, `TeamApprovalsController.php`, `RequestProcessingController.php`, `TeamScope.php`, `PortalApprovalService.php`, `PortalRequestsTablePolicy.php`, `TeamScopeTest.php`, `TeamApprovalsTest.php`.
- **Database** dùng bảng ESS 05 và nguồn chính thức. Chưa cần bảng cấp quản lý khi chỉ dùng người phụ trách trực tiếp.
- **Hoàn thành** kiểm người được giao và quyền theo loại tại lúc quyết định. HR áp dụng đúng một lần. Tách vai trò và không lộ lương, dữ liệu y tế hoặc tổng ngoài phạm vi.
- **Test** cùng đơn vị nhưng ngoài đội, cấp cao, đổi quản lý, chồng lịch sử, chuyển giữa kỳ, tự duyệt, quyền bị thu hồi, hai người cùng duyệt, đơn đã hủy, HR áp dụng lặp, lỗi ghi nguồn, kỳ công đã tính và khóa lương.

## ESS 07 · Payslips

- **Mục tiêu và phạm vi** xem và tải phiếu cá nhân đã công bố. Có công bố và thu hồi riêng do người được giao thực hiện.
- **Dependency** ESS 01, đóng P10-01 đến P10-05, UAT Payroll, đối soát dữ liệu và audit, duyệt mẫu, quyền và SQL.
- **Tệp** `MyPayslipsController.php`, `PayslipPublicationController.php`, `PortalPayslipPublicationsTable.php`, entity và policy tương ứng, `PortalPayslipService.php`, `MyPayslipsTest.php`, `PayslipPublicationTest.php`.
- **Database** đề xuất portal_payslip_publications lưu tham chiếu revision khóa và danh sách phần tử. Tái dùng kết quả và audit hiện có.
- **Hoàn thành** mọi đường đọc, tải và dashboard chỉ cho phép phiếu đúng người, đúng kỳ, bản khóa xác thực, còn công bố. Không mở dữ liệu tạm tính.
- **Test** trùng tháng, thiếu snapshot, sai liên kết, sai tiền tệ, mẫu thay đổi, thiếu audit, mở khóa/khóa lại, thu hồi quyền, tải trực tiếp, xem phiếu B, quản lý xem cấp dưới và đối chiếu nội dung với HR.

## ESS 08 · Dashboard & Notifications

- **Mục tiêu và phạm vi** tổng hợp các khối đã duyệt, thông báo cá nhân và điều hướng đến chi tiết có kiểm quyền.
- **Dependency** ESS 01 và từng nguồn tương ứng. Nếu ESS 07 chưa mở thì ẩn toàn bộ khối lương và thông báo lương.
- **Tệp** `HomeController.php`, `MyNotificationsController.php`, `PortalDashboardService.php`, `PortalNotificationsTablePolicy.php`, `PortalDashboardTest.php`, `MyNotificationsTest.php`.
- **Database** ưu tiên đọc sự kiện hiện hữu. Chỉ thêm portal_notifications khi cần đã đọc hoặc thông báo độc lập.
- **Hoàn thành** nguồn và thời điểm rõ ràng, phân biệt NULL, chưa tính, 0, lỗi riêng từng khối. Không lộ nội dung nhạy cảm qua thông báo.
- **Test** đổi ngày, kỳ, múi giờ, dữ liệu một khối lỗi, thông báo trùng, đổi chủ, phiếu bị thu hồi, truy cập liên kết cũ, responsive và số truy vấn khi tăng số nhân viên.

## ESS 09 · Security, UAT & Deployment Review

- **Mục tiêu và phạm vi** nghiệm thu quyền, dữ liệu, hiệu năng, vận hành và kế hoạch phát hành theo nhóm.
- **Dependency** các phase thực sự được duyệt, môi trường độc lập, dữ liệu ẩn danh, HR, quản lý, payroll và quản trị tham gia.
- **Tệp** `tests/TestCase/Controller/Portal/PortalIsolationTest.php`, `tests/browser/portal/`, `docs/ess/uat.md`, `docs/ess/deployment-review.md`.
- **Database** kiểm tra metadata, index, quyền và kế hoạch backup/restore. Không có DDL mặc định.
- **Hoàn thành** đối soát số liệu, đạt ma trận quyền, regression quản trị và test đồng thời. Ghi điều kiện dừng, cách tắt từng nhóm, kế hoạch thu hồi quyền, người chịu trách nhiệm và phê duyệt go-live.
- **Test** toàn bộ ma trận ESS 00, các trường hợp URL/API/file, đổi phiên, cache, quyền, lỗi giữa giao dịch, tải lớn, log không chứa dữ liệu nhạy cảm, mobile, desktop, trình duyệt và các luồng quản trị hiện tại. Chạy PHPUnit, lint, git diff --check và kiểm tra MySQL/MariaDB cô lập.

**Điểm dừng** sau ESS 03. Chờ nghiệm thu và phê duyệt riêng trước ESS 04. Việc duyệt tài liệu không tự cấp quyền chạy DDL, seed permission, mở ghi hoặc phát hành.
