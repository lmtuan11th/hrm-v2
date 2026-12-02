# Cài đặt HRM V2

## Điều kiện

- PHP 8.2, Composer, MySQL hoặc MariaDB. Kiểm tra extension với `composer check-platform-reqs`. Ứng dụng cần các extension runtime như `intl`, `mbstring` và `pdo_mysql`.
- Web server phục vụ `webroot/` và chuyển route đến `webroot/index.php`. Cho tiến trình web quyền ghi `tmp/` và `logs/`, gồm `tmp/sessions/`.
- Trong XAMPP, có thể dùng virtual host hoặc alias trỏ vào `webroot/`. Dùng đúng URL đã cấu hình, ví dụ `http://localhost/hrm-v2/` nếu alias là `/hrm-v2`.

## Chuẩn bị cấu hình development

1. Từ root repo, dùng `composer install` để lấy các phiên bản đã khóa. Installer có thể tạo `config/app_local.php` và salt khi file local chưa tồn tại. Giữ file local sẵn có khi cập nhật.
2. Nếu thiếu `config/.env`, sao chép `config/.env.example` sang `config/.env`. Nếu thiếu `config/app_local.php`, dùng `config/app_local.example.php` và cấu hình salt riêng. CakePHP nạp `.env` khi dependency dev có mặt. Biến do runtime cấp có ưu tiên so với `.env`. `app_local.php` có thể ghi đè cấu hình PHP mặc định.
3. Điền thông tin kết nối được cấp cho HRM V2. Dùng `DB_*` với `app_local.php` theo mẫu, hoặc `DATABASE_URL`. Kiểm cả DSN và override PHP vì chúng có thể thay đích kết nối. Tên database development dự kiến là `hrm_v2_dev`. Test có truy cập dữ liệu dùng datasource riêng như `hrm_v2_test`.
4. Chạy suite ngoại tuyến để kiểm Core trước. Khi được phép khởi tạo database, áp dụng tài liệu database rồi chạy walkthrough trên app. [Hướng dẫn database](database-setup.md) · [Checklist Starter](../development/starter-acceptance.md)

| Thiết lập | Giá trị và cách dùng |
| --- | --- |
| Nhận diện | `APP_NAME="Human Resource Management"`, `APP_SHORT_NAME=HRM`, `APP_VERSION=2.0.0-dev`. `APP_DESCRIPTION` hiển thị ở Tổng quan. `APP_LOGO` tham chiếu `webroot/img/`; `APP_FAVICON` sinh URL theo base path. |
| Phân tách phiên | Với `APP_INSTANCE_KEY=hrm_v2_dev`, session dùng `HRM_V2_SESSION`, CSRF dùng `csrf_hrm_v2_dev`, namespace cache là `hrm_v2_`. Key riêng cho instance khác sinh cookie, cache, Auth và log khác. Đổi tên cookie hoặc key làm phiên cũ không còn được dùng. |
| Thư mục và HTTPS | Session mặc định lưu dưới `tmp/sessions/` của app. Nếu dùng `APP_SESSION_SAVE_PATH`, đặt thư mục riêng có quyền ghi. Nếu proxy HTTPS cần cấu hình rõ, đặt `APP_COOKIE_SECURE=true`. |
| Database và secret | `DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASSWORD`, `DB_DATABASE` hoặc `DATABASE_URL`. `DATABASE_TEST_URL` dành cho kịch bản test có DB. Cấp salt và thông tin kết nối riêng qua local hoặc môi trường triển khai. |
| URL và thời gian | `APP_FULL_BASE_URL` dùng scheme và host khi cần cấu hình URL tuyệt đối. Base path do web server và Router nhận diện. Locale `vi_VN`, `APP_DEFAULT_TIMEZONE=Asia/Ho_Chi_Minh`. Timezone kết nối DB mặc định giữ `UTC`; quy ước DATETIME và log cần xác nhận trong phase chấm công. |
| Cache và log | Giữ đường dẫn theo root app. Nếu dùng `CACHE_*_URL` hoặc `LOG_*_URL`, cấu hình tài nguyên/namespace riêng cho HRM V2. |

Giữ `config/.env`, `config/app_local.php` và dữ liệu kết nối ngoài Git. Production cấp biến qua môi trường triển khai và dùng `DEBUG=false`.

## Chạy development trên cổng 8081

Nếu file local có nhận diện hoặc timezone cũ, đặt biến cho phiên PowerShell trước khi chạy. CakePHP ưu tiên biến runtime so với .env; kiểm tra cả app_local.php nếu có override PHP. Dùng một phiên PowerShell dành riêng cho HRM V2 và xác nhận datasource local trước khi đăng nhập.

```powershell
$env:APP_INSTANCE_KEY = 'hrm_v2_dev'
$env:APP_NAME = 'Human Resource Management'
$env:APP_SHORT_NAME = 'HRM'
$env:APP_VERSION = '2.0.0-dev'
$env:APP_DEFAULT_TIMEZONE = 'Asia/Ho_Chi_Minh'
php bin/cake.php server --host 127.0.0.1 --port 8081
```

Mở `http://127.0.0.1:8081/`. 8081 là tùy chọn của Cake server. Nếu chạy Apache/XAMPP, cấu hình host/port và base path ở web server. [Review Foundation](../migration/phase-02-foundation-review.md)

## Kiểm tra

```powershell
php vendor/bin/phpunit --do-not-cache-result
```

Bộ test ngoại tuyến dùng ORM mô phỏng. Walkthrough sau khi DB được duyệt gồm mở URL cài đặt, đăng nhập ở `/users/login` dưới đúng base path, kiểm logo/favicon và Dashboard, kiểm menu theo quyền, đăng xuất qua POST và kiểm DemoCategories sau khi có schema mẫu.
