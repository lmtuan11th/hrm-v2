-- Phase 16.4, reference schema data/reference/hrm.sql. Counts or metadata only.
-- NEEDS_CONTROLLED_EXECUTION. Review each statement on an approved read-only target.
-- Confirm alias, host, DATABASE(), driver/version, grants and expected columns first.
-- Select statements individually. For large tables, use an approved snapshot and narrow slices.
-- No statement in this directory has been executed on the shared runtime database.

-- DI-E001 | Unique username, all records
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: UsersTable / UsersTable::buildRules
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class TRUE_DUPLICATE. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `users`
    WHERE username IS NOT NULL
    GROUP BY `username`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E002 | Unique email, multiple NULL allowed
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: UsersTable / UsersTable::buildRules
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class TRUE_DUPLICATE. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `users`
    WHERE email IS NOT NULL
    GROUP BY `email`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E003 | Snapshot unique mapping, future writes separately gated
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: UsersTable / UsersTable / EmployeesController
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class TRUE_DUPLICATE. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `users`
    WHERE employee_id IS NOT NULL
    GROUP BY `employee_id`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E004 | Unique role code
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: RolesTable / RolesTable::buildRules
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class TRUE_DUPLICATE. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `roles`
    WHERE code IS NOT NULL
    GROUP BY `code`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E005 | Unique permission code
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: PermissionsTable / PermissionsTable::buildRules
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class TRUE_DUPLICATE. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `permissions`
    WHERE code IS NOT NULL
    GROUP BY `code`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E006 | Repeated visible code; physical uniqueness not asserted
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: AttGradeTypesTable.php / AttGradeTypesTable.php
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class NEEDS_BUSINESS_CONFIRMATION. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `att_grade_types`
    WHERE (is_deleted = 0 OR is_deleted IS NULL) AND code IS NOT NULL AND TRIM(code) <> ''
    GROUP BY `code`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E007 | Repeated visible code; physical uniqueness not asserted
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: BanksTable.php / BanksTable.php
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class NEEDS_BUSINESS_CONFIRMATION. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `banks`
    WHERE is_deleted = 0 AND code IS NOT NULL AND TRIM(code) <> ''
    GROUP BY `code`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E008 | Unique DDL code including archived rows
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: DDL / DemoCategoriesTable.php
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class TRUE_DUPLICATE. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `demo_categories`
    WHERE code IS NOT NULL
    GROUP BY `code`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E009 | Unique DDL code including archived rows
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: DisciplineTypesTable.php / DisciplineTypesTable.php
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class TRUE_DUPLICATE. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `discipline_types`
    WHERE code IS NOT NULL
    GROUP BY `code`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E010 | Unique DDL code including archived rows
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: DisciplinesTable.php / DisciplinesTable.php
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class TRUE_DUPLICATE. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `disciplines`
    WHERE code IS NOT NULL
    GROUP BY `code`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E011 | Unique DDL code including archived rows
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: DutyPoliciesTable.php / DutyPoliciesTable.php
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class TRUE_DUPLICATE. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `duty_policies`
    WHERE code IS NOT NULL
    GROUP BY `code`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E012 | Unique DDL code including archived rows
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: DutyTypesTable.php / DutyTypesTable.php
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class TRUE_DUPLICATE. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `duty_types`
    WHERE code IS NOT NULL
    GROUP BY `code`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E013 | Repeated visible code; physical uniqueness not asserted
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: EducationsTable.php / EducationsTable.php
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class NEEDS_BUSINESS_CONFIRMATION. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `educations`
    WHERE (is_deleted = 0 OR is_deleted IS NULL) AND code IS NOT NULL AND TRIM(code) <> ''
    GROUP BY `code`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E014 | Repeated visible code; physical uniqueness not asserted
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: EmployeeBankAccountsTable.php / EmployeeBankAccountsTable.php
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class NEEDS_BUSINESS_CONFIRMATION. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `employee_bank_accounts`
    WHERE (is_deleted = 0 OR is_deleted IS NULL) AND code IS NOT NULL AND TRIM(code) <> ''
    GROUP BY `code`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E015 | Repeated visible code; physical uniqueness not asserted
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: EmployeeCertificatesTable.php / EmployeeCertificatesTable.php
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class NEEDS_BUSINESS_CONFIRMATION. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `employee_certificates`
    WHERE (is_deleted = 0 OR is_deleted IS NULL) AND code IS NOT NULL AND TRIM(code) <> ''
    GROUP BY `code`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E016 | Repeated visible code; physical uniqueness not asserted
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: EmployeeDocumentRequestsTable.php / EmployeeDocumentRequestsTable.php
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class NEEDS_BUSINESS_CONFIRMATION. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `employee_document_requests`
    WHERE (is_deleted = 0 OR is_deleted IS NULL) AND code IS NOT NULL AND TRIM(code) <> ''
    GROUP BY `code`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E017 | Repeated visible code; physical uniqueness not asserted
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: EmployeeGroupsTable.php / EmployeeGroupsTable.php
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class NEEDS_BUSINESS_CONFIRMATION. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `employee_groups`
    WHERE (is_deleted = 0 OR is_deleted IS NULL) AND code IS NOT NULL AND TRIM(code) <> ''
    GROUP BY `code`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E018 | Repeated visible code; physical uniqueness not asserted
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: EmployeeLevelsTable.php / EmployeeLevelsTable.php
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class NEEDS_BUSINESS_CONFIRMATION. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `employee_levels`
    WHERE (is_deleted = 0 OR is_deleted IS NULL) AND code IS NOT NULL AND TRIM(code) <> ''
    GROUP BY `code`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E019 | Repeated visible code; physical uniqueness not asserted
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: EmployeeQualificationsTable.php / EmployeeQualificationsTable.php
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class NEEDS_BUSINESS_CONFIRMATION. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `employee_qualifications`
    WHERE (is_deleted = 0 OR is_deleted IS NULL) AND code IS NOT NULL AND TRIM(code) <> ''
    GROUP BY `code`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E020 | Repeated visible code; physical uniqueness not asserted
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: EmployeeTypesTable.php / EmployeeTypesTable.php
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class NEEDS_BUSINESS_CONFIRMATION. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `employee_types`
    WHERE (is_deleted = 0 OR is_deleted IS NULL) AND code IS NOT NULL AND TRIM(code) <> ''
    GROUP BY `code`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E021 | Unique DDL code including archived rows
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: EthnicsTable.php / EthnicsTable.php
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class TRUE_DUPLICATE. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `ethnics`
    WHERE code IS NOT NULL
    GROUP BY `code`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E022 | Unique DDL code including archived rows
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: FaultTypesTable.php / FaultTypesTable.php
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class TRUE_DUPLICATE. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `fault_types`
    WHERE code IS NOT NULL
    GROUP BY `code`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E023 | Repeated visible code; physical uniqueness not asserted
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: GraduationsTable.php / GraduationsTable.php
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class NEEDS_BUSINESS_CONFIRMATION. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `graduations`
    WHERE (is_deleted = 0 OR is_deleted IS NULL) AND code IS NOT NULL AND TRIM(code) <> ''
    GROUP BY `code`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E024 | Repeated visible code; physical uniqueness not asserted
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: JobTitlesTable.php / JobTitlesTable.php
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class NEEDS_BUSINESS_CONFIRMATION. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `job_titles`
    WHERE (is_deleted = 0 OR is_deleted IS NULL) AND code IS NOT NULL AND TRIM(code) <> ''
    GROUP BY `code`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E025 | Repeated visible code; physical uniqueness not asserted
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: LaborFormsTable.php / LaborFormsTable.php
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class NEEDS_BUSINESS_CONFIRMATION. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `labor_forms`
    WHERE (is_deleted = 0 OR is_deleted IS NULL) AND code IS NOT NULL AND TRIM(code) <> ''
    GROUP BY `code`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E026 | Repeated visible code; physical uniqueness not asserted
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: LaborTypesTable.php / LaborTypesTable.php
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class NEEDS_BUSINESS_CONFIRMATION. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `labor_types`
    WHERE (is_deleted = 0 OR is_deleted IS NULL) AND code IS NOT NULL AND TRIM(code) <> ''
    GROUP BY `code`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E027 | Repeated visible code; physical uniqueness not asserted
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: LeaveTypesTable.php / LeaveTypesTable.php
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class NEEDS_BUSINESS_CONFIRMATION. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `leave_types`
    WHERE is_deleted = 0 AND code IS NOT NULL AND TRIM(code) <> ''
    GROUP BY `code`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E028 | Repeated visible code; physical uniqueness not asserted
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: OrgRostersTable.php / OrgRostersTable.php
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class NEEDS_BUSINESS_CONFIRMATION. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `org_rosters`
    WHERE (is_deleted = 0 OR is_deleted IS NULL) AND code IS NOT NULL AND TRIM(code) <> ''
    GROUP BY `code`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E029 | Repeated visible code; physical uniqueness not asserted
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: OrgStructuresTable.php / OrgStructuresTable.php
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class NEEDS_BUSINESS_CONFIRMATION. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `org_structures`
    WHERE (is_deleted = 0 OR is_deleted IS NULL) AND code IS NOT NULL AND TRIM(code) <> ''
    GROUP BY `code`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E030 | Repeated visible code; physical uniqueness not asserted
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: OvertimeTypesTable.php / OvertimeTypesTable.php
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class NEEDS_BUSINESS_CONFIRMATION. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `overtime_types`
    WHERE is_deleted = 0 AND code IS NOT NULL AND TRIM(code) <> ''
    GROUP BY `code`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E031 | Repeated visible code; physical uniqueness not asserted
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: PositionsTable.php / PositionsTable.php
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class NEEDS_BUSINESS_CONFIRMATION. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `positions`
    WHERE (is_deleted = 0 OR is_deleted IS NULL) AND code IS NOT NULL AND TRIM(code) <> ''
    GROUP BY `code`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E032 | Repeated visible code; physical uniqueness not asserted
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: ReasonResignsTable.php / ReasonResignsTable.php
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class NEEDS_BUSINESS_CONFIRMATION. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `reason_resigns`
    WHERE (is_deleted = 0 OR is_deleted IS NULL) AND code IS NOT NULL AND TRIM(code) <> ''
    GROUP BY `code`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E033 | Repeated visible code; physical uniqueness not asserted
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: RegionsTable.php / RegionsTable.php
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class NEEDS_BUSINESS_CONFIRMATION. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `regions`
    WHERE (is_deleted = 0 OR is_deleted IS NULL) AND code IS NOT NULL AND TRIM(code) <> ''
    GROUP BY `code`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E034 | Repeated visible code; physical uniqueness not asserted
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: ReligionsTable.php / ReligionsTable.php
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class NEEDS_BUSINESS_CONFIRMATION. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `religions`
    WHERE (is_deleted = 0 OR is_deleted IS NULL) AND code IS NOT NULL AND TRIM(code) <> ''
    GROUP BY `code`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E035 | Unique DDL code including archived rows
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: RewardTypesTable.php / RewardTypesTable.php
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class TRUE_DUPLICATE. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `reward_types`
    WHERE code IS NOT NULL
    GROUP BY `code`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E036 | Unique DDL code including archived rows
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: RewardsTable.php / RewardsTable.php
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class TRUE_DUPLICATE. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `rewards`
    WHERE code IS NOT NULL
    GROUP BY `code`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E037 | Repeated visible code; physical uniqueness not asserted
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: RostersTable.php / RostersTable.php
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class NEEDS_BUSINESS_CONFIRMATION. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `rosters`
    WHERE (is_deleted = 0 OR is_deleted IS NULL) AND code IS NOT NULL AND TRIM(code) <> ''
    GROUP BY `code`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E038 | Repeated visible code; physical uniqueness not asserted
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: ShiftsTable.php / ShiftsTable.php
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class NEEDS_BUSINESS_CONFIRMATION. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `shifts`
    WHERE (is_deleted = 0 OR is_deleted IS NULL) AND code IS NOT NULL AND TRIM(code) <> ''
    GROUP BY `code`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E039 | Repeated visible code; physical uniqueness not asserted
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: DDL / CurrenciesTable.php
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class NEEDS_BUSINESS_CONFIRMATION. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `currencies`
    WHERE (is_deleted = 0 OR is_deleted IS NULL) AND code IS NOT NULL AND TRIM(code) <> ''
    GROUP BY `code`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E040 | Employee code use and matches under column collation
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: EmployeesTable / EmployeesTable::findVisible
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class NEEDS_BUSINESS_CONFIRMATION. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `employees`
    WHERE is_deleted = 0 AND code IS NOT NULL AND TRIM(code) <> ''
    GROUP BY `code`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E041 | Application-checked visible contract number
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: ContractsController / ContractsController
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class TRUE_DUPLICATE. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `contracts`
    WHERE is_deleted = 0 AND contract_no IS NOT NULL AND TRIM(contract_no) <> ''
    GROUP BY `contract_no`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E042 | Effective-date tie for a parent contract
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: AppendixContractsController / AppendixContractsController
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class NEEDS_BUSINESS_CONFIRMATION. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `appendix_contracts`
    WHERE is_deleted = 0 AND contract_id > 0 AND date_effect IS NOT NULL
    GROUP BY `contract_id`, `date_effect`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E043 | Resolver tie; preserve historical periods
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: WorkHistoriesTable / AttendanceLegacyRoster
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class NEEDS_BUSINESS_CONFIRMATION. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `work_histories`
    WHERE (is_deleted = 0 OR is_deleted IS NULL) AND employee_id > 0 AND date_effective IS NOT NULL
    GROUP BY `employee_id`, `date_effective`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E044 | Effective-date tie for employee grade
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: AttGradesTable / AttendanceLegacyRoster
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class NEEDS_BUSINESS_CONFIRMATION. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `att_grades`
    WHERE (is_deleted = 0 OR is_deleted IS NULL) AND employee_id > 0 AND date_effective IS NOT NULL
    GROUP BY `employee_id`, `date_effective`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E045 | Effective-date tie for organization roster
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: OrgRostersTable / AttendanceLegacyRoster
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class NEEDS_BUSINESS_CONFIRMATION. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `org_rosters`
    WHERE (is_deleted = 0 OR is_deleted IS NULL) AND org_structure_id > 0 AND date_effective IS NOT NULL
    GROUP BY `org_structure_id`, `date_effective`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E046 | Roster assignments may differ by slots
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: RostersTable / RostersTable / AttendanceLegacyRoster
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class VALID_MULTI_RECORD / candidate. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `rosters`
    WHERE (is_deleted = 0 OR is_deleted IS NULL) AND employee_id > 0 AND date_start IS NOT NULL
    GROUP BY `employee_id`, `date_start`, `date_end`, `roster_type`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E047 | Same event envelope, actual source identity unverified
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: AttendanceLogsTable / WorkdayAnalysisService
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class NEEDS_BUSINESS_CONFIRMATION. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `attendance_logs`
    WHERE (is_deleted = 0 OR is_deleted IS NULL) AND time_log >= '2000-01-01' AND time_log < '2000-02-01'
    GROUP BY `employee_id`, `time_log`, `machine_no`, `log_type`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E048 | Repeated same slot; multiple shifts and Manual rows may be valid
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: WorkdayAnalysisService / WorkdayAnalysisService::replaceMachineRows
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class VALID_MULTI_RECORD / candidate. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `workdays`
    WHERE (is_deleted = 0 OR is_deleted IS NULL) AND work_date >= '2000-01-01' AND work_date < '2000-02-01'
    GROUP BY `employee_id`, `work_date`, `shift_id`, `status`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E049 | Active employee and calendar month violates safe replacement precondition
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: AttendanceCalculationService / AttendanceCalculationService::assertReplaceable
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class TRUE_DUPLICATE candidate. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `attendances`
    WHERE (is_deleted = 0 OR is_deleted IS NULL) AND attendance_month >= '2000-01-01' AND attendance_month < '2000-02-01' AND employee_id > 0
    GROUP BY `employee_id`, YEAR(attendance_month), MONTH(attendance_month)
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E050 | Review repeated item/day/shift, no cross-shift assertion
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: AttendanceCalculationService / AttendanceCalculationService
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class NEEDS_BUSINESS_CONFIRMATION. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `attendance_items`
    WHERE (is_deleted = 0 OR is_deleted IS NULL) AND attendance_date >= '2000-01-01' AND attendance_date < '2000-02-01'
    GROUP BY `attendance_id`, `attendance_date`, `shift_id`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E051 | Repeated leave envelope, distinct decision histories possible
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: LeaveDaysController / LeaveDaysTable
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class NEEDS_BUSINESS_CONFIRMATION. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `leave_days`
    WHERE is_deleted = 0 AND date_start >= '2000-01-01' AND date_start < '2000-02-01'
    GROUP BY `employee_id`, `leave_type_id`, `date_start`, `date_end`, `duration_type`, `status`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E052 | Repeated OT envelope, amounts/types intentionally excluded from export
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: OvertimesController / OvertimesTable
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class NEEDS_BUSINESS_CONFIRMATION. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `overtimes`
    WHERE is_deleted = 0 AND work_date >= '2000-01-01' AND work_date < '2000-02-01'
    GROUP BY `employee_id`, `work_date`, `in_time`, `out_time`, `shift_id`, `status`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E053 | Duty source multiplicity; compare confirmed business rule
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: EmployeeDutiesTable.php / EmployeeDutiesTable.php
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class NEEDS_BUSINESS_CONFIRMATION. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `employee_duties`
    WHERE (is_deleted = 0 OR is_deleted IS NULL)
    GROUP BY `employee_id`, `duty_date`, `duty_type_id`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E054 | Duty source multiplicity; compare confirmed business rule
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: DutyRestsTable.php / DutyRestsTable.php
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class NEEDS_BUSINESS_CONFIRMATION. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `duty_rests`
    WHERE (is_deleted = 0 OR is_deleted IS NULL)
    GROUP BY `employee_duty_id`, `rest_date`, `rest_type`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E055 | Duty source multiplicity; compare confirmed business rule
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: DutyDailyAdjustmentsTable.php / DutyDailyAdjustmentsTable.php
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class TRUE_DUPLICATE. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `duty_daily_adjustments`
    WHERE 1 = 1
    GROUP BY `duty_rest_id`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E056 | Composite primary key
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: UserRolesTable.php / UserRolesTable.php
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class TRUE_DUPLICATE. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `user_roles`
    WHERE 1 = 1
    GROUP BY `user_id`, `role_id`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E057 | Composite primary key
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: RolePermissionsTable.php / RolePermissionsTable.php
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class TRUE_DUPLICATE. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `role_permissions`
    WHERE 1 = 1
    GROUP BY `role_id`, `permission_id`
    HAVING COUNT(*) > 1
) AS grouped;

-- DI-E058 | Composite primary key
-- Expected: No groups for a proven unique key. Review candidates independently.
-- Source: UserPermissionsTable.php / UserPermissionsTable.php
-- Preconditions: Confirm columns and active filter; replace 2000-01-01 / 2000-02-01 with approved interval when present.
-- Cost: GROUP BY scans selected rows; review index and range.
-- Interpret: Class TRUE_DUPLICATE. Counts only. Collation follows source column.
SELECT COUNT(*) AS duplicate_groups,
    COALESCE(SUM(group_size), 0) AS rows_in_groups,
    COALESCE(SUM(group_size - 1), 0) AS excess_rows
FROM (
    SELECT COUNT(*) AS group_size
    FROM `user_permissions`
    WHERE 1 = 1
    GROUP BY `user_id`, `permission_id`
    HAVING COUNT(*) > 1
) AS grouped;
