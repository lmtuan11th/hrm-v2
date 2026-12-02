-- Đối soát chỉ đọc sau khi áp dụng System Core và seed Starter.
-- Các truy vấn dữ liệu chỉ trả số đếm. Không trả dòng tài khoản hoặc mật khẩu.
SELECT SCHEMA_NAME, DEFAULT_CHARACTER_SET_NAME, DEFAULT_COLLATION_NAME
FROM information_schema.SCHEMATA
WHERE SCHEMA_NAME = 'hrm_v2_dev';

SELECT TABLE_NAME, ENGINE, TABLE_COLLATION
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = 'hrm_v2_dev'
    AND TABLE_TYPE = 'BASE TABLE'
    AND TABLE_NAME IN ('users', 'roles', 'permissions', 'user_roles', 'role_permissions', 'user_permissions')
ORDER BY TABLE_NAME;

SELECT TABLE_NAME, COLUMN_NAME, ORDINAL_POSITION, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT,
    COLLATION_NAME, EXTRA
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = 'hrm_v2_dev'
    AND TABLE_NAME IN ('users', 'roles', 'permissions', 'user_roles', 'role_permissions', 'user_permissions')
ORDER BY TABLE_NAME, ORDINAL_POSITION;

SELECT TABLE_NAME, INDEX_NAME, NON_UNIQUE, SEQ_IN_INDEX, COLUMN_NAME, SUB_PART, INDEX_TYPE
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = 'hrm_v2_dev'
    AND TABLE_NAME IN ('users', 'roles', 'permissions', 'user_roles', 'role_permissions', 'user_permissions')
ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX;

SELECT k.TABLE_NAME, k.CONSTRAINT_NAME, k.ORDINAL_POSITION, k.COLUMN_NAME,
    k.REFERENCED_TABLE_SCHEMA, k.REFERENCED_TABLE_NAME, k.REFERENCED_COLUMN_NAME,
    r.UPDATE_RULE, r.DELETE_RULE
FROM information_schema.KEY_COLUMN_USAGE AS k
INNER JOIN information_schema.REFERENTIAL_CONSTRAINTS AS r
    ON r.CONSTRAINT_SCHEMA = k.CONSTRAINT_SCHEMA
    AND r.TABLE_NAME = k.TABLE_NAME
    AND r.CONSTRAINT_NAME = k.CONSTRAINT_NAME
WHERE k.TABLE_SCHEMA = 'hrm_v2_dev'
    AND k.TABLE_NAME IN ('user_roles', 'role_permissions', 'user_permissions')
    AND k.REFERENCED_TABLE_NAME IS NOT NULL
ORDER BY k.TABLE_NAME, k.CONSTRAINT_NAME, k.ORDINAL_POSITION;

SELECT COUNT(*) AS active_admin_roles
FROM `hrm_v2_dev`.roles
WHERE code = 'ADMIN' AND is_active = 1;

-- Trước khi tạo Admin, kỳ vọng lần lượt 0, 1, 11, 0, 4, 0 ở bộ mặc định.
SELECT 'users' AS table_name, COUNT(*) AS row_count FROM `hrm_v2_dev`.users
UNION ALL
SELECT 'roles', COUNT(*) FROM `hrm_v2_dev`.roles
UNION ALL
SELECT 'permissions', COUNT(*) FROM `hrm_v2_dev`.permissions
UNION ALL
SELECT 'user_roles', COUNT(*) FROM `hrm_v2_dev`.user_roles
UNION ALL
SELECT 'role_permissions', COUNT(*) FROM `hrm_v2_dev`.role_permissions
UNION ALL
SELECT 'user_permissions', COUNT(*) FROM `hrm_v2_dev`.user_permissions;

SELECT COUNT(*) AS active_admin_members
FROM `hrm_v2_dev`.user_roles AS ur
INNER JOIN `hrm_v2_dev`.users AS u ON u.id = ur.user_id
INNER JOIN `hrm_v2_dev`.roles AS r ON r.id = ur.role_id
WHERE r.code = 'ADMIN' AND r.is_active = 1 AND u.is_active = 1;

SELECT code
FROM `hrm_v2_dev`.permissions
WHERE module IN ('users', 'roles', 'permissions', 'demo_categories', 'ethnics')
ORDER BY code;

SELECT COUNT(*) AS starter_permission_codes
FROM `hrm_v2_dev`.permissions
WHERE code IN (
    'users.view', 'users.create', 'users.edit', 'users.change_status', 'users.reset_password',
    'roles.view', 'roles.create', 'roles.update', 'roles.delete',
    'permissions.view', 'permissions.assign'
);

SELECT COUNT(*) AS protected_admin_grants
FROM `hrm_v2_dev`.role_permissions AS rp
INNER JOIN `hrm_v2_dev`.roles AS r ON r.id = rp.role_id
INNER JOIN `hrm_v2_dev`.permissions AS p ON p.id = rp.permission_id
WHERE r.code = 'ADMIN' AND r.is_active = 1
    AND p.code IN ('roles.view', 'roles.update', 'permissions.view', 'permissions.assign');

SELECT 'user_roles' AS junction_table, COUNT(*) AS orphan_rows
FROM `hrm_v2_dev`.user_roles AS ur
LEFT JOIN `hrm_v2_dev`.users AS u ON u.id = ur.user_id
LEFT JOIN `hrm_v2_dev`.roles AS r ON r.id = ur.role_id
WHERE u.id IS NULL OR r.id IS NULL
UNION ALL
SELECT 'role_permissions', COUNT(*)
FROM `hrm_v2_dev`.role_permissions AS rp
LEFT JOIN `hrm_v2_dev`.roles AS r ON r.id = rp.role_id
LEFT JOIN `hrm_v2_dev`.permissions AS p ON p.id = rp.permission_id
WHERE r.id IS NULL OR p.id IS NULL
UNION ALL
SELECT 'user_permissions', COUNT(*)
FROM `hrm_v2_dev`.user_permissions AS up
LEFT JOIN `hrm_v2_dev`.users AS u ON u.id = up.user_id
LEFT JOIN `hrm_v2_dev`.permissions AS p ON p.id = up.permission_id
WHERE u.id IS NULL OR p.id IS NULL;

SELECT COUNT(*) AS invalid_user_permission_overrides
FROM `hrm_v2_dev`.user_permissions
WHERE is_allowed IS NULL OR is_allowed NOT IN (0, 1);
