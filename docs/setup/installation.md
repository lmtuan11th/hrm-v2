# Cài đặt Application Starter

## Điều kiện

- PHP 8.2 cho bộ dependency hiện khóa, Composer và MySQL hoặc MariaDB. PHP cần các extension mà lock yêu cầu, gồm các extension dùng runtime như `intl`, `mbstring` và `pdo_mysql`.
- Web server phục vụ `webroot/` và chuyển các route ứng dụng đến `webroot/index.php`. Cấp quyền ghi cho thư mục runtime trong `tmp/` và `logs/`. Kiểm tra URL nếu đặt dưới thư mục con.
- Asset giao diện đã có trong repo. Đối chiếu giấy phép và quyền phân phối trước khi phát hành app mới.

## Các bước

1. Từ root repo, chạy `composer install` theo lock và `composer check-platform-reqs`. Khi cài production, dùng `composer install --no-dev` và cấp cấu hình từ môi trường.
2. Tạo cấu hình riêng qua `config/.env.example` và `config/app_local.example.php` hoặc qua môi trường triển khai. Giữ file local sẵn có khi cập nhật app. Đặt `APP_INSTANCE_KEY` duy nhất, datasource và salt riêng, `DEBUG=false` ngoài môi trường phát triển.
3. Sau khi được phép thao tác DB, tạo database rỗng, áp dụng schema và seed rồi tạo quản trị đầu tiên bằng prompt kín. Development mặc định dùng `cakephp_starter_dev`. [Hướng dẫn database](database-setup.md).
4. Đăng nhập qua `/users/login`, kiểm tra Dashboard và Users/Roles/Permissions. Khởi tạo schema Demo rồi mở `/demo-categories` để chạy walkthrough theo quyền đã cấp. [Checklist nghiệm thu](../development/starter-acceptance.md).

Suite ngoại tuyến chạy bằng `composer test -- --do-not-cache-result`. Bootstrap test dùng ORM mô phỏng và không nạp datasource.
