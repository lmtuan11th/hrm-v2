# Benchmark Attendance Calculation

Chạy PHP 8.2.12, Xdebug tắt, SQLite :memory: riêng theo mỗi workload. Runner dùng Workdays tổng hợp, Grade/Shift/Roster gốc của bộ fixture, một item/người/ngày, Duty credit tắt. Fixture tạo trước lúc đo; không nạp kết nối runtime. SQL count gồm introspection lạnh. SQL execute do Cake driver ghi với độ phân giải 0,1 ms. [Script](../../tests/smoke/attendance-performance.php)

| Người × ngày | Mode | Wall ms | Đến kết quả đầu ms | SQL count | SQL đọc / ghi ms | Peak bytes | Header / item ghi |
| --- | --- | ---: | ---: | ---: | ---: | ---: | ---: |
| 1 × 1 | Preview | 139,14 | 139,03 | 165 | 0,1 / 0 | 8.876.560 | 0 / 0 |
| 10 × 7 | Preview | 117,60 | 108,58 | 165 | 0,4 / 0 | 9.347.792 | 0 / 0 |
| 100 × 31 | Preview | 1.192,00 | 475,04 | 165 | 1,4 / 0 | 28.839.080 | 0 / 0 |
| 500 × 31 | Preview | 1.947,65 | 171,10 | 201 | 3,2 / 0 | 47.425.832 | 0 / 0 |
| 100 × 31 | Ghi mới | 3.111,42 | 221,01 | 3.886 | 0,7 / 6,1 | 28.896.664 | 100 / 3.100 |
| 500 × 31 | Ghi mới | 11.790,94 | 168,49 | 18.722 | 2,6 / 9,5 | 48.338.888 | 500 / 15.500 |

Tất cả xử lý đủ người và không skipped. Thời gian đến kết quả đầu gồm nạp lô đầu, hydration và phép tính đầu tiên. Các phép đo là một lần chạy cho mỗi workload, chưa tách wall time tuyệt đối của loader, vòng tính, ORM persistence và commit. Chưa đo chờ khóa, kế hoạch EXPLAIN MySQL hay so wall time V1/V2. Đọc đầu vào giữ lô 100, không truy vấn từng ngày. Khi ghi, runner kiểm Workdays cũ theo người và lưu item từng dòng trong transaction như V1. Đây là nguồn tăng số SQL ở workload ghi. 
   
```powershell
php tests/smoke/attendance-performance.php 500 31 preview
php tests/smoke/attendance-performance.php 500 31 write
```

[Concurrency](attendance-calculation-concurrency-report.md) · [Đối soát](attendance-calculation-parity-report.md)

## Phase 16.7 — Group preparation

OPT-01 nhóm record đã nạp theo Employee. AT500 preview median 1.307,20 → 1.100,54 ms và 201 SQL, 45,26 → 45,18 MiB. AT1000 preview median 2.930,11 → 2.386,95 ms và 246 SQL. AT500W ghi mới median 12.327,66 → 11.453,03 ms, 18.722 SQL, 500 header và 15.500 item. Ghi bảo toàn rollback/guard. [Bảng đủ mẫu](performance-benchmark-report.md) · [Parity](performance-regression-report.md).
