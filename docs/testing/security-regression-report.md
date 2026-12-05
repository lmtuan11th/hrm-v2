# Phase 16.5 — Security regression report

| Chỉ số | Trước Phase 16.5 | Sau Phase 16.5 |
| --- | --- | --- |
| Total tests | 238 | 248 |
| Passed | 238 | 248 |
| Assertions | 2.874 | 2.919 |
| Failed | 0 | 0 |
| Errors | 0 | 0 |
| Skipped | 0 | 0 |

So sánh baseline đã chạy Phase 16.4 với suite hiện tại. PHP 8.2.12, PHPUnit 10.5.66. Final run 23,65 giây. 10 ca thêm trong AdministrativeRolesTest. Kiểm login hợp lệ/sai, inactive/missing session identity, logout POST + CSRF, filters, projection và CLI persistence failure. Regression khác gồm permissions precedence, direct denied requests, attachment guards, patch whitelist, rollback và Attendance.

Test bootstrap không nạp app_local/.env hoặc đăng ký datasources. PDO MySQL có mặt chỉ cho compile/mock tests đã rà. Mọi fixture ghi dùng SQLite :memory:, mock, hoặc file synthetic trong fixture sandbox. Không có MySQL/MariaDB/SQL Server kết nối, không thực thi scheduler hoặc tính công thật. Browser mới NOT_TESTED vì không đổi frontend. Một lỗi mock alias Users ở lượt tạo fixture đã được sửa trước kết quả cuối.

| Chốt kiểm | Trạng thái |
| --- | --- |
| PHP lint 4 file đổi | 4/4 PASS |
| Git diff --check | PASS |
| JS syntax và browser mới | Không có file JS đổi. NOT_TESTED browser mới |
| Login/grants/role/CSRF live | BLOCKED do chưa xác minh web test an toàn và datasource MySQL |
| Cookie timeout/regeneration qua browser | NOT_TESTED runtime · kiểm source |
| Credential/PII, ACL thật và live storage | NOT_TESTED runtime |
| Advisory scan toàn lockfile | NOT_VERIFIED, Composer không kết nối advisory endpoint |

[Baseline 16.4](database-integrity-audit-report.md) · [Kế hoạch](security-regression-test-plan.md) · [Findings](security-audit-findings.md).
