# Phase 16.7 — Performance regression report

| Kiểm | Kết quả | Phạm vi |
| --- | --- | --- |
| PHPUnit 10.5.66 | **248/248 passed, 2.919 assertions** | 0 fail, error hoặc skip. 22,772 giây. Bootstrap độc lập, SQLite :memory: và mock. MySQL driver chỉ phục vụ compile/mock tests |
| PHP lint | 4/4 PASS | Service và ba smoke script |
| Workday golden | 25/25, 594 persisted rows | JSON V1/V2 và trước/sau V2 khớp binary trong phạm vi dữ liệu chuẩn hóa của harness |
| Attendance golden | 25/25 ISO | 18 header, 26 item và 2 duty snapshot, JSON khớp |
| Attendance E2E | 32/32 ISO | 25 header, 34 item, 3 duty snapshot. Khớp trước/sau và V1/V2, gồm raw inputs, intermediate Workdays, beforeSave, persisted và replay |
| Attendance locale | V2 trước/sau khớp | Hai ca V1 lệch AT-11/12 đã biết. V1 15 preview/14 ghi, V2 16/16 |
| Resolver | 23/23 mỗi checkout | Timing/ca, lịch, ngày hiệu lực |
| Guards, scope, rights | Covered PHPUnit | Hành vi attendance preview/ghi, permission, CSRF, Manual/replace, active lock scope, stale Workdays và rollback qua test hiện có |
| Query plans, runtime concurrency | NOT_TESTED hoặc BLOCKED | Plans SQLite có. MySQL/SQL Server, hai writer, lock waits, UAT và browser network thực chưa chạy |
| Diff | PASS | git diff --check. Không thay JS nên không có JS lint mới |

Dùng nguyên golden dataset Phase 16.6 và so cả hai phiên bản V2. Không đổi expected hoặc dùng tolerance. Chỉ thay cách chọn record đã load cho từng Employee. Hash summary của dữ liệu benchmark giống ở toàn bộ cặp. Ghi SQLite vẫn giữ audit, rollback, header/item, identity và gates. [Parity summary](../../tmp/phase-16-07/parity-summary.json) · [Trace E2E trước](../../tmp/phase-16-07/E2E-v2-before.json) · [Trace E2E sau](../../tmp/phase-16-07/E2E-v2-after.json) · [Benchmark](performance-benchmark-report.md).
