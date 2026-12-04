# Phase 14 — Readiness Workday Analysis

**Mốc bàn giao trước triển khai.** Trạng thái hiện tại tại [Checkpoints Phase 14](phase-14-checkpoints.md). Phase 13 bàn giao cấu hình trực, workflow và các dữ liệu đầu vào đã xác minh. [Báo cáo Phase 13](phase-13-duty-management-review.md)

| Nguồn | Trạng thái và điều kiện |
| --- | --- |
| Employees, WorkHistories, OrgStructures | CRUD/lookup cần thiết đã có, WorkHistory đang đọc. Chốt writer lịch sử, giờ hiệu lực, trạng thái nhân viên và chuyển đơn vị. |
| Shifts, AttGradeTypes, AttGrades, Rosters, OrgRosters | Đã có CRUD. Kiểm giờ ca, ca lịch sử, roster cá nhân và đơn vị theo WorkHistory. |
| LeaveTypes, LeaveDays, Overtimes | Đã có giao diện và validation. Workday dùng phép, còn giờ OT từ log/ca theo source. Kiểm lệch giây, Approved, nghỉ lễ và ngày trống. |
| Duty, Post-duty | Đã có workflow. Thống kê trực là metadata khi bật dutyAnalysisEnabled; giữ false mặc định, độc lập cờ Duty credit. |
| AttendanceLogs và Holidays | Có schema tham chiếu. Writer nhập máy chấm công, danh tính thiết bị/kết nối, dedup và scheduler cần xác minh. Calendar ngày lễ dùng dữ liệu đã tham chiếu. |
| Workdays | Chuyển WorkdayAnalysisService, AttendanceLegacyWorkday và AnalyseWorkdaysCommand theo source V1. Bảo toàn Manual, kiểm khóa employee và rollback. Runner Attendance chờ Phase 15. |

Trước khi mở chạy thật cần môi trường độc lập, fixture tổng hợp và golden từng dòng cả hai trạng thái cờ trực. Không bật lịch đồng bộ hoặc runtime đến khi nguồn log, quyền và đích ghi được duyệt. [Mapping Duty](../business/duty-attendance-dependencies.md) · [Kế hoạch hồi quy](../testing/attendance-regression-plan.md)
