# HRM V2 — Checklist hiệu năng triển khai

| Trước khi chạy | Bằng chứng cần có | Trạng thái Phase 16.7 |
| --- | --- | --- |
| Chọn target và quyền | DSN, host, database test độc lập. Runtime test không dùng hrm. Kiểm mọi alias và cờ chấm công | BLOCKED MySQL, VERIFIED SQLite |
| PHP web và CLI | Ghi PHP/SAPI, OPcache, Xdebug, memory và timeout hiệu lực. Duyệt cấu hình trước triển khai. Không tăng giới hạn để che chi phí | Probe CLI -n xác minh, SAPI web NOT_TESTED |
| Cake và logging | Kiểm debug=false, DebugKit/query logging theo deployment, bảo vệ nội dung log. So sánh mẫu có và không có instrumentation trên target duyệt | PARTIALLY_VERIFIED |
| Plans và index | Check dự trù hàng đọc, sort/join/range, cardinality và chi phí ghi. Đánh giá IDX-01 trên bản sao cô lập | NEEDS_APPROVAL |
| Workday và Attendance | Chốt quy mô, budget và dữ liệu ẩn danh. Đo scope nhỏ/lớn, preview/ghi, query và memory. Kiểm lại field parity và bảo toàn Manual | VERIFIED fixture, runtime BLOCKED |
| Concurrent jobs | Chốt one-writer và owner, đo lock wait/deadlock/transaction trên InnoDB tách biệt, kiểm retry, vùng không giao nhau và dữ liệu ngoài scope | BLOCKED |
| Ingress | Xác minh source query, watermark, late-arrival/replay, batch và overlapping schedules. Không mở lịch chạy thật để lấy số liệu | BLOCKED |
| Frontend và hạ tầng | Trace request/hydration/UI trên app test, đúng scope dữ liệu. Kiểm log, session, network, tài nguyên và browser | NOT_TESTED live |

[Security checklist](production-security-checklist.md) · [Các blocker](../migration/technical-backlog.md).
