# Cài đặt HRM V2

## Điều kiện

- PHP 8.2, Composer, MySQL hoặc MariaDB. Kiểm tra extension với `composer check-platform-reqs`. Ứng dụng cần các extension runtime như `intl`, `mbstring` và `pdo_mysql`.
- Trên Windows/XAMPP, kiểm `php -v`, `php --ri pdo_mysql` và `& 'C:/xampp8_2/mysql/bin/mysqld.exe' --version`. Phiên bản binary giúp đối chiếu với `VERSION()` của instance ở bước preflight.
- Web server phục vụ `webroot/` và chuyển route đến `webroot/index.php`. Cho tiến trình web quyền ghi `tmp/` và `logs/`, gồm `tmp/sessions/`.
- Trong XAMPP, có thể dùng virtual host hoặc alias trỏ vào `webroot/`. Dùng đúng URL đã cấu hình, ví dụ `http://localhost/hrm-v2/` nếu alias là `/hrm-v2`.

## Chuẩn bị cấu hình development

1. Từ root repo, dùng `composer install` để lấy các phiên bản đã khóa. Installer có thể tạo `config/app_local.php` và salt khi file local chưa tồn tại. Giữ file local sẵn có khi cập nhật.
2. Nếu thiếu `config/.env`, sao chép `config/.env.example` sang `config/.env`. Nếu thiếu `config/app_local.php`, dùng `config/app_local.example.php` và cấu hình salt riêng. CakePHP nạp `.env` khi dependency dev có mặt. Biến do runtime cấp có ưu tiên so với `.env`. `app_local.php` có thể ghi đè cấu hình PHP mặc định.
3. Chuẩn bị thông tin kết nối HRM V2 cho database `hrm` hiện có. `config/.env.example` dùng tên `hrm`. Dùng `DB_*` với `app_local.php` theo mẫu hoặc dùng `DATABASE_URL`. Kiểm DSN, biến runtime và override PHP trước khi thay datasource, giữ tài khoản/mật khẩu được cấp.
4. Chạy PHPUnit ngoại tuyến. Kiểm datasource qua guard bên dưới. Khi endpoint local đã xác nhận, dùng DB user chỉ đọc để kiểm account hiện tại. [Tích hợp database](database-setup.md) · [Checklist reuse](../migration/database-reuse-checklist.md)

| Thiết lập | Giá trị và cách dùng |
| --- | --- |
| Nhận diện | `APP_NAME="Human Resource Management"`, `APP_SHORT_NAME=HRM`, `APP_VERSION=2.0.0-dev`. `APP_DESCRIPTION` hiển thị ở Tổng quan. `APP_LOGO` tham chiếu `webroot/img/`; `APP_FAVICON` sinh URL theo base path. |
| Phân tách phiên | Với `APP_INSTANCE_KEY=hrm_v2_dev`, session dùng `HRM_V2_SESSION`, CSRF dùng `csrf_hrm_v2_dev`, namespace cache là `hrm_v2_`. Key riêng cho instance khác sinh cookie, cache, Auth và log khác. Đổi tên cookie hoặc key làm phiên cũ không còn được dùng. |
| Thư mục và HTTPS | Session mặc định lưu dưới `tmp/sessions/` của app. Nếu dùng `APP_SESSION_SAVE_PATH`, đặt thư mục riêng có quyền ghi. Nếu proxy HTTPS cần cấu hình rõ, đặt `APP_COOKIE_SECURE=true`. |
| Database | Với XAMPP local dùng `DB_HOST=127.0.0.1`, `DB_PORT=3306` hoặc port đã xác nhận, `DB_DATABASE=hrm` và điền `DB_USER`, `DB_PASSWORD` theo tài khoản được cấp. Nếu dùng `DATABASE_URL`, xác nhận đích trong DSN và URL-encode thành phần username/password khi cần. `DATABASE_TEST_URL` dành cho schema test riêng. |
| Salt và debug | Đặt `SECURITY_SALT` riêng cho instance theo hướng dẫn bên dưới. `DEBUG=false` là mặc định, chỉ đổi sang true khi chẩn đoán local. |
| URL và thời gian | `APP_FULL_BASE_URL=http://localhost:8081` nếu cần địa chỉ tuyệt đối cố định. Base path do web server và Router nhận diện. Locale `vi_VN`, `APP_DEFAULT_TIMEZONE=Asia/Ho_Chi_Minh`. Timezone kết nối DB mặc định là `UTC`. Quy ước DATETIME và log cần xác nhận trong phase chấm công. |
| Cache và log | Giữ đường dẫn theo root app. Nếu dùng `CACHE_*_URL` hoặc `LOG_*_URL`, cấu hình tài nguyên/namespace riêng cho HRM V2. |

Giữ `config/.env`, `config/app_local.php` và dữ liệu kết nối ngoài Git. Production cấp biến qua môi trường triển khai và dùng `DEBUG=false`.

Nếu cài mới và chưa có salt riêng, tạo bằng PHP trên terminal local rồi điền giá trị vào `SECURITY_SALT` trong `config/.env` hoặc cơ chế cấu hình secret đã dùng. Giữ salt riêng đã cấu hình cho instance này khi cài lại.

```powershell
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

## Kiểm tra kết nối ứng dụng

Từ root repo, dùng đoạn PowerShell dưới đây để kiểm datasource hiệu lực. Mặc định chỉ nạp cấu hình. Đặt `$probeLive = true` sau khi người vận hành xác nhận XAMPP local, port và tài khoản SELECT cho `hrm`. Tại mốc review này datasource chọn `hrm` nhưng hostname hiệu lực không phải loopback. Dừng trước khi kết nối và xác minh thông tin kết nối local. Nếu port khác 3306, sửa `$port` theo port đã xác nhận.

```powershell
@'
<?php
ini_set('display_errors', '0');
try {
    require 'vendor/autoload.php';
    (new App\Application(getcwd() . '/config'))->bootstrap();

    $db = Cake\Datasource\ConnectionManager::get('default');
    $driver = $db instanceof Cake\Database\Connection ? $db->getWriteDriver() : null;
    $port = 3306;
    $probeLive = false;
    if (!$driver instanceof Cake\Database\Driver\Mysql || $db->getReadDriver() !== $driver) {
        throw new RuntimeException('Unexpected datasource');
    }

    $config = $driver->config();
    if (
        !in_array($config['host'] ?? null, ['127.0.0.1', '::1'], true)
        || (int)($config['port'] ?? 3306) !== $port
        || ($config['database'] ?? null) !== 'hrm'
        || !empty($config['unix_socket'])
        || !empty($config['init'])
        || isset($config['flags'][PDO::MYSQL_ATTR_INIT_COMMAND])
    ) {
        throw new RuntimeException('Unexpected development target or initialization');
    }

    if (!$probeLive) {
        echo "Offline datasource matches the local HRM target.\n";
        exit(0);
    }

    $metadata = $db->execute(
        'SELECT DATABASE() AS schema_name, VERSION() AS server_version, '
        . '@@port AS server_port, @@character_set_database AS schema_charset, '
        . '@@collation_database AS schema_collation'
    )->fetch('assoc');
    if (
        !$metadata || $metadata['schema_name'] !== 'hrm'
        || (int)$metadata['server_port'] !== $port
    ) {
        throw new RuntimeException('Unexpected schema metadata');
    }
    echo json_encode($metadata, JSON_THROW_ON_ERROR), PHP_EOL;
} catch (Throwable) {
    file_put_contents('php://stderr', "Could not verify the local HRM V2 development datasource.\n");
    exit(1);
}
'@ | php -d xdebug.mode=off
if ($LASTEXITCODE -ne 0) { throw 'Dừng để xác minh datasource local hrm' }
```

Ghi nhận version và charset/collation thực tế cho checklist. Nếu lỗi, kiểm cấu hình local, TCP và quyền SELECT với người vận hành. Giữ file cấu hình hiện có và thông tin xác thực ngoài đầu ra.

## Chạy development trên cổng 8081

Nếu file local có nhận diện hoặc timezone cũ, đặt biến cho phiên PowerShell trước khi chạy. CakePHP ưu tiên biến runtime so với .env; kiểm tra cả app_local.php nếu có override PHP. Dùng một phiên PowerShell dành riêng cho HRM V2. Chỉ khởi chạy với datasource local và quyền DB chỉ đọc đã xác minh cho walkthrough.

```powershell
$env:APP_INSTANCE_KEY = 'hrm_v2_dev'
$env:APP_NAME = 'Human Resource Management'
$env:APP_SHORT_NAME = 'HRM'
$env:APP_VERSION = '2.0.0-dev'
$env:APP_FULL_BASE_URL = 'http://localhost:8081'
$env:APP_DEFAULT_TIMEZONE = 'Asia/Ho_Chi_Minh'
php bin/cake.php server --host 127.0.0.1 --port 8081
```

Mở `http://localhost:8081/`. 8081 là tùy chọn của Cake server. Nếu chạy Apache/XAMPP, cấu hình host/port và base path ở web server. [Review Foundation](../migration/phase-02-foundation-review.md)

## Kiểm tra

```powershell
php vendor/bin/phpunit --do-not-cache-result
```

Bộ test ngoại tuyến dùng ORM mô phỏng. Phase 3.5 đạt 99 test. Kiểm runtime vẫn chờ xác minh endpoint XAMPP local.

1. Sau khi guard và checklist đạt, chạy app với tài khoản DB chỉ đọc. Mở `/users/login` dưới đúng base path và để chủ tài khoản nhập thông tin HRM V1 hiện có.
2. Kiểm Dashboard/header, Users/Roles/Permissions ở chế độ xem, bộ lọc, grid/dropdown, modal xem và toolbar theo quyền. Trong DevTools, kiểm JS/CSS Common tải được, Ajax đúng URL/status và không có lỗi console. Menu Demo chỉ hiện khi có bảng, mã và quyền hiệu lực. Chỉ dùng URL Demo trực tiếp trên datasource test đã có schema.
3. Kiểm logout qua POST và CSRF, truy cập không đủ quyền nhận 403, rồi xác nhận phiên V1 vẫn hoạt động độc lập. CRUD, reset password và phân quyền ghi thuộc datasource test độc lập. [Review Phase 3.5](../migration/phase-03-05-compatibility-review.md)
