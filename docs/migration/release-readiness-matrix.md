# HRM V2 — Release Gate Matrix

Mốc 2026-12-06. Trạng thái áp dụng cho quyết định phát hành. Điều kiện kiểm soát chi tiết theo [Blocker register](release-blocker-register.md) và [Feature matrix](release-feature-matrix.md).

| Gate | Tiêu chí | Bằng chứng | Trạng thái | Vấn đề, hành động và phê duyệt | Release impact |
| --- | --- | --- | --- | --- | --- |
| 01 Feature Completeness | Scope, inventory và gap rõ ràng | [64 dòng](release-feature-matrix.md), routes và inventory | PASS | Scope được xác minh ở mức source. Ingress, CRUD lookup, report và Payroll có mức riêng. Quyết định nghiệp vụ cần owner. | Tài liệu scope hoàn chỉnh |
| 02 Backend Stability | Final suite, critical defects, JSON/ORM | [249/249 và 2.945 assertions](../testing/final-regression-report.md) | PARTIAL | Offline xanh. MySQL round trip/concurrency chờ DBA. P16-05/08/27. | BLOCKS_RELEASE trên đích dùng chung |
| 03 Frontend Stability | Asset, Common, SweetAlert2, browser và UI | [Smoke 13/13 HTTP, 4/4 Chrome](../testing/release-smoke-test-report.md) | PARTIAL | P16-46 có asset ở 2ffa674, cần pin và smoke artifact sạch. UAT các profile và permission live cần owner. | BLOCKS_RELEASE của artifact hiện tại |
| 04 Database Integrity | Schema target, NULL, precision, lịch sử, persistence an toàn | [DB audit](../testing/database-integrity-audit-report.md) | BLOCKED | P16-05/08/12/15/27/28. DBA xác minh metadata MySQL, duplicate/orphan và test cô lập. Chỉ xử lý SQL theo phê duyệt. | BLOCKS_RELEASE/PRODUCTION_WRITE |
| 05 Security | Xác thực, authorization, direct API, PII và config | [Security](../testing/security-regression-report.md), [security checklist](../setup/production-security-checklist.md) | BLOCKED | Bảo mật/HR/vận hành xác nhận P16-06/31–35/37, grants, field/record scope, HTTPS, storage, vhost và advisory. | BLOCKS_RELEASE |
| 06 Attendance Business Parity | Workday và Attendance parity field-level, quy tắc kỳ | [25/25 và 32/32 ISO](../testing/final-regression-report.md) | PARTIAL | Chủ công chốt AB-01–08, locale, history, OT âm, roster và dữ liệu ẩn danh theo kỳ. | NEEDS_BUSINESS_CONFIRMATION |
| 07 Attendance Write Safety | Guards, Manual/identity, transaction và MySQL concurrency | [An toàn tính lại](../business/attendance-recalculation-safety.md), [concurrency](../business/attendance-concurrency.md) | BLOCKED | First write, Manual CRUD, Workday persistence, replace và tích hợp đều cần duyệt từng luồng. Chốt provenance, kỳ khóa, đối soát IDs, một writer, backup và rollback với DBA/owner. | BLOCKS_PRODUCTION_WRITE |
| 08 Performance | Benchmark và SLO, concurrency, lock budget | [Phase 16.7](../testing/performance-benchmark-report.md) | PARTIAL | OPT-01 verified synthetic. Vận hành/DBA xác nhận workload, p95, memory, locks và requests ở topology đã duyệt. IDX-01 chờ duyệt. | NEEDS_APPROVAL |
| 09 User Acceptance | Manual checklist, kết quả theo persona và sign-off | [39 UAT scenarios](../testing/uat-business-workflow-matrix.md), [38 manual items](../testing/manual-uat-checklist.md) | NEEDS_APPROVAL | Technical UAT hoàn tất. Cần môi trường, role, chủ nghiệm thu và ký thực tế. Tất cả 38 mục manual còn mở, gồm lifecycle, grants, tệp, lỗi mạng, tính công, integration và quyết định UAT-D01–D10. | BLOCKS_MANUAL_ACCEPTANCE |
| 10 Deployment | Target, artifact, backup/restore, rollback, smoke và vận hành | [Deployment](../setup/production-deployment-plan.md), [Checklist](../setup/deployment-readiness-checklist.md) | BLOCKED | Vận hành xác nhận topology, package sạch, instance và active writer. DBA thử restore, owner ký go/no-go. | BLOCKS_RELEASE |

Tổng 10 gate, 1 PASS, 4 PARTIAL, 4 BLOCKED, 1 NEEDS_APPROVAL, 0 FAIL, 0 NOT_VERIFIED, 0 NOT_APPLICABLE. PASS Gate 01 áp dụng tiêu chí kiểm kê scope. Chi tiết bằng chứng vẫn phân theo môi trường.

Đối chiếu Phase 16.10. Revision `2ffa674` đã chứa 15 asset của P16-46. Phần kiểm smoke artifact sạch và pin revision phát hành còn mở, Gate 03/10 giữ trạng thái. [Project Status](../handover/project-status.md)

| Quyết định | Trạng thái |
| --- | --- |
| Release review | RELEASE_REVIEW_COMPLETE |
| Release candidate | RELEASE_CANDIDATE_BLOCKED. Có baseline fixture để chuẩn bị, artifact sạch và môi trường nghiệm thu chưa xác nhận. |
| Manual UAT | READY_FOR_MANUAL_UAT về kế hoạch và checklist Phase 16.8, PENDING_USER_ACCEPTANCE và BLOCKED chạy workflow cần môi trường/role đã duyệt. |
| Production | BLOCKED |
| Production write | PRODUCTION_WRITE_NOT_APPROVED |
| Payroll foundation | FOUNDATION_AVAILABLE · DATA_PARTIALLY_VERIFIED · BUSINESS_REQUIREMENTS_PENDING · PRODUCTION_DEPENDENCIES_BLOCKED |
| Phase 17 | WAITING_FOR_BUSINESS_REQUIREMENTS |
| Phase 16.10 | READY_FOR_PHASE_16_10 để bàn giao tài liệu khi được giao. |

Hồ sơ fixture dùng SQLite trong bộ nhớ và Chrome local. Scope đang có bằng chứng gồm xem, nhập/sửa trên dữ liệu tổng hợp, preview và persistence cô lập qua test. MySQL, role live, file thật, attendance/scheduler runtime và thao tác ghi chung cần phê duyệt riêng. Giới hạn này được kiểm soát bởi bootstrap không nạp datasource runtime, fixture độc lập và cờ ghi mặc định false.
