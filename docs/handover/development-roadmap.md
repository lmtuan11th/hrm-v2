# HRM V2 — Development Roadmap

## 29/12/2026 · Payroll Phase 10 — Final Review · Not ready

Nền `981774d`. [Review](../payroll/phase-10.md) · [UAT và benchmark](../payroll/phase-10-uat.md) · [Vấn đề chờ duyệt](../payroll/phase-10-findings.md). Đã hoàn tất review và kiểm thử cô lập. Ghi nhận 1 P0, 4 P1, 3 P2 và 1 P3. PHPUnit 643 test / 7.835 assertion, 34 màn hình Chrome với API mô phỏng. Chờ phê duyệt xử lý và đối chiếu môi trường đích.

## 28/12/2026 · Payroll Phase 00–09

Phase 00 đã hoàn tất thủ công và xác minh metadata local. [Phase 01](../payroll/phase-01.md) đã triển khai bốn màn hình thiết lập lương nhân viên. [Phase 02](../payroll/phase-02.md) bổ sung phụ cấp thường xuyên, bất thường và truy xuất theo kỳ. [Phase 03](../payroll/phase-03.md) đã triển khai cấu hình công thức lương và chạy thử với dữ liệu mẫu. [Phase 04](../payroll/phase-04.md) bổ sung kiểm tra đầu vào theo kỳ và phạm vi nhân viên. [Phase 05](../payroll/phase-05.md) bổ sung tính lương tháng, xem trước, lưu và tính lại bản nháp. [Phase 06](../payroll/phase-06.md) bổ sung chính sách bảo hiểm, thuế, khấu trừ và thực lĩnh. [Phase 07](../payroll/phase-07.md) bổ sung sản lượng cá nhân, hiệu suất, phân bổ quỹ nhóm, thưởng và tích hợp lương tháng. [Phase 08](../payroll/phase-08.md) bổ sung duyệt, khóa theo nhân viên và lịch sử thao tác. [Phase 09](../payroll/phase-09.md) bổ sung năm báo cáo, XLSX và phiếu lương HR. [Hướng dẫn vận hành](../payroll/operations.md). Chờ SQL, quyền, xác nhận chính sách và UAT.

## 18/12/2026 · RP · IMPLEMENTED / UAT_PENDING

Đã triển khai [danh mục ký hiệu theo hiệu lực](../testing/attendance-symbols.md) và [đối soát ngày nghỉ](../business/attendance-timesheet-report.md). HR cần xác nhận các quy tắc quy đổi, kiểm tra thay đổi phiên bản giữa kỳ, ngày có nhiều đơn, kỳ đã chốt và bản in. Phase 17 tiếp tục chờ đặc tả.

## 17/12/2026 · RP.1–RP.7 · IMPLEMENTED / UAT_PENDING

Báo cáo đầu tiên dùng [kiến trúc Reports](../development/hrm-reporting-architecture.md). Mốc tiếp theo đề xuất là [UAT bảng chấm công](../testing/attendance-timesheet-report.md) trên dữ liệu test đã duyệt. Cần chốt nguồn ký hiệu, quyền và giới hạn tải trước khi cân nhắc mở rộng. Phase 17 tiếp tục chờ đặc tả.

## Bổ sung ngoài Phase 17 ngày 16/12/2026

[Attendance Enhancement](../migration/attendance-inputs-review.md) đã có bốn màn hình đầu vào, kiểm thử tự động và preview offline. Tiếp theo là duyệt catalog quyền, UAT phạm vi HR, xử lý kỳ lịch sử và kiểm tra đồng thời trên môi trường test. Không thay đổi kế hoạch Payroll hoặc trạng thái production.

Rà soát 2026-12-06 tại `2ffa674`. Các mốc hoàn tất được hiểu theo scope và lớp evidence ghi trong từng phase. Approval môi trường và quyết định nghiệp vụ nằm ở Project Status/Gates. Resume Phase 4.2 thuộc mốc 4.2; các subphase Workday 14.1–14.9 và Attendance 15.1–15.10 có checkpoint riêng. [Status](project-status.md) · [Checkpoints Workday](../migration/phase-14-checkpoints.md) · [Checkpoints Attendance](../migration/phase-15-checkpoints.md) · [Phase 16](../migration/phase-16-checkpoints.md)

| Phase | Tên | Mục tiêu | Triển khai hoặc trạng thái | Verification | Deliverable | Dependency / quyết định còn mở |
| --- | --- | --- | --- | --- | --- | --- |
| 0 | Repository và baseline | Ba checkout, version và baseline | Khảo sát hoàn tất | Source/CLI | [Hồ sơ](../development/starter-version.md) | Giữ V1/Starter read-only |
| 1 | Source & Business Analysis | Khảo sát code, UI, workflow, bảng, quyền | Đã bàn giao | Source inventory | [Hồ sơ](../migration/module-inventory.md) | Đối chiếu schema và thiết bị |
| 2 | Foundation | Core, config, nhận diện và instance | Đã bàn giao | Offline/smoke | [Hồ sơ](../migration/phase-02-foundation-review.md) | Vhost/quyền thực |
| 3.1–3.3 | Schema analysis, mapping và SQL artifacts | Đối chiếu, thiết kế và bộ cài | Tài liệu lịch sử | DDL/source review | [Hồ sơ](../migration/phase-03-database-review.md) | Phương án Fresh superseded |
| 3.4 | Existing Database Integration | Reuse hrm và read-only preflight | Quyết định áp dụng | Login người dùng, runtime metadata còn mở | [Hồ sơ](../migration/database-reuse-decision.md) | DBA duyệt endpoint, schema, backup |
| 3.5 | Core Compatibility | Policy, auth và trạng thái dữ liệu | Đã bàn giao | Offline compatibility | [Hồ sơ](../migration/phase-03-05-compatibility-review.md) | Scope/grants live |
| 4.1 | Ethnics | Mẫu danh mục | Đã triển khai | UI được xác nhận, fixture DB/UI | [Hồ sơ](../migration/phase-04-01-ethnics-review.md) | Engine/runtime test riêng |
| 4.2 | Master Data Batch 1 | Lookup/audit ban đầu | Đã triển khai | Offline | [Hồ sơ](../migration/phase-04-02-master-data-review.md) | Grant/round trip |
| 4.3 | Master Data Batch 2 | Tám màn hình danh mục | Đã triển khai | PHPUnit/Chrome mock | [Hồ sơ](../migration/phase-04-03-master-data-review.md) | Schema live |
| 4.4 | Additional Master Data | Hoàn thiện dependencies | Đã triển khai scope đã duyệt | Fixtures | [Hồ sơ](../migration/phase-04-04-master-data-review.md) | Địa chỉ hai cấp |
| 5 | Organization | OrgStructures và Common tree | Đã triển khai | SQLite/Chrome | [Hồ sơ](../migration/phase-05-organization-review.md) | Org data scope |
| 6 | Employees | Profile, lookup và lịch sử công tác | Bổ sung WorkHistories ngày 16/12/2026 | SQLite, Chrome mô phỏng, MySQL chỉ đọc | [Hồ sơ](../migration/phase-06-employee-review.md) · [Lịch sử công tác](../requirements/work-histories.md) | Duyệt quyền, kiểm thử InnoDB độc lập, khóa kỳ và đồng bộ hồ sơ |
| 6.10 | Employee refinement | Profile/UI và lịch sử | Đã bàn giao | Chrome + PHPUnit | [Hồ sơ](../migration/phase-06-10-employee-refinement-review.md) | Effective dating quyết định |
| 7 | Employee Records | Hồ sơ chuyên môn, ngân hàng, giấy tờ | Đã triển khai | Fixture/Chrome | [Hồ sơ](../migration/phase-07-employee-documents-review.md) | PII và storage |
| 7.7 | Rewards & Disciplines | Quyết định và file | Đã triển khai | Fixture/Chrome | [Hồ sơ](../migration/phase-07-07-rewards-disciplines-review.md) | Role và kho file |
| 8 | Contracts | Full-page, phụ lục, lookup ngạch/bậc | Đã triển khai | Fixture | [Hồ sơ](../migration/phase-08-contract-management-review.md) | Số hợp đồng, hiệu lực |
| 8.9 | Currency refinement | Currency theo khoản và lịch sử | Scope refinement được người dùng xác nhận | Fixture | [Hồ sơ](../migration/phase-08-09-contract-refinement-review.md) | Crosswalk GUID/ID |
| 9 | Employee records readiness | Khảo sát dependency đầu vào công | Đã bàn giao | Source/test offline | [Hồ sơ](../migration/phase-09-employee-records-review.md) | Nguồn lịch sử |
| 10 | Attendance Configuration | Grade, Shift, LeaveType | Scope được người dùng xác nhận | PHPUnit/Chrome | [Hồ sơ](../migration/phase-10-attendance-configuration-review.md) | Timezone/schema |
| 11 | Roster Management | Lịch cá nhân, đơn vị, ca | Đã triển khai | 23 resolver mỗi version và fixture | [Hồ sơ](../migration/phase-11-roster-management-review.md) | Tie và grammar |
| 11.9 | OrgRoster UI refinement | Popup cây, lifecycle | Scope được người dùng xác nhận | Chrome | [Hồ sơ](../migration/phase-11-09-org-roster-ui-refinement.md) | Runtime mobile/UAT chung |
| 12 | Leave & Overtime | Đơn nghỉ/OT theo scope | Scope được người dùng xác nhận | Offline/Chrome | [Hồ sơ](../migration/phase-12-leave-overtime-review.md) | Slot âm, overlap, actor |
| 13 | Duty | Ca trực, nghỉ sau trực và danh mục | Đã triển khai scope đã kiểm | Fixture/Chrome | [Hồ sơ](../migration/phase-13-duty-management-review.md) | Policy/approval, runtime cờ Duty |
| 14 | Workday Analysis | Reader log và Workdays | Workday thực thi fixture, ingress chờ | Parity 25 ca Workday | [Hồ sơ](../migration/phase-14-workday-analysis-review.md) | SQL Server, MySQL và ownership |
| 15 | Attendance Calculation | Tính kỳ, UI/CLI, lưu và xem | Đã port phần hiện có | Parity 25 ca Attendance ISO | [Hồ sơ](../migration/phase-15-attendance-calculation-review.md) | Manual, lock, production write |
| 15.11 | Deep algorithm review | Bảo toàn precision, scope và identity | Đã rà soát | Golden field-level và safety fixture | [Hồ sơ](../migration/phase-15-11-deep-algorithm-review.md) | Business exceptions/InnoDB |
| 16.1 | Full Module Inventory | Parity và dependencies | Đã bàn giao | Source | [Hồ sơ](../migration/phase-16-01-system-inventory-review.md) | Data/runtime verification |
| 16.2 | Backend regression | Kiểm Core, CRUD, persistence guards | Complete offline scope | 238/2.874 | [Hồ sơ](../migration/phase-16-02-backend-regression-review.md) | MySQL và integration blocked |
| 16.3 | Frontend/UI | Smoke, responsive, Common | Complete fixture scope | 60 smoke, 83 interactions, 12 responsive | [Hồ sơ](../migration/phase-16-03-frontend-ui-regression-review.md) | Live browser roles |
| 16.3.1 | SweetAlert2 | Chuẩn hóa xác nhận | Complete | 69 browser assertions, 42 mock delete flows | [Hồ sơ](../migration/phase-16-03-01-sweetalert2-dialog-standardization.md) | Modal UAT thật |
| 16.4 | Database Integrity | DDL, quan hệ logic, audit/proposals | Complete static/fixture | SQLite và DDL reference | [Hồ sơ](../migration/phase-16-04-database-integrity-review.md) | DBA audit live, DDL approvals |
| 16.5 | Security & permissions | Auth, policy, grants, API và PII | Complete offline scope | Fixture + review | [Hồ sơ](../migration/phase-16-05-permission-security-review.md) | Grant, advisory và vhost |
| 16.6 | Attendance acceptance | Business parity và risk register | Complete safe scope | 32/32 pipeline ISO | [Hồ sơ](../migration/phase-16-06-attendance-business-acceptance-review.md) | Business approval, ingress/MySQL |
| 16.7 | Performance | OPT-01 và benchmark | Complete synthetic scope | Before/after SQLite | [Hồ sơ](../migration/phase-16-07-performance-audit-review.md) | Locks, budget, SLO, IDX-01 proposal |
| 16.8 | UAT | Persona và hành trình, sign-off template | TECHNICAL_UAT_COMPLETE | 39 scenarios, manual pending | [Hồ sơ](../migration/phase-16-08-user-acceptance-testing-review.md) | 38 manual items và user sign-off |
| 16.9 | Release Candidate | Scope/gates, RC plan, backup/rollback | RELEASE_REVIEW_COMPLETE | 249/2.945, RC BLOCKED | [Hồ sơ](../migration/phase-16-09-release-candidate-review.md) | Artifact/target, approvals |
| 16.10 | Knowledge Base & AI Handover | Tài liệu và continuity | PHASE_16_DOCUMENTATION_COMPLETE | Kiểm tra docs và handover | [Hồ sơ](../migration/phase-16-10-project-knowledge-base-review.md) | Gate production giữ theo evidence |
| 17.00 | Payroll Foundation | Chuẩn hóa database và kiến trúc | COMPLETED | Xác nhận thủ công, metadata MariaDB local 17 bảng, 426 cột, 66 index và 2 index lịch sử | [Phase 00](../payroll/phase-00.md) | Lưu tiền DECIMAL(20,4) |
| 17.01 | Payroll Catalogs | Chín danh mục lương độc lập | IMPLEMENTED / UAT_PENDING | REST/SQLite, Chrome, MySQL chỉ đọc | [Hồ sơ](../requirements/payroll-catalogs.md) | Quyền, nghiệm thu MySQL, enum, C07_Operation và D02_Export |
| 17.01 | Thiết lập lương nhân viên | Nhóm lương, phương thức, lương cơ bản, lương bảo hiểm và resolver | IMPLEMENTED / UAT_PENDING | SQLite, Chrome 4/4, 507 test / 6.646 assertion | [Phase 01](../payroll/phase-01.md) | Đăng ký quyền, duyệt phạm vi, UAT MySQL, tỷ lệ bảo hiểm và khóa kỳ |
| 17.02 | Phụ cấp nhân viên | Hai CRUD, Excel và PayrollAllowanceResolver | IMPLEMENTED / UAT_PENDING | SQLite, Chrome 2/2, 512 test / 6.775 assertion | [Phase 02](../payroll/phase-02.md) | Đăng ký quyền, UAT MySQL, quy tắc khoản âm, nguồn phụ cấp và khóa kỳ |
| 17.03 | Bộ phần tử và công thức lương động | Registry, parser, BCMath, kiểm tra phụ thuộc, CRUD và chạy thử | IMPLEMENTED / UAT_PENDING | SQLite, Chrome, 567 test / 6.935 assertion | [Phase 03](../payroll/phase-03.md) | Đăng ký quyền, UAT MySQL, enum, làm tròn và nguồn dữ liệu trước Phase 04 |
| 17.04 | Kiểm tra dữ liệu lương | Payroll Context, 5 provider, jqxGrid, Excel | IMPLEMENTED / UAT_PENDING | SQLite, Chrome, 578 test / 7.124 assertion | [Phase 04](../payroll/phase-04.md) | Đăng ký quyền, UAT MySQL, chuyển nhóm, phân bổ công và phụ cấp |
| 17.05 | Tính lương tháng | Preview, lưu và tính lại bản nháp, jqxGrid động | IMPLEMENTED / UAT_PENDING | SQLite, MariaDB cô lập, Chrome, 592 test / 7.243 assertion | [Phase 05](../payroll/phase-05.md) | Quyền, UAT, trạng thái, phân bổ giữa kỳ và kỳ trước |
| 17.06 | Bảo hiểm, thuế và khấu trừ | Chính sách, hồ sơ, người phụ thuộc, kỳ chi trả, thực lĩnh | IMPLEMENTED / UAT_PENDING | SQLite, MariaDB cô lập, Chrome, 606 test / 7.382 assertion | [Phase 06](../payroll/phase-06.md) | DDL, quyền, chính sách HR, UAT |
| 17.07 | Sản lượng, quỹ nhóm và thưởng | 07A–D, sáu màn hình, công thức và nguồn lương tháng | IMPLEMENTED / UAT_PENDING | SQLite, Chrome 6/6, 620 test / 7.551 assertion | [Phase 07](../payroll/phase-07.md) | Quyền, quy tắc thưởng, C07_Operation, UAT |
| 17.08 | Duyệt và khóa lương | 08A trạng thái, 08B bảo vệ và audit, 08C quyền và jqxGrid | IMPLEMENTED / UAT_PENDING | SQLite, MariaDB cô lập, Chrome giả lập, 630 test / 7.689 assertion | [Phase 08](../payroll/phase-08.md) | DDL, quyền, UAT, quy tắc đóng toàn kỳ |
| 17.09 | Báo cáo và phiếu lương | 09A tổng hợp và chi tiết, 09B bảo hiểm, thuế và kết quả, 09C XLSX và phiếu, 09D regression | IMPLEMENTED / UAT_PENDING | SQLite, Chrome giả lập 6/6, 643 test / 7.835 assertion | [Phase 09](../payroll/phase-09.md) | Quyền, UAT, metadata lịch sử, quy ước mẫu |
| 17.10 | Final Review và UAT | Kiểm tra kiến trúc, SQL, nghiệp vụ, quyền, hiệu năng và vận hành | REVIEWED / NOT READY | 4 ca UAT cô lập, 257 lượt từ chối, 34 màn hình, 643 test | [Phase 10](../payroll/phase-10.md) | Duyệt danh sách vấn đề, đối soát schema, quyền và HR |
| 17 | Payroll Management | Phase 00–09 đã triển khai, Phase 10 đã review | NOT READY | Chờ xử lý P0/P1 và nghiệm thu | [Vận hành](../payroll/operations.md) | Kỳ lương, nguồn chốt kỳ và thanh toán |
| HR-R01–04 | Báo cáo nhân sự | 9 màn hình, Excel, phạm vi đơn vị | HR-R04 | 9 màn hình · 668 test đạt · Chờ UAT | [Báo cáo nhân sự](../reports/hr-reports.md) | Nghiệm thu trên dữ liệu được cấp phép |
| 18 | Production Release | Release khi có approval | PLANNED | NOT_EXECUTED | [Hồ sơ](../migration/release-readiness-matrix.md) | Topology, artifact, UAT, rollback và sign-off |
| Sau 18 | Phạm vi tương lai | Tra yêu cầu mới | FUTURE_SCOPE_UNDEFINED | — | [Hồ sơ](../migration/migration-plan.md) | Chờ owner xác định |
