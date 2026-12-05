# Phase 16.5 — Security audit report

19 route declarations, 343 action thật, 265 Api.errorActions, 50 Controller concrete, 49 Policy concrete và 197 codes dùng ở các action. 49 menu items khớp policy index hoặc yêu cầu session. Không xác nhận action ghi thiếu guard trong scope đã rà. Record scoping theo đơn vị/nhân viên chờ chốt.

- Trạng thái VERIFIED áp cho đối chiếu static hoặc fixture được chỉ rõ. PARTIALLY_VERIFIED áp với logic quan sát được nhưng chưa đầy đủ coverage. Actual role grants, security headers/timeout, PII permission và MySQL/SQLServer hậu kiểm đều NOT_TESTED/BLOCKED.
- Hai sửa đổi phòng thủ đã qua suite gồm validation bộ lọc Users/Permissions và console diagnostics khi tạo ADMIN lỗi. Không thay schema, grants, login/password rules, frontend hoặc Attendance guards.
- PHPUnit 248/248, 2.919 assertions. Đây là bằng chứng offline, phạm vi runtime/security release cần thêm kiểm chứng theo checklist.

[Security architecture](../migration/security-architecture-inventory.md) · [Action coverage](../migration/permission-coverage-matrix.md) · [Findings](security-audit-findings.md) · [Regression](security-regression-report.md).
