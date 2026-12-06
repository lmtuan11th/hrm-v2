# HRM V2 — Kiến trúc database

Rà soát 2026-12-06 tại `2ffa674`. Mô tả schema tham chiếu, cách ly test và quy ước đọc/ghi. Kiến trúc được xác nhận là **EXISTING_DATABASE_REUSE**. V1 và V2 cùng dùng database `hrm`. Hai ứng dụng có instance và cấu hình phiên riêng. [Quyết định 02/12/2026](../migration/database-reuse-decision.md) · [Shared database](../business/shared-database-compatibility.md)

| Nguồn | Evidence và phạm vi |
| --- | --- |
| Schema local | `data/reference/hrm.sql` tồn tại và bị Git ignore. Snapshot 78 bảng InnoDB/utf8mb4, 78 PK gồm 3 ghép, 75 cột AUTO_INCREMENT, 17 unique ngoài PK, 251 index thường, 4 FK vật lý ở hai bảng nối Core. `user_permissions` collation utf8mb4_0900_ai_ci, các bảng còn lại utf8mb4_unicode_ci theo snapshot. [DDL evidence](../migration/database-schema-evidence.md) |
| Runtime | App cấu hình MySQL driver. Probe CLI Phase 16.9 ghi default `hrm`, non-loopback, cổng 3306. Engine/version, privileges, actual schema và charset của đích chưa kiểm ở Phase 16.10. [Regression preflight](../testing/final-regression-report.md) |
| Test | PHPUnit bootstrap độc lập dùng SQLite in-memory hoặc mock. MySQL cần `hrm_v2_test` hoặc target cô lập được duyệt, kiểm effective host/port, driver, DSN và database trước dùng. Alias test local ở 16.9 chưa cấu hình. [Bootstrap](../../tests/bootstrap.php) |
| SQL Server | Integration cho ingress log máy công. Source PHP và config đã khảo sát chưa xác minh alias/importer thật. Cursor, key nguồn, thẻ/thiết bị, ownership và replay BLOCKED. [Data integration](../business/attendance-data-integration.md) |

## Hợp đồng dữ liệu

- Table/column snake_case, Model theo CakePHP. Dùng Table mapping và physical PK đã kiểm. Association ORM hoặc điều kiện repository có thể là quan hệ logic. Chỉ tham chiếu constraint/index đã có bằng chứng. `currencies` và một số patch theo phase có DDL riêng, xác minh metadata đích trước giả định có bảng/quyền. [Schema matrix](../migration/database-schema-compatibility-matrix.md) · [Relationships](../migration/database-relationship-inventory.md)
- Đọc NULL/default theo bảng và consumer. Nhiều bảng có audit actor chuỗi, một số dùng ID numeric. Soft delete có thể dùng cờ nullable, active 0/NULL hoặc finder khác. Lịch sử, ngày hiệu lực, ID đã lưu và quy tắc duplicate/archive cần giữ theo nghiệp vụ. Dùng allowlist và Table validation/rules. [Field mapping](../migration/database-field-mapping-matrix.md) · [Data dictionary](../database/data-dictionary.md)
- Giữ DATE, TIME, DATETIME, timezone/cutoff, decimal scale và precision theo schema. Hợp đồng có amount dạng chuỗi và ID currency riêng từng khoản. Lưu hoặc đối soát kiểu MySQL cần round trip riêng. [Currency](../migration/contract-field-mapping.md) · [Attendance rounding](../business/attendance-rounding-rules.md)
- Ứng dụng không chạy DDL/patch/seed Fresh vào `hrm`. DBA và chủ nghiệp vụ duyệt scope, backup, ảnh hưởng, rollback và từng change. Audit SQL chỉ đọc trên đích đã xác nhận. Kết quả duplicate/orphan runtime còn UNKNOWN. [Read-only audit](../../data/audit/README.md) · [Duplicate/orphan](../testing/database-duplicate-orphan-report.md) · [Remediation](../migration/database-remediation-proposals.md) · [Index proposals](../migration/database-index-proposals.md)

Đối với công, Workdays/Attendances phải được bảo vệ theo kỳ và quyền, một writer theo lịch đã duyệt. SQL patches, production writes và concurrency engine giữ trạng thái release gate. [Attendance KB](../business/attendance-knowledge-base.md) · [Gates](../migration/release-readiness-matrix.md)
