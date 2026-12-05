# Phase 16.5 — Permission & Security Audit readiness

**READY_FOR_PHASE_16_5** khi người dùng chỉ định. Phase 16.4 đã hoàn tất phạm vi schema/source và kiểm thử ngoại tuyến có thể thực hiện an toàn. Permission & Security Audit bắt đầu bằng Policy, routes và routes opt-in, capability/role fixtures và data scope. Dữ liệu thật, grants thực, quyền ghi, release và production readiness vẫn chờ xác minh.

| Đầu vào | Trạng thái | Điều kiện kiểm |
| --- | --- | --- |
| [Schema](database-schema-compatibility-matrix.md), [Field](database-field-mapping-matrix.md), [Relationships](database-relationship-inventory.md) | VERIFIED static | Dùng matrix xác định subject/association và field nhạy cảm |
| [Permission mapping](permission-mapping.md), [technical backlog](technical-backlog.md) | PARTIALLY_VERIFIED | P16-06 scope nhân sự/tổ chức, báo cáo, roles và grants · P16-13 hồ sơ/attachment · P16-17 error/middleware · P16-20 session/cache |
| [Suite offline](../testing/database-integrity-audit-report.md) | VERIFIED synthetic | Verify direct API với allow/deny, menu/role grants và mock dữ liệu tự tạo |
| Runtime metadata, dữ liệu và grants | NOT_TESTED · BLOCKED | Chỉ kiểm theo endpoint read-only đã duyệt. Chờ datasource MySQL cô lập để thử quyền có ghi |
| Attendance write, replace, scheduler và late ingress | BLOCKED | P16-02–05, P16-26 · giữ các gate và one-writer policy |

Phase 16.5 chưa được triển khai. Phase 17 còn **WAITING_FOR_BUSINESS_REQUIREMENTS**. [Database audit](phase-16-04-database-integrity-review.md).
