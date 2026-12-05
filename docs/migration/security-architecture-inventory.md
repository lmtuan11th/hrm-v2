# Phase 16.5 — Security architecture inventory

Baseline V2 66693f0 và các tài liệu Phase 16.4 hiện trong worktree. V1 a762abf và Application Starter v1.0.0 được đối chiếu read-only. Phạm vi HTTP là controllers trong inventory, route/opt-in metadata và lookup/action hiện hữu. CLI là entrypoint riêng.

| Thành phần | Đầu vào | Đầu ra | Trách nhiệm và thất bại | Test |
| --- | --- | --- | --- | --- |
| Application::middleware | Request PHP/PSR-7 | ErrorHandler → Asset → Router → API errors → BodyParser → Authentication → Authorization → CSRF → Controller | Router quyết định action, API shim opt-in chuyển lỗi thành JSON. Asset có thể kết thúc request trước auth theo thiết kế public assets. | ApplicationConfigurationTest, ApiErrorMiddlewareTest |
| AuthenticationService + ActiveSessionAuthenticator | Session key theo instance hoặc form credentials | Identity từ Users đang active hoặc thất bại | Session ưu tiên. Session cũ kiểm Users.id và is_active. Form dùng active ORM finder và hasher plugin. API 401, page tới login. | AdministrativeRolesTest fixtures, security regression |
| AuthorizationService + OrmResolver | Identity và Table resource | Policy can* sau authorize(Table, action) | Application đặt requireAuthorizationCheck=false. Action thực thi authorize rõ ràng. Guard động Duty đi qua transition. | PermissionServiceTest, endpoint integration fixtures |
| CSRF Protection | Cookie/token đúng instance và HTTP request | Proceeds hoặc 403 | Cookie HTTP-only, SameSite Lax, không có bypass trong app middleware. JSON client truyền token. | AttendancesTest, DemoCategoriesControllerTest |
| AppController | Current identity, permission, JSON response | UserId, CrudPermissions và response no-store | Identity không hợp lệ trả ID 0. UI flags không quyết định server authorization. | AdministrativeRolesTest, Controller tests |
| BasePolicy / CrudTablePolicy | Identity và prefix module | view/create/edit/delete hoặc update khi policy dùng | Deny cho ID <=0 và PermissionService kiểm active. Policy hành vi riêng cho Core, Duty, Attendance, Contract. | PermissionServiceTest, kinh nghiệm controller |
| PermissionService | User ID + permission code | Boolean và delegation checks | Active → ADMIN active → user Allow/Deny → bất kỳ role active có grant → deny. Không persistent cache. | PermissionServiceTest |
| Menu + templates | Policy capability hoặc PermissionService | Menu và nút theo tính năng | Ẩn chức năng phía UI. API/Controller quản quyền độc lập. | Phase 16.3 fixtures + các test quyền module |
| ApiErrorMiddleware | Matched action và exception/response | HTTP status + JSON envelope | Generic 5xx, log class/file/line. Tất cả opt-in responses no-store, kể cả download. | ApiErrorMiddlewareTest |

## An toàn môi trường

Probe chỉ đọc cấu hình, chưa đăng ký kết nối. MySQL default hrm non-loopback:3306, test MySQL loopback:3306 chưa là hrm_v2_test. SQL Server alias vắng. Tất cả gate ghi và thay thế Workday/Attendance cùng hai gate duty đều false trong probe. Không mở ứng dụng web thực, không dùng tài khoản thật, không kết nối hai MySQL alias. Suite in-process sử dụng Users/roles/permissions synthetic và SQLite :memory: hoặc mock. Các lời gọi Mysql trong fixture được dùng để compile SQL hoặc mock driver.

## Các điểm kiểm soát

- [Application](../../src/Application.php) · [Middleware API](../../src/Middleware/ApiErrorMiddleware.php) · [Routing](../../config/routes.php) · [API map](../../config/api.php).
- [Active Session](../../src/Authenticator/ActiveSessionAuthenticator.php) · [Users](../../src/Controller/UsersController.php) · [PermissionService](../../src/Service/PermissionService.php).
- [Core Phase 16.4](phase-16-05-readiness-review.md) · [Phạm vi dữ liệu](database-schema-compatibility-matrix.md).

Fixture HTTP dùng http://localhost từ tests/bootstrap.php và chạy in-process. Cổng development 8081 theo cấu hình dự án. URL hiệu lực của web deployment chưa được gọi hoặc kiểm thử trong phase.
