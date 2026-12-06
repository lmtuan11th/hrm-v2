# Human Resource Management (HRM)

HRM V2 phiên bản 2.0.0-dev phát triển từ CakePHP Application Starter v1.0.0. Foundation gồm Tổng quan, quản trị tài khoản/phân quyền, cấu hình development riêng và DemoCategories làm mẫu CRUD. [Review Phase 2](docs/migration/phase-02-foundation-review.md)

## Bắt đầu

1. Chuẩn bị PHP 8.2, Composer và cấu hình web server phục vụ `webroot/`. Dùng phiên bản dependency trong `composer.lock`.
2. V2 dùng lại database `hrm` của V1. Giữ cấu hình local, `APP_INSTANCE_KEY=hrm_v2_dev`, session `HRM_V2_SESSION`, cache/log riêng và timezone `Asia/Ho_Chi_Minh`. Xác nhận TCP local, quyền chỉ đọc và datasource hiệu lực trước khi kết nối. [Cấu hình](docs/setup/installation.md) · [Quyết định reuse](docs/migration/database-reuse-decision.md)
3. Sau khi xác minh Core, chạy `php bin/cake.php server --host 127.0.0.1 --port 8081` và mở `http://localhost:8081/`. Dùng tài khoản hiện có để kiểm đăng nhập chỉ đọc. [Tích hợp database](docs/setup/database-setup.md)
4. Chạy suite ngoại tuyến từ root repo. Tách toàn bộ test ghi sang `hrm_v2_test` hoặc datasource thử riêng được duyệt.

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

## Knowledge Base và bàn giao

- [Hướng dẫn bắt đầu cho Developer và AI](docs/handover/README.md), [AI Project Context](docs/handover/ai-project-context.md) và [Project Status](docs/handover/project-status.md).
- [Kiến trúc](docs/architecture/system-overview.md), [kiến thức chấm công](docs/business/attendance-knowledge-base.md), [roadmap](docs/handover/development-roadmap.md) và [prompt archive](docs/prompts/README.md).
