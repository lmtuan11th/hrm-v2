# Kế hoạch triển khai CakePHP Application Starter

Phase 1 bàn giao bốn tài liệu. Các bước P2–P6 bên dưới đề xuất cho những lượt đã được phép triển khai. Mọi phần việc nằm trong clone Starter. Không áp dụng schema vào DB WMS/HRM, không chuyển dữ liệu nghiệp vụ, không tự commit, push hay chạy migration. Snapshot tham chiếu `a80043d` được dùng để tra Providers và Units.

[Danh mục từng file](starter-file-inventory.md) là phụ lục của kế hoạch, ghi path, nhóm, hành động và lý do cho cả 750 file tracked, gồm từng file tài nguyên đã đóng gói. [Phân tích](starter-analysis.md) ghi bằng chứng và [kiến trúc](starter-architecture.md) định nghĩa hợp đồng đề xuất.

## Quyết định trước triển khai

| Quyết định | Phương án đề xuất | Mốc cần chốt |
| --- | --- | --- |
| Bootstrap ghi trong yêu cầu là 4, asset CSS/JS là 5.0.2 | Lấy 5.0.2 đang dùng làm baseline nếu được duyệt, kiểm thử Pcoded/modal/sidebar và cập nhật yêu cầu. Nếu bắt buộc Bootstrap 4, tách phạm vi đổi thư viện và tương thích để duyệt. | Trước sửa giao diện. |
| Quyền phân phối Pcoded, jqxWidgets, font, icon và ảnh | Xác nhận điều khoản áp dụng cho từng sản phẩm mới, nguồn gốc và file cần giữ, ghi hồ sơ asset. Giữ hiện trạng trong audit. | Trước phát hành. Icon phải có nguồn hợp lệ trước nghiệm thu UI. |
| Schema System và Demo | Duyệt tên/kiểu cột, nullable, mặc định, index/FK, collation, audit với Users BIGINT, semantics duplicate sau soft delete. Xác nhận `user_permissions` dựa trên ORM và cung cấp schema dev đã lược dữ liệu nếu cần đối chiếu dự án nguồn. | Trước viết migration/seed. |
| Phạm vi ADMIN và cấp quyền | Giữ thứ tự active → ADMIN → override → role → deny. Đề xuất chỉ actor có thẩm quyền quản trị cấp/gỡ ADMIN và quyền nhạy cảm. Chốt guard tự khóa, quản trị cuối cùng, danh sách quyền ADMIN seed và đường assign role/quyền. Giữ `roles.update`. | Trước thay policy/seed và nghiệm thu tài khoản. |
| Login, logout, profile | Chặn login bị khóa, chốt thu hồi phiên đang dùng, chuyển logout sang POST + CSRF nếu tương thích caller. Giữ header Users-only. Chốt có cập nhật `last_login` và dùng ảnh account hiện hữu hay để ngoài phạm vi. | Trước P3. |
| Routes/API quản trị | Giữ URL đang gọi, kiểm tra base path, phân biệt hoa thường, prefix/plugin, type/method. Demo opt-in sau khi có HTTP test. Users/Roles/Permissions chỉ mở opt-in theo danh sách đã xác nhận tương thích. | Trước mở phạm vi middleware. |
| ErrorController, Pages, scaffold | Dùng xử lý lỗi CakePHP hiện tại nếu đủ hành vi. Chỉ thêm ErrorController nếu tiêu chí lỗi production buộc cần. Chốt dọn /pages, TreeDropdown và file chưa thấy caller dựa trên yêu cầu sử dụng. | Sau chạy kiểm tra trên clone và trước phát hành. |
| Môi trường test | Cấp DB MySQL/MariaDB cô lập và credential test. Nghiệm thu 2 instance độc lập ở cùng host/path theo cách triển khai đã lựa chọn. | Trước test có ghi hoặc chạy migration. |

## P2 — Cài đặt và schema System

1. Xác nhận PHP 8.2, Composer lock, test extensions. Cập nhật manifest nếu cần cho PHP baseline và metadata Starter. Nếu metadata làm lock cũ hash, đồng bộ và kiểm tra diff package để giữ nguyên toàn bộ phiên bản.
2. Chuẩn hóa bootstrap và config mẫu, có nhận diện theo instance, test datasource riêng và startup production với `--no-dev`. Dùng Migrations dependency hiện có và bật theo convention CLI. Bỏ luồng nạp quyền nghiệp vụ khỏi cài DB rỗng.
3. Tạo migration System theo thứ tự bảng cha rồi bảng nối, seed registry và ADMIN theo code. Không tạo tài khoản từ seed. Tạo quản trị tương tác kín và kiểm thử transaction Users/UserRoles. Đối chiếu schema với các Table/Entity quản trị đang giữ.
4. Cập nhật PHPUnit, ignore và CI. Thêm test PHP framework thuần và test có MySQL/MariaDB cô lập. Xác nhận bootstrap fail trước khi ghi nếu datasource test trùng hoặc chưa được cấu hình. Giữ bộ Units đang chạy làm đường chuẩn cho đến P6.

**Qua P2 khi** cài Composer sạch và qua platform requirements, migration/seed chạy trên DB test rỗng, chạy seed lần hai không nhân đôi, tạo quản trị có hash và role, test chuẩn nhận file mới. Source WMS và DB hiện hữu không được dùng làm tiền đề cài đặt.

## P3 — System độc lập và HTTP Core

1. Tách `employee_id` khỏi Users DTO/patch/entity/table/form/JS và loại truy vấn Employees khỏi header. Bù `canView` đúng quyền, kiểm thử active user, password policy, status và transaction role. Giữ `users.delete` chỉ như quyết định tương thích nếu thật sự có caller.
2. Làm Dashboard và trang đăng nhập dùng brand/config. Dọn public action scaffold. Chốt khóa tài khoản và thao tác logout. Kiểm tra trang lỗi production, CSRF, biểu mẫu, route đã sinh ở root/subpath. Bảo toàn version/thứ tự asset.
3. Cố định đường route và JSON route opt-in của các action hợp lệ. Thay hardcode URL trong module quản trị. Đồng nhất hai đường gán role permissions và guard override, giữ `roles.update`. Kiểm thử gán role, người không có quyền, override allow/deny, tài khoản inactive và hai đường ghi quyền.
4. Chuẩn hóa opt-in theo route đã duyệt, dùng chung với auth. Trong thời gian Providers/Units còn dùng tham chiếu, giữ hành vi của hai bộ endpoint. Chưa bật hàng loạt API Admin. Thay render Notify sang text với dữ liệu động.

**Qua P3 khi** login/logout, Users/Roles/Permissions, role override, header và menu cùng chạy trên DB rỗng đã khởi tạo. Kiểm bằng tài khoản ADMIN, user giới hạn và user không có quyền. Kiểm HTTP access trực tiếp lẫn UI, CSRF và lỗi production. Session và config hai app được xác nhận độc lập.

## P4 — DemoCategories

1. Dùng Providers cho layout/URL, Units cho hợp đồng data và test pattern. Tạo model/controller/policy, schema, seed quyền/dữ liệu mẫu, views và script. Tái sử dụng Common, không tạo BaseCrudController hoặc CSS module khi chưa có nhu cầu.
2. Gắn route, menu, permission seed và opt-in JSON cho Demo. Đối chiếu các điểm test trong checklist Providers và báo cáo Units, viết ca tương đương cho demo trên datasource độc lập.
3. Kiểm thử tự động và trình duyệt. Bao phủ lọc `0`, keyword mã/tên, reset, quyền menu/nút, audit, duplicate từ rule/index kể cả row xóa mềm, PUT partial, soft delete, submit liên tiếp, search out-of-order, escape HTML, resize và lỗi JSON/HTML. Kiểm tra 400/401/403/404/405/409/422/500, header `Allow` và request state khi bị từ chối. Chốt quan hệ/khóa cạnh tranh dựa trên schema Demo.

**Qua P4 khi** bộ test và walkthrough trình duyệt của System + Demo đạt, có kết quả lệnh thực tế và không có truy vấn bảng nghiệp vụ WMS. Đây là điều kiện bắt buộc để sang P6.

### Tiến độ Phase 3 — Demo CRUD Module

Phần triển khai đã có đủ schema riêng, script đăng ký bốn mã quyền, route theo DashedRoute, menu, Policy, API, giao diện và bộ test. Chọn SQL theo mẫu Units cho giai đoạn này. Script quyền không cấp quyền cho role hay tài khoản. [Đặc tả DemoCategories](../requirements/demo-categories.md).

| Hạng mục | Kết quả | Bằng chứng |
| --- | --- | --- |
| Routes, menu, Policy và HTTP methods | PASS | Route chuẩn và URL sinh dưới thư mục con, menu theo quyền xem, truy cập chỉ đọc, từ chối ghi và header Allow. Kiểm thử qua CakePHP với ORM mô phỏng. |
| Validation, mô tả nullable, thứ tự và trạng thái 0 | PASS | Kiểm tra trường bắt buộc, khoảng trắng Unicode, kiểu và giới hạn, JSON 422 có lỗi theo field, PUT một phần, filter và payload giữ 0. |
| Mã trùng và audit | PASS | Rule unique tra toàn bảng, cả rule và lỗi driver mô phỏng trả 409. Audit lấy actor từ identity, giữ người tạo ở lần sửa/xóa, Timestamp Behavior cập nhật đúng trường. |
| Xóa mềm và API response | PASS | Xác nhận cờ xóa, finder ẩn dòng, 404 khi dòng không hiển thị, khóa qua query ghi và các response 400/401/403/404/405/409/422/500. Kiểm thử ghi qua ORM mô phỏng. |
| Tái sử dụng Core và kiểm tra mã | PASS | Review Controller/Table/Entity/Policy, hợp đồng SQL, template và JavaScript. Dùng AppController, CrudTablePolicy, API Error Middleware opt-in, các Common Elements và thư viện chung. Lint PHP và PHPCS theo phạm vi module đạt. JavaScript VM mô phỏng xác nhận chuyển giá trị 0, gắn renderer dùng chung, URL và chặn lưu lặp. |
| MySQL/MariaDB test | NOT TESTED | Chưa áp dụng SQL hoặc kiểm tra unique/collation, dữ liệu lưu thật và giao dịch cạnh tranh trên DB. |
| Trình duyệt với giao diện thật | NOT TESTED | Chưa walkthrough reset, modal, hiển thị dữ liệu đã escape, resize và reload grid với runtime Bootstrap/jqxWidgets. |

Kết quả chạy cuối gồm 49 test và 179 assertions cho DemoCategories, 114 test và 437 assertions cho toàn suite. Lỗi fixture Timestamp ban đầu đã được sửa bằng schema trong bộ nhớ. Baseline giao diện dự án vẫn cần đối chiếu vì đặc tả Starter ghi Bootstrap 4 còn asset hiện tải bản 5.0.2.

Code review xác nhận DemoCategories phù hợp làm ứng viên thay Providers. Việc thay mẫu chính thức vẫn chờ hai hạng mục NOT TESTED. Giữ Providers và Units trong thời gian nghiệm thu.

## P5 — Tài liệu và đóng gói

1. Đổi AGENTS/skill thành quy trình CakePHP Starter, cập nhật bốn file development tiếp tục sử dụng và tạo checklist Starter thay checklist Providers. Tạo template yêu cầu, cài đặt và tạo app mới.
2. Ghi hồ sơ asset theo trạng thái xác nhận. Đối chiếu các file lựa chọn giữ, dựa trên đúng nội dung đóng gói và thư mục public. Rà source package, config mẫu và artifact test để phát hiện credential, DSN, dữ liệu thật và tùy chọn local không được mang sang.
3. Lưu bằng chứng test cho hệ thống mới. Ghi rõ khác biệt giữa mock, integration DB và trình duyệt.

## P6 — Dọn WMS sau nghiệm thu Demo

**Tiến độ Phase 5.** DemoCategories đã được chủ dự án nghiệm thu làm mẫu CRUD. Đã gỡ các module Providers/Units và các điểm nối riêng của chúng. Bộ cài mới dùng SQL System và DemoCategories, giữ System Core. Xem [hướng dẫn hiện hành](../setup/installation.md) và [changelog](../../CHANGELOG.md). Các danh sách kế hoạch dưới đây ghi phương án của snapshot trước khi cleanup, gồm cả đường dẫn đã gỡ.

Kiểm tra sau cleanup đạt 67 test và 259 assertions bằng bootstrap ngoại tuyến. Quét source và tài liệu vận hành không còn tham chiếu bắt buộc vào các module đã gỡ. Việc cài mới trên DB rỗng và chạy workflow CI từ xa chưa được thực hiện trong lượt này.

1. Dừng đăng ký danh mục WMS trong menu, routes và map API. Loại Controllers, Table/Entity, Policy, views, JS, SQL quyền/schema, test và tài liệu WMS trong cùng lượt sau P4. Bỏ logo doanh nghiệp khi đã có logo mặc định mới. Giữ hồ sơ tham chiếu tại baseline Git.
2. Xác minh runtime/config/seed chỉ còn System và Demo. Làm sạch tham chiếu `Providers`, `Units`, `providers.*`, `units.*`, `Units.deleteReferences`, `leave_days.*`, Employees, brand và URL vắng asset. Không xóa/bỏ bảng user hay nghiệp vụ ở DB đang chạy. File vắng caller ở nhóm 5 chỉ xử lý sau quyết định tương ứng.
3. Lặp lại cài sạch, test suite, test 2 instance, kiểm tra giao diện và scan Git packaging. Bàn giao danh sách file thực tế, lệnh test, migration cần chạy có chủ đích và các ngoại lệ đã duyệt.

## Danh sách file theo hành động

Các bảng dưới đây là danh sách thực hiện. Với hàng gồm nhiều file, mỗi path đều nhận hành động và lý do của hàng đó. Phụ lục danh mục file ghi riêng từng asset và toàn bộ phần giữ nguyên.

### Giữ nguyên

Giữ tất cả file nhóm 1 của [danh mục file](starter-file-inventory.md#nhóm-1--core-giữ-nguyên), gồm entry point, conventions, ORM quản trị, BasePolicy/CrudTablePolicy, ApiProblemException, view/element dùng chung, Common, CSS và bundle runtime đã khóa. Lý do giữ được ghi từng file trong mục đó. `composer.lock` chỉ cần đồng bộ metadata nếu `composer.json` thay đổi hash, rồi đối chiếu danh sách version. Giữ tài liệu yêu cầu Starter hiện có làm đặc tả, cập nhật quyết định Bootstrap nếu chủ dự án yêu cầu.

### Sửa file hiện có

| Mốc | File | Lý do |
| --- | --- | --- |
| P2 | `composer.json`, `config/app.php`, `config/bootstrap.php`, `config/app_local.example.php`, `config/.env.example`, `src/Console/Installer.php` | Metadata, baseline PHP, cấu hình/salt và thư mục runtime riêng theo app, cài an toàn từ config mẫu. |
| P2 | `src/Command/CreateAdminCommand.php`, `phpunit.xml.dist`, `.gitignore`, `.github/workflows/ci.yml` | Khởi tạo ADMIN an toàn và tái lập test/CI bằng lock, gồm test datasource độc lập. |
| P2–P6 | `src/Application.php`, `config/routes.php`, `config/menu.php`, `src/Middleware/ApiErrorMiddleware.php` | Đăng ký CLI Migrations, endpoint/opt-in, login URL và menu cấu hình. Thêm Demo rồi dọn WMS sau P4. |
| P3 | `src/Controller/AppController.php`, `src/Controller/DashboardController.php`, `templates/Dashboard/index.php` | Đối chiếu identity BIGINT, bỏ dashboard scaffold và giữ landing page dùng chung. |
| P3 | `src/Controller/UsersController.php`, `src/Model/Table/UsersTable.php`, `src/Model/Entity/User.php`, `src/Policy/UsersTablePolicy.php`, `templates/element/Users/form.php` | Tách Employees, sửa quyền view, kiểm tra auth/active, mật khẩu và quy tắc gán role. |
| P3 | `src/Controller/RolesController.php`, `src/Controller/PermissionsController.php`, `src/Policy/RolesTablePolicy.php`, `src/Policy/PermissionsTablePolicy.php`, `src/Service/PermissionService.php` | Đồng bộ quyền quản trị, guard ADMIN, role/override và registry tương ứng. |
| P3 | `src/View/Cell/HeaderAccountCell.php`, `templates/cell/HeaderAccount/display.php`, `templates/Users/login.php`, `templates/layout/default.php`, `templates/layout/login.php`, `templates/element/admin/sidebar.php` | Header Users-only, logout có CSRF theo quyết định, brand/logo/favicon/locale/menu cấu hình và stack hiện có. |
| P3 | `templates/layout/error.php`, `templates/Error/error400.php`, `templates/Error/error500.php` | Thống nhất trang lỗi và dữ liệu công khai ở production. |
| P3 | `templates/Users/index.php`, `templates/Roles/index.php`, `templates/Permissions/index.php`, `webroot/js/modules/users.js`, `webroot/js/modules/roles.js`, `webroot/js/modules/permissions.js` | Reverse routing và tương thích base path, giữ nghiệp vụ. |
| P3 | `webroot/js/common/grid-layout.js`, `webroot/js/common/notify-common.js`, `webroot/css/common/site.controls.css` | Bỏ ví dụ/selector nhân viên, escape notification và giữ API/Common. |
| P5 | `README.md`, `AGENTS.md`, `.github/ISSUE_TEMPLATE.md`, `.github/PULL_REQUEST_TEMPLATE.md` | Hướng dẫn cài Starter, quy chuẩn Codex và issue/PR cùng repo. |
| P5 | `docs/development/api-error-integration.md`, `docs/development/controller-standard.md`, `docs/development/crud-ui-pattern.md`, `docs/development/module-pattern.md` | Đồng bộ tài liệu với route opt-in thật, Demo và module quản trị. |

### Tạo file mới

| Mốc | File | Lý do |
| --- | --- | --- |
| Phase 1 | `docs/planning/starter-analysis.md` | Phân tích, bằng chứng, hardcode và phụ thuộc. |
| Phase 1 | `docs/planning/starter-file-inventory.md` | Danh mục từng file và trạng thái. |
| Phase 1 | `docs/planning/starter-architecture.md` | Kiến trúc, schema và hợp đồng đề xuất. |
| Phase 1 | `docs/planning/starter-implementation-plan.md` | Trình tự, danh sách file, quyết định và nghiệm thu. |
| P2 | `config/Migrations/20261201000000_CreateSystemTables.php` | DDL sáu bảng System cho DB rỗng. |
| P4 | `data/demo_categories.sql` | DDL DemoCategories theo quy ước SQL hiện tại, có unique code và index visible/order. |
| P2 | `config/Seeds/SystemSeed.php` | Seed mã quyền System và vai trò ADMIN theo code. |
| P4 | `data/demo_categories_permissions.sql` | Đăng ký quyền Demo riêng với System. Việc gán quyền dùng quy trình quản trị. |
| P4 | `config/Seeds/DemoCategoriesSeed.php` | Seed dữ liệu demo tổng hợp tùy chọn, không cần tài khoản thật. |
| P4 | `src/Controller/DemoCategoriesController.php` | Trang quản lý và năm action JSON, authorize và whitelist. |
| P4 | `src/Model/Table/DemoCategoriesTable.php` | Timestamp, validation, unique rule, visible/search. |
| P4 | `src/Model/Entity/DemoCategory.php` | Whitelisted field mutable, khóa ID và audit. |
| P4 | `src/Policy/DemoCategoriesTablePolicy.php` | Tái sử dụng CrudTablePolicy với prefix demo_categories. |
| P4 | `templates/DemoCategories/index.php` | Common layout pieces, quyền UI và URL từ Router. |
| P4 | `templates/element/DemoCategories/search.php` | Form search gồm keyword và trạng thái, dùng common toolbar/panel. |
| P4 | `templates/element/DemoCategories/form.php` | Field DemoCategories trong modal dùng chung, không lồng form. |
| P4 | `webroot/js/modules/demo-categories.js` | Grid, tìm kiếm, modal, thao tác CRUD qua Common và Axios. |
| P3 | `webroot/img/starter-logo.svg` | Nhận diện mặc định trung tính khi thay logo doanh nghiệp. |
| P3 | `webroot/img/starter-favicon.svg` | Favicon trung tính, dùng qua config. |
| P2 | `tests/bootstrap.php` | Bootstrap PHPUnit chuẩn, test DB được guard và tách cấu hình local. |
| P2 | `tests/Support/SystemTestData.php` | Dữ liệu tổng hợp quyền và tài khoản cho test DB cô lập. |
| P2 | `tests/TestCase/Integration/StarterInstallTest.php` | Kiểm thử migration/seed trên schema test rỗng và seed chạy lại. |
| P2 | `tests/TestCase/Command/CreateAdminCommandTest.php` | Hash, gán role, nhập và lỗi an toàn, chạy lại. |
| P3 | `tests/TestCase/Controller/UsersAuthenticationTest.php` | Login/logout, CSRF, expired session và account bị khóa. |
| P3 | `tests/TestCase/Controller/SystemAdministrationTest.php` | Users/Roles/Permissions, quyền âm, gán role và transaction. |
| P3 | `tests/TestCase/View/Cell/HeaderAccountCellTest.php` | Hiển thị Users/identity khi thiếu Employees và ảnh. |
| P3 | `tests/TestCase/Service/PermissionServiceTest.php` | Thứ tự ADMIN/override/role, active và default deny. |
| P3–P4 | `tests/TestCase/Middleware/ApiErrorMiddlewareTest.php` | Opt-in, route/method, HTML bypass, 401/403/404/405/5xx và headers. |
| P4 | `tests/TestCase/Controller/DemoCategoriesControllerTest.php`, `tests/TestCase/Controller/DemoCategoriesTestApplication.php` | HTTP, Policy thật và audit qua ORM mô phỏng. Kiểm tra tác động trên DB thật thuộc lượt nghiệm thu riêng. |
| P4 | `tests/TestCase/Model/Table/DemoCategoriesValidationTest.php` | Validation/finder, status 0, duplicate và soft delete. |
| P4 | `tests/common.test.cjs` | Hồi quy Common gồm escape notification và grid/form khi đổi contract liên quan. |
| P5 | `.agents/skills/cakephp-crud/SKILL.md` | Thay skill WMS bằng quy trình CakePHP CRUD với DemoCategories. |
| P5 | `docs/development/starter-acceptance.md` | Checklist Starter và Demo, thay checklist Providers WMS. |
| P1 quyết định / P5 bàn giao | `docs/development/third-party-assets.md` | Danh mục asset có version, source, notice và bằng chứng quyền phân phối. |
| P5 | `docs/requirements/module-template.md` | Mẫu xác nhận schema, permissions, UI, quan hệ và nghiệm thu cho module mới. |
| P5 | `docs/setup/installation.md` | Cài Composer, cấu hình, migrate/seed, tạo quản trị và kiểm tra khởi động. |
| P5 | `docs/setup/new-application.md` | Tạo instance độc lập, thay brand và tháo Demo nếu cần. |

Tên timestamp migration là đề xuất và có thể được đổi theo quy ước khi triển khai. Nếu framework không đáp ứng hợp đồng lỗi HTML đã nghiệm thu, bổ sung có điều kiện `src/Controller/ErrorController.php` ở P3, sau khi xác minh entry point và test. Asset icon chỉ được bổ sung sau xác nhận nguồn/quyền, hoặc cập nhật layout sang bộ icon đã được duyệt.

### Loại file sau P4

| File | Lý do |
| --- | --- |
| `src/Controller/ProvidersController.php`, `src/Model/Table/ProvidersTable.php`, `src/Model/Entity/Provider.php`, `src/Policy/ProvidersTablePolicy.php` | Gỡ nghiệp vụ nhà cung cấp khi có Demo thay thế mẫu. |
| `templates/Providers/index.php`, `templates/element/Providers/filters.php`, `templates/element/Providers/form.php`, `templates/element/Providers/search.php`, `webroot/js/modules/providers.js` | Gỡ trang, field và API consumer Providers. |
| `src/Controller/UnitsController.php`, `src/Model/Table/UnitsTable.php`, `src/Model/Entity/Unit.php`, `src/Policy/UnitsTablePolicy.php` | Gỡ danh mục đơn vị tính và delete guard theo quan hệ WMS. |
| `templates/Units/index.php`, `templates/element/Units/filters.php`, `templates/element/Units/form.php`, `templates/element/Units/search.php`, `webroot/js/modules/units.js` | Gỡ trang, field và API consumer Units. |
| `data/units.sql`, `data/units_permissions.sql`, `data/update.sql` | Gỡ DDL/quyền nghiệp vụ và SQL hỗn hợp sau khi migration/seed System thay thế phần dùng chung. |
| `tests/TestCase/Controller/UnitsControllerTest.php`, `tests/TestCase/Controller/UnitsTestApplication.php`, `tests/TestCase/Model/Table/UnitsValidationTest.php`, `tests/units-bootstrap.php` | Thay coverage mẫu bằng test Demo và System, giữ baseline lịch sử. |
| `webroot/img/logo-siam-white.png` | Bỏ tài nguyên nhận diện doanh nghiệp sau khi layout dùng config/logo trung tính. |
| `.agents/skills/wms-crud/SKILL.md`, `docs/requirements/units.md`, `docs/development/providers-acceptance.md`, `TEST-RESULTS.txt` | Thay quy chuẩn/checklist/test record WMS bằng tài liệu Starter và bằng chứng mới. |

### Chưa có quyết định giữ hoặc loại

Xem [nhóm 5 của danh mục file](starter-file-inventory.md#nhóm-5--chờ-xác-nhận) cho từng file Pcoded, jqxWidgets, workflow stale, page scaffold, favicon, TreeDropdown và phần CSS/constant chưa thấy caller. File môi trường local, thư mục runtime và artifact cài trên máy được liệt kê riêng để loại khỏi gói phát hành. Việc loại khỏi gói không yêu cầu xóa các file local đang sử dụng.

## Bằng chứng cần bàn giao khi hoàn thành Starter

- Composer install theo lock trên workspace sạch và kiểm tra `--no-dev` với config production test. Kèm PHP/version, DSN đã che, DB engine/version, schema target và lệnh migration/seed thực tế.
- Kết quả PHPUnit nhóm không DB và nhóm DB thật, kiểm tra Common JS, PHP syntax, coding standard theo repo và test frontend. Ghi ca nào chạy thật, mock, chưa chạy hoặc thất bại.
- Hồ sơ menu, Policy/API, auth, CSRF, header, trạng thái tài khoản, Demo data/validation và lỗi JSON/HTML. Có bằng chứng hai app không dùng chung DB, session và cache.
- Danh sách file thực tế, Git diff sạch whitespace, provenance asset và scan cấu hình đóng gói. Chỉ đánh dấu đạt khi có kết quả.
