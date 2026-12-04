# Phase 12 — Readiness Leave & Overtime

**NOT_STARTED.** Phase 11 cung cấp màn hình cấu hình lịch, quyền theo module, ca từ Shifts và fixture đối chiếu lựa chọn ca PHP V1. Tiến độ runtime được theo dõi riêng. [Báo cáo Phase 11](phase-11-roster-management-review.md)

| Điều kiện | Việc cần xác nhận trong phạm vi được giao của Phase 12 |
| --- | --- |
| Nguồn LeaveDays và Overtimes | Đối chiếu action, validator, schema, form, trạng thái duyệt, điều kiện sửa/xóa và scope hồ sơ với V1. Dùng fixture tổng hợp với ca đã biết. |
| Options danh mục | Tái sử dụng LeaveTypes và Shifts đã có. Đối chiếu OvertimeTypes trong DDL/source trước khi mở lookup hoặc cấu hình. |
| Ngày và ca | Thử nghỉ theo phần ngày, ngày không có ca, ca qua ngày, ca lưu trữ, nhân viên chuyển đơn vị và tuần ISO qua năm. Ghi kỳ vọng theo source đã xác minh. |
| Quyền và môi trường | Xác nhận đích runtime, mã quyền và datasource độc lập trước khi thử ghi. Nếu có nhu cầu DDL hoặc patch lập hồ sơ duyệt. |
| Kỳ lịch sử | Trước khi bật runner ở phase tính công, làm rõ tie, writer WorkHistories, tuần C# và chính sách tính lại kỳ chốt. |

[Migration plan](attendance-migration-plan.md) · [Bộ ca hồi quy](../testing/attendance-regression-plan.md)
