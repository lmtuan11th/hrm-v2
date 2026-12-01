# Kiến trúc đích — CakePHP Application Starter

Thiết kế cho ứng dụng quản lý độc lập trên CakePHP 5, PHP 8.2 và MySQL/MariaDB. Giữ phiên bản thư viện đang khóa. Phần mô tả dưới đây là đề xuất triển khai sau Phase 1. Các quyết định cần duyệt nằm trong [kế hoạch](starter-implementation-plan.md).

## Ranh giới module

| Tầng | Trách nhiệm |
| --- | --- |
| Application và config | Bootstrap, middleware, authentication, authorization, route, menu và cấu hình theo instance. |
| System | Dashboard, Users, Roles, Permissions, UserRoles, RolePermissions, UserPermissions và header account. Authentication, CLI khởi tạo và PermissionService dựa trên schema System. |
| Core dùng chung | AppController và helpers, BasePolicy/CrudTablePolicy, ApiProblemException/ApiErrorMiddleware, layout, Common Elements, Common JS/CSS. |
| DemoCategories | Module CRUD tham chiếu dùng chung Core và tài khoản System. Có bảng, seed quyền, route và test riêng. Xóa module demo không làm hỏng luồng cài System, đăng nhập, sidebar hay quản trị. |
| Ứng dụng dẫn xuất | Đổi nhận diện, DB, session, cache, log và thêm schema/module nghiệp vụ của chính ứng dụng. Tích hợp thông tin nhân viên ở module được đặc tả riêng nếu cần. |

Sơ đồ phụ thuộc

```text
Web request → Application + Router → Middleware → Controllers → Tables / Entities
                                                  │             └─ Database của app
                                                  └─ Policies → PermissionService → System
Layout → HeaderAccountCell → Users / authenticated identity
Layout → Sidebar → config/menu.php → PermissionService
Module view → Router URLs + Common Elements → JS module → Axios → HTTP
DemoCategories → AppController + CrudTablePolicy + Common UI + System permissions
CreateAdminCommand → Users + Roles + UserRoles
```

## Cấu hình và cài đặt

- Dùng `config/app.php` cho cấu hình mặc định, `config/app_local.example.php` và `config/.env.example` cho ví dụ theo môi trường. Môi trường triển khai cấp secret và DSN. Định nghĩa rõ thứ tự nạp và precedence giữa env và local overrides. Xử lý `.env` ở dev theo chính sách đã chốt, và xác minh production chạy khi Dotenv/DebugKit vắng.
- Đề xuất các khóa nhận diện `App.name`, `App.shortName`, `App.description`, `App.version`, `App.logo`, `App.favicon`. Dùng chúng ở layout default/login/error, màn hình login và Dashboard. Dùng khóa máy `App.instanceKey` riêng cho cookie/cache bên cạnh tên hiển thị. HTML locale theo cấu hình, các chuỗi nghiệp vụ có thể giữ tiếng Việt.
- Một DB riêng mỗi instance và test DB riêng với credential phạm vi test. Giữ MySQL driver, InnoDB, utf8mb4 và UTC cho kết nối theo cấu hình hiện tại. Cho phép timezone hiển thị theo từng app. Không chia sẻ salt, bộ lưu session hoặc prefix cache giữa các app. Cấu hình tên/phạm vi cookie session và CSRF phù hợp khi nhiều app trên cùng host hoặc subpath. Giữ HttpOnly cho CSRF hiện tại và kiểm tra Secure/SameSite theo môi trường HTTPS.
- Dùng đường dẫn log riêng hoặc log sink phân vùng theo app, tắt query logging ở production, lỗi công khai dùng message chung. Phục vụ từ `webroot/`. Kiểm thử đường dẫn /assets và reverse routing khi cài dưới thư mục con. Installer giữ trách nhiệm config local và thư mục runtime, giới hạn quyền theo người dùng dịch vụ. Chỉ chạy migration/seed bằng lệnh được lựa chọn rõ.
- Cài Composer theo lock, cấu hình instance và datasource rồi chạy migration System và Demo trên DB rỗng. Seed quyền theo module được cài, tạo quản trị bằng CLI và seed dữ liệu Demo tổng hợp nếu cần. Composer hook không tạo tài khoản, không nạp dữ liệu WMS.

## HTTP, authentication và quyền

- `/` là Dashboard đã xác thực. Login form và logout có route tên, sinh URL bằng Cake Router, bảo toàn điểm vào hợp lệ. Đề xuất logout POST kèm CSRF và cập nhật form/link tương ứng. Giữ Session/Form authenticator. Áp dụng điều kiện account active khi đăng nhập và xác định cách thu hồi/kiểm tra phiên khi account bị khóa. Chỉ public các action đã định danh.
- Giữ thứ tự ErrorHandler → Asset → Routing → ApiError → BodyParser → Authentication → Authorization → CSRF → controller. API opt-in qua cấu hình route rõ ràng hoặc map controller/action đã xác minh. Chọn một tiêu chí dùng chung cho middleware và auth redirect. Ưu tiên metadata gắn với route rõ ràng vì nó đặt quyết định ở nguồn định tuyến. Kiểm thử route params, method allowlist, case, prefix/plugin và fallback trước khi thay map. Không tắt CSRF hoặc kiểm tra quyền để đổi response lỗi.
- Page URL dùng HTML/login redirect. JSON API opt-in dùng `401 UNAUTHENTICATED` khi mất phiên, `403` khi bị từ chối, `405` có `Allow` cho endpoint đã định danh và áp dụng theo kiểu routing đã duyệt. Lỗi không match routing theo ErrorHandler chung. Giữ success/message/data, JSON 4xx hợp lệ, errors field khi validation, và thông báo generic 5xx. Kiểm thử xử lý lỗi HTML framework trước khi thêm ErrorController.
- Route quản trị giữ các đường dẫn đang dùng trong đợt đầu, PHP view truyền URL đã sinh vào JS qua cấu hình JSON encode đúng ngữ cảnh. Không đưa domain host hay base path vào JS. Kiểm thử `roles.update` legacy và quyết định phạm vi API quản trị opt-in theo action. Chuyển đổi API có caller ngoài repo cần quyết định riêng.
- Mỗi action nghiệp vụ authorize phía server qua Policy. UI và menu lấy cùng mã quyền. CRUD mới dùng `.view/.create/.edit/.delete`. Giữ semantics PermissionService active user, ADMIN, override, role rồi default deny đến khi chính sách mới được duyệt. Chốt quyền gán role đặc biệt và quyền gán override, tránh cấp ADMIN qua đường lưu Users thông thường. Giữ transaction và bảo vệ người quản trị cuối cùng nếu nằm trong chính sách được duyệt.
- Identity và schema System cung cấp username, full name, email. Header chỉ hiển thị field được phép, dùng chữ cái đại diện nếu thiếu ảnh hợp lệ. Quản trị tài khoản giữ reset, khóa/mở khóa, gán role và guard tự sửa/tự khóa. Employee ID, tra Employees, bảng và selector tổ chức rời khỏi đường chạy Core. Không sao chép luật mật khẩu/role sang Demo.

## Schema đích đề xuất

| Bảng | Hợp đồng chính |
| --- | --- |
| `users` | PK BIGINT UNSIGNED theo baseline, unique username, email nullable với quy tắc dữ liệu được duyệt, password hash, full_name, is_active, last_login, created, modified. Bỏ `employee_id` và unique tương ứng khỏi schema DB rỗng. |
| `roles` | PK BIGINT UNSIGNED, unique code, name, description, is_active, timestamps. Seed `ADMIN` active theo code. |
| `permissions` | PK BIGINT UNSIGNED, unique code, name, module có index, description, timestamps. Registry tối thiểu cho System và Demo theo code. |
| `user_roles` | PK ghép `user_id/role_id`, created, index phụ theo role, FK theo baseline đã đối chiếu. |
| `role_permissions` | PK ghép `role_id/permission_id`, created, index phụ theo permission, FK theo baseline. |
| `user_permissions` | PK ghép `user_id/permission_id`, `is_allowed` boolean, `created` theo Table/Entity hiện tại, index và FK Users/Permissions nhất quán với quyết định xóa dữ liệu. |
| `demo_categories` | `id, code, name, description, order_no, is_active, created_by, modified_by, created, modified, is_deleted`. Unique `uq_demo_categories_code` bao gồm row xóa mềm, index danh sách theo điều kiện visible/thứ tự. Kiểu audit actor tương thích schema Users. |
| `i18n` / `sessions` | SQL tùy chọn khi app chọn chế độ tương ứng. |

Migration System tạo bảng cha trước bảng nối. Seed chạy lại theo code không nhân bản, không gán role theo ID cố định hoặc sửa quyền đã cấp ngoài phạm vi seed đã duyệt. Không dùng tài khoản/password mặc định trong seed. `create_admin` lấy tài khoản từ input vận hành, nhập mật khẩu kín, hash qua User Entity và lưu role trong cùng transaction. DDL và seed hướng tới DB Starter mới. Các ứng dụng clone có dữ liệu cần kế hoạch chuyển đổi riêng nếu phát sinh yêu cầu.

## DemoCategories và giao diện

| Tác vụ | HTTP và URL đề xuất | Quyền |
| --- | --- | --- |
| Trang quản lý | GET `/demo-categories` | `demo_categories.view` |
| Danh sách và lọc | GET `/demo-categories/get-demo-categories` | `demo_categories.view` |
| Chi tiết | GET `/demo-categories/view/{id}` | `demo_categories.view` |
| Tạo | POST `/demo-categories/add` | `demo_categories.create` |
| Sửa | PUT `/demo-categories/edit/{id}` | `demo_categories.edit` |
| Xóa mềm | DELETE `/demo-categories/delete/{id}` | `demo_categories.delete` |

- Dùng keyword mã/tên và filter `is_active` giữ được `0`. Mặc định sort `order_no, id`. Validate trường, whitelist input/output, PUT một phần và từ chối nếu không có field hợp lệ. Audit/timestamp do server quản lý. Ghi trùng mã từ rule hay unique index cùng `409 DUPLICATE_CODE`. Record xóa mềm ẩn khỏi list và trả 404 khi view/edit/delete. Nghiệm thu lựa chọn collation, lengths, default và quy tắc cạnh tranh trước migration.
- Dùng Providers làm mẫu layout, URL sinh từ server và retry UI. Dùng Units làm mẫu field, marshalling nullable, khóa bản ghi và test liên quan. Kiểm tra quan hệ Demo theo schema được duyệt. Map `Units.deleteReferences` chỉ dành cho Units. Định nghĩa delete guard mới khi Demo có tham chiếu thực tế.
- Giữ module script theo IIFE và load order từ layout. Dùng CrudUI, Common Elements, JqxCommon, FormCommon/FormSearch, GridCommon/GridLayout, CrudCommon, Axios và Notify hiện có. Giữ client paging cho dữ liệu nhỏ. Kiểm tra Bootstrap/Pcoded thực tế, modal, sidebar, icon, resize, escaping và quyền nút. Không thêm framework hoặc CDN.

Tách Providers/Units sau khi System và Demo qua các cổng trong [kế hoạch triển khai](starter-implementation-plan.md). Danh sách exact path và trạng thái nằm trong [danh mục file](starter-file-inventory.md).
