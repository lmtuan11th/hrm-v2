# CakePHP Application Starter

Nền tảng ứng dụng quản lý trên CakePHP 5, PHP 8.2 và MySQL/MariaDB. System Core gồm Authentication, Dashboard, Users, Roles và Permissions. DemoCategories là mẫu CRUD dùng chung Core, các phần tử giao diện và bộ test HTTP.

- [Cài đặt Starter](docs/setup/installation.md)
- [Khởi tạo database](docs/setup/database-setup.md)
- [Tạo ứng dụng mới](docs/setup/create-new-application.md)
- [Phát triển module CRUD](docs/development/module-pattern.md)
- [Changelog](CHANGELOG.md)

## Cấu hình theo ứng dụng

Dùng `config/.env.example` và `config/app_local.example.php` làm mẫu. Khi chạy với dependencies dev đã cài, bootstrap có thể nạp `config/.env`. Runtime đọc biến môi trường trước và áp dụng override PHP từ `config/app_local.php` sau cấu hình mặc định. Trong production, cấp cấu hình và secret qua môi trường triển khai.

| Thiết lập | Biến môi trường |
| --- | --- |
| Nhận diện | `APP_NAME`, `APP_SHORT_NAME`, `APP_DESCRIPTION`, `APP_VERSION`, `APP_LOGO`, `APP_FAVICON` |
| Định danh riêng | `APP_INSTANCE_KEY` cho mỗi app. Cookie session và CSRF, khóa xác thực trong session, prefix cache và tên log mặc định được sinh từ khóa này. |
| Session và HTTPS | `APP_SESSION_SAVE_PATH` khi cần lưu ngoài `tmp/sessions`. Dùng đường dẫn riêng và có quyền ghi cho từng app. Đặt `APP_COOKIE_SECURE=true` khi phục vụ qua HTTPS nếu proxy không truyền trạng thái HTTPS cho PHP. |
| Secret và DB | `SECURITY_SALT` riêng từng app. `DATABASE_URL` cho runtime, `DATABASE_TEST_URL` cho datasource test riêng. Có thể cấu hình DB runtime bằng `DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASSWORD`, `DB_DATABASE` theo mẫu local. |
| URL, locale và thời gian | `APP_FULL_BASE_URL` theo scheme và host khi cần. `APP_DEFAULT_LOCALE`, `APP_DEFAULT_TIMEZONE` cho hiển thị. |
| Cache và log | `CACHE_DEFAULT_URL`, `CACHE_CAKECORE_URL`, `CACHE_CAKEMODEL_URL` và `LOG_DEBUG_URL`, `LOG_ERROR_URL`, `LOG_QUERIES_URL`. Nếu override, chọn tài nguyên hoặc namespace riêng cho app. |

`APP_LOGO` là đường dẫn ảnh dưới `webroot/img/` theo mặc định. `APP_FAVICON` là đường dẫn công khai dưới `webroot/`. Đặt `DEBUG=false` trong production. Giữ file local, salt và credential ngoài Git.

Cookie và khóa session mới yêu cầu người dùng đăng nhập lại khi chuyển từ cấu hình cũ. Trang header gửi POST có CSRF tới `/users/logout`. API lỗi JSON opt-in vẫn dùng danh sách trong [config/api.php](config/api.php).

## Kiểm thử Core

```powershell
php vendor/bin/phpunit --do-not-cache-result
```

Bootstrap kiểm thử hiện dùng ORM mô phỏng và không nạp datasource. Quy trình tạo schema, seed quyền và quản trị ban đầu dùng script riêng. [Khởi tạo database Starter](docs/setup/database-setup.md).
