# Phase 16 — Master Requirements: Full Regression Testing & System Acceptance

## Mục tiêu và baseline

Giữ nghiệp vụ V1 theo schema đang dùng, hợp đồng Starter, dữ liệu lịch sử và tính toàn vẹn Attendance. Baseline inventory là V2 b8b8d43, V1 a762abf và Starter v1.0.0 92db10f. Đổi baseline cần ghi lại commit, feature mapping và bằng chứng bị ảnh hưởng.

- Phase 16.1 thực hiện kiểm kê Controller/actions, Tables/Entities/Policies, code dùng chung, UI, API, quyền, test và tương đương nghiệp vụ. Chỉ thay đổi tài liệu.
- Phase 16.2–16.9 mở lần lượt theo phạm vi duyệt. Mỗi checkpoint có environment/preflight, case IDs, kết quả thực, finding, owner và trạng thái. Giữ riêng implementation và verification.
- Hành vi lấy từ PHP V1, DDL và đặc tả đã duyệt. Sai khác C#/source ngoài repository, hành vi legacy khó, khóa kỳ, tiếp tục dùng ID và công thức Payroll cần chủ nghiệp vụ xác nhận.

## Phạm vi

| Mốc | Phạm vi | Deliverable |
| --- | --- | --- |
| 16.1 | Inventory và lập kế hoạch | System inventory, parity, backlog, regression plan, readiness |
| 16.2 | Backend regression | Toàn bộ ca offline bắt buộc đạt, có bằng chứng gate thiếu cờ, quyền, envelope, validation, toán học/precision fixture; quyết định gap có owner |
| 16.3 | UI/UX + browser | Từng màn hình/role đến checkout pass CRUD/read-only, Tree/Modal/Filter, profile và shared controls |
| 16.3.1 | SweetAlert2 dialog | Native dialog chuyển qua Common, xác minh Confirm/Cancel/dismiss, chống gửi lặp, modal focus, giữ API và PNotify |
| 16.4 | DB compatibility & integrity | Schema/keys, timestamps, DECIMAL, orphan/NULL/legacy ID và rollback có kết quả thực; target guard được chứng minh |
| 16.5 | Permission & security | 401/403/405/422, grant/deny, role override, field allowlist/no-store, lookup/attachment và CLI guard pass |
| 16.6 | Attendance acceptance | Workday/Attendance PHP V1/V2 trên nguồn kiểm chứng khớp hoặc delta được ký; persistence, idempotence, ID references và precision pass |
| 16.7 | Performance & concurrency | Rollback, deadlock/retry và one writer đạt; p95, memory, IO/query và lock hold trong budget có log |
| 16.8 | UAT | Owner xác nhận theo nghiệp vụ, nhận trách nhiệm quyết định còn mở, ký checklist và rủi ro theo từng scope |
| 16.9 | Release Candidate | P0/P1 phát hành đã giải quyết với chứng cứ, gate mặc định/config đúng, rollback/backup và một writer đã duyệt, UAT ký |
| 16.10 | Project Knowledge Base & AI Handover | Kiến trúc, ADR, Common, nghiệp vụ, archive, status và roadmap có evidence, giữ riêng các gate chưa đạt |

## Điều kiện dữ liệu và an toàn

1. Chiến lược EXISTING_DATABASE_REUSE giữ schema/dữ liệu hrm. Xác minh driver, host/port, tên DB, profile, cookie/session/timezone, flags và quyền theo môi trường. Chỉ truy cập theo thẩm quyền đã duyệt.
2. Hồi quy 16.2 dùng test bootstrap cô lập, SQLite memory hoặc stub rõ ràng. Ca MySQL/MariaDB cần datasource riêng được duyệt. SQL Server và Scheduler cần nguồn/test target riêng, raw logs tổng hợp hoặc ẩn danh, one writer và plan rollback. Không chạy suite ghi vào datasource runtime.
3. Nghiệm thu cần bằng chứng theo từng mốc, giữ kết quả actual với giờ và phiên bản, test assertions, fixture, API/UI và giới hạn. Source inventory, PHPUnit/mocks, actual PHP parity và runtime acceptance là các lớp bằng chứng riêng.
4. Baseline lịch sử b8b8d43 từng rơi vào true khi thiếu cờ ghi Attendance. P16-01 đã sửa fail-closed và kiểm lại qua HTTP/CLI ở Phase 16.9. Điều kiện phát hành còn gồm hiệu lực cấu hình đích, Manual, kỳ khóa, downstream ID và concurrency. [Regression](../testing/final-regression-report.md)
5. Các patch SQL/grant/schema/scheduler, mở ghi, thay nghiệp vụ và triển khai cần phê duyệt theo môi trường. Phase 17 Payroll dùng đặc tả riêng khi owner chốt nguồn và effective dating.

## Nguồn công việc

- [Checkpoints và resume](../migration/phase-16-checkpoints.md)
- [Báo cáo 16.1](../migration/phase-16-01-system-inventory-review.md), [feature parity](../migration/system-feature-parity-matrix.md), [backlog](../migration/technical-backlog.md)
- [Master plan](../testing/master-regression-test-plan.md), [coverage](../testing/system-test-coverage-matrix.md), [UI checklist](../testing/ui-regression-checklist.md), [acceptance criteria](../testing/system-acceptance-criteria.md)
- [16.2 readiness](../migration/phase-16-02-readiness-review.md), [database reuse](../migration/database-reuse-decision.md), [Payroll sources](../business/payroll-source-data.md)

SweetAlert2 checkpoint thực hiện sau 16.3. Giữ dialog có sẵn và luồng ghi chờ xác nhận bằng Promise. Nghiệm thu scope thay đổi bằng fixture/mocks. [Quy chuẩn UI](../development/hrm-ui-standard.md) · [Báo cáo 16.3.1](../migration/phase-16-03-01-sweetalert2-dialog-standardization.md)
