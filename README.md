# Human Resource Management (HRM)

HRM V2 phiên bản 2.0.0-dev phát triển từ CakePHP Application Starter v1.0.0. Foundation gồm Tổng quan, quản trị tài khoản/phân quyền, cấu hình development riêng và DemoCategories làm mẫu CRUD. [Review Phase 2](docs/migration/phase-02-foundation-review.md)

## Bắt đầu

1. Chuẩn bị PHP 8.2, Composer và cấu hình web server phục vụ `webroot/`. Dùng phiên bản dependency trong `composer.lock`.
2. Dùng `config/.env.example` và `config/app_local.example.php` để chuẩn bị cấu hình local. Development dùng instance và database riêng `hrm_v2_dev`, cookie `HRM_V2_SESSION` và timezone `Asia/Ho_Chi_Minh`. Giữ file local khi cập nhật. [Cài đặt và xử lý override](docs/setup/installation.md)
3. Khi datasource local đã được xác nhận, chạy `php bin/cake.php server --host 127.0.0.1 --port 8081` và mở `http://127.0.0.1:8081/`. Nếu dùng Apache/XAMPP, theo base path của virtual host hoặc alias hiện có.
3. Chạy bộ kiểm thử ngoại tuyến từ root repo. Khi database riêng đã được duyệt và khởi tạo, kiểm tra đăng nhập, quản trị và DemoCategories theo quyền.

```powershell
php vendor/bin/phpunit --do-not-cache-result
```

Bộ kiểm thử dùng ORM mô phỏng và không cần datasource. Tài liệu cài đặt nêu cách cấu hình local, kiểm tra URL dưới thư mục con và chuẩn bị database. [Cài đặt HRM V2](docs/setup/installation.md) · [Database](docs/setup/database-setup.md)

## Phát triển và chuyển đổi

- [Phiên bản Starter và phạm vi tùy biến](docs/development/starter-version.md)
- [Yêu cầu HRM V2](docs/requirements/hrm-v2.md)
- [Kế hoạch chuyển đổi](docs/migration/migration-plan.md) và [tiến độ](docs/migration/migration-progress.md)
- [Quy chuẩn module CRUD](docs/development/module-pattern.md) và [hợp đồng lỗi API](docs/development/api-error-integration.md)
- [Chuẩn UI](docs/development/hrm-ui-standard.md), [menu](docs/development/hrm-menu-structure.md), [kế hoạch lookup](docs/development/option-service-plan.md) và [cấu hình nghiệp vụ](docs/development/business-configuration.md)
