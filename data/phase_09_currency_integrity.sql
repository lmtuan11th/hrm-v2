-- Phase 9 diagnostics only. Requires a verified loopback hrm database, including the currencies table.
-- Use the same aggregate semantics as phase_09_integrity.sql. Output contains counts only.
-- Tham chiếu tiền tệ
WITH checks (reference_name, checked_rows, null_values, zero_values, negative_values, orphan_values, deleted_targets, null_delete_flags) AS (
    SELECT 'appendix_contracts.salary_currency_id -> currencies', COUNT(*),
        COALESCE(SUM(s.salary_currency_id IS NULL), 0), COALESCE(SUM(s.salary_currency_id = 0), 0), COALESCE(SUM(s.salary_currency_id < 0), 0),
        COALESCE(SUM(s.salary_currency_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM appendix_contracts AS s LEFT JOIN currencies AS t ON t.id = s.salary_currency_id
    UNION ALL
    SELECT 'appendix_contracts.ins_sal_currency_id -> currencies', COUNT(*),
        COALESCE(SUM(s.ins_sal_currency_id IS NULL), 0), COALESCE(SUM(s.ins_sal_currency_id = 0), 0), COALESCE(SUM(s.ins_sal_currency_id < 0), 0),
        COALESCE(SUM(s.ins_sal_currency_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM appendix_contracts AS s LEFT JOIN currencies AS t ON t.id = s.ins_sal_currency_id
    UNION ALL
    SELECT 'appendix_contracts.allowance_currency_id1 -> currencies', COUNT(*),
        COALESCE(SUM(s.allowance_currency_id1 IS NULL), 0), COALESCE(SUM(s.allowance_currency_id1 = 0), 0), COALESCE(SUM(s.allowance_currency_id1 < 0), 0),
        COALESCE(SUM(s.allowance_currency_id1 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM appendix_contracts AS s LEFT JOIN currencies AS t ON t.id = s.allowance_currency_id1
    UNION ALL
    SELECT 'appendix_contracts.allowance_currency_id2 -> currencies', COUNT(*),
        COALESCE(SUM(s.allowance_currency_id2 IS NULL), 0), COALESCE(SUM(s.allowance_currency_id2 = 0), 0), COALESCE(SUM(s.allowance_currency_id2 < 0), 0),
        COALESCE(SUM(s.allowance_currency_id2 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM appendix_contracts AS s LEFT JOIN currencies AS t ON t.id = s.allowance_currency_id2
    UNION ALL
    SELECT 'appendix_contracts.allowance_currency_id3 -> currencies', COUNT(*),
        COALESCE(SUM(s.allowance_currency_id3 IS NULL), 0), COALESCE(SUM(s.allowance_currency_id3 = 0), 0), COALESCE(SUM(s.allowance_currency_id3 < 0), 0),
        COALESCE(SUM(s.allowance_currency_id3 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM appendix_contracts AS s LEFT JOIN currencies AS t ON t.id = s.allowance_currency_id3
    UNION ALL
    SELECT 'appendix_contracts.allowance_currency_id4 -> currencies', COUNT(*),
        COALESCE(SUM(s.allowance_currency_id4 IS NULL), 0), COALESCE(SUM(s.allowance_currency_id4 = 0), 0), COALESCE(SUM(s.allowance_currency_id4 < 0), 0),
        COALESCE(SUM(s.allowance_currency_id4 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM appendix_contracts AS s LEFT JOIN currencies AS t ON t.id = s.allowance_currency_id4
    UNION ALL
    SELECT 'appendix_contracts.allowance_currency_id5 -> currencies', COUNT(*),
        COALESCE(SUM(s.allowance_currency_id5 IS NULL), 0), COALESCE(SUM(s.allowance_currency_id5 = 0), 0), COALESCE(SUM(s.allowance_currency_id5 < 0), 0),
        COALESCE(SUM(s.allowance_currency_id5 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM appendix_contracts AS s LEFT JOIN currencies AS t ON t.id = s.allowance_currency_id5
    UNION ALL
    SELECT 'appendix_contracts.allowance_currency_id6 -> currencies', COUNT(*),
        COALESCE(SUM(s.allowance_currency_id6 IS NULL), 0), COALESCE(SUM(s.allowance_currency_id6 = 0), 0), COALESCE(SUM(s.allowance_currency_id6 < 0), 0),
        COALESCE(SUM(s.allowance_currency_id6 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM appendix_contracts AS s LEFT JOIN currencies AS t ON t.id = s.allowance_currency_id6
    UNION ALL
    SELECT 'appendix_contracts.allowance_currency_id7 -> currencies', COUNT(*),
        COALESCE(SUM(s.allowance_currency_id7 IS NULL), 0), COALESCE(SUM(s.allowance_currency_id7 = 0), 0), COALESCE(SUM(s.allowance_currency_id7 < 0), 0),
        COALESCE(SUM(s.allowance_currency_id7 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM appendix_contracts AS s LEFT JOIN currencies AS t ON t.id = s.allowance_currency_id7
    UNION ALL
    SELECT 'appendix_contracts.allowance_currency_id8 -> currencies', COUNT(*),
        COALESCE(SUM(s.allowance_currency_id8 IS NULL), 0), COALESCE(SUM(s.allowance_currency_id8 = 0), 0), COALESCE(SUM(s.allowance_currency_id8 < 0), 0),
        COALESCE(SUM(s.allowance_currency_id8 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM appendix_contracts AS s LEFT JOIN currencies AS t ON t.id = s.allowance_currency_id8
    UNION ALL
    SELECT 'appendix_contracts.allowance_currency_id9 -> currencies', COUNT(*),
        COALESCE(SUM(s.allowance_currency_id9 IS NULL), 0), COALESCE(SUM(s.allowance_currency_id9 = 0), 0), COALESCE(SUM(s.allowance_currency_id9 < 0), 0),
        COALESCE(SUM(s.allowance_currency_id9 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM appendix_contracts AS s LEFT JOIN currencies AS t ON t.id = s.allowance_currency_id9
    UNION ALL
    SELECT 'business_trip_costs.currency_id -> currencies', COUNT(*),
        COALESCE(SUM(s.currency_id IS NULL), 0), COALESCE(SUM(s.currency_id = 0), 0), COALESCE(SUM(s.currency_id < 0), 0),
        COALESCE(SUM(s.currency_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM business_trip_costs AS s LEFT JOIN currencies AS t ON t.id = s.currency_id
    UNION ALL
    SELECT 'business_trip_employees.currency_id -> currencies', COUNT(*),
        COALESCE(SUM(s.currency_id IS NULL), 0), COALESCE(SUM(s.currency_id = 0), 0), COALESCE(SUM(s.currency_id < 0), 0),
        COALESCE(SUM(s.currency_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM business_trip_employees AS s LEFT JOIN currencies AS t ON t.id = s.currency_id
    UNION ALL
    SELECT 'business_trips.currency_id -> currencies', COUNT(*),
        COALESCE(SUM(s.currency_id IS NULL), 0), COALESCE(SUM(s.currency_id = 0), 0), COALESCE(SUM(s.currency_id < 0), 0),
        COALESCE(SUM(s.currency_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM business_trips AS s LEFT JOIN currencies AS t ON t.id = s.currency_id
    UNION ALL
    SELECT 'candidates.sal_current_currency_id -> currencies', COUNT(*),
        COALESCE(SUM(s.sal_current_currency_id IS NULL), 0), COALESCE(SUM(s.sal_current_currency_id = 0), 0), COALESCE(SUM(s.sal_current_currency_id < 0), 0),
        COALESCE(SUM(s.sal_current_currency_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM candidates AS s LEFT JOIN currencies AS t ON t.id = s.sal_current_currency_id
    UNION ALL
    SELECT 'candidates.sal_expect_currency_id -> currencies', COUNT(*),
        COALESCE(SUM(s.sal_expect_currency_id IS NULL), 0), COALESCE(SUM(s.sal_expect_currency_id = 0), 0), COALESCE(SUM(s.sal_expect_currency_id < 0), 0),
        COALESCE(SUM(s.sal_expect_currency_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM candidates AS s LEFT JOIN currencies AS t ON t.id = s.sal_expect_currency_id
    UNION ALL
    SELECT 'contracts.salary_currency_id -> currencies', COUNT(*),
        COALESCE(SUM(s.salary_currency_id IS NULL), 0), COALESCE(SUM(s.salary_currency_id = 0), 0), COALESCE(SUM(s.salary_currency_id < 0), 0),
        COALESCE(SUM(s.salary_currency_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM contracts AS s LEFT JOIN currencies AS t ON t.id = s.salary_currency_id
    UNION ALL
    SELECT 'contracts.ins_sal_currency_id -> currencies', COUNT(*),
        COALESCE(SUM(s.ins_sal_currency_id IS NULL), 0), COALESCE(SUM(s.ins_sal_currency_id = 0), 0), COALESCE(SUM(s.ins_sal_currency_id < 0), 0),
        COALESCE(SUM(s.ins_sal_currency_id > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM contracts AS s LEFT JOIN currencies AS t ON t.id = s.ins_sal_currency_id
    UNION ALL
    SELECT 'contracts.allowance_currency_id1 -> currencies', COUNT(*),
        COALESCE(SUM(s.allowance_currency_id1 IS NULL), 0), COALESCE(SUM(s.allowance_currency_id1 = 0), 0), COALESCE(SUM(s.allowance_currency_id1 < 0), 0),
        COALESCE(SUM(s.allowance_currency_id1 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM contracts AS s LEFT JOIN currencies AS t ON t.id = s.allowance_currency_id1
    UNION ALL
    SELECT 'contracts.allowance_currency_id2 -> currencies', COUNT(*),
        COALESCE(SUM(s.allowance_currency_id2 IS NULL), 0), COALESCE(SUM(s.allowance_currency_id2 = 0), 0), COALESCE(SUM(s.allowance_currency_id2 < 0), 0),
        COALESCE(SUM(s.allowance_currency_id2 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM contracts AS s LEFT JOIN currencies AS t ON t.id = s.allowance_currency_id2
    UNION ALL
    SELECT 'contracts.allowance_currency_id3 -> currencies', COUNT(*),
        COALESCE(SUM(s.allowance_currency_id3 IS NULL), 0), COALESCE(SUM(s.allowance_currency_id3 = 0), 0), COALESCE(SUM(s.allowance_currency_id3 < 0), 0),
        COALESCE(SUM(s.allowance_currency_id3 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM contracts AS s LEFT JOIN currencies AS t ON t.id = s.allowance_currency_id3
    UNION ALL
    SELECT 'contracts.allowance_currency_id4 -> currencies', COUNT(*),
        COALESCE(SUM(s.allowance_currency_id4 IS NULL), 0), COALESCE(SUM(s.allowance_currency_id4 = 0), 0), COALESCE(SUM(s.allowance_currency_id4 < 0), 0),
        COALESCE(SUM(s.allowance_currency_id4 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM contracts AS s LEFT JOIN currencies AS t ON t.id = s.allowance_currency_id4
    UNION ALL
    SELECT 'contracts.allowance_currency_id5 -> currencies', COUNT(*),
        COALESCE(SUM(s.allowance_currency_id5 IS NULL), 0), COALESCE(SUM(s.allowance_currency_id5 = 0), 0), COALESCE(SUM(s.allowance_currency_id5 < 0), 0),
        COALESCE(SUM(s.allowance_currency_id5 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM contracts AS s LEFT JOIN currencies AS t ON t.id = s.allowance_currency_id5
    UNION ALL
    SELECT 'contracts.allowance_currency_id6 -> currencies', COUNT(*),
        COALESCE(SUM(s.allowance_currency_id6 IS NULL), 0), COALESCE(SUM(s.allowance_currency_id6 = 0), 0), COALESCE(SUM(s.allowance_currency_id6 < 0), 0),
        COALESCE(SUM(s.allowance_currency_id6 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM contracts AS s LEFT JOIN currencies AS t ON t.id = s.allowance_currency_id6
    UNION ALL
    SELECT 'contracts.allowance_currency_id7 -> currencies', COUNT(*),
        COALESCE(SUM(s.allowance_currency_id7 IS NULL), 0), COALESCE(SUM(s.allowance_currency_id7 = 0), 0), COALESCE(SUM(s.allowance_currency_id7 < 0), 0),
        COALESCE(SUM(s.allowance_currency_id7 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM contracts AS s LEFT JOIN currencies AS t ON t.id = s.allowance_currency_id7
    UNION ALL
    SELECT 'contracts.allowance_currency_id8 -> currencies', COUNT(*),
        COALESCE(SUM(s.allowance_currency_id8 IS NULL), 0), COALESCE(SUM(s.allowance_currency_id8 = 0), 0), COALESCE(SUM(s.allowance_currency_id8 < 0), 0),
        COALESCE(SUM(s.allowance_currency_id8 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM contracts AS s LEFT JOIN currencies AS t ON t.id = s.allowance_currency_id8
    UNION ALL
    SELECT 'contracts.allowance_currency_id9 -> currencies', COUNT(*),
        COALESCE(SUM(s.allowance_currency_id9 IS NULL), 0), COALESCE(SUM(s.allowance_currency_id9 = 0), 0), COALESCE(SUM(s.allowance_currency_id9 < 0), 0),
        COALESCE(SUM(s.allowance_currency_id9 > 0 AND t.id IS NULL), 0),
        COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted = 1), 0), COALESCE(SUM(t.id IS NOT NULL AND t.is_deleted IS NULL), 0)
    FROM contracts AS s LEFT JOIN currencies AS t ON t.id = s.allowance_currency_id9
)
SELECT reference_name, checked_rows, null_values, zero_values, negative_values, orphan_values, deleted_targets, null_delete_flags
FROM checks
ORDER BY reference_name;

SELECT 'currency_active_default_count' AS finding, COUNT(*) AS affected_rows
FROM currencies WHERE is_default = 1 AND (is_deleted = 0 OR is_deleted IS NULL)
UNION ALL
SELECT 'currency_code_repeated_groups', COUNT(*) FROM (
    SELECT code FROM currencies WHERE code IS NOT NULL AND TRIM(code) <> '' GROUP BY code HAVING COUNT(*) > 1
) AS hits;
