# Benchmark Workday Analysis

PHP 8.2.12, CakePHP 5, SQLite :memory: trên máy local. Mỗi workload chạy một tiến trình và preview cả tháng, hai lượt/ngày/người, ca và lịch hiệu lực chung. Ngày vào làm giới hạn số ngày thuộc nghiệp vụ. Fixture tạo trước cửa đo. Biến `XDEBUG_MODE=off`. Số đếm SQL gồm introspection schema trong lần chạy đầu; không tính tạo fixture hay EXPLAIN.

| Workload | SQL statements | Wall ms | SQL execute ms | PHP gồm nạp dữ liệu/phân tích ms | Peak bytes | JSON bytes |
| --- | ---: | ---: | ---: | ---: | ---: | ---: |
| 10 × 1 | 123 | 82,94 | 0,0 | 82,94 | 7.828.288 | 2.176 |
| 100 × 7 | 123 | 179,31 | 0,4 | 178,91 | 9.913.304 | 20.719 |
| 500 × 31 | 163 | 2.410,18 | 2,3 | 2.407,88 | 23.011.984 | 104.019 |

Toàn bộ workload xử lý đủ nhân viên, skipped 0. SQL timing từ DB driver có độ phân giải 0,1 ms cho statement execute. PHP bao gồm truy vấn, hydration, grouping và phân tích sau khi trừ phần execute đo được. Chưa tách wall time hydration và vòng engine độc lập. EXPLAIN SQLite dùng `idx_attendance_logs_1 (employee_id=?, time_log>? AND time_log<?)`. [Script](../../tests/smoke/workday-performance.php)

Mỗi nhóm tối đa 100 nhân viên load nguồn bằng batch, một phép group theo Employee, sort AttGrades một lần/người. Cấu hình không dùng cache nhiều request. Preview không phát query theo từng nhân viên/ngày; ghi có transaction, khóa và đọc lại Manual theo nhân viên. Danh sách Workdays lấy tối đa 100 dòng persisted/phản hồi, còn engine đọc đủ log xuyên ca. Đối soát cùng fixture PHP V1 trước bàn giao, 25/25 khớp. [Parity](workday-analysis-parity-report.md)

**NOT_TESTED** EXPLAIN MySQL với cardinality thực tế, thời gian tách loader/engine theo profiler runtime, concurrent requests, write throughput, độ trễ mạng, 500 người qua HTTP (giới hạn V1 100 ID explicit giữ cho web) và so khối lượng cấu hình nhiều ca thực tế. Không thay index hoặc ranh giới cửa sổ để đạt kết quả đo.

## Phase 16.7 — Baseline lặp và ghi fixture

Rerun preview 1 × 1, 10 × 7, 100 × 31, 500 × 31 và ghi 100 × 31 trên SQLite. Đã đo SQL, elapsed, heap, JSON và số dòng. Lặp 3 lần. Không thay Workday service. V1/V2 Workday JSON khớp 25 ca, 594 dòng. Chưa benchmark transaction duration/locks thực. [Baseline](performance-baseline-report.md).
