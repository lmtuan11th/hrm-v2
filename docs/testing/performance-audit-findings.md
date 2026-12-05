# Phase 16.7 — Performance audit findings

Không có P0 hoặc P1 hiệu năng mới được xác nhận. P1 môi trường và độ an toàn từ các phase trước vẫn chặn benchmark runtime và phê duyệt ghi production.

| ID | Mức | Loại | File/consumer | Bằng chứng | Xử lý và rủi ro | Trạng thái |
| --- | --- | --- | --- | --- | --- | --- |
| P16-40 | P2 | REPEATED_CONFIGURATION_RESOLUTION / EXCESSIVE_DATA_LOADING | AttendanceCalculationService tính từng nhân viên | Trước tối ưu quét bảy mảng cùng lô theo từng Employee. Preview 500 × 31 có median 1307,20 → 1100,54 ms. 201 SQL giữ nguyên. | OPT-01 grouping theo Employee. Giữ query, order, logic, scope và stale/Manual guards. | RESOLVED fixture |
| P16-41 | P2 | PERMISSION_QUERY_OVERHEAD | PermissionService và sidebar | 48 mã menu, 192 SQL warm, 94 truy vấn lặp cùng params. Không có benchmark HTTP/MySQL. | Đề xuất gom phần xét actor active/ADMIN theo request sau review tác động, invalidation và Phase 16.5 tests. | NEEDS_APPROVAL cho Common sizing/design |
| P16-42 | P2 | EXCESSIVE_DATA_LOADING | Ethnics findSearch và grid client paging | 1 query warm trả 10.000 dòng, 1.285.577 JSON bytes. Tải toàn bộ danh mục trước client paging. | Đo volume thực và chỉ xét phân trang server khi contract/UX được duyệt. | VERIFIED fixture · no change |
| P16-43 | P2 | MISSING_INDEX_CANDIDATE | Employees active list, date sort | SQLite fixture SCAN và TEMP B-TREE. Snapshot chỉ có PK. | IDX-01 đánh giá EXPLAIN/chi phí ghi trên clone MySQL, chưa có DDL. | NEEDS_APPROVAL |
| P16-10 | P2 | LONG_TRANSACTION risk · BENCHMARK_COVERAGE_GAP | Workday và Attendance writers | 500 × 31 Attendance write 18.722 SQL đã đo, lưu từng item và recheck trong transaction. Chưa có thời gian khóa thực. | Giữ audit/callback và phạm vi. Đo lock wait, duration/retry và throughput trên target duyệt. | PARTIALLY_VERIFIED SQLite · BLOCKED MySQL |
| P16-44 | P3 | SUSPECTED_BOTTLENECK | GridCommon và màn hình list | requestId loại response cũ sau dispatch. Chưa quan sát duplicate dispatch qua browser thật. | Thu trace trên app test trước quyết định cancellation/debounce. | NOT_TESTED live |
| P16-45 | P3 | CONFIGURATION_RISK | PHP/Cake web runtime | CLI mặc định có Xdebug, benchmark -n không có. SAPI web, OPcache, config và system overhead chưa xác minh. | So đúng target deployment, duyệt diagnostics/OPcache và profiling trước release. | NEEDS_APPROVAL nếu đổi cấu hình |
| P16-02/04/05 | P1 đang mở từ các phase trước | BENCHMARK_COVERAGE_GAP | SQL Server, InnoDB, datasource | Không có nguồn SQL Server đã xác minh, runtime alias không an toàn để chạy benchmark. Không có lock contention quan sát được. | Duyệt datasource, source/watermark, một writer và thi hành thử concurrent sau. | BLOCKED |

[Benchmark](performance-benchmark-report.md) · [Đề xuất index](../migration/database-index-proposals.md) · [Concurrency](attendance-calculation-concurrency-report.md).
