-- Read-only. Run only against a verified hrm target. Includes soft-deleted historical records.
SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = 'hrm' AND (TABLE_NAME = 'currencies' OR COLUMN_NAME LIKE '%currency_id%')
ORDER BY TABLE_NAME, ORDINAL_POSITION;

SELECT 'contracts' AS source_table, 'salary_currency_id' AS source_field, salary_currency_id AS currency_id, COUNT(*) AS reference_count
FROM hrm.contracts
WHERE salary_currency_id IS NOT NULL
GROUP BY salary_currency_id
UNION ALL
SELECT 'contracts' AS source_table, 'ins_sal_currency_id' AS source_field, ins_sal_currency_id AS currency_id, COUNT(*) AS reference_count
FROM hrm.contracts
WHERE ins_sal_currency_id IS NOT NULL
GROUP BY ins_sal_currency_id
UNION ALL
SELECT 'contracts' AS source_table, 'allowance_currency_id1' AS source_field, allowance_currency_id1 AS currency_id, COUNT(*) AS reference_count
FROM hrm.contracts
WHERE allowance_currency_id1 IS NOT NULL
GROUP BY allowance_currency_id1
UNION ALL
SELECT 'contracts' AS source_table, 'allowance_currency_id2' AS source_field, allowance_currency_id2 AS currency_id, COUNT(*) AS reference_count
FROM hrm.contracts
WHERE allowance_currency_id2 IS NOT NULL
GROUP BY allowance_currency_id2
UNION ALL
SELECT 'contracts' AS source_table, 'allowance_currency_id3' AS source_field, allowance_currency_id3 AS currency_id, COUNT(*) AS reference_count
FROM hrm.contracts
WHERE allowance_currency_id3 IS NOT NULL
GROUP BY allowance_currency_id3
UNION ALL
SELECT 'contracts' AS source_table, 'allowance_currency_id4' AS source_field, allowance_currency_id4 AS currency_id, COUNT(*) AS reference_count
FROM hrm.contracts
WHERE allowance_currency_id4 IS NOT NULL
GROUP BY allowance_currency_id4
UNION ALL
SELECT 'contracts' AS source_table, 'allowance_currency_id5' AS source_field, allowance_currency_id5 AS currency_id, COUNT(*) AS reference_count
FROM hrm.contracts
WHERE allowance_currency_id5 IS NOT NULL
GROUP BY allowance_currency_id5
UNION ALL
SELECT 'contracts' AS source_table, 'allowance_currency_id6' AS source_field, allowance_currency_id6 AS currency_id, COUNT(*) AS reference_count
FROM hrm.contracts
WHERE allowance_currency_id6 IS NOT NULL
GROUP BY allowance_currency_id6
UNION ALL
SELECT 'contracts' AS source_table, 'allowance_currency_id7' AS source_field, allowance_currency_id7 AS currency_id, COUNT(*) AS reference_count
FROM hrm.contracts
WHERE allowance_currency_id7 IS NOT NULL
GROUP BY allowance_currency_id7
UNION ALL
SELECT 'contracts' AS source_table, 'allowance_currency_id8' AS source_field, allowance_currency_id8 AS currency_id, COUNT(*) AS reference_count
FROM hrm.contracts
WHERE allowance_currency_id8 IS NOT NULL
GROUP BY allowance_currency_id8
UNION ALL
SELECT 'contracts' AS source_table, 'allowance_currency_id9' AS source_field, allowance_currency_id9 AS currency_id, COUNT(*) AS reference_count
FROM hrm.contracts
WHERE allowance_currency_id9 IS NOT NULL
GROUP BY allowance_currency_id9
UNION ALL
SELECT 'appendix_contracts' AS source_table, 'salary_currency_id' AS source_field, salary_currency_id AS currency_id, COUNT(*) AS reference_count
FROM hrm.appendix_contracts
WHERE salary_currency_id IS NOT NULL
GROUP BY salary_currency_id
UNION ALL
SELECT 'appendix_contracts' AS source_table, 'ins_sal_currency_id' AS source_field, ins_sal_currency_id AS currency_id, COUNT(*) AS reference_count
FROM hrm.appendix_contracts
WHERE ins_sal_currency_id IS NOT NULL
GROUP BY ins_sal_currency_id
UNION ALL
SELECT 'appendix_contracts' AS source_table, 'allowance_currency_id1' AS source_field, allowance_currency_id1 AS currency_id, COUNT(*) AS reference_count
FROM hrm.appendix_contracts
WHERE allowance_currency_id1 IS NOT NULL
GROUP BY allowance_currency_id1
UNION ALL
SELECT 'appendix_contracts' AS source_table, 'allowance_currency_id2' AS source_field, allowance_currency_id2 AS currency_id, COUNT(*) AS reference_count
FROM hrm.appendix_contracts
WHERE allowance_currency_id2 IS NOT NULL
GROUP BY allowance_currency_id2
UNION ALL
SELECT 'appendix_contracts' AS source_table, 'allowance_currency_id3' AS source_field, allowance_currency_id3 AS currency_id, COUNT(*) AS reference_count
FROM hrm.appendix_contracts
WHERE allowance_currency_id3 IS NOT NULL
GROUP BY allowance_currency_id3
UNION ALL
SELECT 'appendix_contracts' AS source_table, 'allowance_currency_id4' AS source_field, allowance_currency_id4 AS currency_id, COUNT(*) AS reference_count
FROM hrm.appendix_contracts
WHERE allowance_currency_id4 IS NOT NULL
GROUP BY allowance_currency_id4
UNION ALL
SELECT 'appendix_contracts' AS source_table, 'allowance_currency_id5' AS source_field, allowance_currency_id5 AS currency_id, COUNT(*) AS reference_count
FROM hrm.appendix_contracts
WHERE allowance_currency_id5 IS NOT NULL
GROUP BY allowance_currency_id5
UNION ALL
SELECT 'appendix_contracts' AS source_table, 'allowance_currency_id6' AS source_field, allowance_currency_id6 AS currency_id, COUNT(*) AS reference_count
FROM hrm.appendix_contracts
WHERE allowance_currency_id6 IS NOT NULL
GROUP BY allowance_currency_id6
UNION ALL
SELECT 'appendix_contracts' AS source_table, 'allowance_currency_id7' AS source_field, allowance_currency_id7 AS currency_id, COUNT(*) AS reference_count
FROM hrm.appendix_contracts
WHERE allowance_currency_id7 IS NOT NULL
GROUP BY allowance_currency_id7
UNION ALL
SELECT 'appendix_contracts' AS source_table, 'allowance_currency_id8' AS source_field, allowance_currency_id8 AS currency_id, COUNT(*) AS reference_count
FROM hrm.appendix_contracts
WHERE allowance_currency_id8 IS NOT NULL
GROUP BY allowance_currency_id8
UNION ALL
SELECT 'appendix_contracts' AS source_table, 'allowance_currency_id9' AS source_field, allowance_currency_id9 AS currency_id, COUNT(*) AS reference_count
FROM hrm.appendix_contracts
WHERE allowance_currency_id9 IS NOT NULL
GROUP BY allowance_currency_id9
UNION ALL
SELECT 'business_trip_costs' AS source_table, 'currency_id' AS source_field, currency_id AS currency_id, COUNT(*) AS reference_count
FROM hrm.business_trip_costs
WHERE currency_id IS NOT NULL
GROUP BY currency_id
UNION ALL
SELECT 'business_trip_employees' AS source_table, 'currency_id' AS source_field, currency_id AS currency_id, COUNT(*) AS reference_count
FROM hrm.business_trip_employees
WHERE currency_id IS NOT NULL
GROUP BY currency_id
UNION ALL
SELECT 'business_trips' AS source_table, 'currency_id' AS source_field, currency_id AS currency_id, COUNT(*) AS reference_count
FROM hrm.business_trips
WHERE currency_id IS NOT NULL
GROUP BY currency_id
UNION ALL
SELECT 'candidates' AS source_table, 'sal_current_currency_id' AS source_field, sal_current_currency_id AS currency_id, COUNT(*) AS reference_count
FROM hrm.candidates
WHERE sal_current_currency_id IS NOT NULL
GROUP BY sal_current_currency_id
UNION ALL
SELECT 'candidates' AS source_table, 'sal_expect_currency_id' AS source_field, sal_expect_currency_id AS currency_id, COUNT(*) AS reference_count
FROM hrm.candidates
WHERE sal_expect_currency_id IS NOT NULL
GROUP BY sal_expect_currency_id
ORDER BY source_table, source_field, currency_id;
