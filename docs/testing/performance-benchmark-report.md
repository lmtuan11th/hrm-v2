# Phase 16.7 — Performance benchmark và before/after

## OPT-01 — Group theo Employee trong lô Attendance

Trước tối ưu, mỗi Employee quét lại toàn bộ Workdays, WorkHistories, Rosters, LeaveDays, Overtimes, Maternities và BusinessTrips trong lô. OPT-01 lập nhóm một lần và giữ thứ tự trong từng nhóm, kiểu khóa như phép so cũ và list rỗng khi thiếu nguồn. Không sửa SQL, lô 100, ô thời gian, grade, policy, công thức, precision hoặc ghi dữ liệu. Workday runner đã nhóm theo Employee. Không áp cùng sửa đổi lần nữa.

Mỗi cặp khởi động PHP mới, cùng SQLite seed và tháng, đo xen kẽ thứ tự trước/sau. Phiên trước nạp nguyên AttendanceCalculationService.php từ 739b4af qua auto_prepend_file. Phiên sau nạp service repo. Đo từ khi gọi calculate đến khi trả summary. DB ms là execute; PHP ms là phần còn lại. Peak trả về MiB. Cột phần trăm tính từ hai median, phạm vi 3–5 mẫu.

| ID | Workload | Số cặp | SQL trước → sau | Wall median ms | Giảm wall | SQL execute ms | PHP ms | Peak MiB | JSON bytes | Header / item | Scope/output |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| AT01 | 1 × 1 preview | 3 | 165.00 → 165.00 | 69.72 → 69.13 | 0.85% | 0.00 → 0.00 | 69.72 → 69.13 | 8.50 → 8.48 | 376 | 0 / 0 | MATCHED |
| AT100 | 100 × 31 preview | 5 | 165.00 → 165.00 | 296.19 → 260.13 | 12.17% | 0.30 → 0.40 | 295.99 → 259.73 | 27.54 → 27.53 | 21760 | 0 / 0 | MATCHED |
| AT500 | 500 × 31 preview | 5 | 201.00 → 201.00 | 1307.20 → 1100.54 | 15.81% | 2.20 → 2.20 | 1305.00 → 1098.14 | 45.26 → 45.18 | 108560 | 0 / 0 | MATCHED |
| AT1000 | 1000 × 31 preview | 5 | 246.00 → 246.00 | 2930.11 → 2386.95 | 18.54% | 6.20 → 6.90 | 2923.81 → 2380.65 | 55.94 → 55.85 | 217063 | 0 / 0 | MATCHED |
| AT100W | 100 × 31 write | 3 | 3886.00 → 3886.00 | 2579.34 → 2396.52 | 7.09% | 3.60 → 2.00 | 2575.74 → 2394.52 | 27.59 → 27.59 | 20261 | 100 / 3100 | MATCHED |
| AT500W | 500 × 31 write | 3 | 18722.00 → 18722.00 | 12327.66 → 11453.03 | 7.09% | 27.50 → 10.30 | 12300.16 → 11441.33 | 46.14 → 46.05 | 101061 | 500 / 15500 | MATCHED |

| ID | Before min–max ms | After min–max ms | Đến kết quả đầu trước → sau (ms) |
| --- | --- | --- | --- |
| AT01 | 68.60–387.09 | 66.79–69.53 | 69.57 → 69.06 |
| AT100 | 281.61–314.70 | 251.25–293.72 | 136.52 → 140.67 |
| AT500 | 1225.30–1544.68 | 1054.54–1169.53 | 158.43 → 160.07 |
| AT1000 | 2830.72–3265.32 | 2247.08–2861.83 | 203.33 → 190.95 |
| AT100W | 2526.97–3575.13 | 2199.20–2405.78 | 216.93 → 149.71 |
| AT500W | 11894.05–13816.35 | 11322.50–11553.01 | 168.48 → 166.37 |

Giữ OPT-01 dựa trên preview 100–1000 người. Với 1 × 1, thời gian ở mức nhiễu và có mẫu cold cao bất thường. Số SQL, hash summary và header/items khớp ở tất cả các cặp. Ghi mới có cải thiện wall nhỏ hơn preview. Các câu SQL bảo vệ, lưu từng item và chi phí transaction vẫn còn. Dữ liệu không đủ để công bố p95, SLA hay tốc độ production. [Mẫu gốc](../../tmp/phase-16-07/paired.json) · [Regression](performance-regression-report.md).

## Core, danh mục và lookup

Đo query/service path ở 100, 500, 1.000, 10.000 record danh mục, tối đa 1.000 Employees. Mỗi workload có một lượt đầu và hai lượt warm trên cùng fixture. Lượt đầu của từng operation có thể dùng metadata đã nạp bởi operation trước. Employees count+page dùng projection đại diện, chưa chạy Controller/render. Histories seed ba dòng/người và nạp tối đa 100 người. Payload là JSON dữ liệu test, không tính envelope/transport của endpoint thật. 48 mã menu mô phỏng một lần tra từng mã của actor role thường.

| Danh mục | Employees | Workload | Kết quả | SQL đầu | SQL warm | SQL lặp warm | Wall warm ms | SQL ms | PHP ms | Peak MiB | JSON bytes |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| 100 | 100 | ethnics_list | 100 | 8 | 1 | 0 | 0.556 | 0.100 | 0.457 | 6.88 | 12069 |
| 100 | 100 | employees_page | 50 | 9 | 2 | 0 | 0.862 | 0.100 | 0.761 | 6.98 | 6626 |
| 100 | 100 | employee_lookup | 30 | 1 | 1 | 0 | 0.348 | 0.100 | 0.248 | 7.12 | 2155 |
| 100 | 100 | organization_descendants | 100 | 8 | 1 | 0 | 0.396 | 0.000 | 0.396 | 7.18 | 293 |
| 100 | 100 | employee_histories | 300 | 8 | 1 | 0 | 2.367 | 0.050 | 2.317 | 7.59 | 39445 |
| 100 | 100 | menu_permissions | 48 | 213 | 192 | 94 | 35.739 | 0.000 | 35.739 | 7.49 | 241 |
| 500 | 500 | ethnics_list | 500 | 8 | 1 | 0 | 1.784 | 0.200 | 1.584 | 7.22 | 62069 |
| 500 | 500 | employees_page | 50 | 9 | 2 | 0 | 0.780 | 0.250 | 0.530 | 6.98 | 6822 |
| 500 | 500 | employee_lookup | 30 | 1 | 1 | 0 | 0.423 | 0.100 | 0.323 | 7.12 | 2236 |
| 500 | 500 | organization_descendants | 500 | 8 | 1 | 0 | 1.405 | 0.000 | 1.405 | 7.50 | 1893 |
| 500 | 500 | employee_histories | 300 | 8 | 1 | 0 | 2.668 | 0.050 | 2.619 | 7.59 | 39445 |
| 500 | 500 | menu_permissions | 48 | 213 | 192 | 94 | 35.660 | 0.000 | 35.660 | 7.49 | 241 |
| 1000 | 1000 | ethnics_list | 1000 | 8 | 1 | 0 | 3.271 | 0.300 | 2.971 | 7.64 | 124573 |
| 1000 | 1000 | employees_page | 50 | 9 | 2 | 0 | 1.107 | 0.550 | 0.557 | 6.98 | 6827 |
| 1000 | 1000 | employee_lookup | 30 | 1 | 1 | 0 | 0.529 | 0.200 | 0.329 | 7.12 | 2239 |
| 1000 | 1000 | organization_descendants | 1000 | 8 | 1 | 0 | 2.813 | 0.000 | 2.813 | 7.88 | 3894 |
| 1000 | 1000 | employee_histories | 300 | 8 | 1 | 0 | 2.324 | 0.000 | 2.324 | 7.59 | 39445 |
| 1000 | 1000 | menu_permissions | 48 | 213 | 192 | 94 | 34.971 | 0.000 | 34.971 | 7.49 | 241 |
| 10000 | 1000 | ethnics_list | 10000 | 8 | 1 | 0 | 32.038 | 3.150 | 28.888 | 15.46 | 1285577 |
| 10000 | 1000 | employees_page | 50 | 9 | 2 | 0 | 1.111 | 0.550 | 0.561 | 6.98 | 6827 |
| 10000 | 1000 | employee_lookup | 30 | 1 | 1 | 0 | 0.522 | 0.200 | 0.323 | 7.12 | 2239 |
| 10000 | 1000 | organization_descendants | 1000 | 8 | 1 | 0 | 2.841 | 0.000 | 2.841 | 7.88 | 3894 |
| 10000 | 1000 | employee_histories | 300 | 8 | 1 | 0 | 2.352 | 0.050 | 2.302 | 7.59 | 39445 |
| 10000 | 1000 | menu_permissions | 48 | 213 | 192 | 94 | 36.111 | 0.050 | 36.062 | 7.49 | 241 |

[Core samples](../../tmp/phase-16-07/common.json) · [SQLite plans](../migration/database-index-proposals.md).

## Cách chạy

Preconditions: PHP 8.2, vendor của repo và pdo_sqlite. Các smoke scripts dùng tests/bootstrap.php, từ chối nếu ConnectionManager có alias hoặc driver không phải SQLite :memory:. Chỉ ghi dữ liệu synthetic vào memory trong setup và mode write. Khởi chạy từ root HRM V2. Không dùng bootstrap ứng dụng, CLI nghiệp vụ, account thật hoặc database ngoài fixture.

```powershell
$php = 'C:/xampp8_2/php/php.exe'
$opts = @('-n','-d','extension_dir=C:/xampp8_2/php/ext','-d','extension=openssl','-d','extension=intl','-d','extension=mbstring','-d','extension=pdo_sqlite')
& $php @opts tests/smoke/workday-performance.php 100 31 write
& $php @opts tests/smoke/attendance-performance.php 500 31 preview
& $php @opts tests/smoke/attendance-performance.php 500 31 write
& $php @opts tests/smoke/query-performance.php 10000
```

Lặp 3–5 lần với process mới, xen kẽ baseline và candidate. Baseline-service.php tái tạo từ git show 739b4af:src/Service/AttendanceCalculationService.php. Nạp riêng file đó bằng -d auto_prepend_file trong lần trước tối ưu. Không dùng tùy chọn này ở lần sau. [Baseline](performance-baseline-report.md).
