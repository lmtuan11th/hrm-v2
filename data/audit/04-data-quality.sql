-- Phase 16.4, reference schema data/reference/hrm.sql. Counts or metadata only.
-- NEEDS_CONTROLLED_EXECUTION. Review each statement on an approved read-only target.
-- Confirm alias, host, DATABASE(), driver/version, grants and expected columns first.
-- Select statements individually. For large tables, use an approved snapshot and narrow slices.
-- No statement in this directory has been executed on the shared runtime database.

-- DI-C-HIERARCHY | Root, missing parent, archived parent and self-parent
-- Expected: No self-parent or missing positive parent
-- Source: OrgStructuresTable::buildRules and Phase 9 mapping
-- Preconditions: Scope id range before execution. NULL and 0 represent legacy root.
-- Cost: Indexed parent join; select id range.
-- Interpret: Archived parent may be retained for history.
SELECT
    COALESCE(SUM(CASE WHEN c.parent_id IS NULL OR c.parent_id = 0 THEN 1 ELSE 0 END), 0) AS legacy_or_null_root,
    COALESCE(SUM(CASE WHEN c.parent_id = c.id THEN 1 ELSE 0 END), 0) AS self_parent,
    COALESCE(SUM(CASE WHEN c.parent_id > 0 AND p.id IS NULL THEN 1 ELSE 0 END), 0) AS parent_not_found,
    COALESCE(SUM(CASE WHEN c.parent_id > 0 AND p.is_deleted = 1 THEN 1 ELSE 0 END), 0) AS parent_deleted,
    COALESCE(SUM(CASE WHEN c.date_end < c.date_start THEN 1 ELSE 0 END), 0) AS reverse_effective_period,
    COALESCE(SUM(CASE WHEN c.parent_id > 0 AND p.id IS NOT NULL AND c.org_structure_level <= p.org_structure_level THEN 1 ELSE 0 END), 0) AS level_review
FROM org_structures AS c
LEFT JOIN org_structures AS p ON p.id = c.parent_id
WHERE c.id BETWEEN 1 AND 10000;

-- DI-C-CYCLES | Find cycles along organization parent paths
-- Expected: cycle_paths = 0
-- Source: OrgStructuresTable parent validation
-- Preconditions: MySQL 8+ recursive CTE support. Review seed id bounds.
-- Cost: At most 32 hops per seed. Up to 10000 seeds.
-- Interpret: A depth-capped path needs separate traversal, and is not evidence of a cycle.
WITH RECURSIVE walk AS (
    SELECT id AS seed, parent_id, 0 AS depth,
        CAST(CONCAT(',', id, ',') AS CHAR(1024)) AS path, 0 AS cycle_found
    FROM org_structures
    WHERE id BETWEEN 1 AND 10000 AND parent_id > 0
    UNION ALL
    SELECT w.seed, p.parent_id, w.depth + 1,
        CONCAT(w.path, p.id, ','),
        CASE WHEN LOCATE(CONCAT(',', p.id, ','), w.path) > 0 THEN 1 ELSE 0 END
    FROM walk AS w
    JOIN org_structures AS p ON p.id = w.parent_id
    WHERE w.depth < 32 AND w.cycle_found = 0 AND p.id > 0
)
SELECT
    COUNT(DISTINCT CASE WHEN cycle_found = 1 THEN seed END) AS cycle_paths,
    COUNT(DISTINCT CASE WHEN depth = 32 AND cycle_found = 0 AND parent_id > 0 THEN seed END) AS capped_paths
FROM walk;

-- DI-D-EMPLOYEES | Check employee lifecycle dates and history coverage
-- Expected: Inspect anomaly counters; absent history can be valid
-- Source: EmployeesTable, work-history-management.md
-- Preconditions: Apply id bounds for production-sized snapshots.
-- Cost: Full employee scan with indexed WorkHistory lookup.
-- Interpret: Missing or multiple history rows require policy by lifecycle.
SELECT
    COALESCE(SUM(CASE WHEN e.code IS NULL OR TRIM(e.code) = '' THEN 1 ELSE 0 END), 0) AS blank_code,
    COALESCE(SUM(CASE WHEN e.status IS NULL OR TRIM(e.status) = '' THEN 1 ELSE 0 END), 0) AS missing_status,
    COALESCE(SUM(CASE WHEN e.date_quit < e.date_employment THEN 1 ELSE 0 END), 0) AS quit_before_hire,
    COALESCE(SUM(CASE WHEN e.date_expiry_passport < e.date_passport THEN 1 ELSE 0 END), 0) AS passport_date_order,
    COALESCE(SUM(CASE WHEN h.active_history_count IS NULL THEN 1 ELSE 0 END), 0) AS employees_without_active_history,
    COALESCE(SUM(CASE WHEN h.active_history_count > 1 THEN 1 ELSE 0 END), 0) AS employees_with_multiple_history_rows
FROM employees AS e
LEFT JOIN (
    SELECT employee_id, COUNT(*) AS active_history_count
    FROM work_histories
    WHERE is_deleted = 0 OR is_deleted IS NULL
    GROUP BY employee_id
) AS h ON h.employee_id = e.id
WHERE e.is_deleted = 0;

-- DI-D-HISTORY | Check history date validity and explicit period ordering
-- Expected: Review missing dates and reverse chronology independently
-- Source: WorkHistoriesTable and AttendanceLegacyRoster
-- Preconditions: Interpret date_expiry versus resolver at Phase 16.6.
-- Cost: Scan work_histories.
-- Interpret: A gap or a tie does not establish a broken history link.
SELECT
    COALESCE(SUM(CASE WHEN date_effective IS NULL THEN 1 ELSE 0 END), 0) AS missing_effective,
    COALESCE(SUM(CASE WHEN CAST(date_effective AS CHAR(19)) LIKE '0000-%' THEN 1 ELSE 0 END), 0) AS zero_effective,
    COALESCE(SUM(CASE WHEN date_expiry < date_effective THEN 1 ELSE 0 END), 0) AS expiry_before_effective,
    COALESCE(SUM(CASE WHEN date_quit < date_effective THEN 1 ELSE 0 END), 0) AS quit_before_effective
FROM work_histories
WHERE (is_deleted = 0 OR is_deleted IS NULL);

-- DI-D-HISTORY-OVERLAP | Candidate overlapping explicit WorkHistory intervals
-- Expected: Review active matches with owner
-- Source: WorkHistories DDL date_effective/date_expiry; AttendanceLegacyRoster
-- Preconditions: Set approved employee range. Open end and future snapshots excluded.
-- Cost: Pair match per employee; use small range.
-- Interpret: Overlap can be valid and requires effective history policy.
SELECT COUNT(*) AS overlapping_explicit_pairs
FROM work_histories AS a
JOIN work_histories AS b ON b.employee_id = a.employee_id AND b.id > a.id
WHERE a.employee_id BETWEEN 1 AND 1000
    AND (a.is_deleted = 0 OR a.is_deleted IS NULL)
    AND (b.is_deleted = 0 OR b.is_deleted IS NULL)
    AND a.date_expiry >= a.date_effective AND b.date_expiry >= b.date_effective
    AND a.date_effective <= b.date_expiry AND b.date_effective <= a.date_expiry;

-- DI-D-RECORDS | Employee records with blank business references or reversed periods
-- Expected: Review aggregates by document category
-- Source: Phase 7 review; EmployeeProfessionalRecordsTest
-- Preconditions: Use business scope for expiry and bank semantics.
-- Cost: Four table scans, run separately on large snapshots.
-- Interpret: Empty bank account may be valid for cash; no account number is returned.
SELECT 'bank_accounts' AS category, COUNT(*) AS total_rows,
    COALESCE(SUM(CASE WHEN account_no IS NULL OR TRIM(account_no) = '' THEN 1 ELSE 0 END), 0) AS blank_primary_account,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS null_delete_flag
FROM employee_bank_accounts;

-- DI-D-CERTIFICATES | Employee reference presence in certificates
-- Expected: Review missing keys against legacy scope
-- Source: EmployeeCertificatesTable and DDL
-- Preconditions: Confirm employee_certificates exists
-- Cost: Scan certificates only
-- Interpret: Missing employee and missing parent are separate checks
SELECT 'certificates' AS category, COUNT(*) AS total_rows,
    COALESCE(SUM(CASE WHEN employee_id IS NULL OR employee_id <= 0 THEN 1 ELSE 0 END), 0) AS missing_employee_reference
FROM employee_certificates;

-- DI-D-QUALIFICATIONS | Employee reference presence in qualifications
-- Expected: Review missing keys against legacy scope
-- Source: EmployeeQualificationsTable and DDL
-- Preconditions: Confirm employee_qualifications exists
-- Cost: Scan qualifications only
-- Interpret: Missing employee and missing parent are separate checks
SELECT 'qualifications' AS category, COUNT(*) AS total_rows,
    COALESCE(SUM(CASE WHEN employee_id IS NULL OR employee_id <= 0 THEN 1 ELSE 0 END), 0) AS missing_employee_reference
FROM employee_qualifications;

-- DI-D-DOCUMENT-REQUESTS | Employee reference presence in requests
-- Expected: Review missing keys against legacy scope
-- Source: EmployeeDocumentRequestsTable and DDL
-- Preconditions: Confirm employee_document_requests exists
-- Cost: Scan requests only
-- Interpret: Missing employee and missing parent are separate checks
SELECT 'document_requests' AS category, COUNT(*) AS total_rows,
    COALESCE(SUM(CASE WHEN employee_id IS NULL OR employee_id <= 0 THEN 1 ELSE 0 END), 0) AS missing_employee_reference
FROM employee_document_requests;

-- DI-D-CONTRACTS | Compare employee and rank context and contract date order
-- Expected: Zero cross-employee or wrong-rank links after legacy review
-- Source: ContractsController, AppendixContractsController, ContractInputService
-- Preconditions: Current hrm DDL and referenced tables. Include legacy nullable IDs.
-- Cost: One contract scan and indexed target probes.
-- Interpret: An archived parent can be valid. Reverse date and actor review require verified business rules.
SELECT
    COALESCE(SUM(CASE WHEN c.date_end < c.date_start THEN 1 ELSE 0 END), 0) AS reversed_dates,
    COALESCE(SUM(CASE WHEN h.id IS NOT NULL AND h.employee_id <> c.employee_id THEN 1 ELSE 0 END), 0) AS history_employee_mismatch,
    COALESCE(SUM(CASE WHEN d.id IS NOT NULL AND d.salary_rank_id <> c.salary_rank_id THEN 1 ELSE 0 END), 0) AS salary_rank_mismatch
FROM contracts AS c
LEFT JOIN work_histories AS h ON h.id = c.work_history_id
LEFT JOIN salary_rank_details AS d ON d.id = c.salary_rank_detail_id
WHERE c.is_deleted = 0;

-- DI-D-APPENDIX | Compare employee and rank context and contract date order
-- Expected: Zero cross-employee or wrong-rank links after legacy review
-- Source: ContractsController, AppendixContractsController, ContractInputService
-- Preconditions: Current hrm DDL and referenced tables. Include legacy nullable IDs.
-- Cost: One contract scan and indexed target probes.
-- Interpret: An archived parent can be valid. Reverse date and actor review require verified business rules.
SELECT
    COALESCE(SUM(CASE WHEN c.date_end < c.date_effect THEN 1 ELSE 0 END), 0) AS reversed_dates,
    COALESCE(SUM(CASE WHEN h.id IS NOT NULL AND h.employee_id <> c.employee_id THEN 1 ELSE 0 END), 0) AS history_employee_mismatch,
    COALESCE(SUM(CASE WHEN d.id IS NOT NULL AND d.salary_rank_id <> c.salary_rank_id THEN 1 ELSE 0 END), 0) AS salary_rank_mismatch,
    COALESCE(SUM(CASE WHEN p.id IS NOT NULL AND c.employee_id <> p.employee_id THEN 1 ELSE 0 END), 0) AS contract_employee_mismatch
FROM appendix_contracts AS c
LEFT JOIN work_histories AS h ON h.id = c.work_history_id
LEFT JOIN salary_rank_details AS d ON d.id = c.salary_rank_detail_id
LEFT JOIN contracts AS p ON p.id = c.contract_id
WHERE c.is_deleted = 0;

-- DI-D-CONFIG | Configuration candidates for date/time review
-- Expected: No reversed roster date ordering; overnight shifts counted separately
-- Source: RostersTable, AttendanceLegacyRoster, ShiftsTable
-- Preconditions: Interpret off/overnight exceptions and effective config.
-- Cost: Small reference scans; verify row counts.
-- Interpret: shift time_end earlier than time_start may be a valid overnight shift.
SELECT
    COALESCE(SUM(CASE WHEN date_start IS NULL THEN 1 ELSE 0 END), 0) AS missing_start,
    COALESCE(SUM(CASE WHEN date_end < date_start THEN 1 ELSE 0 END), 0) AS reversed_windows
FROM rosters
WHERE (is_deleted = 0 OR is_deleted IS NULL);

-- DI-D-SHIFTS | Shift clock and duration diagnostics
-- Expected: Review missing bounds and negative hours
-- Source: ShiftsTable and AttendanceLegacyRoster
-- Preconditions: Confirm active filter and current schema
-- Cost: Scan shifts only
-- Interpret: End before start can be an overnight shift
SELECT
    COALESCE(SUM(CASE WHEN time_start IS NULL OR time_end IS NULL THEN 1 ELSE 0 END), 0) AS missing_clock_bound,
    COALESCE(SUM(CASE WHEN time_end < time_start THEN 1 ELSE 0 END), 0) AS overnight_shift_candidates,
    COALESCE(SUM(CASE WHEN work_hours < 0 OR paid_hours < 0 THEN 1 ELSE 0 END), 0) AS negative_hours
FROM shifts
WHERE (is_deleted = 0 OR is_deleted IS NULL);

-- DI-D-LEAVE-OT | Check Leave range and Approved overtime numeric candidates
-- Expected: Zero reverse Leave ranges; report negative OT slots for review
-- Source: LeaveDaysTable, OvertimesTable::SLOTS, P16-07
-- Preconditions: Use an approved snapshot. Replace the 2000-01-01 / 2000-02-01 sample bounds with the target month.
-- Cost: Date filters on legacy indexes if usable.
-- Interpret: Overnight overtime times and overlaps can be legitimate.
SELECT
    COALESCE(SUM(CASE WHEN date_end < date_start THEN 1 ELSE 0 END), 0) AS reversed_leave_date,
    COALESCE(SUM(CASE WHEN leave_type_id IS NULL OR leave_type_id <= 0 THEN 1 ELSE 0 END), 0) AS leave_type_missing
FROM leave_days
WHERE date_start >= '2000-01-01' AND date_start < '2000-02-01' AND is_deleted = 0;

-- DI-D-OT-SLOTS | Approved overtime slot integrity
-- Expected: Review negative and reversed indicators
-- Source: OvertimesTable and P16-07
-- Preconditions: Replace date bounds with approved month
-- Cost: Bounded date scan
-- Interpret: Time order may be valid overnight
SELECT
    COALESCE(SUM(CASE WHEN approved_hours < 0 THEN 1 ELSE 0 END), 0) AS negative_approved_hours,
    COALESCE(SUM(CASE WHEN register_hours1 < 0 OR register_hours2 < 0 OR register_hours3 < 0 OR register_hours4 < 0 THEN 1 ELSE 0 END), 0) AS negative_registered_slot,
    COALESCE(SUM(CASE WHEN out_time < in_time THEN 1 ELSE 0 END), 0) AS time_order_candidates
FROM overtimes
WHERE work_date >= '2000-01-01' AND work_date < '2000-02-01'
    AND status = 'Approved' AND (is_deleted = 0 OR is_deleted IS NULL);

-- DI-D-DUTY | Check adjustment employee and attendance linkage
-- Expected: Zero employee mismatch for a valid parent/snapshot
-- Source: AttendanceCalculationService::saveEmployee, DutyCreditEngine
-- Preconditions: Use an approved snapshot. Replace the 2000-01-01 / 2000-02-01 sample bounds with the target month.
-- Cost: Date filter and indexed parent lookups.
-- Interpret: Nullable attendance_id may denote a temporary or historical state; review producer.
SELECT
    COALESCE(SUM(CASE WHEN r.id IS NOT NULL AND a.employee_id <> r.employee_id THEN 1 ELSE 0 END), 0) AS rest_employee_mismatch,
    COALESCE(SUM(CASE WHEN h.id IS NOT NULL AND a.employee_id <> h.employee_id THEN 1 ELSE 0 END), 0) AS attendance_employee_mismatch,
    COALESCE(SUM(CASE WHEN a.attendance_id IS NULL THEN 1 ELSE 0 END), 0) AS detached_snapshots,
    COALESCE(SUM(CASE WHEN h.is_deleted = 1 THEN 1 ELSE 0 END), 0) AS archived_attendance_links
FROM duty_daily_adjustments AS a
LEFT JOIN duty_rests AS r ON r.id = a.duty_rest_id
LEFT JOIN attendances AS h ON h.id = a.attendance_id
WHERE a.work_date >= '2000-01-01' AND a.work_date < '2000-02-01'
    AND (a.is_deleted = 0 OR a.is_deleted IS NULL);

-- DI-D-LOGS | Check raw log initialization and card/employee mapping exposure
-- Expected: Report counts, assess late arrival only with verified source writer
-- Source: AttendanceLogsTable, WorkdayAnalysisService
-- Preconditions: Replace id bounds with approved slice. Bound by id to include missing timestamps.
-- Cost: Primary key range and count only.
-- Interpret: Card code and machine number values are not exported.
SELECT
    COALESCE(SUM(CASE WHEN time_log IS NULL THEN 1 ELSE 0 END), 0) AS missing_timestamp,
    COALESCE(SUM(CASE WHEN CAST(time_log AS CHAR(19)) LIKE '0000-%' THEN 1 ELSE 0 END), 0) AS zero_timestamp,
    COALESCE(SUM(CASE WHEN employee_id IS NULL OR employee_id <= 0 THEN 1 ELSE 0 END), 0) AS missing_employee_id,
    COALESCE(SUM(CASE WHEN card_code IS NULL OR TRIM(card_code) = '' THEN 1 ELSE 0 END), 0) AS blank_card_code
FROM attendance_logs
WHERE id BETWEEN 1 AND 10000;

-- DI-D-WORKDAYS | Check Manual/Machine envelope and time anomalies
-- Expected: Preserve Manual records and verify unusual status values
-- Source: WorkdaysTable, WorkdayAnalysisService
-- Preconditions: Replace id bounds with approved slice.
-- Cost: Primary key range, no join.
-- Interpret: Negative or reversed timestamps are candidates. Compare workday status and shifts.
SELECT
    COALESCE(SUM(CASE WHEN work_date IS NULL THEN 1 ELSE 0 END), 0) AS missing_work_date,
    COALESCE(SUM(CASE WHEN CAST(work_date AS CHAR(19)) LIKE '0000-%' THEN 1 ELSE 0 END), 0) AS zero_work_date,
    COALESCE(SUM(CASE WHEN status IS NULL OR status NOT IN ('Manual', 'Machine') THEN 1 ELSE 0 END), 0) AS status_review,
    COALESCE(SUM(CASE WHEN work_hours < 0 THEN 1 ELSE 0 END), 0) AS negative_work_hours,
    COALESCE(SUM(CASE WHEN out_time < in_time THEN 1 ELSE 0 END), 0) AS reversed_full_timestamps,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS null_delete_flag
FROM workdays
WHERE id BETWEEN 1 AND 10000;

-- DI-D-RESULT | Check Attendance header and work input existence
-- Expected: Candidate headers missing intermediate data need context
-- Source: AttendanceCalculationService and field mapping
-- Preconditions: Use an approved snapshot. Replace the 2000-01-01 / 2000-02-01 sample bounds with the target month.
-- Cost: Indexed employee/month checks recommended.
-- Interpret: Existence review only. Attendance periods may cross month and manual results can lack Workdays.
SELECT
    COALESCE(SUM(CASE WHEN a.work_history_id IS NULL THEN 1 ELSE 0 END), 0) AS missing_history_context,
    COALESCE(SUM(CASE WHEN NOT EXISTS (SELECT 1 FROM attendance_items AS i WHERE i.attendance_id = a.id AND (i.is_deleted = 0 OR i.is_deleted IS NULL)) THEN 1 ELSE 0 END), 0) AS headers_without_active_items,
    COALESCE(SUM(CASE WHEN NOT EXISTS (SELECT 1 FROM workdays AS w WHERE w.employee_id = a.employee_id AND w.work_date >= '2000-01-01' AND w.work_date < '2000-02-01' AND (w.is_deleted = 0 OR w.is_deleted IS NULL)) THEN 1 ELSE 0 END), 0) AS headers_without_calendar_workdays,
    COALESCE(SUM(CASE WHEN a.paid_work_day IS NULL THEN 1 ELSE 0 END), 0) AS missing_paid_work_day
FROM attendances AS a
WHERE a.attendance_month >= '2000-01-01' AND a.attendance_month < '2000-02-01'
    AND (a.is_deleted = 0 OR a.is_deleted IS NULL);

-- DI-E-FLAG-APP_CONTRACT_TYPES | Check delete flag distribution in app_contract_types
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `app_contract_types`;

-- DI-E-FLAG-APPENDIX_CONTRACTS | Check delete flag distribution in appendix_contracts
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `appendix_contracts`;

-- DI-E-FLAG-ATT_GRADE_TYPES | Check delete flag distribution in att_grade_types
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `att_grade_types`;

-- DI-E-FLAG-ATT_GRADES | Check delete flag distribution in att_grades
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `att_grades`;

-- DI-E-FLAG-ATTENDANCE_ITEMS | Check delete flag distribution in attendance_items
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `attendance_items`;

-- DI-E-FLAG-ATTENDANCE_LOGS | Check delete flag distribution in attendance_logs
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `attendance_logs`;

-- DI-E-FLAG-ATTENDANCES | Check delete flag distribution in attendances
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `attendances`;

-- DI-E-FLAG-BANKS | Check delete flag distribution in banks
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `banks`;

-- DI-E-FLAG-BUSINESS_TRIP_COSTS | Check delete flag distribution in business_trip_costs
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `business_trip_costs`;

-- DI-E-FLAG-BUSINESS_TRIP_EMPLOYEES | Check delete flag distribution in business_trip_employees
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `business_trip_employees`;

-- DI-E-FLAG-BUSINESS_TRIPS | Check delete flag distribution in business_trips
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `business_trips`;

-- DI-E-FLAG-CANDIDATES | Check delete flag distribution in candidates
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `candidates`;

-- DI-E-FLAG-COMPANIES | Check delete flag distribution in companies
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `companies`;

-- DI-E-FLAG-CONTRACT_TYPES | Check delete flag distribution in contract_types
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `contract_types`;

-- DI-E-FLAG-CONTRACTS | Check delete flag distribution in contracts
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `contracts`;

-- DI-E-FLAG-COST_CENTERS | Check delete flag distribution in cost_centers
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `cost_centers`;

-- DI-E-FLAG-COUNTRIES | Check delete flag distribution in countries
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `countries`;

-- DI-E-FLAG-DEMO_CATEGORIES | Check delete flag distribution in demo_categories
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `demo_categories`;

-- DI-E-FLAG-DISCIPLINE_TYPES | Check delete flag distribution in discipline_types
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `discipline_types`;

-- DI-E-FLAG-DISCIPLINES | Check delete flag distribution in disciplines
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `disciplines`;

-- DI-E-FLAG-DISTRICTS | Check delete flag distribution in districts
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `districts`;

-- DI-E-FLAG-DOCUMENT_REQUESTS | Check delete flag distribution in document_requests
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `document_requests`;

-- DI-E-FLAG-DUTY_CREDIT_RULES | Check delete flag distribution in duty_credit_rules
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `duty_credit_rules`;

-- DI-E-FLAG-DUTY_DAILY_ADJUSTMENTS | Check delete flag distribution in duty_daily_adjustments
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `duty_daily_adjustments`;

-- DI-E-FLAG-DUTY_POLICIES | Check delete flag distribution in duty_policies
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `duty_policies`;

-- DI-E-FLAG-DUTY_RESTS | Check delete flag distribution in duty_rests
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `duty_rests`;

-- DI-E-FLAG-DUTY_TYPES | Check delete flag distribution in duty_types
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `duty_types`;

-- DI-E-FLAG-EDUCATIONS | Check delete flag distribution in educations
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `educations`;

-- DI-E-FLAG-EMPLOYEE_BANK_ACCOUNTS | Check delete flag distribution in employee_bank_accounts
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `employee_bank_accounts`;

-- DI-E-FLAG-EMPLOYEE_CERTIFICATES | Check delete flag distribution in employee_certificates
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `employee_certificates`;

-- DI-E-FLAG-EMPLOYEE_DOCUMENT_REQUESTS | Check delete flag distribution in employee_document_requests
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `employee_document_requests`;

-- DI-E-FLAG-EMPLOYEE_DUTIES | Check delete flag distribution in employee_duties
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `employee_duties`;

-- DI-E-FLAG-EMPLOYEE_GROUPS | Check delete flag distribution in employee_groups
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `employee_groups`;

-- DI-E-FLAG-EMPLOYEE_LEVELS | Check delete flag distribution in employee_levels
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `employee_levels`;

-- DI-E-FLAG-EMPLOYEE_QUALIFICATIONS | Check delete flag distribution in employee_qualifications
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `employee_qualifications`;

-- DI-E-FLAG-EMPLOYEE_TYPES | Check delete flag distribution in employee_types
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `employee_types`;

-- DI-E-FLAG-EMPLOYEES | Check delete flag distribution in employees
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `employees`;

-- DI-E-FLAG-ETHNICS | Check delete flag distribution in ethnics
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `ethnics`;

-- DI-E-FLAG-FAULT_TYPES | Check delete flag distribution in fault_types
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `fault_types`;

-- DI-E-FLAG-GRADUATIONS | Check delete flag distribution in graduations
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `graduations`;

-- DI-E-FLAG-HOLIDAYS | Check delete flag distribution in holidays
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `holidays`;

-- DI-E-FLAG-JOB_TITLES | Check delete flag distribution in job_titles
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `job_titles`;

-- DI-E-FLAG-LABOR_FORMS | Check delete flag distribution in labor_forms
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `labor_forms`;

-- DI-E-FLAG-LABOR_TYPES | Check delete flag distribution in labor_types
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `labor_types`;

-- DI-E-FLAG-LEAVE_DAYS | Check delete flag distribution in leave_days
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `leave_days`;

-- DI-E-FLAG-LEAVE_TYPES | Check delete flag distribution in leave_types
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `leave_types`;

-- DI-E-FLAG-LOCATIONS | Check delete flag distribution in locations
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `locations`;

-- DI-E-FLAG-MATERNITIES | Check delete flag distribution in maternities
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `maternities`;

-- DI-E-FLAG-NATIONALITIES | Check delete flag distribution in nationalities
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `nationalities`;

-- DI-E-FLAG-ORG_ROSTERS | Check delete flag distribution in org_rosters
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `org_rosters`;

-- DI-E-FLAG-ORG_STRUCTURES | Check delete flag distribution in org_structures
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `org_structures`;

-- DI-E-FLAG-OVERTIME_TYPES | Check delete flag distribution in overtime_types
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `overtime_types`;

-- DI-E-FLAG-OVERTIMES | Check delete flag distribution in overtimes
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `overtimes`;

-- DI-E-FLAG-PAYROLL_GROUPS | Check delete flag distribution in payroll_groups
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `payroll_groups`;

-- DI-E-FLAG-PAYROLL_TABLES | Check delete flag distribution in payroll_tables
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `payroll_tables`;

-- DI-E-FLAG-POSITIONS | Check delete flag distribution in positions
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `positions`;

-- DI-E-FLAG-PREGNANCIES | Check delete flag distribution in pregnancies
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `pregnancies`;

-- DI-E-FLAG-PROVINCES | Check delete flag distribution in provinces
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `provinces`;

-- DI-E-FLAG-REASON_RESIGNS | Check delete flag distribution in reason_resigns
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `reason_resigns`;

-- DI-E-FLAG-REGIONS | Check delete flag distribution in regions
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `regions`;

-- DI-E-FLAG-RELIGIONS | Check delete flag distribution in religions
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `religions`;

-- DI-E-FLAG-REWARD_TYPES | Check delete flag distribution in reward_types
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `reward_types`;

-- DI-E-FLAG-REWARDS | Check delete flag distribution in rewards
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `rewards`;

-- DI-E-FLAG-ROSTERS | Check delete flag distribution in rosters
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `rosters`;

-- DI-E-FLAG-SALARY_RANK_DETAILS | Check delete flag distribution in salary_rank_details
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `salary_rank_details`;

-- DI-E-FLAG-SALARY_RANKS | Check delete flag distribution in salary_ranks
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `salary_ranks`;

-- DI-E-FLAG-SHIFTS | Check delete flag distribution in shifts
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `shifts`;

-- DI-E-FLAG-WARDS | Check delete flag distribution in wards
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `wards`;

-- DI-E-FLAG-WORK_HISTORIES | Check delete flag distribution in work_histories
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `work_histories`;

-- DI-E-FLAG-WORKDAYS | Check delete flag distribution in workdays
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `workdays`;

-- DI-E-FLAG-CURRENCIES | Check delete flag distribution in currencies
-- Expected: Flag 0/1 plus NULL according to consumer; other values reviewed
-- Source: phase-16-04-database-integrity-review.md and DDL
-- Preconditions: Use verified table schema and active semantics.
-- Cost: One table scan. Slice large tables by primary key.
-- Interpret: NULL and non-binary flags are separate. Historical rows may be expected.
SELECT
    COALESCE(SUM(CASE WHEN is_deleted = 0 THEN 1 ELSE 0 END), 0) AS flag_zero,
    COALESCE(SUM(CASE WHEN is_deleted = 1 THEN 1 ELSE 0 END), 0) AS flag_one,
    COALESCE(SUM(CASE WHEN is_deleted IS NULL THEN 1 ELSE 0 END), 0) AS flag_null,
    COALESCE(SUM(CASE WHEN is_deleted NOT IN (0, 1) THEN 1 ELSE 0 END), 0) AS flag_other
FROM `currencies`;
