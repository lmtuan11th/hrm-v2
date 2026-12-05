-- Phase 16.4, reference schema data/reference/hrm.sql. Counts or metadata only.
-- NEEDS_CONTROLLED_EXECUTION. Review each statement on an approved read-only target.
-- Confirm alias, host, DATABASE(), driver/version, grants and expected columns first.
-- Select statements individually. For large tables, use an approved snapshot and narrow slices.
-- No statement in this directory has been executed on the shared runtime database.

-- DI-C064 | contract_types.next_contract_id to contract_types.id
-- Expected: parent_not_found = 0 for valid positive references
-- Source: ContractTypesTable::NextContractTypes (BelongsTo, LEFT), relationship inventory
-- Preconditions: Verify tables and types. Include source history.
-- Cost: One child scan and parent key lookup. Slice large child tables.
-- Interpret: Treat NULL, zero, negatives and archived parents independently.
SELECT
    COUNT(*) AS checked_rows,
    COALESCE(SUM(CASE WHEN s.`next_contract_id` IS NULL THEN 1 ELSE 0 END), 0) AS child_null,
    COALESCE(SUM(CASE WHEN s.`next_contract_id` = 0 THEN 1 ELSE 0 END), 0) AS child_zero,
    COALESCE(SUM(CASE WHEN s.`next_contract_id` < 0 THEN 1 ELSE 0 END), 0) AS child_negative,
    COALESCE(SUM(CASE WHEN s.`next_contract_id` > 0 AND p.`id` IS NULL THEN 1 ELSE 0 END), 0) AS parent_not_found,
    COALESCE(SUM(CASE WHEN s.`next_contract_id` > 0 AND p.is_deleted = 1 THEN 1 ELSE 0 END), 0) AS parent_deleted,
    COALESCE(SUM(CASE WHEN s.`next_contract_id` > 0 AND p.`id` IS NOT NULL AND p.is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS parent_null_flag,
    COALESCE(SUM(CASE WHEN s.`next_contract_id` > 0 AND p.is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS parent_other_flag
FROM `contract_types` AS s
LEFT JOIN `contract_types` AS p ON p.`id` = s.`next_contract_id`;

-- DI-C086 | districts.province_id to provinces.id
-- Expected: parent_not_found = 0 for valid positive references
-- Source: EmployeeAddressValidator, relationship inventory
-- Preconditions: Verify tables and types. Include source history.
-- Cost: One child scan and parent key lookup. Slice large child tables.
-- Interpret: Treat NULL, zero, negatives and archived parents independently.
SELECT
    COUNT(*) AS checked_rows,
    COALESCE(SUM(CASE WHEN s.`province_id` IS NULL THEN 1 ELSE 0 END), 0) AS child_null,
    COALESCE(SUM(CASE WHEN s.`province_id` = 0 THEN 1 ELSE 0 END), 0) AS child_zero,
    COALESCE(SUM(CASE WHEN s.`province_id` < 0 THEN 1 ELSE 0 END), 0) AS child_negative,
    COALESCE(SUM(CASE WHEN s.`province_id` > 0 AND p.`id` IS NULL THEN 1 ELSE 0 END), 0) AS parent_not_found,
    COALESCE(SUM(CASE WHEN s.`province_id` > 0 AND p.is_deleted = 1 THEN 1 ELSE 0 END), 0) AS parent_deleted,
    COALESCE(SUM(CASE WHEN s.`province_id` > 0 AND p.`id` IS NOT NULL AND p.is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS parent_null_flag,
    COALESCE(SUM(CASE WHEN s.`province_id` > 0 AND p.is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS parent_other_flag
FROM `districts` AS s
LEFT JOIN `provinces` AS p ON p.`id` = s.`province_id`;

-- DI-C094 | duty_rests.approved_by to users.id
-- Expected: parent_not_found = 0 for valid positive references
-- Source: V1 Duty actor / Phase 13 mapping, relationship inventory
-- Preconditions: Verify tables and types. Include source history.
-- Cost: One child scan and parent key lookup. Slice large child tables.
-- Interpret: Treat NULL, zero, negatives and archived parents independently.
SELECT
    COUNT(*) AS checked_rows,
    COALESCE(SUM(CASE WHEN s.`approved_by` IS NULL THEN 1 ELSE 0 END), 0) AS child_null,
    COALESCE(SUM(CASE WHEN s.`approved_by` = 0 THEN 1 ELSE 0 END), 0) AS child_zero,
    COALESCE(SUM(CASE WHEN s.`approved_by` < 0 THEN 1 ELSE 0 END), 0) AS child_negative,
    COALESCE(SUM(CASE WHEN s.`approved_by` > 0 AND p.`id` IS NULL THEN 1 ELSE 0 END), 0) AS parent_not_found
FROM `duty_rests` AS s
LEFT JOIN `users` AS p ON p.`id` = s.`approved_by`;

-- DI-C097 | educations.graduation_id to graduations.id
-- Expected: parent_not_found = 0 for valid positive references
-- Source: EducationsTable::Graduations (BelongsTo, LEFT), relationship inventory
-- Preconditions: Verify tables and types. Include source history.
-- Cost: One child scan and parent key lookup. Slice large child tables.
-- Interpret: Treat NULL, zero, negatives and archived parents independently.
SELECT
    COUNT(*) AS checked_rows,
    COALESCE(SUM(CASE WHEN s.`graduation_id` IS NULL THEN 1 ELSE 0 END), 0) AS child_null,
    COALESCE(SUM(CASE WHEN s.`graduation_id` = 0 THEN 1 ELSE 0 END), 0) AS child_zero,
    COALESCE(SUM(CASE WHEN s.`graduation_id` < 0 THEN 1 ELSE 0 END), 0) AS child_negative,
    COALESCE(SUM(CASE WHEN s.`graduation_id` > 0 AND p.`id` IS NULL THEN 1 ELSE 0 END), 0) AS parent_not_found,
    COALESCE(SUM(CASE WHEN s.`graduation_id` > 0 AND p.is_deleted = 1 THEN 1 ELSE 0 END), 0) AS parent_deleted,
    COALESCE(SUM(CASE WHEN s.`graduation_id` > 0 AND p.`id` IS NOT NULL AND p.is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS parent_null_flag,
    COALESCE(SUM(CASE WHEN s.`graduation_id` > 0 AND p.is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS parent_other_flag
FROM `educations` AS s
LEFT JOIN `graduations` AS p ON p.`id` = s.`graduation_id`;

-- DI-C098 | employee_bank_accounts.bank_id_1 to banks.id
-- Expected: parent_not_found = 0 for valid positive references
-- Source: EmployeeBankAccountsTable::BankOne (BelongsTo, LEFT), relationship inventory
-- Preconditions: Verify tables and types. Include source history.
-- Cost: One child scan and parent key lookup. Slice large child tables.
-- Interpret: Treat NULL, zero, negatives and archived parents independently.
SELECT
    COUNT(*) AS checked_rows,
    COALESCE(SUM(CASE WHEN s.`bank_id_1` IS NULL THEN 1 ELSE 0 END), 0) AS child_null,
    COALESCE(SUM(CASE WHEN s.`bank_id_1` = 0 THEN 1 ELSE 0 END), 0) AS child_zero,
    COALESCE(SUM(CASE WHEN s.`bank_id_1` < 0 THEN 1 ELSE 0 END), 0) AS child_negative,
    COALESCE(SUM(CASE WHEN s.`bank_id_1` > 0 AND p.`id` IS NULL THEN 1 ELSE 0 END), 0) AS parent_not_found,
    COALESCE(SUM(CASE WHEN s.`bank_id_1` > 0 AND p.is_deleted = 1 THEN 1 ELSE 0 END), 0) AS parent_deleted,
    COALESCE(SUM(CASE WHEN s.`bank_id_1` > 0 AND p.`id` IS NOT NULL AND p.is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS parent_null_flag,
    COALESCE(SUM(CASE WHEN s.`bank_id_1` > 0 AND p.is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS parent_other_flag
FROM `employee_bank_accounts` AS s
LEFT JOIN `banks` AS p ON p.`id` = s.`bank_id_1`;

-- DI-C099 | employee_bank_accounts.bank_id_2 to banks.id
-- Expected: parent_not_found = 0 for valid positive references
-- Source: EmployeeBankAccountsTable::BankTwo (BelongsTo, LEFT), relationship inventory
-- Preconditions: Verify tables and types. Include source history.
-- Cost: One child scan and parent key lookup. Slice large child tables.
-- Interpret: Treat NULL, zero, negatives and archived parents independently.
SELECT
    COUNT(*) AS checked_rows,
    COALESCE(SUM(CASE WHEN s.`bank_id_2` IS NULL THEN 1 ELSE 0 END), 0) AS child_null,
    COALESCE(SUM(CASE WHEN s.`bank_id_2` = 0 THEN 1 ELSE 0 END), 0) AS child_zero,
    COALESCE(SUM(CASE WHEN s.`bank_id_2` < 0 THEN 1 ELSE 0 END), 0) AS child_negative,
    COALESCE(SUM(CASE WHEN s.`bank_id_2` > 0 AND p.`id` IS NULL THEN 1 ELSE 0 END), 0) AS parent_not_found,
    COALESCE(SUM(CASE WHEN s.`bank_id_2` > 0 AND p.is_deleted = 1 THEN 1 ELSE 0 END), 0) AS parent_deleted,
    COALESCE(SUM(CASE WHEN s.`bank_id_2` > 0 AND p.`id` IS NOT NULL AND p.is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS parent_null_flag,
    COALESCE(SUM(CASE WHEN s.`bank_id_2` > 0 AND p.is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS parent_other_flag
FROM `employee_bank_accounts` AS s
LEFT JOIN `banks` AS p ON p.`id` = s.`bank_id_2`;

-- DI-C104 | employee_duties.approved_by to users.id
-- Expected: parent_not_found = 0 for valid positive references
-- Source: V1 Duty actor / Phase 13 mapping, relationship inventory
-- Preconditions: Verify tables and types. Include source history.
-- Cost: One child scan and parent key lookup. Slice large child tables.
-- Interpret: Treat NULL, zero, negatives and archived parents independently.
SELECT
    COUNT(*) AS checked_rows,
    COALESCE(SUM(CASE WHEN s.`approved_by` IS NULL THEN 1 ELSE 0 END), 0) AS child_null,
    COALESCE(SUM(CASE WHEN s.`approved_by` = 0 THEN 1 ELSE 0 END), 0) AS child_zero,
    COALESCE(SUM(CASE WHEN s.`approved_by` < 0 THEN 1 ELSE 0 END), 0) AS child_negative,
    COALESCE(SUM(CASE WHEN s.`approved_by` > 0 AND p.`id` IS NULL THEN 1 ELSE 0 END), 0) AS parent_not_found
FROM `employee_duties` AS s
LEFT JOIN `users` AS p ON p.`id` = s.`approved_by`;

-- DI-C146 | job_titles.att_grade_type_id to att_grade_types.id
-- Expected: parent_not_found = 0 for valid positive references
-- Source: JobTitlesTable::AttGradeTypes (BelongsTo, LEFT), relationship inventory
-- Preconditions: Verify tables and types. Include source history.
-- Cost: One child scan and parent key lookup. Slice large child tables.
-- Interpret: Treat NULL, zero, negatives and archived parents independently.
SELECT
    COUNT(*) AS checked_rows,
    COALESCE(SUM(CASE WHEN s.`att_grade_type_id` IS NULL THEN 1 ELSE 0 END), 0) AS child_null,
    COALESCE(SUM(CASE WHEN s.`att_grade_type_id` = 0 THEN 1 ELSE 0 END), 0) AS child_zero,
    COALESCE(SUM(CASE WHEN s.`att_grade_type_id` < 0 THEN 1 ELSE 0 END), 0) AS child_negative,
    COALESCE(SUM(CASE WHEN s.`att_grade_type_id` > 0 AND p.`id` IS NULL THEN 1 ELSE 0 END), 0) AS parent_not_found,
    COALESCE(SUM(CASE WHEN s.`att_grade_type_id` > 0 AND p.is_deleted = 1 THEN 1 ELSE 0 END), 0) AS parent_deleted,
    COALESCE(SUM(CASE WHEN s.`att_grade_type_id` > 0 AND p.`id` IS NOT NULL AND p.is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS parent_null_flag,
    COALESCE(SUM(CASE WHEN s.`att_grade_type_id` > 0 AND p.is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS parent_other_flag
FROM `job_titles` AS s
LEFT JOIN `att_grade_types` AS p ON p.`id` = s.`att_grade_type_id`;

-- DI-C147 | job_titles.cost_center_id to cost_centers.id
-- Expected: parent_not_found = 0 for valid positive references
-- Source: JobTitlesTable::CostCenters (BelongsTo, LEFT), relationship inventory
-- Preconditions: Verify tables and types. Include source history.
-- Cost: One child scan and parent key lookup. Slice large child tables.
-- Interpret: Treat NULL, zero, negatives and archived parents independently.
SELECT
    COUNT(*) AS checked_rows,
    COALESCE(SUM(CASE WHEN s.`cost_center_id` IS NULL THEN 1 ELSE 0 END), 0) AS child_null,
    COALESCE(SUM(CASE WHEN s.`cost_center_id` = 0 THEN 1 ELSE 0 END), 0) AS child_zero,
    COALESCE(SUM(CASE WHEN s.`cost_center_id` < 0 THEN 1 ELSE 0 END), 0) AS child_negative,
    COALESCE(SUM(CASE WHEN s.`cost_center_id` > 0 AND p.`id` IS NULL THEN 1 ELSE 0 END), 0) AS parent_not_found,
    COALESCE(SUM(CASE WHEN s.`cost_center_id` > 0 AND p.is_deleted = 1 THEN 1 ELSE 0 END), 0) AS parent_deleted,
    COALESCE(SUM(CASE WHEN s.`cost_center_id` > 0 AND p.`id` IS NOT NULL AND p.is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS parent_null_flag,
    COALESCE(SUM(CASE WHEN s.`cost_center_id` > 0 AND p.is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS parent_other_flag
FROM `job_titles` AS s
LEFT JOIN `cost_centers` AS p ON p.`id` = s.`cost_center_id`;

-- DI-C148 | job_titles.employee_group_id to employee_groups.id
-- Expected: parent_not_found = 0 for valid positive references
-- Source: JobTitlesTable::EmployeeGroups (BelongsTo, LEFT), relationship inventory
-- Preconditions: Verify tables and types. Include source history.
-- Cost: One child scan and parent key lookup. Slice large child tables.
-- Interpret: Treat NULL, zero, negatives and archived parents independently.
SELECT
    COUNT(*) AS checked_rows,
    COALESCE(SUM(CASE WHEN s.`employee_group_id` IS NULL THEN 1 ELSE 0 END), 0) AS child_null,
    COALESCE(SUM(CASE WHEN s.`employee_group_id` = 0 THEN 1 ELSE 0 END), 0) AS child_zero,
    COALESCE(SUM(CASE WHEN s.`employee_group_id` < 0 THEN 1 ELSE 0 END), 0) AS child_negative,
    COALESCE(SUM(CASE WHEN s.`employee_group_id` > 0 AND p.`id` IS NULL THEN 1 ELSE 0 END), 0) AS parent_not_found,
    COALESCE(SUM(CASE WHEN s.`employee_group_id` > 0 AND p.is_deleted = 1 THEN 1 ELSE 0 END), 0) AS parent_deleted,
    COALESCE(SUM(CASE WHEN s.`employee_group_id` > 0 AND p.`id` IS NOT NULL AND p.is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS parent_null_flag,
    COALESCE(SUM(CASE WHEN s.`employee_group_id` > 0 AND p.is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS parent_other_flag
FROM `job_titles` AS s
LEFT JOIN `employee_groups` AS p ON p.`id` = s.`employee_group_id`;

-- DI-C149 | job_titles.employee_level_id to employee_levels.id
-- Expected: parent_not_found = 0 for valid positive references
-- Source: JobTitlesTable::EmployeeLevels (BelongsTo, LEFT), relationship inventory
-- Preconditions: Verify tables and types. Include source history.
-- Cost: One child scan and parent key lookup. Slice large child tables.
-- Interpret: Treat NULL, zero, negatives and archived parents independently.
SELECT
    COUNT(*) AS checked_rows,
    COALESCE(SUM(CASE WHEN s.`employee_level_id` IS NULL THEN 1 ELSE 0 END), 0) AS child_null,
    COALESCE(SUM(CASE WHEN s.`employee_level_id` = 0 THEN 1 ELSE 0 END), 0) AS child_zero,
    COALESCE(SUM(CASE WHEN s.`employee_level_id` < 0 THEN 1 ELSE 0 END), 0) AS child_negative,
    COALESCE(SUM(CASE WHEN s.`employee_level_id` > 0 AND p.`id` IS NULL THEN 1 ELSE 0 END), 0) AS parent_not_found,
    COALESCE(SUM(CASE WHEN s.`employee_level_id` > 0 AND p.is_deleted = 1 THEN 1 ELSE 0 END), 0) AS parent_deleted,
    COALESCE(SUM(CASE WHEN s.`employee_level_id` > 0 AND p.`id` IS NOT NULL AND p.is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS parent_null_flag,
    COALESCE(SUM(CASE WHEN s.`employee_level_id` > 0 AND p.is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS parent_other_flag
FROM `job_titles` AS s
LEFT JOIN `employee_levels` AS p ON p.`id` = s.`employee_level_id`;

-- DI-C150 | job_titles.employee_type_id to employee_types.id
-- Expected: parent_not_found = 0 for valid positive references
-- Source: JobTitlesTable::EmployeeTypes (BelongsTo, LEFT), relationship inventory
-- Preconditions: Verify tables and types. Include source history.
-- Cost: One child scan and parent key lookup. Slice large child tables.
-- Interpret: Treat NULL, zero, negatives and archived parents independently.
SELECT
    COUNT(*) AS checked_rows,
    COALESCE(SUM(CASE WHEN s.`employee_type_id` IS NULL THEN 1 ELSE 0 END), 0) AS child_null,
    COALESCE(SUM(CASE WHEN s.`employee_type_id` = 0 THEN 1 ELSE 0 END), 0) AS child_zero,
    COALESCE(SUM(CASE WHEN s.`employee_type_id` < 0 THEN 1 ELSE 0 END), 0) AS child_negative,
    COALESCE(SUM(CASE WHEN s.`employee_type_id` > 0 AND p.`id` IS NULL THEN 1 ELSE 0 END), 0) AS parent_not_found,
    COALESCE(SUM(CASE WHEN s.`employee_type_id` > 0 AND p.is_deleted = 1 THEN 1 ELSE 0 END), 0) AS parent_deleted,
    COALESCE(SUM(CASE WHEN s.`employee_type_id` > 0 AND p.`id` IS NOT NULL AND p.is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS parent_null_flag,
    COALESCE(SUM(CASE WHEN s.`employee_type_id` > 0 AND p.is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS parent_other_flag
FROM `job_titles` AS s
LEFT JOIN `employee_types` AS p ON p.`id` = s.`employee_type_id`;

-- DI-C151 | job_titles.labor_form_id to labor_forms.id
-- Expected: parent_not_found = 0 for valid positive references
-- Source: JobTitlesTable::LaborForms (BelongsTo, LEFT), relationship inventory
-- Preconditions: Verify tables and types. Include source history.
-- Cost: One child scan and parent key lookup. Slice large child tables.
-- Interpret: Treat NULL, zero, negatives and archived parents independently.
SELECT
    COUNT(*) AS checked_rows,
    COALESCE(SUM(CASE WHEN s.`labor_form_id` IS NULL THEN 1 ELSE 0 END), 0) AS child_null,
    COALESCE(SUM(CASE WHEN s.`labor_form_id` = 0 THEN 1 ELSE 0 END), 0) AS child_zero,
    COALESCE(SUM(CASE WHEN s.`labor_form_id` < 0 THEN 1 ELSE 0 END), 0) AS child_negative,
    COALESCE(SUM(CASE WHEN s.`labor_form_id` > 0 AND p.`id` IS NULL THEN 1 ELSE 0 END), 0) AS parent_not_found,
    COALESCE(SUM(CASE WHEN s.`labor_form_id` > 0 AND p.is_deleted = 1 THEN 1 ELSE 0 END), 0) AS parent_deleted,
    COALESCE(SUM(CASE WHEN s.`labor_form_id` > 0 AND p.`id` IS NOT NULL AND p.is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS parent_null_flag,
    COALESCE(SUM(CASE WHEN s.`labor_form_id` > 0 AND p.is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS parent_other_flag
FROM `job_titles` AS s
LEFT JOIN `labor_forms` AS p ON p.`id` = s.`labor_form_id`;

-- DI-C152 | job_titles.labor_type_id to labor_types.id
-- Expected: parent_not_found = 0 for valid positive references
-- Source: JobTitlesTable::LaborTypes (BelongsTo, LEFT), relationship inventory
-- Preconditions: Verify tables and types. Include source history.
-- Cost: One child scan and parent key lookup. Slice large child tables.
-- Interpret: Treat NULL, zero, negatives and archived parents independently.
SELECT
    COUNT(*) AS checked_rows,
    COALESCE(SUM(CASE WHEN s.`labor_type_id` IS NULL THEN 1 ELSE 0 END), 0) AS child_null,
    COALESCE(SUM(CASE WHEN s.`labor_type_id` = 0 THEN 1 ELSE 0 END), 0) AS child_zero,
    COALESCE(SUM(CASE WHEN s.`labor_type_id` < 0 THEN 1 ELSE 0 END), 0) AS child_negative,
    COALESCE(SUM(CASE WHEN s.`labor_type_id` > 0 AND p.`id` IS NULL THEN 1 ELSE 0 END), 0) AS parent_not_found,
    COALESCE(SUM(CASE WHEN s.`labor_type_id` > 0 AND p.is_deleted = 1 THEN 1 ELSE 0 END), 0) AS parent_deleted,
    COALESCE(SUM(CASE WHEN s.`labor_type_id` > 0 AND p.`id` IS NOT NULL AND p.is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS parent_null_flag,
    COALESCE(SUM(CASE WHEN s.`labor_type_id` > 0 AND p.is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS parent_other_flag
FROM `job_titles` AS s
LEFT JOIN `labor_types` AS p ON p.`id` = s.`labor_type_id`;

-- DI-C153 | job_titles.payroll_group_id to payroll_groups.id
-- Expected: parent_not_found = 0 for valid positive references
-- Source: JobTitlesTable::PayrollGroups (BelongsTo, LEFT), relationship inventory
-- Preconditions: Verify tables and types. Include source history.
-- Cost: One child scan and parent key lookup. Slice large child tables.
-- Interpret: Treat NULL, zero, negatives and archived parents independently.
SELECT
    COUNT(*) AS checked_rows,
    COALESCE(SUM(CASE WHEN s.`payroll_group_id` IS NULL THEN 1 ELSE 0 END), 0) AS child_null,
    COALESCE(SUM(CASE WHEN s.`payroll_group_id` = 0 THEN 1 ELSE 0 END), 0) AS child_zero,
    COALESCE(SUM(CASE WHEN s.`payroll_group_id` < 0 THEN 1 ELSE 0 END), 0) AS child_negative,
    COALESCE(SUM(CASE WHEN s.`payroll_group_id` > 0 AND p.`id` IS NULL THEN 1 ELSE 0 END), 0) AS parent_not_found,
    COALESCE(SUM(CASE WHEN s.`payroll_group_id` > 0 AND p.is_deleted = 1 THEN 1 ELSE 0 END), 0) AS parent_deleted,
    COALESCE(SUM(CASE WHEN s.`payroll_group_id` > 0 AND p.`id` IS NOT NULL AND p.is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS parent_null_flag,
    COALESCE(SUM(CASE WHEN s.`payroll_group_id` > 0 AND p.is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS parent_other_flag
FROM `job_titles` AS s
LEFT JOIN `payroll_groups` AS p ON p.`id` = s.`payroll_group_id`;

-- DI-C154 | job_titles.payroll_table_id to payroll_tables.id
-- Expected: parent_not_found = 0 for valid positive references
-- Source: JobTitlesTable::PayrollTables (BelongsTo, LEFT), relationship inventory
-- Preconditions: Verify tables and types. Include source history.
-- Cost: One child scan and parent key lookup. Slice large child tables.
-- Interpret: Treat NULL, zero, negatives and archived parents independently.
SELECT
    COUNT(*) AS checked_rows,
    COALESCE(SUM(CASE WHEN s.`payroll_table_id` IS NULL THEN 1 ELSE 0 END), 0) AS child_null,
    COALESCE(SUM(CASE WHEN s.`payroll_table_id` = 0 THEN 1 ELSE 0 END), 0) AS child_zero,
    COALESCE(SUM(CASE WHEN s.`payroll_table_id` < 0 THEN 1 ELSE 0 END), 0) AS child_negative,
    COALESCE(SUM(CASE WHEN s.`payroll_table_id` > 0 AND p.`id` IS NULL THEN 1 ELSE 0 END), 0) AS parent_not_found,
    COALESCE(SUM(CASE WHEN s.`payroll_table_id` > 0 AND p.is_deleted = 1 THEN 1 ELSE 0 END), 0) AS parent_deleted,
    COALESCE(SUM(CASE WHEN s.`payroll_table_id` > 0 AND p.`id` IS NOT NULL AND p.is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS parent_null_flag,
    COALESCE(SUM(CASE WHEN s.`payroll_table_id` > 0 AND p.is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS parent_other_flag
FROM `job_titles` AS s
LEFT JOIN `payroll_tables` AS p ON p.`id` = s.`payroll_table_id`;

-- DI-C155 | job_titles.position_id to positions.id
-- Expected: parent_not_found = 0 for valid positive references
-- Source: JobTitlesTable::Positions (BelongsTo, LEFT), relationship inventory
-- Preconditions: Verify tables and types. Include source history.
-- Cost: One child scan and parent key lookup. Slice large child tables.
-- Interpret: Treat NULL, zero, negatives and archived parents independently.
SELECT
    COUNT(*) AS checked_rows,
    COALESCE(SUM(CASE WHEN s.`position_id` IS NULL THEN 1 ELSE 0 END), 0) AS child_null,
    COALESCE(SUM(CASE WHEN s.`position_id` = 0 THEN 1 ELSE 0 END), 0) AS child_zero,
    COALESCE(SUM(CASE WHEN s.`position_id` < 0 THEN 1 ELSE 0 END), 0) AS child_negative,
    COALESCE(SUM(CASE WHEN s.`position_id` > 0 AND p.`id` IS NULL THEN 1 ELSE 0 END), 0) AS parent_not_found,
    COALESCE(SUM(CASE WHEN s.`position_id` > 0 AND p.is_deleted = 1 THEN 1 ELSE 0 END), 0) AS parent_deleted,
    COALESCE(SUM(CASE WHEN s.`position_id` > 0 AND p.`id` IS NOT NULL AND p.is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS parent_null_flag,
    COALESCE(SUM(CASE WHEN s.`position_id` > 0 AND p.is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS parent_other_flag
FROM `job_titles` AS s
LEFT JOIN `positions` AS p ON p.`id` = s.`position_id`;

-- DI-C156 | labor_forms.job_title_id to job_titles.id
-- Expected: parent_not_found = 0 for valid positive references
-- Source: LaborFormsTable::JobTitles (BelongsTo, LEFT), relationship inventory
-- Preconditions: Verify tables and types. Include source history.
-- Cost: One child scan and parent key lookup. Slice large child tables.
-- Interpret: Treat NULL, zero, negatives and archived parents independently.
SELECT
    COUNT(*) AS checked_rows,
    COALESCE(SUM(CASE WHEN s.`job_title_id` IS NULL THEN 1 ELSE 0 END), 0) AS child_null,
    COALESCE(SUM(CASE WHEN s.`job_title_id` = 0 THEN 1 ELSE 0 END), 0) AS child_zero,
    COALESCE(SUM(CASE WHEN s.`job_title_id` < 0 THEN 1 ELSE 0 END), 0) AS child_negative,
    COALESCE(SUM(CASE WHEN s.`job_title_id` > 0 AND p.`id` IS NULL THEN 1 ELSE 0 END), 0) AS parent_not_found,
    COALESCE(SUM(CASE WHEN s.`job_title_id` > 0 AND p.is_deleted = 1 THEN 1 ELSE 0 END), 0) AS parent_deleted,
    COALESCE(SUM(CASE WHEN s.`job_title_id` > 0 AND p.`id` IS NOT NULL AND p.is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS parent_null_flag,
    COALESCE(SUM(CASE WHEN s.`job_title_id` > 0 AND p.is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS parent_other_flag
FROM `labor_forms` AS s
LEFT JOIN `job_titles` AS p ON p.`id` = s.`job_title_id`;

-- DI-C157 | leave_days.current_approve_by to employees.id
-- Expected: parent_not_found = 0 for valid positive references
-- Source: LeaveDaysTable::CurrentApprovers (BelongsTo, LEFT), relationship inventory
-- Preconditions: Verify tables and types. Include source history.
-- Cost: One child scan and parent key lookup. Slice large child tables.
-- Interpret: Treat NULL, zero, negatives and archived parents independently.
SELECT
    COUNT(*) AS checked_rows,
    COALESCE(SUM(CASE WHEN s.`current_approve_by` IS NULL THEN 1 ELSE 0 END), 0) AS child_null,
    COALESCE(SUM(CASE WHEN s.`current_approve_by` = 0 THEN 1 ELSE 0 END), 0) AS child_zero,
    COALESCE(SUM(CASE WHEN s.`current_approve_by` < 0 THEN 1 ELSE 0 END), 0) AS child_negative,
    COALESCE(SUM(CASE WHEN s.`current_approve_by` > 0 AND p.`id` IS NULL THEN 1 ELSE 0 END), 0) AS parent_not_found,
    COALESCE(SUM(CASE WHEN s.`current_approve_by` > 0 AND p.is_deleted = 1 THEN 1 ELSE 0 END), 0) AS parent_deleted,
    COALESCE(SUM(CASE WHEN s.`current_approve_by` > 0 AND p.`id` IS NOT NULL AND p.is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS parent_null_flag,
    COALESCE(SUM(CASE WHEN s.`current_approve_by` > 0 AND p.is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS parent_other_flag
FROM `leave_days` AS s
LEFT JOIN `employees` AS p ON p.`id` = s.`current_approve_by`;

-- DI-C160 | leave_days.next_approve_by to employees.id
-- Expected: parent_not_found = 0 for valid positive references
-- Source: LeaveDaysTable::NextApprovers (BelongsTo, LEFT), relationship inventory
-- Preconditions: Verify tables and types. Include source history.
-- Cost: One child scan and parent key lookup. Slice large child tables.
-- Interpret: Treat NULL, zero, negatives and archived parents independently.
SELECT
    COUNT(*) AS checked_rows,
    COALESCE(SUM(CASE WHEN s.`next_approve_by` IS NULL THEN 1 ELSE 0 END), 0) AS child_null,
    COALESCE(SUM(CASE WHEN s.`next_approve_by` = 0 THEN 1 ELSE 0 END), 0) AS child_zero,
    COALESCE(SUM(CASE WHEN s.`next_approve_by` < 0 THEN 1 ELSE 0 END), 0) AS child_negative,
    COALESCE(SUM(CASE WHEN s.`next_approve_by` > 0 AND p.`id` IS NULL THEN 1 ELSE 0 END), 0) AS parent_not_found,
    COALESCE(SUM(CASE WHEN s.`next_approve_by` > 0 AND p.is_deleted = 1 THEN 1 ELSE 0 END), 0) AS parent_deleted,
    COALESCE(SUM(CASE WHEN s.`next_approve_by` > 0 AND p.`id` IS NOT NULL AND p.is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS parent_null_flag,
    COALESCE(SUM(CASE WHEN s.`next_approve_by` > 0 AND p.is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS parent_other_flag
FROM `leave_days` AS s
LEFT JOIN `employees` AS p ON p.`id` = s.`next_approve_by`;

-- DI-C178 | org_structures.district_id to districts.id
-- Expected: parent_not_found = 0 for valid positive references
-- Source: OrgStructuresTable::REFERENCES, relationship inventory
-- Preconditions: Verify tables and types. Include source history.
-- Cost: One child scan and parent key lookup. Slice large child tables.
-- Interpret: Treat NULL, zero, negatives and archived parents independently.
SELECT
    COUNT(*) AS checked_rows,
    COALESCE(SUM(CASE WHEN s.`district_id` IS NULL THEN 1 ELSE 0 END), 0) AS child_null,
    COALESCE(SUM(CASE WHEN s.`district_id` = 0 THEN 1 ELSE 0 END), 0) AS child_zero,
    COALESCE(SUM(CASE WHEN s.`district_id` < 0 THEN 1 ELSE 0 END), 0) AS child_negative,
    COALESCE(SUM(CASE WHEN s.`district_id` > 0 AND p.`id` IS NULL THEN 1 ELSE 0 END), 0) AS parent_not_found,
    COALESCE(SUM(CASE WHEN s.`district_id` > 0 AND p.is_deleted = 1 THEN 1 ELSE 0 END), 0) AS parent_deleted,
    COALESCE(SUM(CASE WHEN s.`district_id` > 0 AND p.`id` IS NOT NULL AND p.is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS parent_null_flag,
    COALESCE(SUM(CASE WHEN s.`district_id` > 0 AND p.is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS parent_other_flag
FROM `org_structures` AS s
LEFT JOIN `districts` AS p ON p.`id` = s.`district_id`;

-- DI-C180 | org_structures.manager_id to employees.id
-- Expected: parent_not_found = 0 for valid positive references
-- Source: OrgStructuresTable::REFERENCES, relationship inventory
-- Preconditions: Verify tables and types. Include source history.
-- Cost: One child scan and parent key lookup. Slice large child tables.
-- Interpret: Treat NULL, zero, negatives and archived parents independently.
SELECT
    COUNT(*) AS checked_rows,
    COALESCE(SUM(CASE WHEN s.`manager_id` IS NULL THEN 1 ELSE 0 END), 0) AS child_null,
    COALESCE(SUM(CASE WHEN s.`manager_id` = 0 THEN 1 ELSE 0 END), 0) AS child_zero,
    COALESCE(SUM(CASE WHEN s.`manager_id` < 0 THEN 1 ELSE 0 END), 0) AS child_negative,
    COALESCE(SUM(CASE WHEN s.`manager_id` > 0 AND p.`id` IS NULL THEN 1 ELSE 0 END), 0) AS parent_not_found,
    COALESCE(SUM(CASE WHEN s.`manager_id` > 0 AND p.is_deleted = 1 THEN 1 ELSE 0 END), 0) AS parent_deleted,
    COALESCE(SUM(CASE WHEN s.`manager_id` > 0 AND p.`id` IS NOT NULL AND p.is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS parent_null_flag,
    COALESCE(SUM(CASE WHEN s.`manager_id` > 0 AND p.is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS parent_other_flag
FROM `org_structures` AS s
LEFT JOIN `employees` AS p ON p.`id` = s.`manager_id`;

-- DI-C182 | org_structures.province_id to provinces.id
-- Expected: parent_not_found = 0 for valid positive references
-- Source: OrgStructuresTable::REFERENCES, relationship inventory
-- Preconditions: Verify tables and types. Include source history.
-- Cost: One child scan and parent key lookup. Slice large child tables.
-- Interpret: Treat NULL, zero, negatives and archived parents independently.
SELECT
    COUNT(*) AS checked_rows,
    COALESCE(SUM(CASE WHEN s.`province_id` IS NULL THEN 1 ELSE 0 END), 0) AS child_null,
    COALESCE(SUM(CASE WHEN s.`province_id` = 0 THEN 1 ELSE 0 END), 0) AS child_zero,
    COALESCE(SUM(CASE WHEN s.`province_id` < 0 THEN 1 ELSE 0 END), 0) AS child_negative,
    COALESCE(SUM(CASE WHEN s.`province_id` > 0 AND p.`id` IS NULL THEN 1 ELSE 0 END), 0) AS parent_not_found,
    COALESCE(SUM(CASE WHEN s.`province_id` > 0 AND p.is_deleted = 1 THEN 1 ELSE 0 END), 0) AS parent_deleted,
    COALESCE(SUM(CASE WHEN s.`province_id` > 0 AND p.`id` IS NOT NULL AND p.is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS parent_null_flag,
    COALESCE(SUM(CASE WHEN s.`province_id` > 0 AND p.is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS parent_other_flag
FROM `org_structures` AS s
LEFT JOIN `provinces` AS p ON p.`id` = s.`province_id`;

-- DI-C184 | org_structures.senior_manager_id to employees.id
-- Expected: parent_not_found = 0 for valid positive references
-- Source: OrgStructuresTable::REFERENCES, relationship inventory
-- Preconditions: Verify tables and types. Include source history.
-- Cost: One child scan and parent key lookup. Slice large child tables.
-- Interpret: Treat NULL, zero, negatives and archived parents independently.
SELECT
    COUNT(*) AS checked_rows,
    COALESCE(SUM(CASE WHEN s.`senior_manager_id` IS NULL THEN 1 ELSE 0 END), 0) AS child_null,
    COALESCE(SUM(CASE WHEN s.`senior_manager_id` = 0 THEN 1 ELSE 0 END), 0) AS child_zero,
    COALESCE(SUM(CASE WHEN s.`senior_manager_id` < 0 THEN 1 ELSE 0 END), 0) AS child_negative,
    COALESCE(SUM(CASE WHEN s.`senior_manager_id` > 0 AND p.`id` IS NULL THEN 1 ELSE 0 END), 0) AS parent_not_found,
    COALESCE(SUM(CASE WHEN s.`senior_manager_id` > 0 AND p.is_deleted = 1 THEN 1 ELSE 0 END), 0) AS parent_deleted,
    COALESCE(SUM(CASE WHEN s.`senior_manager_id` > 0 AND p.`id` IS NOT NULL AND p.is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS parent_null_flag,
    COALESCE(SUM(CASE WHEN s.`senior_manager_id` > 0 AND p.is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS parent_other_flag
FROM `org_structures` AS s
LEFT JOIN `employees` AS p ON p.`id` = s.`senior_manager_id`;

-- DI-C185 | org_structures.ward_id to wards.id
-- Expected: parent_not_found = 0 for valid positive references
-- Source: OrgStructuresTable::REFERENCES, relationship inventory
-- Preconditions: Verify tables and types. Include source history.
-- Cost: One child scan and parent key lookup. Slice large child tables.
-- Interpret: Treat NULL, zero, negatives and archived parents independently.
SELECT
    COUNT(*) AS checked_rows,
    COALESCE(SUM(CASE WHEN s.`ward_id` IS NULL THEN 1 ELSE 0 END), 0) AS child_null,
    COALESCE(SUM(CASE WHEN s.`ward_id` = 0 THEN 1 ELSE 0 END), 0) AS child_zero,
    COALESCE(SUM(CASE WHEN s.`ward_id` < 0 THEN 1 ELSE 0 END), 0) AS child_negative,
    COALESCE(SUM(CASE WHEN s.`ward_id` > 0 AND p.`id` IS NULL THEN 1 ELSE 0 END), 0) AS parent_not_found,
    COALESCE(SUM(CASE WHEN s.`ward_id` > 0 AND p.is_deleted = 1 THEN 1 ELSE 0 END), 0) AS parent_deleted,
    COALESCE(SUM(CASE WHEN s.`ward_id` > 0 AND p.`id` IS NOT NULL AND p.is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS parent_null_flag,
    COALESCE(SUM(CASE WHEN s.`ward_id` > 0 AND p.is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS parent_other_flag
FROM `org_structures` AS s
LEFT JOIN `wards` AS p ON p.`id` = s.`ward_id`;

-- DI-C186 | overtimes.current_approve_by to employees.id
-- Expected: parent_not_found = 0 for valid positive references
-- Source: OvertimesTable::CurrentApprovers (BelongsTo, LEFT), relationship inventory
-- Preconditions: Verify tables and types. Include source history.
-- Cost: One child scan and parent key lookup. Slice large child tables.
-- Interpret: Treat NULL, zero, negatives and archived parents independently.
SELECT
    COUNT(*) AS checked_rows,
    COALESCE(SUM(CASE WHEN s.`current_approve_by` IS NULL THEN 1 ELSE 0 END), 0) AS child_null,
    COALESCE(SUM(CASE WHEN s.`current_approve_by` = 0 THEN 1 ELSE 0 END), 0) AS child_zero,
    COALESCE(SUM(CASE WHEN s.`current_approve_by` < 0 THEN 1 ELSE 0 END), 0) AS child_negative,
    COALESCE(SUM(CASE WHEN s.`current_approve_by` > 0 AND p.`id` IS NULL THEN 1 ELSE 0 END), 0) AS parent_not_found,
    COALESCE(SUM(CASE WHEN s.`current_approve_by` > 0 AND p.is_deleted = 1 THEN 1 ELSE 0 END), 0) AS parent_deleted,
    COALESCE(SUM(CASE WHEN s.`current_approve_by` > 0 AND p.`id` IS NOT NULL AND p.is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS parent_null_flag,
    COALESCE(SUM(CASE WHEN s.`current_approve_by` > 0 AND p.is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS parent_other_flag
FROM `overtimes` AS s
LEFT JOIN `employees` AS p ON p.`id` = s.`current_approve_by`;

-- DI-C188 | overtimes.next_approve_by to employees.id
-- Expected: parent_not_found = 0 for valid positive references
-- Source: OvertimesTable::NextApprovers (BelongsTo, LEFT), relationship inventory
-- Preconditions: Verify tables and types. Include source history.
-- Cost: One child scan and parent key lookup. Slice large child tables.
-- Interpret: Treat NULL, zero, negatives and archived parents independently.
SELECT
    COUNT(*) AS checked_rows,
    COALESCE(SUM(CASE WHEN s.`next_approve_by` IS NULL THEN 1 ELSE 0 END), 0) AS child_null,
    COALESCE(SUM(CASE WHEN s.`next_approve_by` = 0 THEN 1 ELSE 0 END), 0) AS child_zero,
    COALESCE(SUM(CASE WHEN s.`next_approve_by` < 0 THEN 1 ELSE 0 END), 0) AS child_negative,
    COALESCE(SUM(CASE WHEN s.`next_approve_by` > 0 AND p.`id` IS NULL THEN 1 ELSE 0 END), 0) AS parent_not_found,
    COALESCE(SUM(CASE WHEN s.`next_approve_by` > 0 AND p.is_deleted = 1 THEN 1 ELSE 0 END), 0) AS parent_deleted,
    COALESCE(SUM(CASE WHEN s.`next_approve_by` > 0 AND p.`id` IS NOT NULL AND p.is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS parent_null_flag,
    COALESCE(SUM(CASE WHEN s.`next_approve_by` > 0 AND p.is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS parent_other_flag
FROM `overtimes` AS s
LEFT JOIN `employees` AS p ON p.`id` = s.`next_approve_by`;

-- DI-C194 | positions.att_grade_type_id to att_grade_types.id
-- Expected: parent_not_found = 0 for valid positive references
-- Source: PositionsTable::AttGradeTypes (BelongsTo, LEFT), relationship inventory
-- Preconditions: Verify tables and types. Include source history.
-- Cost: One child scan and parent key lookup. Slice large child tables.
-- Interpret: Treat NULL, zero, negatives and archived parents independently.
SELECT
    COUNT(*) AS checked_rows,
    COALESCE(SUM(CASE WHEN s.`att_grade_type_id` IS NULL THEN 1 ELSE 0 END), 0) AS child_null,
    COALESCE(SUM(CASE WHEN s.`att_grade_type_id` = 0 THEN 1 ELSE 0 END), 0) AS child_zero,
    COALESCE(SUM(CASE WHEN s.`att_grade_type_id` < 0 THEN 1 ELSE 0 END), 0) AS child_negative,
    COALESCE(SUM(CASE WHEN s.`att_grade_type_id` > 0 AND p.`id` IS NULL THEN 1 ELSE 0 END), 0) AS parent_not_found,
    COALESCE(SUM(CASE WHEN s.`att_grade_type_id` > 0 AND p.is_deleted = 1 THEN 1 ELSE 0 END), 0) AS parent_deleted,
    COALESCE(SUM(CASE WHEN s.`att_grade_type_id` > 0 AND p.`id` IS NOT NULL AND p.is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS parent_null_flag,
    COALESCE(SUM(CASE WHEN s.`att_grade_type_id` > 0 AND p.is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS parent_other_flag
FROM `positions` AS s
LEFT JOIN `att_grade_types` AS p ON p.`id` = s.`att_grade_type_id`;

-- DI-C195 | positions.payroll_group_id to payroll_groups.id
-- Expected: parent_not_found = 0 for valid positive references
-- Source: PositionsTable::PayrollGroups (BelongsTo, LEFT), relationship inventory
-- Preconditions: Verify tables and types. Include source history.
-- Cost: One child scan and parent key lookup. Slice large child tables.
-- Interpret: Treat NULL, zero, negatives and archived parents independently.
SELECT
    COUNT(*) AS checked_rows,
    COALESCE(SUM(CASE WHEN s.`payroll_group_id` IS NULL THEN 1 ELSE 0 END), 0) AS child_null,
    COALESCE(SUM(CASE WHEN s.`payroll_group_id` = 0 THEN 1 ELSE 0 END), 0) AS child_zero,
    COALESCE(SUM(CASE WHEN s.`payroll_group_id` < 0 THEN 1 ELSE 0 END), 0) AS child_negative,
    COALESCE(SUM(CASE WHEN s.`payroll_group_id` > 0 AND p.`id` IS NULL THEN 1 ELSE 0 END), 0) AS parent_not_found,
    COALESCE(SUM(CASE WHEN s.`payroll_group_id` > 0 AND p.is_deleted = 1 THEN 1 ELSE 0 END), 0) AS parent_deleted,
    COALESCE(SUM(CASE WHEN s.`payroll_group_id` > 0 AND p.`id` IS NOT NULL AND p.is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS parent_null_flag,
    COALESCE(SUM(CASE WHEN s.`payroll_group_id` > 0 AND p.is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS parent_other_flag
FROM `positions` AS s
LEFT JOIN `payroll_groups` AS p ON p.`id` = s.`payroll_group_id`;

-- DI-C196 | positions.salary_rank_detail_id to salary_rank_details.id
-- Expected: parent_not_found = 0 for valid positive references
-- Source: PositionsTable::SalaryRankDetails (BelongsTo, LEFT), relationship inventory
-- Preconditions: Verify tables and types. Include source history.
-- Cost: One child scan and parent key lookup. Slice large child tables.
-- Interpret: Treat NULL, zero, negatives and archived parents independently.
SELECT
    COUNT(*) AS checked_rows,
    COALESCE(SUM(CASE WHEN s.`salary_rank_detail_id` IS NULL THEN 1 ELSE 0 END), 0) AS child_null,
    COALESCE(SUM(CASE WHEN s.`salary_rank_detail_id` = 0 THEN 1 ELSE 0 END), 0) AS child_zero,
    COALESCE(SUM(CASE WHEN s.`salary_rank_detail_id` < 0 THEN 1 ELSE 0 END), 0) AS child_negative,
    COALESCE(SUM(CASE WHEN s.`salary_rank_detail_id` > 0 AND p.`id` IS NULL THEN 1 ELSE 0 END), 0) AS parent_not_found,
    COALESCE(SUM(CASE WHEN s.`salary_rank_detail_id` > 0 AND p.is_deleted = 1 THEN 1 ELSE 0 END), 0) AS parent_deleted,
    COALESCE(SUM(CASE WHEN s.`salary_rank_detail_id` > 0 AND p.`id` IS NOT NULL AND p.is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS parent_null_flag,
    COALESCE(SUM(CASE WHEN s.`salary_rank_detail_id` > 0 AND p.is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS parent_other_flag
FROM `positions` AS s
LEFT JOIN `salary_rank_details` AS p ON p.`id` = s.`salary_rank_detail_id`;

-- DI-C197 | positions.salary_rank_id to salary_ranks.id
-- Expected: parent_not_found = 0 for valid positive references
-- Source: PositionsTable::SalaryRanks (BelongsTo, LEFT), relationship inventory
-- Preconditions: Verify tables and types. Include source history.
-- Cost: One child scan and parent key lookup. Slice large child tables.
-- Interpret: Treat NULL, zero, negatives and archived parents independently.
SELECT
    COUNT(*) AS checked_rows,
    COALESCE(SUM(CASE WHEN s.`salary_rank_id` IS NULL THEN 1 ELSE 0 END), 0) AS child_null,
    COALESCE(SUM(CASE WHEN s.`salary_rank_id` = 0 THEN 1 ELSE 0 END), 0) AS child_zero,
    COALESCE(SUM(CASE WHEN s.`salary_rank_id` < 0 THEN 1 ELSE 0 END), 0) AS child_negative,
    COALESCE(SUM(CASE WHEN s.`salary_rank_id` > 0 AND p.`id` IS NULL THEN 1 ELSE 0 END), 0) AS parent_not_found,
    COALESCE(SUM(CASE WHEN s.`salary_rank_id` > 0 AND p.is_deleted = 1 THEN 1 ELSE 0 END), 0) AS parent_deleted,
    COALESCE(SUM(CASE WHEN s.`salary_rank_id` > 0 AND p.`id` IS NOT NULL AND p.is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS parent_null_flag,
    COALESCE(SUM(CASE WHEN s.`salary_rank_id` > 0 AND p.is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS parent_other_flag
FROM `positions` AS s
LEFT JOIN `salary_ranks` AS p ON p.`id` = s.`salary_rank_id`;

-- DI-C199 | provinces.country_id to countries.id
-- Expected: parent_not_found = 0 for valid positive references
-- Source: EmployeeAddressValidator, relationship inventory
-- Preconditions: Verify tables and types. Include source history.
-- Cost: One child scan and parent key lookup. Slice large child tables.
-- Interpret: Treat NULL, zero, negatives and archived parents independently.
SELECT
    COUNT(*) AS checked_rows,
    COALESCE(SUM(CASE WHEN s.`country_id` IS NULL THEN 1 ELSE 0 END), 0) AS child_null,
    COALESCE(SUM(CASE WHEN s.`country_id` = 0 THEN 1 ELSE 0 END), 0) AS child_zero,
    COALESCE(SUM(CASE WHEN s.`country_id` < 0 THEN 1 ELSE 0 END), 0) AS child_negative,
    COALESCE(SUM(CASE WHEN s.`country_id` > 0 AND p.`id` IS NULL THEN 1 ELSE 0 END), 0) AS parent_not_found,
    COALESCE(SUM(CASE WHEN s.`country_id` > 0 AND p.is_deleted = 1 THEN 1 ELSE 0 END), 0) AS parent_deleted,
    COALESCE(SUM(CASE WHEN s.`country_id` > 0 AND p.`id` IS NOT NULL AND p.is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS parent_null_flag,
    COALESCE(SUM(CASE WHEN s.`country_id` > 0 AND p.is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS parent_other_flag
FROM `provinces` AS s
LEFT JOIN `countries` AS p ON p.`id` = s.`country_id`;

-- DI-C200 | provinces.region_id to regions.id
-- Expected: parent_not_found = 0 for valid positive references
-- Source: RegionsTable::hasReferences, relationship inventory
-- Preconditions: Verify tables and types. Include source history.
-- Cost: One child scan and parent key lookup. Slice large child tables.
-- Interpret: Treat NULL, zero, negatives and archived parents independently.
SELECT
    COUNT(*) AS checked_rows,
    COALESCE(SUM(CASE WHEN s.`region_id` IS NULL THEN 1 ELSE 0 END), 0) AS child_null,
    COALESCE(SUM(CASE WHEN s.`region_id` = 0 THEN 1 ELSE 0 END), 0) AS child_zero,
    COALESCE(SUM(CASE WHEN s.`region_id` < 0 THEN 1 ELSE 0 END), 0) AS child_negative,
    COALESCE(SUM(CASE WHEN s.`region_id` > 0 AND p.`id` IS NULL THEN 1 ELSE 0 END), 0) AS parent_not_found,
    COALESCE(SUM(CASE WHEN s.`region_id` > 0 AND p.is_deleted = 1 THEN 1 ELSE 0 END), 0) AS parent_deleted,
    COALESCE(SUM(CASE WHEN s.`region_id` > 0 AND p.`id` IS NOT NULL AND p.is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS parent_null_flag,
    COALESCE(SUM(CASE WHEN s.`region_id` > 0 AND p.is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS parent_other_flag
FROM `provinces` AS s
LEFT JOIN `regions` AS p ON p.`id` = s.`region_id`;

-- DI-C203 | role_permissions.permission_id to permissions.id
-- Expected: parent_not_found = 0 for valid positive references
-- Source: PermissionsTable::RolePermissions (HasMany, INNER), relationship inventory
-- Preconditions: Verify tables and types. Include source history.
-- Cost: One child scan and parent key lookup. Slice large child tables.
-- Interpret: Treat NULL, zero, negatives and archived parents independently.
SELECT
    COUNT(*) AS checked_rows,
    COALESCE(SUM(CASE WHEN s.`permission_id` IS NULL THEN 1 ELSE 0 END), 0) AS child_null,
    COALESCE(SUM(CASE WHEN s.`permission_id` = 0 THEN 1 ELSE 0 END), 0) AS child_zero,
    COALESCE(SUM(CASE WHEN s.`permission_id` < 0 THEN 1 ELSE 0 END), 0) AS child_negative,
    COALESCE(SUM(CASE WHEN s.`permission_id` > 0 AND p.`id` IS NULL THEN 1 ELSE 0 END), 0) AS parent_not_found
FROM `role_permissions` AS s
LEFT JOIN `permissions` AS p ON p.`id` = s.`permission_id`;

-- DI-C204 | role_permissions.role_id to roles.id
-- Expected: parent_not_found = 0 for valid positive references
-- Source: RolePermissionsTable::Roles (BelongsTo, INNER), relationship inventory
-- Preconditions: Verify tables and types. Include source history.
-- Cost: One child scan and parent key lookup. Slice large child tables.
-- Interpret: Treat NULL, zero, negatives and archived parents independently.
SELECT
    COUNT(*) AS checked_rows,
    COALESCE(SUM(CASE WHEN s.`role_id` IS NULL THEN 1 ELSE 0 END), 0) AS child_null,
    COALESCE(SUM(CASE WHEN s.`role_id` = 0 THEN 1 ELSE 0 END), 0) AS child_zero,
    COALESCE(SUM(CASE WHEN s.`role_id` < 0 THEN 1 ELSE 0 END), 0) AS child_negative,
    COALESCE(SUM(CASE WHEN s.`role_id` > 0 AND p.`id` IS NULL THEN 1 ELSE 0 END), 0) AS parent_not_found
FROM `role_permissions` AS s
LEFT JOIN `roles` AS p ON p.`id` = s.`role_id`;

-- DI-C215 | user_permissions.permission_id to permissions.id
-- Expected: parent_not_found = 0 for valid positive references
-- Source: UserPermissionsTable::Permissions (BelongsTo, INNER), relationship inventory
-- Preconditions: Verify tables and types. Include source history.
-- Cost: One child scan and parent key lookup. Slice large child tables.
-- Interpret: Treat NULL, zero, negatives and archived parents independently.
SELECT
    COUNT(*) AS checked_rows,
    COALESCE(SUM(CASE WHEN s.`permission_id` IS NULL THEN 1 ELSE 0 END), 0) AS child_null,
    COALESCE(SUM(CASE WHEN s.`permission_id` = 0 THEN 1 ELSE 0 END), 0) AS child_zero,
    COALESCE(SUM(CASE WHEN s.`permission_id` < 0 THEN 1 ELSE 0 END), 0) AS child_negative,
    COALESCE(SUM(CASE WHEN s.`permission_id` > 0 AND p.`id` IS NULL THEN 1 ELSE 0 END), 0) AS parent_not_found
FROM `user_permissions` AS s
LEFT JOIN `permissions` AS p ON p.`id` = s.`permission_id`;

-- DI-C216 | user_permissions.user_id to users.id
-- Expected: parent_not_found = 0 for valid positive references
-- Source: UserPermissionsTable::Users (BelongsTo, INNER), relationship inventory
-- Preconditions: Verify tables and types. Include source history.
-- Cost: One child scan and parent key lookup. Slice large child tables.
-- Interpret: Treat NULL, zero, negatives and archived parents independently.
SELECT
    COUNT(*) AS checked_rows,
    COALESCE(SUM(CASE WHEN s.`user_id` IS NULL THEN 1 ELSE 0 END), 0) AS child_null,
    COALESCE(SUM(CASE WHEN s.`user_id` = 0 THEN 1 ELSE 0 END), 0) AS child_zero,
    COALESCE(SUM(CASE WHEN s.`user_id` < 0 THEN 1 ELSE 0 END), 0) AS child_negative,
    COALESCE(SUM(CASE WHEN s.`user_id` > 0 AND p.`id` IS NULL THEN 1 ELSE 0 END), 0) AS parent_not_found
FROM `user_permissions` AS s
LEFT JOIN `users` AS p ON p.`id` = s.`user_id`;

-- DI-C217 | user_roles.role_id to roles.id
-- Expected: parent_not_found = 0 for valid positive references
-- Source: RolesTable::UserRoles (HasMany, INNER), relationship inventory
-- Preconditions: Verify tables and types. Include source history.
-- Cost: One child scan and parent key lookup. Slice large child tables.
-- Interpret: Treat NULL, zero, negatives and archived parents independently.
SELECT
    COUNT(*) AS checked_rows,
    COALESCE(SUM(CASE WHEN s.`role_id` IS NULL THEN 1 ELSE 0 END), 0) AS child_null,
    COALESCE(SUM(CASE WHEN s.`role_id` = 0 THEN 1 ELSE 0 END), 0) AS child_zero,
    COALESCE(SUM(CASE WHEN s.`role_id` < 0 THEN 1 ELSE 0 END), 0) AS child_negative,
    COALESCE(SUM(CASE WHEN s.`role_id` > 0 AND p.`id` IS NULL THEN 1 ELSE 0 END), 0) AS parent_not_found
FROM `user_roles` AS s
LEFT JOIN `roles` AS p ON p.`id` = s.`role_id`;

-- DI-C218 | user_roles.user_id to users.id
-- Expected: parent_not_found = 0 for valid positive references
-- Source: UserRolesTable::Users (BelongsTo, INNER), relationship inventory
-- Preconditions: Verify tables and types. Include source history.
-- Cost: One child scan and parent key lookup. Slice large child tables.
-- Interpret: Treat NULL, zero, negatives and archived parents independently.
SELECT
    COUNT(*) AS checked_rows,
    COALESCE(SUM(CASE WHEN s.`user_id` IS NULL THEN 1 ELSE 0 END), 0) AS child_null,
    COALESCE(SUM(CASE WHEN s.`user_id` = 0 THEN 1 ELSE 0 END), 0) AS child_zero,
    COALESCE(SUM(CASE WHEN s.`user_id` < 0 THEN 1 ELSE 0 END), 0) AS child_negative,
    COALESCE(SUM(CASE WHEN s.`user_id` > 0 AND p.`id` IS NULL THEN 1 ELSE 0 END), 0) AS parent_not_found
FROM `user_roles` AS s
LEFT JOIN `users` AS p ON p.`id` = s.`user_id`;

-- DI-C220 | wards.district_id to districts.id
-- Expected: parent_not_found = 0 for valid positive references
-- Source: EmployeeAddressValidator, relationship inventory
-- Preconditions: Verify tables and types. Include source history.
-- Cost: One child scan and parent key lookup. Slice large child tables.
-- Interpret: Treat NULL, zero, negatives and archived parents independently.
SELECT
    COUNT(*) AS checked_rows,
    COALESCE(SUM(CASE WHEN s.`district_id` IS NULL THEN 1 ELSE 0 END), 0) AS child_null,
    COALESCE(SUM(CASE WHEN s.`district_id` = 0 THEN 1 ELSE 0 END), 0) AS child_zero,
    COALESCE(SUM(CASE WHEN s.`district_id` < 0 THEN 1 ELSE 0 END), 0) AS child_negative,
    COALESCE(SUM(CASE WHEN s.`district_id` > 0 AND p.`id` IS NULL THEN 1 ELSE 0 END), 0) AS parent_not_found,
    COALESCE(SUM(CASE WHEN s.`district_id` > 0 AND p.is_deleted = 1 THEN 1 ELSE 0 END), 0) AS parent_deleted,
    COALESCE(SUM(CASE WHEN s.`district_id` > 0 AND p.`id` IS NOT NULL AND p.is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS parent_null_flag,
    COALESCE(SUM(CASE WHEN s.`district_id` > 0 AND p.is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS parent_other_flag
FROM `wards` AS s
LEFT JOIN `districts` AS p ON p.`id` = s.`district_id`;

-- DI-C222 | work_histories.cost_center_id to cost_centers.id
-- Expected: parent_not_found = 0 for valid positive references
-- Source: V1 WorkHistoriesTable legacy field, relationship inventory
-- Preconditions: Verify tables and types. Include source history.
-- Cost: One child scan and parent key lookup. Slice large child tables.
-- Interpret: Treat NULL, zero, negatives and archived parents independently.
SELECT
    COUNT(*) AS checked_rows,
    COALESCE(SUM(CASE WHEN s.`cost_center_id` IS NULL THEN 1 ELSE 0 END), 0) AS child_null,
    COALESCE(SUM(CASE WHEN s.`cost_center_id` = 0 THEN 1 ELSE 0 END), 0) AS child_zero,
    COALESCE(SUM(CASE WHEN s.`cost_center_id` < 0 THEN 1 ELSE 0 END), 0) AS child_negative,
    COALESCE(SUM(CASE WHEN s.`cost_center_id` > 0 AND p.`id` IS NULL THEN 1 ELSE 0 END), 0) AS parent_not_found,
    COALESCE(SUM(CASE WHEN s.`cost_center_id` > 0 AND p.is_deleted = 1 THEN 1 ELSE 0 END), 0) AS parent_deleted,
    COALESCE(SUM(CASE WHEN s.`cost_center_id` > 0 AND p.`id` IS NOT NULL AND p.is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS parent_null_flag,
    COALESCE(SUM(CASE WHEN s.`cost_center_id` > 0 AND p.is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS parent_other_flag
FROM `work_histories` AS s
LEFT JOIN `cost_centers` AS p ON p.`id` = s.`cost_center_id`;

-- DI-C223 | work_histories.direct_supervisor_id to employees.id
-- Expected: parent_not_found = 0 for valid positive references
-- Source: V1 WorkHistoriesTable legacy field, relationship inventory
-- Preconditions: Verify tables and types. Include source history.
-- Cost: One child scan and parent key lookup. Slice large child tables.
-- Interpret: Treat NULL, zero, negatives and archived parents independently.
SELECT
    COUNT(*) AS checked_rows,
    COALESCE(SUM(CASE WHEN s.`direct_supervisor_id` IS NULL THEN 1 ELSE 0 END), 0) AS child_null,
    COALESCE(SUM(CASE WHEN s.`direct_supervisor_id` = 0 THEN 1 ELSE 0 END), 0) AS child_zero,
    COALESCE(SUM(CASE WHEN s.`direct_supervisor_id` < 0 THEN 1 ELSE 0 END), 0) AS child_negative,
    COALESCE(SUM(CASE WHEN s.`direct_supervisor_id` > 0 AND p.`id` IS NULL THEN 1 ELSE 0 END), 0) AS parent_not_found,
    COALESCE(SUM(CASE WHEN s.`direct_supervisor_id` > 0 AND p.is_deleted = 1 THEN 1 ELSE 0 END), 0) AS parent_deleted,
    COALESCE(SUM(CASE WHEN s.`direct_supervisor_id` > 0 AND p.`id` IS NOT NULL AND p.is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS parent_null_flag,
    COALESCE(SUM(CASE WHEN s.`direct_supervisor_id` > 0 AND p.is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS parent_other_flag
FROM `work_histories` AS s
LEFT JOIN `employees` AS p ON p.`id` = s.`direct_supervisor_id`;

-- DI-C224 | work_histories.employee_group_id to employee_groups.id
-- Expected: parent_not_found = 0 for valid positive references
-- Source: V1 WorkHistoriesTable legacy field, relationship inventory
-- Preconditions: Verify tables and types. Include source history.
-- Cost: One child scan and parent key lookup. Slice large child tables.
-- Interpret: Treat NULL, zero, negatives and archived parents independently.
SELECT
    COUNT(*) AS checked_rows,
    COALESCE(SUM(CASE WHEN s.`employee_group_id` IS NULL THEN 1 ELSE 0 END), 0) AS child_null,
    COALESCE(SUM(CASE WHEN s.`employee_group_id` = 0 THEN 1 ELSE 0 END), 0) AS child_zero,
    COALESCE(SUM(CASE WHEN s.`employee_group_id` < 0 THEN 1 ELSE 0 END), 0) AS child_negative,
    COALESCE(SUM(CASE WHEN s.`employee_group_id` > 0 AND p.`id` IS NULL THEN 1 ELSE 0 END), 0) AS parent_not_found,
    COALESCE(SUM(CASE WHEN s.`employee_group_id` > 0 AND p.is_deleted = 1 THEN 1 ELSE 0 END), 0) AS parent_deleted,
    COALESCE(SUM(CASE WHEN s.`employee_group_id` > 0 AND p.`id` IS NOT NULL AND p.is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS parent_null_flag,
    COALESCE(SUM(CASE WHEN s.`employee_group_id` > 0 AND p.is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS parent_other_flag
FROM `work_histories` AS s
LEFT JOIN `employee_groups` AS p ON p.`id` = s.`employee_group_id`;

-- DI-C226 | work_histories.employee_level_id to employee_levels.id
-- Expected: parent_not_found = 0 for valid positive references
-- Source: V1 WorkHistoriesTable legacy field, relationship inventory
-- Preconditions: Verify tables and types. Include source history.
-- Cost: One child scan and parent key lookup. Slice large child tables.
-- Interpret: Treat NULL, zero, negatives and archived parents independently.
SELECT
    COUNT(*) AS checked_rows,
    COALESCE(SUM(CASE WHEN s.`employee_level_id` IS NULL THEN 1 ELSE 0 END), 0) AS child_null,
    COALESCE(SUM(CASE WHEN s.`employee_level_id` = 0 THEN 1 ELSE 0 END), 0) AS child_zero,
    COALESCE(SUM(CASE WHEN s.`employee_level_id` < 0 THEN 1 ELSE 0 END), 0) AS child_negative,
    COALESCE(SUM(CASE WHEN s.`employee_level_id` > 0 AND p.`id` IS NULL THEN 1 ELSE 0 END), 0) AS parent_not_found,
    COALESCE(SUM(CASE WHEN s.`employee_level_id` > 0 AND p.is_deleted = 1 THEN 1 ELSE 0 END), 0) AS parent_deleted,
    COALESCE(SUM(CASE WHEN s.`employee_level_id` > 0 AND p.`id` IS NOT NULL AND p.is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS parent_null_flag,
    COALESCE(SUM(CASE WHEN s.`employee_level_id` > 0 AND p.is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS parent_other_flag
FROM `work_histories` AS s
LEFT JOIN `employee_levels` AS p ON p.`id` = s.`employee_level_id`;

-- DI-C227 | work_histories.employee_type_id to employee_types.id
-- Expected: parent_not_found = 0 for valid positive references
-- Source: V1 WorkHistoriesTable legacy field, relationship inventory
-- Preconditions: Verify tables and types. Include source history.
-- Cost: One child scan and parent key lookup. Slice large child tables.
-- Interpret: Treat NULL, zero, negatives and archived parents independently.
SELECT
    COUNT(*) AS checked_rows,
    COALESCE(SUM(CASE WHEN s.`employee_type_id` IS NULL THEN 1 ELSE 0 END), 0) AS child_null,
    COALESCE(SUM(CASE WHEN s.`employee_type_id` = 0 THEN 1 ELSE 0 END), 0) AS child_zero,
    COALESCE(SUM(CASE WHEN s.`employee_type_id` < 0 THEN 1 ELSE 0 END), 0) AS child_negative,
    COALESCE(SUM(CASE WHEN s.`employee_type_id` > 0 AND p.`id` IS NULL THEN 1 ELSE 0 END), 0) AS parent_not_found,
    COALESCE(SUM(CASE WHEN s.`employee_type_id` > 0 AND p.is_deleted = 1 THEN 1 ELSE 0 END), 0) AS parent_deleted,
    COALESCE(SUM(CASE WHEN s.`employee_type_id` > 0 AND p.`id` IS NOT NULL AND p.is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS parent_null_flag,
    COALESCE(SUM(CASE WHEN s.`employee_type_id` > 0 AND p.is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS parent_other_flag
FROM `work_histories` AS s
LEFT JOIN `employee_types` AS p ON p.`id` = s.`employee_type_id`;

-- DI-C229 | work_histories.labor_form_id to labor_forms.id
-- Expected: parent_not_found = 0 for valid positive references
-- Source: V1 WorkHistoriesTable legacy field, relationship inventory
-- Preconditions: Verify tables and types. Include source history.
-- Cost: One child scan and parent key lookup. Slice large child tables.
-- Interpret: Treat NULL, zero, negatives and archived parents independently.
SELECT
    COUNT(*) AS checked_rows,
    COALESCE(SUM(CASE WHEN s.`labor_form_id` IS NULL THEN 1 ELSE 0 END), 0) AS child_null,
    COALESCE(SUM(CASE WHEN s.`labor_form_id` = 0 THEN 1 ELSE 0 END), 0) AS child_zero,
    COALESCE(SUM(CASE WHEN s.`labor_form_id` < 0 THEN 1 ELSE 0 END), 0) AS child_negative,
    COALESCE(SUM(CASE WHEN s.`labor_form_id` > 0 AND p.`id` IS NULL THEN 1 ELSE 0 END), 0) AS parent_not_found,
    COALESCE(SUM(CASE WHEN s.`labor_form_id` > 0 AND p.is_deleted = 1 THEN 1 ELSE 0 END), 0) AS parent_deleted,
    COALESCE(SUM(CASE WHEN s.`labor_form_id` > 0 AND p.`id` IS NOT NULL AND p.is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS parent_null_flag,
    COALESCE(SUM(CASE WHEN s.`labor_form_id` > 0 AND p.is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS parent_other_flag
FROM `work_histories` AS s
LEFT JOIN `labor_forms` AS p ON p.`id` = s.`labor_form_id`;

-- DI-C230 | work_histories.labor_type_id to labor_types.id
-- Expected: parent_not_found = 0 for valid positive references
-- Source: V1 WorkHistoriesTable legacy field, relationship inventory
-- Preconditions: Verify tables and types. Include source history.
-- Cost: One child scan and parent key lookup. Slice large child tables.
-- Interpret: Treat NULL, zero, negatives and archived parents independently.
SELECT
    COUNT(*) AS checked_rows,
    COALESCE(SUM(CASE WHEN s.`labor_type_id` IS NULL THEN 1 ELSE 0 END), 0) AS child_null,
    COALESCE(SUM(CASE WHEN s.`labor_type_id` = 0 THEN 1 ELSE 0 END), 0) AS child_zero,
    COALESCE(SUM(CASE WHEN s.`labor_type_id` < 0 THEN 1 ELSE 0 END), 0) AS child_negative,
    COALESCE(SUM(CASE WHEN s.`labor_type_id` > 0 AND p.`id` IS NULL THEN 1 ELSE 0 END), 0) AS parent_not_found,
    COALESCE(SUM(CASE WHEN s.`labor_type_id` > 0 AND p.is_deleted = 1 THEN 1 ELSE 0 END), 0) AS parent_deleted,
    COALESCE(SUM(CASE WHEN s.`labor_type_id` > 0 AND p.`id` IS NOT NULL AND p.is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS parent_null_flag,
    COALESCE(SUM(CASE WHEN s.`labor_type_id` > 0 AND p.is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS parent_other_flag
FROM `work_histories` AS s
LEFT JOIN `labor_types` AS p ON p.`id` = s.`labor_type_id`;

-- DI-C231 | work_histories.location_id to locations.id
-- Expected: parent_not_found = 0 for valid positive references
-- Source: V1 WorkHistoriesTable legacy field, relationship inventory
-- Preconditions: Verify tables and types. Include source history.
-- Cost: One child scan and parent key lookup. Slice large child tables.
-- Interpret: Treat NULL, zero, negatives and archived parents independently.
SELECT
    COUNT(*) AS checked_rows,
    COALESCE(SUM(CASE WHEN s.`location_id` IS NULL THEN 1 ELSE 0 END), 0) AS child_null,
    COALESCE(SUM(CASE WHEN s.`location_id` = 0 THEN 1 ELSE 0 END), 0) AS child_zero,
    COALESCE(SUM(CASE WHEN s.`location_id` < 0 THEN 1 ELSE 0 END), 0) AS child_negative,
    COALESCE(SUM(CASE WHEN s.`location_id` > 0 AND p.`id` IS NULL THEN 1 ELSE 0 END), 0) AS parent_not_found,
    COALESCE(SUM(CASE WHEN s.`location_id` > 0 AND p.is_deleted = 1 THEN 1 ELSE 0 END), 0) AS parent_deleted,
    COALESCE(SUM(CASE WHEN s.`location_id` > 0 AND p.`id` IS NOT NULL AND p.is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS parent_null_flag,
    COALESCE(SUM(CASE WHEN s.`location_id` > 0 AND p.is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS parent_other_flag
FROM `work_histories` AS s
LEFT JOIN `locations` AS p ON p.`id` = s.`location_id`;

-- DI-C233 | work_histories.payroll_group_id to payroll_groups.id
-- Expected: parent_not_found = 0 for valid positive references
-- Source: V1 WorkHistoriesTable legacy field, relationship inventory
-- Preconditions: Verify tables and types. Include source history.
-- Cost: One child scan and parent key lookup. Slice large child tables.
-- Interpret: Treat NULL, zero, negatives and archived parents independently.
SELECT
    COUNT(*) AS checked_rows,
    COALESCE(SUM(CASE WHEN s.`payroll_group_id` IS NULL THEN 1 ELSE 0 END), 0) AS child_null,
    COALESCE(SUM(CASE WHEN s.`payroll_group_id` = 0 THEN 1 ELSE 0 END), 0) AS child_zero,
    COALESCE(SUM(CASE WHEN s.`payroll_group_id` < 0 THEN 1 ELSE 0 END), 0) AS child_negative,
    COALESCE(SUM(CASE WHEN s.`payroll_group_id` > 0 AND p.`id` IS NULL THEN 1 ELSE 0 END), 0) AS parent_not_found,
    COALESCE(SUM(CASE WHEN s.`payroll_group_id` > 0 AND p.is_deleted = 1 THEN 1 ELSE 0 END), 0) AS parent_deleted,
    COALESCE(SUM(CASE WHEN s.`payroll_group_id` > 0 AND p.`id` IS NOT NULL AND p.is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS parent_null_flag,
    COALESCE(SUM(CASE WHEN s.`payroll_group_id` > 0 AND p.is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS parent_other_flag
FROM `work_histories` AS s
LEFT JOIN `payroll_groups` AS p ON p.`id` = s.`payroll_group_id`;

-- DI-C234 | work_histories.payroll_table_id to payroll_tables.id
-- Expected: parent_not_found = 0 for valid positive references
-- Source: V1 WorkHistoriesTable legacy field, relationship inventory
-- Preconditions: Verify tables and types. Include source history.
-- Cost: One child scan and parent key lookup. Slice large child tables.
-- Interpret: Treat NULL, zero, negatives and archived parents independently.
SELECT
    COUNT(*) AS checked_rows,
    COALESCE(SUM(CASE WHEN s.`payroll_table_id` IS NULL THEN 1 ELSE 0 END), 0) AS child_null,
    COALESCE(SUM(CASE WHEN s.`payroll_table_id` = 0 THEN 1 ELSE 0 END), 0) AS child_zero,
    COALESCE(SUM(CASE WHEN s.`payroll_table_id` < 0 THEN 1 ELSE 0 END), 0) AS child_negative,
    COALESCE(SUM(CASE WHEN s.`payroll_table_id` > 0 AND p.`id` IS NULL THEN 1 ELSE 0 END), 0) AS parent_not_found,
    COALESCE(SUM(CASE WHEN s.`payroll_table_id` > 0 AND p.is_deleted = 1 THEN 1 ELSE 0 END), 0) AS parent_deleted,
    COALESCE(SUM(CASE WHEN s.`payroll_table_id` > 0 AND p.`id` IS NOT NULL AND p.is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS parent_null_flag,
    COALESCE(SUM(CASE WHEN s.`payroll_table_id` > 0 AND p.is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS parent_other_flag
FROM `work_histories` AS s
LEFT JOIN `payroll_tables` AS p ON p.`id` = s.`payroll_table_id`;

-- DI-C236 | work_histories.reason_resign_id to reason_resigns.id
-- Expected: parent_not_found = 0 for valid positive references
-- Source: V1 WorkHistoriesTable legacy field, relationship inventory
-- Preconditions: Verify tables and types. Include source history.
-- Cost: One child scan and parent key lookup. Slice large child tables.
-- Interpret: Treat NULL, zero, negatives and archived parents independently.
SELECT
    COUNT(*) AS checked_rows,
    COALESCE(SUM(CASE WHEN s.`reason_resign_id` IS NULL THEN 1 ELSE 0 END), 0) AS child_null,
    COALESCE(SUM(CASE WHEN s.`reason_resign_id` = 0 THEN 1 ELSE 0 END), 0) AS child_zero,
    COALESCE(SUM(CASE WHEN s.`reason_resign_id` < 0 THEN 1 ELSE 0 END), 0) AS child_negative,
    COALESCE(SUM(CASE WHEN s.`reason_resign_id` > 0 AND p.`id` IS NULL THEN 1 ELSE 0 END), 0) AS parent_not_found,
    COALESCE(SUM(CASE WHEN s.`reason_resign_id` > 0 AND p.is_deleted = 1 THEN 1 ELSE 0 END), 0) AS parent_deleted,
    COALESCE(SUM(CASE WHEN s.`reason_resign_id` > 0 AND p.`id` IS NOT NULL AND p.is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS parent_null_flag,
    COALESCE(SUM(CASE WHEN s.`reason_resign_id` > 0 AND p.is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS parent_other_flag
FROM `work_histories` AS s
LEFT JOIN `reason_resigns` AS p ON p.`id` = s.`reason_resign_id`;

-- DI-C237 | work_histories.senior_manager_id to employees.id
-- Expected: parent_not_found = 0 for valid positive references
-- Source: V1 WorkHistoriesTable legacy field, relationship inventory
-- Preconditions: Verify tables and types. Include source history.
-- Cost: One child scan and parent key lookup. Slice large child tables.
-- Interpret: Treat NULL, zero, negatives and archived parents independently.
SELECT
    COUNT(*) AS checked_rows,
    COALESCE(SUM(CASE WHEN s.`senior_manager_id` IS NULL THEN 1 ELSE 0 END), 0) AS child_null,
    COALESCE(SUM(CASE WHEN s.`senior_manager_id` = 0 THEN 1 ELSE 0 END), 0) AS child_zero,
    COALESCE(SUM(CASE WHEN s.`senior_manager_id` < 0 THEN 1 ELSE 0 END), 0) AS child_negative,
    COALESCE(SUM(CASE WHEN s.`senior_manager_id` > 0 AND p.`id` IS NULL THEN 1 ELSE 0 END), 0) AS parent_not_found,
    COALESCE(SUM(CASE WHEN s.`senior_manager_id` > 0 AND p.is_deleted = 1 THEN 1 ELSE 0 END), 0) AS parent_deleted,
    COALESCE(SUM(CASE WHEN s.`senior_manager_id` > 0 AND p.`id` IS NOT NULL AND p.is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS parent_null_flag,
    COALESCE(SUM(CASE WHEN s.`senior_manager_id` > 0 AND p.is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS parent_other_flag
FROM `work_histories` AS s
LEFT JOIN `employees` AS p ON p.`id` = s.`senior_manager_id`;
