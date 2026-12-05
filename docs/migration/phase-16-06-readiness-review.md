# Phase 16.6 — Attendance Business Acceptance readiness

**READY_FOR_PHASE_16_6** cho nghiệp vụ Attendance với fixture ngoại tuyến và đối soát dữ liệu đã ẩn danh khi được chỉ định. Quyền chức năng, policy tách view/analyse/calculate, default gates và safe overwrite đã có bằng chứng source/fixture. Test runtime và ghi thử trên MySQL cần datasource độc lập được duyệt. Không kích hoạt Phase 16.6 trong Phase này.

| Hạng mục | Trạng thái | Điều kiện |
| --- | --- | --- |
| Permission và safe gates | VERIFIED static/fixture | Giữ Workdays/Attendances view/analyse/calculate tách biệt, write và replace mặc định false |
| Đối soát công đã ẩn danh | NEEDS_BUSINESS_CONFIRMATION | Chốt nguồn WorkHistory, grade, timezone web/CLI, OT âm, manual/closed-period và sự liên tục ID |
| MySQL stateful/role và concurrency | BLOCKED | P16-04/P16-05. DBA xác nhận test datasource, host/schema/role và one writer trong fixture |
| SQL Server ingress | BLOCKED | P16-02. Cần source identity/cursor và fixture không chứa credentials trước khi thử sync |
| Production security | BLOCKED release readiness | P16-06 và P16-31–35 còn mở. Effective vhost, scope, advisories và grants cần review |
| Payroll | WAITING_FOR_BUSINESS_REQUIREMENTS | Scope lương, payslip, export, tách vai trò và audit cần đặc tả riêng |

[Audit Phase 16.5](phase-16-05-permission-security-review.md) · [Regression](../testing/security-regression-report.md) · [Attendance overwrite safety](../business/attendance-recalculation-safety.md).
