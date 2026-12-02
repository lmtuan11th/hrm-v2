-- Tùy chọn. Chỉ đọc sau khi cài DemoCategories và đăng ký quyền Demo.
SELECT COUNT(*) AS demo_permission_codes
FROM `hrm_v2_dev`.permissions
WHERE code IN ('demo_categories.view', 'demo_categories.create', 'demo_categories.edit', 'demo_categories.delete');

SELECT COUNT(*) AS demo_category_rows
FROM `hrm_v2_dev`.demo_categories;

SELECT 'duplicate_demo_codes' AS check_name, COUNT(*) AS issue_count
FROM (
    SELECT code FROM `hrm_v2_dev`.demo_categories GROUP BY code HAVING COUNT(*) > 1
) AS duplicates
UNION ALL
SELECT 'invalid_demo_fields', COUNT(*)
FROM `hrm_v2_dev`.demo_categories
WHERE NULLIF(TRIM(code), '') IS NULL OR NULLIF(TRIM(name), '') IS NULL
    OR is_active IS NULL OR is_active NOT IN (0, 1)
    OR is_deleted IS NULL OR is_deleted NOT IN (0, 1)
    OR created IS NULL
    OR LEFT(CAST(created AS CHAR), 10) REGEXP '^(0000-|[0-9]{4}-00-|[0-9]{4}-[0-9]{2}-00$)'
    OR LEFT(CAST(modified AS CHAR), 10) REGEXP '^(0000-|[0-9]{4}-00-|[0-9]{4}-[0-9]{2}-00$)'
UNION ALL
SELECT 'demo_missing_audit_accounts', COUNT(*)
FROM `hrm_v2_dev`.demo_categories AS d
LEFT JOIN `hrm_v2_dev`.users AS creator ON creator.id = d.created_by
LEFT JOIN `hrm_v2_dev`.users AS modifier ON modifier.id = d.modified_by
WHERE creator.id IS NULL OR modifier.id IS NULL;
