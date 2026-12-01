# Phase 1 — Phân tích CakePHP Application Starter

Bản rà soát dùng Git `a80043d` trên `main`, ngày 01/12/2026. Phạm vi là bản clone Starter trong workspace. Đầu lượt có 750 file Git theo dõi và một file yêu cầu do người dùng chuẩn bị ở `docs/requirements/application-starter.md`.

Đã đọc `AGENTS.md`, cả năm tài liệu `docs/development/`, hai tài liệu yêu cầu hiện diện và toàn bộ skill `wms-crud`. Đây là skill duy nhất trong `.agents/skills/` của repo. Danh mục skill của phiên Codex thuộc môi trường công cụ, ngoài phạm vi đóng gói Starter. Đã đối chiếu cấu trúc source, entry point, config, schema SQL, test, dependency khóa và tài nguyên frontend. Với config local, chỉ kiểm tra tên khóa, sự hiện diện và Git ignore. Phân tích schema dựa trên DDL và mã ORM. Phase 1 không kết nối DB hay chạy SQL.

## Kết luận theo năm nhóm

| Nhóm | Kết luận |
| --- | --- |
| 1. Core giữ nguyên | Entry point CakePHP, ORM quản trị ngoài Users, BasePolicy, CrudTablePolicy, ApiProblemException, Common form/grid/CRUD, Common Elements, CSS chung và phiên bản dependencies. Giữ hợp đồng và chạy hồi quy khi chuyển cấu hình, route, schema. |
| 2. Core tổng quát hóa | Application, API middleware, AppController, Dashboard, Users và header, quản trị quyền, login/layout, config, routes/menu, CLI, CI và quy chuẩn Codex. Tách nhận diện và Employees. Hoàn thiện khả năng cài độc lập. |
| 3. Nghiệp vụ phải loại | Providers, Units, SQL quyền nghiệp vụ, nhận diện WMS, tài liệu/skill WMS. Giữ làm mẫu đến khi DemoCategories đạt nghiệm thu. Sau đó dọn điểm nối middleware, menu, route, quyền, SQL, test và tài liệu. |
| 4. Phải tạo | DemoCategories, migration/seed, test Starter, skill `cakephp-crud`, tài liệu cài đặt, tài liệu tạo app mới, mẫu yêu cầu và hồ sơ asset. |
| 5. Cần xác nhận | Baseline Bootstrap, quyền phân phối asset, schema chi tiết/seed, ranh giới gán quyền đặc biệt, tài khoản bị khóa, tương thích API quản trị, scaffold và file chưa thấy caller. `ErrorController.php` là hạng mục có điều kiện. |

[Danh mục từng file](starter-file-inventory.md) ghi nhóm và lý do. [Kiến trúc đích](starter-architecture.md) mô tả hợp đồng đề xuất. [Kế hoạch triển khai](starter-implementation-plan.md) ghi thứ tự và điều kiện nghiệm thu.

## 1. Application, middleware và routes

- `src/Application.php` gọi bootstrap framework, nạp Authentication/Authorization và nạp DebugKit khi `debug` bật. Web dùng TableLocator với `allowFallbackClass(false)`. CLI nạp Bake tùy chọn. Composer đã có Migrations, phần đăng ký CLI đang comment. Container hook rỗng. DebugKit và Dotenv đều là dependency dev. Kiểm thử riêng production với `--no-dev` và `DEBUG=false`.
- Thứ tự thực tế là **ErrorHandler → Asset → Routing → ApiError → BodyParser → Authentication → Authorization → CSRF → controller**. CSRF bật với cookie HttpOnly. Authorization dùng OrmResolver và `requireAuthorizationCheck=false`. AppController nạp Flash, Authentication và Authorization. Users và Dashboard còn nạp lại Authorization.
- Authentication dùng Session và Form với identifier mật khẩu ORM trên Users. `/users/login` được viết cứng ở cả redirect và `loginUrl`. Resolver chưa dùng `UsersTable::findActive()`. Session authenticator đọc identity lưu sẵn. PermissionService xét active mỗi lần kiểm quyền, còn Dashboard hiện chỉ dựa trên identity. Kiểm thử riêng login tài khoản bị khóa và phiên tồn tại trước khi khóa. `last_login` được chọn/hiển thị, chưa thấy code cập nhật.
- `config/routes.php` khai báo `/` → Dashboard.index và `/pages/*` → Pages.display, sau đó dùng DashedRoute fallbacks cho controller/action. Có `templates/Pages/home.php`, thiếu `PagesController.php`. Dashboard index chỉ gán title. Fallback còn định tuyến các action scaffold `view/add/edit/delete` của Dashboard, vốn tham chiếu `$this->Dashboard` dù thiếu Table/Entity/Policy/view tương ứng. Đề xuất xác định route Starter rõ ràng và giữ đường dẫn hợp lệ đang được sử dụng.
- AppController có JsonView và `no-store`, helper identity, quyền, ID, filter, chuẩn hóa text, audit, validation, duplicate MySQL 1062 và ngày ISO. `normalizeTextFields()` dành cho text thường. Audit helper yêu cầu đủ cột và actor. `currentUserId()` dùng giới hạn signed INT 2.147.483.647, trong khi DDL `users.id` là BIGINT UNSIGNED. Cần đối chiếu kiểu ID identity riêng với giới hạn ID danh mục.
- Có `templates/Error/error400.php`, `error500.php`, `templates/layout/error.php`. Chưa có `src/Controller/ErrorController.php`. WebExceptionRenderer trong CakePHP 5.4.3 có ErrorController tích hợp. ErrorHandler và bootstrap framework xử lý lỗi HTML hiện tại. Kiểm thử 4xx/5xx với debug tắt trước khi quyết định tạo class.

### Phạm vi ApiErrorMiddleware hiện tại

| Controller | Action opt-in | URL chuẩn từ DashedRoute, template hoặc test |
| --- | --- | --- |
| Providers | `getProviders`, `view`, `add`, `edit`, `delete` | `/providers/get-providers`, `/providers/view/{id}`, `/providers/add`, `/providers/edit/{id}`, `/providers/delete/{id}` |
| Units | `getUnits`, `view`, `add`, `edit`, `delete` | `/units/get-units`, `/units/view/{id}`, `/units/add`, `/units/edit/{id}`, `/units/delete/{id}` |

- Opt-in theo routing params `controller/action` bằng so khớp phân biệt hoa thường, bỏ qua prefix/plugin khác rỗng. Header `Accept` và path thô không quyết định opt-in. Index, login, Dashboard và API Users/Roles/Permissions nằm ngoài map. Tài liệu integration cũ chỉ nêu Providers. Tài liệu Units ghi nhận khác biệt với biến thể hoa/thường ở lượt test trước.
- Với route opt-in, Authentication tắt redirect login. Middleware chuyển exception downstream, 4xx chưa phải JSON và mọi response 5xx thành JSON an toàn, giữ 4xx JSON sẵn có, gắn `Cache-Control: no-store`. Giữ `Allow`, `WWW-Authenticate` và `Retry-After` nếu có từ exception. Chỉ ApiProblemException 4xx được chuyển thông báo nghiệp vụ đã kiểm soát. 5xx log class và file/line. 3xx giữ hành vi cũ.
- Routing chạy trước middleware này. Lỗi tại Routing và URL không match route dùng ErrorHandler chung. Kiểm thử `405` và `Allow` khi thiết kế route giới hạn HTTP method. API quản trị hiện có một số JSON lỗi thiếu `error_code`, cần chốt hợp đồng theo action trước khi opt-in.

## 2. Controllers, models, policies, service và command

| Thành phần | Hiện trạng và việc cần xử lý |
| --- | --- |
| Users | Login/logout, list/detail, add/edit, khóa/mở khóa, reset password và options role. Lưu Users và thay user_roles trong transaction. Table có Timestamp và rule unique username/email/employee. Entity hash và ẩn password. `view()` authorize `view` nhưng UsersTablePolicy thiếu `canView`. Giữ guard tự sửa/tự khóa và bổ sung giới hạn gán role. Entity chặn mass assignment `is_active`, cần kiểm thử DB default khi add. Reset kiểm tra 12 ký tự phía server, create hiện không dùng cùng chính sách. Logout đang dùng GET. |
| Roles | List/detail, add, PUT/PATCH edit, DELETE, xem/gán quyền role. Table có Timestamp và quan hệ UserRoles/RolePermissions. Chặn đổi mã, vô hiệu hóa hoặc xóa ADMIN và xóa role đang có user. Hợp đồng hiện dùng `roles.update`. Giữ tương thích nếu chưa duyệt thay cả Policy, UI, registry/seed. |
| Permissions | Tra roles/users, xem quyền kế thừa/override, gán quyền role và quyền riêng user. Chưa có màn hình CRUD registry độc lập. Có cả Roles.assignPermissions và Permissions.assignRolePermissions. Hai đường ghi cần guard/transaction đồng nhất. Xuất phát từ source, một số action đọc chưa gọi `allowMethod(['get'])`. |
| PermissionService | User active → vai trò active mã `ADMIN` có toàn quyền → override allow/deny → quyền role active → mặc định từ chối. Service truy vấn các bảng liên kết, hiện chưa cache. Sidebar dùng cùng service. Schema thiếu `user_permissions` có thể làm lỗi truy vấn cho user thường. Lưu Users hiện chỉ kiểm tra role được chọn tồn tại và active. Cần chốt ai được cấp ADMIN hoặc gán quyền nhạy cảm và kiểm thử phân quyền trên DB thật. |
| Policies | BasePolicy đọc identity và dùng PermissionService. CrudTablePolicy map `index/view/add/edit/delete` sang `.view/.create/.edit/.delete`, có `canUpdate` legacy → `.update`. Providers/Units dùng prefix riêng. Roles/Users/Permissions dùng policy đặc thù. Có `users.delete` trong Policy, chưa có action delete tương ứng. |
| CreateAdminCommand | Tìm ADMIN active, có username mặc định, gọi `ConsoleIo::ask()` hai lần, kiểm tra tối thiểu 5 ký tự, lưu user đã hash và role trong transaction. `ask()` là prompt thường dù comment ghi nhập kín. Catch in raw exception message. Cần nhập kín, policy mật khẩu thống nhất, xử lý chạy lại và thông báo CLI an toàn. |
| Views | AppView, AjaxView và layout ajax là scaffold có thể giữ. Error/flash/email templates là thành phần chung. Header Account Cell thuộc System, còn nhánh Employees cần tách. |

### Mã quyền System trong source

| Module | Mã quyền và nơi đối chiếu |
| --- | --- |
| Users | `users.view`, `users.create`, `users.edit`, `users.change_status`, `users.reset_password`. `users.delete` chỉ thấy ở Policy. Đối chiếu Policy, UsersController và menu. |
| Roles | `roles.view`, `roles.create`, `roles.update`, `roles.delete`. Policy và controller còn dùng `permissions.view` và `permissions.assign` cho đi vào màn hình và ghi quyền. |
| Permissions | `permissions.view`, `permissions.assign`. Cùng `roles.view` và `roles.update` tạo thành guard quyền quản trị cốt lõi của ADMIN tại hai controller. |
| Dashboard | Menu không gắn permission code. Kiểm tra quyền truy cập theo identity/authentication và quyết định account active. |

### Users và danh mục nhân viên

- `data/update.sql` có `users.employee_id` nullable, unique `uq_users_employee` và không khai báo FK Employees. UsersTable có validator/rule unique, chưa khai báo association Employees. User Entity đánh dấu field này không mass assign mặc định.
- UsersController select `employee_id` trong list/detail và đưa vào dữ liệu patch. Form hiển thị ID readonly cùng thông báo danh mục chưa kết nối. `users.js` xóa key trước khi gửi. Tách toàn bộ đường đọc/ghi khi tạo Starter và giữ allowlist output.
- HeaderAccountCell được gọi từ layout chung. Sau khi đọc identity và Users theo ID, Cell gọi `fetchTable('Employees')`, đọc schema, rồi tìm theo `Users.employee_id → Employees.id` hoặc `Employees.user_id → Users.id`. Có nhánh dùng `employee_name`, `business_email`, `picture`, filter `is_deleted` nếu có. Repo thiếu EmployeesTable/Entity/controller/view/DDL. Với locator web không fallback, nhánh này có thể phát sinh warning ngay cả khi header render được từ dữ liệu Users/identity.
- Header hiện chỉ hiển thị tài khoản và đăng xuất. Chưa thấy tự sửa profile, upload avatar hay quản lý nhân viên. Đề xuất giữ header từ Users/identity, fallback chữ cái và kiểm tra đường dẫn nội bộ nếu giữ ảnh. Source System không có phụ thuộc trực tiếp Providers, Units, Countries hoặc Branches đã xác nhận.

## 3. WMS hardcode và phụ thuộc

| Vị trí | Dấu vết |
| --- | --- |
| `templates/layout/default.php`, `templates/layout/login.php`, `templates/Users/login.php` | Title, chữ logo, mô tả và copyright WMS. Logo là `webroot/img/logo-siam-white.png`. Layout dùng favicon mặc định và đặt locale HTML là `vi`. |
| `config/menu.php` | Danh mục Nhà cung cấp, Đơn vị tính và quyền `providers.view`, `units.view`. Menu Dashboard/System dùng chung. Sidebar gọi PermissionService và Cake Url helper. |
| `src/Middleware/ApiErrorMiddleware.php`, view/JS Providers và Units | Map 10 action gắn hai module WMS. Hai view dùng Cake Router để truyền URL vào JS, là mẫu cho Starter. |
| `webroot/js/modules/users.js` | `/users/get-users`, `/users/view/{id}`, `/users/add`, `/users/edit/{id}`, `/users/change-status/{id}`, `/users/reset-password/{id}`, `/users/get-roles` và logic loại `employee_id`. |
| `webroot/js/modules/roles.js` | `/roles/get-roles`, `/roles/view/{id}`, `/roles/add`, `/roles/edit/{id}`, `/roles/delete/{id}`, `/roles/get-permissions/{id}`, `/roles/assign-permissions/{id}`. |
| `webroot/js/modules/permissions.js` | `/permissions/get-roles`, `/permissions/get-role-permissions/{id}`, `/permissions/assign-role-permissions/{id}`, `/permissions/get-users`, `/permissions/get-user-permissions/{id}`, `/permissions/assign-user-permissions/{id}`. |
| Providers | `providers.view/create/edit/delete`, `uq_providers_code`, field liên hệ, thuế, ngân hàng, `country_id/branch_id`. Chưa có DDL Providers hay association/FK Countries/Branches đã xác minh. Detail trả field ngân hàng cho quyền view. |
| Units | `units.view/create/edit/delete`, `uq_units_code`, `Units.deleteReferences`. Khóa hàng khi edit/delete. Chặn xóa nếu map chưa duyệt hoặc có tham chiếu. Test dùng bảng/cột giả lập. Config tracked chưa có map WMS thực tế. |
| `data/update.sql` | `leave_days.view/create/edit/delete` và seed gán theo ID role cố định. Chưa có module leave_days tương ứng. |
| `webroot/css/common/site.controls.css`, `webroot/js/common/grid-layout.js` | Selectors `employee-org-tree-container/toolbar` và ví dụ `gridEmployees`. `tree-dropdown.js` dùng chung nhưng chưa thấy layout/module load. |
| AGENTS, skill, README, tài liệu development, Units, báo cáo test cũ | WMS Core RC, Providers/Units, ví dụ Products/Countries/Branches và hướng dẫn nhập patch. Cần cập nhật theo DemoCategories và luồng cài Starter. |

## 4. Frontend và dependencies

- JqxCommon quản lý widgets và mapping cũ. FormCommon/FormSearch xử lý native/jqx, reset, giá trị `0`. GridCommon/GridLayout xử lý client paging, resize, escape cell, bỏ phản hồi cũ. CrudCommon khóa nút khi lưu, CrudUI xử lý UI tìm kiếm và actions. Providers/Units dùng năm Common Elements và tải CSS/JS CrudUI riêng. Users/Roles dùng modal admin. Roles/Permissions có JS quản trị legacy, giữ nguyên nghiệp vụ khi đưa URL sang route sinh từ server.
- Axios đặt chung `Accept: application/json`, `X-Requested-With`, timeout 30 giây, CSRF từ meta. Chưa có `baseURL` hoặc interceptor auth. `notify-common.js` truyền message động qua `text`, PNotify đang đặt `text_escape` mặc định false. Kiểm thử render thông báo dạng text và chỉ hiển thị một lần. Giữ thành phần dùng chung và kiểm thử modal/sidebar trên trình duyệt.
- **Bootstrap hiện tải 5.0.2.** Header của cả CSS lẫn JS xác nhận phiên bản, modal/header có `data-bs-*`. Yêu cầu, comment layout và docs cũ ghi Bootstrap 4/Pcoded. Cần chốt baseline vì layout cũng có class kiểu Bootstrap 4. Giữ nguyên phiên bản trong khi quyết định.
- Layout dùng jQuery **3.7.1**, jQuery UI **1.14.2**, jqxWidgets **14.0.0**, Axios **1.13.2**, Moment **2.31.0**, PNotify **3.0.0**, SweetAlert2 **11.26.25** và Pcoded. Có jQuery 4.0.0 và các build jQuery/UI khác chưa thấy được layout chính chọn. Layout gọi Open Sans từ Google Fonts và CSS Feather/IcoFont/Themify trong `webroot/assets/admin/icon/`. Thư mục icon này vắng và ba path khớp rule ignore `Icon`. Xác minh nguồn asset và khả năng render.
- `composer.json` còn metadata `cakephp/app` và PHP `>=8.1`. Lock có CakePHP **5.4.3**, Authentication **4.2.1**, Authorization **3.5.3**, Migrations **4.9.7**, plugin-installer **2.0.3**, MobileDetect **3.74.4**. Dev khóa Bake **3.8.1**, DebugKit **5.2.4**, Codesniffer **5.3.2**, Dotenv **4.0.0**, PHPUnit **10.5.66**. CakePHP 5.4.3 và Symfony Console v7.4.20 đã khóa yêu cầu PHP **>=8.2**. Host audit có PHP **8.2.12**, `intl`, `mbstring`, `pdo_mysql`, `pdo_sqlite`. PHPStan/Psalm có config nhưng không là dependency runtime trực tiếp. CI upstream dùng nhánh 4.x/5.x, matrix PHP có 8.1 và SQLite. Đồng bộ CI theo baseline khóa và test MySQL/MariaDB.

## 5. Schema, cài đặt và dữ liệu nhạy cảm

| Nguồn | Đã xác minh |
| --- | --- |
| `data/update.sql` | DDL `users`, `roles`, `permissions`, `user_roles`, `role_permissions` trên InnoDB/utf8mb4. Ba bảng chính có PK BIGINT UNSIGNED. Hai bảng nối có PK ghép, FK cascade. Unique username/email/employee, role code và permission code. Thiếu `user_permissions` và seed ADMIN/quyền System đầy đủ. |
| `UserPermissionsTable.php`, `UserPermission.php` | ORM có PK ghép `user_id/permission_id`, `is_allowed`, liên kết Users/Permissions và Timestamp. Entity có `created` và controller gán trường này khi lưu. Cần chốt FK, index và các cột timestamp trước khi cài DB rỗng. |
| `data/units.sql`, `data/units_permissions.sql` | DDL và seed mã quyền Units. Units là mẫu gần nhất về field DemoCategories. |
| `config/schema/i18n.sql`, `config/schema/sessions.sql` | Schema CakePHP tùy chọn. Session runtime dùng `defaults=php`, bảng sessions chưa là dependency bắt buộc. |
| Migrations và seeds | Chưa có `config/Migrations/` hay `config/Seeds/`. Ưu tiên Migrations sẵn trong Composer, schema System rồi Demo, seed System bắt buộc và demo tổng hợp tùy chọn. |

- `config/app.php` lấy timezone app từ env, datasource UTC, dùng file log/cache. Prefix cache lõi/model theo skeleton, cookie session theo PHP và thiếu định danh riêng. `config/bootstrap.php` nạp `.env` khi thiếu `APP_NAME` rồi nạp `app_local.php` nếu có. Installer Composer tạo config local, thư mục writable và salt từ placeholder. Config mẫu có default DB/transport skeleton và debug bật ở local. `.env.example` còn placeholder tên app, còn `postInstall()` hiện không gọi helper `setAppNameInFile()`. Installer có nhánh nới quyền thư mục ghi khi được chọn. Cần chuẩn hóa môi trường, tách datasource default/test, cookie/path, cache, salt, timezone và log theo instance.
- `config/.env` và `config/app_local.php` đang được Git ignore. Có nhóm khóa credential DB và salt. `.env` còn các khóa `HOSPITAL_NAME`, `FOOTER_TEXT`, `DB_POST`, `DATABASE_LOG`. Config local đọc `DB_PORT`. Kiểm tra Git theo tên đường dẫn không tìm thấy hai file này trong các ref local đã có. Kết quả giới hạn ở các đường dẫn đã kiểm tra và không kết luận toàn lịch sử sạch.
- Loại khỏi gói phát hành cấu hình local, credential/DSN, salt đã sinh, mã license, cấu hình IDE cá nhân, logs, session/cache, dump, account thật và vendor cài tại máy. Chỉ theo dõi lock và config mẫu placeholder. Xác minh quyền phân phối Pcoded, jqxWidgets, icon, font Segoe UI, hình ảnh/theme và logo. Header hoặc URL license cho biết nguồn sơ bộ. Chưa thấy file `LICENSE` ở root dù Composer khai báo MIT cho project. Cần đối chiếu giấy phép và thông báo cho từng tài nguyên khi đóng gói.
- Giữ response production và lỗi CLI an toàn. ApiErrorMiddleware đã làm sạch phạm vi opt-in. CreateAdminCommand còn in exception message và bootstrap có nhánh xuất trực tiếp lỗi load config. Cần kiểm thử lỗi ngoài opt-in và cài `--no-dev`.

## 6. Kết quả kiểm thử Phase 1

| Kiểm tra | Kết quả |
| --- | --- |
| `php -l` trên toàn bộ PHP tracked | 97/97 file hợp lệ về cú pháp. |
| `composer --no-plugins --no-interaction validate --no-check-publish` | Manifest hợp lệ. Chưa cài Composer sạch trong lượt audit. |
| PHPUnit Units với bootstrap riêng | 47 test, 178 assertions. Cake routing/middleware/validator thật, ORM và quyền mô phỏng. Không nạp datasource. |
| `composer test` mặc định | Chưa chạy. `phpunit.xml.dist` trỏ tới `tests/bootstrap.php` đang vắng, `.gitignore` chặn test mới mặc định. |
| Providers, Common JS, MariaDB thật, trình duyệt | Chưa chạy trong Phase 1. Các file test Providers/middleware/smoke được docs nhắc chưa có trong checkout. `TEST-RESULTS.txt` và `docs/requirements/units.md` là kết quả lượt trước. Shell audit không tìm thấy `node` trong PATH. |

Lệnh PHPUnit đã chạy từ root repo

```powershell
php -d session.save_path=tmp vendor/bin/phpunit --no-configuration --bootstrap tests/units-bootstrap.php --do-not-cache-result tests/TestCase/Model/Table/UnitsValidationTest.php tests/TestCase/Controller/UnitsControllerTest.php
```
