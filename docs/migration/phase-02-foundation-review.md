# Phase 2 — Review HRM Foundation

Cập nhật ngày 02/12/2026 (Asia/Bangkok). Foundation đã được cập nhật và kiểm thử trong phạm vi bên dưới. Dừng để review trước khi duyệt Phase 3. [Tiến độ](migration-progress.md)

## Review đầu vào Phase 1

- Đã rà 82 mục module và 113 template, mapping V1/V2, dependencies, permission mapping và 10 tài liệu nghiệp vụ. V2 giữ trang riêng cho mỗi module quản lý, Bootstrap Modal dùng chung form cho danh mục đơn giản, Full-page cho Employees, Master–Detail cho Contracts. Tab thuộc cùng hồ sơ hoặc bản ghi cha. [Module](module-inventory.md) · [Màn hình](screen-inventory.md) · [Mapping](screen-mapping.md) · [Chuẩn UI](../development/hrm-ui-standard.md)
- Có 72/77 bảng ORM thiếu DDL vật lý. Departments, Companies, Currencies là alias cần xác minh bảng/consumer. WorkHistories, nguồn log thiết bị và đường sửa Workday Manual còn thiếu đầu vào. Contracts/details thiếu template, hai lookup Contracts thiếu mapping cha và Users/view V1 thiếu canView. Giữ các mục này trong phạm vi thiết kế và xác minh của phase module. [Bằng chứng schema](database-schema-evidence.md) · [Phân tích source](source-analysis.md) · [Phụ thuộc](module-dependencies.md)

## Cấu hình Foundation

| Hạng mục | Kết quả |
| --- | --- |
| Nhận diện | Human Resource Management (HRM), phiên bản 2.0.0-dev, Starter v1.0.0 / 92db10f. Login, footer đăng nhập, title, header, favicon, màn hình lỗi và Tổng quan dùng cấu hình nhận diện hiện có và logo/favicon SVG HRM. |
| Tổng quan | Card của layout Starter hiển thị tên, mô tả và phiên bản. Điều hướng dùng route tên dashboard. |
| Development | Instance và DB dự kiến hrm_v2_dev. Cookie HRM_V2_SESSION, CSRF csrf_hrm_v2_dev, Auth Auth_hrm_v2_dev, cache namespace hrm_v2_, log theo instance. Instance khác dùng tên riêng. Đổi cookie phát sinh phiên đăng nhập mới. |
| Timezone và cổng | App Asia/Ho_Chi_Minh, kết nối DB mặc định UTC. Cake server dev dùng tùy chọn cổng 8081. Apache/XAMPP dùng host/port và base path đã cấu hình. |
| Cấu hình local | .env và app_local.php được giữ. Kiểm thấy .env local đặt tên hiển thị, version và timezone theo giá trị trước Phase 2. Đã xác minh biến phiên PowerShell trong hướng dẫn ưu tiên và cho cấu hình Phase 2. |

[Cấu hình app](../../config/app.php) · [Mẫu .env](../../config/.env.example) · [Cài đặt và override](../setup/installation.md) · [Mốc Starter](../development/starter-version.md)

## System Core, menu và Common

- Đối chiếu Authentication/Authorization, ActiveSessionAuthenticator, User/Role/Permission và bảng nối, PermissionService, BasePolicy/CrudTablePolicy, AppController, API errors, routes, session/CSRF, validation và audit với Starter. Auth dùng finder active và tái kiểm phiên. Core giữ quyền hữu hiệu theo tài khoản active, ADMIN, override Allow/Deny, role active và từ chối mặc định. HTTP HTML hết phiên redirect, API opt-in hết phiên trả 401 JSON. [Application](../../src/Application.php) · [Core tests](../../tests/TestCase/Controller/StarterCoreTest.php) · [Mapping quyền](permission-mapping.md)
- Users là tài khoản đăng nhập. Employees là hồ sơ nhân sự. V1 có users.employee_id nullable, unique và ORM Employees hasOne Users; DDL V1 không khai báo FK này. Starter/V2 chưa có field hay association tương ứng. Core đích có canView và bảo vệ quản trị/gán quyền theo Starter. Phase 3 chốt nullable, unique, FK, mapping ID và lifecycle, gồm tài khoản không có hồ sơ, orphan, xóa mềm hoặc chuyển liên kết. [So sánh](database-comparison.md) · [Users V1](../../../hrm/src/Controller/UsersController.php) · [Users V2](../../src/Controller/UsersController.php)
- Menu thực có Tổng quan, Ethnics từ lượt trước, DemoCategories và Users/Roles/Permissions. Tài liệu menu ghi 9 nhóm nghiệp vụ dự kiến. Nhóm chưa có action/Policy tương ứng chưa đăng ký trong menu chạy. [Kiến trúc menu](../development/hrm-menu-structure.md)
- Giữ FormCommon, FormSearch, GridCommon, GridLayout, JqxCommon, CrudCommon, CrudUI, Axios/CSRF, Notification, nút loading, modal/element/CSS và thứ tự tải. Các nhu cầu chờ use case gồm đối chiếu picker cây đã có, tải lookup cấp cha, server paging Attendances, lỗi theo tab hồ sơ, detail grid, tệp và lịch. [Chuẩn UI](../development/hrm-ui-standard.md)
- Starter chưa có OptionService chung. Lập lộ trình lookup theo Table/consumer, scope và khóa cha. Enum/constant/dữ liệu lookup phân theo module; hai khóa HRM.dutyAnalysisEnabled và HRM.dutyCreditEnabled giữ fallback false khi port. [Lookup](../development/option-service-plan.md) · [Cấu hình nghiệp vụ](../development/business-configuration.md)

## Kiểm thử lần này

| Kiểm tra | Trạng thái | Bằng chứng |
| --- | --- | --- |
| Composer và autoload | PASS | composer validate --no-check-publish, composer check-platform-reqs và PHP autoload khi bootstrap/suite. PHP 8.2.12, pdo_mysql có trong CLI. |
| PHP syntax | PASS | php -l cho 9 file PHP thay đổi. |
| Đối chiếu Starter | PASS | SHA-256 khớp ở 54 file đã chọn, gồm Composer/lock, Core chính, Common và DemoCategories. Thay đổi nhận diện nằm ở config/Dashboard/layout. |
| Cấu hình hiệu lực và route/menu | PASS | Bootstrap với biến phiên PowerShell, kiểm nhận diện/cookie/CSRF/Auth/cache/timezone và tên datasource qua metadata cấu hình, không mở kết nối. Sáu mục menu qua Router GET, action index, template và mã mong đợi. Hai SVG parse hợp lệ. |
| PHPUnit ngoại tuyến | PASS | php -d xdebug.mode=off vendor/bin/phpunit --do-not-cache-result. 94 test, 398 assertion. Gồm HTTP mô phỏng, route dưới thư mục con, session, logout POST/CSRF, menu thiếu quyền, PermissionService, middleware, DemoCategories và Ethnics. Bootstrap test dùng ORM mô phỏng. |
| Smoke HTTP development | PASS | PHP built-in server tại 127.0.0.1:8081 với cấu hình datasource SQLite bộ nhớ đã xác minh và GET không có phiên. Root redirect, login 200/nhận diện, logo và favicon 200, hai API opt-in 401 JSON. Tiến trình smoke đã dừng. |
| MySQL/MariaDB và browser đăng nhập | NOT TESTED | Xác minh đăng nhập bằng tài khoản thật, Cookie/SameSite/HTTPS qua môi trường triển khai, menu có dữ liệu quyền thật, CRUD/transactions và hiệu năng cần DB test được duyệt. Apache/XAMPP và thao tác widget bằng trình duyệt chưa chạy lại trong đợt này. |
| Nghiệp vụ công, trực, dữ liệu và đồng bộ | NOT TESTED | Chờ schema, đầu ra hồi quy và module được chuyển theo phase. |

## File tạo và chỉnh

**Tạo mới**

- [hrm-menu-structure.md](../development/hrm-menu-structure.md), [option-service-plan.md](../development/option-service-plan.md), [business-configuration.md](../development/business-configuration.md) và tài liệu review này.

**Chỉnh sửa**

- Cấu hình [app.php](../../config/app.php) và [.env.example](../../config/.env.example).
- Nhận diện [DashboardController.php](../../src/Controller/DashboardController.php), [Dashboard/index.php](../../templates/Dashboard/index.php), [Users/login.php](../../templates/Users/login.php), [layout/default.php](../../templates/layout/default.php), [layout/login.php](../../templates/layout/login.php), [layout/error.php](../../templates/layout/error.php).
- Kiểm thử [StarterCoreTest.php](../../tests/TestCase/Controller/StarterCoreTest.php) và [ApplicationConfigurationTest.php](../../tests/TestCase/Config/ApplicationConfigurationTest.php).
- Tài liệu [README.md](../../README.md), [AGENTS.md](../../AGENTS.md), [starter-version.md](../development/starter-version.md), [hrm-ui-standard.md](../development/hrm-ui-standard.md), [installation.md](../setup/installation.md), [migration-progress.md](migration-progress.md), [database-comparison.md](database-comparison.md).

## Điều kiện bàn giao sang Phase 3

1. DBA cung cấp DDL schema-only, version MySQL/MariaDB, index/FK/collation và mẫu dữ liệu giả lập. Ưu tiên 6 bảng Core theo thứ tự import, DDL V1 của user_permissions, Employees và Ethnics. Đối chiếu các cột audit và cờ 0/null theo từng module.
2. Chủ nghiệp vụ chốt quan hệ Users–Employees, quyền dữ liệu nhạy cảm, khi nào tạo hoặc ngắt liên kết, dữ liệu orphan, khóa và hành vi xóa. Duyệt mapping code/ID và giữ override Allow/Deny.
3. Chuẩn bị SQL/import/rollback, đối chiếu kiểu ID, unique, scope và key. Duyệt môi trường riêng trước khi áp dụng schema/seed hoặc thử ghi. Script Core/Ethnics cũ vẫn theo quy trình schema đã chuẩn bị.
4. Chốt timezone DATETIME, writer lịch sử/log, fixtures PHP/C# và hai cờ trực ở phase chuyển công. Phase 2 kết thúc sau review Foundation. [Hướng dẫn database](database-migration-guide.md) · [Lộ trình](migration-plan.md)
