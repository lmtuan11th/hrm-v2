# Phase 16.8 — User Acceptance Testing readiness

**READY_FOR_PHASE_16_8** khi được chỉ định cho UAT trên môi trường cô lập với dữ liệu phù hợp. Phase 16.7 đã đo các luồng synthetic, có baseline và đối chiếu cho thay đổi đã giữ lại. Production performance và ghi chấm công thực vẫn chờ phê duyệt.

| Hạng mục | Kết quả hoặc điều kiện |
| --- | --- |
| UAT có thể bắt đầu | Dùng fixture và quy trình đã xác minh cùng ma trận nghiệm thu. Duyệt vai trò, dữ liệu đại diện và cách xác nhận kết quả trước khi có dữ liệu ẩn danh |
| Business/persistence | Tiếp tục các mục Phase 16.6 về Manual, khóa kỳ, ngày hiệu lực, overtime và nguồn trực |
| Runtime/MySQL/SQL Server | BLOCKED nếu chưa có DSN test, dữ liệu hợp lệ, lịch ingress và kiểm chứng concurrency một writer |
| Deployment và security | Xác minh production docroot, session, cấu hình PHP, dependency advisories và phạm vi quyền trước release |
| Index và SLA | IDX-01 chờ duyệt. Budget/SLA và quy mô thực tế do chủ nghiệp vụ xác nhận |
| Payroll | WAITING_FOR_BUSINESS_REQUIREMENTS |

[Performance review](phase-16-07-performance-audit-review.md) · [Acceptance Phase 16.6](../testing/attendance-business-acceptance-report.md) · [Production checklist](../setup/production-performance-checklist.md).
