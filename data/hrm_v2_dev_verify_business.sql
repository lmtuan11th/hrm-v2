-- Chỉ đọc sau khi áp dụng hrm_v1_business_schema.sql. Đúng schema đích hrm_v2_dev.
-- Các kiểm tra liên kết và dữ liệu trả số đếm, không xuất hồ sơ hay danh tính.

SELECT TABLE_TYPE, COUNT(*) AS object_count
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = 'hrm_v2_dev'
GROUP BY TABLE_TYPE;

SELECT COUNT(*) AS installed_business_tables, 72 - COUNT(*) AS missing_business_tables
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = 'hrm_v2_dev'
    AND TABLE_TYPE = 'BASE TABLE'
    AND TABLE_NAME IN (
        'app_contract_types', 'appendix_contracts', 'att_grade_types', 'att_grades', 'attendance_items',
        'attendance_logs', 'attendances', 'banks', 'business_trip_costs', 'business_trip_employees',
        'business_trips', 'candidates', 'companies', 'contract_types', 'contracts',
        'cost_centers', 'countries', 'discipline_types', 'disciplines', 'districts',
        'document_requests', 'documents', 'duty_credit_rules', 'duty_daily_adjustments', 'duty_policies',
        'duty_rests', 'duty_types', 'educations', 'employee_bank_accounts', 'employee_certificates',
        'employee_document_requests', 'employee_duties', 'employee_groups', 'employee_levels', 'employee_qualifications',
        'employee_types', 'employees', 'ethnics', 'fault_types', 'graduations',
        'holidays', 'job_titles', 'labor_forms', 'labor_types', 'leave_days',
        'leave_types', 'locations', 'maternities', 'nationalities', 'org_rosters',
        'org_structures', 'overtime_types', 'overtimes', 'payroll_groups', 'payroll_tables',
        'positions', 'pregnancies', 'processes', 'provinces', 'reason_resigns',
        'regions', 'religions', 'reward_types', 'rewards', 'rosters',
        'salary_rank_details', 'salary_ranks', 'shift_overtimes', 'shifts', 'wards',
        'work_histories', 'workdays'
    );

SELECT TABLE_NAME, ENGINE, TABLE_COLLATION, ROW_FORMAT
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = 'hrm_v2_dev'
    AND TABLE_NAME NOT IN ('users', 'roles', 'permissions', 'user_roles', 'role_permissions', 'user_permissions',
        'demo_categories', 'sessions', 'i18n')
ORDER BY TABLE_NAME;

SELECT TABLE_NAME, COLUMN_NAME, ORDINAL_POSITION, COLUMN_TYPE, IS_NULLABLE,
    COLUMN_DEFAULT, EXTRA, CHARACTER_SET_NAME, COLLATION_NAME
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = 'hrm_v2_dev'
    AND TABLE_NAME NOT IN ('users', 'roles', 'permissions', 'user_roles', 'role_permissions', 'user_permissions',
        'demo_categories', 'sessions', 'i18n')
ORDER BY TABLE_NAME, ORDINAL_POSITION;

SELECT TABLE_NAME, INDEX_NAME, NON_UNIQUE, SEQ_IN_INDEX, COLUMN_NAME, SUB_PART, COLLATION, INDEX_TYPE
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = 'hrm_v2_dev'
    AND TABLE_NAME NOT IN ('users', 'roles', 'permissions', 'user_roles', 'role_permissions', 'user_permissions',
        'demo_categories', 'sessions', 'i18n')
ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX;

SELECT TABLE_NAME, CONSTRAINT_NAME, CONSTRAINT_TYPE
FROM information_schema.TABLE_CONSTRAINTS
WHERE TABLE_SCHEMA = 'hrm_v2_dev' AND CONSTRAINT_TYPE = 'FOREIGN KEY'
    AND TABLE_NAME NOT IN ('user_roles', 'role_permissions', 'user_permissions')
ORDER BY TABLE_NAME, CONSTRAINT_NAME;

-- Đối soát tham chiếu logic. Các giá trị NULL và 0 cần review riêng theo nghiệp vụ.
SELECT 'workdays_employee_orphan' AS check_name, COUNT(*) AS issue_count
FROM hrm_v2_dev.workdays AS w
LEFT JOIN hrm_v2_dev.employees AS e ON e.id = w.employee_id
WHERE w.employee_id > 0 AND e.id IS NULL
UNION ALL
SELECT 'attendance_items_header_orphan', COUNT(*)
FROM hrm_v2_dev.attendance_items AS i
LEFT JOIN hrm_v2_dev.attendances AS a ON a.id = i.attendance_id
WHERE i.attendance_id > 0 AND a.id IS NULL
UNION ALL
SELECT 'appendix_contract_parent_orphan', COUNT(*)
FROM hrm_v2_dev.appendix_contracts AS x
LEFT JOIN hrm_v2_dev.contracts AS c ON c.id = x.contract_id
WHERE x.contract_id > 0 AND c.id IS NULL
UNION ALL
SELECT 'duty_rest_source_orphan', COUNT(*)
FROM hrm_v2_dev.duty_rests AS r
LEFT JOIN hrm_v2_dev.employee_duties AS d ON d.id = r.employee_duty_id
WHERE r.employee_duty_id > 0 AND d.id IS NULL
UNION ALL
SELECT 'duty_adjustment_source_orphan', COUNT(*)
FROM hrm_v2_dev.duty_daily_adjustments AS a
LEFT JOIN hrm_v2_dev.duty_rests AS r ON r.id = a.duty_rest_id
WHERE a.duty_rest_id > 0 AND r.id IS NULL
UNION ALL
SELECT 'organization_company_orphan', COUNT(*)
FROM hrm_v2_dev.org_structures AS o
LEFT JOIN hrm_v2_dev.companies AS c ON c.id = o.company_id
WHERE o.company_id > 0 AND c.id IS NULL;

-- Các kiểm tra ứng dụng phục vụ review, không xác lập ràng buộc schema.
SELECT 'duplicate_visible_contract_numbers' AS check_name, COUNT(*) AS issue_count
FROM (
    SELECT contract_no
    FROM hrm_v2_dev.contracts
    WHERE is_deleted = 0 AND NULLIF(TRIM(contract_no), '') IS NOT NULL
    GROUP BY contract_no
    HAVING COUNT(*) > 1
) AS duplicates
UNION ALL
SELECT 'ethnics_required_text_blank', COUNT(*)
FROM hrm_v2_dev.ethnics
WHERE NULLIF(TRIM(code), '') IS NULL OR NULLIF(TRIM(name), '') IS NULL
UNION ALL
SELECT 'contract_dates_out_of_order', COUNT(*)
FROM hrm_v2_dev.contracts
WHERE date_start IS NOT NULL AND date_end IS NOT NULL AND date_end < date_start
UNION ALL
SELECT 'duty_rest_unknown_status', COUNT(*)
FROM hrm_v2_dev.duty_rests
WHERE status NOT IN ('Draft', 'Pending', 'Approved', 'Rejected', 'Cancelled');
