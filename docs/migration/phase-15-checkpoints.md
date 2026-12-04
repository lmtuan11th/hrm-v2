# Checkpoints Phase 15 — Attendance Calculation

Baseline `74b2940` chứa Workday Phase 14. V1 PHP `a762abf`. Dùng SQLite cô lập. MySQL runtime, một writer, policy thay thế Manual và ingress SQL Server theo dõi riêng.

| Checkpoint | Trạng thái | Hoàn thành và bằng chứng |
| --- | --- | --- |
| 15.1 Kiến trúc | VERIFIED | Phiên trước lập call graph, field mapping, method parity từ V1 và snapshot schema. So khớp cả header/items và payload fixture xác nhận boundary. |
| 15.2 Legacy | VERIFIED | Phiên trước chuyển Grade/Engine/Credit, ba lớp thuần trùng byte V1. Dùng bốn helper Phase 14. DATE/TIME ISO tại adapter. |
| 15.3 Chuẩn bị dữ liệu | VERIFIED | Phiên trước port runner/batch, xác minh Workdays, grade/WorkHistory cuối kỳ và nguồn Approved. Rerun V1/V2 25 ca và late logs. |
| 15.4 Core | VERIFIED | Phiên trước hoàn thành phép tính theo PHP V1. Đối chiếu chi tiết theo ca/ngày và tổng theo tháng. |
| 15.5 Nghiệp vụ | VERIFIED | Phiên trước port phép, OT, lễ, thai sản/công tác, Duty. Fixture nhánh cô lập +1/+0,5 và xung đột skip. Hai sai biệt locale được phân loại. |
| 15.6 Persistence | VERIFIED | Phiên trước hoàn thành writer và gate, probe stale, snapshot và manual audit. Phiên resume hoàn tất kiểm manual CRUD, rollback và ghi lặp SQLite. |
| 15.7 CLI | VERIFIED | Phiên trước port CLI. `--help`, scope tường minh, preview và exit code qua kiểm chứng. |
| 15.8 UI | READY_FOR_MANUAL_ACCEPTANCE | Phiên trước tạo trang, module JS và API. Phiên resume sửa lịch sử join và guard Manual/snapshot. 40 kiểm tra Chrome ngoại tuyến, API mô phỏng. |
| 15.9 Hiệu năng và concurrency | IMPLEMENTED | Phiên resume đo sáu workload SQLite đến 500×31. MySQL concurrent writers/lock NOT_TESTED vì thiếu đích độc lập đã xác minh. |
| 15.10 Đối soát và chốt | READY_FOR_MANUAL_ACCEPTANCE | Đối soát ISO 25/25, PHPUnit 222 tests/2.790 assertions. Report Phase 16 chưa READY_FOR_PHASE_16. |

[Nghiệm thu và tệp thay đổi](phase-15-attendance-calculation-review.md) · [Parity](../testing/attendance-calculation-parity-report.md) · [Hiệu năng](../testing/attendance-calculation-performance-report.md) · [Readiness 16](phase-16-readiness-review.md)

## Audit Phase 15.11

Các checkpoint A–F được thực hiện sau Phase 15. Khóa ghi kiểm lại Employee active ở Attendance và Workday. Đối soát cùng fixtures V1/V2 khớp 25/25 cho mỗi giai đoạn trong ISO; PHPUnit 227/2.810. Gate production vẫn tắt; Phase 16 đầy đủ chưa ready. [Báo cáo audit](phase-15-11-deep-algorithm-review.md)
