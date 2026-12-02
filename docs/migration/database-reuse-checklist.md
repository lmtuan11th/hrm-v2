# Phase 3.4 — Checklist tích hợp database hrm

Dùng tài khoản DB chỉ đọc trên XAMPP local đã xác nhận. Kết quả hiện tại **NEEDS_RUNTIME_VERIFICATION**. Datasource hiệu lực của V2 chọn `hrm` nhưng host không phải loopback tại thời điểm review, nên chưa có kết nối hoặc truy vấn server. Dùng [guard datasource](../setup/installation.md#kiểm-tra-kết-nối-ứng-dụng) trước khi chạy bên dưới. [Quyết định reuse](database-reuse-decision.md)

| Mốc | Việc kiểm và điều kiện qua |
| --- | --- |
| 1. Đích | Xác nhận TCP loopback và port XAMPP bằng cấu hình và người vận hành. Cùng server đã xác nhận, mặc định schema `hrm`, có quyền đọc metadata. Dừng nếu endpoint/driver/schema khác. |
| 2. Schema | So Core và 72 bảng nghiệp vụ với snapshot, ghi điểm khác biệt. Kiểm kiểu, PK/index/unique, FK, mặc định, nullable, collation, SQL mode và timezone. Số bảng chỉ dùng đối chiếu, không buộc dữ liệu thật giống số seed fresh. |
| 3. Tài khoản và quyền | Kiểm ADMIN active, mã hiện có và các grant bắt buộc. Kiểm 0/1 và orphan. Dùng test account do người sở hữu thực hiện đăng nhập trên local đã duyệt và quyền DB chỉ đọc. |
| 4. PHP và UI | Kiểm login/logout, session độc lập, user khóa, role inactive, override và 403. Tránh mở Demo khi chưa có bảng hoặc code. Kiểm URL trực tiếp Demo trên test DB. |
| 5. CRUD và concurrency | Dùng datasource `hrm_v2_test` hoặc bản sao độc lập được duyệt. Ghi thử Core, kiểm quyền delegation, audit, quan hệ nhân viên, rollback, race và bảo toàn các grant hiện có. |
| 6. Điều kiện mở ghi | Xác nhận backup/restore, chốt bên ghi cho từng luồng, kết quả Workday/Attendance và các điều kiện scheduler. Duyệt riêng code/SQL patch và lịch cutover. |

## Metadata

Các đoạn SQL do người vận hành chạy sau guard trên đúng local đã chọn `hrm`. Tên các bảng ngoài Core đối chiếu theo [inventory](database-table-inventory.md). Lưu số đếm và chênh lệch cấu trúc, hạn chế metadata vận hành chia sẻ ngoài dự án.

```sql
SELECT DATABASE() AS schema_name, VERSION() AS version, @@port AS port,
       @@session.sql_mode AS sql_mode, @@session.time_zone AS time_zone;

SELECT TABLE_NAME, ENGINE, TABLE_COLLATION
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = 'hrm' AND TABLE_TYPE = 'BASE TABLE'
ORDER BY TABLE_NAME;

SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, EXTRA, COLLATION_NAME
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = 'hrm'
  AND TABLE_NAME IN ('users','roles','permissions','user_roles','role_permissions','user_permissions')
ORDER BY TABLE_NAME, ORDINAL_POSITION;

SELECT TABLE_NAME, INDEX_NAME, NON_UNIQUE, SEQ_IN_INDEX, COLUMN_NAME
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = 'hrm'
  AND TABLE_NAME IN ('users','roles','permissions','user_roles','role_permissions','user_permissions')
ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX;

SELECT TABLE_NAME, CONSTRAINT_NAME, REFERENCED_TABLE_NAME, UPDATE_RULE, DELETE_RULE
FROM information_schema.REFERENTIAL_CONSTRAINTS
WHERE CONSTRAINT_SCHEMA = 'hrm'
  AND TABLE_NAME IN ('users','roles','permissions','user_roles','role_permissions','user_permissions');
```

## Quyền thực tế

Đối chiếu code theo chính tả và collation, sau đó kiểm semantics theo Policy. Đối với Demo, kiểm thêm `demo_categories` trong metadata. Chỉ chia sẻ mã và số đếm.

```sql
SELECT required.code,
       CASE WHEN p.id IS NULL THEN 'missing'
            WHEN BINARY p.code <> BINARY required.code THEN 'case_or_spelling'
            ELSE 'present' END AS status
FROM (
    SELECT 'users.view' AS code UNION ALL SELECT 'users.create' UNION ALL
    SELECT 'users.edit' UNION ALL SELECT 'users.change_status' UNION ALL
    SELECT 'users.reset_password' UNION ALL SELECT 'roles.view' UNION ALL
    SELECT 'roles.create' UNION ALL SELECT 'roles.update' UNION ALL
    SELECT 'roles.delete' UNION ALL SELECT 'permissions.view' UNION ALL
    SELECT 'permissions.assign' UNION ALL SELECT 'ethnics.view' UNION ALL
    SELECT 'ethnics.create' UNION ALL SELECT 'ethnics.edit' UNION ALL
    SELECT 'ethnics.delete' UNION ALL SELECT 'demo_categories.view' UNION ALL
    SELECT 'demo_categories.create' UNION ALL SELECT 'demo_categories.edit' UNION ALL
    SELECT 'demo_categories.delete'
) AS required
LEFT JOIN hrm.permissions AS p ON p.code = required.code
ORDER BY required.code;

SELECT
    (SELECT COUNT(*) FROM hrm.roles WHERE code = 'ADMIN' AND is_active = 1) AS admin_roles,
    (SELECT COUNT(*) FROM hrm.roles WHERE BINARY code = 'ADMIN' AND is_active = 1) AS exact_admin_roles,
    (SELECT COUNT(*) FROM hrm.user_roles AS ur
     JOIN hrm.roles AS r ON r.id = ur.role_id
     JOIN hrm.users AS u ON u.id = ur.user_id
     WHERE r.code = 'ADMIN' AND r.is_active = 1 AND u.is_active = 1) AS active_members;

SELECT p.code
FROM hrm.role_permissions AS rp
JOIN hrm.roles AS r ON r.id = rp.role_id
JOIN hrm.permissions AS p ON p.id = rp.permission_id
WHERE r.code = 'ADMIN' AND r.is_active = 1
  AND p.code IN ('roles.view','roles.update','permissions.view','permissions.assign')
ORDER BY p.code;
```

## Tài khoản và toàn vẹn liên kết

Chạy sau khi metadata xác nhận tên cột. Dấu hiệu theo prefix nhận diện họ hash, không chứng minh mật khẩu xác thực được. Kết quả tổng hợp không xuất username, email, ID cá nhân hoặc hash. Kiểm mẫu bằng tài khoản do chủ tài khoản sử dụng.

```sql
SELECT CASE
         WHEN password IS NULL OR password = '' THEN 'empty'
         WHEN LEFT(password, 4) IN ('$2y$', '$2a$', '$2b$') THEN 'bcrypt'
         WHEN LEFT(password, 10) = '$argon2id$' THEN 'argon2id'
         WHEN LEFT(password, 9) = '$argon2i$' THEN 'argon2i'
         ELSE 'unknown'
       END AS hash_family, COUNT(*) AS row_count
FROM hrm.users
GROUP BY hash_family;

SELECT 'user_permissions_orphan' AS check_name, COUNT(*) AS issue_count
FROM hrm.user_permissions AS up
LEFT JOIN hrm.users AS u ON u.id = up.user_id
LEFT JOIN hrm.permissions AS p ON p.id = up.permission_id
WHERE u.id IS NULL OR p.id IS NULL
UNION ALL
SELECT 'user_roles_orphan', COUNT(*)
FROM hrm.user_roles AS ur
LEFT JOIN hrm.users AS u ON u.id = ur.user_id
LEFT JOIN hrm.roles AS r ON r.id = ur.role_id
WHERE u.id IS NULL OR r.id IS NULL
UNION ALL
SELECT 'role_permissions_orphan', COUNT(*)
FROM hrm.role_permissions AS rp
LEFT JOIN hrm.roles AS r ON r.id = rp.role_id
LEFT JOIN hrm.permissions AS p ON p.id = rp.permission_id
WHERE r.id IS NULL OR p.id IS NULL
UNION ALL
SELECT 'override_outside_0_1', COUNT(*)
FROM hrm.user_permissions WHERE is_allowed IS NULL OR is_allowed NOT IN (0,1)
UNION ALL
SELECT 'account_id_outside_signed_int', COUNT(*)
FROM hrm.users WHERE id > 2147483647
UNION ALL
SELECT 'permission_id_outside_signed_int', COUNT(*)
FROM hrm.permissions WHERE id > 2147483647
UNION ALL
SELECT 'employee_link_zero', COUNT(*) FROM hrm.users WHERE employee_id = 0
UNION ALL
SELECT 'employee_link_orphan', COUNT(*)
FROM hrm.users AS u LEFT JOIN hrm.employees AS e ON e.id = u.employee_id
WHERE u.employee_id > 0 AND e.id IS NULL
UNION ALL
SELECT 'linked_employee_soft_deleted', COUNT(*)
FROM hrm.users AS u JOIN hrm.employees AS e ON e.id = u.employee_id
WHERE e.is_deleted = 1;
```

Dải INT là kiểm ảnh hưởng đến ghi override, không phải tiêu chí đọc của mọi tài khoản. Nếu có bất thường, ghi bằng chứng và yêu cầu quyết định. Kiểm duplicate theo group/count và PK runtime khi schema thực tế khác dump. Kiểm thử nghiệp vụ ghi trên [datasource độc lập](../setup/database-setup.md#backup-và-môi-trường-test) trước đề xuất thay đổi. [Review Core](system-core-compatibility-review.md)
