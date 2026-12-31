# ESS 01 — Portal Foundation

31/12/2026 · Nền Git `b8f710f` · Đã triển khai, chờ review giao diện và tài khoản pilot. [Thiết kế ESS 00](phase-00.md) · [Roadmap](roadmap.md) · [SQL đăng ký quyền](../../data/ess_phase01_permissions.sql)

## Phạm vi

Portal dùng cùng ứng dụng CakePHP, đăng nhập, session, Authentication, Authorization và CSRF của HRM V2. Chỉ mở Tổng quan. Trang dùng dữ liệu thật của nhân viên đang đăng nhập. Menu tài khoản có Đăng xuất và liên kết về HRM Administration khi đủ quyền. Core hiện chỉ có reset mật khẩu quản trị nên Portal chưa có thao tác đổi mật khẩu cá nhân.

| Route | Xử lý |
| --- | --- |
| GET /portal | `portal_home` · Trang Tổng quan, layout riêng, sidebar desktop và drawer mobile. |
| GET /portal/summary | `portal_summary` · JSON theo envelope hiện có, cùng projection và Policy với trang. |
| GET / | Dashboard quản trị hiện tại. Tài khoản chỉ có Portal được chuyển về /portal sau kiểm quyền. |
| GET hoặc POST /users/login | Đăng nhập chung. Ưu tiên Portal cho tài khoản chỉ có Portal. |
| POST /users/logout | Đăng xuất chung, yêu cầu CSRF. |

## Identity và quyền

`PortalIdentity::resolve` lấy ID tài khoản từ identity đã xác thực. Mỗi request đọc lại liên kết `users.employee_id = employees.id` trên kết nối ghi, kiểm tra tài khoản active, ID dương, hồ sơ còn hiệu lực và `Employees.findVisible`. Employee ID chỉ dùng nội bộ. Nếu liên kết được đổi giữa phiên, request kế tiếp dùng liên kết mới. Nếu mất liên kết, bị xóa hoặc hết điều kiện thì từ chối.

Ngày nghiệp vụ theo timezone ứng dụng. Yêu cầu ngày vào làm đã đến và ngày nghỉ trống hoặc sau hôm nay. Ngày nghỉ được tính từ đầu ngày theo quy tắc báo cáo nhân sự và số dư phép. Ngày vào làm trống bị chặn. Trường `status` chưa có enum vòng đời đã xác nhận, cần HR đối chiếu khi chọn pilot. [Báo cáo nhân sự](../../src/Service/Report/HrReportService.php) · [Số dư phép](../../src/Service/LeaveBudgetReadService.php)

`PortalAccessPolicy::canAccess` kiểm actor, nhân viên và quyền `portal.access`. Tài khoản active cần Allow riêng hoặc quyền từ vai trò active ngoài ADMIN. Deny cá nhân ưu tiên, kể cả ADMIN. Core giữ nguyên thứ tự kiểm quyền hiện có. Portal không cấp quyền quản trị. Từng action gọi Authorization, không bật kiểm tra bắt buộc trên toàn hệ thống.

Cả trang và API chỉ trả mã, họ tên, tên đơn vị, chức danh, vị trí, avatar hợp lệ và ngày hiện tại. Ảnh chỉ dùng file nội bộ trong img hoặc uploads theo allowlist. Thiếu ảnh dùng chữ cái đầu. Tham số đổi chủ bị từ chối. Response cá nhân dùng no-store. API trả 401 khi thiếu xác thực, 403 khi thiếu quyền hoặc liên kết, 400 khi có tham số ngoài hợp đồng. URL có ID không được đăng ký.

## Cấu hình pilot và chuyển đổi

1. Xác nhận database đích và kiểm tra metadata trong Navicat. Schema tham chiếu có `users.employee_id` nullable, index duy nhất `uq_users_employee`, khóa `employees.id`. Đối chiếu liên kết và tình trạng làm việc với HR. Chỉ chọn tài khoản đã liên kết đúng, còn hoạt động. Nếu chưa có, chờ phê duyệt quy trình gán riêng. Màn hình Users hiện chưa nhận employee_id.
2. Review và chạy thủ công [SQL đăng ký portal.access](../../data/ess_phase01_permissions.sql) trên database đã xác nhận. Script chỉ thêm mã còn thiếu vào permissions. Gán mã cho một vai trò pilot active ngoài ADMIN hoặc Allow riêng cho tài khoản qua Phân quyền. Kiểm tra Deny riêng và các quyền quản trị đang có. Không chạy schema-proposal.sql.
3. Tài khoản chỉ có Portal đăng nhập tại /users/login và vào /portal. Kiểm tra mã, tên, đơn vị và ngày. Truy cập /employees/get-list phải bị từ chối. Tài khoản quản trị thiếu quyền Portal vẫn dùng luồng hiện tại và không có nút Cổng nhân viên.
4. Tài khoản có cả hai quyền giữ redirect nội bộ hợp lệ hoặc về dashboard quản trị. Từ menu tài khoản ở HRM chọn **Cổng nhân viên**. Từ avatar Portal chọn **HRM Administration** để về dashboard. Chuyển trang dùng cùng session, không lưu quyền trong workspace. Điều kiện về quản trị là ADMIN active hoặc có ít nhất một quyền hiệu lực ngoài nhóm portal.
5. Kiểm tra thu hồi quyền bằng Deny hoặc bỏ grant, tải lại trang và gọi /portal/summary. Nếu tài khoản chỉ có Portal nhưng mất liên kết, truy cập bị từ chối thay vì chuyển hướng lặp. Đăng xuất qua menu tài khoản.

## Tệp triển khai

- Route, API và menu ở `config/routes.php`, `config/api.php`, `config/portal_menu.php`.
- Kiểm quyền và phạm vi ở `src/Service/Portal/PortalIdentity.php`, `src/Model/Entity/PortalAccess.php`, `src/Policy/PortalAccessPolicy.php`, `src/Service/PermissionService.php`.
- Controller và middleware ở `src/Controller/Portal/HomeController.php`, `src/Controller/UsersController.php`, `src/Controller/DashboardController.php`, `src/Middleware/ApiErrorMiddleware.php`.
- Giao diện ở `templates/layout/portal.php`, `templates/Portal/Home/index.php`, `webroot/css/portal/portal.css`, `src/View/Cell/HeaderAccountCell.php`, `templates/cell/HeaderAccount/display.php`. Dashboard render phía server, dùng chung Axios, HttpProgress, PNotify và Bootstrap.
- Kiểm thử và bàn giao ở `tests/TestCase/Controller/Portal/PortalAccessTest.php`, `data/ess_phase01_permissions.sql`, `docs/ess/phase-01.md` và `docs/ess/roadmap.md`.

## Kiểm chứng

Fixture SQLite trong bộ nhớ, PHP 8.2, PHPUnit 10.5.66. Chạy `php -d xdebug.mode=off vendor/bin/phpunit --do-not-cache-result`. Kiểm tra riêng Portal bằng cách thêm đường dẫn PortalAccessTest.php vào lệnh. Bộ regression trước từng có 49 lỗi do lời gọi where([]) ở nhánh quyền dùng chung. Điều kiện loại ADMIN hiện chỉ được thêm khi kiểm tra quyền Portal. Các ca bổ sung kiểm tra ADMIN vẫn truy cập API quản trị khi có Deny, quyền quản trị bị thu hồi giữa phiên và liên kết bị mất.

- Toàn bộ PHPUnit đạt 677 test, 8.855 assertions. Cả 49 lỗi regression đã được khắc phục. Riêng Portal đạt 9 test, 85 assertions, gồm đăng nhập, Deny, tài khoản bị khóa, thay đổi liên kết, giới hạn API và chuyển workspace.
- PHP lint đạt trên cả 16 tệp PHP mới hoặc sửa. `git diff --check` đạt. Đã kiểm tra thêm khoảng trắng cuối dòng trong các tệp mới.
- Chrome headless dùng HTML render từ fixture SQLite và asset cục bộ. Menu tài khoản mở được ở cả hai kích thước. Drawer mobile mở và đóng được. Chiều rộng nội dung khớp viewport. Mỗi trang Portal có một interceptor phản hồi Axios, một thanh tiến trình và form đăng xuất POST kèm CSRF. Trang quản trị có liên kết Portal, icon st5 và scrollInertia 375 ms. [Desktop 1440 × 960](portal-desktop.png) · [Mobile 390 × 844](portal-mobile.png)

Cấu hình datasource hiện trỏ tới máy khác. Theo quy định chỉ kiểm tra metadata ở đích local đã xác nhận, chưa đối chiếu database vận hành hoặc tài khoản pilot thực tế. Chưa thực thi SQL, migration, gán quyền hay thay đổi liên kết. Chờ review trước ESS 02.
