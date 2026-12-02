-- Chỉ đọc sau DDL/seed Core. Mỗi kết quả là nhãn và số dòng/nhóm bất thường.
-- Chạy khi hrm_v2_dev_verify_core.sql đã xác nhận đủ bảng/cột. Mọi kết quả kỳ vọng bằng 0.
SELECT 'duplicate_usernames' AS check_name, COUNT(*) AS issue_count
FROM (
    SELECT username FROM `hrm_v2_dev`.users GROUP BY username HAVING COUNT(*) > 1
) AS duplicates
UNION ALL
SELECT 'duplicate_non_null_emails', COUNT(*)
FROM (
    SELECT email FROM `hrm_v2_dev`.users WHERE email IS NOT NULL GROUP BY email HAVING COUNT(*) > 1
) AS duplicates
UNION ALL
SELECT 'duplicate_role_codes', COUNT(*)
FROM (
    SELECT code FROM `hrm_v2_dev`.roles GROUP BY code HAVING COUNT(*) > 1
) AS duplicates
UNION ALL
SELECT 'duplicate_permission_codes', COUNT(*)
FROM (
    SELECT code FROM `hrm_v2_dev`.permissions GROUP BY code HAVING COUNT(*) > 1
) AS duplicates
UNION ALL
SELECT 'duplicate_user_role_pairs', COUNT(*)
FROM (
    SELECT user_id, role_id FROM `hrm_v2_dev`.user_roles GROUP BY user_id, role_id HAVING COUNT(*) > 1
) AS duplicates
UNION ALL
SELECT 'duplicate_role_permission_pairs', COUNT(*)
FROM (
    SELECT role_id, permission_id FROM `hrm_v2_dev`.role_permissions
    GROUP BY role_id, permission_id HAVING COUNT(*) > 1
) AS duplicates
UNION ALL
SELECT 'duplicate_user_permission_pairs', COUNT(*)
FROM (
    SELECT user_id, permission_id FROM `hrm_v2_dev`.user_permissions
    GROUP BY user_id, permission_id HAVING COUNT(*) > 1
) AS duplicates;

SELECT 'invalid_user_active_flags' AS check_name, COUNT(*) AS issue_count
FROM `hrm_v2_dev`.users WHERE is_active IS NULL OR is_active NOT IN (0, 1)
UNION ALL
SELECT 'invalid_role_active_flags', COUNT(*)
FROM `hrm_v2_dev`.roles WHERE is_active IS NULL OR is_active NOT IN (0, 1)
UNION ALL
SELECT 'missing_required_user_fields', COUNT(*)
FROM `hrm_v2_dev`.users
WHERE NULLIF(TRIM(username), '') IS NULL OR NULLIF(TRIM(full_name), '') IS NULL
    OR NULLIF(TRIM(password), '') IS NULL
UNION ALL
SELECT 'missing_required_role_fields', COUNT(*)
FROM `hrm_v2_dev`.roles WHERE NULLIF(TRIM(code), '') IS NULL OR NULLIF(TRIM(name), '') IS NULL
UNION ALL
SELECT 'missing_required_permission_fields', COUNT(*)
FROM `hrm_v2_dev`.permissions
WHERE NULLIF(TRIM(code), '') IS NULL OR NULLIF(TRIM(name), '') IS NULL OR NULLIF(TRIM(module), '') IS NULL;

-- Phát hiện ngày có năm/tháng/ngày 0 trong dữ liệu có thể đến từ SQL mode cũ.
-- Các mốc NULL được phép theo DDL. Đối chiếu SQL mode nếu có kết quả khác 0.
SELECT 'zero_date_parts_users' AS check_name, COUNT(*) AS issue_count
FROM `hrm_v2_dev`.users
WHERE LEFT(CAST(created AS CHAR), 10) REGEXP '^(0000-|[0-9]{4}-00-|[0-9]{4}-[0-9]{2}-00$)'
    OR LEFT(CAST(modified AS CHAR), 10) REGEXP '^(0000-|[0-9]{4}-00-|[0-9]{4}-[0-9]{2}-00$)'
    OR LEFT(CAST(last_login AS CHAR), 10) REGEXP '^(0000-|[0-9]{4}-00-|[0-9]{4}-[0-9]{2}-00$)'
UNION ALL
SELECT 'zero_date_parts_roles', COUNT(*)
FROM `hrm_v2_dev`.roles
WHERE LEFT(CAST(created AS CHAR), 10) REGEXP '^(0000-|[0-9]{4}-00-|[0-9]{4}-[0-9]{2}-00$)'
    OR LEFT(CAST(modified AS CHAR), 10) REGEXP '^(0000-|[0-9]{4}-00-|[0-9]{4}-[0-9]{2}-00$)'
UNION ALL
SELECT 'zero_date_parts_permissions', COUNT(*)
FROM `hrm_v2_dev`.permissions
WHERE LEFT(CAST(created AS CHAR), 10) REGEXP '^(0000-|[0-9]{4}-00-|[0-9]{4}-[0-9]{2}-00$)'
    OR LEFT(CAST(modified AS CHAR), 10) REGEXP '^(0000-|[0-9]{4}-00-|[0-9]{4}-[0-9]{2}-00$)'
UNION ALL
SELECT 'zero_date_parts_user_roles', COUNT(*)
FROM `hrm_v2_dev`.user_roles
WHERE LEFT(CAST(created AS CHAR), 10) REGEXP '^(0000-|[0-9]{4}-00-|[0-9]{4}-[0-9]{2}-00$)'
UNION ALL
SELECT 'zero_date_parts_role_permissions', COUNT(*)
FROM `hrm_v2_dev`.role_permissions
WHERE LEFT(CAST(created AS CHAR), 10) REGEXP '^(0000-|[0-9]{4}-00-|[0-9]{4}-[0-9]{2}-00$)'
UNION ALL
SELECT 'zero_date_parts_user_permissions', COUNT(*)
FROM `hrm_v2_dev`.user_permissions
WHERE LEFT(CAST(created AS CHAR), 10) REGEXP '^(0000-|[0-9]{4}-00-|[0-9]{4}-[0-9]{2}-00$)'
    OR LEFT(CAST(modified AS CHAR), 10) REGEXP '^(0000-|[0-9]{4}-00-|[0-9]{4}-[0-9]{2}-00$)';
