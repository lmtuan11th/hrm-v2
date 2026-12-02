# Khởi tạo database development của HRM V2

Quy trình dành cho một database MySQL/MariaDB rỗng và đã được duyệt. Tên development dự kiến là `hrm_v2_dev`. Các script bên dưới khởi tạo Core và mẫu CRUD. Phase 2 chuẩn bị cấu hình kết nối. DDL và dữ liệu nghiệp vụ HRM được xử lý ở Phase 3 trở đi.

## Bảng cần thiết

| Bảng | Vai trò |
| --- | --- |
| `users` | Danh tính, hash mật khẩu, trạng thái và timestamp theo Core Starter. |
| `roles` | Vai trò có code duy nhất và trạng thái hiệu lực. |
| `permissions` | Danh mục mã quyền, tên hiển thị và nhóm module. |
| `user_roles` | Gán vai trò cho tài khoản, khóa chính ghép `(user_id, role_id)`. |
| `role_permissions` | Gán quyền cho vai trò, khóa chính ghép `(role_id, permission_id)`. |
| `user_permissions` | Quyền ghi đè theo tài khoản, khóa chính ghép `(user_id, permission_id)`. `is_allowed` bằng 0 là từ chối, 1 là cho phép. |
| `demo_categories` | Bảng tùy chọn của DemoCategories, có unique code, audit và xóa mềm. |

Sáu bảng System theo các Table tương ứng và thứ tự kiểm tra của PermissionService. Bảng nối tham chiếu bảng cha bằng BIGINT UNSIGNED. Bảng `sessions` chỉ cần khi cấu hình lưu session trong database. Bảng `i18n` chỉ cần khi dùng schema dịch ORM tương ứng.

Quy trình khởi tạo chỉ dùng các script System và DemoCategories được liệt kê dưới đây. Với một database đã có dữ liệu, cần kế hoạch chuyển đổi riêng.

## Thứ tự áp dụng

1. Chuẩn bị database rỗng và thông tin kết nối đã được duyệt. Kiểm tra host, port và tên database trước khi import.
2. Áp dụng [starter_system.sql](../../data/starter_system.sql) một lần. Script tạo bảng cha trước bảng nối. MySQL/MariaDB có thể commit DDL riêng lẻ, nên kiểm tra ngay nếu import dừng giữa chừng.
3. Áp dụng [starter_system_seed.sql](../../data/starter_system_seed.sql). Seed tạo vai trò `ADMIN` active, đăng ký 11 mã quyền đang có action quản trị và gán bốn mã được controller bảo vệ cho ADMIN. ID được tra bằng code. ADMIN active vẫn có đường kiểm quyền đặc biệt trong PermissionService. Seed có thể chạy lại mà không ghi đè dữ liệu hoặc cấp thêm vai trò cho user.
4. Nếu dùng DemoCategories, áp dụng [demo_categories.sql](../../data/demo_categories.sql) một lần rồi [demo_categories_permissions.sql](../../data/demo_categories_permissions.sql). Bốn mã Demo được đăng ký mà chưa gán role. Tài khoản thường cần cấp quyền theo quy trình quản trị. Script chứa schema và metadata quyền, không có dữ liệu danh mục mẫu.

Cấu hình dev dựa trên [config/.env.example](../../config/.env.example) và [config/app_local.example.php](../../config/app_local.example.php). Với kết nối qua `DB_*`, cấu hình PHP local cần đọc các biến theo mẫu. Có thể dùng `DATABASE_URL` cho runtime, `DATABASE_TEST_URL` cho DB test riêng như `hrm_v2_test`. Kiểm tra override hiện có để HRM V2 trỏ đúng nguồn. Dùng salt và credential riêng theo môi trường.

## Liên kết Users–Employees

- DDL Core V2 chưa có `users.employee_id` và source V2 chưa có Employees. HRM cũ khai báo `users.employee_id BIGINT UNSIGNED NULL` và unique `uq_users_employee`, cho phép tài khoản chưa gắn hồ sơ và tối đa một tài khoản trên mỗi ID nhân viên. `data/update.sql` cũ chưa khai báo FK sang Employees. `EmployeesTable::hasOne('Users')` và rule unique trong `UsersTable` thể hiện quan hệ ở ORM.
- Controller/JS cũ có truyền `employee_id` khi lưu tài khoản, nhưng `User::$_accessible` chặn field và đường lưu gọi `patchEntity()` thông thường. Cần đối chiếu dữ liệu nguồn hoặc fixture trước khi dùng UI cũ làm bằng chứng liên kết đã được lưu.
- Phase 3 cần xác minh kiểu và dải ID của Employees, dòng trùng/orphan, tài khoản không có hồ sơ và nguồn tạo liên kết. Chốt chính sách gỡ liên kết, khóa tài khoản và xử lý hồ sơ đã xóa mềm trước khi quyết định FK hoặc cách map ID. Giữ quyền đăng nhập và role/quyền hữu hiệu theo tài khoản.
- Khi đưa vào Phase 5, xác định ai được xem/gán/gỡ liên kết và trong phạm vi nhân viên nào. Kiểm các ca tài khoản quản trị không có hồ sơ, ID hợp lệ, ID trùng/không tồn tại, nhân viên đã xóa, gán đồng thời và lưu lại qua UI/API trên DB test đã duyệt.

Nguồn [DDL đích](../../data/starter_system.sql) · [DDL cũ](../../../hrm/data/update.sql) · [EmployeesTable cũ](../../../hrm/src/Model/Table/EmployeesTable.php) · [User cũ](../../../hrm/src/Model/Entity/User.php) · [UsersController cũ](../../../hrm/src/Controller/UsersController.php) · [So sánh database](../migration/database-comparison.md).

## Tạo quản trị đầu tiên

Script CLI `bin/create-starter-admin.php` nhận tên database đã xác nhận và username do người vận hành chọn. Nó đối chiếu cấu hình MySQL/MariaDB mặc định, yêu cầu datasource đơn và đọc mật khẩu cùng dòng xác nhận qua stdin. Mật khẩu tối thiểu 12 ký tự và tối đa 72 byte UTF-8 theo bcrypt hiện hành. User Entity thực hiện hash. Một transaction tạo user và liên kết với vai trò ADMIN active. Script khóa dòng role khi kiểm tra, từ chối nếu username đã tồn tại hoặc role ADMIN đã có thành viên.

Ví dụ PowerShell để thực hiện sau khi được phép, từ root repo

```powershell
$db = 'hrm_v2_dev'
$username = Read-Host 'Username cho quản trị đầu tiên'
$first = Read-Host 'Mật khẩu' -AsSecureString
$second = Read-Host 'Nhập lại mật khẩu' -AsSecureString
$previousEncoding = $OutputEncoding
try {
    $OutputEncoding = [System.Text.UTF8Encoding]::new($false)
    @(
        [pscredential]::new('admin-input', $first).GetNetworkCredential().Password
        [pscredential]::new('admin-input', $second).GetNetworkCredential().Password
    ) | php bin/create-starter-admin.php $db $username
    if ($LASTEXITCODE -ne 0) { throw 'Tạo quản trị ban đầu thất bại' }
} finally {
    $OutputEncoding = $previousEncoding
    $first.Dispose()
    $second.Dispose()
}
```

Dùng prompt kín để tránh đối số, lịch sử shell hoặc file chứa mật khẩu. Chạy trên terminal của người vận hành, hạn chế transcript ghi nhận giá trị biến. CLI `create_admin` cũ dùng prompt thường và đứng ngoài quy trình khởi tạo này.

## Kiểm tra nghiệm thu

| Kiểm tra | Cách nghiệm thu HRM V2 |
| --- | --- |
| Import trên DB rỗng và chạy lại seed | Kiểm tra đủ 6 bảng System, 1 role ADMIN active, 11 mã quyền System và 4 gán quyền ADMIN. Nếu áp dụng Demo, kiểm tra thêm 1 bảng và 4 mã. Chạy lại các seed và kiểm tra số dòng giữ nguyên. |
| Tạo quản trị và đăng nhập | Chạy script, đăng nhập, xác minh membership ADMIN và việc lưu mật khẩu dưới dạng hash. Chạy lại script phải từ chối và giữ nguyên user/role. |
| Tài khoản thường | Kiểm tra quyền từ role, override từ chối và Demo CRUD. |

Kết quả kiểm thử offline và trạng thái nghiệm thu database thật được ghi ở [tiến độ chuyển đổi](../migration/migration-progress.md).
