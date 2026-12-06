# Phase 16.9 — Điều kiện bắt đầu Release Candidate

**READY_FOR_PHASE_16_9** để chuẩn bị Release Candidate sau khi người dùng giao việc. Phase 16.8 đã hoàn tất phạm vi kỹ thuật an toàn, lập checklist và xác định blocker. Phase 16.9 vẫn **NOT_TESTED**. **PENDING_USER_ACCEPTANCE** và **Production BLOCKED**.

| Điều kiện | Hiện trạng | Việc cần bằng chứng trước release |
| --- | --- | --- |
| Baseline và phạm vi | Phase 16.8, V2 a194847 + regression fixture và bộ tài liệu. 249/249 tests, 2.945 assertions, 4/4 browser fixture, 32/32 parity ISO. | Chốt commit/app config và artifact RC theo change control. Chạy lại suite theo scope release. |
| Manual UAT | 38 mục chưa có kết quả, checklist, feedback và biểu mẫu sẵn sàng. | Chốt persona, module, ngày, quyền, kết quả và ngoại lệ với người có thẩm quyền. |
| DB và integrity | P16-05. Default `hrm` non-loopback, alias test khác `hrm_v2_test`. Runtime audits, data cleanup, MySQL concurrency và round trip chưa bật. | DBA duyệt môi trường độc lập, chạy integrity/audit theo phạm vi được duyệt, xác nhận backup/restore và guard. Các bản patch/IDX-01 chỉ thực hiện theo phê duyệt. |
| Attendance ingress và ghi | P16-02–04. Không dùng SQL Server hoặc Scheduler thật. Phụ thuộc định danh, replay, cutover một writer, Manual/closed period, header ID và snapshot. | Chốt nguồn và ownership, thử dữ liệu tổng hợp và lock/rollback theo môi trường, đối chiếu manual và kỳ khóa trước khi xin duyệt mở cờ. |
| Bảo mật và quyền | Phase 16.5 audit offline. Grants, PII, timeout session và effective webroot/HTTPS/advisory thật còn mở. | Kiểm quyền role/field/record đã chốt và cấu hình bảo mật vhost, private storage, dependency trong phiên bản release. |
| Runtime performance | Đã đo Phase 16.7 trên fixture, chưa có budget và đo load/concurrency thật. | Duyệt workload, mô hình một writer và SLA. Chỉ đo sau khi có target tách biệt. |
| Payroll | WAITING_FOR_BUSINESS_REQUIREMENTS. Data dependencies và quyết định đã lập danh sách. | Người dùng cung cấp đặc tả Phase 17. |

[Review Phase 16.8](phase-16-08-user-acceptance-testing-review.md) · [Danh sách quyết định](../business/uat-pending-business-decisions.md) · [Technical backlog](technical-backlog.md) · [Tiêu chí nghiệm thu](../testing/uat-acceptance-criteria.md)


## Kết quả sau khi thực hiện Phase 16.9

Các điều kiện phía trên ghi trạng thái bàn giao lúc kết thúc 16.8. Kết quả hiện tại ở [Release Candidate Review](phase-16-09-release-candidate-review.md) và [Release Gate Matrix](release-readiness-matrix.md).
