# Checkpoints Phase 14 — Workday Analysis

Baseline git sạch `5cf0283`. V1 PHP `a762abf`. Kết quả Phase 13 và baseline hiện tại là 207 tests, 2.591 assertions. Phase 14 dùng snapshot DDL và SQLite cô lập. Runtime MySQL và đồng bộ giữ trạng thái riêng.

| Checkpoint | Trạng thái | Phạm vi, bằng chứng và phần còn lại |
| --- | --- | --- |
| 14.1 Kiến trúc/nghiệp vụ | VERIFIED | Đọc source/config/menu/Policy V1, DDL và tài liệu phase trước. Call graph, field mapping, method parity, phần SQL Server và 25 ca golden được lập. Ranh giới với Attendance được xác nhận. |
| 14.2 AttendanceLogs | VERIFIED | Table/Entity và finder giữ active 0/NULL, cùng giây/nhiều thiết bị, nửa khoảng đến đầu tháng sau +1 ngày. Query/27 log khớp PHP V1. Không có màn hình V1 trong source. |
| 14.3 Đồng bộ | BLOCKED | PHP V1 và config khảo sát không có importer. Kiểm task local chỉ đọc trả CimException. Thiếu writer, contract SQL Server, source identity, cursor/chính sách concurrency. Tài liệu bàn giao đã có. Chạy tiếp các checkpoint dùng log đã lưu. |
| 14.4 Resolve | VERIFIED | Roster/WorkHistory đầu ngày, lifecycle, grade và ca. 23 resolver cases và golden tổng hợp. Tie dữ liệu thật và tuần C# chờ xác nhận. |
| 14.5 Engine | VERIFIED | Port bốn helper V1, runner CakePHP 5, cửa ca/giây và Machine/Manual. So 594 dòng. Preview an toàn, ghi/rollback SQLite. Chờ MySQL. |
| 14.6 Tích hợp nghiệp vụ | VERIFIED | Phép, công tác, thai kỳ/thai sản và lễ. OT thô khác đơn OT Approved của Attendance. Duty/Rests chỉ summary theo cờ. Khoá chặt phạm vi engine qua golden WD-09…15/19/20/25. |
| 14.7 UI | READY_FOR_MANUAL_ACCEPTANCE | /workdays, Policy, API, menu, options và JS. 17 ca Chrome ở mỗi viewport 1366/480, API mô phỏng. 7 tests tích hợp SQLite cho các đường vào và dữ liệu. |
| 14.8 Hiệu năng/bảo mật | IMPLEMENTED | Batch 100, projection, pagination, quyền server, lỗi không lộ SQL. Đã đo 3 workload SQLite và kiểm query index. Kế hoạch MySQL và tải đồng thời NOT_TESTED. |
| 14.9 Nghiệm thu và bàn giao | READY_FOR_MANUAL_ACCEPTANCE | 214 PHPUnit, 2.690 assertions; 25/25 cases trên PHP V1/V2. Handoff Phase 15 ghi các điều kiện chưa đáp ứng. Không kích hoạt tính Attendance. |

Checkpoint 14.3 và nghiệm thu runtime còn mở, do đó toàn Phase 14 chưa VERIFIED. [Báo cáo](phase-14-workday-analysis-review.md) · [Nguồn log](../business/attendance-data-integration.md) · [Readiness 15](phase-15-readiness-review.md)
