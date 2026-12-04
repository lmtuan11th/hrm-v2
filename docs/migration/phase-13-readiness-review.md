# Phase 13 — Readiness Duty

**NOT_STARTED.** Phase 12 cung cấp hai màn hình quản trị và mapping dữ liệu nghỉ phép/tăng ca sang consumer V1. [Báo cáo Phase 12](phase-12-leave-overtime-review.md)

| Điều kiện | Bàn giao |
| --- | --- |
| Phạm vi | Phân tích DutyTypes, DutyPolicies, DutyCreditRules, EmployeeDuties, DutyRests và DutyDailyAdjustments từ source và DDL trước khi mở bất kỳ chức năng nào. |
| Quan hệ | So mốc chấm công, thời gian trực qua ngày, nghỉ bù, scope Employee/OrgStructure và WorkHistory. Lấy baseline dữ liệu tổng hợp, kiểm cờ độc lập. |
| Quyền và dữ liệu | Kiểm Policy, trạng thái và catalog ở môi trường đã xác minh. Thử ghi chỉ trên datasource test độc lập và được phép. |
| Runner các phase sau | Giữ hai cờ `HRM.dutyAnalysisEnabled` và `HRM.dutyCreditEnabled` độc lập, mặc định false. Chốt đồng bộ, trạng thái đã duyệt và kỳ khóa trước khi mở ghi công. |

Bắt đầu khi có yêu cầu Phase 13. [Migration plan](attendance-migration-plan.md) · [Attendance dependencies](attendance-dependencies.md)
