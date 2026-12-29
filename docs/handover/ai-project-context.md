# HRM V2 — AI Project Context

Rà soát 2026-12-06 tại `2ffa674`. Dùng cùng [Project Status](project-status.md) để bắt đầu phiên mới. Phạm vi và phê duyệt theo yêu cầu mới nhất của người dùng.

## 1. Định danh dự án

HRM V2 là ứng dụng web nhân sự và chấm công xây trên CakePHP Application Starter v1.0.0. Root `C:/xampp8_2/htdocs/hrm-v2`. `C:/xampp8_2/htdocs/hrm` là V1 tham chiếu nghiệp vụ và `C:/xampp8_2/htdocs/cakephp-app-starter` là nền tham chiếu. Phase 16.10 bàn giao kiến thức. [System overview](../architecture/system-overview.md)

## 2. Công nghệ

PHP CLI đã kiểm 8.2.12, CakePHP 5.4.3, Authentication 4.2.1 và Authorization 3.5.3 theo lock, MySQL driver và SQLite fixture. Pcoded, Bootstrap 5.0.2, jQuery 3.7.1, jqxWidgets 14.0.0, Axios 1.13.2, SweetAlert2 11.26.25 và PNotify. V2 development instance `hrm_v2_dev`, cổng 8081, cookie `HRM_V2_SESSION` và timezone nghiệp vụ Asia/Ho_Chi_Minh. SQL Server ingress chưa xác minh. [Stack và config](../architecture/system-architecture.md)

## 3. Kiến trúc

`webroot` → Application middleware → routes → Controller → Table/Entity/Service → JSON hoặc template. Policy và PermissionService giữ quyền hành động. Command gọi service theo guard và scope. Code dùng `src/{Controller,Model,Service,Policy,Command}`, `templates`, `webroot/js/{common,modules}`, `config`, `tests`. [Kiến trúc](../architecture/system-architecture.md) · [Mẫu module](../architecture/module-architecture.md)

## 4. Quy chuẩn backend

Theo AGENTS và Controller standard. Strict types theo mẫu, 4 spaces, Table giữ validation/rules/finder, Controller kiểm verbs, resource/scope, allowlist, JSON projection và audit. Authorize index/view/add/edit/delete, PUT partial, transactions cùng connection. Policy CRUD kế thừa CrudTablePolicy và prefix. JSON error opt-in theo route. [AGENTS](../../AGENTS.md) · [Controller](../development/controller-standard.md) · [API error contract](../development/api-error-integration.md)

## 5. Quy chuẩn frontend

Ethnics/DemoCategories là mẫu modal Add/Edit. LeaveDays và Overtimes cho Business CRUD, Employees full-page, Contracts master–detail, Attendances calculation. Native name và jqx data-field/data-control, khởi tạo options trước bind. FormSearch quản lý submit/reset. Cột Thao tác đầu, lọc ngang, escape renderer, TreeDropdown single/multi, Employee Lookup theo consumer. SweetAlert2 xác nhận và PNotify thông báo. [UI standard](../development/hrm-ui-standard.md)

## 6. Common

Tái sử dụng AppController, PermissionService, BasePolicy/CrudTablePolicy, OptionService, OrgStructureHierarchyService, Employee Lookup, ApiErrorMiddleware và shared services đã có. UI có JqxCommon, FormCommon/FormSearch, GridCommon/GridLayout, CrudCommon/CrudUI, TreeDropdown, modal/datepicker. [Common backend](../development/common-backend-components.md) · [Common frontend](../development/common-frontend-components.md) · [Authorization](../development/authentication-authorization.md)

## 7. Module inventory

Cập nhật ngày 16/12/2026 sau mốc kiểm kê bên dưới. [WorkHistories](../requirements/work-histories.md) đã có luồng ghi độc lập và tab Employees, chờ cấp mã quyền và nghiệm thu ghi trên môi trường riêng. Các luồng chấm công tiếp tục dùng quy tắc đọc hiện có.

64 mục đã lập bản đồ release, gồm 50 Controller trực tiếp và 14 luồng/reader/CLI/phạm vi loại trừ. Core, danh mục, tổ chức, profile/hồ sơ, hợp đồng, cấu hình công, Leave/OT/Duty và pipeline đã có thành phần được xác minh. WorkHistories/ngạch/bậc là reader/lookup, còn ingress live, export ngoài phạm vi đã kiểm và Payroll cần xác nhận riêng. [Inventory](../migration/module-inventory.md) · [Dependencies](../migration/module-dependencies.md)

## 8. Nghiệp vụ

Employees là hồ sơ nhân sự, Users là tài khoản. Historicals được resolve theo hiệu lực. Contracts dùng phụ lục theo cha và currency ID riêng từng khoản. Cấu hình công, roster/shift, phép, OT, Duty và sau trực có quy tắc riêng. Chốt lifecycle, effective ties, approvals, overlap, Manual và currency với owner trước khi đổi. [Business map](../business/hrm-v2-business-map.md) · [UAT decisions](../business/uat-pending-business-decisions.md)

## 9. Database

EXISTING_DATABASE_REUSE với `hrm` chung V1/V2. Schema local `data/reference/hrm.sql` là input đọc; giữ PK/ID, logic links, audit, soft delete, NULL/0, decimal scale/chuỗi tiền và date/time theo bảng. Xác minh driver, host/port, database, DSN, engine và quyền trước truy cập. Chỉ dùng `hrm_v2_test` hoặc test độc lập đã duyệt cho ghi test. [DB architecture](../architecture/database-architecture.md)

## 10. Attendance

Raw logs → Workday Analysis → Workdays đã lưu → CalculateAttendance → Attendances/AttendanceItems, Duty snapshot khi có cờ. WorkHistories, grade, roster và ca theo hiệu lực. Hai cờ Duty độc lập. Workday/Attendance write và replace mặc định false. Audit fields không đủ để xác định Manual. Kỳ khóa, record identity và one writer cần owner/DBA. [Attendance KB](../business/attendance-knowledge-base.md) · [Recalculation safety](../business/attendance-recalculation-safety.md)

## 11. Quyết định kiến trúc

Reuse DB, V2 instance riêng, Starter Common, UI modal/full-page theo loại, lịch sử và parity theo field. Fresh installation bị thay trong phạm vi vận hành hiện tại. IDX-01, provenance/kỳ khóa và release topology theo ADR đang mở. [ADR](architecture-decisions.md)

## 12. Kiểm chứng

Verification ghi theo dataset, source revision và môi trường. Phase 16.9 có 249 PHPUnit và 2.945 assertions, 13 HTTP render, 4 Chrome fixture, 25/25 Workday, 25/25 Attendance ISO và 32/32 pipeline synthetic. DB/security static+fixture, benchmark SQLite. Technical UAT hoàn tất, 38 manual items chờ và RC BLOCKED. [Final regression](../testing/final-regression-report.md) · [Gates](../migration/release-readiness-matrix.md)

## 13. Giới hạn hiện tại

MySQL độc lập, grants/PII, vhost, advisory, ingress/cursor, approval ghi, một writer và user sign-off còn thiếu. Release commit chứa 15 asset icon, còn kiểm artifact sạch. Prod write và recalc chưa duyệt. [Status](project-status.md) · [Blockers](../migration/release-blocker-register.md)

## 14. Lộ trình

Phase 0–15.11 và checkpoints 16 có hồ sơ theo phạm vi. Phase 16.10 bàn giao tài liệu. Phase 17 Payroll đã triển khai Phase 00–09, đã review Phase 10. [Kết luận Not ready](../payroll/phase-10.md). Chờ duyệt danh sách vấn đề và nghiệm thu. [Phase 09](../payroll/phase-09.md) bổ sung năm báo cáo, XLSX và phiếu lương HR. [Hướng dẫn vận hành](../payroll/operations.md). Phase 18 Production Release PLANNED, phạm vi khác FUTURE_SCOPE_UNDEFINED. [Roadmap](development-roadmap.md)

## 15. Cách AI làm việc

Đọc AGENTS, Project Status, requirement/business doc và skill phù hợp. Kiểm git diff, module reference, Common có sẵn, source và schema thay đổi. Giữ quyết định đã duyệt, giới hạn thay đổi, test đúng môi trường, ghi evidence và cập nhật checkpoint/docs theo scope. Cần bảo toàn dữ liệu runtime và không mở quyền ghi, đổi schema hoặc Payroll nếu chưa có phê duyệt/yêu cầu. [Handover guide](README.md)
