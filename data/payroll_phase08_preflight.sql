-- Chỉ đọc. Kiểm tra cấu trúc và trạng thái trước khi triển khai.
SELECT DATABASE() AS current_schema;
SELECT TABLE_NAME, ENGINE
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN ('employees', 'payrolls', 'payroll_details', 'payroll_detail_items',
                     'payroll_action_logs', 'payroll_bonuses', 'permissions');
SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND (TABLE_NAME = 'payroll_action_logs'
       OR (TABLE_NAME = 'payrolls' AND COLUMN_NAME IN ('id', 'employee_id', 'work_history_id', 'status',
                                                        'payroll_month', 'description', 'is_deleted'))
       OR (TABLE_NAME = 'payroll_detail_items' AND COLUMN_NAME LIKE '%snapshot'))
ORDER BY TABLE_NAME, ORDINAL_POSITION;
SELECT status, COUNT(*) AS total FROM payrolls WHERE is_deleted = 0 GROUP BY status;
SELECT status, COUNT(*) AS total FROM payroll_bonuses WHERE is_deleted = 0 GROUP BY status;
SELECT COUNT(*) AS duplicate_employee_months
FROM (
    SELECT employee_id, YEAR(payroll_month), MONTH(payroll_month)
    FROM payrolls WHERE is_deleted = 0
    GROUP BY employee_id, YEAR(payroll_month), MONTH(payroll_month)
    HAVING COUNT(*) > 1
) AS duplicates;
SELECT code, COUNT(*) AS total FROM permissions WHERE code LIKE 'payrolls.%' GROUP BY code;
