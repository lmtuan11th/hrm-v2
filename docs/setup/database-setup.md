# Khởi tạo database Starter

Quy trình dành cho một database MySQL/MariaDB rỗng. Tên development dự kiến là `cakephp_starter_dev`. Các script SQL sử dụng cơ chế đã có trong dự án và không chạy tự động từ CakePHP.

## Bảng cần thiết

| Bảng | Vai trò |
| --- | --- |
| `users` | Danh tính, hash mật khẩu, trạng thái và timestamp. Không có cột liên kết nhân viên. |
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

Cấu hình dev dựa trên [config/.env.example](../../config/.env.example) và [config/app_local.example.php](../../config/app_local.example.php). Với kết nối qua `DB_*`, cấu hình PHP local cần đọc các biến theo mẫu. Có thể dùng `DATABASE_URL` cho runtime, `DATABASE_TEST_URL` cho DB test riêng. Chọn một cách cấu hình nhất quán và kiểm tra override hiện có. Dùng salt riêng, credential riêng theo môi trường và giữ `DEBUG=false`. Không lưu secret thực vào file mẫu, Git hoặc tài liệu.

## Tạo quản trị đầu tiên

Script CLI `bin/create-starter-admin.php` nhận tên database đã xác nhận và username do người vận hành chọn. Nó đối chiếu cấu hình MySQL/MariaDB mặc định, yêu cầu datasource đơn và đọc mật khẩu cùng dòng xác nhận qua stdin. Mật khẩu tối thiểu 12 ký tự và tối đa 72 byte UTF-8 theo bcrypt hiện hành. User Entity thực hiện hash. Một transaction tạo user và liên kết với vai trò ADMIN active. Script khóa dòng role khi kiểm tra, từ chối nếu username đã tồn tại hoặc role ADMIN đã có thành viên.

Ví dụ PowerShell để thực hiện sau khi được phép, từ root repo

```powershell
$db = 'cakephp_starter_dev'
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

| Kiểm tra | Kết quả ở Phase 4 |
| --- | --- |
| Đối chiếu offline schema, thứ tự bảng cha/bảng nối, danh mục quyền và tập script khởi tạo | PASS. Đã đối chiếu 6 bảng, 11 mã System, 4 quyền bảo vệ ADMIN và 4 mã Demo. |
| Kiểm tra CLI ngoại tuyến | PASS. PHP lint, trợ giúp, từ chối mật khẩu ngắn hoặc xác nhận lệch. Các nhánh thử dừng trước khi nạp datasource. |
| Hồi quy dự án | PASS. PHPUnit 114 test, 437 assertions với bootstrap không nạp datasource. |
| Import trên DB rỗng và chạy lại seed | NOT TESTED trên MySQL/MariaDB. Sau khi được phép, kiểm tra đủ 6 bảng System, 1 role ADMIN active, 11 mã quyền System và 4 gán quyền ADMIN. Nếu áp dụng Demo, kiểm tra thêm 1 bảng và 4 mã. Chạy lại các seed và kiểm tra số dòng giữ nguyên. |
| Tạo quản trị và đăng nhập | NOT TESTED trên DB thật. Sau khi được phép, chạy script, đăng nhập, kiểm tra liên kết và password hash mà không in hash. Chạy lại script phải từ chối và giữ nguyên user/role. |
| Tài khoản thường | NOT TESTED trên DB thật. Sau khi được phép, kiểm tra quyền từ role, override từ chối và Demo CRUD. |
