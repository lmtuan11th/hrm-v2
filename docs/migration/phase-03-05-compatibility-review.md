# Phase 3.5 — Database & System Core Compatibility Testing

Cập nhật 02/12/2026 (Asia/Bangkok). Kiến trúc là `EXISTING_DATABASE_REUSE` trên `hrm`. Baseline `e74b782` chứa kết quả review Phase 3 trước đó. Working tree sạch khi bắt đầu. Snapshot kiểm tra có 78 bảng, gồm 6 Core và 72 nghiệp vụ. [Quyết định](database-reuse-decision.md) · [Tiêu chí nghiệm thu Phase 3](phase-03-acceptance-summary.md)

## Kết nối và dữ liệu

| Kiểm | Kết quả | Bằng chứng |
| --- | --- | --- |
| Cấu hình hiệu lực ngoại tuyến | PASS | MySQL driver đơn, port 3306, database `hrm`, encoding utf8mb4, timezone kết nối UTC. Đã nạp qua bootstrap theo thứ tự biến môi trường, `.env`, `app_local.php` và DSN. |
| Endpoint XAMPP, metadata và tính toàn vẹn live | BLOCKED | Host cấu hình không phải loopback và chưa được xác nhận là host local. Không thấy listener XAMPP 3306/3307 tại lúc kiểm. Chưa mở kết nối SQL. Server/version runtime, collation, session SQL mode, bảng Demo, mã quyền, dữ liệu trạng thái và số dòng lỗi chưa được xác minh. |
| Datasource test | NOT_TESTED | Test config hiệu lực có tên DB khác `hrm` và khác `hrm_v2_test`, chưa có `DATABASE_TEST_URL` và chưa xác nhận môi trường độc lập. PHPUnit mặc định dùng ORM giả lập, không nạp datasource. |
| Phiên, cache và log | PASS ngoại tuyến | Instance `hrm_v2_dev`, `HRM_V2_SESSION`, Auth/CSRF theo instance, file session và prefix cache độc lập. V2 có salt được cấu hình. Không so sánh giá trị secret giữa hai app. Hai phiên V1/V2 trên browser còn chờ nghiệm thu. |

Checklist hiện có truy vấn SELECT cho metadata, số bảng, sáu bảng Core, duplicate code/cặp/liên kết, orphan, cờ active/allow, User–Employee và danh sách mã quyền. Chỉ chia sẻ metadata và số đếm. [Truy vấn read-only](database-reuse-checklist.md)

## Sáu bảng System Core

| Bảng | Phân loại tĩnh | Cần xác minh runtime |
| --- | --- | --- |
| `users` | COMPATIBLE với đường đọc, finder active và lưu field tài khoản. UNIQUE username/email, timestamp nullable, `employee_id BIGINT UNSIGNED NULL` với unique riêng và không FK Employees. | Dữ liệu thật, hash hiện có, auth, null/orphan/trùng, hồ sơ nghỉ việc hoặc đã xóa. Sửa tài khoản bình thường giữ liên kết. |
| `roles` | COMPATIBLE về PK BIGINT UNSIGNED, unique code, is_active, timestamp và validation. | ADMIN đang active, casing, bảo vệ mã/quyền và xóa cạnh tranh. |
| `permissions` | COMPATIBLE về PK BIGINT UNSIGNED, code unique, module index và audit. | Hợp đồng ý nghĩa mã, 11 mã Core, 4 mã Ethnics, 4 mã Demo tùy chọn và grant thực tế. |
| `user_roles` | COMPATIBLE về PK ghép, hai FK cascade, `created` nullable, belongsTo/rules. | Đồng thời khi thay role, kiểm dữ liệu mồ côi và quyền qua nhiều role. |
| `role_permissions` | COMPATIBLE về PK ghép, hai FK cascade, `created` nullable, belongsTo/rules. | Giữ grant của V1, bảo toàn bốn grant bảo vệ ADMIN, rollback và cạnh tranh khi gán. |
| `user_permissions` | COMPATIBLE cho đọc. PK ghép INT signed, khác ID cha BIGINT UNSIGNED. V1 có `is_allowed DEFAULT 1`, `created NOT NULL DEFAULT CURRENT_TIMESTAMP`, không có `modified` và FK. Table ORM chọn cột từ schema khi lưu, nên timestamp `modified` trong entity chưa chứng minh cần sửa code hoặc DDL. | Dải INT, 0/1, orphan, giữ audit/timestamp và ghi lại tập quyền trên test DB. Nếu thấy sai khác mới đề xuất thích ứng. |

Ba bảng nối dùng đúng PK ghép và association hiện hành. Core không dựa vào `created_by/modified_by` hay `is_deleted`; trạng thái account/role qua `is_active`. Không có **SCHEMA_CHANGE_REQUIRED** hoặc **DATA_CHANGE_REQUIRED** đã xác minh. Quyền/semantics, đổi kiểu, audit, constraint và mọi patch xử lý dữ liệu thuộc **NEEDS_APPROVAL**. [Chi tiết Core](system-core-compatibility-review.md)

## Thay đổi và kiểm ngoại tuyến

- **CODE_FIX_REQUIRED đã sửa**. Sidebar dùng quyền hữu hiệu và riêng với DemoCategories còn yêu cầu mã `demo_categories.view` có trong catalog và bảng vật lý có trong datasource. ADMIN bypass quyền vẫn chịu điều kiện hiển thị. Controller, route, Policy, API và CRUD mẫu giữ hành vi. Khi thiếu bảng, không dùng URL Demo trực tiếp trên `hrm`.
- Cập nhật `config/.env.example` về `hrm`. File local và endpoint hiệu lực được giữ. Không chỉnh core role, session/cache hoặc cấu hình feature công/chấm công.
- **PASS** PHP 8.2.12, `pdo_mysql`, syntax PHP sửa đổi, Composer validate và platform requirements. Autoload và `tests/bootstrap.php` chạy suite **99 test, 427 assertion** không kết nối SQL.
- **PASS** fixture hash theo hasher V1 qua Auth V2, route login dưới base path, finder active, session cũ, logout POST/CSRF, Dashboard/header, Users URLs, menu tùy chọn và API 401/403/405. Marshalling Users giữ cả `employee_id=NULL` và ID đã có, bỏ payload giả. Save round-trip MySQL chưa chạy.
- **PASS ngoại tuyến** cho 10 ca quyền yêu cầu. [PermissionServiceTest](../../tests/TestCase/Service/PermissionServiceTest.php) bao phủ quyền thiếu, một/nhiều role, allow/deny trực tiếp, deny đè role, role/user inactive. [DemoCategoriesControllerTest](../../tests/TestCase/Controller/DemoCategoriesControllerTest.php) bao phủ người chỉ có view thấy menu nhưng không có nút tạo và gọi API ghi trực tiếp nhận 403.
- **PASS đối chiếu source** Dashboard, Users, Roles và Permissions có routes/action, Controller, Policy, ORM và templates/JS tương ứng. Layout tải Common hiện có. Các case search, grid/dropdown/modal, toolbar và Ajax của Core theo dữ liệu thực, browser console và session V1/V2 đồng thời là **NOT_TESTED**.

Auth V2 dùng `password_verify` với hash đã lưu. Salt V2 độc lập không tham gia luồng đó. V2 dùng finder active và xác minh lại session. Loạt test sử dụng một mật khẩu tổng hợp. Source login/logout hiện không ghi `last_login`, không reset hoặc rehash. Chủ tài khoản thực hiện kiểm đăng nhập thật sau khi xác minh local và dùng DB user chỉ đọc. [Hướng dẫn khởi chạy](../setup/installation.md#chạy-development-trên-cổng-8081)

## Quyền và việc còn lại

- V1 và V2 cùng ưu tiên user active → ADMIN active → override Allow/Deny → role active → từ chối. V2 bổ sung guard delegation và bảo vệ quản trị. Mọi thay đổi ý nghĩa quyền cần duyệt. DDL không chứa quyền thật, nên **chưa xác định mã còn thiếu** hoặc grant nào khác biệt. Chưa chuẩn bị patch vì thiếu gap đã xác minh. [Mapping quyền](permission-mapping.md#phase-35--đối-chiếu-quyền-core)
- Xác nhận endpoint XAMPP local và account SELECT cho `hrm`. Sau guard, chạy truy vấn metadata và integrity. Dùng `hrm_v2_test` hoặc datasource thử độc lập được duyệt cho mọi thử nghiệm ghi, rollback, quyền, liên kết và cạnh tranh. Chạy kiểm UI trên cổng 8081 bằng tài khoản hiện có do người dùng nhập.
- Giữ Scheduler, đồng bộ máy và bước Workday/Attendance ngoài lượt kiểm này. Duy trì trạng thái hai cờ công trực và chốt bên ghi theo từng luồng trước khi vận hành V2 cùng V1.

## File cập nhật

- Cấu hình và sidebar [env mẫu](../../config/.env.example), [menu](../../config/menu.php), [sidebar](../../templates/element/admin/sidebar.php).
- Test ngoại tuyến [StarterCoreTest](../../tests/TestCase/Controller/StarterCoreTest.php), [DemoCategoriesControllerTest](../../tests/TestCase/Controller/DemoCategoriesControllerTest.php), [PermissionServiceTest](../../tests/TestCase/Service/PermissionServiceTest.php).
- Tài liệu [review Core](system-core-compatibility-review.md), [checklist reuse](database-reuse-checklist.md), [mapping quyền](permission-mapping.md), [checklist xác minh](database-validation-checklist.md), [tiến độ](migration-progress.md), [cài ứng dụng](../setup/installation.md), [tích hợp database](../setup/database-setup.md), [cấu trúc menu](../development/hrm-menu-structure.md), review này và [tổng kết nghiệm thu](phase-03-acceptance-summary.md).

**Phase 3.5 và Phase 3 chưa COMPLETED.** Điều kiện kỹ thuật runtime còn BLOCKED nên chưa đạt READY_FOR_MANUAL_ACCEPTANCE. Dừng review trước Phase 4.1.
