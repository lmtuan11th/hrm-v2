-- Chỉ đọc. Đối chiếu schema đích trên Navicat trước khi duyệt bất kỳ DDL nào.
SELECT DATABASE() AS schema_name, VERSION() AS server_version;

SELECT TABLE_NAME, ENGINE, TABLE_COLLATION
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN (
      'payroll_policies', 'payroll_dependents', 'payroll_employee_profiles', 'payroll_period_confirmations',
      'payrolls', 'payroll_details', 'payroll_detail_items', 'payroll_formulas', 'payroll_groups',
      'insurance_salaries', 'employee_unusual_allowances', 'unusual_allowances', 'usual_allowances',
      'employees', 'work_histories', 'contracts', 'contract_types', 'currencies', 'permissions'
  )
ORDER BY TABLE_NAME;

SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN (
      'payroll_policies', 'payroll_dependents', 'payroll_employee_profiles', 'payroll_period_confirmations',
      'payroll_detail_items', 'insurance_salaries', 'employee_unusual_allowances', 'unusual_allowances',
      'usual_allowances', 'contracts', 'contract_types'
  )
ORDER BY TABLE_NAME, ORDINAL_POSITION;

SELECT COUNT(*) AS existing_snapshot_fields
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'payroll_detail_items'
  AND COLUMN_NAME IN (
      'formula_name_snapshot', 'formula_type_snapshot', 'formula_snapshot', 'order_no_snapshot', 'inputs_snapshot'
  );

SELECT module, code
FROM permissions
WHERE module IN ('payroll_policies', 'payroll_dependents', 'payroll_employee_profiles', 'payroll_period_confirmations')
ORDER BY code;
