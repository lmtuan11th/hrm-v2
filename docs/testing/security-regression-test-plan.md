# Phase 16.5 — Security regression test plan

Dùng in-process HTTP, mock và SQLite :memory: cho kiểm thử giai đoạn này. MySQL, website deployment và SQL Server có các điều kiện riêng trong production checklist. Phạm vi phòng thủ dùng kiểm soát hợp lệ, denied actions tiêu chuẩn và dữ liệu tự tạo.

| ID | Ca | Bằng chứng | Kết quả | Phạm vi cần kiểm thêm |
| --- | --- | --- | --- | --- |
| SEC-B01 | Login/logout synthetic, generic failure, stale session user, CSRF | AdministrativeRolesTest | VERIFIED synthetic | Verify session renewal and timeout with actual cookie jar on deployment fixture |
| SEC-C01 | Role/override allow-deny precedence, active status, cache freshness, delegation | PermissionServiceTest / AdministrativeRolesTest | VERIFIED synthetic | Repeat least privilege grants on approved isolated MySQL with distinct roles and transaction audit |
| SEC-D01 | Direct API authorization, view only, write rejection and no mutation | EmployeesTest, attendance and per-module integration | PARTIALLY_VERIFIED | Execute role/action matrix on isolated schema; determine data scope separately |
| SEC-D02 | Parent context and protected files | ContractManagementTest / EmployeeDecisionsTest | VERIFIED fixture paths | Validate real protected storage and approved role/organization conditions |
| SEC-E01 | Malformed scalar fields, preserving 0/no password projection, bound read queries | AdministrativeRolesTest | VERIFIED synthetic | Repeat test API clients against deployed error and cache policy |
| SEC-E02 | XSS and safe client labels | Phase 16.3, safe .text() / GridCommon / SweetAlert2 / PNotify review | PARTIALLY_VERIFIED | Run browser fixture for any future sink/UI change; no live user labels |
| SEC-E03 | CSRF, writing HTTP verbs, field allowlist and rollback | AttendancesTest, WorkdaysTest, DemoCategoriesControllerTest, EmployeeDecisionsTest | VERIFIED covered fixtures | Confirm complete MySQL grants and versioned writers before integration |
| SEC-F01 | CreateAdmin error structure and transaction/no mutation | AdministrativeRolesTest | VERIFIED synthetic | Secure prompt and platform session policy remain separate approvals |
| SEC-F02 | Deployment headers, webroot, advisory scan and secrets | Production checklist | BLOCKED deployment / NOT_VERIFIED advisory sweep | Use approved vhost and up-to-date advisories. No public active probe or real credentials |
| SEC-H01 | Workday/Attendance permission and guards | WorkdaysTest / AttendancesTest | VERIFIED fixtures | No production calculation. Use approved seed/fixtures at 16.6 and retain replace gates |

[Report](security-regression-report.md) · [Full action matrix](../migration/permission-coverage-matrix.md).
