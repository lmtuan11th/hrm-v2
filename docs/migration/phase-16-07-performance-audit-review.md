# Phase 16.7 — Performance Audit & Optimization

## A. Môi trường và baseline

Baseline V2 739b4af, V1 a762abf, Starter v1.0.0. PHP 8.2.12 x64, CakePHP 5.4.3 và SQLite 3.39.2, fixture :memory: độc lập. CLI chạy -n với PDO SQLite, không nạp Xdebug/OPcache, DebugKit không có trong test bootstrap. memory_limit 128M và max_execution_time CLI 0. Môi trường cấp 8 logical processors. WMI inventory bị từ chối, chưa xác minh RAM vật lý và CPU model.

Probe V2 chỉ đọc cấu hình: default MySQL hrm non-loopback:3306. Test MySQL loopback:3306 chưa trỏ hrm_v2_test. Không có SQL Server alias trong cấu hình hiệu lực, 0 ConnectionManager aliases đăng ký. Cờ ghi Workday/Attendance, replace và hai cờ duty đều false trong cấu hình hiệu lực. Chỉ test bật write ở process SQLite riêng, không bật replace. Chưa xác minh DB runtime, web server, OPcache/runtime SAPI, scheduler hoặc SQL Server.

Đã lấy nhiều mẫu cold cho Workday và Attendance từ 1 × 1 đến 1000 × 31 và nhánh ghi mới đến 500 × 31 trong SQLite. Mốc baseline có trước mọi sửa đổi service. Có baseline từ Phase 14/15 và các kết quả V1/V2 ở Phase 16.6 làm tham chiếu. [Baseline](../testing/performance-baseline-report.md).

## B. ORM, N+1 và execution plan

Workday và Attendance đã đọc nguồn theo lô. Số truy vấn preview tăng theo số lô, không có truy vấn từng ngày công trong đường đọc chính. Writer giữ khóa và kiểm lại dữ liệu theo từng người. INSERT từng header/item đi qua ORM. Giảm round trip ở nhánh này cần bảo toàn callbacks, audit, stale checks và rollback. Attendance giữ toàn bộ field Workdays trong bản đọc khi ghi vì so sánh bản nguồn trước và sau khóa.

SQLite dùng các index attendance_logs(employee_id, time_log), Workdays(employee_id, work_date) và Attendances(employee_id, attendance_month) ở các plan đại diện. Employees scan và sort trong fixture. Khảo sát selectivity, estimated rows, range/join order và temporary table của MySQL còn BLOCKED. [Kế hoạch SQLite và đề xuất index](database-index-proposals.md).

## C. Common Services và module quản trị

- Mô phỏng 48 mã quyền menu trên actor thuộc role thường, cùng một request đọc. Các lượt đã nạp schema thực hiện 192 SQL, gồm 94 câu lặp với cùng tham số. Đây là PermissionService overhead đã đo. Sidebar có memo cho từng code, quyền user active và ADMIN vẫn được kiểm theo call. Đề xuất thử gom lookup theo request và chốt quy tắc invalidation trước khi thay Common.
- OptionService search Employees giới hạn 30 hàng, chọn id/code/label. OrgStructureHierarchyService lấy id/parent một lần và giới hạn duyệt bằng visited set. Tập cây lớn vẫn có chi phí nạp toàn bộ node nhìn thấy để bảo toàn descendants. Lookup địa chỉ và các option lịch sử giữ scope/semantics hiện hành.
- Employees và Contracts phân trang server. Detail và AppendixContracts truy cập theo khóa hồ sơ/parent. Contracts có join lọc khi count và khi lấy page. Chưa có benchmark endpoint thật cho các join này. Read path lịch sử chưa đo trên MySQL, đã có scope SQLite và index evidence.
- Grid Ethnics dùng client paging. 10.000 hàng cho khoảng 1,29 MB JSON trên fixture, một query sau introspection. Duyệt phân trang server theo consumer nếu volume thật đòi hỏi. Chưa chứng minh duplicate request frontend ở runtime. Không đổi giao diện, hợp đồng API hay Common.

## D. Workday Analysis

Loader lấy lịch sử, grade, ca, logs, phép và nguồn được bật theo lô rồi lập nhóm nhân viên. Overtime được xử lý ở bước Attendance theo kiến trúc hiện hành. Cửa sổ log đọc thêm ngày cần cho ca qua đêm. Dùng timestamp nguyên, giữ lượt trùng và precedence theo Phase 16.6. Resolver theo ngày có hiệu lực. Không cache theo Employee ID đơn lẻ.

Đã đo cả preview và ghi mới trên SQLite. Giá trị chuẩn cho Workday gồm SQL count, SQL execute, wall, memory và kích thước summary. Chưa tách thời gian riêng từng resolver hoặc ngày trong production, cũng chưa có dấu hiệu đủ căn cứ để đổi Workday. [Baseline Workday](../testing/performance-baseline-report.md).

## E. Attendance Calculation

OPT-01 gom nguồn đã nạp theo employee_id ngay trong batch, thay cho quét mảng theo từng người. Giữ điều kiện query, thứ tự record trong nhóm, NULL/0, dates, fallback và transaction. PHP giảm công việc trên workload preview lớn. Số query giữ nguyên vì tối ưu chuẩn bị dữ liệu, không đổi lưu ORM. Thời gian first result, SQL execute, phần PHP còn lại, memory và kích thước summary có trong benchmark. Chưa tách loader/engine/commit bằng profiler riêng.

| Workload | Trước (ms) | Sau (ms) | Giảm (%) | Peak trước (MiB) | Peak sau (MiB) | SQL |
| --- | --- | --- | --- | --- | --- | --- |
| AT01 | 69.72 | 69.13 | 0.85 | 8.50 | 8.48 | 165 |
| AT100 | 296.19 | 260.13 | 12.17 | 27.54 | 27.53 | 165 |
| AT500 | 1307.20 | 1100.54 | 15.81 | 45.26 | 45.18 | 201 |
| AT1000 | 2930.11 | 2386.95 | 18.54 | 55.94 | 55.85 | 246 |
| AT100W | 2579.34 | 2396.52 | 7.09 | 27.59 | 27.59 | 3886 |
| AT500W | 12327.66 | 11453.03 | 7.09 | 46.14 | 46.05 | 18722 |

SQL Server ingress chưa xác minh code, identity, cursor/watermark hoặc lịch thực. Không có số liệu sync/replay/overlap runtime. Giữ P16-02. [Benchmark](../testing/performance-benchmark-report.md).

## F. Concurrency, frontend và cấu hình

- Write mới 100 × 31 và 500 × 31 đã đo wall/SQL execute và số dòng. Lock scope, stale Workdays, Manual/replace, audit và transaction từng Employee giữ nguyên. Không đo per-transaction duration, lock wait, deadlock hoặc timeout thật trên SQLite. Chưa có hai kết nối InnoDB/Web/CLI độc lập. P16-03/04/05 vẫn chặn ghi runtime.
- Rà targeted Employees/Contracts/Workdays/Attendances. GridCommon bỏ response cũ bằng requestId. Hành vi dispatch/lặp dưới tương tác thật chưa được chứng minh bằng browser trace. Không đổi frontend hoặc SweetAlert2.
- PHP CLI thường có Xdebug, benchmark -n tắt theo process và không nạp OPcache. Không thay php.ini hoặc server configuration. Ghi nhớ đo web/CLI với cấu hình thực và budgets đã duyệt trước release. [Checklist](../setup/production-performance-checklist.md).

## G. Kết luận, findings và bàn giao

0 P0 hoặc P1 hiệu năng mới được xác nhận. Giữ OPT-01 giúp giảm thời gian xử lý trên SQLite mà giữ hash summary, số query và output. Các đề xuất menu, client paging, index và cấu hình đã tách khỏi thay đổi source. [Findings](../testing/performance-audit-findings.md).

PHPUnit **248/248, 2.919 assertions**. 4/4 PHP lint PASS. 25 Workday, 25 Attendance gốc, 32 E2E ISO và 23 resolver mỗi checkout. Hai khác biệt locale Phase 16.6 giữ nguyên. Bằng chứng ở [regression](../testing/performance-regression-report.md).

**READY_FOR_PHASE_16_8** cho UAT cô lập khi được chỉ định. MySQL, lock contention, p95 production, SQL Server sync và UAT chưa kiểm. Database changes **NONE**. Runtime data changes **NONE**. Payroll **WAITING_FOR_BUSINESS_REQUIREMENTS**. [Readiness](phase-16-08-readiness-review.md).

### File tạo mới

- [docs/migration/phase-16-07-performance-audit-review.md](phase-16-07-performance-audit-review.md)
- [docs/testing/performance-baseline-report.md](../testing/performance-baseline-report.md)
- [docs/testing/performance-benchmark-report.md](../testing/performance-benchmark-report.md)
- [docs/testing/performance-audit-findings.md](../testing/performance-audit-findings.md)
- [docs/testing/performance-regression-report.md](../testing/performance-regression-report.md)
- [docs/migration/database-index-proposals.md](database-index-proposals.md)
- [docs/development/performance-standard.md](../development/performance-standard.md)
- [docs/setup/production-performance-checklist.md](../setup/production-performance-checklist.md)
- [docs/migration/phase-16-08-readiness-review.md](phase-16-08-readiness-review.md)
- [tests/smoke/query-performance.php](../../tests/smoke/query-performance.php)

### File cập nhật

- [docs/migration/phase-16-checkpoints.md](phase-16-checkpoints.md)
- [docs/migration/migration-progress.md](migration-progress.md)
- [docs/migration/technical-backlog.md](technical-backlog.md)
- [docs/testing/system-test-coverage-matrix.md](../testing/system-test-coverage-matrix.md)
- [docs/testing/master-regression-test-plan.md](../testing/master-regression-test-plan.md)
- [docs/testing/workday-analysis-performance-report.md](../testing/workday-analysis-performance-report.md)
- [docs/testing/attendance-calculation-performance-report.md](../testing/attendance-calculation-performance-report.md)
- [docs/business/payroll-source-data.md](../business/payroll-source-data.md)
- [src/Service/AttendanceCalculationService.php](../../src/Service/AttendanceCalculationService.php)
- [tests/smoke/workday-performance.php](../../tests/smoke/workday-performance.php)
- [tests/smoke/attendance-performance.php](../../tests/smoke/attendance-performance.php)

### Bằng chứng workspace

[Baseline](../../tmp/phase-16-07/baseline.json) · [Paired](../../tmp/phase-16-07/paired.json) · [Common](../../tmp/phase-16-07/common.json) · [Parity](../../tmp/phase-16-07/parity-summary.json). Các file tmp được ignore và chỉ chứa số liệu hoặc fixture tổng hợp.
