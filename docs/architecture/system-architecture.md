# HRM V2 — Kiến trúc hệ thống

Rà soát 2026-12-06 tại `2ffa674`. Tài liệu mô tả request và dependency hiện có của ứng dụng, cùng mức xác minh của cấu hình mục tiêu.

## Request lifecycle

1. Web server phục vụ `webroot/`. Front controller và `App\Application` chạy bootstrap. `config/bootstrap.php` load app config và override local khi có, cấu hình timezone, cache, log và datasource. V2 có profile development cổng 8081, instance và cookie riêng theo cấu hình project. [Entry point](../../webroot/index.php) · [Bootstrap](../../config/bootstrap.php) · [App config](../../config/app.php)
2. Queue trong Application theo thứ tự ErrorHandler → Asset → Routing → ApiError → BodyParser → Authentication → Authorization → CSRF. Route tường minh dành cho luồng chính và verbs cần phân biệt, sau đó CakePHP fallback. JSON error opt-in dùng action map. Session/form authenticator xây identity, Policy quyết định quyền và CSRF bảo vệ request cần ghi. [Application](../../src/Application.php) · [Routes](../../config/routes.php) · [API map](../../config/api.php)
3. Controller kiểm verb, đầu vào, quyền action và scope nghiệp vụ. Table chứa validate/rules/finder, Entity ánh xạ record. Service dùng khi có workflow, resolver, transaction hoặc component dùng chung. CLI gọi service theo tham số và guard của Command. [Controller standard](../development/controller-standard.md) · [Module architecture](module-architecture.md)
4. HTML qua template/element và default layout. JS module dùng Shared Form/Grid/CRUD, local Axios và widgets để gọi JSON qua route sinh từ server. API giữ envelope của consumer và lọc projection. Menu/nút phản ánh quyền, server vẫn authorize action trực tiếp. [Layout](../../templates/layout/default.php) · [Frontend Common](../development/common-frontend-components.md)

```mermaid
flowchart LR
  Browser --> Webroot --> Middleware --> Controller
  Middleware --> AuthN[Authentication and Authorization]
  Controller --> Policy --> PermissionService
  Controller --> Service
  CLI --> Service
  Controller --> ORM[Table and Entity]
  Service --> ORM --> SharedDB[(hrm)]
  Controller --> HTML[Templates and elements]
  Controller --> JSON[JSON response]
```

## Source và stack

| Thành phần | Source và phiên bản theo checkout |
| --- | --- |
| Dependency | PHP >=8.1 trong manifest, lock CakePHP 5.4.3 yêu cầu >=8.2. Authentication 4.2.1, Authorization 3.5.3, Migrations 4.9.7. [Manifest](../../composer.json) · [Lock](../../composer.lock) |
| PHP app | `src/Controller`, `src/Model/Table`, `src/Model/Entity`, `src/Policy`, `src/Service`, `src/Command`, `src/Middleware`, `src/Authenticator`. |
| UI | `templates`, `webroot/js/common`, `webroot/js/modules`, `webroot/css/common` và asset local. Layout dùng Bootstrap 5.0.2, jQuery 3.7.1, jqxWidgets 14.0.0, Axios 1.13.2, SweetAlert2 11.26.25. PNotify và Pcoded theo asset cục bộ. [Frontend baseline](../testing/frontend-regression-baseline.md) · [RC source review](../migration/phase-16-09-release-candidate-review.md) |
| Dữ liệu | MySQL driver, schema dùng chung. SQLite :memory: cho fixture. SQL Server là integration cần xác minh ingress, chưa có alias/command writer đã xác minh theo evidence. [Database architecture](database-architecture.md) · [Scheduler](../setup/attendance-sync-scheduler.md) |
| Phạm vi vận hành | Config local/session/cache/log tách theo profile. Asia/Ho_Chi_Minh là timezone nghiệp vụ; CLI probe 16.9 từng thấy UTC. Web SAPI, topology, proxy/TLS và grants đích còn NEEDS_VERIFICATION. [Setup](../setup/installation.md) · [Gate](../migration/release-readiness-matrix.md) |

V1 là mốc nghiệp vụ. Starter là nguồn tham chiếu nền, Common và Design System. Shared Core plugin và Composer package riêng ở ngoài phạm vi dự án đã chốt. [Starter baseline](../development/starter-version.md) · [ADR](../handover/architecture-decisions.md)
