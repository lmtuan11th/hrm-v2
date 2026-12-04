# Điều kiện bắt đầu Phase 15 — Attendance Calculation

**Chưa READY_FOR_PHASE_15.** Workday PHP V2 đã có đầu ra trung gian và đối soát trên fixture. Khả năng tái sử dụng code và fixture đã sẵn sàng; dữ liệu/trình tự vận hành còn các điều kiện dưới đây.

| Phụ thuộc | Bàn giao và điều kiện |
| --- | --- |
| AttendanceLogs | Table/Entity và reader theo employee/time, giữ duplicate nhiều máy. Ingress SQL Server BLOCKED vì thiếu implementation, mapping nguồn, cursor và task. Có thể dùng fixture để khảo sát offline. |
| Context theo ngày | Employee lifecycle, WorkHistory, OrgRoster/personal, Grade và Shift đã đối soát PHP V1. Attendance còn cần cutoff của kỳ grade, đúng khác biệt so với Workday theo từng ngày. |
| Giờ, log và qua đêm | Runner load qua ngày đầu tháng sau, giữ root, ca/leave/data type và giờ/phút nullable. Kiểm MySQL thực và D1 phần đệm trong phạm vi xác nhận trước runtime. |
| Leave/Overtimes và holiday | Workday giữ Approved overlap và OT thô. Attendance đọc các đơn OT được duyệt, kỳ OT/phép, mapping danh mục và xử lý công nhận riêng. |
| Duty và Post-duty | Cờ thống kê Workday đã có. `HRM.dutyCreditEnabled`, `DutyCreditEngine` và ghi snapshot cùng Attendance thuộc bước sau, mặc định false. |
| Helper đã có | `AttendanceLegacyRoster`, `AttendanceLegacyWorkday` gồm `synthesizeNoInOut`, `AttendanceLegacyFormula`, `AttendanceLegacyPeriod`. Dùng trực tiếp, kiểm riêng các nhánh Phase 15 chưa đi qua. |
| Runner còn thiếu | `AttendanceCalculationService` và `AttendanceLegacyGrade`/Engine, quyền UI/CLI kỳ Attendance, persistence Attendance/Items và Duty adjustments chưa port. |
| Dataset | Golden 25 cases + 23 resolver từ V1. Cần thêm bộ đã ẩn danh hoặc fixture cấu hình đang dùng có kết quả PHP V1 trên MySQL, ca lịch sử/tie/tuần giao năm và cả hai flag trực. |

1. Xác nhận nguồn log hoặc quyết định chính thức dùng nguồn đọc hiện tại khi V1 vẫn làm writer. Lấy script/metadata upstream đã bỏ bí mật nếu scope Phase 14 vẫn yêu cầu chuyển đồng bộ.
2. Có endpoint MySQL test tách biệt và test writer lặp/rollback/khóa. Endpoint `hrm` hiệu lực của app chưa xác nhận loopback; gate ghi V2 vẫn false ở ngoài fixture.
3. Kiểm chênh lệch C# tuần/RedExpress, dữ liệu thật và chính sách chốt kỳ/Manual. Chính thức phê duyệt quyền và mô hình một writer cho các thao tác run lại. Dữ liệu ngoài phạm vi quyền toàn cục cần mapping tổ chức đã duyệt.
4. Chỉ khi có chỉ định Phase 15, dùng Workdays làm input và xác minh lý do nào cho nhánh NoInOut fallback. Giữ ranh giới Workday và Attendance để đối chiếu được hai bước.

[Review 14](phase-14-workday-analysis-review.md) · [Method parity](workday-analysis-method-parity.md) · [Regression](../testing/workday-analysis-parity-report.md)

## Kết quả sau triển khai

Phần trên ghi điều kiện tại bàn giao Phase 14. Phase 15 đã chuyển luồng tính công trên fixture cô lập. Theo dõi nghiệm thu runtime và readiness tiếp theo trong [báo cáo Phase 15](phase-15-attendance-calculation-review.md) và [điều kiện Phase 16](phase-16-readiness-review.md).
