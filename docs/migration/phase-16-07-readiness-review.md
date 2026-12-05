# Phase 16.7 — Performance Audit readiness

**READY_FOR_PHASE_16_7** khi được chỉ định cho phần Performance Audit trên fixture cô lập. Phase 16.6 hoàn thành phạm vi an toàn và giữ **PARTIALLY_VERIFIED** cho business acceptance. Không bắt đầu Phase 16.7 trong phase này.

| Đầu vào | Trạng thái | Điều kiện/giới hạn |
| --- | --- | --- |
| PH14/15/15.11 baselines, 16.6 Workday + Attendance | VERIFIED fixture methods | Tái sử dụng cùng dataset, mốc phiên bản, p50/p95 và số query chỉ khi benchmark được chỉ định |
| Scope, gate, per-employee rollback | VERIFIED SQLite/mock | Giữ workdayWrite, attendanceWrite và replace gates khi dùng runtime. Fixture-only cho staged writes. |
| InnoDB locks, 2 writer và SQL plan thật | BLOCKED | P16-02/04/05/10, cần datasource độc lập, approved roles và one-writer runbook |
| Business manual acceptance | NOT_TESTED | Kỳ ẩn danh, policy Manual và closed-period, timezone, ties và OT/Leave/Duty do owner chốt |
| Production writes và Payroll | BLOCKED / WAITING_FOR_BUSINESS_REQUIREMENTS | Giữ P16-02–05 cùng P16-06 và các vấn đề bảo mật deployment Phase 16.5 |

[Business acceptance](phase-16-06-attendance-business-acceptance-review.md) · [Actual parity](../testing/attendance-end-to-end-parity-report.md) · [Decisions](../business/attendance-business-decision-register.md).
