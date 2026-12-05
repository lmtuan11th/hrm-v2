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
| 16.4 | NOT_TESTED | Database integrity |
| 16.5 | NOT_TESTED | Permission và security |
| 16.6 | NOT_TESTED | Attendance acceptance |
| 16.7 | NOT_TESTED | Performance và concurrency |
| 16.8 | NOT_TESTED | UAT |
| 16.9 | NOT_TESTED | Release Candidate |

Mốc resume: chờ chỉ định Phase 16.4 theo [readiness](phase-16-04-readiness-review.md).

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
