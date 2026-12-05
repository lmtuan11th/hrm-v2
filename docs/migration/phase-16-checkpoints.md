# Phase 16 — Checkpoints

Baseline V2: `b8b8d43`. Ngày rà soát 2026-12-05. Bảng A–F dưới đây lưu kết quả Phase 16.1.

| Bước | Công việc | Trạng thái | Bằng chứng |
|---|---|---|---|
| A | Khôi phục bối cảnh và baseline | COMPLETE | [Baseline Phase 15.11](phase-15-11-deep-algorithm-review.md) và commit b8b8d43 |
| B | Kiểm kê source V1/V2 | COMPLETE | [Module](module-inventory.md), [màn hình](screen-inventory.md), [schema](database-table-inventory.md) |
| C | Đối chiếu feature và phạm vi | COMPLETE | [Ma trận chức năng](system-feature-parity-matrix.md), [dependencies](module-dependencies.md) |
| D | Kiểm kê rủi ro và kiểm thử | COMPLETE | [Rủi ro](technical-backlog.md), [coverage](../testing/system-test-coverage-matrix.md), [quyền](permission-mapping.md) |
| E | Lập kế hoạch regression và đánh giá Payroll | COMPLETE | [Regression plan](../testing/master-regression-test-plan.md), [Payroll](../business/payroll-source-data.md) |
| F | Chốt báo cáo bàn giao | COMPLETE | [Báo cáo bàn giao](phase-16-01-system-inventory-review.md) |

| Checkpoint | Trạng thái | Đầu ra |
|---|---|---|
| 16.1 | READY_FOR_PHASE_16_2 | [Báo cáo](phase-16-01-system-inventory-review.md) |
| 16.2 | READY_FOR_PHASE_16_3 | [Backend regression](phase-16-02-backend-regression-review.md) |
| 16.3 | READY_FOR_PHASE_16_4 | [Frontend regression](phase-16-03-frontend-ui-regression-review.md) |
| 16.3.1 | COMPLETE | [SweetAlert2 dialog standardization](phase-16-03-01-sweetalert2-dialog-standardization.md) |
| 16.4 | READY_FOR_PHASE_16_5 | [Database integrity audit](phase-16-04-database-integrity-review.md) |
| 16.5 | READY_FOR_PHASE_16_6 | [Permission & Security review](phase-16-05-permission-security-review.md) |
| 16.6 | READY_FOR_PHASE_16_7 | [Attendance Business Acceptance](phase-16-06-attendance-business-acceptance-review.md) |
| 16.7 | READY_FOR_PHASE_16_8 | [Performance audit](phase-16-07-performance-audit-review.md) |
| 16.8 | NOT_TESTED | UAT |
| 16.9 | NOT_TESTED | Release Candidate |

Phase 16.7 đã hoàn thành audit cô lập. Phase 16.8 chờ chỉ định. Runtime data integrity, MySQL integration và ghi chấm công thật vẫn BLOCKED.

Ghi dùng chung bị chặn bởi các điều kiện tại [technical backlog](technical-backlog.md).

## Phase 16.2 — Backend regression

Baseline b8b8d43, chỉ regression offline. Final 238/238 tests, 2.874 assertions. Workday 25/25 và Attendance 25/25 ISO. Ghi runtime BLOCKED.

| Bước | Công việc | Trạng thái | Bằng chứng |
| --- | --- | --- | --- |
| 16.2.A | Preflight, baseline và Composer | COMPLETE | [Bằng chứng](../testing/backend-regression-baseline.md) |
| 16.2.B | System Core và Common PHP | COMPLETE | [Bằng chứng](../testing/backend-regression-report.md) |
| 16.2.C | Master Data, OptionService và tổ chức | COMPLETE | [Bằng chứng](../testing/backend-regression-report.md) |
| 16.2.D | Employees, WorkHistories, hồ sơ và hợp đồng | COMPLETE | [Bằng chứng](../testing/backend-regression-report.md) |
| 16.2.E | Attendance configuration, Leave, OT, Duty | COMPLETE | [Bằng chứng](../testing/backend-regression-report.md) |
| 16.2.F | Services, CLI, Attendance và persistence | COMPLETE | [Bằng chứng](../testing/backend-regression-findings.md) |
| 16.2.G | Final regression và bàn giao | COMPLETE | [Bằng chứng](phase-16-03-readiness-review.md) |

## Phase 16.3 — Frontend và UI regression

Chrome 60/60 lượt smoke, 83/83 assertions tương tác, 12/12 responsive và 3/3 fixture riêng. Browser runtime NOT_TESTED. Phase 16.4 chờ chỉ định.

| Bước | Công việc | Trạng thái | Bằng chứng |
| --- | --- | --- | --- |
| 16.3.A | Frontend inventory, assets và baseline | COMPLETE | [Bằng chứng](../testing/frontend-regression-baseline.md) |
| 16.3.B | Common JavaScript, controls và lifecycle | COMPLETE | [Bằng chứng](../testing/common-frontend-component-review.md) |
| 16.3.C | Standard CRUD, Core và CSS | COMPLETE | [Bằng chứng](../testing/frontend-regression-report.md) |
| 16.3.D | Employees, hồ sơ và hợp đồng | COMPLETE | [Bằng chứng](../testing/frontend-regression-report.md) |
| 16.3.E | Attendance configuration, business UI và pipeline | COMPLETE | [Bằng chứng](../testing/frontend-regression-report.md) |
| 16.3.F | Browser regression, responsive và quyền | COMPLETE | [Bằng chứng](../testing/browser-regression-report.md) |
| 16.3.G | Final checks và bàn giao | COMPLETE | [Bằng chứng](phase-16-04-readiness-review.md) |

## Phase 16.3.1 — SweetAlert2 dialog standardization

COMPLETE. Đã chuyển 47/47 xác nhận qua SweetAlert2 cục bộ v11.26.25. Không có native alert(). Chrome fixture 69/69 assertions và Node VM 42/42 luồng xóa. Phase 16.3 giữ nguyên trạng thái. Nghiệm thu runtime theo gate riêng. [Inventory và bằng chứng](phase-16-03-01-sweetalert2-dialog-standardization.md)

## Phase 16.4 — Database integrity

| Bước | Phạm vi | Trạng thái | Bằng chứng |
| --- | --- | --- | --- |
| 16.4.A | Schema reference và an toàn datasource | VERIFIED static · BLOCKED runtime | [Schema matrix](database-schema-compatibility-matrix.md) |
| 16.4.B | Table, Entity, field mapping và datatype | VERIFIED static · PARTIALLY_VERIFIED semantics | [Field matrix](database-field-mapping-matrix.md) |
| 16.4.C | Quan hệ logic, tổ chức, Employees, history, hồ sơ, hợp đồng | VERIFIED static · NOT_TESTED data | [Relationships](database-relationship-inventory.md) |
| 16.4.D | Cấu hình công, Leave/OT/Duty, logs và kết quả | PARTIALLY_VERIFIED · NOT_TESTED data | [Review Attendance](phase-16-04-database-integrity-review.md#d-attendance-integrity) |
| 16.4.E | Business keys, NULL, audit, ngày giờ, precision và index | VERIFIED static · NOT_TESTED data | [Duplicate/orphan](../testing/database-duplicate-orphan-report.md) |
| 16.4.F | Persistence, tương thích V1/V2, SQL, remediation và Payroll | PARTIALLY_VERIFIED · BLOCKED MySQL integration | [Shared compatibility](../business/shared-database-compatibility.md) · [SQL](../../data/audit/README.md) · [Remediation](database-remediation-proposals.md) |
| 16.4.G | Kết luận, findings, regression và readiness | VERIFIED safe scope · READY_FOR_PHASE_16_5 | [Database integrity review](phase-16-04-database-integrity-review.md) · [Test report](../testing/database-integrity-audit-report.md) |

## Phase 16.5 — Permission & Security

| Bước | Phạm vi | Trạng thái | Bằng chứng |
| --- | --- | --- | --- |
| 16.5.A | Kiến trúc, middleware, datasource | VERIFIED static · BLOCKED live DB | [Kiến trúc](security-architecture-inventory.md) |
| 16.5.B | Login/logout, session, cookie, password và abuse | VERIFIED static · runtime NOT_TESTED | [Authentication](phase-16-05-permission-security-review.md#b-authentication-và-session) |
| 16.5.C | Precedence, delegation, cache và quản trị | VERIFIED fixtures · NOT_TESTED live grants | [Permission Core](phase-16-05-permission-security-review.md#c-permission-core) |
| 16.5.D | Module policies, routes/API, UI, IDOR và công | VERIFIED static · PARTIALLY_VERIFIED fixtures | [Action matrix](permission-coverage-matrix.md) |
| 16.5.E | SQL, XSS, CSRF, file, PII và lỗi | PARTIALLY_VERIFIED · offline | [Security review](phase-16-05-permission-security-review.md#e-bảo-mật-ứng-dụng) |
| 16.5.F | Secrets, webroot, dependencies, CLI, external và payroll | PARTIALLY_VERIFIED · NOT_VERIFIED advisory coverage | [Cấu hình](phase-16-05-permission-security-review.md#f-cấu-hình-dependencies-và-tích-hợp) |
| 16.5.G | Final tests, findings, sửa nhỏ và readiness | VERIFIED safe scope · READY_FOR_PHASE_16_6 | [Security review](phase-16-05-permission-security-review.md) · [Regression](../testing/security-regression-report.md) |

## Phase 16.6 — Attendance Business Acceptance

| Bước | Phạm vi | Trạng thái | Bằng chứng |
| --- | --- | --- | --- |
| 16.6.A | Môi trường nghiệm thu và luồng chấm công | VERIFIED isolated scope · BLOCKED MySQL/SQL Server | [Pipeline và môi trường](phase-16-06-attendance-business-acceptance-review.md#a-môi-trường-và-pipeline) |
| 16.6.B | Golden dataset, lifecycle, WorkHistories, grade | VERIFIED fixture · NEEDS_BUSINESS_CONFIRMATION policy | [Golden coverage](../testing/attendance-golden-dataset-coverage.md) |
| 16.6.C | Roster, ca, effective dates và logs | VERIFIED paired fixtures · BLOCKED ingress | [Ma trận roster và logs](../testing/attendance-business-acceptance-matrix.md) |
| 16.6.D | Workday, phép, tăng ca, trực và xung đột | VERIFIED paired fixtures · policy còn mở | [Workday acceptance](phase-16-06-attendance-business-acceptance-review.md#d-workday-leave-ot-và-duty) |
| 16.6.E | CalculateAttendance và so field/precision | MATCHED 32/32 ISO · locale có 2 sai lệch đã biết | [Parity report](../testing/attendance-end-to-end-parity-report.md) |
| 16.6.F | Persistence, Manual, scope, rollback và quyền | VERIFIED fixtures · BLOCKED concurrent MySQL | [Persistence evidence](phase-16-06-attendance-business-acceptance-review.md#f-persistence-rollback-scope-và-guards) |
| 16.6.G | Nguồn Payroll và sổ quyết định nghiệp vụ | PARTIALLY_VERIFIED source · production BLOCKED | [Payroll source readiness](../business/attendance-payroll-data-readiness.md) |
| 16.6.H | Final regression, findings và readiness | PARTIALLY_VERIFIED · READY_FOR_PHASE_16_7 | [Review](phase-16-06-attendance-business-acceptance-review.md) · [Regression](../testing/attendance-business-acceptance-report.md) |

## Phase 16.7 — Performance Audit

| Bước | Phạm vi | Trạng thái | Bằng chứng |
| --- | --- | --- | --- |
| 16.7.A | Môi trường, cách ly và baseline | VERIFIED SQLite · BLOCKED MySQL/runtime | [Performance baseline](../testing/performance-baseline-report.md) |
| 16.7.B | SQL, ORM, query plans và index | PARTIALLY_VERIFIED SQLite · MySQL BLOCKED | [Index proposals](database-index-proposals.md) |
| 16.7.C | Common, menu, lookup và hồ sơ | VERIFIED fixture workloads · endpoint runtime NOT_TESTED | [Common audit](phase-16-07-performance-audit-review.md#c-common-services-và-module-quản-trị) |
| 16.7.D | Workday, logs, history, roster và write | VERIFIED SQLite fixtures | [Workday baseline](../testing/performance-baseline-report.md) |
| 16.7.E | Attendance, grouping, persistence và parity | VERIFIED improvement · SQL Server BLOCKED | [Benchmark và parity](../testing/performance-benchmark-report.md) |
| 16.7.F | Before/after, cấu hình, frontend và concurrency | VERIFIED paired benchmark · BLOCKED InnoDB | [Benchmark](../testing/performance-benchmark-report.md) |
| 16.7.G | Findings, regression và readiness | VERIFIED fixture · READY_FOR_PHASE_16_8 | [Performance audit](phase-16-07-performance-audit-review.md) · [Regression](../testing/performance-regression-report.md) |
