# Danh mục file CakePHP Application Starter

Mốc Git `a80043d`. Mỗi file trong cây Git ban đầu được ghi đúng một lần trong các nhóm 1, 2, 3 và 5. Nhóm 4 gồm các file tạo mới. File yêu cầu do người dùng chuẩn bị, file local và đường dẫn vắng được ghi riêng. Tên path dùng dấu `/` theo quy ước Git.

| Nhóm | Số lượng |
| --- | ---: |
| 1. Giữ nguyên, tracked | 112 |
| 2. Sửa, tracked | 53 |
| 3. Loại sau nghiệm thu, tracked | 30 |
| 4. Tạo mới, gồm bốn tài liệu Phase 1 | 37 |
| 5. Chờ xác nhận, tracked | 555 |
| **Tổng tracked ở baseline** | **750** |

[Phân tích](starter-analysis.md) nêu căn cứ cho phân nhóm. [Kế hoạch triển khai](starter-implementation-plan.md) nêu thứ tự áp dụng.

## Nhóm 1 — Core giữ nguyên

Giữ file và hợp đồng hiện tại. Kiểm thử hồi quy khi đổi route, bố cục tải tài nguyên và bootstrap.

| File | Hành động | Lý do |
| --- | --- | --- |
| `.editorconfig` | Giữ nguyên | Giữ quy tắc định dạng và phân tích tĩnh của repo. |
| `.gitattributes` | Giữ nguyên | Giữ quy tắc định dạng và phân tích tĩnh của repo. |
| `.github/dependabot.yml` | Giữ nguyên | Tiếp tục theo dõi dependency Composer theo cấu hình hiện tại. |
| `.htaccess` | Giữ nguyên | Giữ entry point và quy ước chạy CakePHP hiện tại. |
| `bin/bash_completion.sh` | Giữ nguyên | Giữ entry point và quy ước chạy CakePHP hiện tại. |
| `bin/cake` | Giữ nguyên | Giữ entry point và quy ước chạy CakePHP hiện tại. |
| `bin/cake.bat` | Giữ nguyên | Giữ entry point và quy ước chạy CakePHP hiện tại. |
| `bin/cake.php` | Giữ nguyên | Giữ entry point và quy ước chạy CakePHP hiện tại. |
| `composer.lock` | Giữ nguyên | Giữ phiên bản khóa hiện tại. Nếu chỉnh metadata cấp root, chỉ đồng bộ hash khi cần. |
| `config/bootstrap_cli.php` | Giữ nguyên | Giữ bootstrap CLI và override log hiện có, kiểm tra đường dẫn log trong nghiệm thu. |
| `config/paths.php` | Giữ nguyên | Giữ entry point và quy ước chạy CakePHP hiện tại. |
| `config/schema/i18n.sql` | Giữ nguyên | Giữ schema framework cho chế độ dịch/session DB tùy chọn. |
| `config/schema/sessions.sql` | Giữ nguyên | Giữ schema framework cho chế độ dịch/session DB tùy chọn. |
| `index.php` | Giữ nguyên | Giữ entry point và quy ước chạy CakePHP hiện tại. |
| `phpcs.xml` | Giữ nguyên | Giữ quy tắc định dạng và phân tích tĩnh của repo. |
| `phpstan.neon` | Giữ nguyên | Giữ quy tắc định dạng và phân tích tĩnh của repo. |
| `plugins/.gitkeep` | Giữ nguyên | Giữ chỗ cho cấu trúc mở rộng hiện có. |
| `psalm.xml` | Giữ nguyên | Giữ quy tắc định dạng và phân tích tĩnh của repo. |
| `resources/.gitkeep` | Giữ nguyên | Giữ chỗ cho cấu trúc mở rộng hiện có. |
| `src/Controller/Component/.gitkeep` | Giữ nguyên | Giữ chỗ cho cấu trúc mở rộng hiện có. |
| `src/Exception/ApiProblemException.php` | Giữ nguyên | Giữ loại exception cho thông báo nghiệp vụ công khai. |
| `src/Model/Behavior/.gitkeep` | Giữ nguyên | Giữ chỗ cho cấu trúc mở rộng hiện có. |
| `src/Model/Entity/Permission.php` | Giữ nguyên | Giữ bảng/association và entity quản trị hiện có, đối chiếu schema bằng kiểm thử. |
| `src/Model/Entity/Role.php` | Giữ nguyên | Giữ bảng/association và entity quản trị hiện có, đối chiếu schema bằng kiểm thử. |
| `src/Model/Entity/RolePermission.php` | Giữ nguyên | Giữ bảng/association và entity quản trị hiện có, đối chiếu schema bằng kiểm thử. |
| `src/Model/Entity/UserPermission.php` | Giữ nguyên | Giữ bảng/association và entity quản trị hiện có, đối chiếu schema bằng kiểm thử. |
| `src/Model/Entity/UserRole.php` | Giữ nguyên | Giữ bảng/association và entity quản trị hiện có, đối chiếu schema bằng kiểm thử. |
| `src/Model/Table/PermissionsTable.php` | Giữ nguyên | Giữ bảng/association và entity quản trị hiện có, đối chiếu schema bằng kiểm thử. |
| `src/Model/Table/RolePermissionsTable.php` | Giữ nguyên | Giữ bảng/association và entity quản trị hiện có, đối chiếu schema bằng kiểm thử. |
| `src/Model/Table/RolesTable.php` | Giữ nguyên | Giữ bảng/association và entity quản trị hiện có, đối chiếu schema bằng kiểm thử. |
| `src/Model/Table/UserPermissionsTable.php` | Giữ nguyên | Giữ bảng/association và entity quản trị hiện có, đối chiếu schema bằng kiểm thử. |
| `src/Model/Table/UserRolesTable.php` | Giữ nguyên | Giữ bảng/association và entity quản trị hiện có, đối chiếu schema bằng kiểm thử. |
| `src/Policy/BasePolicy.php` | Giữ nguyên | Giữ ánh xạ identity → PermissionService dùng chung. |
| `src/Policy/CrudTablePolicy.php` | Giữ nguyên | Giữ hợp đồng CRUD và alias legacy `canUpdate` trong giai đoạn chuyển đổi. |
| `src/View/AjaxView.php` | Giữ nguyên | Giữ view CakePHP, flash và email mặc định. |
| `src/View/AppView.php` | Giữ nguyên | Giữ view CakePHP, flash và email mặc định. |
| `src/View/Cell/.gitkeep` | Giữ nguyên | Giữ chỗ cho cấu trúc mở rộng hiện có. |
| `src/View/Helper/.gitkeep` | Giữ nguyên | Giữ chỗ cho cấu trúc mở rộng hiện có. |
| `templates/cell/.gitkeep` | Giữ nguyên | Giữ chỗ cho cấu trúc mở rộng hiện có. |
| `templates/element/Permissions/search.php` | Giữ nguyên | Giữ kết cấu HTML và field quản trị đang dùng. |
| `templates/element/Roles/form.php` | Giữ nguyên | Giữ kết cấu HTML và field quản trị đang dùng. |
| `templates/element/Roles/search.php` | Giữ nguyên | Giữ kết cấu HTML và field quản trị đang dùng. |
| `templates/element/Users/reset_password.php` | Giữ nguyên | Giữ kết cấu HTML và field quản trị đang dùng. |
| `templates/element/Users/search.php` | Giữ nguyên | Giữ kết cấu HTML và field quản trị đang dùng. |
| `templates/element/admin/crud_modal.php` | Giữ nguyên | Giữ element giao diện cũ còn caller ở module quản trị, kiểm thử với Bootstrap thực tế. |
| `templates/element/common/crud_toolbar.php` | Giữ nguyên | Giữ cấu trúc CRUD dùng chung và xác minh modal với Bootstrap hiện tại. |
| `templates/element/common/grid_container.php` | Giữ nguyên | Giữ cấu trúc CRUD dùng chung và xác minh modal với Bootstrap hiện tại. |
| `templates/element/common/modal_form.php` | Giữ nguyên | Giữ cấu trúc CRUD dùng chung và xác minh modal với Bootstrap hiện tại. |
| `templates/element/common/page_header.php` | Giữ nguyên | Giữ cấu trúc CRUD dùng chung và xác minh modal với Bootstrap hiện tại. |
| `templates/element/common/search_panel.php` | Giữ nguyên | Giữ cấu trúc CRUD dùng chung và xác minh modal với Bootstrap hiện tại. |
| `templates/element/flash/default.php` | Giữ nguyên | Giữ view CakePHP, flash và email mặc định. |
| `templates/element/flash/error.php` | Giữ nguyên | Giữ view CakePHP, flash và email mặc định. |
| `templates/element/flash/info.php` | Giữ nguyên | Giữ view CakePHP, flash và email mặc định. |
| `templates/element/flash/success.php` | Giữ nguyên | Giữ view CakePHP, flash và email mặc định. |
| `templates/element/flash/warning.php` | Giữ nguyên | Giữ view CakePHP, flash và email mặc định. |
| `templates/email/html/default.php` | Giữ nguyên | Giữ view CakePHP, flash và email mặc định. |
| `templates/email/text/default.php` | Giữ nguyên | Giữ view CakePHP, flash và email mặc định. |
| `templates/layout/ajax.php` | Giữ nguyên | Giữ view CakePHP, flash và email mặc định. |
| `templates/layout/email/html/default.php` | Giữ nguyên | Giữ view CakePHP, flash và email mặc định. |
| `templates/layout/email/text/default.php` | Giữ nguyên | Giữ view CakePHP, flash và email mặc định. |
| `webroot/.htaccess` | Giữ nguyên | Giữ entry point và quy ước chạy CakePHP hiện tại. |
| `webroot/assets/axios/axios.min.js` | Giữ nguyên | Giữ phiên bản runtime và ghi nhận nguồn, giấy phép khi đóng gói. |
| `webroot/assets/moment/moment.js` | Giữ nguyên | Giữ phiên bản runtime và ghi nhận nguồn, giấy phép khi đóng gói. |
| `webroot/assets/sweetalert2/sweetalert2.js` | Giữ nguyên | Giữ phiên bản runtime và ghi nhận nguồn, giấy phép khi đóng gói. |
| `webroot/css/cake.css` | Giữ nguyên | Giữ tập tin framework/thư viện và thông báo bản quyền hiện có. |
| `webroot/css/common/crud-ui.css` | Giữ nguyên | Giữ cấu trúc CRUD dùng chung và xác minh modal với Bootstrap hiện tại. |
| `webroot/css/common/site.custom.css` | Giữ nguyên | Giữ CSS module quản trị và các style dùng chung đang tải. |
| `webroot/css/fonts.css` | Giữ nguyên | Giữ tập tin framework/thư viện và thông báo bản quyền hiện có. |
| `webroot/css/login.css` | Giữ nguyên | Giữ CSS module quản trị và các style dùng chung đang tải. |
| `webroot/css/milligram.min.css` | Giữ nguyên | Giữ tập tin framework/thư viện và thông báo bản quyền hiện có. |
| `webroot/css/modules/permissions.css` | Giữ nguyên | Giữ CSS module quản trị và các style dùng chung đang tải. |
| `webroot/css/modules/roles.css` | Giữ nguyên | Giữ CSS module quản trị và các style dùng chung đang tải. |
| `webroot/css/modules/users.css` | Giữ nguyên | Giữ CSS module quản trị và các style dùng chung đang tải. |
| `webroot/css/normalize.min.css` | Giữ nguyên | Giữ tập tin framework/thư viện và thông báo bản quyền hiện có. |
| `webroot/css/pnotify/pnotify.brighttheme.css` | Giữ nguyên | Giữ PNotify 3.0.0 và file companion theo phiên bản hiện tại. |
| `webroot/css/pnotify/pnotify.buttons.css` | Giữ nguyên | Giữ PNotify 3.0.0 và file companion theo phiên bản hiện tại. |
| `webroot/css/pnotify/pnotify.css` | Giữ nguyên | Giữ PNotify 3.0.0 và file companion theo phiên bản hiện tại. |
| `webroot/css/pnotify/pnotify.history.css` | Giữ nguyên | Giữ PNotify 3.0.0 và file companion theo phiên bản hiện tại. |
| `webroot/css/pnotify/pnotify.mobile.css` | Giữ nguyên | Giữ PNotify 3.0.0 và file companion theo phiên bản hiện tại. |
| `webroot/font/Raleway-License.txt` | Giữ nguyên | Giữ tập tin framework/thư viện và thông báo bản quyền hiện có. |
| `webroot/font/cakedingbats-webfont.eot` | Giữ nguyên | Giữ font scaffold và thông báo bản quyền liên quan, đối chiếu hồ sơ tài nguyên. |
| `webroot/font/cakedingbats-webfont.svg` | Giữ nguyên | Giữ font scaffold và thông báo bản quyền liên quan, đối chiếu hồ sơ tài nguyên. |
| `webroot/font/cakedingbats-webfont.ttf` | Giữ nguyên | Giữ font scaffold và thông báo bản quyền liên quan, đối chiếu hồ sơ tài nguyên. |
| `webroot/font/cakedingbats-webfont.woff` | Giữ nguyên | Giữ font scaffold và thông báo bản quyền liên quan, đối chiếu hồ sơ tài nguyên. |
| `webroot/font/cakedingbats-webfont.woff2` | Giữ nguyên | Giữ font scaffold và thông báo bản quyền liên quan, đối chiếu hồ sơ tài nguyên. |
| `webroot/font/raleway-400-cyrillic-ext.woff2` | Giữ nguyên | Giữ font scaffold và thông báo bản quyền liên quan, đối chiếu hồ sơ tài nguyên. |
| `webroot/font/raleway-400-cyrillic.woff2` | Giữ nguyên | Giữ font scaffold và thông báo bản quyền liên quan, đối chiếu hồ sơ tài nguyên. |
| `webroot/font/raleway-400-latin-ext.woff2` | Giữ nguyên | Giữ font scaffold và thông báo bản quyền liên quan, đối chiếu hồ sơ tài nguyên. |
| `webroot/font/raleway-400-latin.woff2` | Giữ nguyên | Giữ font scaffold và thông báo bản quyền liên quan, đối chiếu hồ sơ tài nguyên. |
| `webroot/font/raleway-400-vietnamese.woff2` | Giữ nguyên | Giữ font scaffold và thông báo bản quyền liên quan, đối chiếu hồ sơ tài nguyên. |
| `webroot/font/raleway-700-cyrillic-ext.woff2` | Giữ nguyên | Giữ font scaffold và thông báo bản quyền liên quan, đối chiếu hồ sơ tài nguyên. |
| `webroot/font/raleway-700-cyrillic.woff2` | Giữ nguyên | Giữ font scaffold và thông báo bản quyền liên quan, đối chiếu hồ sơ tài nguyên. |
| `webroot/font/raleway-700-latin-ext.woff2` | Giữ nguyên | Giữ font scaffold và thông báo bản quyền liên quan, đối chiếu hồ sơ tài nguyên. |
| `webroot/font/raleway-700-latin.woff2` | Giữ nguyên | Giữ font scaffold và thông báo bản quyền liên quan, đối chiếu hồ sơ tài nguyên. |
| `webroot/font/raleway-700-vietnamese.woff2` | Giữ nguyên | Giữ font scaffold và thông báo bản quyền liên quan, đối chiếu hồ sơ tài nguyên. |
| `webroot/index.php` | Giữ nguyên | Giữ entry point và quy ước chạy CakePHP hiện tại. |
| `webroot/js/.gitkeep` | Giữ nguyên | Giữ chỗ cho cấu trúc mở rộng hiện có. |
| `webroot/js/common/axios-config.js` | Giữ nguyên | Giữ hợp đồng Common đang dùng, phiên bản hiện tại và thứ tự load tương đối. |
| `webroot/js/common/crud-ui.js` | Giữ nguyên | Giữ hợp đồng Common đang dùng, phiên bản hiện tại và thứ tự load tương đối. |
| `webroot/js/common/crud.js` | Giữ nguyên | Giữ hợp đồng Common đang dùng, phiên bản hiện tại và thứ tự load tương đối. |
| `webroot/js/common/form.js` | Giữ nguyên | Giữ hợp đồng Common đang dùng, phiên bản hiện tại và thứ tự load tương đối. |
| `webroot/js/common/grid-common.js` | Giữ nguyên | Giữ hợp đồng Common đang dùng, phiên bản hiện tại và thứ tự load tương đối. |
| `webroot/js/common/jqx-common.js` | Giữ nguyên | Giữ hợp đồng Common đang dùng, phiên bản hiện tại và thứ tự load tương đối. |
| `webroot/js/pnotify/pnotify.animate.js` | Giữ nguyên | Giữ PNotify 3.0.0 và file companion theo phiên bản hiện tại. |
| `webroot/js/pnotify/pnotify.buttons.js` | Giữ nguyên | Giữ PNotify 3.0.0 và file companion theo phiên bản hiện tại. |
| `webroot/js/pnotify/pnotify.callbacks.js` | Giữ nguyên | Giữ PNotify 3.0.0 và file companion theo phiên bản hiện tại. |
| `webroot/js/pnotify/pnotify.confirm.js` | Giữ nguyên | Giữ PNotify 3.0.0 và file companion theo phiên bản hiện tại. |
| `webroot/js/pnotify/pnotify.desktop.js` | Giữ nguyên | Giữ PNotify 3.0.0 và file companion theo phiên bản hiện tại. |
| `webroot/js/pnotify/pnotify.history.js` | Giữ nguyên | Giữ PNotify 3.0.0 và file companion theo phiên bản hiện tại. |
| `webroot/js/pnotify/pnotify.js` | Giữ nguyên | Giữ PNotify 3.0.0 và file companion theo phiên bản hiện tại. |
| `webroot/js/pnotify/pnotify.mobile.js` | Giữ nguyên | Giữ PNotify 3.0.0 và file companion theo phiên bản hiện tại. |
| `webroot/js/pnotify/pnotify.nonblock.js` | Giữ nguyên | Giữ PNotify 3.0.0 và file companion theo phiên bản hiện tại. |

### Yêu cầu có sẵn ngoài baseline Git

Giữ `docs/requirements/application-starter.md` làm đầu vào. File đã có trong workspace trước Phase 1 và không được sửa trong lượt này.

## Nhóm 2 — Core tổng quát hóa

Giữ chức năng đã có và thay phần phụ thuộc WMS, môi trường cục bộ hoặc các điểm thiếu có liên quan đến Starter.

| File | Hành động | Lý do |
| --- | --- | --- |
| `.github/ISSUE_TEMPLATE.md` | Sửa | Thay mô tả repo upstream bằng hướng dẫn mở issue/PR của Starter. |
| `.github/PULL_REQUEST_TEMPLATE.md` | Sửa | Thay mô tả repo upstream bằng hướng dẫn mở issue/PR của Starter. |
| `.github/workflows/ci.yml` | Sửa | Thay nhánh CI cũ bằng nhánh thực tế, dùng lock và test datasource cô lập. |
| `.gitignore` | Sửa | Mở theo dõi bộ test Starter và bảo vệ file môi trường, cache, dữ liệu xuất. |
| `AGENTS.md` | Sửa | Tổng quát hóa phạm vi, mẫu tham chiếu và nghiệm thu cho Starter. |
| `README.md` | Sửa | Tổng quát hóa phạm vi, mẫu tham chiếu và nghiệm thu cho Starter. |
| `composer.json` | Sửa | Đổi metadata app và baseline PHP 8.2, giữ phiên bản dependency đã khóa. |
| `config/.env.example` | Sửa | Chuẩn hóa config mẫu, nhận diện, cách nạp biến và định danh riêng cho mỗi app. |
| `config/app.php` | Sửa | Chuẩn hóa config mẫu, nhận diện, cách nạp biến và định danh riêng cho mỗi app. |
| `config/app_local.example.php` | Sửa | Chuẩn hóa config mẫu, nhận diện, cách nạp biến và định danh riêng cho mỗi app. |
| `config/bootstrap.php` | Sửa | Chuẩn hóa config mẫu, nhận diện, cách nạp biến và định danh riêng cho mỗi app. |
| `config/menu.php` | Sửa | Khai báo route có tên, đưa menu về System + Demo, dùng chung opt-in và giữ chuỗi middleware. |
| `config/routes.php` | Sửa | Khai báo route có tên, đưa menu về System + Demo, dùng chung opt-in và giữ chuỗi middleware. |
| `docs/development/api-error-integration.md` | Sửa | Tổng quát hóa phạm vi, mẫu tham chiếu và nghiệm thu cho Starter. |
| `docs/development/controller-standard.md` | Sửa | Tổng quát hóa phạm vi, mẫu tham chiếu và nghiệm thu cho Starter. |
| `docs/development/crud-ui-pattern.md` | Sửa | Tổng quát hóa phạm vi, mẫu tham chiếu và nghiệm thu cho Starter. |
| `docs/development/module-pattern.md` | Sửa | Tổng quát hóa phạm vi, mẫu tham chiếu và nghiệm thu cho Starter. |
| `phpunit.xml.dist` | Sửa | Trỏ đến bootstrap test chuẩn bị mới và chạy theo nhóm có/không database. |
| `src/Application.php` | Sửa | Khai báo route có tên, đưa menu về System + Demo, dùng chung opt-in và giữ chuỗi middleware. |
| `src/Command/CreateAdminCommand.php` | Sửa | Tạo tài khoản đầu tiên từ ADMIN seed, nhập kín, hash và lưu quan hệ nguyên tử. |
| `src/Console/Installer.php` | Sửa | Chuẩn hóa config mẫu, nhận diện, cách nạp biến và định danh riêng cho mỗi app. |
| `src/Controller/AppController.php` | Sửa | Giữ helper hiện tại, đối chiếu phạm vi ID INT/BIGINT của identity với schema System. |
| `src/Controller/DashboardController.php` | Sửa | Giữ Dashboard index, dọn action scaffold và cấu hình trang chủ. |
| `src/Controller/PermissionsController.php` | Sửa | Đồng nhất bảo vệ ADMIN và quyền gán vai trò/quyền giữa hai luồng quản trị. |
| `src/Controller/RolesController.php` | Sửa | Đồng nhất bảo vệ ADMIN và quyền gán vai trò/quyền giữa hai luồng quản trị. |
| `src/Controller/UsersController.php` | Sửa | Giữ chức năng Users, bỏ phụ thuộc nhân viên và bổ sung kiểm tra tài khoản/auth còn thiếu. |
| `src/Middleware/ApiErrorMiddleware.php` | Sửa | Khai báo route có tên, đưa menu về System + Demo, dùng chung opt-in và giữ chuỗi middleware. |
| `src/Model/Entity/User.php` | Sửa | Giữ chức năng Users, bỏ phụ thuộc nhân viên và bổ sung kiểm tra tài khoản/auth còn thiếu. |
| `src/Model/Table/UsersTable.php` | Sửa | Giữ chức năng Users, bỏ phụ thuộc nhân viên và bổ sung kiểm tra tài khoản/auth còn thiếu. |
| `src/Policy/PermissionsTablePolicy.php` | Sửa | Giữ quyền legacy `roles.update` trong baseline, đối chiếu policy/api và tương thích khi sửa. |
| `src/Policy/RolesTablePolicy.php` | Sửa | Giữ quyền legacy `roles.update` trong baseline, đối chiếu policy/api và tương thích khi sửa. |
| `src/Policy/UsersTablePolicy.php` | Sửa | Giữ chức năng Users, bỏ phụ thuộc nhân viên và bổ sung kiểm tra tài khoản/auth còn thiếu. |
| `src/Service/PermissionService.php` | Sửa | Đồng nhất bảo vệ ADMIN và quyền gán vai trò/quyền giữa hai luồng quản trị. |
| `src/View/Cell/HeaderAccountCell.php` | Sửa | Dùng thông tin Users và identity trong header, thêm CSRF vào thao tác đăng xuất theo quyết định. |
| `templates/Dashboard/index.php` | Sửa | Giữ Dashboard index, dọn action scaffold và cấu hình trang chủ. |
| `templates/Error/error400.php` | Sửa | Giữ trang lỗi framework, làm sạch render production và kiểm thử 4xx/5xx HTML. |
| `templates/Error/error500.php` | Sửa | Giữ trang lỗi framework, làm sạch render production và kiểm thử 4xx/5xx HTML. |
| `templates/Permissions/index.php` | Sửa | Giữ cấu trúc trang và quyền, sinh URL bằng Router để truyền vào view và JS. |
| `templates/Roles/index.php` | Sửa | Giữ cấu trúc trang và quyền, sinh URL bằng Router để truyền vào view và JS. |
| `templates/Users/index.php` | Sửa | Giữ cấu trúc trang và quyền, sinh URL bằng Router để truyền vào view và JS. |
| `templates/Users/login.php` | Sửa | Dùng nhận diện và route cấu hình, giữ bố cục và thứ tự tải thư viện. |
| `templates/cell/HeaderAccount/display.php` | Sửa | Dùng thông tin Users và identity trong header, thêm CSRF vào thao tác đăng xuất theo quyết định. |
| `templates/element/Users/form.php` | Sửa | Bỏ field liên kết nhân viên khỏi form tài khoản. |
| `templates/element/admin/sidebar.php` | Sửa | Giữ sidebar, đổi nguồn menu theo convention Starter và đối chiếu quyền. |
| `templates/layout/default.php` | Sửa | Dùng nhận diện và route cấu hình, giữ bố cục và thứ tự tải thư viện. |
| `templates/layout/error.php` | Sửa | Dùng nhận diện và route cấu hình, giữ bố cục và thứ tự tải thư viện. |
| `templates/layout/login.php` | Sửa | Dùng nhận diện và route cấu hình, giữ bố cục và thứ tự tải thư viện. |
| `webroot/css/common/site.controls.css` | Sửa | Giữ TreeDropdown CSS chung và bỏ selector cây tổ chức nhân viên sau kiểm tra consumer. |
| `webroot/js/common/grid-layout.js` | Sửa | Giữ GridLayout, thay ví dụ `gridEmployees` bằng ví dụ trung tính. |
| `webroot/js/common/notify-common.js` | Sửa | Giữ API thông báo, render nội dung động dưới dạng text và kiểm thử hồi quy. |
| `webroot/js/modules/permissions.js` | Sửa | Giữ cấu trúc trang và quyền, sinh URL bằng Router để truyền vào view và JS. |
| `webroot/js/modules/roles.js` | Sửa | Giữ cấu trúc trang và quyền, sinh URL bằng Router để truyền vào view và JS. |
| `webroot/js/modules/users.js` | Sửa | Giữ cấu trúc trang và quyền, sinh URL bằng Router để truyền vào view và JS. |

## Nhóm 3 — Loại sau nghiệm thu Demo

Providers và Units là nguồn tham chiếu đến khi DemoCategories được nghiệm thu. Các path này chỉ được gỡ ở clone Starter trong P6.

| File | Hành động | Lý do |
| --- | --- | --- |
| `.agents/skills/wms-crud/SKILL.md` | Loại sau P4 | Thay hướng dẫn CRUD và kết quả lịch sử bằng skill/checklist Starter sau nghiệm thu Demo. |
| `TEST-RESULTS.txt` | Loại sau P4 | Thay hướng dẫn CRUD và kết quả lịch sử bằng skill/checklist Starter sau nghiệm thu Demo. |
| `data/units.sql` | Loại sau P4 | Loại khỏi Starter sau khi DemoCategories đạt nghiệm thu, giữ lịch sử ở baseline WMS. |
| `data/units_permissions.sql` | Loại sau P4 | Loại khỏi Starter sau khi DemoCategories đạt nghiệm thu, giữ lịch sử ở baseline WMS. |
| `data/update.sql` | Loại sau P4 | Thay bằng migration/seed độc lập đã nghiệm thu, bỏ seed `leave_days` và gán ID vai trò cố định. |
| `docs/development/providers-acceptance.md` | Loại sau P4 | Loại khỏi Starter sau khi DemoCategories đạt nghiệm thu, giữ lịch sử ở baseline WMS. |
| `docs/requirements/units.md` | Loại sau P4 | Loại khỏi Starter sau khi DemoCategories đạt nghiệm thu, giữ lịch sử ở baseline WMS. |
| `src/Controller/ProvidersController.php` | Loại sau P4 | Loại khỏi Starter sau khi DemoCategories đạt nghiệm thu, giữ lịch sử ở baseline WMS. |
| `src/Controller/UnitsController.php` | Loại sau P4 | Loại khỏi Starter sau khi DemoCategories đạt nghiệm thu, giữ lịch sử ở baseline WMS. |
| `src/Model/Entity/Provider.php` | Loại sau P4 | Loại khỏi Starter sau khi DemoCategories đạt nghiệm thu, giữ lịch sử ở baseline WMS. |
| `src/Model/Entity/Unit.php` | Loại sau P4 | Loại khỏi Starter sau khi DemoCategories đạt nghiệm thu, giữ lịch sử ở baseline WMS. |
| `src/Model/Table/ProvidersTable.php` | Loại sau P4 | Loại khỏi Starter sau khi DemoCategories đạt nghiệm thu, giữ lịch sử ở baseline WMS. |
| `src/Model/Table/UnitsTable.php` | Loại sau P4 | Loại khỏi Starter sau khi DemoCategories đạt nghiệm thu, giữ lịch sử ở baseline WMS. |
| `src/Policy/ProvidersTablePolicy.php` | Loại sau P4 | Loại khỏi Starter sau khi DemoCategories đạt nghiệm thu, giữ lịch sử ở baseline WMS. |
| `src/Policy/UnitsTablePolicy.php` | Loại sau P4 | Loại khỏi Starter sau khi DemoCategories đạt nghiệm thu, giữ lịch sử ở baseline WMS. |
| `templates/Providers/index.php` | Loại sau P4 | Loại khỏi Starter sau khi DemoCategories đạt nghiệm thu, giữ lịch sử ở baseline WMS. |
| `templates/Units/index.php` | Loại sau P4 | Loại khỏi Starter sau khi DemoCategories đạt nghiệm thu, giữ lịch sử ở baseline WMS. |
| `templates/element/Providers/filters.php` | Loại sau P4 | Loại khỏi Starter sau khi DemoCategories đạt nghiệm thu, giữ lịch sử ở baseline WMS. |
| `templates/element/Providers/form.php` | Loại sau P4 | Loại khỏi Starter sau khi DemoCategories đạt nghiệm thu, giữ lịch sử ở baseline WMS. |
| `templates/element/Providers/search.php` | Loại sau P4 | Loại khỏi Starter sau khi DemoCategories đạt nghiệm thu, giữ lịch sử ở baseline WMS. |
| `templates/element/Units/filters.php` | Loại sau P4 | Loại khỏi Starter sau khi DemoCategories đạt nghiệm thu, giữ lịch sử ở baseline WMS. |
| `templates/element/Units/form.php` | Loại sau P4 | Loại khỏi Starter sau khi DemoCategories đạt nghiệm thu, giữ lịch sử ở baseline WMS. |
| `templates/element/Units/search.php` | Loại sau P4 | Loại khỏi Starter sau khi DemoCategories đạt nghiệm thu, giữ lịch sử ở baseline WMS. |
| `tests/TestCase/Controller/UnitsControllerTest.php` | Loại sau P4 | Loại khỏi Starter sau khi DemoCategories đạt nghiệm thu, giữ lịch sử ở baseline WMS. |
| `tests/TestCase/Controller/UnitsTestApplication.php` | Loại sau P4 | Loại khỏi Starter sau khi DemoCategories đạt nghiệm thu, giữ lịch sử ở baseline WMS. |
| `tests/TestCase/Model/Table/UnitsValidationTest.php` | Loại sau P4 | Loại khỏi Starter sau khi DemoCategories đạt nghiệm thu, giữ lịch sử ở baseline WMS. |
| `tests/units-bootstrap.php` | Loại sau P4 | Loại khỏi Starter sau khi DemoCategories đạt nghiệm thu, giữ lịch sử ở baseline WMS. |
| `webroot/img/logo-siam-white.png` | Loại sau P4 | Loại nhận diện doanh nghiệp khi layout đã dùng logo cấu hình. |
| `webroot/js/modules/providers.js` | Loại sau P4 | Loại khỏi Starter sau khi DemoCategories đạt nghiệm thu, giữ lịch sử ở baseline WMS. |
| `webroot/js/modules/units.js` | Loại sau P4 | Loại khỏi Starter sau khi DemoCategories đạt nghiệm thu, giữ lịch sử ở baseline WMS. |

## Nhóm 4 — Tạo mới

Tên file migration và thứ tự được đề xuất cho baseline Starter. Bốn file ở Phase 1 là deliverable của lượt phân tích.

| File | Mốc | Lý do |
| --- | --- | --- |
| `docs/planning/starter-analysis.md` | Phase 1 | Phân tích, bằng chứng, hardcode và phụ thuộc. |
| `docs/planning/starter-file-inventory.md` | Phase 1 | Danh mục từng file và trạng thái. |
| `docs/planning/starter-architecture.md` | Phase 1 | Kiến trúc, schema và hợp đồng đề xuất. |
| `docs/planning/starter-implementation-plan.md` | Phase 1 | Trình tự, danh sách file, quyết định và nghiệm thu. |
| `config/Migrations/20261201000000_CreateSystemTables.php` | P2 | DDL sáu bảng System cho DB rỗng. |
| `config/Migrations/20261201000100_CreateDemoCategories.php` | P4 | DDL DemoCategories, unique code và index visible/order. |
| `config/Seeds/SystemSeed.php` | P2 | Seed mã quyền System và vai trò ADMIN theo code. |
| `config/Seeds/DemoPermissionsSeed.php` | P4 | Đăng ký quyền Demo, có thể tách khỏi System và dữ liệu mẫu. |
| `config/Seeds/DemoCategoriesSeed.php` | P4 | Seed dữ liệu demo tổng hợp tùy chọn, không cần tài khoản thật. |
| `src/Controller/DemoCategoriesController.php` | P4 | Trang quản lý và năm action JSON, authorize và whitelist. |
| `src/Model/Table/DemoCategoriesTable.php` | P4 | Timestamp, validation, unique rule, visible/search. |
| `src/Model/Entity/DemoCategory.php` | P4 | Whitelisted field mutable, khóa ID và audit. |
| `src/Policy/DemoCategoriesTablePolicy.php` | P4 | Tái sử dụng CrudTablePolicy với prefix demo_categories. |
| `templates/DemoCategories/index.php` | P4 | Common layout pieces, quyền UI và URL từ Router. |
| `templates/element/DemoCategories/search.php` | P4 | Form search gồm keyword và trạng thái, dùng common toolbar/panel. |
| `templates/element/DemoCategories/form.php` | P4 | Field DemoCategories trong modal dùng chung, không lồng form. |
| `webroot/js/modules/demo-categories.js` | P4 | Grid, tìm kiếm, modal, thao tác CRUD qua Common và Axios. |
| `webroot/img/starter-logo.svg` | P3 | Nhận diện mặc định trung tính khi thay logo doanh nghiệp. |
| `webroot/img/starter-favicon.svg` | P3 | Favicon trung tính, dùng qua config. |
| `tests/bootstrap.php` | P2 | Bootstrap PHPUnit chuẩn, test DB được guard và tách cấu hình local. |
| `tests/Support/SystemTestData.php` | P2 | Dữ liệu tổng hợp quyền và tài khoản cho test DB cô lập. |
| `tests/TestCase/Integration/StarterInstallTest.php` | P2 | Kiểm thử migration/seed trên schema test rỗng và seed chạy lại. |
| `tests/TestCase/Command/CreateAdminCommandTest.php` | P2 | Hash, gán role, nhập và lỗi an toàn, chạy lại. |
| `tests/TestCase/Controller/UsersAuthenticationTest.php` | P3 | Login/logout, CSRF, expired session và account bị khóa. |
| `tests/TestCase/Controller/SystemAdministrationTest.php` | P3 | Users/Roles/Permissions, quyền âm, gán role và transaction. |
| `tests/TestCase/View/Cell/HeaderAccountCellTest.php` | P3 | Hiển thị Users/identity khi thiếu Employees và ảnh. |
| `tests/TestCase/Service/PermissionServiceTest.php` | P3 | Thứ tự ADMIN/override/role, active và default deny. |
| `tests/TestCase/Middleware/ApiErrorMiddlewareTest.php` | P3–P4 | Opt-in, route/method, HTML bypass, 401/403/404/405/5xx và headers. |
| `tests/TestCase/Controller/DemoCategoriesControllerTest.php` | P4 | HTTP, auth, form, audit và tác động DB thật của Demo. |
| `tests/TestCase/Model/Table/DemoCategoriesValidationTest.php` | P4 | Validation/finder, status 0, duplicate và soft delete. |
| `tests/common.test.cjs` | P4 | Hồi quy Common gồm escape notification và grid/form khi đổi contract liên quan. |
| `.agents/skills/cakephp-crud/SKILL.md` | P5 | Thay skill WMS bằng quy trình CakePHP CRUD với DemoCategories. |
| `docs/development/starter-acceptance.md` | P5 | Checklist Starter và Demo, thay checklist Providers WMS. |
| `docs/development/third-party-assets.md` | P1 quyết định / P5 bàn giao | Danh mục asset có version, source, notice và bằng chứng quyền phân phối. |
| `docs/requirements/module-template.md` | P5 | Mẫu xác nhận schema, permissions, UI, quan hệ và nghiệm thu cho module mới. |
| `docs/setup/installation.md` | P5 | Cài Composer, cấu hình, migrate/seed, tạo quản trị và kiểm tra khởi động. |
| `docs/setup/new-application.md` | P5 | Tạo instance độc lập, thay brand và tháo Demo nếu cần. |

## Nhóm 5 — Chờ xác nhận

Chốt mục đích sử dụng, mức tương thích hoặc quyền phân phối trước khi quyết định giữ, thay thế hay dọn.

| File | Hành động | Lý do |
| --- | --- | --- |
| `.github/workflows/stale.yml` | Xác nhận | Workflow upstream tùy chọn. Xác nhận quy trình triage và quyền ghi trước khi giữ cho repo mới. |
| `src/Constants/AppConstants.php` | Xác nhận | Không thấy caller trực tiếp trong source app đã kiểm kê. Xác nhận template mở rộng/consumer trước khi dọn. |
| `templates/Pages/home.php` | Xác nhận | Xác nhận việc dùng trang scaffold `/pages` và tài nguyên liên quan trước quyết định giữ/dọn. |
| `webroot/css/common/crud.css` | Xác nhận | Không thấy caller trực tiếp trong source app đã kiểm kê. Xác nhận template mở rộng/consumer trước khi dọn. |
| `webroot/css/common/search.css` | Xác nhận | Không thấy caller trực tiếp trong source app đã kiểm kê. Xác nhận template mở rộng/consumer trước khi dọn. |
| `webroot/css/home.css` | Xác nhận | Xác nhận việc dùng trang scaffold `/pages` và tài nguyên liên quan trước quyết định giữ/dọn. |
| `webroot/css/pnotify/notify.css` | Xác nhận | Không thấy caller trực tiếp trong source app đã kiểm kê. Xác nhận template mở rộng/consumer trước khi dọn. |
| `webroot/favicon.ico` | Xác nhận | Xác minh favicon hiện có và nguồn phân phối trước khi dùng làm mặc định. |
| `webroot/img/cake-logo.png` | Xác nhận | Xác nhận việc dùng trang scaffold `/pages` và tài nguyên liên quan trước quyết định giữ/dọn. |
| `webroot/img/cake.icon.png` | Xác nhận | Xác nhận việc dùng trang scaffold `/pages` và tài nguyên liên quan trước quyết định giữ/dọn. |
| `webroot/img/cake.logo.svg` | Xác nhận | Xác nhận việc dùng trang scaffold `/pages` và tài nguyên liên quan trước quyết định giữ/dọn. |
| `webroot/img/cake.power.gif` | Xác nhận | Xác nhận việc dùng trang scaffold `/pages` và tài nguyên liên quan trước quyết định giữ/dọn. |
| `webroot/js/common/tree-dropdown.js` | Xác nhận | Không thấy caller trực tiếp trong source app đã kiểm kê. Xác nhận template mở rộng/consumer trước khi dọn. |

### Pcoded và tài nguyên admin

Mỗi path bên dưới thuộc nhóm 5. Xác nhận giấy phép, nguồn gốc và danh sách file đóng gói trước phát hành. Tài nguyên companion có thể được JS hoặc CSS gọi gián tiếp.

**Được layout tham chiếu trực tiếp** · 14 file

```text
webroot/assets/admin/css/bootstrap.min.css
webroot/assets/admin/css/jquery.mCustomScrollbar.css
webroot/assets/admin/css/prism.css
webroot/assets/admin/css/style.css
webroot/assets/admin/js/bootstrap.min.js
webroot/assets/admin/js/jquery-3.7.1.min.js
webroot/assets/admin/js/jquery-ui-1.14.2.min.js
webroot/assets/admin/js/jquery.mCustomScrollbar.concat.min.js
webroot/assets/admin/js/jquery.slimscroll.js
webroot/assets/admin/js/menu-sidebar-fixed.js
webroot/assets/admin/js/modernizr.js
webroot/assets/admin/js/pcoded.min.js
webroot/assets/admin/js/popper.min.js
webroot/assets/admin/js/script.js
```

**Các file còn lại trong bundle** · 33 file

```text
webroot/assets/admin/fonts/FontAwesome.otf
webroot/assets/admin/fonts/Linearicons-Free.eot
webroot/assets/admin/fonts/Linearicons-Free.svg
webroot/assets/admin/fonts/Linearicons-Free.ttf
webroot/assets/admin/fonts/Linearicons-Free.woff
webroot/assets/admin/fonts/Linearicons-Free.woff2
webroot/assets/admin/fonts/SEGOEUI.ttf
webroot/assets/admin/fonts/SEGOEUIB.TTF
webroot/assets/admin/fonts/SEGOEUIZ.TTF
webroot/assets/admin/fonts/Simple-Line-Icons.eot
webroot/assets/admin/fonts/Simple-Line-Icons.svg
webroot/assets/admin/fonts/Simple-Line-Icons.ttf
webroot/assets/admin/fonts/Simple-Line-Icons.woff
webroot/assets/admin/fonts/Simple-Line-Icons.woff2
webroot/assets/admin/fonts/fontawesome-webfont.eot
webroot/assets/admin/fonts/fontawesome-webfont.svg
webroot/assets/admin/fonts/fontawesome-webfont.ttf
webroot/assets/admin/fonts/fontawesome-webfont.woff
webroot/assets/admin/fonts/fontawesome-webfont.woff2
webroot/assets/admin/fonts/ionicons.eot
webroot/assets/admin/fonts/ionicons.svg
webroot/assets/admin/fonts/ionicons.ttf
webroot/assets/admin/fonts/ionicons.woff
webroot/assets/admin/fonts/segoeuii.ttf
webroot/assets/admin/img/avatar-4.jpg
webroot/assets/admin/js/css-scrollbars.js
webroot/assets/admin/js/custom-prism.js
webroot/assets/admin/js/jquery-4.0.0.min.js
webroot/assets/admin/js/jquery-ui.min-1.14.2.js
webroot/assets/admin/js/jquery-ui.min.js
webroot/assets/admin/js/jquery.min.js
webroot/assets/admin/js/menu-header-fixed.js
webroot/assets/admin/js/popper-2017.min.js
```

### jqxWidgets

Mỗi path bên dưới thuộc nhóm 5. Xác nhận giấy phép, nguồn gốc và danh sách file đóng gói trước phát hành. Tài nguyên companion có thể được JS hoặc CSS gọi gián tiếp.

**Được layout tham chiếu trực tiếp** · 23 file

```text
webroot/assets/jqwidgets/js/jqxbuttons.js
webroot/assets/jqwidgets/js/jqxcalendar.js
webroot/assets/jqwidgets/js/jqxcheckbox.js
webroot/assets/jqwidgets/js/jqxcore.js
webroot/assets/jqwidgets/js/jqxdata.js
webroot/assets/jqwidgets/js/jqxdatetimeinput.js
webroot/assets/jqwidgets/js/jqxdropdownbutton.js
webroot/assets/jqwidgets/js/jqxdropdownlist.js
webroot/assets/jqwidgets/js/jqxgrid.aggregates.js
webroot/assets/jqwidgets/js/jqxgrid.columnsresize.js
webroot/assets/jqwidgets/js/jqxgrid.filter.js
webroot/assets/jqwidgets/js/jqxgrid.grouping.js
webroot/assets/jqwidgets/js/jqxgrid.js
webroot/assets/jqwidgets/js/jqxgrid.pager.js
webroot/assets/jqwidgets/js/jqxgrid.selection.js
webroot/assets/jqwidgets/js/jqxgrid.sort.js
webroot/assets/jqwidgets/js/jqxlistbox.js
webroot/assets/jqwidgets/js/jqxmenu.js
webroot/assets/jqwidgets/js/jqxscrollbar.js
webroot/assets/jqwidgets/js/jqxtooltip.js
webroot/assets/jqwidgets/js/jqxtree.js
webroot/assets/jqwidgets/style/jqx.base.css
webroot/assets/jqwidgets/style/jqx.metro.css
```

**Các file còn lại trong bundle** · 472 file

```text
webroot/assets/jqwidgets/js/globalization/globalize.culture.cs-CZ.js
webroot/assets/jqwidgets/js/globalization/globalize.culture.de-DE.js
webroot/assets/jqwidgets/js/globalization/globalize.culture.en-CA.js
webroot/assets/jqwidgets/js/globalization/globalize.culture.en-US.js
webroot/assets/jqwidgets/js/globalization/globalize.culture.fr-FR.js
webroot/assets/jqwidgets/js/globalization/globalize.culture.he-IL.js
webroot/assets/jqwidgets/js/globalization/globalize.culture.hr-HR.js
webroot/assets/jqwidgets/js/globalization/globalize.culture.hu-HU.js
webroot/assets/jqwidgets/js/globalization/globalize.culture.it-IT.js
webroot/assets/jqwidgets/js/globalization/globalize.culture.ja-JP.js
webroot/assets/jqwidgets/js/globalization/globalize.culture.lt.js
webroot/assets/jqwidgets/js/globalization/globalize.culture.ru-RU.js
webroot/assets/jqwidgets/js/globalization/globalize.culture.sa-IN.js
webroot/assets/jqwidgets/js/globalization/globalize.js
webroot/assets/jqwidgets/js/jqx-all.js
webroot/assets/jqwidgets/js/jqxangular.js
webroot/assets/jqwidgets/js/jqxbarcode.js
webroot/assets/jqwidgets/js/jqxbargauge.js
webroot/assets/jqwidgets/js/jqxbulletchart.js
webroot/assets/jqwidgets/js/jqxbuttongroup.js
webroot/assets/jqwidgets/js/jqxchart.annotations.js
webroot/assets/jqwidgets/js/jqxchart.api.js
webroot/assets/jqwidgets/js/jqxchart.core.js
webroot/assets/jqwidgets/js/jqxchart.js
webroot/assets/jqwidgets/js/jqxchart.rangeselector.js
webroot/assets/jqwidgets/js/jqxchart.waterfall.js
webroot/assets/jqwidgets/js/jqxcolorpicker.js
webroot/assets/jqwidgets/js/jqxcombobox.js
webroot/assets/jqwidgets/js/jqxcomplexinput.js
webroot/assets/jqwidgets/js/jqxcore.elements.js
webroot/assets/jqwidgets/js/jqxdata.export.js
webroot/assets/jqwidgets/js/jqxdatatable.js
webroot/assets/jqwidgets/js/jqxdate.js
webroot/assets/jqwidgets/js/jqxdocking.js
webroot/assets/jqwidgets/js/jqxdockinglayout.js
webroot/assets/jqwidgets/js/jqxdockpanel.js
webroot/assets/jqwidgets/js/jqxdragdrop.js
webroot/assets/jqwidgets/js/jqxdraw.js
webroot/assets/jqwidgets/js/jqxeditor.js
webroot/assets/jqwidgets/js/jqxexpander.js
webroot/assets/jqwidgets/js/jqxexport.js
webroot/assets/jqwidgets/js/jqxfileupload.js
webroot/assets/jqwidgets/js/jqxform.js
webroot/assets/jqwidgets/js/jqxformattedinput.js
webroot/assets/jqwidgets/js/jqxgauge.js
webroot/assets/jqwidgets/js/jqxgrid.chart.js
webroot/assets/jqwidgets/js/jqxgrid.columnsreorder.js
webroot/assets/jqwidgets/js/jqxgrid.edit.js
webroot/assets/jqwidgets/js/jqxgrid.export.js
webroot/assets/jqwidgets/js/jqxgrid.storage.js
webroot/assets/jqwidgets/js/jqxheatmap.js
webroot/assets/jqwidgets/js/jqximport.js
webroot/assets/jqwidgets/js/jqxinput.js
webroot/assets/jqwidgets/js/jqxkanban.js
webroot/assets/jqwidgets/js/jqxknob.js
webroot/assets/jqwidgets/js/jqxknockout.js
webroot/assets/jqwidgets/js/jqxlayout.js
webroot/assets/jqwidgets/js/jqxlistmenu.js
webroot/assets/jqwidgets/js/jqxloader.js
webroot/assets/jqwidgets/js/jqxmaskedinput.js
webroot/assets/jqwidgets/js/jqxmaterialcolorpicker.js
webroot/assets/jqwidgets/js/jqxnavbar.js
webroot/assets/jqwidgets/js/jqxnavigationbar.js
webroot/assets/jqwidgets/js/jqxnotification.js
webroot/assets/jqwidgets/js/jqxnumberinput.js
webroot/assets/jqwidgets/js/jqxpanel.js
webroot/assets/jqwidgets/js/jqxpasswordinput.js
webroot/assets/jqwidgets/js/jqxpivot.js
webroot/assets/jqwidgets/js/jqxpivotdesigner.js
webroot/assets/jqwidgets/js/jqxpivotgrid.js
webroot/assets/jqwidgets/js/jqxpopover.js
webroot/assets/jqwidgets/js/jqxprogressbar.js
webroot/assets/jqwidgets/js/jqxqrcode.js
webroot/assets/jqwidgets/js/jqxradiobutton.js
webroot/assets/jqwidgets/js/jqxrangeselector.js
webroot/assets/jqwidgets/js/jqxrating.js
webroot/assets/jqwidgets/js/jqxresponse.js
webroot/assets/jqwidgets/js/jqxresponsivepanel.js
webroot/assets/jqwidgets/js/jqxribbon.js
webroot/assets/jqwidgets/js/jqxscheduler.api.js
webroot/assets/jqwidgets/js/jqxscheduler.js
webroot/assets/jqwidgets/js/jqxscrollview.js
webroot/assets/jqwidgets/js/jqxslider.js
webroot/assets/jqwidgets/js/jqxsortable.js
webroot/assets/jqwidgets/js/jqxsplitlayout.js
webroot/assets/jqwidgets/js/jqxsplitter.js
webroot/assets/jqwidgets/js/jqxswitchbutton.js
webroot/assets/jqwidgets/js/jqxtabs.js
webroot/assets/jqwidgets/js/jqxtagcloud.js
webroot/assets/jqwidgets/js/jqxtextarea.js
webroot/assets/jqwidgets/js/jqxtimepicker.js
webroot/assets/jqwidgets/js/jqxtoolbar.js
webroot/assets/jqwidgets/js/jqxtouch.js
webroot/assets/jqwidgets/js/jqxtreegrid.js
webroot/assets/jqwidgets/js/jqxtreemap.js
webroot/assets/jqwidgets/js/jqxvalidator.js
webroot/assets/jqwidgets/js/jqxwindow.js
webroot/assets/jqwidgets/style/font/jqx-icons.eot
webroot/assets/jqwidgets/style/font/jqx-icons.svg
webroot/assets/jqwidgets/style/font/jqx-icons.ttf
webroot/assets/jqwidgets/style/font/jqx-icons.woff
webroot/assets/jqwidgets/style/font/jqx-icons.woff2
webroot/assets/jqwidgets/style/images/backImage.png
webroot/assets/jqwidgets/style/images/backgroundTop.png
webroot/assets/jqwidgets/style/images/bg_black.png
webroot/assets/jqwidgets/style/images/bg_black_horizontal.png
webroot/assets/jqwidgets/style/images/bg_blackhover.png
webroot/assets/jqwidgets/style/images/bg_blackhover_horizontal.png
webroot/assets/jqwidgets/style/images/bg_blackpressed.png
webroot/assets/jqwidgets/style/images/bg_blackpressed_horizontal.png
webroot/assets/jqwidgets/style/images/bg_blueenergy.png
webroot/assets/jqwidgets/style/images/bg_darkblue.png
webroot/assets/jqwidgets/style/images/bg_darkbluehover.png
webroot/assets/jqwidgets/style/images/bg_darkbluepressed.png
webroot/assets/jqwidgets/style/images/black_gradient.png
webroot/assets/jqwidgets/style/images/blackbackground.png
webroot/assets/jqwidgets/style/images/check_black.png
webroot/assets/jqwidgets/style/images/check_blue.png
webroot/assets/jqwidgets/style/images/check_blue_indeterminate.png
webroot/assets/jqwidgets/style/images/check_disabled.png
webroot/assets/jqwidgets/style/images/check_indeterminate_black.png
webroot/assets/jqwidgets/style/images/check_indeterminate_disabled.png
webroot/assets/jqwidgets/style/images/check_indeterminate_white.png
webroot/assets/jqwidgets/style/images/check_lightblue.png
webroot/assets/jqwidgets/style/images/check_lightblue_indeterminate.png
webroot/assets/jqwidgets/style/images/check_white.png
webroot/assets/jqwidgets/style/images/close.png
webroot/assets/jqwidgets/style/images/close_black.png
webroot/assets/jqwidgets/style/images/close_blue.png
webroot/assets/jqwidgets/style/images/close_white.png
webroot/assets/jqwidgets/style/images/colorpicker/ReadMe.txt
webroot/assets/jqwidgets/style/images/colorpicker/bar-hue.png
webroot/assets/jqwidgets/style/images/colorpicker/bar-saturation.png
webroot/assets/jqwidgets/style/images/colorpicker/map-hue.png
webroot/assets/jqwidgets/style/images/colorpicker/map-saturation-overlay.png
webroot/assets/jqwidgets/style/images/colorpicker/map-saturation.png
webroot/assets/jqwidgets/style/images/common.png
webroot/assets/jqwidgets/style/images/create-area-dark.png
webroot/assets/jqwidgets/style/images/create-area.png
webroot/assets/jqwidgets/style/images/create-bar-dark.png
webroot/assets/jqwidgets/style/images/create-bar.png
webroot/assets/jqwidgets/style/images/create-column-dark.png
webroot/assets/jqwidgets/style/images/create-column.png
webroot/assets/jqwidgets/style/images/create-line-dark.png
webroot/assets/jqwidgets/style/images/create-line.png
webroot/assets/jqwidgets/style/images/create-pie-dark.png
webroot/assets/jqwidgets/style/images/create-pie.png
webroot/assets/jqwidgets/style/images/create-scatter-dark.png
webroot/assets/jqwidgets/style/images/create-scatter.png
webroot/assets/jqwidgets/style/images/crosshair-white.png
webroot/assets/jqwidgets/style/images/crosshair.png
webroot/assets/jqwidgets/style/images/darkness/ReadMe.txt
webroot/assets/jqwidgets/style/images/darkness/ui-bg_flat_30_cccccc_40x100.png
webroot/assets/jqwidgets/style/images/darkness/ui-bg_flat_50_5c5c5c_40x100.png
webroot/assets/jqwidgets/style/images/darkness/ui-bg_glass_20_555555_1x400.png
webroot/assets/jqwidgets/style/images/darkness/ui-bg_glass_40_0078a3_1x400.png
webroot/assets/jqwidgets/style/images/darkness/ui-bg_glass_40_ffc73d_1x400.png
webroot/assets/jqwidgets/style/images/darkness/ui-bg_gloss-wave_25_333333_500x100.png
webroot/assets/jqwidgets/style/images/darkness/ui-bg_highlight-soft_80_eeeeee_1x100.png
webroot/assets/jqwidgets/style/images/darkness/ui-bg_inset-soft_25_000000_1x100.png
webroot/assets/jqwidgets/style/images/darkness/ui-bg_inset-soft_30_f58400_1x100.png
webroot/assets/jqwidgets/style/images/darkness/ui-icons_222222_256x240.png
webroot/assets/jqwidgets/style/images/darkness/ui-icons_4b8e0b_256x240.png
webroot/assets/jqwidgets/style/images/darkness/ui-icons_a83300_256x240.png
webroot/assets/jqwidgets/style/images/darkness/ui-icons_cccccc_256x240.png
webroot/assets/jqwidgets/style/images/darkness/ui-icons_ffffff_256x240.png
webroot/assets/jqwidgets/style/images/darkred_gradient.png
webroot/assets/jqwidgets/style/images/drag.png
webroot/assets/jqwidgets/style/images/dragcancel.png
webroot/assets/jqwidgets/style/images/error.png
webroot/assets/jqwidgets/style/images/filter.png
webroot/assets/jqwidgets/style/images/html_editor.png
webroot/assets/jqwidgets/style/images/html_editor_white.png
webroot/assets/jqwidgets/style/images/icon-calendar-light.png
webroot/assets/jqwidgets/style/images/icon-calendar-metro-light.png
webroot/assets/jqwidgets/style/images/icon-calendar-metro-yellow-light.png
webroot/assets/jqwidgets/style/images/icon-calendar-white.png
webroot/assets/jqwidgets/style/images/icon-calendar.png
webroot/assets/jqwidgets/style/images/icon-cancel-white.png
webroot/assets/jqwidgets/style/images/icon-cancel.png
webroot/assets/jqwidgets/style/images/icon-delete-white.png
webroot/assets/jqwidgets/style/images/icon-delete.png
webroot/assets/jqwidgets/style/images/icon-down-blue.png
webroot/assets/jqwidgets/style/images/icon-down-transparent.png
webroot/assets/jqwidgets/style/images/icon-down-white.png
webroot/assets/jqwidgets/style/images/icon-down.png
webroot/assets/jqwidgets/style/images/icon-edit-white.png
webroot/assets/jqwidgets/style/images/icon-edit.png
webroot/assets/jqwidgets/style/images/icon-first-blue.png
webroot/assets/jqwidgets/style/images/icon-first-transparent.png
webroot/assets/jqwidgets/style/images/icon-first-white.png
webroot/assets/jqwidgets/style/images/icon-first.png
webroot/assets/jqwidgets/style/images/icon-info-small.png
webroot/assets/jqwidgets/style/images/icon-last-blue.png
webroot/assets/jqwidgets/style/images/icon-last-transparent.png
webroot/assets/jqwidgets/style/images/icon-last-white.png
webroot/assets/jqwidgets/style/images/icon-last.png
webroot/assets/jqwidgets/style/images/icon-left-blue.png
webroot/assets/jqwidgets/style/images/icon-left-transparent.png
webroot/assets/jqwidgets/style/images/icon-left-white.png
webroot/assets/jqwidgets/style/images/icon-left.png
webroot/assets/jqwidgets/style/images/icon-menu-minimized-white.png
webroot/assets/jqwidgets/style/images/icon-menu-minimized.png
webroot/assets/jqwidgets/style/images/icon-menu-small-white.png
webroot/assets/jqwidgets/style/images/icon-menu-small.png
webroot/assets/jqwidgets/style/images/icon-plus-white.png
webroot/assets/jqwidgets/style/images/icon-plus.png
webroot/assets/jqwidgets/style/images/icon-recurrence-exception-white.png
webroot/assets/jqwidgets/style/images/icon-recurrence-exception.png
webroot/assets/jqwidgets/style/images/icon-recurrence-white.png
webroot/assets/jqwidgets/style/images/icon-recurrence.png
webroot/assets/jqwidgets/style/images/icon-right-blue.png
webroot/assets/jqwidgets/style/images/icon-right-transparent.png
webroot/assets/jqwidgets/style/images/icon-right-white.png
webroot/assets/jqwidgets/style/images/icon-right.png
webroot/assets/jqwidgets/style/images/icon-save-white.png
webroot/assets/jqwidgets/style/images/icon-save.png
webroot/assets/jqwidgets/style/images/icon-showpassword-white.png
webroot/assets/jqwidgets/style/images/icon-showpassword.png
webroot/assets/jqwidgets/style/images/icon-sort-asc-white.png
webroot/assets/jqwidgets/style/images/icon-sort-asc.png
webroot/assets/jqwidgets/style/images/icon-sort-desc-white.png
webroot/assets/jqwidgets/style/images/icon-sort-desc.png
webroot/assets/jqwidgets/style/images/icon-sort-remove-white.png
webroot/assets/jqwidgets/style/images/icon-sort-remove.png
webroot/assets/jqwidgets/style/images/icon-time-white.png
webroot/assets/jqwidgets/style/images/icon-time.png
webroot/assets/jqwidgets/style/images/icon-up-blue.png
webroot/assets/jqwidgets/style/images/icon-up-transparent.png
webroot/assets/jqwidgets/style/images/icon-up-white.png
webroot/assets/jqwidgets/style/images/icon-up.png
webroot/assets/jqwidgets/style/images/icon_collapse.png
webroot/assets/jqwidgets/style/images/icon_expand.png
webroot/assets/jqwidgets/style/images/info.png
webroot/assets/jqwidgets/style/images/le-frog/ReadMe.txt
webroot/assets/jqwidgets/style/images/le-frog/ui-bg_diagonals-small_0_aaaaaa_40x40.png
webroot/assets/jqwidgets/style/images/le-frog/ui-bg_diagonals-thick_15_444444_40x40.png
webroot/assets/jqwidgets/style/images/le-frog/ui-bg_diagonals-thick_95_ffdc2e_40x40.png
webroot/assets/jqwidgets/style/images/le-frog/ui-bg_glass_55_fbf5d0_1x400.png
webroot/assets/jqwidgets/style/images/le-frog/ui-bg_highlight-hard_30_285c00_1x100.png
webroot/assets/jqwidgets/style/images/le-frog/ui-bg_highlight-soft_33_3a8104_1x100.png
webroot/assets/jqwidgets/style/images/le-frog/ui-bg_highlight-soft_50_4eb305_1x100.png
webroot/assets/jqwidgets/style/images/le-frog/ui-bg_highlight-soft_60_4ca20b_1x100.png
webroot/assets/jqwidgets/style/images/le-frog/ui-bg_inset-soft_10_285c00_1x100.png
webroot/assets/jqwidgets/style/images/le-frog/ui-icons_4eb305_256x240.png
webroot/assets/jqwidgets/style/images/le-frog/ui-icons_72b42d_256x240.png
webroot/assets/jqwidgets/style/images/le-frog/ui-icons_cd0a0a_256x240.png
webroot/assets/jqwidgets/style/images/le-frog/ui-icons_ffffff_256x240.png
webroot/assets/jqwidgets/style/images/lightness/ReadMe.txt
webroot/assets/jqwidgets/style/images/lightness/icon-first.png
webroot/assets/jqwidgets/style/images/lightness/icon-last.png
webroot/assets/jqwidgets/style/images/lightness/ui-bg_diagonals-thick_18_b81900_40x40.png
webroot/assets/jqwidgets/style/images/lightness/ui-bg_diagonals-thick_20_666666_40x40.png
webroot/assets/jqwidgets/style/images/lightness/ui-bg_flat_10_000000_40x100.png
webroot/assets/jqwidgets/style/images/lightness/ui-bg_glass_100_f6f6f6_1x400.png
webroot/assets/jqwidgets/style/images/lightness/ui-bg_glass_100_fdf5ce_1x400.png
webroot/assets/jqwidgets/style/images/lightness/ui-bg_glass_65_ffffff_1x400.png
webroot/assets/jqwidgets/style/images/lightness/ui-bg_gloss-wave_35_f6a828_500x100.png
webroot/assets/jqwidgets/style/images/lightness/ui-bg_highlight-soft_100_eeeeee_1x100.png
webroot/assets/jqwidgets/style/images/lightness/ui-bg_highlight-soft_75_ffe45c_1x100.png
webroot/assets/jqwidgets/style/images/lightness/ui-icons_222222_256x240.png
webroot/assets/jqwidgets/style/images/lightness/ui-icons_228ef1_256x240.png
webroot/assets/jqwidgets/style/images/lightness/ui-icons_ef8c08_256x240.png
webroot/assets/jqwidgets/style/images/lightness/ui-icons_ffd27a_256x240.png
webroot/assets/jqwidgets/style/images/lightness/ui-icons_ffffff_256x240.png
webroot/assets/jqwidgets/style/images/loader-small.gif
webroot/assets/jqwidgets/style/images/loader.gif
webroot/assets/jqwidgets/style/images/mail.png
webroot/assets/jqwidgets/style/images/material-icon-down-white.png
webroot/assets/jqwidgets/style/images/material-icon-down.png
webroot/assets/jqwidgets/style/images/material-icon-first-white.png
webroot/assets/jqwidgets/style/images/material-icon-first.png
webroot/assets/jqwidgets/style/images/material-icon-last-white.png
webroot/assets/jqwidgets/style/images/material-icon-last.png
webroot/assets/jqwidgets/style/images/material-icon-left-white.png
webroot/assets/jqwidgets/style/images/material-icon-left.png
webroot/assets/jqwidgets/style/images/material-icon-right-white.png
webroot/assets/jqwidgets/style/images/material-icon-right.png
webroot/assets/jqwidgets/style/images/material-icon-up-white.png
webroot/assets/jqwidgets/style/images/material-icon-up.png
webroot/assets/jqwidgets/style/images/material_check_black.png
webroot/assets/jqwidgets/style/images/material_check_white.png
webroot/assets/jqwidgets/style/images/menubutton.png
webroot/assets/jqwidgets/style/images/metro-icon-down-white.png
webroot/assets/jqwidgets/style/images/metro-icon-down.png
webroot/assets/jqwidgets/style/images/metro-icon-first-white.png
webroot/assets/jqwidgets/style/images/metro-icon-first.png
webroot/assets/jqwidgets/style/images/metro-icon-last-white.png
webroot/assets/jqwidgets/style/images/metro-icon-last.png
webroot/assets/jqwidgets/style/images/metro-icon-left-white.png
webroot/assets/jqwidgets/style/images/metro-icon-left.png
webroot/assets/jqwidgets/style/images/metro-icon-right - Copy.png
webroot/assets/jqwidgets/style/images/metro-icon-right-white.png
webroot/assets/jqwidgets/style/images/metro-icon-right.png
webroot/assets/jqwidgets/style/images/metro-icon-up-white.png
webroot/assets/jqwidgets/style/images/metro-icon-up.png
webroot/assets/jqwidgets/style/images/multi-arrow.gif
webroot/assets/jqwidgets/style/images/office-icon-down.png
webroot/assets/jqwidgets/style/images/office-icon-first.png
webroot/assets/jqwidgets/style/images/office-icon-last.png
webroot/assets/jqwidgets/style/images/office-icon-left.png
webroot/assets/jqwidgets/style/images/office-icon-right.png
webroot/assets/jqwidgets/style/images/office-icon-up.png
webroot/assets/jqwidgets/style/images/overcast/ReadMe.txt
webroot/assets/jqwidgets/style/images/overcast/ui-bg_flat_0_aaaaaa_40x100.png
webroot/assets/jqwidgets/style/images/overcast/ui-bg_flat_0_eeeeee_40x100.png
webroot/assets/jqwidgets/style/images/overcast/ui-bg_flat_55_c0402a_40x100.png
webroot/assets/jqwidgets/style/images/overcast/ui-bg_flat_55_eeeeee_40x100.png
webroot/assets/jqwidgets/style/images/overcast/ui-bg_glass_100_f8f8f8_1x400.png
webroot/assets/jqwidgets/style/images/overcast/ui-bg_glass_35_dddddd_1x400.png
webroot/assets/jqwidgets/style/images/overcast/ui-bg_glass_60_eeeeee_1x400.png
webroot/assets/jqwidgets/style/images/overcast/ui-bg_inset-hard_75_999999_1x100.png
webroot/assets/jqwidgets/style/images/overcast/ui-bg_inset-soft_50_c9c9c9_1x100.png
webroot/assets/jqwidgets/style/images/overcast/ui-icons_3383bb_256x240.png
webroot/assets/jqwidgets/style/images/overcast/ui-icons_454545_256x240.png
webroot/assets/jqwidgets/style/images/overcast/ui-icons_70b2e1_256x240.png
webroot/assets/jqwidgets/style/images/overcast/ui-icons_999999_256x240.png
webroot/assets/jqwidgets/style/images/overcast/ui-icons_fbc856_256x240.png
webroot/assets/jqwidgets/style/images/pin-black.png
webroot/assets/jqwidgets/style/images/pin-blue.png
webroot/assets/jqwidgets/style/images/pin-lightblue.png
webroot/assets/jqwidgets/style/images/pin-white.png
webroot/assets/jqwidgets/style/images/pin-yellow.png
webroot/assets/jqwidgets/style/images/pin.png
webroot/assets/jqwidgets/style/images/pinned-black.png
webroot/assets/jqwidgets/style/images/pinned-blue.png
webroot/assets/jqwidgets/style/images/pinned-lightblue.png
webroot/assets/jqwidgets/style/images/pinned-white.png
webroot/assets/jqwidgets/style/images/pinned-yellow.png
webroot/assets/jqwidgets/style/images/pinned.png
webroot/assets/jqwidgets/style/images/plus.png
webroot/assets/jqwidgets/style/images/plus_white.png
webroot/assets/jqwidgets/style/images/pointer.png
webroot/assets/jqwidgets/style/images/rangebar_classic.png
webroot/assets/jqwidgets/style/images/rangebar_darkblue.png
webroot/assets/jqwidgets/style/images/rangebar_shinyblack.png
webroot/assets/jqwidgets/style/images/rangebar_summer.png
webroot/assets/jqwidgets/style/images/red_arrow_down.png
webroot/assets/jqwidgets/style/images/red_arrow_up.png
webroot/assets/jqwidgets/style/images/red_gradient.png
webroot/assets/jqwidgets/style/images/redmond/ReadMe.txt
webroot/assets/jqwidgets/style/images/redmond/icon-first.png
webroot/assets/jqwidgets/style/images/redmond/icon-last.png
webroot/assets/jqwidgets/style/images/redmond/ui-bg_flat_0_aaaaaa_40x100.png
webroot/assets/jqwidgets/style/images/redmond/ui-bg_flat_55_fbec88_40x100.png
webroot/assets/jqwidgets/style/images/redmond/ui-bg_glass_75_d0e5f5_1x400.png
webroot/assets/jqwidgets/style/images/redmond/ui-bg_glass_85_dfeffc_1x400.png
webroot/assets/jqwidgets/style/images/redmond/ui-bg_glass_95_fef1ec_1x400.png
webroot/assets/jqwidgets/style/images/redmond/ui-bg_gloss-wave_55_5c9ccc_500x100.png
webroot/assets/jqwidgets/style/images/redmond/ui-bg_inset-hard_100_f5f8f9_1x100.png
webroot/assets/jqwidgets/style/images/redmond/ui-bg_inset-hard_100_fcfdfd_1x100.png
webroot/assets/jqwidgets/style/images/redmond/ui-icons_217bc0_256x240.png
webroot/assets/jqwidgets/style/images/redmond/ui-icons_2e83ff_256x240.png
webroot/assets/jqwidgets/style/images/redmond/ui-icons_469bdd_256x240.png
webroot/assets/jqwidgets/style/images/redmond/ui-icons_6da8d5_256x240.png
webroot/assets/jqwidgets/style/images/redmond/ui-icons_cd0a0a_256x240.png
webroot/assets/jqwidgets/style/images/redmond/ui-icons_d8e7f3_256x240.png
webroot/assets/jqwidgets/style/images/redmond/ui-icons_f9bd01_256x240.png
webroot/assets/jqwidgets/style/images/roundbg_check_black.png
webroot/assets/jqwidgets/style/images/roundbg_check_disabled.png
webroot/assets/jqwidgets/style/images/roundbg_check_indeterminate.png
webroot/assets/jqwidgets/style/images/roundbg_check_white.png
webroot/assets/jqwidgets/style/images/roundbg_classic_hover.png
webroot/assets/jqwidgets/style/images/roundbg_classic_normal.png
webroot/assets/jqwidgets/style/images/roundbg_disabled.png
webroot/assets/jqwidgets/style/images/search.png
webroot/assets/jqwidgets/style/images/search_white.png
webroot/assets/jqwidgets/style/images/smoothness/ReadMe.txt
webroot/assets/jqwidgets/style/images/smoothness/ui-bg_flat_0_aaaaaa_40x100.png
webroot/assets/jqwidgets/style/images/smoothness/ui-bg_flat_75_ffffff_40x100.png
webroot/assets/jqwidgets/style/images/smoothness/ui-bg_glass_55_fbf9ee_1x400.png
webroot/assets/jqwidgets/style/images/smoothness/ui-bg_glass_65_ffffff_1x400.png
webroot/assets/jqwidgets/style/images/smoothness/ui-bg_glass_75_dadada_1x400.png
webroot/assets/jqwidgets/style/images/smoothness/ui-bg_glass_75_e6e6e6_1x400.png
webroot/assets/jqwidgets/style/images/smoothness/ui-bg_glass_95_fef1ec_1x400.png
webroot/assets/jqwidgets/style/images/smoothness/ui-bg_highlight-soft_75_cccccc_1x100.png
webroot/assets/jqwidgets/style/images/smoothness/ui-icons_222222_256x240.png
webroot/assets/jqwidgets/style/images/smoothness/ui-icons_2e83ff_256x240.png
webroot/assets/jqwidgets/style/images/smoothness/ui-icons_454545_256x240.png
webroot/assets/jqwidgets/style/images/smoothness/ui-icons_888888_256x240.png
webroot/assets/jqwidgets/style/images/smoothness/ui-icons_cd0a0a_256x240.png
webroot/assets/jqwidgets/style/images/sortasc.png
webroot/assets/jqwidgets/style/images/sortascbutton.png
webroot/assets/jqwidgets/style/images/sortdesc.png
webroot/assets/jqwidgets/style/images/sortdescbutton.png
webroot/assets/jqwidgets/style/images/sortremove.png
webroot/assets/jqwidgets/style/images/star.png
webroot/assets/jqwidgets/style/images/star_disabled.png
webroot/assets/jqwidgets/style/images/star_hover.png
webroot/assets/jqwidgets/style/images/start/ReadMe.txt
webroot/assets/jqwidgets/style/images/start/ui-bg_flat_55_999999_40x100.png
webroot/assets/jqwidgets/style/images/start/ui-bg_flat_75_aaaaaa_40x100.png
webroot/assets/jqwidgets/style/images/start/ui-bg_glass_45_0078ae_1x400.png
webroot/assets/jqwidgets/style/images/start/ui-bg_glass_55_f8da4e_1x400.png
webroot/assets/jqwidgets/style/images/start/ui-bg_glass_75_79c9ec_1x400.png
webroot/assets/jqwidgets/style/images/start/ui-bg_gloss-wave_45_e14f1c_500x100.png
webroot/assets/jqwidgets/style/images/start/ui-bg_gloss-wave_50_6eac2c_500x100.png
webroot/assets/jqwidgets/style/images/start/ui-bg_gloss-wave_75_2191c0_500x100.png
webroot/assets/jqwidgets/style/images/start/ui-bg_inset-hard_100_fcfdfd_1x100.png
webroot/assets/jqwidgets/style/images/start/ui-icons_0078ae_256x240.png
webroot/assets/jqwidgets/style/images/start/ui-icons_056b93_256x240.png
webroot/assets/jqwidgets/style/images/start/ui-icons_d8e7f3_256x240.png
webroot/assets/jqwidgets/style/images/start/ui-icons_e0fdff_256x240.png
webroot/assets/jqwidgets/style/images/start/ui-icons_f5e175_256x240.png
webroot/assets/jqwidgets/style/images/start/ui-icons_f7a50d_256x240.png
webroot/assets/jqwidgets/style/images/start/ui-icons_fcd113_256x240.png
webroot/assets/jqwidgets/style/images/stripes.png
webroot/assets/jqwidgets/style/images/success.png
webroot/assets/jqwidgets/style/images/sunny/ReadMe.txt
webroot/assets/jqwidgets/style/images/sunny/ui-bg_diagonals-medium_20_d34d17_40x40.png
webroot/assets/jqwidgets/style/images/sunny/ui-bg_flat_30_cccccc_40x100.png
webroot/assets/jqwidgets/style/images/sunny/ui-bg_flat_50_5c5c5c_40x100.png
webroot/assets/jqwidgets/style/images/sunny/ui-bg_gloss-wave_45_817865_500x100.png
webroot/assets/jqwidgets/style/images/sunny/ui-bg_gloss-wave_60_fece2f_500x100.png
webroot/assets/jqwidgets/style/images/sunny/ui-bg_gloss-wave_70_ffdd57_500x100.png
webroot/assets/jqwidgets/style/images/sunny/ui-bg_gloss-wave_90_fff9e5_500x100.png
webroot/assets/jqwidgets/style/images/sunny/ui-bg_highlight-soft_100_feeebd_1x100.png
webroot/assets/jqwidgets/style/images/sunny/ui-bg_inset-soft_30_ffffff_1x100.png
webroot/assets/jqwidgets/style/images/sunny/ui-icons_3d3d3d_256x240.png
webroot/assets/jqwidgets/style/images/sunny/ui-icons_bd7b00_256x240.png
webroot/assets/jqwidgets/style/images/sunny/ui-icons_d19405_256x240.png
webroot/assets/jqwidgets/style/images/sunny/ui-icons_eb990f_256x240.png
webroot/assets/jqwidgets/style/images/sunny/ui-icons_ed9f26_256x240.png
webroot/assets/jqwidgets/style/images/sunny/ui-icons_fadc7a_256x240.png
webroot/assets/jqwidgets/style/images/sunny/ui-icons_ffe180_256x240.png
webroot/assets/jqwidgets/style/images/tick.png
webroot/assets/jqwidgets/style/images/time.png
webroot/assets/jqwidgets/style/images/track_classic.png
webroot/assets/jqwidgets/style/images/track_darkblue.png
webroot/assets/jqwidgets/style/images/track_shinyblack.png
webroot/assets/jqwidgets/style/images/track_summer.png
webroot/assets/jqwidgets/style/images/warning.png
webroot/assets/jqwidgets/style/images/wp_check_indeterminate_white.png
webroot/assets/jqwidgets/style/images/wp_check_white.png
webroot/assets/jqwidgets/style/jqx.android.css
webroot/assets/jqwidgets/style/jqx.arctic.css
webroot/assets/jqwidgets/style/jqx.black.css
webroot/assets/jqwidgets/style/jqx.blackberry.css
webroot/assets/jqwidgets/style/jqx.blue.css
webroot/assets/jqwidgets/style/jqx.bootstrap.css
webroot/assets/jqwidgets/style/jqx.classic.css
webroot/assets/jqwidgets/style/jqx.dark-ie.css
webroot/assets/jqwidgets/style/jqx.dark.css
webroot/assets/jqwidgets/style/jqx.darkblue.css
webroot/assets/jqwidgets/style/jqx.energyblue.css
webroot/assets/jqwidgets/style/jqx.flat.css
webroot/assets/jqwidgets/style/jqx.fresh.css
webroot/assets/jqwidgets/style/jqx.glacier.css
webroot/assets/jqwidgets/style/jqx.highcontrast.css
webroot/assets/jqwidgets/style/jqx.light-ie.css
webroot/assets/jqwidgets/style/jqx.light.css
webroot/assets/jqwidgets/style/jqx.material-green.css
webroot/assets/jqwidgets/style/jqx.material-purple.css
webroot/assets/jqwidgets/style/jqx.material.css
webroot/assets/jqwidgets/style/jqx.metrodark.css
webroot/assets/jqwidgets/style/jqx.mobile.css
webroot/assets/jqwidgets/style/jqx.office.css
webroot/assets/jqwidgets/style/jqx.orange.css
webroot/assets/jqwidgets/style/jqx.shinyblack.css
webroot/assets/jqwidgets/style/jqx.summer.css
webroot/assets/jqwidgets/style/jqx.ui-darkness.css
webroot/assets/jqwidgets/style/jqx.ui-le-frog.css
webroot/assets/jqwidgets/style/jqx.ui-lightness.css
webroot/assets/jqwidgets/style/jqx.ui-overcast.css
webroot/assets/jqwidgets/style/jqx.ui-redmond.css
webroot/assets/jqwidgets/style/jqx.ui-smoothness.css
webroot/assets/jqwidgets/style/jqx.ui-start.css
webroot/assets/jqwidgets/style/jqx.ui-sunny.css
webroot/assets/jqwidgets/style/jqx.web.css
webroot/assets/jqwidgets/style/jqx.windowsphone.css
webroot/assets/jqwidgets/style/siam.css
webroot/assets/jqwidgets/style/theme.css
```

## File local và thư mục sinh trong quá trình chạy

| Path | Xử lý | Lý do |
| --- | --- | --- |
| `config/.env` | Loại khỏi gói | Biến môi trường, thông tin kết nối/salt và thiết lập app local. Đang ignore. |
| `config/app_local.php` | Loại khỏi gói | Overrides môi trường, datasource và mail cá nhân. Đang ignore. |
| `.vscode/launch.json` | Loại khỏi gói | Cấu hình IDE local. Đang ignore. |
| `logs/`, `tmp/cache/`, `tmp/sessions/`, `tmp/tests/` | Tạo runtime khi cài, loại nội dung khỏi gói | Có thể chứa log, metadata, session và artifact test. |
| `vendor/` | Cài lại bằng Composer lock | Dependency đã cài tại máy. Phân nhóm package và phiên bản ở tài liệu phân tích. |
| `.git/` | Metadata workspace | Không đóng gói thư mục metadata của clone làm source runtime. |

## Đường dẫn vắng cần đối chiếu

| Path | Xử lý | Lý do |
| --- | --- | --- |
| `tests/bootstrap.php` | Tạo ở P2 | PHPUnit mặc định đã tham chiếu, Git ignore hiện chặn. |
| `tests/TestCase/Middleware/ApiErrorMiddlewareTest.php` | Tạo ở P3–P4 | Tài liệu cũ nhắc, repo vắng. Kiểm thử opt-in Starter. |
| `tests/common.test.cjs` | Tạo ở P4 | Repo vắng, Git ignore hiện chặn. Bao phủ hồi quy Common. |
| `tests/core/backend-smoke.php`, `tests/TestCase/Model/Table/ProvidersValidationTest.php` | Giữ làm tham chiếu lịch sử trong tài liệu audit | Docs WMS nhắc test cũ nhưng file vắng. Starter dùng test có trong kế hoạch. |
| `src/Controller/ErrorController.php` | Xác nhận tạo có điều kiện | Kiểm thử ErrorHandler/framework và template trước. |
| `src/Controller/PagesController.php` | Xác nhận dọn route/scaffold | Có route và home view nhưng thiếu controller app. |
| `src/Model/Table/EmployeesTable.php` | Tách consumer hiện tại | Header tham chiếu alias Employees. Không cần tạo nghiệp vụ nhân viên trong Core. |
| `webroot/assets/admin/icon/feather/css/feather.css`, `webroot/assets/admin/icon/icofont/css/icofont.css`, `webroot/assets/admin/icon/themify-icons/css/themify-icons.css` | Xác nhận asset hoặc chỉnh layout | Layout tham chiếu các path đang khớp quy tắc ignore `Icon`. Thư mục icon vắng trong checkout. Chỉ tích hợp nguồn đã xác nhận quyền sử dụng. |
