# Lộ trình Attendance Phases 10–16

| Phase | Phạm vi dự kiến | Điều kiện nhận |
| --- | --- | --- |
| 10 — Attendance Configuration | Shifts, AttGradeTypes, AttGrades. Lookup/read tối thiểu LeaveTypes và Holidays cho cấu hình/fixture; tiếp tục nguồn lookup Employee và cây. | Cột, validation, quyền, option ID/nhãn lịch sử, giờ qua ngày, 0/NULL, kỳ công/phép/OT, mốc hiệu lực và chặn xóa theo tham chiếu. Suite ngoại tuyến và nghiệm thu trên test riêng. |
| 11 — Roster Management | Rosters và OrgRosters. | Off/Switch/Daily, lịch thiếu ca, ca theo thứ và hai tuần, dùng đơn vị lịch sử. Đối soát tuần qua năm và khoảng thời gian. |
| 12 — Leave & Overtime | LeaveDays và Overtimes. Đưa OvertimeTypes/LeaveTypes vào options theo consumer. | Giữ trạng thái V1, loại/slot, thời lượng, thay đổi và xóa theo rule. Xác nhận ca phép, loại OT và quyền. Scope writer Holidays/LeaveTypes/OvertimeTypes cần nghiệp vụ nguồn nếu phát sinh. |
| 13 — Trực và ra trực | DutyTypes, DutyPolicies, DutyCreditRules, EmployeeDuties, DutyRests, list/snapshot DutyDailyAdjustments theo thứ tự tích hợp. | Quyền action, period mask, phiên bản chính sách, trạng thái, qua ngày, audit và hai cờ mặc định false. Tích hợp ghi snapshot khi port Attendance. |
| 14 — Log và Workday | Làm rõ nguồn nhập log; WorkdayAnalysisService, helper raw/round, CLI/web tương ứng, Manual và ngoại lệ thai kỳ/thai sản/công tác. | Writer ingress chỉ mở khi xác minh nguồn và mapping. Có thể chuẩn bị/port phân tích trên fixture log tổng hợp trước. Cần baseline Workday từng dòng và test cạnh tranh trước mở runtime. |
| 15 — Attendance Calculation | AttendanceCalculationService, AttendanceLegacyEngine và helper grade/kỳ/formula. Attendances, detail, CLI/web preview, tính lại, snapshot duty. | Golden Workdays/Attendance V1 hai bước, scale và null/0, rollback, scope, Manual header và có cơ chế đối soát duty. |
| 16 — Đối soát và triển khai Attendance | So dữ liệu theo scope được duyệt, thử rollback và cutover, lịch/monitoring, phân quyền, một bên ghi runtime. | Đối chứng số liệu, test MySQL/MariaDB độc lập, không sai lệch chưa phân loại, phê duyệt dữ liệu và chủ thể ghi. |

### Giao Phase 10

1. Xác minh metadata snapshot và target test riêng. Kiểm route, Policy, mã trong snapshot và xử lý runtime thiếu mã bằng báo cáo. Chốt lấy lookup theo consumer.
2. Shifts giữ `time_start/end`, nghỉ/đêm, `before_hours/after_hours`, giờ công/giờ hưởng, loại thai kỳ và cờ liên quan. Ca qua ngày theo end <= start trong consumer. Điều kiện chặn xóa theo tham chiếu ở AttendanceCatalogService và snapshot.
3. AttGradeTypes giữ `InOut/NoInOut`, cách tính `Addition/Subtraction`, mốc công/phép/OT, công thức dạng chuỗi, ca theo thứ và bốn loại phép. Kỳ và parser công thức thuộc regression về sau. Cấu hình hiện có thêm fields chưa thấy engine dùng, tiếp tục giữ schema. [Enum từ UI V1](../../../hrm/webroot/js/modules/attendance-catalog.js#L8)
4. AttGrades chọn Employee + type + ngày hiệu lực, giữ bảo vệ tham chiếu tại server. Kiểm ngày trùng bằng fixture và quy tắc lưu V1, không tự chọn khóa phụ cho runner.
5. Xác nhận fixture phase đầu và tests đọc cấu hình. Dữ liệu thử tránh log hoặc hợp đồng thật. Nguồn hồ sơ liên quan Payroll dùng mapping đã bàn giao. [Readiness 10](phase-10-readiness-review.md) · [Mapping](attendance-database-mapping.md) · [Quy tắc tính](../business/attendance-calculation-dependencies.md)
