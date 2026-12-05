# Phase 16.7 — Performance baseline

Baseline V2 739b4af, V1 a762abf, Starter v1.0.0. PHP 8.2.12 x64, CakePHP 5.4.3 và SQLite 3.39.2, fixture :memory: độc lập. CLI chạy -n với PDO SQLite, không nạp Xdebug/OPcache, DebugKit không có trong test bootstrap. memory_limit 128M và max_execution_time CLI 0. Môi trường cấp 8 logical processors. WMI inventory bị từ chối, chưa xác minh RAM vật lý và CPU model.

Probe V2 chỉ đọc cấu hình: default MySQL hrm non-loopback:3306. Test MySQL loopback:3306 chưa trỏ hrm_v2_test. Không có SQL Server alias trong cấu hình hiệu lực, 0 ConnectionManager aliases đăng ký. Cờ ghi Workday/Attendance, replace và hai cờ duty đều false trong cấu hình hiệu lực. Chỉ test bật write ở process SQLite riêng, không bật replace. Chưa xác minh DB runtime, web server, OPcache/runtime SAPI, scheduler hoặc SQL Server.

Mỗi mẫu tạo seed mới rồi đặt lại PHP peak memory. Preview và write lưu mới đo riêng, kỳ 2025-12. Cột SQL cộng thời gian statement execute trong Cake logger, có độ phân giải hữu hạn và không đo fetch/hydration. PHP ms là wall trừ SQL execute, gồm các chi phí còn lại. Query count gồm introspection, không gồm setup, EXPLAIN hoặc truy vấn đếm sau đo. Response là JSON chưa nén, không tính HTTP/render. Peak là PHP heap, không tính toàn bộ native SQLite RSS. Cold ở cấp process/schema, không cưỡng bức OS cache. Từ 3 đến 5 mẫu, không công bố p95.

| ID | Workload | Nhân viên × ngày | Mẫu | SQL | Min ms | Median ms | Max ms | SQL ms | PHP ms | Peak MiB | JSON bytes | Người xử lý | Header / item hoặc Workday | Skipped |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| WD01 | workday preview | 1 × 1 | 3 | 123 | 66.62 | 68.24 | 1813.92 | 0.00 | 68.24 | 7.42 | 328 | 1 | 0 / 0 | 0 |
| WD10 | workday preview | 10 × 7 | 3 | 123 | 81.80 | 83.08 | 84.39 | 0.10 | 82.88 | 7.56 | 2176 | 10 | 0 / 0 | 0 |
| WD100 | workday preview | 100 × 31 | 3 | 123 | 449.78 | 476.04 | 495.88 | 0.30 | 475.74 | 16.40 | 20819 | 100 | 0 / 0 | 0 |
| WD500 | workday preview | 500 × 31 | 3 | 163 | 2027.21 | 2086.20 | 2144.10 | 2.10 | 2084.10 | 21.95 | 104019 | 500 | 0 / 0 | 0 |
| WD100W | workday write | 100 × 31 | 3 | 3722 | 2078.66 | 2104.39 | 2289.54 | 1.70 | 2102.69 | 16.40 | 20820 | 100 | 0 / 3100 | 0 |
| AT01 | attendance preview | 1 × 1 | 3 | 165 | 69.51 | 70.29 | 71.32 | 0.00 | 70.29 | 8.47 | 376 | 1 | 0 / 0 | 0 |
| AT10 | attendance preview | 10 × 7 | 3 | 165 | 75.34 | 77.63 | 82.69 | 0.10 | 77.53 | 8.92 | 2287 | 10 | 0 / 0 | 0 |
| AT100 | attendance preview | 100 × 31 | 5 | 165 | 315.15 | 332.88 | 335.87 | 0.50 | 332.48 | 27.51 | 21760 | 100 | 0 / 0 | 0 |
| AT500 | attendance preview | 500 × 31 | 5 | 201 | 1352.88 | 1374.48 | 1447.09 | 2.20 | 1372.28 | 45.24 | 108560 | 500 | 0 / 0 | 0 |
| AT1000 | attendance preview | 1000 × 31 | 3 | 246 | 2937.30 | 2993.24 | 3002.05 | 5.90 | 2987.34 | 55.91 | 217063 | 1000 | 0 / 0 | 0 |
| AT100W | attendance write | 100 × 31 | 3 | 3886 | 2249.56 | 2325.36 | 2489.36 | 2.40 | 2323.36 | 27.57 | 20261 | 100 | 100 / 3100 | 0 |
| AT500W | attendance write | 500 × 31 | 3 | 18722 | 12480.61 | 13348.55 | 19267.94 | 23.60 | 13324.95 | 46.11 | 101061 | 500 | 500 / 15500 | 0 |

Mẫu WD01 đầu tiên cao hơn các lần sau, giữ nguyên trong range và lấy median. AT500W có độ biến thiên wall đáng kể, so sánh paired cho workload ghi nếu áp tối ưu. Tất cả mẫu xử lý đủ scope và không skipped. [Raw samples](../../tmp/phase-16-07/baseline.json) · [Workday history](workday-analysis-performance-report.md) · [Attendance history](attendance-calculation-performance-report.md).
