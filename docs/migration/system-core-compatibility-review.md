# Phase 3.4 — Tương thích System Core với database hrm

Kết luận từ snapshot schema-only và code Starter/V2/V1. **Đường đọc và đăng nhập tương thích về các cột đã thấy. Khả năng chạy trên dữ liệu thật và các đường ghi chưa được xác minh.** Datasource V2 chọn `hrm` và driver MySQL đơn, cổng 3306, nhưng hostname hiệu lực không phải loopback. Không mở kết nối khi chưa xác nhận đúng server local. Không có dữ liệu quyền hoặc tài khoản trong dump. [Bằng chứng DDL](database-schema-evidence.md) · [Kiểm kết nối](../setup/installation.md#kiểm-tra-kết-nối-ứng-dụng)

Đối chiếu 21 file Core, controller, policy và Auth đã đọc cho thấy nội dung V2 trùng Starter. Lock V1/V2 cùng CakePHP 5.4.3, Authentication 4.2.1 và Authorization 3.5.3. Cấu hình Auth và logic điều phối ở V1 có khác biệt được ghi ở các mục bên dưới.

## Sáu bảng Core

| Bảng | Khác biệt và ảnh hưởng |
| --- | --- |
| `users` | Cột ID BIGINT UNSIGNED, username/email unique, password VARCHAR(255), active và timestamp đáp ứng finder hiện tại. V1 có thêm `employee_id BIGINT UNSIGNED NULL`, unique `uq_users_employee`, không có FK Employees. V2 chỉ patch field tài khoản cho phép, không ghi cột liên kết. Kiểm round-trip khi edit, đổi trạng thái, reset trên test DB. |
| `roles` | Cùng ID BIGINT UNSIGNED, code unique, active và audit. V2 giữ `ADMIN` active, ngăn đổi code/deactivate/xóa và bảo vệ bốn grant cốt lõi. Đối chiếu code/case dữ liệu thật và thao tác delegated admin. |
| `permissions` | Cùng ID BIGINT UNSIGNED, unique code, index module và cột hiển thị. Dùng ID hiện có. Đối chiếu ý nghĩa action, module, collation và code cũ còn được V1 sử dụng. |
| `user_roles` | Cùng PK ghép `(user_id, role_id)`, kiểu BIGINT UNSIGNED, `created` nullable, index role và hai FK cascade. V2 dùng association và giao dịch cập nhật membership. Kiểm user/role khóa, gán đồng thời và phạm vi ADMIN. |
| `role_permissions` | Cùng PK ghép `(role_id, permission_id)`, BIGINT UNSIGNED, audit `created`, index permission và hai FK cascade. V2 thay tập quyền trong giao dịch và kiểm delegation. Kiểm bảo toàn quyền các module V1, giao dịch cạnh tranh và các grant bắt buộc của ADMIN. |
| `user_permissions` | V1 dùng PK ghép INT signed, `is_allowed NOT NULL DEFAULT 1`, `created NOT NULL DEFAULT CURRENT_TIMESTAMP`, không có `modified` hoặc FK, collation `utf8mb4_0900_ai_ci`. Starter Fresh dùng BIGINT UNSIGNED, hai FK, thêm `modified`, created nullable, không default Allow. Đường đọc lọc cặp ID và `is_allowed`, không cần modified. |

Timestamp mặc định của [UserPermissionsTable](../../src/Model/Table/UserPermissionsTable.php) có thể đặt `modified` trên entity. CakePHP ORM trích cột từ schema khi lưu, vì vậy đây chưa phải bằng chứng lỗi SQL thiếu cột. [PermissionsController](../../src/Controller/PermissionsController.php) ghi Allow/Deny rõ ràng, khóa dòng User rồi thay tập override trong giao dịch. Kiểm dải INT signed của cả hai ID, timestamp giữ lịch sử, giá trị 0/1, orphan và khả năng chạy song song trước khi mở ghi. Nếu cần, chỉnh cấu hình Timestamp theo các cột thực và kiểm miền ID trước khi ghi. Nâng kiểu hoặc bổ sung FK cần bằng chứng, tác động và duyệt riêng.

## Tài khoản và liên kết nhân viên

- V1 và V2 dùng `DefaultPasswordHasher` trong User Entity. Identifier kiểm username/password qua ORM và `password_verify`; `PASSWORD_DEFAULT` trên PHP 8.2 tạo bcrypt. `SECURITY_SALT` của app không tham gia đường hash/verify này. Không đủ bằng chứng về hash do phiên bản cũ/hệ ngoài tạo. Kiểm thống kê theo họ thuật toán và đăng nhập do chủ tài khoản thực hiện, tránh mọi đầu ra chứa hash. V2 login/logout hiện không lưu `last_login` hoặc rehash trong controller.
- V2 dùng `Users::findActive()` khi login và `ActiveSessionAuthenticator` kiểm lại user active/tồn tại trên request có session. V1 dùng Session authenticator thường và cấu hình resolver không chỉ định finder active. V2 tạo identity riêng và giữ `OrmResolver`, CSRF, redirect/401 và Policy Starter. Role active quyết định quyền hữu hiệu, không thay thế điều kiện user active. [Application](../../src/Application.php) · [Authenticator](../../src/Authenticator/ActiveSessionAuthenticator.php) · [User Entity](../../src/Model/Entity/User.php)
- `employees.id` là INT có dấu, khác `users.employee_id BIGINT UNSIGNED NULL`. V1 có `EmployeesTable::hasOne('Users')`, rule unique, Controller/form gửi ID. Entity V1 chặn mass assignment trường này, nên payload không chứng minh đã gán thành công. Source xác minh quyền edit tài khoản, chưa có quyền gán/gỡ riêng đã chốt. Kiểm số liên kết rỗng/0/orphan và hồ sơ xóa/nghỉ việc. V2 kiểm `users.is_active` khi khóa hoặc login. Chưa xác nhận chính sách tự khóa theo trạng thái nhân viên. Giữ dữ liệu cũ, chưa cần port association hay UI để đọc Core. [Users V1](../../../hrm/src/Controller/UsersController.php) · [Employees V1](../../../hrm/src/Model/Table/EmployeesTable.php) · [Users V2](../../src/Controller/UsersController.php)

## Permission mapping

| Nhóm | Mã và bằng chứng | Trạng thái |
| --- | --- | --- |
| Users | `users.view`, `users.create`, `users.edit`, `users.change_status`, `users.reset_password` | Policy V1/V2 cùng dùng. V2 view chi tiết dùng `users.view`. `users.delete` có tham chiếu Policy nhưng không có action delete trong UsersController V2, giữ mã nếu DB có. |
| Roles | `roles.view`, `roles.create`, `roles.update`, `roles.delete` | Dùng đúng `roles.update` cho edit role, giữ code cũ. |
| Permissions | `permissions.view`, `permissions.assign` | Cùng code trên hai nguồn. `roles.view`, `roles.update` và hai mã permissions tạo bốn grant V2 bảo vệ cho ADMIN. |
| Ethnics | `ethnics.view`, `ethnics.create`, `ethnics.edit`, `ethnics.delete` | Tìm thấy trong Policy V1/V2. Xác nhận mã thật trước khi mở chức năng. |
| Demo | `demo_categories.view`, `demo_categories.create`, `demo_categories.edit`, `demo_categories.delete` | V2 tùy chọn, snapshot không có bảng Demo. |
| Mã V1 khác | Inventory quyền doanh nghiệp và mã LeaveDays trong SQL nguồn | Bằng chứng source giữ giá trị tham chiếu. Cần xác minh tồn tại và consumer trước khi đánh dấu mã không dùng. |

**Không xác định được mã còn thiếu hoặc tồn tại thực tế** từ snapshot không có INSERT. Chạy truy vấn đối chiếu mã trên local đã xác nhận. Mã trùng nghĩa theo source là ứng viên tương thích, chưa xác nhận grant và quyền hữu hiệu. Mã còn thiếu chỉ đề xuất thêm sau khi duyệt module, ý nghĩa và ID tra theo code. Patch nếu cần phải lặp an toàn trên unique code, chỉ chèn mã thiếu và không sửa row cũ, gán role hoặc xóa mã. Chưa có patch để áp dụng. [Truy vấn mã](database-reuse-checklist.md#quyền-thực-tế) · [Inventory quyền](permission-mapping.md)

## Phạm vi điều chỉnh đề xuất

| Vị trí | Kế hoạch sau duyệt |
| --- | --- |
| `src/Model/Table/UserPermissionsTable.php`, `src/Model/Entity/UserPermission.php`, `src/Controller/PermissionsController.php` | Xác nhận kiểu và audit theo schema runtime. Thử lưu/rollback trên test DB, giữ hết grant cũ ngoài phạm vi thao tác, kiểm khóa và delegation. Chỉ chỉnh phần chứng minh cần thiết. |
| `src/Controller/UsersController.php`, `src/Model/Table/UsersTable.php`, `src/Model/Entity/User.php` | Kiểm giữ liên kết khi lưu tài khoản, chỉ mở trường/association khi đã duyệt luồng gán và quyền. Giữ hash và validation. |
| `config/menu.php`, `templates/element/admin/sidebar.php`, `src/Controller/DemoCategoriesController.php` | Bật Demo qua cấu hình có mặc định tắt trong reuse, xác minh bảng và mã trước khi hiện cho cả ADMIN. Kiểm truy cập URL trực tiếp khi bảng chưa sẵn sàng. Sidebar hiện chỉ kiểm PermissionService và ADMIN active bypass tra code. |
| `src/Model/Table/RolesTable.php`, `RolePermissionsTable.php`, `UserRolesTable.php`, `PermissionsTable.php` và entity tương ứng, `RolesController.php` | Đọc tương thích tĩnh. Kiểm FK, quy tắc cascade, khóa khi thay membership hoặc xóa role, giữ grant của app kia. Chưa có thay đổi bắt buộc từ DDL. |
| `src/Service/PermissionService.php`, `src/Policy/BasePolicy.php`, `CrudTablePolicy.php`, ba Policy Core và `AppController.php` | Giữ thứ tự user active → ADMIN active → override Allow/Deny → role active → deny. Giữ các grant cốt lõi, helper/controller allowlist và thông báo lỗi. Kiểm 403 và khác biệt delegation trên bản sao độc lập. |
| `src/Application.php`, `src/Authenticator/ActiveSessionAuthenticator.php` | Giữ Auth/Authorization và session độc lập. Chỉ đề xuất điều chỉnh nếu ca tài khoản hiện tại không tương thích sau kiểm được duyệt. |

Ở Phase 3.4 chỉ review. Các vấn đề về dải ID, thiếu grant và dữ liệu mồ côi cần xác minh trước khi kết luận có DDL bắt buộc. Ghi dùng chung chỉ sau backup, thử restore và nghiệm thu độc lập. [Kế hoạch](database-reuse-decision.md)

## Kết quả Phase 3.5

- Datasource chọn `hrm` như đã chốt. Host hiệu lực chưa xác nhận local, nên kết nối và kiểm quyền/runtime **BLOCKED**.
- Đã xử lý hiển thị Demo tại menu và sidebar. Quyền hữu hiệu, mã catalog và bảng vật lý đều được kiểm. Controller và Policy giữ hành vi. Đã thử hai ca thiếu bảng/mã với ADMIN giả lập và ca đủ điều kiện trên ORM mô phỏng.
- Không thấy code Core cần sửa thêm từ snapshot. Thử Auth bằng hash fixture V1 và ORM giữ liên kết account với Employee đã đạt ngoại tuyến. Dải INT, timestamp, lưu override và round-trip dữ liệu thật vẫn cần test độc lập. [Review Phase 3.5](phase-03-05-compatibility-review.md)
