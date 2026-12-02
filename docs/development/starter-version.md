# Phiên bản CakePHP Application Starter của HRM V2

| Thành phần | Phiên bản hoặc mốc đối chiếu |
| --- | --- |
| Repository nền | [lmtuan11th/cakephp-app-starter](https://github.com/lmtuan11th/cakephp-app-starter), checkout tham chiếu tại `C:/xampp8_2/htdocs/cakephp-app-starter`. |
| CakePHP Application Starter | Tag `v1.0.0`, commit `92db10f` trong repo Starter tham chiếu. |
| HRM V2 khi khởi tạo | Commit `6141418`. Phase 1 đã đối chiếu 149 file thuộc các nhóm đã ghi trong báo cáo. |
| PHP | CLI xác minh `8.2.12`. Manifest khai báo `>=8.1`. Dùng PHP 8.2 cho môi trường HRM V2. |
| CakePHP và plugin | CakePHP `5.4.3`, Authentication `4.2.1`, Authorization `3.5.3`, Migrations `4.9.7`, Chronos `3.5.1` theo lock. |
| Giao diện | Bootstrap `5.0.2`, jQuery `3.7.1`, jQuery UI `1.14.2`, Pcoded, jqxWidgets, Axios và asset cục bộ từ Starter. |
| Phiên bản hiển thị HRM V2 | `APP_VERSION=2.0.0-dev` theo mặc định ứng dụng, độc lập với tag Starter. |

Nguồn [Composer manifest](../../composer.json) · [Composer lock](../../composer.lock) · [Layout](../../templates/layout/default.php) · [Phân tích baseline](../migration/source-analysis.md).

## Phạm vi tùy biến

Phase 2 đặt mặc định nhận diện và instance trong `config/app.php` và `config/.env.example`, dùng hai SVG HRM đã có. Layout giữ cấu trúc Starter với giá trị fallback HRM. Dashboard hiển thị tên, mô tả và phiên bản ứng dụng bằng card sẵn có. Menu giữ các route đã có gồm Core, DemoCategories và Ethnics từ lượt trước. [Review Foundation](../migration/phase-02-foundation-review.md)

System Core sử dụng Application, AppController, Authentication/Authorization, PermissionService, Users, Roles, Permissions và ApiErrorMiddleware của Starter. Frontend dùng Common, layouts, style và asset Starter. DemoCategories và skill `cakephp-crud` tiếp tục làm mẫu. Lock giống Starter khi đối chiếu. Kiểm tra từng nhóm này khi nâng phiên bản hoặc thay hợp đồng dùng chung.

## Kiểm tra Core ở Phase 2

| Hạng mục | Cấu hình đã đối chiếu |
| --- | --- |
| Authentication | Form dùng finder `active` và route tên `login`. ActiveSessionAuthenticator xác minh lại tài khoản đang hoạt động. Route `logout` dùng POST và CSRF. |
| Authorization | OrmResolver dùng TablePolicy. Quyền hữu hiệu đi theo tài khoản hoạt động, ADMIN hoạt động, quyền ghi đè riêng, rồi vai trò hoạt động. Sidebar lọc qua PermissionService. Scope nghiệp vụ và liên kết hồ sơ sẽ được đặc tả ở phase riêng. |
| Quản trị | Users quản lý tài khoản, vai trò, trạng thái và reset mật khẩu. Roles quản lý vai trò và cấu hình quyền theo role. Permissions quản lý gán quyền role và override Allow/Deny theo user, với kiểm soát ủy quyền của Core. |
| Routes và API lỗi | DashedRoute, route tên `dashboard`/`login`/`logout` và fallback hiện có. ApiErrorMiddleware sau Routing và trước BodyParser/Auth/CSRF. Mỗi module DemoCategories và Ethnics có năm action JSON opt-in trong `config/api.php`. Luồng HTML giữ redirect login khi mất phiên. |
| DemoCategories | Giữ Controller, Table, Entity, Policy, templates, JS và schema mẫu. Menu theo `demo_categories.view`. |

Nguồn [Application](../../src/Application.php) · [Routes](../../config/routes.php) · [API opt-in](../../config/api.php) · [Menu](../../config/menu.php) · [Kết quả Phase 2](../migration/migration-progress.md).

## Cập nhật bản sửa Starter

Chưa có tag hoặc bản vá upstream nào được áp dụng sau v1.0.0 trong Phase 2. Khi có bản sửa, ghi tag/commit nguồn, chọn thay đổi cần thiết, so diff với tùy biến HRM và cập nhật file tương ứng sau review. Với Common, kiểm thứ tự tải, API và hành vi DemoCategories/Ethnics cùng các consumer thực tế, rồi chạy suite offline và kiểm UI liên quan. Cập nhật mốc, quyết định và kết quả ở đây và migration-progress.md. Giữ Core, Common và skill trong repo HRM V2 theo cấu trúc hiện tại. [Checklist Starter](starter-acceptance.md)
